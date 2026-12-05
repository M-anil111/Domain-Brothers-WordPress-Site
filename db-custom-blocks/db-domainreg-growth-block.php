<?php
/**
 * Domain registration: features that grow sales. Loaded by db-domainreg-block.php.
 *
 *  - "Protect your brand" bundles: the other extensions of a name in the cart,
 *    added with one click (cart and search results).
 *  - Premium cross-sell both ways: a premium listing page offers the standard
 *    extensions of the same name; the cart points to a matching premium listing.
 *  - Saved carts for signed-in customers and three abandoned-cart reminders
 *    (1 hour, 1 day, 3 days), sent only to people who accept our e-mails, each
 *    with an unsubscribe link and a link that restores the cart.
 *
 * Plan and the rest of the list (automatic renewal payments, renewal reminders,
 * transfer-in for premium buyers): docs/DOMAIN_REVENUE_PLAN.md.
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------ Saved carts */

if ( ! function_exists( 'db_dr_install_growth' ) ) {
	/**
	 * Saved carts (one per signed-in customer).
	 */
	function db_dr_install_growth() {
		if ( '1' === get_option( 'db_dr_db_v3' ) ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta(
			"CREATE TABLE {$wpdb->prefix}db_dr_carts (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			email VARCHAR(190) NOT NULL,
			cart TEXT NOT NULL,
			updated_ts INT UNSIGNED NOT NULL DEFAULT 0,
			reminded TINYINT UNSIGNED NOT NULL DEFAULT 0,
			recovered TINYINT UNSIGNED NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			UNIQUE KEY email (email),
			KEY updated_ts (updated_ts)
		) " . $wpdb->get_charset_collate() . ';'
		);
		if ( $wpdb->prefix . 'db_dr_carts' === (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->prefix . 'db_dr_carts' ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			update_option( 'db_dr_db_v3', '1', true );
		}
	}

	/**
	 * Remember the signed-in customer's cart (called whenever the cart is saved or viewed).
	 * An unchanged cart keeps its reminder count; a changed one starts again.
	 *
	 * @param array<int,array<string,mixed>> $lines Cart lines (d, y, p).
	 */
	function db_dr_cart_remember( array $lines ) {
		$email = db_dr_customer_email();
		if ( '' === $email ) {
			return;
		}
		global $wpdb;
		db_dr_install_growth();
		$t    = $wpdb->prefix . 'db_dr_carts';
		$json = wp_json_encode( array_map( 'db_dr_cart_line_store', array_values( $lines ) ) );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$old = $wpdb->get_row( $wpdb->prepare( "SELECT id, cart FROM {$t} WHERE email = %s", $email ), ARRAY_A );
		if ( $old && $old['cart'] === $json ) {
			return;
		}
		if ( $old ) {
			$wpdb->update( $t, array( 'cart' => $json, 'updated_ts' => time(), 'reminded' => 0 ), array( 'id' => (int) $old['id'] ) );
		} elseif ( $lines ) {
			$wpdb->insert( $t, array( 'email' => $email, 'cart' => $json, 'updated_ts' => time() ) );
		}
		// phpcs:enable
	}

	/**
	 * Send the abandoned-cart reminders that are due (hourly).
	 *
	 * @return int How many were sent.
	 */
	function db_dr_abandoned_run() {
		if ( ! db_dr_is_on() ) {
			return 0;
		}
		global $wpdb;
		db_dr_install_growth();
		$t = $wpdb->prefix . 'db_dr_carts';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE cart <> '[]' AND reminded < 3 AND updated_ts > %d AND updated_ts < %d ORDER BY updated_ts ASC LIMIT 40", time() - 7 * DAY_IN_SECONDS, time() - HOUR_IN_SECONDS ), ARRAY_A );
		$sent = 0;
		foreach ( $rows as $r ) {
			$stage = db_dr_abandon_stage( (int) $r['updated_ts'], (int) $r['reminded'], time() );
			if ( ! $stage ) {
				continue;
			}
			// Commercial e-mail: only to customers who accept our e-mails (CASL, CAN-SPAM).
			if ( function_exists( 'db_acct_emails_on' ) && ! db_acct_emails_on( $r['email'] ) ) {
				continue;
			}
			$lines = json_decode( (string) $r['cart'], true );
			$names = is_array( $lines ) ? array_values( array_filter( array_map( function ( $l ) { return is_array( $l ) && isset( $l['d'] ) && empty( $l['k'] ) ? (string) $l['d'] : ''; }, $lines ) ) ) : array();
			if ( ! $names ) {
				continue;
			}
			// Claim the stage first so a second cron run cannot send it twice.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( ! $wpdb->query( $wpdb->prepare( "UPDATE {$t} SET reminded = %d WHERE id = %d AND reminded = %d", $stage, (int) $r['id'], (int) $r['reminded'] ) ) ) {
				continue;
			}
			list( $subject, $lead ) = db_dr_abandon_copy( $stage, $names );
			$link = db_dr_url( 'cart', array( 'restore' => db_dr_restore_token( (int) $r['id'], (int) $r['updated_ts'], db_dr_cart_key() ) ) );
			$stop = function_exists( 'db_acct_stop_url' ) ? db_acct_stop_url( $r['email'] ) : home_url( '/contact-us/' );
			$body = $lead . "\n\nIn your cart:\n- " . implode( "\n- ", array_slice( $names, 0, 10 ) ) . "\n\nFinish your order:\n" . $link
				. "\n\nQuestions? Reply to this e-mail and a person will answer.\n\nDomain Brothers\n" . home_url( '/' )
				. "\n\nYou are receiving this because you have a Domain Brothers account and started an order. Stop these e-mails: " . $stop;
			db_dr_mail( $r['email'], $subject, $body, false ); // the body carries its own footer and stop link
			$sent++;
		}
		return $sent;
	}
}
add_action( 'admin_init', 'db_dr_install_growth' );
add_action( 'db_dr_hourly', 'db_dr_abandoned_run', 20 );

