<?php
/**
 * Domain registration: renewals. Loaded by db-domainreg-block.php.
 *
 *  - Automatic renewal payments. WHMCS cannot charge our customers' cards, so we
 *    do it with Stripe: a customer who ticked "renew automatically" has their card
 *    saved at their next payment; when WHMCS issues a renewal invoice we e-mail a
 *    notice, charge the card no sooner than a day later, and record the payment
 *    with AddInvoicePayment through the normal recorder. A decline gets a pay link
 *    and one retry after three days.
 *  - Reminders for everyone else: unpaid renewal invoices (14 and 3 days before the
 *    due date, on it, 3 days after) and names with auto-renew off (30 and 7 days
 *    before expiry, and on the day). These are service messages about something the
 *    customer owns, so they do not depend on marketing consent.
 *
 * The hourly job looks at 25 customers per run, least recently checked first.
 * Only pure renewal invoices are ever charged automatically (never a new order).
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------ Tables */

if ( ! function_exists( 'db_dr_install_renewals' ) ) {
	/**
	 * Renewal invoices we are following, and notices already sent.
	 */
	function db_dr_install_renewals() {
		if ( '1' === get_option( 'db_dr_db_v4' ) ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$wpdb->prefix}db_dr_renewals (
			invoice_id BIGINT UNSIGNED NOT NULL,
			email VARCHAR(190) NOT NULL,
			client_id BIGINT UNSIGNED NOT NULL,
			names TEXT NOT NULL,
			amount_cents BIGINT UNSIGNED NOT NULL DEFAULT 0,
			due_ts INT UNSIGNED NOT NULL DEFAULT 0,
			status VARCHAR(20) NOT NULL DEFAULT 'remind',
			charge_after INT UNSIGNED NOT NULL DEFAULT 0,
			attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
			reminded TINYINT UNSIGNED NOT NULL DEFAULT 0,
			last_error VARCHAR(255) NOT NULL DEFAULT '',
			updated_ts INT UNSIGNED NOT NULL DEFAULT 0,
			PRIMARY KEY  (invoice_id),
			KEY client_id (client_id),
			KEY status (status)
		) $c;"
		);
		dbDelta(
			"CREATE TABLE {$wpdb->prefix}db_dr_notices (
			k VARCHAR(80) NOT NULL,
			stage TINYINT UNSIGNED NOT NULL DEFAULT 0,
			updated_ts INT UNSIGNED NOT NULL DEFAULT 0,
			PRIMARY KEY  (k)
		) $c;"
		);
		if ( $wpdb->prefix . 'db_dr_notices' === (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->prefix . 'db_dr_notices' ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			update_option( 'db_dr_db_v4', '1', true );
		}
	}
}
add_action( 'admin_init', 'db_dr_install_renewals' );

/* ------------------------------------------------------ Saved card (Stripe) */

if ( ! function_exists( 'db_dr_autopay_on' ) ) {
	/**
	 * Whether this customer opted in to automatic renewal payments.
	 *
	 * @param string $email Customer.
	 * @return bool
	 */
	function db_dr_autopay_on( $email ) {
		$row = db_dr_client_row( $email );
		return $row && ! empty( $row['autopay'] );
	}

	/**
	 * Stripe customer for a customer who opted in ('' otherwise). Created once per
	 * Stripe mode; a customer made in test mode is never used in live mode.
	 *
	 * @param string $email Customer.
	 * @param string $mode  'test' | 'live'.
	 * @return string
	 */
	function db_dr_autopay_customer( $email, $mode ) {
		$row = db_dr_client_row( $email );
		if ( ! $row || empty( $row['autopay'] ) ) {
			return '';
		}
		if ( '' !== $row['stripe_cus'] ) {
			// A customer saved in the other Stripe mode is left alone: switching the site to
			// test mode for a moment must not wipe a card saved in live mode.
			return $row['stripe_mode'] === $mode ? (string) $row['stripe_cus'] : '';
		}
		$c = db_dr_stripe(
			'POST',
			'/v1/customers',
			array(
				'email'                     => $email,
				'description'               => 'Domain Brothers domain customer',
				'metadata[whmcs_client_id]' => (string) (int) $row['client_id'],
			),
			'dbdr-cus-' . md5( $email . '|' . $mode )
		);
		if ( is_wp_error( $c ) || empty( $c['id'] ) ) {
			return ''; // the payment still works; the card is just not saved this time
		}
		db_dr_client_save( $email, array( 'stripe_cus' => (string) $c['id'], 'stripe_mode' => $mode, 'stripe_pm' => '', 'stripe_card' => '' ) );
		return (string) $c['id'];
	}

	/**
	 * After a verified payment: remember the card the customer agreed to save.
	 *
	 * @param array<string,mixed> $pi  PaymentIntent (expanded with latest_charge).
	 * @param array<string,mixed> $row Payment row.
	 */
	function db_dr_autopay_capture( array $pi, array $row ) {
		if ( empty( $pi['customer'] ) || empty( $pi['payment_method'] ) || 'off_session' !== ( $pi['setup_future_usage'] ?? '' ) ) {
			return;
		}
		// Only cards are charged automatically: a bank debit can stay "processing" for days.
		if ( 'card' !== ( $pi['latest_charge']['payment_method_details']['type'] ?? '' ) ) {
			return;
		}
		$client = db_dr_client_row( $row['email'] );
		if ( ! $client || empty( $client['autopay'] ) || $client['stripe_cus'] !== (string) $pi['customer'] ) {
			return;
		}
		$pm = is_array( $pi['payment_method'] ) ? (string) ( $pi['payment_method']['id'] ?? '' ) : (string) $pi['payment_method'];
		if ( '' !== $pm && $pm !== $client['stripe_pm'] ) {
			db_dr_client_save( $row['email'], array( 'stripe_pm' => $pm, 'stripe_card' => db_dr_card_label( $pi ) ) );
		}
	}

	/**
	 * Plain e-mail from this module.
	 *
	 * @param string $to      Address.
	 * @param string $subject Subject.
	 * @param string $body    Text.
	 */
	function db_dr_mail( $to, $subject, $body, $footer = true ) {
		$text = $body . ( $footer ? "\n\nQuestions? Reply to this e-mail and a person will answer.\n\nDomain Brothers\n" . home_url( '/' ) : '' );
		// Branded HTML like every other Domain Brothers e-mail; plain text only if the template is missing.
		if ( function_exists( 'db_send_branded_email' ) ) {
			db_send_branded_email( $to, $subject, db_dr_text_to_html( $text ) );
			return;
		}
		wp_mail( $to, $subject, $text );
	}
}

