<?php
/**
 * Sales and win-back e-mails for domain registration (plan items 7, 9 and 10 in
 * docs/DOMAIN_REVENUE_PLAN.md). Loaded by db-domainreg-block.php.
 *
 *   1. Expired name      three notes (1, 7 and 20 days after expiry) with a renew link.
 *                        A notice about a service the customer bought: always sent.
 *   2. Expiring soon     one list a month of the names that expire in the next 90 days,
 *                        for customers with two or more such names.
 *   3. Search follow-up  one note a day after a signed-in customer searched a name that
 *                        was free and did not order it; the name is checked again first.
 *   4. Wishlist          the "sold" alert adds that other extensions may still be free.
 *   5. Sellers           one note, once, to sellers with verified listings: hold the
 *                        names you sell with us.
 *
 * Numbers 2, 3 and 5 are commercial e-mail: sent only to people who accept our e-mails
 * (db_acct_emails_on) and each carries a one-click stop link. Nothing here runs while
 * registration is off. Every send is claimed in the database first, so two cron runs
 * never send the same note twice.
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'db_dr_install_salesmail' ) ) {
	/**
	 * The last free name each signed-in customer searched.
	 */
	function db_dr_install_salesmail() {
		if ( '1' === get_option( 'db_dr_db_v5' ) ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta(
			"CREATE TABLE {$wpdb->prefix}db_dr_searches (
			email VARCHAR(190) NOT NULL,
			name VARCHAR(190) NOT NULL DEFAULT '',
			searched_ts INT UNSIGNED NOT NULL DEFAULT 0,
			sent_ts INT UNSIGNED NOT NULL DEFAULT 0,
			PRIMARY KEY  (email),
			KEY searched_ts (searched_ts)
		) " . $wpdb->get_charset_collate() . ';'
		);
		if ( $wpdb->prefix . 'db_dr_searches' === (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->prefix . 'db_dr_searches' ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			update_option( 'db_dr_db_v5', '1', true );
		}
	}

	/**
	 * Footer of a commercial e-mail: who we are, why they get it, how to stop.
	 *
	 * @param string $email Customer.
	 * @param string $why   Reason in a sentence.
	 * @return string
	 */
	function db_dr_sales_footer( $email, $why ) {
		$stop = function_exists( 'db_acct_stop_url' ) ? db_acct_stop_url( $email ) : home_url( '/contact-us/' );
		return "\n\nQuestions? Reply to this e-mail and a person will answer.\n\nDomain Brothers\n" . home_url( '/' ) . "\n\n" . $why . ' Stop these e-mails: ' . $stop;
	}

	/**
	 * Claim a notice stage (true when this run may send it).
	 *
	 * @param string $k     Notice key (80 characters at most).
	 * @param int    $stage Stage to claim; must be higher than the stored one.
	 * @return bool
	 */
	function db_dr_notice_claim( $k, $stage ) {
		global $wpdb;
		if ( function_exists( 'db_dr_install_renewals' ) ) {
			db_dr_install_renewals();
		}
		$nt = $wpdb->prefix . 'db_dr_notices';
		$k  = substr( (string) $k, 0, 80 );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$nt} (k, stage, updated_ts) VALUES (%s, 0, %d)", $k, time() ) );
		return (bool) $wpdb->query( $wpdb->prepare( "UPDATE {$nt} SET stage = %d, updated_ts = %d WHERE k = %s AND stage < %d", (int) $stage, time(), $k, (int) $stage ) );
		// phpcs:enable
	}

	/**
	 * Expired-name notes and the monthly list, from the names the renewal run
	 * already fetched (no extra supplier call).
	 *
	 * @param array<string,mixed>            $c    Client row (client_id, email).
	 * @param array<int,array<string,mixed>> $doms Names from db_dr_domains().
	 * @param int                            $now  Current time.
	 * @param string                         $tz   Supplier time zone.
	 */
	function db_dr_salesmail_client( array $c, array $doms, $now, $tz ) {
		$cid   = (int) ( $c['client_id'] ?? 0 );
		$email = (string) ( $c['email'] ?? '' );
		if ( ! $cid || ! is_email( $email ) ) {
			return;
		}
		$rows = array();
		foreach ( $doms as $dom ) {
			if ( (int) $dom['userid'] !== $cid ) {
				continue;
			}
			$exp    = db_dr_whmcs_ts( $dom['expirydate'], $tz );
			$rows[] = array( 'domain' => $dom['domain'], 'exp' => $exp, 'autorenew' => $dom['autorenew'], 'status' => $dom['status'] );
			if ( ! in_array( $dom['status'], array( 'Expired', 'Grace', 'Redemption' ), true ) ) {
				continue;
			}
			$stage = db_dr_expired_stage( $exp, 0, $now );
			if ( ! $stage || ! db_dr_notice_claim( 'exp:' . $dom['id'] . ':' . $dom['expirydate'], $stage ) ) {
				continue;
			}
			list( $subject, $lead ) = db_dr_expired_copy( $stage, $dom['domain'], gmdate( 'j F Y', $exp ), $dom['status'] );
			db_dr_mail( $email, $subject, $lead . "\n\nRenew it in My domains:\n" . db_dr_url( 'domain', array( 'id' => $dom['id'] ) ) . "\n\nIf the renewal is not offered there, reply to this e-mail and we will do it with you. If you mean to let the name go, you can ignore this e-mail." );
		}
		// The monthly list is commercial in tone: only for people who accept our e-mails.
		if ( function_exists( 'db_acct_emails_on' ) && ! db_acct_emails_on( $email ) ) {
			return;
		}
		list( $subject, $body ) = db_dr_expiring_digest( db_dr_expiring_soon( $rows, $now, 90 ), db_dr_url( 'domains' ) );
		if ( '' === $subject || ! db_dr_notice_claim( 'digest:' . $cid . ':' . gmdate( 'Y-m', $now ), 1 ) ) {
			return;
		}
		db_dr_mail( $email, $subject, $body . db_dr_sales_footer( $email, 'You are receiving this list because you hold domain names with Domain Brothers.' ), false );
	}

	/**
	 * Remember the free name a signed-in customer just searched.
	 *
	 * @param array<string,mixed> $result Search result.
	 */
	function db_dr_search_remember( $result ) {
		if ( ! is_array( $result ) || ! db_dr_is_on() ) {
			return;
		}
		$email = db_dr_customer_email();
		$name  = db_dr_search_first_free( $result );
		if ( '' === $email || '' === $name ) {
			return;
		}
		global $wpdb;
		db_dr_install_salesmail();
		$t = $wpdb->prefix . 'db_dr_searches';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( $wpdb->prepare( "INSERT INTO {$t} (email, name, searched_ts, sent_ts) VALUES (%s, %s, %d, 0) ON DUPLICATE KEY UPDATE name = VALUES(name), searched_ts = VALUES(searched_ts)", $email, $name, time() ) );
	}

	/**
	 * Send the search follow-ups that are due (hourly).
	 *
	 * @param int $max Supplier checks per run.
	 * @return int How many were sent.
	 */
	function db_dr_search_followups( $max = 15 ) {
		if ( ! db_dr_is_on() ) {
			return 0;
		}
		global $wpdb;
		db_dr_install_salesmail();
		$t   = $wpdb->prefix . 'db_dr_searches';
		$now = time();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE name <> '' AND searched_ts > sent_ts AND searched_ts BETWEEN %d AND %d ORDER BY searched_ts ASC LIMIT %d", $now - 3 * DAY_IN_SECONDS, $now - DAY_IN_SECONDS, (int) $max ), ARRAY_A );
		$sent = 0;
		foreach ( $rows as $r ) {
			if ( ! db_dr_search_followup_due( (int) $r['searched_ts'], (int) $r['sent_ts'], $now ) ) {
				continue;
			}
			if ( function_exists( 'db_acct_emails_on' ) && ! db_acct_emails_on( $r['email'] ) ) {
				continue;
			}
			// A cart that is being reminded already covers this customer.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}db_dr_carts WHERE email = %s AND cart <> '[]' AND updated_ts > %d", $r['email'], $now - 7 * DAY_IN_SECONDS ) ) ) {
				continue;
			}
			// Never say a name is free without asking again.
			$w = db_dr_call( 'DomainWhois', array( 'domain' => $r['name'] ) );
			if ( is_wp_error( $w ) ) {
				continue; // try again at the next run
			}
			$free = 'available' === db_dr_whois_status( $w );
			// Claim before sending; a name that was taken is closed without an e-mail.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( ! $wpdb->query( $wpdb->prepare( "UPDATE {$t} SET sent_ts = %d WHERE email = %s AND searched_ts = %d AND sent_ts = %d", $free ? $now : (int) $r['searched_ts'], $r['email'], (int) $r['searched_ts'], (int) $r['sent_ts'] ) ) || ! $free ) {
				continue;
			}
			db_dr_mail(
				$r['email'],
				$r['name'] . ' is still available',
				'You searched for ' . $r['name'] . ' on Domain Brothers. We checked again just now and nobody has registered it yet.' . "\n\nRegister it before someone else does:\n" . db_dr_url( '', array( 'q' => $r['name'] ) )
				. db_dr_sales_footer( $r['email'], 'You are receiving this because you searched for this name while signed in to your Domain Brothers account.' ),
				false
			);
			$sent++;
		}
		return $sent;
	}

	/**
	 * One note, once, to sellers with verified names (once a day, 20 sellers a run).
	 *
	 * @return int How many were sent.
	 */
	function db_dr_seller_offers() {
		if ( ! db_dr_is_on() || ! function_exists( 'db_seller_table' ) || get_transient( 'db_dr_seller_offers_ran' ) ) {
			return 0;
		}
		set_transient( 'db_dr_seller_offers_ran', 1, DAY_IN_SECONDS );
		global $wpdb;
		if ( function_exists( 'db_dr_install_renewals' ) ) {
			db_dr_install_renewals();
		}
		$s  = db_seller_table( 'sellers' );
		$l  = db_seller_table( 'listings' );
		$nt = $wpdb->prefix . 'db_dr_notices';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = (array) $wpdb->get_results( "SELECT s.id, s.email, COUNT(l.id) AS n FROM {$s} s JOIN {$l} l ON l.seller_id = s.id AND l.verify_status = 'verified' LEFT JOIN {$nt} x ON x.k = CONCAT('seller:', s.id) WHERE s.status = 'active' AND x.k IS NULL GROUP BY s.id, s.email ORDER BY s.id ASC LIMIT 20", ARRAY_A );
		$sent = 0;
		foreach ( $rows as $r ) {
			if ( ! is_email( $r['email'] ) || ! db_dr_notice_claim( 'seller:' . (int) $r['id'], 1 ) ) {
				continue;
			}
			if ( function_exists( 'db_acct_emails_on' ) && ! db_acct_emails_on( $r['email'] ) ) {
				continue; // claimed: we do not ask again
			}
			list( $subject, $body ) = db_dr_seller_offer_copy( (int) $r['n'], db_dr_url( 'transfer' ), db_dr_url( '' ) );
			db_dr_mail( $r['email'], $subject, $body . db_dr_sales_footer( $r['email'], 'You are receiving this because you sell domain names with Domain Brothers.' ), false );
			$sent++;
		}
		return $sent;
	}
}

add_action( 'admin_init', 'db_dr_install_salesmail' );
add_action( 'db_dr_client_domains', 'db_dr_salesmail_client', 10, 4 );
add_action( 'db_dr_search_done', 'db_dr_search_remember' );
add_action( 'db_dr_hourly', 'db_dr_search_followups', 30 );
add_action( 'db_dr_hourly', 'db_dr_seller_offers', 40 );

// Wishlist: a saved premium name that sells is a reason to look at its other extensions.
add_filter(
	'db_acct_sold_message',
	function ( $message, $name ) {
		if ( ! function_exists( 'db_dr_is_on' ) || ! db_dr_is_on() ) {
			return $message;
		}
		return $message . ' Other extensions of this name may still be free to register: search for it on Domain Brothers.';
	},
	10,
	2
);
