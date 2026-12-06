<?php
/**
 * Change the sign-in e-mail address.
 *
 * Steps: the person confirms it is them (the existing 6-digit step-up), types the new address, we
 * send a 6-digit code to the NEW address and a notice to the OLD one, they enter the code, and then
 * the address changes everywhere: our own tables, the WHMCS client and the open sessions.
 *
 * WHMCS is updated first, so a failure there leaves nothing half changed. A new address that
 * already has an account is refused (accounts are not merged).
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'db_ace_tables' ) ) {
	/**
	 * Table => column pairs that hold the customer's address and must follow it. Pure.
	 * Orders and offers are business records, but the customer's history is found by this address,
	 * so the contact address moves with the account.
	 *
	 * @param string $prefix  Database prefix.
	 * @param string $orders  Orders table name ('' when not installed).
	 * @param string $deals   Offers table name ('' when not installed).
	 * @return array<string,string>
	 */
	function db_ace_tables( $prefix, $orders = '', $deals = '' ) {
		$map = array(
			$prefix . 'db_accounts'         => 'email',
			$prefix . 'db_wl_items'         => 'email',
			$prefix . 'db_wl_notes'         => 'email',
			$prefix . 'db_wl_prefs'         => 'email',
			$prefix . 'db_wl_sessions'      => 'email',
			$prefix . 'db_saved_searches'   => 'email',
			$prefix . 'db_checkout_reminders' => 'email',
			$prefix . 'db_dr_clients'       => 'email',
			$prefix . 'db_dr_carts'         => 'email',
			$prefix . 'db_dr_checkouts'     => 'email',
			$prefix . 'db_dr_payments'      => 'email',
			$prefix . 'db_dr_renewals'      => 'email',
			$prefix . 'db_dr_searches'      => 'email',
		);
		if ( '' !== $orders ) {
			$map[ $orders ] = 'buyer_email';
		}
		if ( '' !== $deals ) {
			$map[ $deals ] = 'buyer_email';
		}
		return $map;
	}
}

if ( ! function_exists( 'db_ace_validate' ) ) {
	/**
	 * Why a new address cannot be used, or '' when it can. Pure (the format check is injected).
	 *
	 * @param string $old     Current address.
	 * @param string $new     Wanted address.
	 * @param bool   $is_mail Result of is_email() for $new.
	 * @return string
	 */
	function db_ace_validate( $old, $new, $is_mail ) {
		$new = strtolower( trim( (string) $new ) );
		if ( '' === $new || ! $is_mail || strlen( $new ) > 190 ) {
			return 'Enter a valid e-mail address.';
		}
		if ( $new === strtolower( trim( (string) $old ) ) ) {
			return 'That is already your sign-in e-mail.';
		}
		return '';
	}
}

if ( ! function_exists( 'db_ace_mask' ) ) {
	/** "j***@example.com". Pure. */
	function db_ace_mask( $email ) {
		return (string) preg_replace( '/(^.).*(@.*$)/', '$1***$2', (string) $email );
	}
}

if ( ! function_exists( 'db_ace_hash' ) ) {
	/** Hash of a code, bound to the old and new address so it works for nothing else. Pure. */
	function db_ace_hash( $code, $old, $new, $salt ) {
		return hash_hmac( 'sha256', preg_replace( '/\D/', '', (string) $code ) . '|' . strtolower( $old ) . '|' . strtolower( $new ), (string) $salt );
	}
}

if ( ! function_exists( 'db_ace_check' ) ) {
	/**
	 * Judges a typed code against a pending change. Pure.
	 *
	 * @param array|false $p     Pending record: new, hash, exp, tries.
	 * @param string      $code  Typed code.
	 * @param string      $old   Current address.
	 * @param int         $now   Time.
	 * @param string      $salt  Salt.
	 * @return string 'ok', 'none', 'expired', 'locked' or 'wrong'.
	 */
	function db_ace_check( $p, $code, $old, $now, $salt ) {
		if ( ! is_array( $p ) || empty( $p['new'] ) || empty( $p['hash'] ) ) {
			return 'none';
		}
		if ( (int) $p['exp'] < (int) $now ) {
			return 'expired';
		}
		if ( (int) $p['tries'] >= 5 ) {
			return 'locked';
		}
		return hash_equals( (string) $p['hash'], db_ace_hash( $code, $old, (string) $p['new'], $salt ) ) ? 'ok' : 'wrong';
	}
}

