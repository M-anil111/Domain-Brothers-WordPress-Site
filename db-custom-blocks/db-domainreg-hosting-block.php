<?php
/**
 * Hosting plans sold through the same WHMCS as domains. Loaded by db-domainreg-block.php.
 *
 *   ?view=hosting     plan cards: names, features and USD prices straight from WHMCS
 *                     (GetProducts for the product groups set in Tools > Domain registration)
 *   cart              a plan goes in the same cart and the same AddOrder as domains
 *   ?view=myhosting   the customer's services (GetClientsProducts), next due date,
 *                     control panel link; renewals come as invoices and use the reminders
 *                     and automatic payments already built
 *
 * Off until Host IT Smart adds GetProducts and GetClientsProducts to our API role and
 * sets up the plans in USD (docs/DOMAIN_REVENUE_PLAN.md section 4.1). Visitors see
 * hosting only when both domain registration and hosting are switched on;
 * administrators can preview it at any time.
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'db_dr_hosting_on' ) ) {
	/**
	 * Whether visitors may see and buy hosting.
	 *
	 * @return bool
	 */
	function db_dr_hosting_on() {
		$s = db_dr_settings();
		return ! empty( $s['hosting_on'] ) && ! empty( $s['hosting_gids'] ) && db_dr_is_on();
	}

	/**
	 * Whether this visitor may see hosting (on, or an administrator previewing).
	 *
	 * @return bool
	 */
	function db_dr_hosting_visible() {
		return db_dr_hosting_on() || current_user_can( 'manage_options' );
	}

	/**
	 * Hosting plans priced in USD, cached 30 minutes. Only the product groups set
	 * for Domain Brothers: never Host IT Smart's own catalogue.
	 *
	 * @param bool $fresh Skip the cache.
	 * @return array<int,array<string,mixed>>|WP_Error pid => plan
	 */
	function db_dr_get_products( $fresh = false ) {
		$s = db_dr_settings();
		if ( empty( $s['hosting_gids'] ) ) {
			return new WP_Error( 'db_dr_config', 'No hosting product groups are set.' );
		}
		$key = 'db_dr_products_' . $s['env'] . '_' . md5( implode( ',', $s['hosting_gids'] ) );
		if ( ! $fresh ) {
			$c = get_transient( $key );
			if ( is_array( $c ) ) {
				return $c;
			}
		}
		$all = array();
		foreach ( $s['hosting_gids'] as $gid ) {
			$r = db_dr_call( 'GetProducts', array( 'gid' => (int) $gid ) );
			if ( is_wp_error( $r ) ) {
				return $r;
			}
			$all += db_dr_products( $r, $s['hosting_gids'] );
		}
		set_transient( $key, $all, 30 * MINUTE_IN_SECONDS );
		update_option( 'db_dr_products_last', array( 't' => time(), 'env' => $s['env'], 'products' => $all ), false );
		return $all;
	}

	/**
	 * Hosting lines of the current cart, checked against the current plans.
	 *
	 * @param bool $fresh Read the plans from WHMCS now (placing an order).
	 * @return array{0:array<int,array<string,mixed>>,1:string[]}
	 */
	function db_dr_cart_hosting_lines( $fresh = false ) {
		$cart = db_dr_cart();
		$has  = false;
		foreach ( $cart as $l ) {
			if ( isset( $l['k'] ) && 'h' === $l['k'] ) {
				$has = true;
				break;
			}
		}
		if ( ! $has ) {
			return array( array(), array() );
		}
		if ( ! db_dr_hosting_visible() ) {
			return array( array(), array( 'Hosting is not available right now, so the hosting plan in your cart was left out.' ) );
		}
		$products = db_dr_get_products( $fresh );
		if ( is_wp_error( $products ) ) {
			return array( array(), array( 'We could not load the hosting plans right now. Please try again in a few minutes.' ) );
		}
		return db_dr_cart_hosting( $cart, $products );
	}

	/**
	 * Plan cards.
	 *
	 * @param array<int,array<string,mixed>> $products Plans.
	 * @param string                         $domain   Domain to pre-fill.
	 * @return string
	 */
	function db_dr_plan_cards_html( array $products, $domain = '' ) {
		$h = '<ul class="dbh-plans">';
		foreach ( $products as $p ) {
			$fid = 'dbh-d-' . (int) $p['pid'];
			$cid = 'dbh-c-' . (int) $p['pid'];
			$h  .= '<li class="dbh-plan"><h3>' . esc_html( $p['name'] ) . '</h3><p class="dbh-from">From <strong>' . esc_html( db_dr_money( db_dr_per_month( $p['cycles'] ) ) ) . '</strong>/mo</p>';
			if ( $p['features'] ) {
				$h .= '<ul class="dbh-feat">';
				foreach ( $p['features'] as $f ) {
					$h .= '<li>' . esc_html( $f ) . '</li>';
				}
				$h .= '</ul>';
			}
			$h .= '<form method="post" action="' . esc_url( db_dr_url( 'hosting' ) ) . '" class="dbh-buy">' . db_dr_form_fields( 'host_add' ) . '<input type="hidden" name="pid" value="' . (int) $p['pid'] . '">'
				. '<label for="' . esc_attr( $cid ) . '">Billing</label><select id="' . esc_attr( $cid ) . '" name="cycle">';
			foreach ( $p['cycles'] as $c => $price ) {
				$h .= '<option value="' . esc_attr( $c ) . '"' . selected( 'annually', $c, false ) . '>' . esc_html( db_dr_cycles()[ $c ][0] . ' — ' . db_dr_money( $price ) ) . '</option>';
			}
			$h .= '</select><label for="' . esc_attr( $fid ) . '">Domain for this plan</label><input id="' . esc_attr( $fid ) . '" name="host_domain" value="' . esc_attr( $domain ) . '" placeholder="yourbrand.com" required maxlength="120" autocomplete="off" autocapitalize="none" spellcheck="false">'
				. '<button type="submit" class="dbdr-btn">Add to cart<span class="screen-reader-text"> ' . esc_html( $p['name'] ) . '</span></button></form></li>';
		}
		return $h . '</ul>';
	}

	/**
	 * Hosting views, or null.
	 *
	 * @param string $v View.
	 * @return string|null
	 */
	function db_dr_hosting_view( $v ) {
		if ( 'hosting' === $v ) {
			if ( ! db_dr_hosting_visible() ) {
				return '<p>Hosting is not available yet.</p>';
			}
			$h = db_dr_flash_html() . '<h2 class="dbdr-h">Web hosting</h2><p class="dbdr-help">Hosting plans for your website and e-mail. Prices are in US dollars and renew at the same price. Add a plan to the same order as your domain.</p>';
			if ( ! db_dr_hosting_on() ) {
				$h = '<p class="dbdr-preview" role="note"><strong>Preview:</strong> hosting is switched off for visitors.</p>' . $h;
			}
			$products = db_dr_get_products();
			if ( is_wp_error( $products ) || ! $products ) {
				return $h . '<p class="dbdr-msg" role="alert">Hosting plans are not available right now. Please try again later.</p>';
			}
			$first = '';
			foreach ( db_dr_cart() as $l ) {
				if ( empty( $l['k'] ) ) {
					$first = $l['d'];
					break;
				}
			}
			$h .= db_dr_plan_cards_html( $products, $first ) . db_dr_cart_bar_html();
			$h .= '<p class="dbdr-upsell dbdr-upsell--h"><strong>Already have a website somewhere else?</strong> Our team moves your website and e-mail for you, with nothing going offline. <a href="' . esc_url( db_dr_url( 'migrate' ) ) . '">Request a move</a></p>';
			$h .= '<section class="dbh-faq" aria-labelledby="dbh-fq"><h3 id="dbh-fq">Hosting questions</h3>';
			foreach ( db_dr_hosting_faq() as $f ) {
				$h .= '<details class="dbl-faq"><summary>' . esc_html( $f[0] ) . '</summary><p>' . esc_html( $f[1] ) . '</p></details>';
			}
			return $h . '</section>';
		}
		if ( 'myhosting' === $v ) {
			$gate = function_exists( 'db_dr_account_gate' ) ? db_dr_account_gate() : 0;
			$nav  = function_exists( 'db_dr_account_nav' ) ? db_dr_account_nav( 'myhosting' ) : '';
			if ( is_string( $gate ) ) {
				return $nav . $gate;
			}
			$h = $nav . db_dr_flash_html() . '<h2 class="dbdr-h">My hosting</h2>';
			$r = db_dr_call( 'GetClientsProducts', array( 'clientid' => (int) $gate, 'limitnum' => 100 ) );
			if ( is_wp_error( $r ) ) {
				return $h . '<p class="dbdr-msg" role="alert">' . esc_html( db_dr_customer_wp_error( $r )->get_error_message() ) . '</p>';
			}
			$list = array_values( array_filter( db_dr_services( $r ), function ( $x ) use ( $gate ) { return $x['userid'] === (int) $gate; } ) );
			if ( ! $list ) {
				return $h . '<div class="dbdr-empty"><p>You have no hosting yet.</p>' . ( db_dr_hosting_visible() ? '<a class="dbdr-btn" href="' . esc_url( db_dr_url( 'hosting' ) ) . '">See hosting plans</a>' : '' ) . '</div>';
			}
			$panel = (string) db_dr_settings()['hosting_panel'];
			$h    .= '<div class="dbdr-table-wrap"><table class="dbdr-table"><thead><tr><th scope="col">Plan</th><th scope="col">Domain</th><th scope="col">Status</th><th scope="col">Next payment</th><th scope="col" class="num">Price</th><th scope="col"><span class="screen-reader-text">Actions</span></th></tr></thead><tbody>';
			foreach ( $list as $x ) {
				$cyc = isset( db_dr_cycles()[ $x['cycle'] ] ) ? ' / ' . strtolower( db_dr_cycles()[ $x['cycle'] ][0] ) : '';
				$h  .= '<tr><th scope="row">' . esc_html( $x['name'] ) . '</th><td>' . esc_html( '' !== $x['domain'] ? $x['domain'] : '—' ) . '</td><td><span class="dbdr-pill dbdr-pill--' . esc_attr( sanitize_html_class( strtolower( $x['status'] ) ) ) . '">' . esc_html( 'Pending' === $x['status'] ? 'Being set up' : $x['status'] ) . '</span></td>'
					. '<td>' . esc_html( function_exists( 'db_dr_date' ) ? db_dr_date( $x['nextdue'] ) : $x['nextdue'] ) . '</td><td class="num">' . esc_html( db_dr_money( $x['amount'] ) . $cyc ) . '</td>'
					. '<td>' . ( 'Active' === $x['status'] && '' !== $panel ? '<a class="dbdr-btn dbdr-btn--sm" href="' . esc_url( $panel ) . '" target="_blank" rel="noopener">Control panel</a>' : '' ) . '</td></tr>';
			}
			$h .= '</tbody></table></div><p class="dbdr-help">Hosting renews by invoice before the next payment date. With automatic renewal payments on (in My domains), we charge your saved card after e-mailing you; otherwise we send reminders. We e-mail your control panel details when the plan is ready.</p>';
			return $h;
		}
		return null;
	}

	/**
	 * Hosting questions (visible text; also used for FAQ schema).
	 *
	 * @return array<int,array{0:string,1:string}>
	 */
	function db_dr_hosting_faq() {
		return function_exists( 'db_kb_faq_pairs' ) ? db_kb_faq_pairs( 'hosting-plans', db_dr_hosting_faq_static() ) : db_dr_hosting_faq_static();
	}
}

