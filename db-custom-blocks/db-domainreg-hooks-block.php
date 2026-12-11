<?php
/**
 * Domain registration: signed events from WHMCS (supplier architecture of 9 Dec 2026, sections 9, 17).
 * Loaded by db-domainreg-block.php.
 *
 * The Host IT Smart team adds hooks to WHMCS that POST a small signed event to
 *   POST /wp-json/db-whmcs/v1/events
 * when an invoice, domain, client or ticket changes. This file only RECEIVES them:
 *
 *   1. the request must come from the allowed WHMCS server address (settings);
 *   2. X-DB-Timestamp must be within 5 minutes and X-DB-Signature must equal
 *      HMAC-SHA256(secret, timestamp + "." + raw body), compared in constant time;
 *   3. the event ID is stored once (a repeat is answered 200 and ignored);
 *   4. the answer is 202 at once; the work runs a moment later from the scheduler.
 *
 * The body carries identifiers only. The work never trusts it: it makes the existing jobs
 * (renewal invoices, order follow-up) look at WHMCS again now instead of at their next turn.
 * The hourly and five-minute polls stay as the safety net (WHMCS retries, but may be late).
 *
 * The signing secret is the constant DB_WHMCS_WEBHOOK_SECRET in wp-config.php
 * (DB_WHMCS_WEBHOOK_SECRET_PREV while the secret is being replaced). It is never stored in the database.
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'db_dr_install_events' ) ) {
	/** Table of events already received (the unique key makes a repeat harmless). */
	function db_dr_install_events() {
		if ( '1' === get_option( 'db_dr_events_v1' ) ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$wpdb->prefix}db_dr_events (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			event_id CHAR(36) NOT NULL,
			type VARCHAR(60) NOT NULL,
			client_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			ref_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			status VARCHAR(12) NOT NULL DEFAULT 'received',
			received_at DATETIME NOT NULL,
			processed_at DATETIME NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY event_id (event_id),
			KEY received_at (received_at)
			) {$c};"
		);
		update_option( 'db_dr_events_v1', '1', false );
	}
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'db-whmcs/v1',
			'/events',
			array(
				'methods'             => 'POST',
				'callback'            => 'db_dr_wh_handle',
				'permission_callback' => '__return_true', // Authenticated inside: address and signature.
			)
		);
	}
);

if ( ! function_exists( 'db_dr_wh_reply' ) ) {
	/**
	 * Small JSON answer, never any detail about why a request was refused.
	 *
	 * @param int                 $status HTTP status.
	 * @param array<string,mixed> $data   Body.
	 * @return WP_REST_Response
	 */
	function db_dr_wh_reply( $status, array $data = array() ) {
		$r = new WP_REST_Response( $data, $status );
		$r->header( 'Cache-Control', 'no-store' );
		return $r;
	}
}

if ( ! function_exists( 'db_dr_wh_handle' ) ) {
	/**
	 * Receive one event.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response
	 */
	function db_dr_wh_handle( $req ) {
		$s  = db_dr_settings();
		$ip = function_exists( 'db_wl_ip' ) ? db_wl_ip() : ( isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! db_dr_wh_secrets() ) {
			return db_dr_wh_reply( 503, array( 'error' => 'not_enabled' ) );
		}
		if ( ! db_dr_wh_ip_allowed( $ip, (string) $s['webhook_ips'] ) ) {
			error_log( 'db-domainreg: webhook refused, address not allowed' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			return db_dr_wh_reply( 403, array( 'error' => 'forbidden' ) );
		}
		$body = (string) $req->get_body();
		$bad  = db_dr_wh_verify(
			db_dr_wh_secrets(),
			(string) $req->get_header( 'x_db_timestamp' ),
			(string) $req->get_header( 'x_db_signature' ),
			$body,
			time()
		);
		if ( '' !== $bad ) {
			error_log( 'db-domainreg: webhook refused (' . $bad . ')' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			if ( 'bad_signature' === $bad ) {
				db_dr_alert( 'A WHMCS event was refused because its signature did not match. If the Host IT Smart team changed the secret, update DB_WHMCS_WEBHOOK_SECRET in wp-config.php.' );
			}
			return db_dr_wh_reply( 401, array( 'error' => 'unauthorised' ) );
		}
		list( $e, $err ) = db_dr_wh_parse( $body, (string) $req->get_header( 'x_db_event_id' ) );
		if ( null === $e ) {
			return db_dr_wh_reply( 400, array( 'error' => $err ) );
		}

		global $wpdb;
		db_dr_install_events();
		$t   = $wpdb->prefix . 'db_dr_events';
		$ref = max( $e['invoice_id'], $e['domain_id'], $e['ticket_id'] );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$new = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$t} ( event_id, type, client_id, ref_id, status, received_at ) VALUES ( %s, %s, %d, %d, 'received', %s )", $e['event_id'], $e['type'], $e['client_id'], $ref, gmdate( 'Y-m-d H:i:s' ) ) );
		if ( 1 !== (int) $new ) {
			return db_dr_wh_reply( 200, array( 'duplicate' => true ) ); // already received: the sender stops retrying
		}
		wp_schedule_single_event( time(), 'db_dr_wh_process', array( $e['event_id'] ) );
		return db_dr_wh_reply( 202, array( 'received' => true ) );
	}
}

add_action(
	'db_dr_wh_process',
	function ( $event_id ) {
		global $wpdb;
		$t = $wpdb->prefix . 'db_dr_events';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE event_id = %s AND status = 'received'", (string) $event_id ), ARRAY_A );
		if ( ! $row || ! db_dr_is_on() ) {
			return;
		}
		$kind = isset( db_dr_wh_event_types()[ $row['type'] ] ) ? db_dr_wh_event_types()[ $row['type'] ] : '';
		$cid  = (int) $row['client_id'];
		if ( $cid > 0 && function_exists( 'db_dr_client_bump' ) ) {
			db_dr_client_bump( $cid ); // WHMCS changed something for this client: drop the cached lists
		}
		if ( 'renewals' === $kind || 'client' === $kind ) {
			// Make the renewal job look at this customer first, then run it now.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->update( $wpdb->prefix . 'db_dr_clients', array( 'last_scan' => 0 ), array( 'client_id' => $cid ) );
			if ( 'client' === $kind && function_exists( 'db_dr_hold_refresh' ) ) {
				db_dr_hold_refresh( $cid ); // status may have changed: ask again on the next account page
			}
			if ( function_exists( 'db_dr_renewals_run' ) ) {
				db_dr_renewals_run( 5 );
			}
		} elseif ( 'orders' === $kind && function_exists( 'db_dr_orders_watch' ) ) {
			db_dr_orders_watch();
		} elseif ( 'ticket' === $kind ) {
			do_action( 'db_dr_wh_ticket_event', $row );
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->update( $t, array( 'status' => 'done', 'processed_at' => gmdate( 'Y-m-d H:i:s' ) ), array( 'id' => (int) $row['id'] ) );
	}
);

// Housekeeping: processed events older than 30 days are not needed (supplier architecture, section 18).
add_action(
	'db_dr_hourly',
	function () {
		if ( '1' !== get_option( 'db_dr_events_v1' ) ) {
			return;
		}
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}db_dr_events WHERE received_at < %s", gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS ) ) );
	}
);