/* --------------------------------------------- My domains: automatic payments */

if ( ! function_exists( 'db_dr_autopay_card_html' ) ) {
	/**
	 * Card at the top of My domains.
	 *
	 * @return string
	 */
	function db_dr_autopay_card_html() {
		$email = db_dr_customer_email();
		$row   = '' !== $email ? db_dr_client_row( $email ) : null;
		if ( ! $row ) {
			return '';
		}
		$on   = ! empty( $row['autopay'] );
		$card = (string) $row['stripe_card'];
		$form = function ( $action, $inner ) {
			return '<form method="post" action="' . esc_url( db_dr_url( 'domains' ) ) . '" class="dbdr-inline">' . db_dr_form_fields( $action ) . $inner . '</form>';
		};
		$h = '<section class="dbdr-card" aria-labelledby="dbdr-ap"><h3 id="dbdr-ap">Automatic renewal payments: ' . ( $on ? 'On' : 'Off' ) . '</h3>';
		if ( $on ) {
			$h .= '<p class="dbdr-help">' . ( '' !== $card && '' !== $row['stripe_pm'] ? 'We charge your ' . esc_html( $card ) . ' for renewal invoices. ' : 'Your card will be saved the next time you pay, then used for renewal invoices. ' ) . 'We e-mail you at least a day before every charge. Only domains with auto-renew on get a renewal invoice.</p><div class="dbdr-actions">'
				. $form( 'renew_autopay', '<input type="hidden" name="on" value="0"><button class="dbdr-btn dbdr-btn--sm dbdr-btn--ghost">Turn off</button>' )
				. ( '' !== $row['stripe_pm'] ? $form( 'renew_card_remove', '<button class="dbdr-link">Remove saved card</button>' ) : '' ) . '</div>';
		} else {
			$h .= '<p class="dbdr-help">You pay each renewal invoice yourself; we e-mail reminders. Turn this on to have renewals charged to a saved card, with an e-mail before every charge.</p>'
				. $form( 'renew_autopay', '<label class="dbdr-check"><input type="checkbox" name="consent" value="1" required> <span>Save my card at my next payment and charge it for renewals of my domains at the renewal price shown on each invoice. I can turn this off at any time.</span></label><input type="hidden" name="on" value="1"><button class="dbdr-btn dbdr-btn--sm">Turn on</button>' );
		}
		return $h . '</section>';
	}
}