// "Return to your cart" link from a reminder: load the saved cart into this browser.
add_action(
	'template_redirect',
	function () {
		if ( empty( $_GET['restore'] ) || ! is_string( $_GET['restore'] ) || ! is_singular() ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$post = get_post();
		if ( ! $post || ! has_shortcode( (string) $post->post_content, 'db_domain_register' ) ) {
			return;
		}
		global $wpdb;
		$token = sanitize_text_field( wp_unslash( $_GET['restore'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		db_dr_install_growth();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}db_dr_carts WHERE id = %d", (int) $token ), ARRAY_A );
		if ( $row && db_dr_restore_token_ok( $token, (int) $row['updated_ts'], db_dr_cart_key() ) ) {
			$lines = json_decode( (string) $row['cart'], true );
			// Same validation as a cookie cart: go through the signed format.
			$lines = is_array( $lines ) ? db_dr_cart_decode( db_dr_cart_encode( $lines, db_dr_cart_key() ), db_dr_cart_key() ) : array();
			if ( $lines && ! db_dr_cart() ) {
				db_dr_cart_save( $lines );
			}
			$wpdb->update( $wpdb->prefix . 'db_dr_carts', array( 'recovered' => 1 ), array( 'id' => (int) $row['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
		nocache_headers();
		wp_safe_redirect( db_dr_url( 'cart' ), 302 );
		exit;
	},
	3
);

/* ------------------------------------------------------- Bundles (cart) */

if ( ! function_exists( 'db_dr_bundle_html' ) ) {
	/**
	 * "Protect your brand" block under the cart: the other available extensions of
	 * the names in the cart, with one button that adds them all, and a pointer to a
	 * matching premium listing.
	 *
	 * @param array<int,array<string,mixed>> $lines   Validated cart lines.
	 * @param array<string,array>            $pricing Prices.
	 * @return string
	 */
	function db_dr_bundle_html( array $lines, array $pricing ) {
		$s    = db_dr_settings();
		$cand = db_dr_bundle_candidates( $lines, array_keys( $pricing ), $s['promoted_tlds'], 4 );
		if ( ! $cand || count( $lines ) >= 20 ) {
			return '';
		}
		$flat = array();
		foreach ( $cand as $list ) {
			$flat = array_merge( $flat, $list );
		}
		$flat = array_slice( $flat, 0, 8 );
		$prem = db_dr_premium_lookup( $flat, '' );
		$todo = array();
		$st   = array();
		foreach ( $flat as $d ) {
			if ( isset( $prem['exact'][ $d ] ) ) {
				continue;
			}
			$c = get_transient( 'db_dr_whois_' . md5( $d ) );
			if ( is_string( $c ) ) {
				$st[ $d ] = $c;
			} else {
				$todo[ $d ] = array( 'domain' => $d );
			}
		}
		if ( $todo ) {
			foreach ( db_dr_call_parallel( 'DomainWhois', $todo ) as $d => $r ) {
				$st[ $d ] = is_wp_error( $r ) ? 'unknown' : db_dr_whois_status( $r );
				if ( 'unknown' !== $st[ $d ] ) {
					set_transient( 'db_dr_whois_' . md5( $d ), $st[ $d ], 2 * MINUTE_IN_SECONDS );
				}
			}
		}
		$avail = array();
		$total = 0.0;
		foreach ( $flat as $d ) {
			$t = db_dr_tld_of( $d, array_keys( $pricing ) );
			if ( isset( $st[ $d ] ) && 'available' === $st[ $d ] && '' !== $t ) {
				$years       = array_keys( $pricing[ $t ]['register'] );
				$avail[ $d ] = (float) $pricing[ $t ]['register'][ $years[0] ];
				$total      += $avail[ $d ];
			}
		}
		$h = '';
		if ( $avail ) {
			$h .= '<section class="dbdr-bundle" aria-labelledby="dbdr-bh"><h3 id="dbdr-bh">Protect your brand</h3>'
				. '<p class="dbdr-help">Stop someone else registering the same name on another extension. These are available now.</p>'
				. '<form method="post" action="' . esc_url( db_dr_url( 'cart' ) ) . '">' . db_dr_form_fields( 'growth_add_many' ) . '<ul class="dbdr-bundle-list">';
			foreach ( $avail as $d => $price ) {
				$h .= '<li><label><input type="checkbox" name="names[]" value="' . esc_attr( $d ) . '" checked> <span class="dbdr-name">' . esc_html( $d ) . '</span></label><span class="dbdr-price">' . esc_html( db_dr_money( $price ) ) . '<small>/yr</small></span></li>';
			}
			$h .= '</ul><button type="submit" class="dbdr-btn">Add ' . ( 1 === count( $avail ) ? 'it' : 'all ' . count( $avail ) ) . ' for ' . esc_html( db_dr_money( $total ) ) . '</button></form></section>';
		}
		foreach ( $prem['exact'] as $p ) {
			$h .= '<p class="dbdr-upsell"><span class="dbdr-badge">Premium</span> <strong>' . esc_html( $p['domain'] ) . '</strong> is for sale on our marketplace' . ( $p['price'] > 0 ? ' at ' . esc_html( db_dr_money( $p['price'] ) ) : '' ) . '. <a href="' . esc_url( $p['url'] ) . '">See the listing</a></p>';
		}
		return $h;
	}
}

// One click adds every ticked name, after checking each is sold and still available.
add_action(
	'template_redirect',
	function () {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['dbdr_action'] ) || 'growth_add_many' !== $_POST['dbdr_action'] || ! is_singular() ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
			return;
		}
		$post = get_post();
		if ( ! $post || ! has_shortcode( (string) $post->post_content, 'db_domain_register' ) || ! db_dr_can_search() ) {
			return;
		}
		if ( ! isset( $_POST['_dbdr'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_dbdr'] ) ), 'dbdr' ) || ( function_exists( 'db_wl_same_origin' ) && ! db_wl_same_origin() ) ) {
			db_dr_flash( 'That form expired. Please try again.' );
			wp_safe_redirect( db_dr_url( 'cart' ), 303 );
			exit;
		}
		nocache_headers();
		$names   = isset( $_POST['names'] ) && is_array( $_POST['names'] ) ? array_slice( array_map( 'sanitize_text_field', wp_unslash( $_POST['names'] ) ), 0, 20 ) : array();
		$pricing = db_dr_get_pricing();
		$lines   = db_dr_cart();
		$added   = 0;
		if ( ! is_wp_error( $pricing ) ) {
			foreach ( $names as $d ) {
				$d = strtolower( trim( (string) $d ) );
				if ( ! preg_match( '/^[a-z0-9\-]{1,63}(\.[a-z0-9\-]{2,63}){1,2}$/', $d ) || '' === db_dr_tld_of( $d, array_keys( $pricing ) ) ) {
					continue;
				}
				list( $lines, $err ) = db_dr_cart_add( $lines, $d, 1 );
				if ( '' !== $err ) {
					db_dr_flash( $err );
					break;
				}
				$added++;
			}
			db_dr_cart_save( $lines );
		}
		db_dr_flash( $added ? $added . ' name' . ( 1 === $added ? '' : 's' ) . ' added to your cart.' : 'Nothing was added.', $added ? 'ok' : 'error' );
		wp_safe_redirect( db_dr_url( 'cart' ), 303 );
		exit;
	},
	6
);

/* ------------------------------------------- Premium listing cross-sell */

// On a premium listing: offer the standard extensions of the same name.
// Reads only the autoloaded flag, so listing pages cost no extra query.
add_filter(
	'db_dd_html',
	function ( $html, $post ) {
		if ( '1' !== (string) get_option( 'db_dr_on_flag' ) || ! $post instanceof WP_Post ) {
			return $html;
		}
		$name = strtolower( trim( $post->post_title ) );
		$dot  = strpos( $name, '.' );
		if ( false === $dot || $dot < 1 ) {
			return $html;
		}
		$sld = substr( $name, 0, $dot );
		return $html . '<p class="db-dd-reg">Buying ' . esc_html( $name ) . '? <a href="' . esc_url( db_dr_url( '', array( 'q' => $sld ) ) ) . '">Register the other ' . esc_html( $sld ) . ' extensions</a> too, so nobody else can use your name.</p>';
	},
	20,
	2
);

/* ------------------------------------------- Premium buyer: after the sale */

// Thank-you page after a premium purchase: protect the name, keep it with us, renew long.
add_filter(
	'db_ty_offers_html',
	function ( $html, $type, $domain ) {
		if ( '1' !== (string) get_option( 'db_dr_on_flag' ) ) {
			return $html;
		}
		$offers = db_dr_premium_offers( $domain, db_dr_url( 'transfer' ), db_dr_url(), db_dr_url( 'domains' ) );
		if ( ! $offers ) {
			return $html;
		}
		$h = '<section class="db-ty-offers" aria-labelledby="db-ty-of"><h2 id="db-ty-of">Make the most of ' . esc_html( $domain ) . '</h2><ul>';
		foreach ( $offers as $o ) {
			$h .= '<li><h3>' . esc_html( $o['title'] ) . '</h3><p>' . esc_html( $o['text'] ) . '</p><a href="' . esc_url( $o['url'] ) . '">' . esc_html( $o['cta'] ) . '</a></li>';
		}
		$h .= '</ul></section><style>.db-ty-offers{max-width:880px;margin:28px auto 0;padding:0 16px}.db-ty-offers h2{font-size:22px;margin:0 0 12px}'
			. '.db-ty-offers ul{list-style:none;margin:0;padding:0;display:grid;gap:14px;grid-template-columns:repeat(auto-fit,minmax(240px,1fr))}'
			. '.db-ty-offers li{padding:18px;border:1px solid #e3e6ea;border-radius:12px;background:#fff;display:flex;flex-direction:column;gap:8px}'
			. '.db-ty-offers h3{font-size:17px;margin:0}.db-ty-offers p{margin:0;font-size:15px;color:#475467;flex:1}.db-ty-offers a{font-weight:700}</style>';
		return $html . $h;
	},
	10,
	3
);

// Sale e-mail: the same offers, only to buyers who accept our e-mails (CASL, CAN-SPAM).
add_filter(
	'db_sale_offers_html',
	function ( $html, $domain, $email ) {
		if ( '1' !== (string) get_option( 'db_dr_on_flag' ) || ! is_email( $email ) || ! function_exists( 'db_acct_emails_on' ) || ! db_acct_emails_on( $email ) ) {
			return $html;
		}
		$offers = db_dr_premium_offers( $domain, db_dr_url( 'transfer' ), db_dr_url(), db_dr_url( 'domains' ) );
		if ( ! $offers ) {
			return $html;
		}
		$h = '<h3>Make the most of ' . esc_html( $domain ) . '</h3>';
		foreach ( $offers as $o ) {
			$h .= '<p><strong>' . esc_html( $o['title'] ) . '.</strong> ' . esc_html( $o['text'] ) . ' <a href="' . esc_url( $o['url'] ) . '">' . esc_html( $o['cta'] ) . '</a></p>';
		}
		if ( function_exists( 'db_acct_stop_url' ) ) {
			$h .= '<p style="font-size:12px;color:#667085">You see these suggestions because you accept e-mails from Domain Brothers. <a href="' . esc_url( db_acct_stop_url( $email ) ) . '">Stop them</a>.</p>';
		}
		return $html . $h;
	},
	10,
	3
);

/* -------------------------------------------------------------- Styles */

add_action(
	'wp_head',
	function () {
		if ( ! is_singular() ) {
			return;
		}
		$post = get_post();
		if ( ! $post || ! has_shortcode( (string) $post->post_content, 'db_domain_register' ) ) {
			return;
		}
		echo '<style id="dbdr-growth-css">'
			. '.dbdr-bundle{margin:24px 0 0;padding:18px;border:1px solid #9bd14b;border-radius:12px;background:#f7fdf0}.dbdr-bundle h3{margin:0 0 4px;font-size:18px}'
			. '.dbdr-bundle-list{list-style:none;margin:12px 0;padding:0;display:grid;gap:8px}.dbdr-bundle-list li{display:flex;justify-content:space-between;gap:12px;align-items:center;padding:10px 12px;background:#fff;border:1px solid #e3e6ea;border-radius:8px}'
			. '.dbdr-bundle-list label{display:flex;gap:10px;align-items:center;margin:0}.dbdr-bundle-list .dbdr-name{font-size:16px;flex:none}'
			. '.dbdr-upsell{margin:16px 0 0;padding:12px 14px;border-radius:10px;background:#fffbea;border:1px solid #c9a227}'
			. '.dbdr-nudge{font-size:13px;color:#067647;font-weight:600}'
			. '</style>';
	},
	33
);
