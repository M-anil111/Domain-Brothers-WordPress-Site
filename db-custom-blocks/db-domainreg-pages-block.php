<?php
/**
 * Registrar-style domain pages. Loaded by db-domainreg-block.php.
 *
 *   ?view=extensions   every extension we sell with register, renewal and transfer
 *                      prices from WHMCS (short address /domain-extensions/)
 *   ?view=bulk         bulk domain search: paste up to 50 names (/bulk-domain-search/)
 *   ?view=namegen      business name generator: keywords to brandable names with
 *                      availability (/business-name-generator/). Works while new
 *                      registrations are off (DNS check), so it can go public first.
 *
 * Each can have its own page, created private from Tools > Domain registration
 * (shortcode [db_domain_register view="..."]); links use it once it is published.
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'db_dr_page_views' ) ) {
	/**
	 * The views that can have their own page: key => [title, slug, option].
	 *
	 * @return array<string,array{0:string,1:string,2:string}>
	 */
	function db_dr_page_views() {
		return array(
			'extensions' => array( 'Domain Extensions and Prices', 'domain-extensions', 'db_dr_extensions_page_id' ),
			'bulk'       => array( 'Bulk Domain Search', 'bulk-domain-search', 'db_dr_bulk_page_id' ),
			'namegen'    => array( 'Business Name Generator', 'business-name-generator', 'db_dr_namegen_page_id' ),
		);
	}

	/**
	 * Is the name free? WHMCS when registrations are on, else DNS (no name servers =
	 * looks free). Answers 'available', 'taken' or 'unknown'.
	 *
	 * @param string[] $names Full names.
	 * @return array<string,string>
	 */
	function db_dr_pages_availability( array $names ) {
		$out = array();
		if ( db_dr_is_on() || ( current_user_can( 'manage_options' ) && db_dr_has_credentials( db_dr_settings()['env'] ) ) ) {
			$todo = array();
			foreach ( $names as $n ) {
				$c = get_transient( 'db_dr_whois_' . md5( $n ) );
				if ( is_string( $c ) ) {
					$out[ $n ] = $c;
				} else {
					$todo[ $n ] = array( 'domain' => $n );
				}
			}
			foreach ( array_chunk( $todo, 10, true ) as $chunk ) {
				foreach ( db_dr_call_parallel( 'DomainWhois', $chunk ) as $n => $r ) {
					$out[ $n ] = is_wp_error( $r ) ? 'unknown' : db_dr_whois_status( $r );
					if ( 'unknown' !== $out[ $n ] ) {
						set_transient( 'db_dr_whois_' . md5( $n ), $out[ $n ], 2 * MINUTE_IN_SECONDS );
					}
				}
			}
			return $out;
		}
		$dns_ok = function_exists( 'checkdnsrr' ) && checkdnsrr( 'com.', 'NS' );
		foreach ( $names as $n ) {
			$out[ $n ] = $dns_ok ? ( checkdnsrr( $n . '.', 'NS' ) ? 'unavailable' : 'available' ) : 'unknown';
		}
		return $out;
	}

	/**
	 * Add buttons for a name (single add, kept for the bulk and generator lists).
	 *
	 * @param string $d    Name.
	 * @param string $back View to come back to.
	 * @return string
	 */
	function db_dr_pages_add_button( $d, $back ) {
		$in_cart = in_array( $d, wp_list_pluck( db_dr_cart(), 'd' ), true );
		if ( $in_cart ) {
			return '<a class="dbdr-btn dbdr-btn--in" href="' . esc_url( db_dr_url( 'cart' ) ) . '"><span aria-hidden="true">&#10003;</span> In cart</a>';
		}
		if ( ! db_dr_is_on() && ! current_user_can( 'manage_options' ) ) {
			return '<a class="dbdr-link" href="' . esc_url( add_query_arg( 'domain', $d, home_url( '/acquire-premium-domain/' ) ) ) . '">Ask us to register it</a>';
		}
		return '<form method="post" action="' . esc_url( db_dr_url() ) . '" class="dbdr-addf">' . db_dr_form_fields( 'add' )
			. '<input type="hidden" name="dbdr_domain" value="' . esc_attr( $d ) . '"><input type="hidden" name="back" value="">'
			. '<button type="submit" class="dbdr-btn">Add to cart<span class="screen-reader-text"> ' . esc_html( $d ) . '</span></button></form>';
	}

	/**
	 * The three views, or null.
	 *
	 * @param string|null $html Earlier answer.
	 * @param string      $v    View.
	 * @return string|null
	 */
	function db_dr_pages_view( $html, $v ) {
		if ( null !== $html ) {
			return $html;
		}
		switch ( $v ) {
			case 'extensions':
				return db_dr_view_extensions();
			case 'bulk':
				return db_dr_view_bulk();
			case 'namegen':
				return db_dr_view_namegen();
		}
		return null;
	}


	/**
	 * Guide blocks under the extensions list: privacy, transfer, choosing an extension.
	 * Wording is our own; no prices here (every price on the page comes from the price list).
	 *
	 * @return string
	 */
	function db_dr_extensions_guide_html() {
		$priv = array(
			'Protect your personal data' => 'Registering a name normally puts your name, phone and address in the public WHOIS record. Privacy replaces them with our contact details.',
			'Avoid spam and unwanted calls' => 'Without privacy, e-mail and phone details can be scraped by spammers and telemarketers. With it, they stay hidden.',
			'Add a layer of security' => 'Hiding owner details makes your name a harder target for impersonation and transfer scams.',
			'Stay compliant' => 'Registry rules require valid contact details. Privacy keeps the records valid while the public sees ours.',
			'Look professional' => 'A clean public record keeps your brand tidy and your personal details private.',
		);
		$h = '<section class="dbx-guide" aria-labelledby="dbx-priv-h"><h3 id="dbx-priv-h" class="dbx-g">Keep your details private</h3><p class="dbx-lead">You can add domain privacy to a name in the cart.</p><ul class="dbx-priv">';
		foreach ( $priv as $t => $d ) {
			$h .= '<li><strong>' . esc_html( $t ) . '</strong><span>' . esc_html( $d ) . '</span></li>';
		}
		$h .= '</ul></section>'
			. '<section class="dbx-guide" aria-labelledby="dbx-host-h"><h3 id="dbx-host-h" class="dbx-g">Put your domain to work</h3><p class="dbx-lead">Add <a href="' . esc_url( home_url( '/hosting/shared/' ) ) . '">cheap web hosting</a>, <a href="' . esc_url( home_url( '/hosting/wordpress/' ) ) . '">WordPress hosting</a>, an <a href="' . esc_url( home_url( '/ssl-certificates/' ) ) . '">SSL certificate</a> or <a href="' . esc_url( home_url( '/email/google-workspace/' ) ) . '">business e-mail</a>. See all <a href="' . esc_url( home_url( '/hosting-plans/' ) ) . '">hosting plans</a>.</p></section>'
			. '<section class="dbx-guide" aria-labelledby="dbx-tr-h"><h3 id="dbx-tr-h" class="dbx-g">Already own a name?</h3><p class="dbx-lead">Transfer it to us and manage it next to your other names. A transfer adds a year to its expiry date.</p><p><a class="dbdr-btn" href="' . esc_url( db_dr_url( 'transfer' ) ) . '">Transfer your domain</a></p></section>'
			. '<section class="dbx-guide" aria-labelledby="dbx-ch-h"><h3 id="dbx-ch-h" class="dbx-g">How to choose the right extension</h3><ul class="dbx-priv">'
			. '<li><strong>.com</strong><span>The default for businesses and brands. Visitors type it without thinking.</span></li>'
			. '<li><strong>.net, .org, .info</strong><span>Good alternatives when the .com is taken, or for networks, communities and information sites.</span></li>'
			. '<li><strong>Country extensions such as .in, .co.in, .ca</strong><span>Signal that you serve one country and help local customers trust you.</span></li>'
			. '<li><strong>.co and other short endings</strong><span>Short and modern, popular with start-ups.</span></li>'
			. '<li><strong>Register more than one</strong><span>Protect your brand by also holding the extensions people might mistype.</span></li></ul></section>'
			. '<style>.dbx-guide{margin:32px 0}.dbx-priv{list-style:none;margin:12px 0 0;padding:0;display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr))}.dbx-priv li{padding:16px 18px;border:1px solid #d9dee7;border-radius:14px;background:#fff}.dbx-priv strong{display:block;font-size:17px;margin-bottom:4px}.dbx-priv span{color:#475569;line-height:1.5}</style>';
		return $h;
	}

	/**
	 * Domain extensions and prices.
	 *
	 * @return string
	 */
	function db_dr_view_extensions() {
		$h       = db_dr_flash_html() . '<div class="dbx"><h2 class="dbdr-h">Domain extensions and prices</h2>'
			. '<p class="dbx-lead">Every extension we sell, with the first-year price, what it renews at and the price to transfer a name you already own. Prices are in US dollars.</p>'
			. '<form class="dbx-search" method="get" action="' . esc_url( db_dr_url() ) . '"><label class="screen-reader-text" for="dbx-q">Find a domain</label><input id="dbx-q" name="q" type="search" placeholder="yourbrand" autocomplete="off" spellcheck="false" maxlength="120" required><button type="submit" class="dbdr-btn">Find a domain</button></form>';
		$pricing = db_dr_get_pricing();
		if ( is_wp_error( $pricing ) ) {
			if ( function_exists( 'db_dr_showcase' ) && db_dr_showcase() && ! db_dr_can_order() ) {
				// Test site without a price list: the extensions we plan to sell, no invented prices.
				$h .= '<p class="dbdr-preview" role="note"><strong>Test site:</strong> prices are added when online ordering opens.</p><ul class="dbdr-list">';
				foreach ( (array) db_dr_settings()['tlds'] as $t ) {
					$h .= '<li class="dbdr-item"><span class="dbdr-name">' . esc_html( (string) $t ) . '</span><span class="dbdr-state">Coming soon</span></li>';
				}
				return $h . '</ul>' . db_dr_extensions_guide_html() . '</div>';
			}
			return $h . '<p class="dbdr-msg" role="alert">' . esc_html( db_dr_customer_wp_error( $pricing )->get_error_message() ) . '</p></div>';
		}
		$rows   = db_dr_extension_rows( $pricing, db_dr_settings()['promoted_tlds'] );
		$titles = array( 'popular' => 'Popular extensions', 'generic' => 'Generic extensions', 'country' => 'Country extensions' );
		foreach ( $titles as $g => $title ) {
			$list = array_filter( $rows, function ( $r ) use ( $g ) { return $r['group'] === $g; } );
			if ( ! $list ) {
				continue;
			}
			$h .= '<h3 class="dbx-g">' . esc_html( $title ) . '</h3><div class="dbdr-table-wrap"><table class="dbdr-table dbx-t"><thead><tr><th scope="col">Extension</th><th scope="col" class="num">First year</th><th scope="col" class="num">Renews at</th><th scope="col" class="num">Transfer</th></tr></thead><tbody>';
			foreach ( $list as $r ) {
				$h .= '<tr><th scope="row">' . esc_html( $r['tld'] ) . '</th><td class="num">' . esc_html( db_dr_money( $r['register'] ) ) . '</td>'
					. '<td class="num">' . esc_html( null !== $r['renew'] ? db_dr_money( $r['renew'] ) . '/yr' : '—' ) . '</td>'
					. '<td class="num">' . ( null !== $r['transfer'] ? '<a href="' . esc_url( db_dr_url( 'transfer' ) ) . '">' . esc_html( db_dr_money( $r['transfer'] ) ) . '</a>' : '—' ) . '</td></tr>';
			}
			$h .= '</tbody></table></div>';
		}
		return $h . '<p class="dbdr-help">Taxes, if any, are added at checkout. A transfer adds one year to the name\'s expiry date. Looking for an established name instead? <a href="' . esc_url( home_url( '/all-domains/' ) ) . '">Browse premium domains</a>.</p>' . db_dr_extensions_guide_html() . '</div>';
	}

	/**
	 * Bulk domain search.
	 *
	 * @return string
	 */
	function db_dr_view_bulk() {
		$raw  = isset( $_GET['bnames'] ) && is_string( $_GET['bnames'] ) ? sanitize_textarea_field( wp_unslash( $_GET['bnames'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$list = db_dr_bulk_names( $raw, '.com', 50 );
		$h    = db_dr_flash_html() . '<div class="dbx"><h2 class="dbdr-h">Bulk domain search</h2>'
			. '<p class="dbx-lead">Check up to 50 names at once. Type one per line; a word without an extension is checked as .com.</p>'
			. '<form class="dbt-form" method="get" action="' . esc_url( db_dr_url( 'bulk' ) ) . '">' . db_dr_pages_keep_view( 'bulk' )
			. '<label class="dbdr-label" for="dbx-b">Domain names</label><textarea id="dbx-b" name="bnames" rows="6" required spellcheck="false" autocapitalize="off" placeholder="yourbrand.com&#10;yourbrand.ca&#10;yourbrandhq">' . esc_textarea( implode( "\n", $list['names'] ) ) . '</textarea>'
			. '<button type="submit" class="dbdr-btn">Search all</button></form>';
		if ( '' === trim( $raw ) ) {
			return $h . '</div>';
		}
		if ( $list['invalid'] ) {
			$h .= '<p class="dbdr-msg">Not a domain name, so left out: ' . esc_html( implode( ', ', $list['invalid'] ) ) . '.</p>';
		}
		if ( $list['more'] ) {
			$h .= '<p class="dbdr-msg">Only the first 50 names were checked.</p>';
		}
		if ( ! $list['names'] ) {
			return $h . '</div>';
		}
		$pricing = db_dr_get_pricing();
		$prices  = is_wp_error( $pricing ) ? array() : $pricing;
		$prem    = db_dr_premium_lookup( $list['names'], '' );
		$avail   = db_dr_pages_availability( array_values( array_diff( $list['names'], array_keys( $prem['exact'] ) ) ) );
		$free    = array();
		$total   = 0.0;
		$h      .= '<ul class="dbdr-list">';
		foreach ( $list['names'] as $n ) {
			$h .= '<li class="dbdr-item"><span class="dbdr-name">' . esc_html( $n ) . '</span>';
			if ( isset( $prem['exact'][ $n ] ) ) {
				$p  = $prem['exact'][ $n ];
				$h .= '<span class="dbdr-badge">Premium</span>' . ( 'standard' === $p['state'] ? '<span class="dbdr-price">' . esc_html( db_dr_money( $p['price'] ) ) . '</span><a class="dbdr-btn" href="' . esc_url( $p['url'] ) . '">Buy now</a>' : '<a class="dbdr-btn" href="' . esc_url( $p['offer_url'] ) . '">Make an offer</a>' );
			} elseif ( 'available' === ( $avail[ $n ] ?? '' ) ) {
				$t     = db_dr_tld_of( $n, array_keys( $prices ) );
				$price = '' !== $t && ! empty( $prices[ $t ]['register'] ) ? (float) reset( $prices[ $t ]['register'] ) : null;
				$h    .= '<span class="dbdr-state">Available</span>' . ( null !== $price ? '<span class="dbdr-price">' . esc_html( db_dr_money( $price ) ) . '<small>/yr</small></span>' : '' ) . db_dr_pages_add_button( $n, 'bulk' );
				if ( null !== $price ) {
					$free[]  = $n;
					$total  += $price;
				}
			} elseif ( 'unavailable' === ( $avail[ $n ] ?? '' ) ) {
				$h .= '<span class="dbdr-state">Taken</span><a class="dbdr-link" href="' . esc_url( add_query_arg( 'domain', $n, home_url( '/acquire-premium-domain/' ) ) ) . '">Ask us to acquire it</a>';
			} else {
				$h .= '<span class="dbdr-state">Could not check right now</span>';
			}
			$h .= '</li>';
		}
		$h .= '</ul>';
		if ( count( $free ) > 1 && ( db_dr_is_on() || current_user_can( 'manage_options' ) ) ) {
			$h .= '<form class="dbdr-all" method="post" action="' . esc_url( db_dr_url( 'cart' ) ) . '">' . db_dr_form_fields( 'growth_add_many' )
				. '<p class="dbdr-all-t"><strong>Add every available name</strong> <span>' . esc_html( implode( ', ', array_slice( $free, 0, 20 ) ) ) . '</span></p>';
			foreach ( array_slice( $free, 0, 20 ) as $n ) {
				$h .= '<input type="hidden" name="names[]" value="' . esc_attr( $n ) . '">';
			}
			$h .= '<button type="submit" class="dbdr-btn">Add ' . min( 20, count( $free ) ) . ' to cart</button></form>';
		}
		return $h . db_dr_cart_bar_html() . '</div>';
	}

	/**
	 * Business name generator.
	 *
	 * @return string
	 */
	function db_dr_view_namegen() {
		$kw    = isset( $_GET['kw'] ) && is_string( $_GET['kw'] ) ? sanitize_text_field( wp_unslash( $_GET['kw'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$kw    = mb_substr( $kw, 0, 80 );
		$h     = db_dr_flash_html() . '<div class="dbx"><h2 class="dbdr-h">Business name generator</h2>'
			. '<p class="dbx-lead">Describe your business in one to three words. We suggest names and check which .com domains are free, plus established premium names that match.</p>'
			. '<form class="dbx-search" method="get" action="' . esc_url( db_dr_url( 'namegen' ) ) . '">' . db_dr_pages_keep_view( 'namegen' )
			. '<label class="screen-reader-text" for="dbx-kw">Words that describe your business</label><input id="dbx-kw" name="kw" type="search" value="' . esc_attr( $kw ) . '" placeholder="for example: green coffee" autocomplete="off" maxlength="80" required>'
			. '<button type="submit" class="dbdr-btn">Generate names</button></form>';
		if ( '' === trim( $kw ) ) {
			return $h . db_dr_namegen_tips() . '</div>';
		}
		$ideas = db_dr_name_ideas( $kw, 48 );
		if ( ! $ideas ) {
			return $h . '<p class="dbdr-msg">Try one to three plain words, for example "green coffee".</p></div>';
		}
		$names = array_map( function ( $i ) { return $i . '.com'; }, $ideas );
		$avail = db_dr_pages_availability( $names );
		$free  = array_values( array_filter( $names, function ( $n ) use ( $avail ) { return 'available' === ( $avail[ $n ] ?? '' ); } ) );
		$taken = array_values( array_filter( $names, function ( $n ) use ( $avail ) { return 'unavailable' === ( $avail[ $n ] ?? '' ); } ) );
		if ( $free ) {
			$h .= '<h3 class="dbx-g">Free .com names</h3><ul class="dbdr-list">';
			foreach ( array_slice( $free, 0, 12 ) as $n ) {
				$h .= '<li class="dbdr-item"><span class="dbdr-name">' . esc_html( $n ) . '</span><span class="dbdr-state">' . ( db_dr_is_on() ? 'Available' : 'Looks available' ) . '</span>' . db_dr_pages_add_button( $n, 'namegen' ) . '</li>';
			}
			$h .= '</ul>';
		}
		$first = $ideas[0];
		$prem  = db_dr_premium_lookup( array(), preg_replace( '/[^a-z0-9]/', '', strtolower( strtok( $kw, ' ' ) ) ) );
		if ( $prem['related'] ) {
			$h .= '<h3 class="dbx-g">Premium names that match</h3><p class="dbdr-help">Established names from our marketplace. Buy now, pay over time or make an offer.</p><ul class="dbdr-list dbdr-list--prem">';
			foreach ( $prem['related'] as $p ) {
				$h .= '<li class="dbdr-item dbdr-premium"><span class="dbdr-name">' . esc_html( $p['domain'] ) . '</span><span class="dbdr-badge">Premium</span>'
					. ( 'standard' === $p['state'] ? '<span class="dbdr-price">' . esc_html( db_dr_money( $p['price'] ) ) . '</span><a class="dbdr-btn" href="' . esc_url( $p['url'] ) . '">Buy now</a>' : '<a class="dbdr-btn" href="' . esc_url( $p['offer_url'] ) . '">Make an offer</a>' ) . '</li>';
			}
			$h .= '</ul>';
		}
		if ( $taken ) {
			$h .= '<h3 class="dbx-g">Taken, but our brokers can ask the owner</h3><p class="dbx-chips">';
			foreach ( array_slice( $taken, 0, 8 ) as $n ) {
				$h .= '<a href="' . esc_url( add_query_arg( 'domain', $n, home_url( '/acquire-premium-domain/' ) ) ) . '">' . esc_html( $n ) . '</a> ';
			}
			$h .= '</p>';
		}
		if ( ! $free && ! $taken ) {
			$h .= '<p class="dbdr-msg">We could not check these names right now. Please try again in a minute.</p>';
		}
		$h .= '<p class="dbdr-more"><a href="' . esc_url( db_dr_url( 'bulk', array( 'bnames' => implode( "\n", array_slice( $ideas, 0, 10 ) ) ) ) ) . '">Check these ideas on other extensions</a> · <a href="' . esc_url( add_query_arg( 'q', $first, home_url( '/find-a-domain/' ) ) ) . '">Try the domain finder</a></p>';
		return $h . db_dr_cart_bar_html() . '</div>';
	}

	/**
	 * Tips under the generator (also its visible FAQ).
	 *
	 * @return string
	 */
	function db_dr_namegen_tips() {
		$h = '<section class="dbt-sec dbh-faq" aria-labelledby="dbx-tips"><h3 id="dbx-tips">How to pick a business name</h3>';
		foreach ( db_dr_namegen_faq() as $f ) {
			$h .= '<details class="dbl-faq"><summary>' . esc_html( $f[0] ) . '</summary><p>' . esc_html( $f[1] ) . '</p></details>';
		}
		return $h . '</section>';
	}

	/**
	 * Generator questions.
	 *
	 * @return array<int,array{0:string,1:string}>
	 */
	function db_dr_namegen_faq() {
		return function_exists( 'db_kb_faq_pairs' ) ? db_kb_faq_pairs( 'business-name-generator', db_dr_namegen_faq_static() ) : db_dr_namegen_faq_static();
	}
}

if ( ! function_exists( 'db_dr_namegen_faq_static' ) ) {
	function db_dr_namegen_faq_static() {
		return array(
			array( 'What makes a good business name?', 'Short, easy to say and spell, and free as a .com. A name people can type after hearing it once saves you marketing money for years.' ),
			array( 'Should I get the .com?', 'For most businesses, yes: it is the extension people guess first. If it is taken, a premium .com from a marketplace is often worth more than a free name on another extension.' ),
			array( 'Is the name free to use as a trademark?', 'A free domain does not mean the name is free to use as a brand. Check your country\'s trademark register before you commit.' ),
			array( 'The .com I want is taken. What now?', 'Our brokers can contact the owner confidentially and negotiate a price, or look at the premium names we already have for sale.' ),
		);
	}

	/**
	 * Hidden field that keeps ?view= when a view runs on the registration page itself.
	 *
	 * @param string $view View.
	 * @return string
	 */
	function db_dr_pages_keep_view( $view ) {
		$q = wp_parse_url( db_dr_url( $view ), PHP_URL_QUERY );
		if ( ! $q ) {
			return '';
		}
		parse_str( $q, $bq );
		$h = '';
		foreach ( $bq as $k => $v ) {
			$h .= '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( (string) $v ) . '">';
		}
		return $h;
	}
}
add_filter( 'db_dr_view_html', 'db_dr_pages_view', 10, 2 );

// Short addresses for these pages.
add_filter(
	'db_dr_short_paths',
	function ( $map ) {
		$map['domain-extensions']       = db_dr_url( 'extensions' );
		$map['gtld-domain-names']       = db_dr_url( 'extensions' );
		$map['bulk-domain-search']      = db_dr_url( 'bulk' );
		$map['business-name-generator'] = db_dr_url( 'namegen' );
		return $map;
	}
);

// FAQ schema on the generator page itself.
add_action(
	'wp_head',
	function () {
		$c = function_exists( 'db_dr_seo_ctx' ) ? db_dr_seo_ctx() : null;
		if ( $c && 'namegen' === $c['view'] && ! empty( $c['meta']['index'] ) ) {
			echo '<script type="application/ld+json">' . wp_json_encode( db_dr_faq_schema( db_dr_namegen_faq() ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . '</script>' . "\n";
		}
	},
	40
);

/* ------------------------------------------------------------- Admin */

add_action(
	'admin_post_db_dr_view_page',
	function () {
		db_dr_guard( 'db_dr_view_page' );
		$key   = isset( $_POST['view'] ) ? sanitize_key( wp_unslash( $_POST['view'] ) ) : '';
		$views = db_dr_page_views();
		if ( ! isset( $views[ $key ] ) ) {
			db_dr_back();
		}
		list( $title, $slug, $opt ) = $views[ $key ];
		$existing = (int) get_option( $opt );
		if ( $existing && get_post( $existing ) ) {
			db_dr_notice( 'warn', 'The ' . $title . ' page already exists.' );
			db_dr_back();
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'private',
				'post_title'   => $title,
				'post_name'    => $slug,
				'post_content' => '<!-- wp:shortcode -->[db_domain_register view="' . $key . '"]<!-- /wp:shortcode -->',
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			db_dr_notice( 'error', 'Page not created: ' . $id->get_error_message() );
		} else {
			update_option( $opt, (int) $id, false );
			db_dr_notice( 'ok', $title . ' page created as a private page. Publish it when ready; links then point to it.' );
		}
		db_dr_back();
	}
);

if ( ! function_exists( 'db_dr_admin_pages_section' ) ) {
	/**
	 * Tools > Domain registration: the registrar-style pages.
	 */
	function db_dr_admin_pages_section() {
		echo '<h2>Domain pages</h2><p style="max-width:860px">The business name generator works now (it checks .com names with DNS while registrations are off). The extensions page and bulk search need WHMCS prices and availability, so publish them when selling goes live.</p><table class="widefat striped" style="max-width:860px"><tbody>';
		foreach ( db_dr_page_views() as $key => $v ) {
			$pid = (int) get_option( $v[2] );
			echo '<tr><td><strong>' . esc_html( $v[0] ) . '</strong></td><td><a href="' . esc_url( db_dr_url( $key ) ) . '">Preview</a></td><td>';
			if ( $pid && get_post( $pid ) ) {
				echo '<a href="' . esc_url( get_permalink( $pid ) ) . '">' . esc_html( get_permalink( $pid ) ) . '</a> (' . esc_html( get_post_status( $pid ) ) . ')';
			} else {
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:0">';
				wp_nonce_field( 'db_dr_view_page' );
				echo '<input type="hidden" name="action" value="db_dr_view_page"><input type="hidden" name="view" value="' . esc_attr( $key ) . '"><button class="button">Create /' . esc_html( $v[1] ) . '/ (private)</button></form>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	}
}

/* ------------------------------------------------------------- Styles */

add_action(
	'wp_head',
	function () {
		if ( ! is_singular() || ! in_array( db_dr_current_view(), array( 'extensions', 'bulk', 'namegen' ), true ) ) {
			return;
		}
		echo '<style id="dbx-css">'
			. '.dbx-lead{font-size:17px;color:#344054;max-width:65ch}'
			. '.dbx-search{display:flex;flex-wrap:wrap;gap:8px;margin:16px 0 8px}.dbx-search input{flex:1 1 260px;min-height:48px;padding:0 14px;border:1px solid #c9ced6;border-radius:8px;font-size:17px}'
			. '.dbx-search input:focus-visible{outline:3px solid #9bd14b;outline-offset:2px}'
			. '.dbx-g{font-size:20px;margin:28px 0 8px}.dbx-t th[scope=row]{font-weight:700}'
			. '.dbx-chips{display:flex;flex-wrap:wrap;gap:8px}.dbx-chips a{padding:8px 14px;border:1px solid #c9ced6;border-radius:999px;font-weight:600;text-decoration:none}'
			. '</style>';
	},
	31
);
