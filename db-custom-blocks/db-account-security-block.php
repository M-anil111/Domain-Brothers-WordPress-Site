<?php
/**
 * Security for profile changes.
 *
 *   - Step-up check: changing account details needs a code e-mailed to the account address
 *     within the last 10 minutes. Signing in counts (the code you just used), so a customer who
 *     just signed in is not asked twice. The flag lives with the session, never in a cookie.
 *   - Audit log: who (hashed), what kind of change, when, from which address (hashed).
 *     No old or new values and no codes are stored.
 *   - Notice: an e-mail to the address on file after every change.
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'db_acct_stepup_key' ) ) {
	/**
	 * Transient name for a session token ('' when the token is not a valid session token).
	 * Pure.
	 *
	 * @param string $token Session cookie value.
	 * @return string
	 */
	function db_acct_stepup_key( $token ) {
		return preg_match( '/^[0-9a-f]{64}$/', (string) $token ) ? 'db_stepup_' . substr( hash( 'sha256', (string) $token ), 0, 32 ) : '';
	}
}

if ( ! function_exists( 'db_acct_stepup_ok' ) ) {
	/** Whether this session confirmed itself within the last 10 minutes. */
	function db_acct_stepup_ok() {
		$key = db_acct_stepup_key( defined( 'DB_WL_COOKIE' ) && isset( $_COOKIE[ DB_WL_COOKIE ] ) ? (string) $_COOKIE[ DB_WL_COOKIE ] : '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		return '' !== $key && false !== get_transient( $key );
	}
}

if ( ! function_exists( 'db_acct_stepup_grant' ) ) {
	/** Marks this session as confirmed for 10 minutes. */
	function db_acct_stepup_grant() {
		$key = db_acct_stepup_key( defined( 'DB_WL_COOKIE' ) && isset( $_COOKIE[ DB_WL_COOKIE ] ) ? (string) $_COOKIE[ DB_WL_COOKIE ] : '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( '' !== $key ) {
			set_transient( $key, 1, 10 * MINUTE_IN_SECONDS );
		}
	}
}

if ( ! function_exists( 'db_acct_audit_install' ) ) {
	/** Creates the audit table once. */
	function db_acct_audit_install() {
		global $wpdb;
		if ( '1' === get_option( 'db_acct_audit_v' ) ) {
			return;
		}
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$cs = $wpdb->get_charset_collate();
		dbDelta( "CREATE TABLE {$wpdb->prefix}db_acct_audit (
			id         BIGINT       NOT NULL AUTO_INCREMENT,
			email_hash CHAR(64)     NOT NULL,
			field      VARCHAR(40)  NOT NULL,
			ip_hash    CHAR(64)     NOT NULL,
			created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY idx_email (email_hash, id)
		) {$cs};" );
		update_option( 'db_acct_audit_v', '1', false );
	}
}

if ( ! function_exists( 'db_acct_audit' ) ) {
	/**
	 * Writes one audit row. Only the kind of change is kept (name, details, stepup), hashed
	 * identifiers, and no values.
	 *
	 * @param string $email E-mail of the account.
	 * @param string $field Kind of change.
	 */
	function db_acct_audit( $email, $field ) {
		global $wpdb;
		db_acct_audit_install();
		$ip = function_exists( 'db_wl_ip' ) ? (string) db_wl_ip() : '';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->insert(
			$wpdb->prefix . 'db_acct_audit',
			array(
				'email_hash' => hash( 'sha256', strtolower( (string) $email ) . wp_salt( 'auth' ) ),
				'field'      => substr( preg_replace( '/[^a-z_]/', '', strtolower( (string) $field ) ), 0, 40 ),
				'ip_hash'    => hash( 'sha256', $ip . wp_salt( 'auth' ) ),
			)
		);
		// Keep a year; trim now and then rather than on every write.
		if ( 1 === wp_rand( 1, 50 ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}db_acct_audit WHERE created_at < %s", gmdate( 'Y-m-d H:i:s', time() - 365 * DAY_IN_SECONDS ) ) );
		}
	}
}

if ( ! function_exists( 'db_acct_notify_change' ) ) {
	/**
	 * E-mail to the address on file after a change.
	 *
	 * @param string $email Account e-mail.
	 */
	function db_acct_notify_change( $email ) {
		if ( ! is_email( $email ) ) {
			return;
		}
		$body = "Your Domain Brothers account details were changed.\n\nIf this was you, there is nothing to do.\n\nIf it was not you, sign in and review your details, and contact us straight away:\n"
			. db_rf_link( 'account-help' ) . "\n";
		wp_mail( $email, 'Your Domain Brothers account details were changed', $body );
	}
}

if ( ! function_exists( 'db_acct_stepup_html' ) ) {
	/**
	 * The "confirm it is you" box shown above the profile form, or a short note when confirmed.
	 *
	 * @param string $email   Account e-mail.
	 * @param string $action  Form target URL.
	 * @return string
	 */
	function db_acct_stepup_html( $email, $action ) {
		if ( db_acct_stepup_ok() ) {
			return '<p class="dbdr-help dbsu-ok" role="status">&#10003; Confirmed. You can change your details for the next 10 minutes.</p>';
		}
		$masked = preg_replace( '/(^.).*(@.*$)/', '$1***$2', (string) $email );
		return '<section class="dbsu" aria-labelledby="dbsu-h"><h3 id="dbsu-h">Confirm it is you to change your details</h3>'
			. '<p class="dbdr-help">For your security we send a 6-digit code to ' . esc_html( (string) $masked ) . '. It works for 10 minutes.</p>'
			. '<form method="post" action="' . esc_url( $action ) . '" class="dbsu-send">' . db_dr_form_fields( 'stepup_send' ) . '<button type="submit" class="dbdr-btn dbdr-btn--ghost">Send me a code</button></form>'
			. '<form method="post" action="' . esc_url( $action ) . '" class="dbsu-check">' . db_dr_form_fields( 'stepup_check' )
			. '<label for="dbsu-code">Code</label> <input id="dbsu-code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required> <button type="submit" class="dbdr-btn">Confirm</button></form>'
			. '<style>.dbsu{margin:0 0 20px;padding:18px;border:1px solid #d9dee7;border-radius:14px;background:#f8fafc}.dbsu h3{margin:0 0 6px;font-size:18px}.dbsu form{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin:10px 0 0}.dbsu input{min-height:44px;padding:0 12px;border:1.5px solid #c9ced6;border-radius:8px;font-size:18px;letter-spacing:.2em;width:9ch}.dbsu-ok{color:#067647;font-weight:700}</style></section>';
	}
}

/* ------------------------------------------------ Account checkup (a card, not a popup) */

if ( ! function_exists( 'db_acct_checkup_due' ) ) {
	/** Whether the checkup card should show: not confirmed in 90 days and not skipped in 14. */
	function db_acct_checkup_due( $email ) {
		return false === get_transient( 'db_ac_chk_' . md5( strtolower( (string) $email ) ) );
	}
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'db/v1',
			'/account/checkup',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => function ( WP_REST_Request $req ) {
					$email = function_exists( 'db_wl_email' ) ? (string) db_wl_email() : '';
					if ( '' === $email || ! function_exists( 'db_wl_same_origin' ) || ! db_wl_same_origin() ) {
						return new WP_REST_Response( array( 'ok' => false ), 403 );
					}
					if ( function_exists( 'db_wl_allow' ) && ! db_wl_allow( 'chk:' . md5( $email ), 20, HOUR_IN_SECONDS ) ) {
						return new WP_REST_Response( array( 'ok' => false ), 429 );
					}
					$body = json_decode( (string) $req->get_body(), true );
					$act  = is_array( $body ) && isset( $body['action'] ) ? (string) $body['action'] : '';
					if ( ! in_array( $act, array( 'ok', 'skip' ), true ) ) {
						return new WP_REST_Response( array( 'ok' => false ), 400 );
					}
					set_transient( 'db_ac_chk_' . md5( strtolower( $email ) ), $act, ( 'ok' === $act ? 90 : 14 ) * DAY_IN_SECONDS );
					if ( 'ok' === $act && function_exists( 'db_acct_audit' ) ) {
						db_acct_audit( $email, 'checkup' );
					}
					$res = new WP_REST_Response( array( 'ok' => true ), 200 );
					$res->header( 'Cache-Control', 'no-store' );
					return $res;
				},
			)
		);
	}
);