if ( ! function_exists( 'db_dr_hosting_faq_static' ) ) {
	function db_dr_hosting_faq_static() {
		return array(
			array( 'Do I need a domain to buy hosting?', 'Yes. Each plan is set up for one domain: one you register with us in the same order, or one you already own elsewhere. For a domain registered elsewhere you point its name servers to us after the plan is set up.' ),
			array( 'How do I renew my hosting?', 'We e-mail an invoice before the next payment date. Pay it from My hosting, or turn on automatic renewal payments and we charge your saved card after e-mailing you first.' ),
			array( 'Can you move my website from another host?', 'Yes. After you buy a plan, ask us to move your site and e-mail. We copy everything, check it on a temporary address, then switch your domain over so the site keeps running.' ),
			array( 'Can I change plans later?', 'Yes. Contact us and we will move you to a larger or smaller plan.' ),
		);
	}

	/**
	 * Hosting offer under the cart when it has domains but no hosting.
	 *
	 * @param string $domain First domain in the cart.
	 * @return string
	 */
	function db_dr_hosting_upsell_html( $domain ) {
		if ( ! db_dr_hosting_on() ) {
			return '';
		}
		$products = db_dr_get_products();
		if ( is_wp_error( $products ) || ! $products ) {
			return '';
		}
		$low = 0.0;
		foreach ( $products as $p ) {
			$m   = db_dr_per_month( $p['cycles'] );
			$low = 0.0 === $low || $m < $low ? $m : $low;
		}
		return '<p class="dbdr-upsell dbdr-upsell--h"><strong>Need a website or e-mail for ' . esc_html( $domain ) . '?</strong> Hosting plans from ' . esc_html( db_dr_money( $low ) ) . '/mo can go in this same order. <a href="' . esc_url( db_dr_url( 'hosting' ) ) . '">See hosting plans</a></p>';
	}
}

