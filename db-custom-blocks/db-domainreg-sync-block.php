<?php
/**
 * Domain registration: keeping this site in step with WHMCS (guide section 14).
 * Loaded by db-domainreg-block.php.
 *
 * WHMCS is the master copy of prices, clients, orders, invoices and domains. It
 * sends no webhooks, so scheduled jobs ask it and overwrite what we hold:
 *
 *   every 5 minutes (db_dr_fast)
 *     health      GetCurrencies; on failure customers see a banner and no order is sent
 *     payments    captured Stripe payments not yet recorded in WHMCS (retry)
 *     orders      orders paid in the last 48 hours: follow each name until it is Active
 *     prices      GetTLDPricing every 30 minutes; every change is logged
 *   every hour (db_dr_hourly)
 *     renewals    unpaid invoices and expiring names per customer (renewals block)
 *     checkouts   unpaid checkouts older than 7 days are closed here, their open
 *                 Stripe payments cancelled (WHMCS deals with its own unpaid invoice)
 *
 * Conflict rule: if our copy and WHMCS disagree, WHMCS wins and the difference is noted.
 * Tools > Domain registration > Sync shows when each job last ran and what it found.
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------ Schedule */

add_filter(
	'cron_schedules', // phpcs:ignore WordPress.WP.CronInterval -- five minutes is intended (guide section 14).
	function ( $s ) {
		$s['db_dr_5min'] = array( 'interval' => 5 * MINUTE_IN_SECONDS, 'display' => 'Every 5 minutes (domain registration)' );
		return $s;
	}
);

add_action(
	'admin_init',
	function () {
		$s          = db_dr_settings();
		$configured = '' !== ( 'live' === $s['env'] ? $s['live_url'] : $s['staging_url'] ) && db_dr_has_credentials( $s['env'] );
		$next       = wp_next_scheduled( 'db_dr_fast' );
		if ( $configured && ! $next ) {
			wp_schedule_event( time() + 120, 'db_dr_5min', 'db_dr_fast' );
		} elseif ( ! $configured && $next ) {
			wp_unschedule_event( $next, 'db_dr_fast' );
		}
	}
);

/* ------------------------------------------------------------ Sync state */

