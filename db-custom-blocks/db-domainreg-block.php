<?php
/**
 * Domain registration (white-label, Host IT Smart WHMCS backend): WordPress side.
 *
 * Phase 1 (this file): settings screen at Tools > Domain registration, the
 * guarded WHMCS API wrapper db_dr_call(), connection test, hourly health check,
 * owner user set-up, outgoing IP check and a redacted activity log.
 * Nothing is shown to visitors yet; selling stays off until every setting is
 * in place (see db_dr_missing_for_launch()). Plan: docs/DOMAIN_REGISTRATION_PLAN.md.
 *
 * Secrets: the API identifier and secret are stored in non-autoloaded options,
 * or in wp-config.php constants (which win):
 *   DB_DR_LIVE_IDENTIFIER, DB_DR_LIVE_SECRET, DB_DR_STAGING_IDENTIFIER, DB_DR_STAGING_SECRET.
 * They are never printed back, logged or sent anywhere but the WHMCS API address.
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/db-domainreg-lib.php';
require_once __DIR__ . '/db-domainreg-related-block.php';
if ( is_readable( __DIR__ . '/db-domainreg-store-block.php' ) ) {
	require_once __DIR__ . '/db-domainreg-store-block.php';
}
if ( is_readable( __DIR__ . '/db-domainreg-checkout-block.php' ) ) {
	require_once __DIR__ . '/db-domainreg-checkout-block.php';
}
if ( is_readable( __DIR__ . '/db-domainreg-account-block.php' ) ) {
	require_once __DIR__ . '/db-domainreg-account-block.php';
}
if ( is_readable( __DIR__ . '/db-domainreg-growth-block.php' ) ) {
	require_once __DIR__ . '/db-domainreg-growth-block.php';
}
if ( is_readable( __DIR__ . '/db-domainreg-renewals-block.php' ) ) {
	require_once __DIR__ . '/db-domainreg-renewals-block.php';
}
if ( is_readable( __DIR__ . '/db-domainreg-landing-block.php' ) ) {
	require_once __DIR__ . '/db-domainreg-landing-block.php';
}
if ( is_readable( __DIR__ . '/db-domainreg-sync-block.php' ) ) {
	require_once __DIR__ . '/db-domainreg-sync-block.php';
}
if ( is_readable( __DIR__ . '/db-domainreg-hooks-block.php' ) ) {
	require_once __DIR__ . '/db-domainreg-hooks-block.php';
}
if ( is_readable( __DIR__ . '/db-domainreg-tickets-block.php' ) ) {
	require_once __DIR__ . '/db-domainreg-tickets-block.php';
}
if ( is_readable( __DIR__ . '/db-domainreg-seo-block.php' ) ) {
	require_once __DIR__ . '/db-domainreg-seo-block.php';
}
if ( is_readable( __DIR__ . '/db-domainreg-transfer-block.php' ) ) {
	require_once __DIR__ . '/db-domainreg-transfer-block.php';
}
if ( is_readable( __DIR__ . '/db-domainreg-pages-block.php' ) ) {
	require_once __DIR__ . '/db-domainreg-pages-block.php';
}
if ( is_readable( __DIR__ . '/db-domainreg-skin-block.php' ) ) {
	require_once __DIR__ . '/db-domainreg-skin-block.php';
}
if ( is_readable( __DIR__ . '/db-domainreg-typeahead-block.php' ) ) {
	require_once __DIR__ . '/db-domainreg-typeahead-block.php';
}
if ( is_readable( __DIR__ . '/db-domainreg-salesmail-block.php' ) ) {
	require_once __DIR__ . '/db-domainreg-salesmail-block.php';
}
if ( is_readable( __DIR__ . '/db-domainreg-resultsui-block.php' ) ) {
	require_once __DIR__ . '/db-domainreg-resultsui-block.php';
}
if ( is_readable( __DIR__ . '/db-domainreg-search-block.php' ) ) {
	require_once __DIR__ . '/db-domainreg-search-block.php';
}
if ( is_readable( __DIR__ . '/db-domainreg-site-block.php' ) ) {
	require_once __DIR__ . '/db-domainreg-site-block.php';
}

/* --------------------------------------------------------------- Settings */