if ( ! function_exists( 'db_ace_key' ) ) {
	/** Transient name for the pending change of a session. Pure. */
	function db_ace_key( $token ) {
		return preg_match( '/^[0-9a-f]{64}$/', (string) $token ) ? 'db_ace_' . substr( hash( 'sha256', (string) $token ), 0, 32 ) : '';
	}
}

if ( ! function_exists( 'db_ace_token' ) ) {
	function db_ace_token() {
		return defined( 'DB_WL_COOKIE' ) && isset( $_COOKIE[ DB_WL_COOKIE ] ) ? (string) $_COOKIE[ DB_WL_COOKIE ] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	}
}

if ( ! function_exists( 'db_ace_start' ) ) {
	/**
	 * Sends the code to the new address and a notice to the old one.
	 *
	 * @param string $old Current address.
	 * @param string $new Wanted address.
	 * @return string '' on success, otherwise a message for the customer.
	 */
	function db_ace_start( $old, $new ) {
		$new = strtolower( trim( (string) $new ) );
		$err = db_ace_validate( $old, $new, (bool) is_email( $new ) );
		if ( '' !== $err ) {
			return $err;
		}
		$key = db_ace_key( db_ace_token() );
		if ( '' === $key || ! function_exists( 'db_wl_allow' ) || ! db_wl_allow( 'ace:' . strtolower( $old ), 5, HOUR_IN_SECONDS ) ) {
			return '' === $key ? 'Sign in again and retry.' : 'Too many tries. Please try again in an hour.';
		}
		$code = (string) wp_rand( 100000, 999999 );
		set_transient( $key, array( 'new' => $new, 'hash' => db_ace_hash( $code, $old, $new, wp_salt( 'auth' ) ), 'exp' => time() + 15 * MINUTE_IN_SECONDS, 'tries' => 0 ), 15 * MINUTE_IN_SECONDS );
		wp_mail( $new, 'Your Domain Brothers code', "Your code to confirm this new sign-in e-mail is: {$code}\n\nIt works for 15 minutes. If you did not ask for it, ignore this message.\n" );
		wp_mail( $old, 'A sign-in e-mail change was requested', 'Someone asked to change the sign-in e-mail of your Domain Brothers account to ' . db_ace_mask( $new ) . ".\n\nNothing changes unless the code sent to that address is entered. If this was not you, contact us straight away:\n" . home_url( '/contact-us/' ) . "\n" );
		if ( function_exists( 'db_acct_audit' ) ) {
			db_acct_audit( $old, 'email_change_start' );
		}
		return '';
	}
}

if ( ! function_exists( 'db_ace_apply' ) ) {
	/**
	 * Moves every record from $old to $new. WHMCS first; stops at the first failure.
	 *
	 * @param string $old Current address.
	 * @param string $new New address.
	 * @param int    $cid WHMCS client id (0 when the customer has none yet).
	 * @return string '' on success, else a message.
	 */
	function db_ace_apply( $old, $new, $cid ) {
		global $wpdb;
		if ( function_exists( 'db_acct_row' ) && db_acct_row( $new ) ) {
			return 'That address already has an account. Use another address, or sign in to that account.';
		}
		if ( function_exists( 'db_dr_client_row' ) && db_dr_client_row( $new ) ) {
			return 'That address already has an account. Use another address, or sign in to that account.';
		}
		if ( $cid > 0 && function_exists( 'db_dr_call' ) ) {
			$r = db_dr_call( 'UpdateClient', array( 'clientid' => $cid, 'email' => $new ) );
			if ( is_wp_error( $r ) ) {
				return function_exists( 'db_dr_customer_wp_error' ) ? db_dr_customer_wp_error( $r )->get_error_message() : 'We could not change the e-mail right now.';
			}
		}
		$orders = function_exists( 'db_orders_table' ) ? (string) db_orders_table() : '';
		$deals  = function_exists( 'db_deal_table' ) ? (string) db_deal_table( 'deals' ) : '';
		foreach ( db_ace_tables( $wpdb->prefix, $orders, $deals ) as $table => $col ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( $table !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) {
				continue;
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET {$col} = %s WHERE {$col} = %s", $new, $old ) );
		}
		// Sign every other browser out; this one stays signed in under the new address.
		$mine = hash( 'sha256', db_ace_token() );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}db_wl_sessions WHERE email = %s AND token_hash <> %s", $new, $mine ) );
		return '';
	}
}