if ( ! function_exists( 'db_dr_sync_note' ) ) {
	/**
	 * Record that a job ran and what it found (shown on the admin Sync panel).
	 *
	 * @param string $job  Job key.
	 * @param string $note One line; empty keeps the previous note.
	 * @param bool   $ok   Whether the run succeeded.
	 */
	function db_dr_sync_note( $job, $note = '', $ok = true ) {
		$st = get_option( 'db_dr_sync_state', array() );
		$st = is_array( $st ) ? $st : array();
		$st[ $job ] = array(
			't'    => time(),
			'ok'   => (bool) $ok,
			'note' => '' !== $note ? mb_substr( (string) $note, 0, 300 ) : ( isset( $st[ $job ]['note'] ) ? $st[ $job ]['note'] : '' ),
			'at'   => '' !== $note ? time() : ( isset( $st[ $job ]['at'] ) ? (int) $st[ $job ]['at'] : 0 ),
		);
		update_option( 'db_dr_sync_state', $st, false );
	}

	/**
	 * Whether the last health check of the environment in use failed.
	 * The flag is autoloaded, so public pages can ask without a database query.
	 *
	 * @return bool
	 */
	function db_dr_whmcs_down() {
		return '1' === (string) get_option( 'db_dr_down_flag' );
	}

	/**
	 * The 5-minute job.
	 *
	 * @param bool $force Run every part now (admin "Sync now").
	 * @return array<string,string> What each part did.
	 */
	function db_dr_fast_run( $force = false ) {
		$out = array();
		if ( ! db_dr_lock( 'fast_run' ) ) {
			return array( 'all' => 'already running' );
		}
		try {
			$s = db_dr_settings();

			// Health.
			$h = db_dr_health_check();
			update_option( 'db_dr_down_flag', $h['ok'] ? '0' : '1', true );
			db_dr_sync_note( 'health', $h['ok'] ? '' : $h['msg'], $h['ok'] );
			$out['health'] = $h['ok'] ? 'connected' : 'failing: ' . $h['msg'];
			if ( ! $h['ok'] ) {
				if ( db_dr_is_on() ) {
					db_dr_alert( 'WHMCS is not answering (' . $h['msg'] . '). Customers see a "temporarily unavailable" notice and no orders are sent until it recovers.' );
				}
				return $out; // nothing else can work
			}

			// Prices: WHMCS is the only source. Refresh every 30 minutes (or now).
			$last = get_option( 'db_dr_prices_last', array() );
			$age  = is_array( $last ) && isset( $last['t'] ) && ( $last['env'] ?? '' ) === $s['env'] ? time() - (int) $last['t'] : PHP_INT_MAX;
			if ( $s['currency_id'] > 0 && ( $force || $age >= 25 * MINUTE_IN_SECONDS ) ) {
				$p = db_dr_get_pricing( true );
				if ( is_wp_error( $p ) ) {
					db_dr_sync_note( 'prices', $p->get_error_message(), false );
					$out['prices'] = 'failed: ' . $p->get_error_message();
				} else {
					$missing = array_diff( $s['tlds'], array_keys( $p ) );
					db_dr_sync_note( 'prices_run', count( $p ) . ' extensions priced in USD' . ( $missing ? '; no price for ' . implode( ', ', $missing ) : '' ), true );
					$out['prices'] = count( $p ) . ' extensions';
				}
			}

			if ( ! function_exists( 'db_dr_record_payment' ) ) {
				return $out;
			}
			global $wpdb;
			db_dr_ensure_tables();

			// Payments captured by Stripe but not yet recorded in WHMCS.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$ids = (array) $wpdb->get_col( "SELECT pi_id FROM {$wpdb->prefix}db_dr_payments WHERE status = 'captured' OR ( status = 'created' AND attempts > 0 ) ORDER BY updated_at ASC LIMIT 20" );
			$rec = 0;
			foreach ( $ids as $pi ) {
				$rec += 'recorded' === db_dr_record_payment( (string) $pi ) ? 1 : 0;
			}
			db_dr_sync_note( 'payments', $ids ? $rec . ' of ' . count( $ids ) . ' waiting payments recorded' : '', true );
			$out['payments'] = count( $ids ) . ' waiting, ' . $rec . ' recorded';

			// Orders paid in the last 48 hours: follow the names until WHMCS says Active.
			$out['orders'] = db_dr_orders_watch();
		} finally {
			db_dr_unlock( 'fast_run' );
		}
		return $out;
	}

	/**
	 * Follow paid orders until their names are registered (guide: orders:watch).
	 *
	 * @return string Summary.
	 */
	function db_dr_orders_watch() {
		global $wpdb;
		$t = $wpdb->prefix . 'db_dr_checkouts';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		// Twelve days: a transfer can take a week, plus time to notice a stuck one.
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE status = 'paid' AND updated_at > %s ORDER BY updated_at ASC LIMIT 15", gmdate( 'Y-m-d H:i:s', time() - 12 * DAY_IN_SECONDS ) ), ARRAY_A );
		$done = 0;
		$bad  = 0;
		$seen = array();
		$svc  = array();
		$host = function_exists( 'db_dr_hosting_on' ) && db_dr_hosting_on();
		foreach ( $rows as $co ) {
			$cart  = json_decode( (string) $co['cart'], true );
			$reg   = db_dr_cart_reg_names( $cart );
			$xfer  = function_exists( 'db_dr_cart_transfer_names' ) ? db_dr_cart_transfer_names( $cart ) : array();
			$hdoms = array();
			foreach ( ( is_array( $cart ) && ! empty( $cart['lines'] ) && is_array( $cart['lines'] ) ? $cart['lines'] : array() ) as $l ) {
				if ( is_array( $l ) && isset( $l['k'] ) && 'h' === $l['k'] && ! empty( $l['d'] ) ) {
					$hdoms[] = (string) $l['d'];
				}
			}
			if ( ! $reg && ! $xfer && ! $hdoms ) {
				// A renewal or invoice payment: nothing to follow.
				db_dr_update( 'checkouts', array( 'id' => $co['id'] ), array( 'status' => 'active' ) );
				continue;
			}
			$cid = (int) $co['client_id'];
			if ( ( $reg || $xfer ) && ! array_key_exists( $cid, $seen ) ) {
				$r            = db_dr_call( 'GetClientsDomains', array( 'clientid' => $cid, 'limitstart' => 0, 'limitnum' => 250 ) );
				$seen[ $cid ] = is_wp_error( $r ) ? null : array_values( array_filter( db_dr_domains( $r ), function ( $d ) use ( $cid ) { return $d['userid'] === $cid; } ) );
			}
			if ( ( $reg || $xfer ) && null === $seen[ $cid ] ) {
				continue; // WHMCS did not answer: try again in five minutes
			}
			if ( $hdoms && $host && ! array_key_exists( $cid, $svc ) ) {
				$r           = db_dr_call( 'GetClientsProducts', array( 'clientid' => $cid ) );
				$svc[ $cid ] = is_wp_error( $r ) ? array() : array_values( array_filter( db_dr_services( $r ), function ( $x ) use ( $cid ) { return $x['userid'] === $cid; } ) );
			}
			$sent = is_array( $cart ) && ! empty( $cart['sent'] ) && is_array( $cart['sent'] ) ? $cart['sent'] : array();
			// Age from when we first saw the payment: saving our notes moves updated_at.
			$paid = is_array( $cart ) && ! empty( $cart['paid_ts'] ) ? (int) $cart['paid_ts'] : (int) strtotime( $co['updated_at'] . ' UTC' );
			$p    = db_dr_order_progress( $reg, $xfer, $hdoms, ( $reg || $xfer ) ? $seen[ $cid ] : array(), ( $hdoms && $host ) ? $svc[ $cid ] : array(), time() - $paid, $sent );
			foreach ( $p['send'] as $key => $names ) {
				list( $subject, $body ) = db_dr_order_mail( $key, $names, (int) $co['order_id'] );
				db_dr_mail( $co['email'], $subject, $body );
				$sent[] = $key;
				if ( in_array( $key, array( 'reg_problem', 'reg_slow', 'xfer_failed', 'xfer_slow', 'hosting_slow' ), true ) ) {
					db_dr_alert( 'Order ' . (int) $co['order_id'] . ' needs attention (' . $key . '): ' . implode( ', ', $names ) . '. Check it in WHMCS, then complete it or refund the customer.' );
				}
			}
			$set = array();
			if ( is_array( $cart ) && ( $p['send'] || empty( $cart['paid_ts'] ) ) ) {
				$cart['paid_ts'] = $paid;
				$cart['sent']    = array_values( array_unique( $sent ) );
				$set['cart']     = wp_json_encode( $cart );
			}
			if ( 'paid' !== $p['status'] ) {
				$set['status']     = $p['status'];
				$set['last_error'] = $p['problem'];
				'active' === $p['status'] ? $done++ : $bad++;
			}
			if ( $set ) {
				db_dr_update( 'checkouts', array( 'id' => $co['id'] ), $set );
			}
		}
		db_dr_sync_note( 'orders', $rows ? count( $rows ) . ' paid orders followed: ' . $done . ' now active, ' . $bad . ' need attention' : '', true );
		return count( $rows ) . ' followed, ' . $done . ' active, ' . $bad . ' need attention';
	}

	/**
	 * Close unpaid checkouts older than 7 days and cancel their open Stripe payments.
	 *
	 * @return int How many were closed.
	 */
	function db_dr_checkouts_expire() {
		if ( ! function_exists( 'db_dr_ensure_tables' ) ) {
			return 0;
		}
		global $wpdb;
		db_dr_ensure_tables();
		$t = $wpdb->prefix . 'db_dr_checkouts';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT id FROM {$t} WHERE status = 'awaiting_payment' AND created_at < %s LIMIT 50", gmdate( 'Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS ) ), ARRAY_A );
		$n    = 0;
		foreach ( $rows as $co ) {
			if ( '' !== db_dr_pending_payment( $co + array( 'id' => $co['id'] ) ) ) {
				continue; // a payment is in flight: leave it alone
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$open  = (array) $wpdb->get_col( $wpdb->prepare( "SELECT pi_id FROM {$wpdb->prefix}db_dr_payments WHERE checkout_id = %s AND status = 'created'", $co['id'] ) );
			$clear = true;
			foreach ( $open as $pi ) {
				$x = db_dr_stripe( 'POST', '/v1/payment_intents/' . rawurlencode( $pi ) . '/cancel' );
				if ( is_wp_error( $x ) || 'canceled' !== ( $x['status'] ?? '' ) ) {
					$clear = false;
					continue;
				}
				db_dr_update( 'payments', array( 'pi_id' => $pi ), array( 'status' => 'canceled' ) );
			}
			if ( $clear ) {
				db_dr_update( 'checkouts', array( 'id' => $co['id'] ), array( 'status' => 'expired' ) );
				$n++;
			}
		}
		db_dr_sync_note( 'checkouts', $n ? $n . ' unpaid checkouts older than 7 days closed' : '', true );
		return $n;
	}
}

add_action(
	'db_dr_fast',
	function () {
		db_dr_fast_run();
	}
);
add_action(
	'db_dr_hourly',
	function () {
		db_dr_checkouts_expire();
		db_dr_sync_note( 'renewals', '', true );
	},
	40
);

/* ------------------------------------------------------- Customer banner */

// On the registration pages while WHMCS is not answering.
add_filter(
	'the_content',
	function ( $content ) {
		$post = get_post();
		if ( ! $post || ! db_dr_whmcs_down() || ! is_singular() || ! in_the_loop() || ! has_shortcode( (string) $post->post_content, 'db_domain_register' ) ) {
			return $content;
		}
		return '<p class="dbdr-down" role="status" style="max-width:880px;margin:0 auto 16px;padding:12px 16px;border-radius:10px;background:#fff7e6;border:1px solid #f5c26b">Domain services are temporarily unavailable. Searching and ordering will be back shortly; your cart is saved.</p>' . $content;
	},
	5
);

/* --------------------------------------------------------- Admin: Sync */

add_action(
	'admin_post_db_dr_sync_now',
	function () {
		db_dr_guard( 'db_dr_sync_now' );
		$out = db_dr_fast_run( true );
		if ( db_dr_is_on() ) {
			$out['checkouts'] = db_dr_checkouts_expire() . ' closed';
			if ( function_exists( 'db_dr_renewals_run' ) ) {
				$out['renewals'] = db_dr_renewals_run( 10 ) . ' customers checked';
			}
		}
		$parts = array();
		foreach ( $out as $k => $v ) {
			$parts[] = $k . ': ' . $v;
		}
		db_dr_notice( isset( $out['health'] ) && 0 === strpos( $out['health'], 'failing' ) ? 'error' : 'ok', 'Sync finished. ' . implode( ' | ', $parts ) );
		db_dr_back();
	}
);

if ( ! function_exists( 'db_dr_admin_sync_section' ) ) {
	/**
	 * Sync panel on Tools > Domain registration: job times, and the price list
	 * exactly as WHMCS returned it.
	 */
	function db_dr_admin_sync_section() {
		$st   = get_option( 'db_dr_sync_state', array() );
		$st   = is_array( $st ) ? $st : array();
		$jobs = array(
			'health'     => array( 'Connection check', '5 min' ),
			'prices_run' => array( 'Prices from WHMCS', '30 min' ),
			'prices'     => array( 'Last price change', '' ),
			'payments'   => array( 'Payments recorded in WHMCS', '5 min' ),
			'orders'     => array( 'Paid orders followed until active', '5 min' ),
			'renewals'   => array( 'Renewal invoices and expiring names', 'hourly' ),
			'checkouts'  => array( 'Old unpaid checkouts closed', 'hourly' ),
		);
		$fast = wp_next_scheduled( 'db_dr_fast' );
		$hour = wp_next_scheduled( 'db_dr_hourly' );
		echo '<h2>Sync with WHMCS</h2><p style="max-width:860px">WHMCS is the master copy of prices, orders, invoices and domains. These jobs read it and overwrite what this site holds. ';
		echo 'Next 5-minute run: <strong>' . esc_html( $fast ? human_time_diff( $fast ) . ( $fast < time() ? ' overdue' : '' ) : 'not scheduled (save the API address and keys first)' ) . '</strong>; next hourly run: <strong>' . esc_html( $hour ? human_time_diff( $hour ) . ( $hour < time() ? ' overdue' : '' ) : 'not scheduled' ) . '</strong>.</p>';
		if ( ( $fast && $fast < time() - 15 * MINUTE_IN_SECONDS ) || ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON && ! $st ) ) {
			echo '<div class="notice notice-warning inline"><p>The scheduled jobs are not running on time. This site sets <code>DISABLE_WP_CRON</code>, so the server must call <code>wp-cron.php</code> every minute (Hostinger hPanel &gt; Advanced &gt; Cron jobs).</p></div>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:8px 0 12px">';
		wp_nonce_field( 'db_dr_sync_now' );
		echo '<input type="hidden" name="action" value="db_dr_sync_now"><button class="button button-primary"' . ( db_dr_has_credentials( db_dr_settings()['env'] ) ? '' : ' disabled' ) . '>Sync now</button></form>';
		echo '<table class="widefat striped" style="max-width:1100px"><thead><tr><th>Job</th><th>Every</th><th>Last run</th><th>Result</th><th>Last finding</th></tr></thead><tbody>';
		foreach ( $jobs as $k => $j ) {
			$r = isset( $st[ $k ] ) ? $st[ $k ] : null;
			echo '<tr><td>' . esc_html( $j[0] ) . '</td><td>' . esc_html( $j[1] ) . '</td><td>' . esc_html( $r ? human_time_diff( (int) $r['t'] ) . ' ago' : 'never' ) . '</td><td>' . ( $r ? ( $r['ok'] ? 'OK' : '<strong style="color:#b42318">Failed</strong>' ) : '—' ) . '</td><td>' . esc_html( $r && '' !== $r['note'] ? $r['note'] . ( ! empty( $r['at'] ) ? ' (' . human_time_diff( (int) $r['at'] ) . ' ago)' : '' ) : '—' ) . '</td></tr>';
		}
		echo '</tbody></table>';

		$last = get_option( 'db_dr_prices_last', array() );
		echo '<h3>Price list from WHMCS</h3>';
		if ( ! is_array( $last ) || empty( $last['prices'] ) ) {
			echo '<p>No price list has been read from WHMCS yet. Prices on the site come only from WHMCS (<code>GetTLDPricing</code>); until the keys and the USD currency ID are saved, no price is shown and nothing can be ordered.</p>';
			return;
		}
		echo '<p class="description">Read ' . esc_html( human_time_diff( (int) $last['t'] ) ) . ' ago from the ' . esc_html( (string) $last['env'] ) . ' WHMCS. These are the prices customers see; change them in WHMCS, not here.</p>';
		echo '<table class="widefat striped" style="max-width:860px"><thead><tr><th>Extension</th><th>Register</th><th>Renew (1 yr)</th><th>Transfer (1 yr)</th><th>Privacy offered</th></tr></thead><tbody>';
		foreach ( $last['prices'] as $tld => $p ) {
			$reg = array();
			foreach ( (array) $p['register'] as $y => $v ) {
				$reg[] = (int) $y . ' yr ' . db_dr_money( $v );
			}
			echo '<tr><td><strong>' . esc_html( $tld ) . '</strong></td><td>' . esc_html( implode( ', ', $reg ) ) . '</td><td>' . esc_html( isset( $p['renew'][1] ) ? db_dr_money( $p['renew'][1] ) : '—' ) . '</td><td>' . esc_html( isset( $p['transfer'][1] ) ? db_dr_money( $p['transfer'][1] ) : '—' ) . '</td><td>' . ( ! empty( $p['addons']['idprotect'] ) ? 'Yes' : 'No' ) . '</td></tr>';
		}
		$missing = array_diff( db_dr_settings()['tlds'], array_keys( $last['prices'] ) );
		echo '</tbody></table>' . ( $missing ? '<p><strong>No USD price in WHMCS for:</strong> ' . esc_html( implode( ', ', $missing ) ) . '. These extensions are not offered until Host IT Smart prices them.</p>' : '' );
	}
}

if ( ! function_exists( 'db_dr_order_mail' ) ) {
	/**
	 * Subject and text of each order e-mail (Domain Brothers only; WHMCS e-mails are off).
	 *
	 * @param string   $key      E-mail key from db_dr_order_progress().
	 * @param string[] $names    Names concerned.
	 * @param int      $order_id Order number.
	 * @return array{0:string,1:string}
	 */
	function db_dr_order_mail( $key, array $names, $order_id ) {
		$list = implode( ', ', $names );
		$one  = 1 === count( $names );
		$my   = db_dr_url( 'domains' );
		switch ( $key ) {
			case 'registered':
				return array( ( $one ? $names[0] . ' is' : 'Your ' . count( $names ) . ' domains are' ) . ' registered', 'Good news: ' . $list . ( $one ? ' is' : ' are' ) . " registered and active.\n\nSet name servers, contacts and renewals in My domains:\n" . $my );
			case 'transferred':
				return array( ( $one ? $names[0] . ' has' : 'Your ' . count( $names ) . ' domains have' ) . ' moved to Domain Brothers', 'The transfer of ' . $list . " is complete. One year has been added to the expiry date, and the name servers are unchanged, so your website and e-mail keep working.\n\nManage " . ( $one ? 'it' : 'them' ) . " in My domains:\n" . $my );
			case 'xfer_failed':
				return array( 'Your transfer of ' . $list . ' did not complete', 'The transfer of ' . $list . " did not complete. The usual reasons are a wrong authorisation code, a transfer lock still on at the current registrar, or the current registrar refusing the transfer.\n\nOur team has been told and will e-mail you about the next step. If the transfer cannot go ahead, you will be refunded for " . ( $one ? 'it' : 'those names' ) . '.' );
			case 'xfer_slow':
				return array( 'An update on your transfer of ' . $list, 'The transfer of ' . $list . " is taking longer than usual. If your current registrar sent you an e-mail to approve the transfer, approving it finishes the transfer.\n\nOur team is checking it and will e-mail you." );
			case 'hosting_ready':
				return array( 'Your hosting is ready', 'Your hosting for ' . $list . " is set up and ready.\n\nOpen My hosting to reach your control panel:\n" . db_dr_url( 'myhosting' ) . "\n\nNeed your control panel log-in details? Reply to this e-mail and we will send them." );
			case 'hosting_slow':
				return array( 'An update on your hosting order ' . (int) $order_id, 'Setting up your hosting for ' . $list . " is taking longer than usual. Our team is looking at it now and will e-mail you." );
			case 'reg_problem':
			case 'reg_slow':
			default:
				return array( 'An update on your order ' . (int) $order_id, 'We received your payment, but registering ' . $list . " is taking longer than usual.\n\nOur team is looking at it now and will e-mail you. If a name cannot be registered, you will be refunded in full." );
		}
	}
}