if ( ! function_exists( 'db_dr_settings' ) ) {
	/**
	 * Saved settings merged over the defaults.
	 *
	 * @return array<string,mixed>
	 */
	function db_dr_settings() {
		$saved = get_option( 'db_dr_settings', array() );
		return db_dr_config_overlay( array_merge( db_dr_default_settings(), is_array( $saved ) ? $saved : array() ) );
	}

	/**
	 * Non-secret connection details may also be set in wp-config.php, next to the keys. A constant
	 * wins over the saved setting. The API address applies per environment; the client group,
	 * payment gateway and WHMCS server address apply to the environment in use.
	 *   DB_DR_{STAGING|LIVE}_API_URL, _CLIENT_GROUP_ID, _PAYMENT_GATEWAY, _WEBHOOK_IP
	 *
	 * @param array<string,mixed> $s Settings.
	 * @return array<string,mixed>
	 */
	function db_dr_config_overlay( array $s ) {
		$c = function ( $name ) {
			return defined( $name ) && '' !== trim( (string) constant( $name ) ) ? trim( (string) constant( $name ) ) : '';
		};
		foreach ( array( 'staging', 'live' ) as $env ) {
			$url = $c( 'DB_DR_' . strtoupper( $env ) . '_API_URL' );
			if ( '' !== $url && 0 === strpos( $url, 'https://' ) ) {
				$s[ $env . '_url' ] = esc_url_raw( $url );
			}
		}
		$pre   = 'DB_DR_' . ( 'live' === ( $s['env'] ?? '' ) ? 'LIVE' : 'STAGING' ) . '_';
		$group = (int) $c( $pre . 'CLIENT_GROUP_ID' );
		if ( $group > 0 ) {
			$s['client_group_id'] = $group;
		}
		$gw = $c( $pre . 'PAYMENT_GATEWAY' );
		if ( '' !== $gw && preg_match( '/^[A-Za-z0-9_]{1,40}$/', $gw ) ) {
			$s['payment_method'] = $gw;
		}
		$ip = $c( $pre . 'WEBHOOK_IP' );
		if ( '' !== $ip ) {
			$s['webhook_ips'] = $ip;
		}
		return $s;
	}

	/**
	 * Credential for an environment. Constants in wp-config.php win over options.
	 *
	 * @param string $env  'live' or 'staging'.
	 * @param string $part 'identifier' or 'secret'.
	 * @return string
	 */
	function db_dr_credential( $env, $part ) {
		$env  = 'live' === $env ? 'live' : 'staging';
		$part = 'secret' === $part ? 'secret' : 'identifier';
		$c    = 'DB_DR_' . strtoupper( $env ) . '_' . strtoupper( $part );
		if ( defined( $c ) && '' !== (string) constant( $c ) ) {
			return (string) constant( $c );
		}
		return (string) get_option( 'db_dr_' . $env . '_' . $part, '' );
	}

	/**
	 * Whether a credential comes from wp-config.php.
	 *
	 * @param string $env  Environment.
	 * @param string $part Part.
	 * @return bool
	 */
	function db_dr_credential_in_config( $env, $part ) {
		$c = 'DB_DR_' . strtoupper( 'live' === $env ? 'live' : 'staging' ) . '_' . strtoupper( 'secret' === $part ? 'secret' : 'identifier' );
		return defined( $c ) && '' !== (string) constant( $c );
	}

	/**
	 * Whether both credentials for an environment are present.
	 *
	 * @param string $env Environment.
	 * @return bool
	 */
	function db_dr_has_credentials( $env ) {
		return '' !== db_dr_credential( $env, 'identifier' ) && '' !== db_dr_credential( $env, 'secret' );
	}

	/**
	 * Whether visitors may buy domains (switch on, everything configured).
	 *
	 * @return bool
	 */
	function db_dr_is_on() {
		$s = db_dr_settings();
		return ! empty( $s['enabled'] ) && ! db_dr_missing_for_launch( $s, db_dr_has_credentials( $s['env'] ) );
	}
}

if ( ! function_exists( 'db_dr_showcase' ) ) {
	/**
	 * Staging showcase: on the staging site every visitor sees the domain pages
	 * (home sections, menus, search, extensions, tools) before selling is switched
	 * on, so the owner and designer can review them without signing in. Nothing can
	 * be ordered: availability comes from public registry data, no prices are shown
	 * that we do not have, and the cart stays closed. Never on production. It starts
	 * when the Register a domain page is published (WP Admin > Pages); turn it off
	 * on staging with the option db_dr_showcase = 0 or by making that page private.
	 *
	 * @return bool
	 */
	function db_dr_showcase() {
		static $memo = null;
		if ( null === $memo ) {
			$memo = function_exists( 'db_is_staging_host' ) && db_is_staging_host() && '0' !== (string) get_option( 'db_dr_showcase', '1' ) && ! db_dr_is_on();
			// The search page must be public first: every menu link and search box leads to it.
			if ( $memo ) {
				$pid  = (int) get_option( 'db_dr_page_id' );
				$memo = $pid > 0 && 'publish' === get_post_status( $pid );
			}
		}
		return $memo;
	}

	/**
	 * Whether the current visitor may put names in the cart and order: selling is
	 * on, or an administrator is testing. The staging showcase never can.
	 *
	 * @return bool
	 */
	function db_dr_can_order() {
		return db_dr_is_on() || current_user_can( 'manage_options' );
	}
}

/* ---------------------------------------------------------- API wrapper */