if ( ! function_exists( 'db_ace_confirm' ) ) {
	/**
	 * Checks the code and applies the change.
	 *
	 * @param string $old  Current address.
	 * @param int    $cid  WHMCS client id.
	 * @param string $code Typed code.
	 * @return array{0:bool,1:string} Success and message.
	 */
	function db_ace_confirm( $old, $cid, $code ) {
		$key = db_ace_key( db_ace_token() );
		$p   = '' === $key ? false : get_transient( $key );
		$res = db_ace_check( $p, $code, $old, time(), wp_salt( 'auth' ) );
		if ( 'ok' !== $res ) {
			if ( 'wrong' === $res && is_array( $p ) ) {
				++$p['tries'];
				set_transient( $key, $p, max( 60, (int) $p['exp'] - time() ) );
			}
			$msgs = array( 'none' => 'Ask for a new code first.', 'expired' => 'That code expired. Ask for a new one.', 'locked' => 'Too many wrong codes. Ask for a new one.', 'wrong' => 'That code did not work. Check it and try again.' );
			return array( false, $msgs[ $res ] ?? $msgs['wrong'] );
		}
		$new = strtolower( (string) $p['new'] );
		$err = db_ace_apply( $old, $new, (int) $cid );
		if ( '' !== $err ) {
			return array( false, $err );
		}
		delete_transient( $key );
		if ( function_exists( 'db_acct_audit' ) ) {
			db_acct_audit( $new, 'email_changed' );
		}
		wp_mail( $old, 'Your sign-in e-mail was changed', 'The sign-in e-mail of your Domain Brothers account is now ' . db_ace_mask( $new ) . ".\n\nIf this was not you, contact us straight away:\n" . home_url( '/contact-us/' ) . "\n" );
		wp_mail( $new, 'Your sign-in e-mail was changed', "This address is now your Domain Brothers sign-in e-mail. Use it the next time you sign in.\n" );
		return array( true, 'Your sign-in e-mail is now ' . $new . '.' );
	}
}

if ( ! function_exists( 'db_ace_card_html' ) ) {
	/**
	 * The "sign-in e-mail" card for the account details page.
	 *
	 * @param string $email Current address.
	 * @param string $url   Form target.
	 * @return string
	 */
	function db_ace_card_html( $email, $url ) {
		$pending = get_transient( db_ace_key( db_ace_token() ) );
		$h       = '<section class="dbdr-card dbace" aria-labelledby="dbace-h"><h3 id="dbace-h">Sign-in e-mail</h3>'
			. '<p>Current: <strong>' . esc_html( $email ) . '</strong> <span class="dbdr-pill dbdr-pill--ok">Verified</span></p>';
		if ( ! function_exists( 'db_acct_stepup_ok' ) || ! db_acct_stepup_ok() ) {
			return $h . '<p class="dbdr-help">Confirm it is you with the code above to change this address.</p></section>';
		}
		if ( is_array( $pending ) && ! empty( $pending['new'] ) ) {
			$h .= '<p class="dbdr-help">We sent a 6-digit code to <strong>' . esc_html( db_ace_mask( (string) $pending['new'] ) ) . '</strong>. It works for 15 minutes.</p>'
				. '<form method="post" action="' . esc_url( $url ) . '" class="dbace-f">' . db_dr_form_fields( 'acct_email_confirm' )
				. '<label for="dbace-code">Code</label> <input id="dbace-code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required> <button type="submit" class="dbdr-btn dbdr-btn--sm">Change my e-mail</button></form>';
		}
		return $h . '<form method="post" action="' . esc_url( $url ) . '" class="dbace-f">' . db_dr_form_fields( 'acct_email_start' )
			. '<label for="dbace-new">New sign-in e-mail</label> <input id="dbace-new" name="new_email" type="email" autocomplete="email" maxlength="190" required> <button type="submit" class="dbdr-btn dbdr-btn--sm dbdr-btn--ghost">Send a code to the new address</button></form>'
			. '<p class="dbdr-help">We also tell the old address. You stay signed in here; other browsers are signed out.</p>'
			. '<style>.dbace-f{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin:10px 0}.dbace input{min-height:44px;padding:0 12px;border:1.5px solid #c9ced6;border-radius:10px}</style></section>';
	}
}