/* ---------------------------------------------------------- Add a plan */

add_action(
	'template_redirect',
	function () {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['dbdr_action'] ) || 'host_add' !== $_POST['dbdr_action'] || ! is_singular() ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
			return;
		}
		$post = get_post();
		if ( ! $post || ! has_shortcode( (string) $post->post_content, 'db_domain_register' ) || ! db_dr_hosting_visible() ) {
			return;
		}
		if ( ! isset( $_POST['_dbdr'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_dbdr'] ) ), 'dbdr' ) || ( function_exists( 'db_wl_same_origin' ) && ! db_wl_same_origin() ) ) {
			db_dr_flash( 'That form expired. Please try again.' );
			wp_safe_redirect( db_dr_url( 'hosting' ), 303 );
			exit;
		}
		nocache_headers();
		$pid   = isset( $_POST['pid'] ) ? absint( $_POST['pid'] ) : 0;
		$cycle = isset( $_POST['cycle'] ) ? sanitize_key( wp_unslash( $_POST['cycle'] ) ) : '';
		$dom   = isset( $_POST['host_domain'] ) ? strtolower( trim( sanitize_text_field( wp_unslash( $_POST['host_domain'] ) ) ) ) : '';
		$dom   = preg_replace( '#^(https?://)?(www\.)?#', '', $dom );
		$dom   = preg_replace( '#[/?\#].*$#', '', $dom );
		$back  = db_dr_url( 'hosting' );
		$plans = db_dr_get_products();
		if ( is_wp_error( $plans ) || ! isset( $plans[ $pid ] ) || ! isset( $plans[ $pid ]['cycles'][ $cycle ] ) ) {
			db_dr_flash( 'That plan is not available. Please choose again.' );
			wp_safe_redirect( $back, 303 );
			exit;
		}
		if ( ! preg_match( '/^[a-z0-9](?:[a-z0-9\-]{0,61}[a-z0-9])?(\.[a-z0-9\-]{2,63}){1,2}$/', $dom ) ) {
			db_dr_flash( 'Enter the domain this plan is for, for example yourbrand.com.' );
			wp_safe_redirect( $back, 303 );
			exit;
		}
		$lines = db_dr_cart();
		foreach ( $lines as $l ) {
			if ( isset( $l['k'] ) && 'h' === $l['k'] && $l['d'] === $dom ) {
				db_dr_flash( 'There is already a hosting plan for ' . $dom . ' in your cart.' );
				wp_safe_redirect( db_dr_url( 'cart' ), 303 );
				exit;
			}
		}
		if ( count( $lines ) >= 20 ) {
			db_dr_flash( 'Your cart is full (20 items). Check out, then start a new order.' );
			wp_safe_redirect( db_dr_url( 'cart' ), 303 );
			exit;
		}
		$lines[] = array( 'k' => 'h', 'pid' => $pid, 'c' => $cycle, 'd' => $dom );
		db_dr_cart_save( $lines );
		db_dr_flash( $plans[ $pid ]['name'] . ' hosting for ' . $dom . ' is in your cart.', 'ok' );
		wp_safe_redirect( db_dr_url( 'cart' ), 303 );
		exit;
	},
	6
);