if ( ! function_exists( 'db_acct_checkup_html' ) ) {
	/**
	 * The checkup card for the dashboard, or '' when it is not due.
	 *
	 * @param string     $email Signed-in e-mail.
	 * @param array|null $row   Account row (full_name).
	 * @return string
	 */
	function db_acct_checkup_html( $email, $row ) {
		if ( ! db_acct_checkup_due( $email ) ) {
			return '';
		}
		$name = is_array( $row ) ? trim( (string) ( $row['full_name'] ?? '' ) ) : '';
		$edit = function_exists( 'db_dr_url' ) && function_exists( 'db_dr_scope' ) && db_dr_scope()['register'] ? db_dr_url( 'account' ) : add_query_arg( 'tab', 'profile', home_url( '/my-wishlist/' ) );
		return '<section class="db-ac-chk" aria-labelledby="db-ac-chk-h" data-api="' . esc_url( rest_url( 'db/v1/account/checkup' ) ) . '">'
			. '<h2 id="db-ac-chk-h">Account checkup</h2><p>Confirm that your details are correct. We use your name and e-mail to verify ownership and to handle recovery requests.</p>'
			. '<dl><div><dt>Full name</dt><dd>' . ( '' !== $name ? esc_html( $name ) : '<a href="' . esc_url( $edit ) . '">Add your name</a>' ) . '</dd></div><div><dt>E-mail</dt><dd>' . esc_html( $email ) . '</dd></div></dl>'
			. '<p class="db-ac-chk-b"><button type="button" class="db-ac-chk-ok" data-a="ok">Yes, this is correct</button> <button type="button" class="db-ac-chk-skip" data-a="skip">Skip for now</button> <a href="' . esc_url( $edit ) . '">Update details</a></p>'
			. '<style>.db-ac-chk{margin:0 0 24px;padding:20px;border:1px solid #d9dee7;border-radius:16px;background:#fff}.db-ac-chk h2{margin:0 0 6px;font-size:22px}.db-ac-chk dl{margin:12px 0;display:grid;gap:8px}.db-ac-chk dt{font-size:13px;font-weight:700;color:#4b5563}.db-ac-chk dd{margin:0;font-size:17px}'
			. '.db-ac-chk-b{display:flex;flex-wrap:wrap;gap:10px;align-items:center}.db-ac-chk-b button{min-height:46px;padding:0 20px;border-radius:10px;font-weight:700;cursor:pointer}.db-ac-chk-ok{border:0;background:#0b1f3a;color:#fff}.db-ac-chk-skip{border:1.5px solid #0b1f3a;background:#fff;color:#0b1f3a}</style>'
			. '<script>(function(){var s=document.currentScript.parentNode;s.addEventListener("click",function(e){var b=e.target.closest("button[data-a]");if(!b){return;}b.disabled=true;'
			. 'fetch(s.getAttribute("data-api"),{method:"POST",credentials:"same-origin",headers:{"Content-Type":"text/plain"},body:JSON.stringify({action:b.getAttribute("data-a")})}).then(function(r){if(!r.ok){throw new Error("x");}s.remove();}).catch(function(){b.disabled=false;});});})();</script></section>';
	}
}
