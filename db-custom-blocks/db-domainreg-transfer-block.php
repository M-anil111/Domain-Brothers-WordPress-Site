<?php
/**
 * Transfer to Domain Brothers (GoDaddy move, step 1). Loaded by db-domainreg-block.php.
 *
 *   ?view=transfer               the page: paste names, a GoDaddy walk-through, questions
 *   ?view=transfer&tnames=...    the check of each pasted name (noindex)
 *
 * Each name is checked before it goes in the cart: we take transfers of its
 * extension (WHMCS transfer price list), it is registered, it is unlocked, and it
 * is older than 60 days (registration and last transfer), read from the
 * registry's public RDAP record. Names that pass, or that could not be checked,
 * go in the same cart as registrations and hosting. The authorisation code is
 * asked for at checkout and sent to WHMCS with AddOrder (domaintype=transfer);
 * it is never stored here. Progress then shows in My domains ("Transfer in
 * progress", from WHMCS).
 *
 * A dedicated page (shortcode [db_domain_register view="transfer"]) can be created
 * private from Tools > Domain registration; links use it once it is published.
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'db_dr_transfer_rdap' ) ) {
	/**
	 * Registry (RDAP) answer for a name, cached for 10 minutes.
	 *
	 * @param string $name  Name.
	 * @param float  $until Time budget (microtime) after which no new lookup starts.
	 * @return array{0:int|null,1:array<string,mixed>|null} [HTTP status, answer]
	 */
	function db_dr_transfer_rdap( $name, $until ) {
		$key = 'db_dr_rdap_' . md5( $name );
		$hit = get_transient( $key );
		if ( is_array( $hit ) && array_key_exists( 'c', $hit ) ) {
			return array( $hit['c'], $hit['j'] );
		}
		if ( microtime( true ) > $until ) {
			return array( null, null );
		}
		$res  = wp_remote_get( 'https://rdap.org/domain/' . rawurlencode( $name ), array( 'timeout' => 4, 'redirection' => 3, 'headers' => array( 'Accept' => 'application/rdap+json' ) ) );
		$code = is_wp_error( $res ) ? null : (int) wp_remote_retrieve_response_code( $res );
		$json = null;
		if ( 200 === $code ) {
			$d = json_decode( (string) wp_remote_retrieve_body( $res ), true );
			// Keep only what the check reads: no contact data is stored.
			$json = is_array( $d ) ? array( 'status' => (array) ( $d['status'] ?? array() ), 'events' => (array) ( $d['events'] ?? array() ) ) : null;
			$code = $json ? 200 : null;
		}
		if ( 200 === $code || 404 === $code ) {
			set_transient( $key, array( 'c' => $code, 'j' => $json ), 10 * MINUTE_IN_SECONDS );
		}
		return array( $code, $json );
	}

	/**
	 * Check a list of names for transfer.
	 *
	 * @param string[] $names Names.
	 * @return array<string,array{state:string,reason:string,price:float|null,expires:int}>|WP_Error
	 */
	function db_dr_transfer_check_names( array $names ) {
		$pricing = db_dr_get_pricing();
		if ( is_wp_error( $pricing ) ) {
			return $pricing;
		}
		$until = microtime( true ) + 12; // a long paste never stalls the page
		$out   = array();
		foreach ( $names as $n ) {
			$t     = db_dr_tld_of( $n, array_keys( $pricing ) );
			$price = null;
			if ( '' !== $t && ! empty( $pricing[ $t ]['transfer'] ) ) {
				$tp    = $pricing[ $t ]['transfer'];
				$price = (float) ( $tp[1] ?? reset( $tp ) );
			}
			list( $code, $json ) = null === $price ? array( null, null ) : db_dr_transfer_rdap( $n, $until );
			$out[ $n ]           = db_dr_transfer_verdict( $n, $price, $code, $json, time() );
		}
		return $out;
	}

	/**
	 * Lowest one-year transfer price we offer, or null.
	 *
	 * @return float|null
	 */
	function db_dr_transfer_from_price() {
		$s       = db_dr_settings();
		$pricing = get_transient( 'db_dr_pricing_' . $s['env'] . '_' . (int) $s['currency_id'] );
		$low     = null;
		foreach ( is_array( $pricing ) ? $pricing : array() as $row ) {
			if ( ! empty( $row['transfer'][1] ) && ( null === $low || (float) $row['transfer'][1] < $low ) ) {
				$low = (float) $row['transfer'][1];
			}
		}
		return $low;
	}

	/**
	 * Questions shown on the page (and as FAQ schema).
	 *
	 * @return array<int,array{0:string,1:string}>
	 */
	function db_dr_transfer_faq() {
		return function_exists( 'db_kb_faq_pairs' ) ? db_kb_faq_pairs( 'domain-transfer', db_dr_transfer_faq_static() ) : db_dr_transfer_faq_static();
	}
}