/* ------------------------------------------------------------- Schema */

add_action(
	'wp_head',
	function () {
		$c = function_exists( 'db_dr_seo_ctx' ) ? db_dr_seo_ctx() : null;
		if ( ! $c || 'hosting' !== $c['view'] || ! db_dr_hosting_on() ) {
			return;
		}
		$products = db_dr_get_products();
		if ( is_wp_error( $products ) || ! $products ) {
			return;
		}
		$offers = array();
		foreach ( $products as $p ) {
			foreach ( $p['cycles'] as $cyc => $price ) {
				$offers[] = array(
					'@type'              => 'Offer',
					'name'               => $p['name'] . ' (' . db_dr_cycles()[ $cyc ][0] . ')',
					'price'              => number_format( $price, 2, '.', '' ),
					'priceCurrency'      => 'USD',
					'priceSpecification' => array( '@type' => 'UnitPriceSpecification', 'price' => number_format( $price, 2, '.', '' ), 'priceCurrency' => 'USD', 'billingDuration' => 'P' . db_dr_cycles()[ $cyc ][1] . 'M' ),
				);
			}
		}
		$graph = array(
			array( '@context' => 'https://schema.org', '@type' => 'Service', 'name' => 'Web hosting', 'serviceType' => 'Web hosting', 'url' => db_dr_url( 'hosting' ), 'provider' => array( '@type' => 'Organization', 'name' => 'Domain Brothers' ), 'hasOfferCatalog' => array( '@type' => 'OfferCatalog', 'name' => 'Hosting plans', 'itemListElement' => $offers ) ),
			db_dr_faq_schema( db_dr_hosting_faq() ),
		);
		foreach ( $graph as $g ) {
			echo '<script type="application/ld+json">' . wp_json_encode( $g, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . '</script>' . "\n";
		}
	},
	41
);

/* ------------------------------------------------------------- Admin */

add_action(
	'admin_post_db_dr_hosting_page',
	function () {
		db_dr_guard( 'db_dr_hosting_page' );
		$existing = (int) get_option( 'db_dr_hosting_page_id' );
		if ( $existing && get_post( $existing ) ) {
			db_dr_notice( 'warn', 'The hosting page already exists.' );
			db_dr_back();
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'private',
				'post_title'   => 'Web Hosting',
				'post_name'    => 'web-hosting',
				'post_content' => '<!-- wp:shortcode -->[db_domain_register view="hosting"]<!-- /wp:shortcode -->',
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			db_dr_notice( 'error', 'Page not created: ' . $id->get_error_message() );
		} else {
			update_option( 'db_dr_hosting_page_id', (int) $id, false );
			db_dr_notice( 'ok', 'Hosting page created as a private page. Publish it when hosting goes live; links then point to it.' );
		}
		db_dr_back();
	}
);

add_action(
	'admin_post_db_dr_products',
	function () {
		db_dr_guard( 'db_dr_products' );
		$p = db_dr_get_products( true );
		db_dr_notice( is_wp_error( $p ) ? 'error' : 'ok', is_wp_error( $p ) ? 'Hosting plans not loaded: ' . $p->get_error_message() : count( $p ) . ' hosting plans with a USD price loaded from WHMCS.' );
		db_dr_back();
	}
);

if ( ! function_exists( 'db_dr_admin_hosting_section' ) ) {
	/**
	 * Hosting on Tools > Domain registration: plans exactly as WHMCS returned them.
	 */
	function db_dr_admin_hosting_section() {
		$s    = db_dr_settings();
		$last = get_option( 'db_dr_products_last', array() );
		echo '<h2>Hosting plans</h2><p style="max-width:860px">Status for visitors: <strong>' . ( db_dr_hosting_on() ? 'On' : 'Off' ) . '</strong>. Hosting needs Host IT Smart to add <code>GetProducts</code> and <code>GetClientsProducts</code> to our API role and to set up the Domain Brothers plans in USD; set the group IDs and the switch in the settings form above. Plans, features and prices come only from WHMCS.</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'db_dr_products' );
		echo '<input type="hidden" name="action" value="db_dr_products"><button class="button"' . ( $s['hosting_gids'] && db_dr_has_credentials( $s['env'] ) ? '' : ' disabled' ) . '>Load hosting plans from WHMCS</button> <a class="button" href="' . esc_url( db_dr_url( 'hosting' ) ) . '">Preview the hosting page</a></form>';
		$hp = (int) get_option( 'db_dr_hosting_page_id' );
		if ( $hp && get_post( $hp ) ) {
			echo '<p>Hosting page: <a href="' . esc_url( get_permalink( $hp ) ) . '">' . esc_html( get_permalink( $hp ) ) . '</a> (' . esc_html( get_post_status( $hp ) ) . ').</p>';
		} else {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:8px">';
			wp_nonce_field( 'db_dr_hosting_page' );
			echo '<input type="hidden" name="action" value="db_dr_hosting_page"><button class="button">Create the /web-hosting/ page (private)</button></form>';
		}
		if ( is_array( $last ) && ! empty( $last['products'] ) ) {
			echo '<table class="widefat striped" style="max-width:1000px;margin-top:10px"><thead><tr><th>Plan (pid)</th><th>Group</th><th>USD prices</th><th>Features</th></tr></thead><tbody>';
			foreach ( $last['products'] as $p ) {
				$pr = array();
				foreach ( $p['cycles'] as $c => $v ) {
					$pr[] = db_dr_cycles()[ $c ][0] . ' ' . db_dr_money( $v );
				}
				echo '<tr><td>' . esc_html( $p['name'] . ' (' . $p['pid'] . ')' ) . '</td><td>' . (int) $p['gid'] . '</td><td>' . esc_html( implode( ', ', $pr ) ) . '</td><td>' . esc_html( implode( '; ', array_slice( $p['features'], 0, 5 ) ) ) . '</td></tr>';
			}
			echo '</tbody></table><p class="description">Read ' . esc_html( human_time_diff( (int) $last['t'] ) ) . ' ago. A billing period with a set-up fee is not offered (the first payment would differ from the price shown).</p>';
		}
	}
}

/* ------------------------------------------------------------- Styles */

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
		echo '<style id="dbh-css">'
			. '.dbh-plans{list-style:none;margin:20px 0;padding:0;display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(250px,1fr))}'
			. '.dbh-plan{display:flex;flex-direction:column;gap:10px;padding:22px;border:1px solid #e3e6ea;border-radius:14px;background:#fff}.dbh-plan h3{margin:0;font-size:20px}'
			. '.dbh-from{margin:0;font-size:15px;color:#444}.dbh-from strong{font-size:26px;color:#0b1f3a;font-variant-numeric:tabular-nums}'
			. '.dbh-feat{margin:0;padding:0 0 0 18px;font-size:14px;color:#344054;display:grid;gap:4px}'
			. '.dbh-buy{display:grid;gap:6px;margin-top:auto}.dbh-buy label{font-size:13px;font-weight:600}.dbh-buy select,.dbh-buy input{min-height:42px;border:1px solid #c9ced6;border-radius:8px;padding:0 10px;font-size:15px}'
			. '.dbh-faq{margin:28px 0 0}.dbh-faq h3{font-size:20px}.dbl-faq{border-bottom:1px solid #e3e6ea}.dbl-faq summary{cursor:pointer;padding:14px 4px;font-weight:600}.dbl-faq p{margin:0 4px 14px;color:#4b5563}'
			. '.dbdr-line--h{border-color:#c9d8f0;background:#f8fbff}.dbdr-name small{font-weight:500;color:#555}.dbdr-upsell--h{background:#f0f6ff;border-color:#9dbbe8}'
			. '</style>';
	},
	34
);