add_action(
	'template_redirect',
	function () {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['dbdr_action'] ) || ! is_singular() ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
			return;
		}
		$action = sanitize_key( wp_unslash( $_POST['dbdr_action'] ) );
		if ( ! in_array( $action, array( 'renew_autopay', 'renew_card_remove' ), true ) ) {
			return;
		}
		$post = get_post();
		if ( ! $post || ! has_shortcode( (string) $post->post_content, 'db_domain_register' ) ) {
			return;
		}
		$back = db_dr_url( 'domains' );
		if ( ! isset( $_POST['_dbdr'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_dbdr'] ) ), 'dbdr' ) || ( function_exists( 'db_wl_same_origin' ) && ! db_wl_same_origin() ) ) {
			db_dr_flash( 'That form expired. Please try again.' );
			wp_safe_redirect( $back, 303 );
			exit;
		}
		nocache_headers();
		$email = db_dr_customer_email();
		$row   = '' !== $email ? db_dr_client_row( $email ) : null;
		if ( ! $row ) {
			wp_safe_redirect( $back, 303 );
			exit;
		}
		if ( 'renew_autopay' === $action ) {
			$on = ! empty( $_POST['on'] );
			if ( $on && empty( $_POST['consent'] ) ) {
				db_dr_flash( 'Tick the box to turn automatic renewal payments on.' );
			} else {
				db_dr_client_save( $email, array( 'autopay' => $on ? 1 : 0 ) );
				error_log( 'db-domainreg: automatic renewal payments turned ' . ( $on ? 'on' : 'off' ) . ' by client ' . (int) $row['client_id'] ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				db_dr_flash( $on ? 'Automatic renewal payments are on. Your card is saved the next time you pay.' : 'Automatic renewal payments are off. You will get a reminder for each renewal invoice.', 'ok' );
			}
		} else {
			if ( '' !== $row['stripe_pm'] ) {
				db_dr_stripe( 'POST', '/v1/payment_methods/' . rawurlencode( $row['stripe_pm'] ) . '/detach' );
			}
			db_dr_client_save( $email, array( 'autopay' => 0, 'stripe_pm' => '', 'stripe_card' => '' ) );
			db_dr_flash( 'Your saved card was removed and automatic renewal payments are off.', 'ok' );
		}
		wp_safe_redirect( $back, 303 );
		exit;
	},
	5
);

/* --------------------------------------------------------- The hourly job */

if ( ! function_exists( 'db_dr_renewals_run' ) ) {
	/**
	 * Follow renewal invoices and expiring names. Customers with a charge that is
	 * due or was interrupted come first, then those checked longest ago.
	 *
	 * @param int $max Customers per run.
	 * @return int Customers checked.
	 */
	function db_dr_renewals_run( $max = 25 ) {
		if ( ! db_dr_is_on() || ! db_dr_lock( 'renewals_run' ) ) {
			return 0;
		}
		global $wpdb;
		db_dr_install();
		db_dr_install_renewals();
		$n = 0;
		try {
			$now = time();
			// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$urgent  = (array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT email FROM {$wpdb->prefix}db_dr_renewals WHERE status = 'charging' OR ( status IN ('noticed','failed_card') AND charge_after <= %d ) LIMIT %d", $now, (int) $max ) );
			$clients = array();
			foreach ( $urgent as $e ) {
				$c = db_dr_client_row( $e );
				if ( $c && 'ok' === $c['status'] && (int) $c['client_id'] > 0 ) {
					$clients[ $c['email'] ] = $c;
				}
			}
			$rest = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}db_dr_clients WHERE status = 'ok' AND client_id > 0 AND last_scan < %d ORDER BY last_scan ASC LIMIT %d", $now - 6 * HOUR_IN_SECONDS, (int) $max ), ARRAY_A );
			// phpcs:enable
			foreach ( $rest as $c ) {
				if ( count( $clients ) < (int) $max && ! isset( $clients[ $c['email'] ] ) ) {
					$clients[ $c['email'] ] = $c;
				}
			}
			foreach ( $clients as $c ) {
				db_dr_client_save( $c['email'], array( 'last_scan' => time() ) );
				db_dr_renewals_for_client( $c );
				$n++;
			}
		} finally {
			db_dr_unlock( 'renewals_run' );
		}
		return $n;
	}

	/**
	 * Names of the customer's active hosting services (only while hosting is set up).
	 *
	 * @param int $cid Client.
	 * @return string[]|null Null when WHMCS could not be read.
	 */
	function db_dr_active_service_names( $cid ) {
		$s = db_dr_settings();
		if ( empty( $s['hosting_gids'] ) || ! function_exists( 'db_dr_services' ) ) {
			return array();
		}
		$r = db_dr_call( 'GetClientsProducts', array( 'clientid' => (int) $cid, 'limitnum' => 100 ) );
		if ( is_wp_error( $r ) ) {
			return null;
		}
		$out = array();
		foreach ( db_dr_services( $r ) as $x ) {
			if ( $x['userid'] === (int) $cid && 'Active' === $x['status'] && '' !== $x['name'] ) {
				$out[] = $x['name'];
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Update one renewal row.
	 *
	 * @param int                 $iid Invoice.
	 * @param array<string,mixed> $set Columns.
	 * @return bool
	 */
	function db_dr_renewal_set( $iid, array $set ) {
		global $wpdb;
		if ( isset( $set['last_error'] ) ) {
			$set['last_error'] = mb_substr( (string) $set['last_error'], 0, 250 );
		}
		$set['updated_ts'] = time();
		return false !== $wpdb->update( $wpdb->prefix . 'db_dr_renewals', $set, array( 'invoice_id' => (int) $iid ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * One customer: new renewal invoices, due charges, reminders, expiring names.
	 *
	 * @param array<string,mixed> $c Client row.
	 */
	function db_dr_renewals_for_client( array $c ) {
		global $wpdb;
		$t   = $wpdb->prefix . 'db_dr_renewals';
		$cid = (int) $c['client_id'];
		$now = time();
		$tz  = db_dr_settings()['whmcs_tz'];
		$r   = db_dr_call( 'GetInvoices', array( 'userid' => $cid, 'status' => 'Unpaid', 'limitnum' => 50, 'orderby' => 'date', 'order' => 'desc' ) );
		if ( is_wp_error( $r ) ) {
			return; // try again at the next run
		}
		$unpaid = array();
		foreach ( db_dr_invoices( $r ) as $i ) {
			if ( $i['userid'] === $cid ) {
				$unpaid[ $i['id'] ] = $i;
			}
		}
		// A followed invoice missing from the list is closed only after WHMCS confirms it is no
		// longer unpaid (the list is one page, and a long list must not drop an invoice).
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$open = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE client_id = %d AND status IN ('remind','noticed','failed_card','charging')", $cid ), ARRAY_A );
		foreach ( $open as $o ) {
			$oid = (int) $o['invoice_id'];
			if ( isset( $unpaid[ $oid ] ) ) {
				continue;
			}
			$g = db_dr_call( 'GetInvoice', array( 'invoiceid' => $oid ) );
			if ( is_wp_error( $g ) ) {
				continue;
			}
			$gi = db_dr_invoice( $g );
			if ( 'Unpaid' !== $gi['status'] ) {
				db_dr_renewal_set( $oid, array( 'status' => 'closed' ) );
			} elseif ( $gi['userid'] === $cid ) {
				$unpaid[ $oid ] = array( 'id' => $oid, 'userid' => $cid, 'duedate' => (string) ( $g['duedate'] ?? '' ) );
			}
		}
		$svc     = db_dr_active_service_names( $cid );
		if ( null === $svc ) {
			return; // hosting is set up but WHMCS could not list the services: next run
		}
		$mode    = function_exists( 'db_stripe_mode' ) && 'live' === db_stripe_mode() ? 'live' : 'test';
		$autopay = ! empty( $c['autopay'] ) && '' !== $c['stripe_pm'] && '' !== $c['stripe_cus'] && $c['stripe_mode'] === $mode;

		foreach ( $unpaid as $iid => $i ) {
			$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE invoice_id = %d", $iid ), ARRAY_A );
			// phpcs:enable
			if ( ! $row ) {
				$g = db_dr_call( 'GetInvoice', array( 'invoiceid' => $iid ) );
				if ( is_wp_error( $g ) ) {
					continue;
				}
				$inv = db_dr_invoice( $g );
				if ( $inv['userid'] !== $cid ) {
					continue;
				}
				$due   = db_dr_whmcs_ts( $i['duedate'], $tz );
				$names = db_dr_invoice_renewal_names( $inv, $svc );
				$base  = array(
					'invoice_id'   => $iid,
					'email'        => $c['email'],
					'client_id'    => $cid,
					'names'        => wp_json_encode( $names ),
					'amount_cents' => db_dr_cents( $inv['balance'] ),
					'due_ts'       => $due,
					'updated_ts'   => $now,
				);
				// Not a pure renewal (a new order the customer has not paid, or an invoice with
				// other lines), or long overdue: never charged or chased from here.
				$skip = ! db_dr_invoice_is_renewal( $inv, $svc ) || $inv['balance'] <= 0 ? 'skipped' : ( $due > 0 && $due < $now - 30 * DAY_IN_SECONDS ? 'stale' : '' );
				if ( '' !== $skip ) {
					$wpdb->insert( $t, array_merge( $base, array( 'status' => $skip ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					continue;
				}
				$pay = db_dr_url( 'invoice', array( 'id' => $iid ) );
				if ( $autopay ) {
					$when = db_dr_autopay_charge_time( $now, $due );
					// The e-mail goes out only once the row is saved, so a database error cannot repeat it.
					if ( $wpdb->insert( $t, array_merge( $base, array( 'status' => 'noticed', 'charge_after' => $when ) ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
						db_dr_renewal_notice( $c, $names, $inv['balance'], $when, $pay );
					}
				} else {
					$passed                 = max( 1, db_dr_stages_passed( $due, $now, db_dr_invoice_reminder_days() ) );
					list( $subject, $lead ) = db_dr_invoice_reminder_copy( $passed, $names, $due ? gmdate( 'j F Y', $due ) : 'the date on the invoice' );
					if ( $wpdb->insert( $t, array_merge( $base, array( 'status' => 'remind', 'reminded' => $passed ) ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
						db_dr_mail( $c['email'], $subject, $lead . "\n\nAmount: " . db_dr_money( $inv['balance'] ) . "\n\nPay the renewal:\n" . $pay . "\n\nTip: turn on automatic renewal payments in My domains and we will take care of future renewals:\n" . db_dr_url( 'domains' ) );
					}
				}
				continue;
			}

			$names = json_decode( (string) $row['names'], true );
			$names = is_array( $names ) ? $names : array();
			if ( 'charging' === $row['status'] || ( in_array( $row['status'], array( 'noticed', 'failed_card' ), true ) && $now >= (int) $row['charge_after'] ) ) {
				db_dr_renewal_charge( $c, $row, $names, $mode );
			} elseif ( 'remind' === $row['status'] && (int) $row['due_ts'] > 0 ) {
				$passed = db_dr_stages_passed( (int) $row['due_ts'], $now, db_dr_invoice_reminder_days() );
				// Claim the stage before sending, so two runs cannot both send it.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				if ( $passed > (int) $row['reminded'] && $wpdb->query( $wpdb->prepare( "UPDATE {$t} SET reminded = %d, updated_ts = %d WHERE invoice_id = %d AND reminded = %d", $passed, $now, $iid, (int) $row['reminded'] ) ) ) {
					list( $subject, $lead ) = db_dr_invoice_reminder_copy( $passed, $names, gmdate( 'j F Y', (int) $row['due_ts'] ) );
					db_dr_mail( $c['email'], $subject, $lead . "\n\nAmount: " . db_dr_money( (int) $row['amount_cents'] / 100 ) . "\n\nPay the renewal:\n" . db_dr_url( 'invoice', array( 'id' => $iid ) ) );
				}
			}
		}

		// Names that will not renew by themselves.
		$d = db_dr_call( 'GetClientsDomains', array( 'clientid' => $cid, 'limitstart' => 0, 'limitnum' => 50 ) );
		if ( is_wp_error( $d ) ) {
			return;
		}
		$nt   = $wpdb->prefix . 'db_dr_notices';
		$doms = db_dr_domains( $d );
		/** Expired-name notes and the monthly list (db-domainreg-salesmail-block.php). */
		do_action( 'db_dr_client_domains', $c, $doms, $now, $tz );
		foreach ( $doms as $dom ) {
			$exp = db_dr_whmcs_ts( $dom['expirydate'], $tz );
			if ( $dom['userid'] !== $cid || 'Active' !== $dom['status'] || $dom['autorenew'] || ! $exp || $exp < $now - 5 * DAY_IN_SECONDS ) {
				continue;
			}
			$passed = db_dr_stages_passed( $exp, $now, db_dr_expiry_reminder_days() );
			if ( ! $passed ) {
				continue;
			}
			$k = 'dom:' . $dom['id'] . ':' . $dom['expirydate'];
			// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$nt} (k, stage, updated_ts) VALUES (%s, 0, %d)", $k, $now ) );
			if ( ! $wpdb->query( $wpdb->prepare( "UPDATE {$nt} SET stage = %d, updated_ts = %d WHERE k = %s AND stage < %d", $passed, $now, $k, $passed ) ) ) {
				continue;
			}
			// phpcs:enable
			$days = (int) max( 0, ceil( ( $exp - $now ) / DAY_IN_SECONDS ) );
			db_dr_mail(
				$c['email'],
				$days > 0 ? $dom['domain'] . ' expires in ' . $days . ' day' . ( 1 === $days ? '' : 's' ) : $dom['domain'] . ' expires today',
				$dom['domain'] . ' expires on ' . gmdate( 'j F Y', $exp ) . " and auto-renew is off, so it will stop working unless you renew it.\n\nRenew it, or turn auto-renew on:\n" . db_dr_url( 'domain', array( 'id' => $dom['id'] ) )
				. "\n\nIf you mean to let it go, you can ignore this e-mail."
			);
		}
	}

	/**
	 * The "we will charge your card" notice.
	 *
	 * @param array<string,mixed> $c       Client row.
	 * @param string[]            $names   Names renewed.
	 * @param float               $amount  Amount in dollars.
	 * @param int                 $when    Earliest charge time.
	 * @param string              $pay     Invoice link.
	 */
	function db_dr_renewal_notice( array $c, array $names, $amount, $when, $pay ) {
		db_dr_mail(
			$c['email'],
			'Renewal on ' . gmdate( 'j M', $when ) . ': ' . ( $names ? db_dr_names_label( $names )[0] : 'your domain' ),
			'We will renew ' . implode( ', ', db_dr_names_label( $names ) ) . ' and charge ' . db_dr_money( $amount ) . ' to your ' . ( '' !== $c['stripe_card'] ? $c['stripe_card'] : 'saved card' ) . ' on or after ' . gmdate( 'j F Y', $when ) . ".\n\n"
			. "Nothing to do if that is right.\n\nPay now, or see the invoice:\n" . $pay . "\n\nDo not want to renew, or want to stop automatic payments? Change it in My domains before that date:\n" . db_dr_url( 'domains' )
		);
	}

	/**
	 * Hand a PaymentIntent that took money to the normal recorder.
	 *
	 * @param array<string,mixed> $c     Client row.
	 * @param int                 $iid   Invoice.
	 * @param string              $co    Checkout ID.
	 * @param array<string,mixed> $pi    PaymentIntent.
	 * @param string              $mode  Stripe mode.
	 * @return bool False when our payment row could not be saved.
	 */
	function db_dr_renewal_adopt( array $c, $iid, $co, array $pi, $mode ) {
		global $wpdb;
		$ts = current_time( 'mysql', true );
		db_dr_ensure_tables();
		// attempts = 1 so the 5-minute retry job picks the row up even if this request dies here.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->prefix}db_dr_payments (checkout_id, email, invoice_id, pi_id, mode, amount_cents, status, attempts, created_at, updated_at) VALUES (%s, %s, %d, %s, %s, %d, 'created', 1, %s, %s)", $co, $c['email'], (int) $iid, (string) $pi['id'], $mode, (int) ( $pi['amount'] ?? 0 ), $ts, $ts ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( ! db_dr_row( 'payments', 'pi_id', (string) $pi['id'] ) ) {
			db_dr_alert( 'An automatic renewal charge succeeded but could not be saved (database error). Record or refund PaymentIntent ' . $pi['id'] . ' for invoice ' . (int) $iid . ' by hand.' );
			return false;
		}
		if ( ! wp_next_scheduled( 'db_dr_record_retry' ) ) {
			wp_schedule_single_event( time() + 5 * MINUTE_IN_SECONDS, 'db_dr_record_retry' );
		}
		db_dr_record_payment( (string) $pi['id'] );
		return true;
	}

	/**
	 * Charge the saved card for one renewal invoice and record it.
	 *
	 * @param array<string,mixed> $c     Client row.
	 * @param array<string,mixed> $row   Renewal row.
	 * @param string[]            $names Names renewed.
	 * @param string              $mode  Stripe mode.
	 */
	function db_dr_renewal_charge( array $c, array $row, array $names, $mode ) {
		global $wpdb;
		$iid   = (int) $row['invoice_id'];
		$now   = time();
		$due   = (int) $row['due_ts'];
		$fresh = db_dr_client_row( $c['email'] );
		$co    = db_dr_invoice_checkout( $c['email'], (int) $c['client_id'], $iid, 'Renewal ' . implode( ', ', db_dr_names_label( $names ) ) );

		// An earlier run was interrupted after it asked Stripe to charge: look before charging again.
		if ( 'charging' === $row['status'] && $fresh && '' !== $fresh['stripe_cus'] ) {
			$list = db_dr_stripe( 'GET', '/v1/payment_intents', array( 'customer' => $fresh['stripe_cus'], 'limit' => 20 ) );
			if ( is_wp_error( $list ) ) {
				return; // cannot tell yet: next run
			}
			$found = db_dr_find_auto_charge( $list, $iid );
			if ( $found ) {
				db_dr_renewal_set( $iid, array( 'status' => 'charged', 'last_error' => db_dr_renewal_adopt( $c, $iid, $co, $found, $mode ) ? '' : 'payment row not saved' ) );
				return;
			}
		}
		if ( ! $fresh || empty( $fresh['autopay'] ) || '' === $fresh['stripe_pm'] || $fresh['stripe_mode'] !== $mode ) {
			// Turned off (or the card removed) after the notice: fall back to reminders.
			db_dr_renewal_set( $iid, array( 'status' => 'remind', 'reminded' => db_dr_stages_passed( $due, $now, db_dr_invoice_reminder_days() ) ) );
			return;
		}
		$inv = db_dr_owned_invoice( $iid, (int) $c['client_id'] );
		if ( is_wp_error( $inv ) ) {
			return; // WHMCS unavailable: next run
		}
		$svc = db_dr_active_service_names( (int) $c['client_id'] );
		if ( null === $svc ) {
			return;
		}
		if ( 'Unpaid' !== $inv['status'] || $inv['balance'] <= 0 || ! db_dr_invoice_is_renewal( $inv, $svc ) ) {
			db_dr_renewal_set( $iid, array( 'status' => 'closed' ) );
			return;
		}
		$cents = db_dr_cents( $inv['balance'] );
		$pay   = db_dr_url( 'invoice', array( 'id' => $iid ) );
		if ( $cents !== (int) $row['amount_cents'] ) {
			// The amount is not the one we told the customer: tell them again and wait again.
			$when = db_dr_autopay_charge_time( $now, 0 );
			if ( db_dr_renewal_set( $iid, array( 'status' => 'noticed', 'amount_cents' => $cents, 'charge_after' => $when ) ) ) {
				db_dr_renewal_notice( $fresh, $names, $inv['balance'], $when, $pay );
			}
			return;
		}
		// Every name on the invoice must still be the customer's and renewable.
		$d = db_dr_call( 'GetClientsDomains', array( 'clientid' => (int) $c['client_id'], 'limitstart' => 0, 'limitnum' => 250 ) );
		if ( is_wp_error( $d ) ) {
			return;
		}
		$ok = array();
		foreach ( db_dr_domains( $d ) as $dom ) {
			if ( $dom['userid'] === (int) $c['client_id'] && in_array( $dom['status'], array( 'Active', 'Grace' ), true ) ) {
				$ok[] = $dom['domain'];
			}
		}
		foreach ( $svc as $sv ) {
			$ok[] = 'svc:' . $sv;
		}
		if ( ! $names || array_diff( $names, $ok ) ) {
			db_dr_renewal_set( $iid, array( 'status' => 'remind', 'reminded' => db_dr_stages_passed( $due, $now, db_dr_invoice_reminder_days() ), 'last_error' => 'A name on the invoice is not active; not charged.' ) );
			return;
		}
		// The customer may have the pay page open: cancel their unfinished payments first, and do
		// not charge if one of them already took money or cannot be cancelled.
		$co_row = db_dr_row( 'checkouts', 'id', $co );
		if ( $co_row && '' !== db_dr_pending_payment( $co_row ) ) {
			return;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$openpi = (array) $wpdb->get_col( $wpdb->prepare( "SELECT pi_id FROM {$wpdb->prefix}db_dr_payments WHERE invoice_id = %d AND status = 'created'", $iid ) );
		foreach ( $openpi as $op ) {
			$x = db_dr_stripe( 'POST', '/v1/payment_intents/' . rawurlencode( $op ) . '/cancel' );
			if ( is_wp_error( $x ) || 'canceled' !== ( $x['status'] ?? '' ) ) {
				return; // try again next run
			}
			db_dr_update( 'payments', array( 'pi_id' => $op ), array( 'status' => 'canceled' ) );
		}

		$attempt = (int) $row['attempts'] + 1;
		// Marker first: if this request dies after Stripe charges, the next run looks the charge up.
		if ( ! db_dr_renewal_set( $iid, array( 'status' => 'charging' ) ) ) {
			return;
		}
		$pi = db_dr_stripe(
			'POST',
			'/v1/payment_intents',
			array(
				'amount'                     => $cents,
				'currency'                   => 'usd',
				'customer'                   => $fresh['stripe_cus'],
				'payment_method'             => $fresh['stripe_pm'],
				'payment_method_types[0]'    => 'card',
				'off_session'                => 'true',
				'confirm'                    => 'true',
				'receipt_email'              => $c['email'],
				'description'                => 'Domain Brothers renewal, invoice ' . $iid,
				'metadata[type]'             => 'domainreg',
				'metadata[whmcs_invoice_id]' => (string) $iid,
				'metadata[checkout_id]'      => $co,
				'metadata[auto]'             => '1',
			),
			'dbdr-auto-' . $iid . '-' . $cents . '-' . $attempt
		);
		$err     = is_wp_error( $pi ) ? (array) $pi->get_error_data() : array();
		$decline = is_wp_error( $pi ) && 'db_dr_stripe_api' === $pi->get_error_code() && db_dr_is_card_decline( $err );
		if ( is_wp_error( $pi ) && ! $decline ) {
			// No answer, or Stripe refused for a reason that is not the card (key, rate limit,
			// outage): stay in "charging" so the next run looks the charge up before retrying.
			if ( 'db_dr_stripe_api' === $pi->get_error_code() ) {
				db_dr_renewal_set( $iid, array( 'last_error' => 'Stripe: ' . (string) ( $err['code'] ?? $err['type'] ?? 'error' ) ) );
				db_dr_alert( 'Automatic renewal charges are failing for a reason that is not the customer\'s card (Stripe said: ' . (string) ( $err['code'] ?? $err['type'] ?? 'error' ) . '). Check the Stripe keys and Tools > Domain registration > Renewals.' );
			}
			return;
		}
		if ( ! is_wp_error( $pi ) && in_array( $pi['status'] ?? '', array( 'succeeded', 'processing' ), true ) ) {
			db_dr_renewal_set( $iid, array( 'status' => 'charged', 'attempts' => $attempt, 'last_error' => db_dr_renewal_adopt( $c, $iid, $co, $pi, $mode ) ? '' : 'payment row not saved' ) );
			return;
		}
		// Declined, or the bank wants the customer present: close the attempt completely.
		$pid = is_wp_error( $pi ) ? (string) ( $err['payment_intent']['id'] ?? '' ) : (string) ( $pi['id'] ?? '' );
		if ( '' !== $pid ) {
			$x = db_dr_stripe( 'POST', '/v1/payment_intents/' . rawurlencode( $pid ) . '/cancel' );
			if ( is_wp_error( $x ) || 'canceled' !== ( $x['status'] ?? '' ) ) {
				return; // still "charging": the next run checks what became of it
			}
		}
		$why = is_wp_error( $pi ) ? (string) ( $err['decline_code'] ?? $err['code'] ?? 'declined' ) : 'status ' . (string) ( $pi['status'] ?? '?' );
		if ( $attempt < 2 ) {
			$again = $now + 3 * DAY_IN_SECONDS;
			db_dr_renewal_set( $iid, array( 'status' => 'failed_card', 'attempts' => $attempt, 'charge_after' => $again, 'last_error' => $why ) );
			db_dr_mail( $c['email'], 'We could not charge your card for ' . ( $names ? db_dr_names_label( $names )[0] : 'your renewal' ), 'The renewal payment of ' . db_dr_money( $cents / 100 ) . ' for ' . implode( ', ', db_dr_names_label( $names ) ) . " did not go through.\n\nPay with another card:\n" . $pay . "\n\nWe will try your saved card once more on " . gmdate( 'j F Y', $again ) . '.' );
		} else {
			db_dr_renewal_set( $iid, array( 'status' => 'remind', 'attempts' => $attempt, 'reminded' => db_dr_stages_passed( $due, $now, db_dr_invoice_reminder_days() ), 'last_error' => $why ) );
			db_dr_mail( $c['email'], 'Action needed: renew ' . ( $names ? db_dr_names_label( $names )[0] : 'your domain' ), 'We tried your saved card twice and the renewal payment of ' . db_dr_money( $cents / 100 ) . ' for ' . implode( ', ', db_dr_names_label( $names ) ) . " did not go through. The name will expire unless the invoice is paid.\n\nPay the renewal:\n" . $pay );
		}
	}
}
add_action(
	'db_dr_hourly',
	function () {
		db_dr_renewals_run();
	},
	30
);

/* ------------------------------------------------------------ Admin table */

if ( ! function_exists( 'db_dr_admin_renewals_section' ) ) {
	/**
	 * Renewals being followed, on Tools > Domain registration.
	 */
	function db_dr_admin_renewals_section() {
		global $wpdb;
		db_dr_install_renewals();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = (array) $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}db_dr_renewals WHERE status <> 'skipped' ORDER BY (status IN ('failed_card','noticed','remind')) DESC, updated_ts DESC LIMIT 30", ARRAY_A );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$auto = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}db_dr_clients WHERE autopay = 1" );
		echo '<h2>Renewals</h2><p>Customers with automatic renewal payments on: <strong>' . (int) $auto . '</strong>.</p>';
		if ( ! $rows ) {
			echo '<p>No renewal invoices yet.</p>';
			return;
		}
		$labels = array( 'charging' => 'Charging (being confirmed)', 'stale' => 'Too old: not charged', 'noticed' => 'Charge scheduled', 'failed_card' => 'Card failed, retry scheduled', 'remind' => 'Waiting for the customer', 'charged' => 'Charged', 'closed' => 'Paid or closed' );
		echo '<table class="widefat striped" style="max-width:1100px"><thead><tr><th>Invoice</th><th>Customer</th><th>Names</th><th>Amount</th><th>Due (UTC)</th><th>Status</th><th>Charge on or after</th><th>Last error</th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			$names = json_decode( (string) $r['names'], true );
			echo '<tr><td>' . (int) $r['invoice_id'] . '</td><td>' . esc_html( $r['email'] ) . '</td><td>' . esc_html( is_array( $names ) ? implode( ', ', db_dr_names_label( $names ) ) : '' ) . '</td><td>' . esc_html( db_dr_money( (int) $r['amount_cents'] / 100 ) ) . '</td><td>' . esc_html( $r['due_ts'] ? gmdate( 'Y-m-d', (int) $r['due_ts'] ) : '—' ) . '</td><td>' . esc_html( $labels[ $r['status'] ] ?? $r['status'] ) . '</td><td>' . esc_html( in_array( $r['status'], array( 'noticed', 'failed_card' ), true ) ? gmdate( 'Y-m-d H:i', (int) $r['charge_after'] ) : '—' ) . '</td><td>' . esc_html( $r['last_error'] ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
}