if ( ! function_exists( 'db_dr_transfer_faq_static' ) ) {
	function db_dr_transfer_faq_static() {
		return array(
			array( 'Will my website or e-mail stop working during the transfer?', 'No. A transfer keeps the name servers and DNS records the name uses today, so your website and e-mail carry on as before. Only the company that registers the name changes.' ),
			array( 'How long does a transfer take?', 'Usually 5 to 7 days. Your current registrar may e-mail you to approve the transfer; approving it finishes the transfer sooner.' ),
			array( 'What happens to the time left on my domain?', 'You keep it. A transfer adds one year to the current expiry date, and the transfer price pays for that year.' ),
			array( 'Why can a name not be transferred yet?', 'Registries do not allow a transfer in the first 60 days after a name is registered or transferred. A name also cannot move while it is locked at its current registrar, while a transfer is already running, or while it is being deleted.' ),
			array( 'What is an authorisation code?', 'A password for the transfer, also called an EPP or transfer code. Your current registrar gives it to you. You enter it at checkout; we pass it to the registry and do not keep it.' ),
			array( 'Can I transfer a premium domain I bought from Domain Brothers?', 'Yes. Transfer it here once 60 days have passed since it was last registered or transferred, then renew it in the same place as your other names.' ),
		);
	}

	/**
	 * The transfer page, or null for any other view.
	 *
	 * @param string $v View.
	 * @return string|null
	 */
	function db_dr_transfer_view( $v ) {
		if ( 'transfer' !== $v ) {
			return null;
		}
		$raw  = isset( $_GET['tnames'] ) && is_string( $_GET['tnames'] ) ? sanitize_textarea_field( wp_unslash( $_GET['tnames'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$list = db_dr_parse_name_list( $raw, 20 );
		$from = db_dr_transfer_from_price();
		$h    = db_dr_flash_html() . '<div class="dbt">';
		$h   .= '<h2 class="dbdr-h">Transfer your domains to Domain Brothers</h2>'
			. '<p class="dbt-lead">Move names from GoDaddy or any other registrar in a few steps. We check each name first, the transfer adds a year' . ( null !== $from ? ', and transfers start at ' . esc_html( db_dr_money( $from ) ) : '' ) . '. Your website and e-mail keep working.</p>';
		$h   .= '<form class="dbt-form" method="get" action="' . esc_url( db_dr_url( 'transfer' ) ) . '">';
		// Keep ?view=transfer when the page is the registration page itself.
		$base = wp_parse_url( db_dr_url( 'transfer' ), PHP_URL_QUERY );
		if ( $base ) {
			parse_str( $base, $bq );
			foreach ( $bq as $k => $val ) {
				$h .= '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( (string) $val ) . '">';
			}
		}
		$h .= '<label class="dbdr-label" for="dbt-names">Domain names, one per line (up to 20)</label>'
			. '<textarea id="dbt-names" name="tnames" rows="4" required spellcheck="false" autocapitalize="off" placeholder="yourbrand.com&#10;yourbrand.ca">' . esc_textarea( implode( "\n", $list['names'] ) ) . '</textarea>'
			. '<button type="submit" class="dbdr-btn">Check names</button></form>';

		if ( '' !== trim( $raw ) ) {
			$h .= db_dr_transfer_results_html( $list );
		}

		$h .= '<section class="dbt-sec" aria-labelledby="dbt-how"><h3 id="dbt-how">How a domain transfer works</h3><ol class="dbt-steps">'
			. '<li><strong>Prepare the name at your current registrar.</strong> Turn off the transfer lock and get the authorisation code. After you check your names here, save a copy of each name\'s DNS records, so you always have your website and e-mail settings.</li>'
			. '<li><strong>Check and order here.</strong> Paste your names above, add the ones that are ready, and enter each code at checkout.</li>'
			. '<li><strong>Approve and wait.</strong> Your current registrar may e-mail you to approve. The transfer finishes within 5 to 7 days, and the name appears in My domains.</li>'
			. '</ol></section>';
		$h .= '<section class="dbt-sec" aria-labelledby="dbt-pre"><h3 id="dbt-pre">Before a domain transfer: your checklist</h3><ol class="dbt-steps">'
			. '<li><strong>Check eligibility.</strong> The name must be at least 60 days old and not recently transferred.</li>'
			. '<li><strong>Verify the contact details.</strong> The registrant e-mail address must be active and readable.</li>'
			. '<li><strong>Unlock the domain.</strong> Turn off the domain lock at your current registrar.</li>'
			. '<li><strong>Get the authorisation (EPP) code.</strong> Your current registrar provides it; it is required for every domain transfer.</li>'
			. '<li><strong>Turn off privacy for now.</strong> Switching WHOIS privacy off briefly lets verification e-mails reach you.</li>'
			. '<li><strong>Check the expiry date.</strong> Renew a name that is about to expire so the domain transfer does not fail.</li>'
			. '<li><strong>Note your settings.</strong> Write down DNS records, e-mail settings and name servers before you start.</li>'
			. '<li><strong>Confirm there is no dispute.</strong> A name in a legal or ownership dispute cannot move.</li>'
			. '<li><strong>Keep the name active.</strong> Do not cancel the old service until the domain transfer is complete.</li>'
			. '</ol></section>';
		$h .= '<section class="dbt-sec" aria-labelledby="dbt-why"><h3 id="dbt-why">Why transfer your domain to us</h3><ul class="dbt-steps">'
			. '<li><strong>A simple process.</strong> A clear domain transfer with no technical detours.</li>'
			. '<li><strong>Help from real people.</strong> We guide you through each step of the domain transfer.</li>'
			. '<li><strong>One place for every name.</strong> Manage domains, DNS, renewals and security from one dashboard.</li>'
			. '<li><strong>Security and control.</strong> Strong protection and full control over ownership and settings.</li>'
			. '<li><strong>Clear pricing.</strong> The price you see is the price you pay at checkout.</li>'
			. '<li><strong>An extra year.</strong> Every domain transfer adds one year to the expiry date.</li>'
			. '<li><strong>Renewal reminders.</strong> We remind you before a name expires.</li>'
			. '</ul></section>';
		$h .= '<section class="dbt-sec" id="dbdr-godaddy" aria-labelledby="dbt-gd"><h3 id="dbt-gd">Moving from GoDaddy</h3>'
			. '<ol class="dbt-steps">'
			. '<li>Sign in to your GoDaddy account and open your domain list (Domain Portfolio).</li>'
			. '<li>Select the domain and open its settings. Turn the domain lock (transfer lock) off.</li>'
			. '<li>In the same settings, choose to transfer the domain to another registrar and copy the authorisation code GoDaddy shows or e-mails to you.</li>'
			. '<li>Check that the contact e-mail on the domain is one you can read, in case an approval e-mail is sent.</li>'
			. '<li>Come back here, check the name and enter the code at checkout.</li>'
			. '</ol><p class="dbdr-help">GoDaddy changes its screens from time to time; the lock and the authorisation code are always in the domain\'s settings. Other registrars work the same way.</p></section>';
		$h .= '<section class="dbt-sec dbh-faq" aria-labelledby="dbt-fq"><h3 id="dbt-fq">Transfer questions</h3>';
		foreach ( db_dr_transfer_faq() as $f ) {
			$h .= '<details class="dbl-faq"><summary>' . esc_html( $f[0] ) . '</summary><p>' . esc_html( $f[1] ) . '</p></details>';
		}
		return $h . '</section>' . db_dr_cart_bar_html() . '</div>';
	}

	/**
	 * The check of each pasted name, with add buttons.
	 *
	 * @param array{names:string[],invalid:string[],more:bool} $list Parsed names.
	 * @return string
	 */
	function db_dr_transfer_results_html( array $list ) {
		$h = '<div class="dbt-res" aria-live="polite">';
		if ( $list['invalid'] ) {
			$h .= '<p class="dbdr-msg">Not a domain name, so left out: ' . esc_html( implode( ', ', $list['invalid'] ) ) . '.</p>';
		}
		if ( $list['more'] ) {
			$h .= '<p class="dbdr-msg">Only the first 20 names were checked. Order these, then check the rest.</p>';
		}
		if ( ! $list['names'] ) {
			return $h . '</div>';
		}
		$res = db_dr_transfer_check_names( $list['names'] );
		if ( is_wp_error( $res ) ) {
			return $h . '<p class="dbdr-msg" role="alert">' . esc_html( db_dr_customer_wp_error( $res )->get_error_message() ) . '</p></div>';
		}
		$in_cart = array();
		foreach ( db_dr_cart() as $l ) {
			if ( isset( $l['k'] ) && 't' === $l['k'] ) {
				$in_cart[] = $l['d'];
			}
		}
		$label = array( 'ready' => 'Ready to transfer', 'blocked' => 'Not yet', 'unregistered' => 'Not registered', 'unknown' => 'Could not check', 'unsupported' => 'Not offered' );
		$add   = array();
		$total = 0.0;
		$h    .= '<ul class="dbdr-list dbt-list">';
		foreach ( $res as $n => $r ) {
			$h .= '<li class="dbdr-item dbt-' . esc_attr( $r['state'] ) . '"><span class="dbdr-name">' . esc_html( $n ) . '</span><span class="dbt-chip">' . esc_html( $label[ $r['state'] ] ) . '</span>';
			if ( null !== $r['price'] && in_array( $r['state'], array( 'ready', 'unknown' ), true ) ) {
				$h .= '<span class="dbdr-price">' . esc_html( db_dr_money( $r['price'] ) ) . '<small> incl. 1 year</small></span>';
				if ( in_array( $n, $in_cart, true ) ) {
					$h .= '<a class="dbdr-btn dbdr-btn--in" href="' . esc_url( db_dr_url( 'cart' ) ) . '"><span aria-hidden="true">&#10003;</span> In cart</a>';
				} else {
					$h .= '<form method="post" action="' . esc_url( db_dr_url( 'transfer' ) ) . '" class="dbdr-addf">' . db_dr_form_fields( 'transfer_add' )
						. '<input type="hidden" name="names[]" value="' . esc_attr( $n ) . '"><button type="submit" class="dbdr-btn">Add transfer<span class="screen-reader-text"> ' . esc_html( $n ) . '</span></button></form>';
					$add[]  = $n;
					$total += (float) $r['price'];
				}
			} elseif ( 'unregistered' === $r['state'] ) {
				$h .= '<a class="dbdr-link" href="' . esc_url( db_dr_url( '', array( 'q' => $n ) ) ) . '">Register it</a>';
			}
			if ( in_array( $r['state'], array( 'ready', 'blocked', 'unknown' ), true ) ) {
				$h .= '<a class="dbdr-link dbt-dns" href="' . esc_url( add_query_arg( 'dnscopy', $n, db_dr_url( 'transfer' ) ) ) . '" download>Save a copy of its DNS records</a>';
			}
			$h .= '<p class="dbt-why">' . esc_html( $r['reason'] ) . ( $r['expires'] > 0 ? ' Expires ' . esc_html( gmdate( 'j M Y', $r['expires'] ) ) . '; after the transfer, ' . esc_html( gmdate( 'j M Y', (int) strtotime( '+1 year', $r['expires'] ) ) ) . '.' : '' ) . '</p></li>';
		}
		$h .= '</ul>';
		if ( count( $add ) > 1 ) {
			$h .= '<form class="dbdr-all" method="post" action="' . esc_url( db_dr_url( 'transfer' ) ) . '">' . db_dr_form_fields( 'transfer_add' )
				. '<p class="dbdr-all-t"><strong>Transfer all ' . count( $add ) . ' names</strong> <span>' . esc_html( implode( ', ', $add ) ) . '</span></p>';
			foreach ( $add as $n ) {
				$h .= '<input type="hidden" name="names[]" value="' . esc_attr( $n ) . '">';
			}
			$h .= '<button type="submit" class="dbdr-btn">Add all for ' . esc_html( db_dr_money( $total ) ) . '</button></form>';
		}
		return $h . '</div>';
	}
}

// A copy of a name's public DNS records, to keep before the transfer (GoDaddy move, step 2).
add_action(
	'template_redirect',
	function () {
		if ( empty( $_GET['dnscopy'] ) || ! is_string( $_GET['dnscopy'] ) || ! is_singular() ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$post = get_post();
		if ( ! $post || ! has_shortcode( (string) $post->post_content, 'db_domain_register' ) || ! db_dr_can_order() ) {
			return;
		}
		$list = db_dr_parse_name_list( sanitize_text_field( wp_unslash( $_GET['dnscopy'] ) ), 1 ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $list['names'] || ! function_exists( 'dns_get_record' ) ) {
			wp_safe_redirect( db_dr_url( 'transfer' ), 302 );
			exit;
		}
		// 20 copies per visitor per 10 minutes: public DNS lookups, but not a free scanner.
		$ip  = function_exists( 'db_wl_ip' ) ? db_wl_ip() : ( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
		$key = 'db_dr_dnscopy_' . md5( $ip );
		$n   = (int) get_transient( $key );
		if ( $n >= 20 ) {
			db_dr_flash( 'Too many copies in a short time. Please try again in a few minutes.' );
			wp_safe_redirect( db_dr_url( 'transfer' ), 302 );
			exit;
		}
		set_transient( $key, $n + 1, 10 * MINUTE_IN_SECONDS );
		$name = $list['names'][0];
		$rows = array();
		foreach ( array( $name => DNS_A | DNS_AAAA | DNS_MX | DNS_TXT | DNS_NS | DNS_CAA, 'www.' . $name => DNS_A | DNS_AAAA | DNS_CNAME, 'mail.' . $name => DNS_A | DNS_CNAME, '_dmarc.' . $name => DNS_TXT ) as $host => $types ) {
			$r = @dns_get_record( $host, $types ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- a missing host is normal
			if ( is_array( $r ) ) {
				$rows = array_merge( $rows, $r );
			}
		}
		nocache_headers();
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . preg_replace( '/[^a-z0-9.\-]/', '', $name ) . '-dns-records.txt"' );
		header( 'X-Robots-Tag: noindex, nofollow' );
		echo db_dr_dns_copy_text( $name, $rows, time() ); // phpcs:ignore WordPress.Security.EscapeOutput -- plain-text download
		exit;
	},
	2
);

// Add transfers to the cart, after checking each name again.
add_action(
	'template_redirect',
	function () {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['dbdr_action'] ) || 'transfer_add' !== $_POST['dbdr_action'] || ! is_singular() ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
			return;
		}
		$post = get_post();
		if ( ! $post || ! has_shortcode( (string) $post->post_content, 'db_domain_register' ) || ! db_dr_can_order() ) {
			return;
		}
		if ( ! isset( $_POST['_dbdr'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_dbdr'] ) ), 'dbdr' ) || ( function_exists( 'db_wl_same_origin' ) && ! db_wl_same_origin() ) ) {
			db_dr_flash( 'That form expired. Please try again.' );
			wp_safe_redirect( db_dr_url( 'transfer' ), 303 );
			exit;
		}
		nocache_headers();
		$names = isset( $_POST['names'] ) && is_array( $_POST['names'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['names'] ) ) : array();
		$list  = db_dr_parse_name_list( implode( "\n", $names ), 20 );
		$res   = $list['names'] ? db_dr_transfer_check_names( $list['names'] ) : array();
		if ( is_wp_error( $res ) ) {
			db_dr_flash( db_dr_customer_wp_error( $res )->get_error_message() );
			wp_safe_redirect( db_dr_url( 'transfer' ), 303 );
			exit;
		}
		$lines = db_dr_cart();
		$added = 0;
		$skip  = array();
		foreach ( $res as $n => $r ) {
			if ( ! in_array( $r['state'], array( 'ready', 'unknown' ), true ) ) {
				$skip[] = $n;
				continue;
			}
			list( $lines, $err ) = db_dr_cart_add_transfer( $lines, $n );
			if ( '' !== $err ) {
				db_dr_flash( $err );
				break;
			}
			$added++;
		}
		db_dr_cart_save( $lines );
		if ( $skip ) {
			db_dr_flash( 'Not added, because they cannot be transferred now: ' . implode( ', ', $skip ) . '.' );
		}
		if ( $added ) {
			db_dr_flash( $added . ' transfer' . ( 1 === $added ? '' : 's' ) . ' added to your cart.', 'ok' );
		}
		wp_safe_redirect( db_dr_url( $added ? 'cart' : 'transfer' ), 303 );
		exit;
	},
	6
);

// FAQ schema on the transfer page itself (not on a check of names).
add_action(
	'wp_head',
	function () {
		$c = function_exists( 'db_dr_seo_ctx' ) ? db_dr_seo_ctx() : null;
		if ( ! $c || 'transfer' !== $c['view'] || empty( $c['meta']['index'] ) ) {
			return;
		}
		echo '<script type="application/ld+json">' . wp_json_encode( db_dr_faq_schema( db_dr_transfer_faq() ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . '</script>' . "\n";
	},
	40
);

/* ------------------------------------------------------------- Admin */

add_action(
	'admin_post_db_dr_transfer_page',
	function () {
		db_dr_guard( 'db_dr_transfer_page' );
		$existing = (int) get_option( 'db_dr_transfer_page_id' );
		if ( $existing && get_post( $existing ) ) {
			db_dr_notice( 'warn', 'The transfer page already exists.' );
			db_dr_back();
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'private',
				'post_title'   => 'Transfer Your Domain',
				'post_name'    => 'transfer-your-domain',
				'post_content' => '<!-- wp:shortcode -->[db_domain_register view="transfer"]<!-- /wp:shortcode -->',
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			db_dr_notice( 'error', 'Page not created: ' . $id->get_error_message() );
		} else {
			update_option( 'db_dr_transfer_page_id', (int) $id, false );
			db_dr_notice( 'ok', 'Transfer page created as a private page. Publish it when selling goes live; links then point to it.' );
		}
		db_dr_back();
	}
);

if ( ! function_exists( 'db_dr_admin_transfer_section' ) ) {
	/**
	 * Transfers on Tools > Domain registration.
	 */
	function db_dr_admin_transfer_section() {
		echo '<h2>Transfers in</h2><p style="max-width:860px">Customers paste names, each is checked with its registry (lock, 60-day rules), and transfers go in the same cart. Prices come from the WHMCS transfer price list; an extension without a transfer price is not offered. Authorisation codes are entered at checkout and sent to WHMCS only.</p>';
		echo '<p><a class="button" href="' . esc_url( db_dr_url( 'transfer' ) ) . '">Preview the transfer page</a></p>';
		$tp = (int) get_option( 'db_dr_transfer_page_id' );
		if ( $tp && get_post( $tp ) ) {
			echo '<p>Transfer page: <a href="' . esc_url( get_permalink( $tp ) ) . '">' . esc_html( get_permalink( $tp ) ) . '</a> (' . esc_html( get_post_status( $tp ) ) . ').</p>';
		} else {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			wp_nonce_field( 'db_dr_transfer_page' );
			echo '<input type="hidden" name="action" value="db_dr_transfer_page"><button class="button">Create the /transfer-your-domain/ page (private)</button></form>';
		}
	}
}

/* ------------------------------------------------------------- Styles */

add_action(
	'wp_head',
	function () {
		if ( ! is_singular() || ! in_array( db_dr_current_view(), array( 'transfer', 'cart', 'checkout' ), true ) ) {
			return;
		}
		echo '<style id="dbt-css">'
			. '.dbt-lead{font-size:17px;color:#344054;max-width:65ch}'
			. '.dbt-form{display:grid;gap:8px;margin:18px 0 8px}.dbt-form textarea{width:100%;min-height:110px;padding:12px 14px;border:1px solid #c9ced6;border-radius:8px;font:16px/1.5 ui-monospace,SFMono-Regular,Menlo,monospace}'
			. '.dbt-form textarea:focus-visible{outline:3px solid #9bd14b;outline-offset:2px}.dbt-form .dbdr-btn{justify-self:start}'
			. '.dbt-list .dbdr-item{align-items:center}.dbt-chip{font-size:13px;font-weight:700;padding:3px 10px;border-radius:999px;background:#eef1f4;color:#344054}'
			. '.dbt-ready .dbt-chip{background:#e7f6ec;color:#067647}.dbt-blocked .dbt-chip{background:#fff4e5;color:#8a4b00}.dbt-unregistered .dbt-chip,.dbt-unsupported .dbt-chip{background:#f2f4f7;color:#475467}'
			. '.dbt-why{flex:1 1 100%;margin:0;font-size:14px;color:#475467}'
			. '.dbt-sec{margin:32px 0 0}.dbt-sec h3{font-size:20px;margin:0 0 10px}.dbt-steps{margin:0;padding-left:22px;display:grid;gap:8px;max-width:70ch}'
			. '.dbdr-line--t{border-color:#d6c9f0;background:#faf8ff}'
			. '</style>';
	},
	31
);