if ( ! function_exists( 'db_dr_call' ) ) {
	/**
	 * Send one WHMCS API command through every guard in the build guide.
	 *
	 * - only the 24 allowed commands; the forbidden ones are refused outright;
	 * - writes only while registration is switched on (except the one-time AddUser);
	 * - reads are repeated once after a network failure, writes never are;
	 * - the same write cannot be sent twice within 60 seconds;
	 * - every call is logged with credentials and personal data removed.
	 *
	 * @param string              $action Command, for example 'GetCurrencies'.
	 * @param array<string,mixed> $params Parameters.
	 * @param array<string,mixed> $opts   'env' to force an environment (connection tests).
	 * @return array<string,mixed>|WP_Error Decoded response, or an error whose code says what happened.
	 */
	function db_dr_call( $action, array $params = array(), array $opts = array() ) {
		$s   = db_dr_settings();
		$env = isset( $opts['env'] ) && in_array( $opts['env'], array( 'live', 'staging' ), true ) ? $opts['env'] : $s['env'];

		$why = db_dr_command_policy( $action, ! empty( $s['enabled'] ) );
		if ( '' !== $why ) {
			db_dr_log( $env, $action, false, 0, 0, $why );
			return new WP_Error( 'db_dr_refused', $why );
		}
		$url = 'live' === $env ? $s['live_url'] : $s['staging_url'];
		if ( '' === $url ) {
			return new WP_Error( 'db_dr_config', 'The ' . $env . ' API address is not set.' );
		}
		$id     = db_dr_credential( $env, 'identifier' );
		$secret = db_dr_credential( $env, 'secret' );
		if ( '' === $id || '' === $secret ) {
			return new WP_Error( 'db_dr_config', 'The ' . $env . ' API identifier and secret are not saved.' );
		}

		// Paused after repeated timeouts: nothing is sent, so nothing can have happened in WHMCS.
		if ( false !== get_transient( 'db_dr_breaker_open' ) ) {
			return new WP_Error( 'db_dr_network', 'Calls to WHMCS are paused for a minute after repeated timeouts.' );
		}
		$is_write = ! db_dr_may_retry( $action );
		$lock     = '';
		if ( $is_write ) {
			$lock = db_dr_write_lock_key( $action, $params );
			if ( false !== get_transient( $lock ) ) {
				return new WP_Error( 'db_dr_duplicate', $action . ' with the same details was sent less than a minute ago. Check the result before trying again.' );
			}
			set_transient( $lock, 1, MINUTE_IN_SECONDS );
		}

		$body     = db_dr_build_request( $id, $secret, $action, $params );
		$attempts = $is_write ? 1 : 2;
		$started  = microtime( true );
		$res      = null;
		for ( $i = 1; $i <= $attempts; $i++ ) {
			$res = wp_remote_post(
				$url,
				array(
					'timeout'     => 25,
					'redirection' => 0,
					'sslverify'   => true,
					'user-agent'  => 'DomainBrothers/' . ( defined( 'DB_BLOCKS_LOADED' ) ? DB_BLOCKS_LOADED : '1' ) . '; ' . home_url( '/' ),
					'headers'     => array( 'Accept' => 'application/json' ),
					'body'        => $body,
				)
			);
			$code = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
			if ( ! is_wp_error( $res ) && $code < 500 ) {
				break;
			}
			if ( $i < $attempts ) {
				usleep( 400000 );
			}
		}
		$ms = (int) round( ( microtime( true ) - $started ) * 1000 );
		list( $brk_n, $brk_open ) = db_dr_breaker_next( (int) get_transient( 'db_dr_breaker_n' ), is_wp_error( $res ) );
		set_transient( 'db_dr_breaker_n', $brk_n, 10 * MINUTE_IN_SECONDS );
		if ( $brk_open ) {
			set_transient( 'db_dr_breaker_open', 1, MINUTE_IN_SECONDS );
			db_dr_alert( 'WHMCS did not answer 5 times in a row. Calls are paused for a minute and will resume by themselves.' );
		}

		if ( is_wp_error( $res ) ) {
			$msg = db_dr_scrub_text( $res->get_error_message(), array( $id, $secret ) );
			if ( $is_write ) {
				// The request may have reached WHMCS. Keep the lock so nobody repeats it blindly.
				set_transient( $lock, 1, 10 * MINUTE_IN_SECONDS );
				$msg = 'No answer from WHMCS, so the outcome is unknown. Check WHMCS before repeating ' . $action . '. (' . $msg . ')';
				db_dr_log( $env, $action, false, 0, $ms, $msg );
				return new WP_Error( 'db_dr_unknown_outcome', $msg );
			}
			db_dr_log( $env, $action, false, 0, $ms, $msg );
			return new WP_Error( 'db_dr_network', $msg );
		}

		$code   = (int) wp_remote_retrieve_response_code( $res );
		$parsed = db_dr_parse_response( $code, (string) wp_remote_retrieve_body( $res ) );
		$msg    = db_dr_scrub_text( $parsed['error'], array( $id, $secret ) );
		db_dr_log( $env, $action, $parsed['ok'], $code, $ms, $msg );
		if ( ! $parsed['ok'] ) {
			if ( $is_write && in_array( $parsed['kind'], array( 'auth', 'ip' ), true ) ) {
				// Refused at the door (credentials, IP): WHMCS did nothing, safe to try again later.
				delete_transient( $lock );
			} elseif ( $is_write && in_array( $parsed['kind'], array( 'http', 'format' ), true ) ) {
				// A 5xx or a garbled reply can come after WHMCS already acted: the outcome is unknown.
				set_transient( $lock, 1, 10 * MINUTE_IN_SECONDS );
				$msg = 'No clear answer from WHMCS, so the outcome is unknown. Check WHMCS before repeating ' . $action . '. (' . $msg . ')';
				return new WP_Error( 'db_dr_unknown_outcome', $msg, array( 'status' => $code ) );
			}
			return new WP_Error( 'db_dr_' . ( '' !== $parsed['kind'] ? $parsed['kind'] : 'api' ), $msg, array( 'status' => $code ) );
		}
		return $parsed['data'];
	}

	/**
	 * Append one line to the activity log (newest first, last 200 kept, not autoloaded).
	 *
	 * @param string $env    Environment.
	 * @param string $action Command.
	 * @param bool   $ok     Success.
	 * @param int    $code   HTTP status (0 when none).
	 * @param int    $ms     Duration.
	 * @param string $msg    Already scrubbed message.
	 */
	function db_dr_log( $env, $action, $ok, $code, $ms, $msg ) {
		$log = get_option( 'db_dr_log', array() );
		$log = is_array( $log ) ? $log : array();
		array_unshift(
			$log,
			array(
				't'    => time(),
				'env'  => (string) $env,
				'cmd'  => (string) $action,
				'ok'   => (bool) $ok,
				'http' => (int) $code,
				'ms'   => (int) $ms,
				'msg'  => (string) $msg,
				'by'   => function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0,
			)
		);
		update_option( 'db_dr_log', array_slice( $log, 0, 200 ), false );
		if ( ! $ok ) {
			error_log( 'db-domainreg: ' . $env . ' ' . $action . ' failed: ' . $msg ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
	}
}

/* ------------------------------------------------------------------ Locks */

if ( ! function_exists( 'db_dr_lock' ) ) {
	/**
	 * Take a named MySQL lock without waiting. Atomic across requests, and MySQL
	 * releases it by itself if the request dies (fatal error, time limit).
	 *
	 * @param string $name Lock name (hashed to fit MySQL's 64-character limit).
	 * @return bool
	 */
	function db_dr_lock( $name ) {
		global $wpdb;
		return '1' === (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', 'dbdr_' . md5( (string) $name ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Release a lock taken by db_dr_lock().
	 *
	 * @param string $name Lock name.
	 */
	function db_dr_unlock( $name ) {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', 'dbdr_' . md5( (string) $name ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
}

/* ----------------------------------------------------------- Health check */

if ( ! function_exists( 'db_dr_health_check' ) ) {
	/**
	 * Read-only connection test (GetCurrencies). Result kept in option db_dr_health.
	 *
	 * @param string $env Environment to test; empty for the selected one.
	 * @return array<string,mixed>
	 */
	function db_dr_health_check( $env = '' ) {
		$s   = db_dr_settings();
		$env = in_array( $env, array( 'live', 'staging' ), true ) ? $env : $s['env'];
		$r   = db_dr_call( 'GetCurrencies', array(), array( 'env' => $env ) );
		$h   = array(
			't'          => time(),
			'env'        => $env,
			'ok'         => ! is_wp_error( $r ),
			'msg'        => is_wp_error( $r ) ? $r->get_error_message() : 'Connected.',
			'kind'       => is_wp_error( $r ) ? $r->get_error_code() : '',
			'currencies' => is_wp_error( $r ) ? array() : db_dr_currencies( $r ),
		);
		$all         = get_option( 'db_dr_health', array() );
		$all         = is_array( $all ) ? $all : array();
		$all[ $env ] = $h;
		update_option( 'db_dr_health', $all, false );
		return $h;
	}
}

// Checked on admin screens only: the settings are not autoloaded, so reading them
// on every visitor request would cost a database query per page.
add_action(
	'admin_init',
	function () {
		$s          = db_dr_settings();
		$configured = '' !== ( 'live' === $s['env'] ? $s['live_url'] : $s['staging_url'] ) && db_dr_has_credentials( $s['env'] );
		$next       = wp_next_scheduled( 'db_dr_hourly' );
		if ( $configured && ! $next ) {
			wp_schedule_event( time() + 300, 'hourly', 'db_dr_hourly' );
		} elseif ( ! $configured && $next ) {
			wp_unschedule_event( $next, 'db_dr_hourly' );
		}
	}
);
add_action(
	'db_dr_hourly',
	function () {
		db_dr_health_check();
	}
);

/* ------------------------------------------------------------ Admin screen */

add_action(
	'admin_menu',
	function () {
		add_management_page( 'Domain registration', 'Domain registration', 'manage_options', 'db-domainreg', 'db_dr_admin_page' );
	}
);

// Warn on the dashboard when registration is on and the last check failed.
add_action(
	'admin_notices',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s = db_dr_settings();
		if ( empty( $s['enabled'] ) ) {
			return;
		}
		$h = get_option( 'db_dr_health', array() );
		$h = is_array( $h ) && isset( $h[ $s['env'] ] ) ? $h[ $s['env'] ] : null;
		if ( $h && empty( $h['ok'] ) ) {
			echo '<div class="notice notice-error"><p><strong>Domain registration:</strong> the last WHMCS check failed (' . esc_html( $h['msg'] ) . '). <a href="' . esc_url( admin_url( 'tools.php?page=db-domainreg' ) ) . '">Open settings</a></p></div>';
		}
	}
);

if ( ! function_exists( 'db_dr_admin_page' ) ) {
	/**
	 * Tools > Domain registration.
	 */
	function db_dr_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s      = db_dr_settings();
		$health = get_option( 'db_dr_health', array() );
		$health = is_array( $health ) ? $health : array();
		$ip     = get_option( 'db_dr_server_ip', array() );
		$ip     = is_array( $ip ) ? $ip : array();
		$post   = esc_url( admin_url( 'admin-post.php' ) );

		echo '<div class="wrap"><h1>Domain registration</h1>';
		echo '<p style="max-width:860px">Settings for selling domain registrations under the Domain Brothers name, with Host IT Smart (WHMCS, ResellerClub) as the hidden backend. Only this server talks to WHMCS. Keys are entered here by us, never sent by e-mail or chat.</p>';

		$notes = get_transient( 'db_dr_notice_' . get_current_user_id() );
		if ( is_array( $notes ) ) {
			delete_transient( 'db_dr_notice_' . get_current_user_id() );
			foreach ( $notes as $n ) {
				echo '<div class="notice notice-' . ( 'ok' === $n[0] ? 'success' : ( 'warn' === $n[0] ? 'warning' : 'error' ) ) . ' is-dismissible"><p>' . esc_html( $n[1] ) . '</p></div>';
			}
		}

		// Status.
		$missing = db_dr_missing_for_launch( $s, db_dr_has_credentials( $s['env'] ) );
		echo '<h2>Status</h2><table class="widefat striped" style="max-width:860px"><tbody>';
		echo '<tr><th style="width:240px">Selling to visitors</th><td>' . ( db_dr_is_on() ? '<strong style="color:#067647">On</strong>' : '<strong>Off</strong>' ) . '</td></tr>';
		echo '<tr><th>Environment in use</th><td>' . esc_html( ucfirst( $s['env'] ) ) . '</td></tr>';
		foreach ( array( 'staging', 'live' ) as $e ) {
			$h = isset( $health[ $e ] ) ? $health[ $e ] : null;
			echo '<tr><th>' . esc_html( ucfirst( $e ) ) . ' connection</th><td>';
			if ( ! $h ) {
				echo 'Not tested yet.';
			} else {
				echo ( $h['ok'] ? '<strong style="color:#067647">Working</strong>' : '<strong style="color:#b42318">Failing</strong>' ) . ' — ' . esc_html( $h['msg'] ) . ' <span class="description">(' . esc_html( human_time_diff( (int) $h['t'] ) ) . ' ago)</span>';
			}
			echo '</td></tr>';
		}
		echo '<tr><th>Still needed before launch</th><td>' . ( $missing ? esc_html( implode( '; ', $missing ) ) : 'Nothing. Ready to switch on.' ) . '</td></tr>';
		echo '</tbody></table>';

		// Actions that do not change settings.
		echo '<p>';
		foreach ( array( 'staging', 'live' ) as $e ) {
			echo '<form method="post" action="' . $post . '" style="display:inline-block;margin-right:8px">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			wp_nonce_field( 'db_dr_test' );
			echo '<input type="hidden" name="action" value="db_dr_test"><input type="hidden" name="env" value="' . esc_attr( $e ) . '"><button class="button"' . ( db_dr_has_credentials( $e ) ? '' : ' disabled' ) . '>Test ' . esc_html( $e ) . ' connection</button></form>';
		}
		echo '<form method="post" action="' . $post . '" style="display:inline-block">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		wp_nonce_field( 'db_dr_ip' );
		echo '<input type="hidden" name="action" value="db_dr_ip"><button class="button">Check this server\'s outgoing IP</button></form></p>';
		echo '<p class="description">The test sends GetCurrencies (read-only). It runs by itself every hour once an address and keys are saved.</p>';

		// Server IP for Host IT Smart's allow-list.
		echo '<h2>Our server</h2><p>Give these to Host IT Smart for the API IP allow-list: ';
		if ( ! empty( $ip['v4'] ) || ! empty( $ip['v6'] ) ) {
			echo 'IPv4 <code>' . esc_html( $ip['v4'] ?? '—' ) . '</code>, IPv6 <code>' . esc_html( $ip['v6'] ?? '—' ) . '</code> <span class="description">(checked ' . esc_html( human_time_diff( (int) $ip['t'] ) ) . ' ago)</span>.';
		} else {
			echo 'not checked yet; use the button above.';
		}
		echo ' </p>';

		// Currencies from the last successful test, to fill the USD currency ID.
		$cur = array();
		foreach ( $health as $h ) {
			if ( ! empty( $h['currencies'] ) ) {
				$cur = $h['currencies'];
			}
		}

		// Settings form.
		echo '<form method="post" action="' . $post . '" autocomplete="off">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		wp_nonce_field( 'db_dr_save' );
		echo '<input type="hidden" name="action" value="db_dr_save">';

		echo '<h2>Connection</h2><table class="form-table" role="presentation">';
		echo '<tr><th>Environment</th><td><label><input type="radio" name="env" value="staging"' . checked( 'staging', $s['env'], false ) . '> Staging (test copy of WHMCS)</label><br><label><input type="radio" name="env" value="live"' . checked( 'live', $s['env'], false ) . '> Live</label></td></tr>';
		foreach ( array( 'live' => 'Live', 'staging' => 'Staging' ) as $e => $label ) {
			echo '<tr><th><label for="dbdr-' . esc_attr( $e ) . '-url">' . esc_html( $label ) . ' API address</label></th><td><input id="dbdr-' . esc_attr( $e ) . '-url" name="' . esc_attr( $e ) . '_url" type="url" class="regular-text code" value="' . esc_attr( $s[ $e . '_url' ] ) . '" placeholder="https://manage.example.com/includes/api.php"></td></tr>';
			foreach ( array( 'identifier' => 'API identifier', 'secret' => 'API secret' ) as $part => $plabel ) {
				$fid = 'dbdr-' . $e . '-' . $part;
				echo '<tr><th><label for="' . esc_attr( $fid ) . '">' . esc_html( $label . ' ' . $plabel ) . '</label></th><td>';
				if ( db_dr_credential_in_config( $e, $part ) ) {
					echo '<em>Set in wp-config.php</em>';
				} else {
					$saved = '' !== db_dr_credential( $e, $part );
					echo '<input id="' . esc_attr( $fid ) . '" name="' . esc_attr( $e . '_' . $part ) . '" type="password" class="regular-text code" value="" autocomplete="new-password" spellcheck="false" placeholder="' . ( $saved ? 'Saved. Leave blank to keep.' : 'Not set' ) . '">';
					if ( $saved ) {
						echo ' <label><input type="checkbox" name="clear_' . esc_attr( $e . '_' . $part ) . '" value="1"> Remove</label>';
					}
				}
				echo '</td></tr>';
			}
		}
		echo '</table>';

		echo '<h2>WHMCS account set-up (from Host IT Smart)</h2><table class="form-table" role="presentation">';
		echo '<tr><th><label for="dbdr-cg">Client group ID</label></th><td><input id="dbdr-cg" name="client_group_id" type="number" min="0" class="small-text" value="' . esc_attr( (string) $s['client_group_id'] ) . '"><p class="description">The group "Domain Brothers" that every customer we create is placed in.</p></td></tr>';
		echo '<tr><th><label for="dbdr-ou">Owner user ID</label></th><td><input id="dbdr-ou" name="owner_user_id" type="number" min="0" class="small-text" value="' . esc_attr( (string) $s['owner_user_id'] ) . '"><p class="description">The WHMCS user that owns our customer accounts. Created once with the button below, or by Host IT Smart.</p></td></tr>';
		echo '<tr><th><label for="dbdr-cur">USD currency ID</label></th><td><input id="dbdr-cur" name="currency_id" type="number" min="0" class="small-text" value="' . esc_attr( (string) $s['currency_id'] ) . '">';
		if ( $cur ) {
			$list = array();
			foreach ( $cur as $cid => $label ) {
				$list[] = $cid . ' = ' . $label;
			}
			echo '<p class="description">From the last test: ' . esc_html( implode( ', ', $list ) ) . '.</p>';
		}
		echo '</td></tr>';
		echo '<tr><th><label for="dbdr-pm">Payment method (system name)</label></th><td><input id="dbdr-pm" name="payment_method" class="regular-text code" value="' . esc_attr( $s['payment_method'] ) . '"><p class="description">Customers pay us by Stripe; we then record the payment in WHMCS with this method. Usually <code>mailin</code> (Mail In Payment).</p></td></tr>';
		echo '<tr><th><label for="dbdr-tz">WHMCS server time zone</label></th><td><input id="dbdr-tz" name="whmcs_tz" class="regular-text code" value="' . esc_attr( $s['whmcs_tz'] ) . '"><p class="description">Used for payment dates recorded in WHMCS. Confirm with Host IT Smart (likely Asia/Kolkata).</p></td></tr>';
		echo '<tr><th><label for="dbdr-ne">Notices mailbox</label></th><td><input id="dbdr-ne" name="notice_email" type="email" class="regular-text" value="' . esc_attr( $s['notice_email'] ) . '"><p class="description">Where WHMCS and the registrar send customer notices we must forward or act on.</p></td></tr>';
		echo '</table>';

		echo '<h2>What we sell</h2><table class="form-table" role="presentation">';
		echo '<tr><th><label for="dbdr-tlds">Extensions sold</label></th><td><textarea id="dbdr-tlds" name="tlds" rows="2" class="large-text code">' . esc_textarea( implode( ' ', $s['tlds'] ) ) . '</textarea><p class="description">Only extensions priced in USD in WHMCS work. Separate with spaces or commas.</p></td></tr>';
		echo '<tr><th><label for="dbdr-ptlds">Promoted extensions</label></th><td><input id="dbdr-ptlds" name="promoted_tlds" class="regular-text code" value="' . esc_attr( implode( ' ', $s['promoted_tlds'] ) ) . '"><p class="description">Shown first in search results.</p></td></tr>';
		echo '<tr><th><label for="dbdr-ns">Default name servers</label></th><td><textarea id="dbdr-ns" name="nameservers" rows="3" class="regular-text code">' . esc_textarea( implode( "\n", $s['nameservers'] ) ) . '</textarea><p class="description">One per line, 2 to 5. Set on every new registration.</p></td></tr>';
		echo '</table>';

		echo '<h2>Invoices</h2><table class="form-table" role="presentation">';
		echo '<tr><th><label for="dbdr-in">Legal name</label></th><td><input id="dbdr-in" name="invoice_name" class="regular-text" value="' . esc_attr( $s['invoice_name'] ) . '"></td></tr>';
		echo '<tr><th><label for="dbdr-it">Tax ID</label></th><td><input id="dbdr-it" name="invoice_tax_id" class="regular-text" value="' . esc_attr( $s['invoice_tax_id'] ) . '"><p class="description">Optional (GST/HST or other registration number).</p></td></tr>';
		echo '<tr><th><label for="dbdr-ia">Address</label></th><td><textarea id="dbdr-ia" name="invoice_address" rows="3" class="regular-text">' . esc_textarea( $s['invoice_address'] ) . '</textarea></td></tr>';
		echo '</table>';

		echo '<h2>Orders and notices from WHMCS</h2><table class="form-table" role="presentation">'
			. '<tr><th>Start registration after payment</th><td><input type="hidden" name="accept_order_f" value="1"><label><input type="checkbox" name="accept_order" value="1"' . checked( ! empty( $s['accept_order'] ), true, false ) . '> Send AcceptOrder once a registration order is paid</label><p class="description">Asks WHMCS to start the registration (supplier architecture, section 7). If WHMCS already accepted the order itself, that counts as done. Orders with a transfer are never sent: the supplier accepts those by hand. Verify on the staging WHMCS before launch.</p></td></tr>'
			. '<tr><th><label for="dbdr-rx">Expiry reminder days</label></th><td><input id="dbdr-rx" name="reminder_expiry" class="regular-text code" value="' . esc_attr( $s['reminder_expiry'] ) . '"><p class="description">Days before expiry that a customer whose name will not renew by itself gets an e-mail. After a missed run only the most urgent one is sent.</p></td></tr>'
			. '<tr><th><label for="dbdr-ri">Renewal invoice reminder days</label></th><td><input id="dbdr-ri" name="reminder_invoice" class="regular-text code" value="' . esc_attr( $s['reminder_invoice'] ) . '"><p class="description">Days before the invoice due date; a minus sign means after it (for example -3 is three days overdue).</p></td></tr>'
			. '<tr><th><label for="dbdr-td">Support departments</label></th><td><textarea id="dbdr-td" name="ticket_depts" rows="4" class="large-text code" placeholder="domains: 3: Domains and DNS&#10;billing: 4: Billing">' . esc_textarea( $s['ticket_depts'] ) . '</textarea><p class="description">One per line: <code>key: WHMCS department ID: label shown to customers</code>. Customers get a Support tab (open a request, reply, close) once at least one is set. Only these departments are offered.</p></td></tr>'
			. '<tr><th><label for="dbdr-wip">WHMCS server IP address</label></th><td><input id="dbdr-wip" name="webhook_ips" class="regular-text code" value="' . esc_attr( $s['webhook_ips'] ) . '"><p class="description">Only this address may send events to <code>' . esc_html( rest_url( 'db-whmcs/v1/events' ) ) . '</code>. Separate several with commas. The signing secret is the constant <code>DB_WHMCS_WEBHOOK_SECRET</code> in wp-config.php (and <code>DB_WHMCS_WEBHOOK_SECRET_PREV</code> during a change of secret). It is never stored in the database.</p></td></tr>'
			. '</table>';
		echo '<h2>Switch</h2><table class="form-table" role="presentation"><tr><th>Sell domain registrations</th><td><label><input type="checkbox" name="enabled" value="1"' . checked( ! empty( $s['enabled'] ), true, false ) . '> On</label><p class="description">Stays off until everything under "Still needed before launch" is set. While off, only read-only checks reach WHMCS.</p></td></tr></table>';
		submit_button( 'Save settings' );
		echo '</form>';

		// One-time owner user.
		echo '<h2>One-time: create the owner user</h2>';
		if ( $s['owner_user_id'] > 0 ) {
			echo '<p>Done: owner user ID ' . esc_html( (string) $s['owner_user_id'] ) . '.</p>';
		} else {
			echo '<p style="max-width:860px">Creates the WHMCS user that owns our customer accounts (AddUser), with a random password nobody keeps, and saves its ID above. Only needed if Host IT Smart has not created it. Sent once; it is never repeated automatically.</p>';
			echo '<form method="post" action="' . $post . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			wp_nonce_field( 'db_dr_owner' );
			echo '<input type="hidden" name="action" value="db_dr_owner"><label for="dbdr-oe">Owner e-mail</label> <input id="dbdr-oe" name="owner_email" type="email" class="regular-text" required placeholder="registrations@example.com"> <button class="button"' . ( db_dr_has_credentials( $s['env'] ) ? '' : ' disabled' ) . ' onclick="return confirm(\'Create the owner user in WHMCS (' . esc_js( $s['env'] ) . ')?\')">Create owner user</button></form>';
		}

		if ( function_exists( 'db_dr_admin_sync_section' ) ) {
			db_dr_admin_sync_section();
		}
		if ( function_exists( 'db_dr_admin_store_section' ) ) {
			db_dr_admin_store_section();
		}
		if ( function_exists( 'db_dr_admin_checkout_section' ) ) {
			db_dr_admin_checkout_section();
		}
		if ( function_exists( 'db_dr_admin_renewals_section' ) ) {
			db_dr_admin_renewals_section();
		}
		if ( function_exists( 'db_dr_admin_transfer_section' ) ) {
			db_dr_admin_transfer_section();
		}
		if ( function_exists( 'db_dr_admin_pages_section' ) ) {
			db_dr_admin_pages_section();
			if ( function_exists( 'db_dr_admin_clients_section' ) ) {
				db_dr_admin_clients_section();
			}
		}

		// Activity log.
		$log = get_option( 'db_dr_log', array() );
		$log = is_array( $log ) ? array_slice( $log, 0, 50 ) : array();
		echo '<h2>Recent API calls</h2>';
		if ( ! $log ) {
			echo '<p>None yet.</p>';
		} else {
			echo '<table class="widefat striped" style="max-width:1100px"><thead><tr><th>When (UTC)</th><th>Env</th><th>Command</th><th>Result</th><th>HTTP</th><th>ms</th><th>Message</th></tr></thead><tbody>';
			foreach ( $log as $l ) {
				echo '<tr><td>' . esc_html( gmdate( 'Y-m-d H:i:s', (int) $l['t'] ) ) . '</td><td>' . esc_html( $l['env'] ) . '</td><td><code>' . esc_html( $l['cmd'] ) . '</code></td><td>' . ( $l['ok'] ? 'OK' : '<strong style="color:#b42318">Failed</strong>' ) . '</td><td>' . esc_html( (string) $l['http'] ) . '</td><td>' . esc_html( (string) $l['ms'] ) . '</td><td>' . esc_html( $l['msg'] ) . '</td></tr>';
			}
			echo '</tbody></table><p class="description">Credentials and personal details are never logged. Last 200 calls are kept.</p>';
		}
		echo '</div>';
	}

	/**
	 * Queue a message for the next admin page view.
	 *
	 * @param string $type 'ok' | 'warn' | 'error'.
	 * @param string $msg  Text.
	 */
	function db_dr_notice( $type, $msg ) {
		$k   = 'db_dr_notice_' . get_current_user_id();
		$cur = get_transient( $k );
		$cur = is_array( $cur ) ? $cur : array();
		$cur[] = array( $type, $msg );
		set_transient( $k, $cur, 5 * MINUTE_IN_SECONDS );
	}

	/**
	 * Back to the settings screen.
	 */
	function db_dr_back() {
		wp_safe_redirect( admin_url( 'tools.php?page=db-domainreg' ) );
		exit;
	}

	/**
	 * Common guard for the admin-post handlers.
	 *
	 * @param string $nonce Nonce action.
	 */
	function db_dr_guard( $nonce ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.', 403 );
		}
		check_admin_referer( $nonce );
	}
}

add_action(
	'admin_post_db_dr_save',
	function () {
		db_dr_guard( 'db_dr_save' );
		$in = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated field by field below.

		// Credentials first, so the launch check sees the new values.
		foreach ( array( 'live', 'staging' ) as $e ) {
			foreach ( array( 'identifier', 'secret' ) as $part ) {
				if ( db_dr_credential_in_config( $e, $part ) ) {
					continue;
				}
				$opt = 'db_dr_' . $e . '_' . $part;
				if ( ! empty( $in[ 'clear_' . $e . '_' . $part ] ) ) {
					delete_option( $opt );
					continue;
				}
				$v = isset( $in[ $e . '_' . $part ] ) && is_string( $in[ $e . '_' . $part ] ) ? trim( $in[ $e . '_' . $part ] ) : '';
				if ( '' === $v ) {
					continue;
				}
				if ( strlen( $v ) > 200 || ! preg_match( '/^[\x21-\x7E]+$/', $v ) ) {
					db_dr_notice( 'error', ucfirst( $e ) . ' API ' . $part . ' was not saved: it must be printable characters without spaces.' );
					continue;
				}
				update_option( $opt, $v, false );
			}
		}

		$fields = array( 'env', 'live_url', 'staging_url', 'client_group_id', 'owner_user_id', 'currency_id', 'payment_method', 'notice_email', 'nameservers', 'tlds', 'promoted_tlds', 'invoice_name', 'invoice_tax_id', 'invoice_address', 'whmcs_tz', 'enabled', 'accept_order_f', 'accept_order', 'webhook_ips', 'reminder_expiry', 'reminder_invoice', 'ticket_depts' );
		$clean  = array();
		foreach ( $fields as $f ) {
			if ( isset( $in[ $f ] ) && is_string( $in[ $f ] ) ) {
				$clean[ $f ] = $in[ $f ];
			}
		}
		$before          = db_dr_settings();
		list( $s, $err ) = db_dr_validate_settings( $clean, $before );
		// db_dr_validate_settings() checks launch readiness without seeing the credentials; check them now.
		if ( $s['enabled'] && ! db_dr_has_credentials( $s['env'] ) ) {
			$s['enabled'] = false;
			$err[]        = 'Domain registration stays off until the ' . $s['env'] . ' API identifier and secret are saved.';
		}
		update_option( 'db_dr_settings', $s, false );
		// Autoloaded yes/no for pages that only need to know whether registration is live.
		update_option( 'db_dr_on_flag', db_dr_is_on() ? '1' : '0', true );
		foreach ( $err as $e ) {
			db_dr_notice( 'error', $e );
		}
		if ( $before['enabled'] !== $s['enabled'] || $before['env'] !== $s['env'] ) {
			error_log( 'db-domainreg: settings changed by user ' . get_current_user_id() . ': enabled=' . ( $s['enabled'] ? '1' : '0' ) . ' env=' . $s['env'] ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
		db_dr_notice( $err ? 'warn' : 'ok', $err ? 'Settings saved, except the items above.' : 'Settings saved.' );
		db_dr_back();
	}
);

add_action(
	'admin_post_db_dr_test',
	function () {
		db_dr_guard( 'db_dr_test' );
		$env = isset( $_POST['env'] ) && 'live' === $_POST['env'] ? 'live' : 'staging';
		$h   = db_dr_health_check( $env );
		db_dr_notice( $h['ok'] ? 'ok' : 'error', ucfirst( $env ) . ': ' . $h['msg'] . ( $h['currencies'] ? ' Currencies: ' . implode( ', ', $h['currencies'] ) . '.' : '' ) );
		db_dr_back();
	}
);

add_action(
	'admin_post_db_dr_ip',
	function () {
		db_dr_guard( 'db_dr_ip' );
		$out = array( 't' => time() );
		foreach ( array( 'v4' => 'https://api.ipify.org', 'v6' => 'https://api64.ipify.org' ) as $k => $u ) {
			$r = wp_remote_get( $u, array( 'timeout' => 10, 'redirection' => 0 ) );
			$v = is_wp_error( $r ) ? '' : trim( (string) wp_remote_retrieve_body( $r ) );
			if ( false !== filter_var( $v, FILTER_VALIDATE_IP ) ) {
				$is6 = false !== strpos( $v, ':' );
				$out[ $is6 ? 'v6' : 'v4' ] = $v;
			}
		}
		update_option( 'db_dr_server_ip', $out, false );
		db_dr_notice( isset( $out['v4'] ) ? 'ok' : 'error', isset( $out['v4'] ) ? 'Outgoing IP checked.' : 'Could not read the outgoing IP. Try again.' );
		db_dr_back();
	}
);

add_action(
	'admin_post_db_dr_owner',
	function () {
		db_dr_guard( 'db_dr_owner' );
		$s = db_dr_settings();
		if ( $s['owner_user_id'] > 0 ) {
			db_dr_notice( 'warn', 'The owner user already exists (ID ' . $s['owner_user_id'] . ').' );
			db_dr_back();
		}
		$email = isset( $_POST['owner_email'] ) ? sanitize_email( wp_unslash( $_POST['owner_email'] ) ) : '';
		if ( ! is_email( $email ) ) {
			db_dr_notice( 'error', 'Enter a valid owner e-mail address.' );
			db_dr_back();
		}
		$r = db_dr_call(
			'AddUser',
			array(
				'firstname' => 'Domain',
				'lastname'  => 'Brothers',
				'email'     => $email,
				'password2' => wp_generate_password( 40, true, true ),
				'language'  => 'english',
			)
		);
		if ( is_wp_error( $r ) ) {
			db_dr_notice( 'error', 'Owner user not created: ' . $r->get_error_message() );
			db_dr_back();
		}
		$uid = isset( $r['user_id'] ) ? (int) $r['user_id'] : 0;
		if ( $uid > 0 ) {
			$s['owner_user_id'] = $uid;
			update_option( 'db_dr_settings', $s, false );
			db_dr_notice( 'ok', 'Owner user created: ID ' . $uid . '.' );
		} else {
			db_dr_notice( 'warn', 'WHMCS accepted the request but returned no user ID. Look up the user in WHMCS and enter its ID by hand.' );
		}
		db_dr_back();
	}
);
