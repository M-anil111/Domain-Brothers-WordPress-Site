<?php
/**
 * Site search never ends at "Nothing found" (registrar-style search).
 * Loaded by db-domainreg-block.php.
 *
 * The header search sends ?s=<text>&post_type=domain to WordPress's own search,
 * which only knows our listings, pages and posts. A name we do not list
 * ("triviamins.com") used to end at the theme's "Nothing Found".
 *
 *  - New registrations on: a search for a name or a word goes straight to the
 *    registration search (exact match, other extensions, premium names, ideas).
 *  - Off: an empty result shows, instead of "Nothing Found",
 *      - the exact name's registry status (free to register, or taken, with our brokers),
 *      - premium names from our marketplace containing the word,
 *      - similar names to search, and the domain finder.
 *    Results that do exist are left exactly as they are.
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Registrations on: go to the full search, like a registrar.
add_action(
	'template_redirect',
	function () {
		// On the staging showcase the registration search is open to everyone too, so a
		// header search for a name must reach it as well (db_dr_is_on() is off there).
		$open = db_dr_is_on() || ( function_exists( 'db_dr_showcase' ) && db_dr_showcase() );
		if ( is_admin() || ! is_search() || is_paged() || ! $open ) {
			return;
		}
		$s  = (string) get_search_query( false );
		// ".com", ".ca" ...: the extension links on All Domains search our own listings for that ending. They were sent to the
		// registration search as the word "com" (found in the 8 Dec link check).
		if ( 0 === strpos( ltrim( $s ), '.' ) ) {
			return;
		}
		$in = db_dr_search_intent( $s );
		$pt = get_query_var( 'post_type' );
		// A name always; a word only from the domain search (the header), not the blog search.
		if ( 'domain' === $in['kind'] || ( 'word' === $in['kind'] && ( 'domain' === $pt || array( 'domain' ) === $pt ) ) ) {
			wp_safe_redirect( db_dr_url( '', array( 'q' => 'domain' === $in['kind'] ? $in['name'] : $in['sld'] ) ), 302 );
			exit;
		}
	},
	4
);

if ( ! function_exists( 'db_dr_search_rdap_status' ) ) {
	/**
	 * 'free', 'taken' or 'unknown' for a name, from its registry. Lookups are cached
	 * (10 minutes) and capped site-wide, so search spam cannot hammer the registries.
	 *
	 * @param string $name Name.
	 * @return string
	 */
	function db_dr_search_rdap_status( $name ) {
		if ( ! function_exists( 'db_dr_transfer_rdap' ) ) {
			return 'unknown';
		}
		// The answer is kept for ten minutes, so a name viewed again costs nothing.
		$key = 'db_dr_st_' . md5( $name );
		$hit = get_transient( $key );
		if ( is_string( $hit ) && '' !== $hit ) {
			return $hit;
		}
		// DNS first: it is fast and needs no outside service. A registered, working name
		// has name servers in its zone. Only trusted when DNS itself answers.
		$dns = function_exists( 'checkdnsrr' ) && checkdnsrr( 'com.', 'NS' );
		if ( $dns && checkdnsrr( $name . '.', 'NS' ) ) {
			set_transient( $key, 'taken', 10 * MINUTE_IN_SECONDS );
			return 'taken';
		}
		// No name servers: ask the registry, at most 60 times in a ten-minute window
		// (a fixed window: the old counter pushed its own end out and never reset).
		$code = null;
		$b    = get_transient( 'db_dr_rdap_window' );
		if ( ! is_array( $b ) || empty( $b['t'] ) || time() - (int) $b['t'] >= 10 * MINUTE_IN_SECONDS ) {
			$b = array( 'n' => 0, 't' => time() );
		}
		if ( (int) $b['n'] < 60 ) {
			$b['n'] = (int) $b['n'] + 1;
			set_transient( 'db_dr_rdap_window', $b, max( 1, 10 * MINUTE_IN_SECONDS - ( time() - (int) $b['t'] ) ) );
			list( $code, ) = db_dr_transfer_rdap( $name, microtime( true ) + 5 );
		}
		$tld = strtolower( (string) substr( (string) strrchr( $name, '.' ), 1 ) );
		$st  = 'unknown';
		if ( 200 === $code ) {
			$st = 'taken';
		} elseif ( 404 === $code && in_array( $tld, array( 'com', 'net', 'org', 'ca', 'io', 'co', 'info', 'biz', 'app', 'dev', 'xyz' ), true ) ) {
			$st = 'free';
		} elseif ( null === $code && $dns ) {
			// Some registries close the connection abruptly on "not found" (the host's OpenSSL
			// reports an error), or the window is used up. No name servers then means it
			// looks free; the page says "looks available", never "is available".
			$st = 'free';
		}
		if ( 'unknown' !== $st ) {
			set_transient( $key, $st, 10 * MINUTE_IN_SECONDS );
		}
		return $st;
	}

	/**
	 * The "no dead end" panel for a search with no results.
	 *
	 * @param string $s      Search as typed.
	 * @param bool   $inline Inside the registration page: links stay there, no second search box.
	 * @return string
	 */
	function db_dr_search_empty_html( $s, $inline = false ) {
		$in   = db_dr_search_intent( $s );
		$sq   = function ( $q ) use ( $inline ) {
			return $inline ? db_dr_url( '', array( 'q' => $q ) ) : add_query_arg( array( 's' => $q, 'post_type' => 'domain' ), home_url( '/' ) );
		};
		$acq  = function ( $d ) {
			return add_query_arg( 'domain', $d, home_url( '/acquire-premium-domain/' ) );
		};
		$h    = '<section class="dbse" aria-labelledby="dbse-h">';
		if ( 'text' === $in['kind'] ) {
			$h .= '<h1 id="dbse-h">No pages match &ldquo;' . esc_html( $s ) . '&rdquo;</h1><p class="dbse-lead">Try fewer words, or search for a domain name such as yourbrand.com.</p>';
			return $h . ( $inline ? '' : db_dr_search_empty_form( '' ) . db_dr_search_empty_more() ) . '</section>';
		}
		$sld = $in['sld'];
		$h  .= '<h1 id="dbse-h">' . esc_html( 'domain' === $in['kind'] ? $in['name'] : $sld ) . '</h1>';
		// The same name on our other extensions (registry data, no prices until the price list exists).
		$tld_status = array();
		if ( $inline ) {
			$tlds_all = function_exists( 'db_dr_typeahead_tlds' ) ? db_dr_typeahead_tlds() : array( '.com', '.net', '.org', '.co', '.ca', '.io' );
			foreach ( $tlds_all as $t ) {
				$n = $sld . $t;
				if ( 'domain' === $in['kind'] && $n === $in['name'] ) {
					continue;
				}
				$tld_status[ $n ] = db_dr_dns_looks_free( $n );
			}
		}
		$bundle_rows = array();
		foreach ( $tld_status as $n => $st0 ) {
			if ( 'free' === $st0 ) {
				$bundle_rows[] = array( 'domain' => $n, 'price' => null );
			}
		}
		$bundle = $inline && function_exists( 'db_dr_ext_bundle_html' ) ? db_dr_ext_bundle_html( $sld, array_slice( $bundle_rows, 0, 6 ), 'ask' ) : '';

		// The exact name: free, taken (brokers), or not known.
		if ( 'domain' === $in['kind'] ) {
			$st = db_dr_search_rdap_status( $in['name'] );
			if ( 'free' === $st ) {
				$h .= '<div class="dbse-hero dbse-hero--ok"><p class="dbse-k">Exact match &middot; Looks available</p><p class="dbse-name">' . esc_html( $in['name'] ) . '</p>'
					. '<p>Nobody has registered this name yet, so it can be registered now as a new domain. It is not one of our premium listings.</p>'
					. ( db_dr_is_on() ? '<a class="dbse-btn" href="' . esc_url( db_dr_url( '', array( 'q' => $in['name'] ) ) ) . '">Register ' . esc_html( $in['name'] ) . '</a>' : '<p>Want it? Our team can register it for you now, before someone else does.</p><a class="dbse-btn" href="' . esc_url( $acq( $in['name'] ) ) . '">Ask us to register it</a>' )
					. '</div>';
			} elseif ( 'taken' === $st ) {
				$h .= function_exists( 'db_dr_taken_card' )
					? db_dr_taken_card( $in['name'], $acq( $in['name'] ), $bundle )
					: '<div class="dbse-hero dbse-hero--taken"><p class="dbse-k">Already booked</p><p class="dbse-name">' . esc_html( $in['name'] ) . '</p><a class="dbse-btn" href="' . esc_url( $acq( $in['name'] ) ) . '">Help me acquire it</a></div>';
			} else {
				$h .= '<div class="dbse-hero"><p class="dbse-k">Exact match</p><p class="dbse-name">' . esc_html( $in['name'] ) . '</p>'
					. '<p>This name is not one of our listings. If it is already owned, our brokers can contact the owner for you.</p>'
					. '<a class="dbse-btn dbse-btn--ghost" href="' . esc_url( $acq( $in['name'] ) ) . '">Ask us to acquire it</a></div>';
			}
		}

		// On the registration page: the same word on the extensions we offer, from registry
		// data (DNS first, cached), with no prices until the price list exists.
		if ( $inline ) {
			$tlds = function_exists( 'db_dr_typeahead_tlds' ) ? db_dr_typeahead_tlds() : array( '.com', '.net', '.org', '.co', '.ca', '.io' );
			$rows = '';
			foreach ( $tlds as $t ) {
				$n = $sld . $t;
				if ( 'domain' === $in['kind'] && $n === $in['name'] ) {
					continue;
				}
				// Name servers only: instant, and no registry quota. The typed full name above keeps the registry check.
				$st   = $tld_status[ $n ] ?? db_dr_dns_looks_free( $n );
				$dot  = strpos( $n, '.' );
				$nm   = esc_html( substr( $n, 0, $dot ) ) . '<b>' . esc_html( substr( $n, $dot ) ) . '</b>';
				$rows .= '<li class="dbrw dbrw--' . ( 'free' === $st ? 'available' : ( 'taken' === $st ? 'unavailable' : 'unknown' ) ) . '"><div class="dbrw-main"><p class="dbrw-name">' . $nm . '</p>'
					. '<p class="dbrw-note"><span class="dbrw-state">' . ( 'free' === $st ? 'Looks available' : ( 'taken' === $st ? 'Taken' : 'Could not check right now' ) ) . '</span></p></div>'
					. ( 'free' === $st ? '<a class="dbrw-ask" href="' . esc_url( $acq( $n ) ) . '">Ask us to register it<span class="screen-reader-text"> ' . esc_html( $n ) . '</span></a>' : ( 'taken' === $st ? '<a class="dbrw-ask" href="' . esc_url( $acq( $n ) ) . '">Ask us to acquire it<span class="screen-reader-text"> ' . esc_html( $n ) . '</span></a>' : '' ) )
					. '</li>';
			}
			$h .= function_exists( 'db_dr_ctx_trust_html' ) ? db_dr_ctx_trust_html( ( isset( $st ) && 'domain' === $in['kind'] && 'taken' === db_dr_search_rdap_status( $in['name'] ) ) ? 'taken' : 'new' ) : '';
			$h .= '' !== $rows ? '<h2 class="dbdr-sub">Your name on other extensions</h2><ul class="dbrw-list">' . $rows . '</ul>' : '';
		}

		// Premium names from our marketplace with the same word.
		$cands = array();
		foreach ( array( '.com', '.ca', '.net', '.org', '.io', '.co' ) as $t ) {
			$cands[] = $sld . $t;
		}
		$prem = function_exists( 'db_dr_premium_matches' ) ? db_dr_premium_matches( $cands, $sld, 8 ) : ( function_exists( 'db_dr_premium_lookup' ) ? db_dr_premium_lookup( $cands, $sld ) : array( 'exact' => array(), 'related' => array() ) );
		$list = array_merge( array_values( $prem['exact'] ), $prem['related'] );
		if ( $list ) {
			$h .= '<h2>Premium domains</h2><p class="dbse-help">Established names from our marketplace that match &ldquo;' . esc_html( $sld ) . '&rdquo; or a close meaning. Buy now, pay over time, or make an offer.</p><ul class="dbse-list">';
			foreach ( array_slice( $list, 0, 8 ) as $p ) {
				$h .= '<li><a class="dbse-dn" href="' . esc_url( $p['url'] ) . '">' . esc_html( $p['domain'] ) . '</a>'
					. ( 'standard' === $p['state'] && $p['price'] > 0 ? '<span class="dbse-price">' . esc_html( db_dr_money( $p['price'] ) ) . '</span><a class="dbse-btn dbse-btn--sm" href="' . esc_url( $p['url'] ) . '">Buy now</a>' : '<span class="dbse-price dbse-price--o">Open to offers</span><a class="dbse-btn dbse-btn--sm" href="' . esc_url( $p['offer_url'] ) . '">Make an offer</a>' )
					. '</li>';
			}
			$h .= '</ul>';
		}

		// Recommendations on the registration page: close-meaning and extended names that look free.
		if ( $inline && function_exists( 'db_dr_idea_names_registry' ) ) {
			$rec = db_dr_idea_names_registry( $sld, function_exists( 'db_dr_related_terms' ) ? db_dr_related_terms( $sld ) : array(), function_exists( 'db_dr_typeahead_tlds' ) ? db_dr_typeahead_tlds() : array( '.com', '.net', '.org', '.co', '.ca', '.io' ), 'domain' === $in['kind'] ? array( $in['name'] ) : array() );
			if ( $rec ) {
				$h .= '<h2 class="dbdr-sub">Available names close to yours</h2><p class="dbse-help">Names with a close meaning, or the name with a short word added. Each one looks available today.</p><ul class="dbrw-list dbrw-list--ideas">';
				foreach ( $rec as $n ) {
					$dot = strpos( $n, '.' );
					$h  .= '<li class="dbrw dbrw--available"><div class="dbrw-main"><p class="dbrw-name">' . esc_html( substr( $n, 0, $dot ) ) . '<b>' . esc_html( substr( $n, $dot ) ) . '</b></p><p class="dbrw-note"><span class="dbrw-state">Looks available</span></p></div>'
						. '<a class="dbrw-ask" href="' . esc_url( $acq( $n ) ) . '">Ask us to register it<span class="screen-reader-text"> ' . esc_html( $n ) . '</span></a></li>';
				}
				$h .= '</ul>';
			}
		}

		// Similar names to try.
		$ideas = array();
		foreach ( db_dr_suggestions( $sld, 6 ) as $n ) {
			$ideas[] = '<a href="' . esc_url( $sq( $n . ( '' !== $in['tld'] ? $in['tld'] : '.com' ) ) ) . '">' . esc_html( $n . ( '' !== $in['tld'] ? $in['tld'] : '.com' ) ) . '</a>';
		}
		if ( 'domain' !== $in['kind'] ) {
			array_unshift( $ideas, '<a href="' . esc_url( $sq( $sld . '.com' ) ) . '">' . esc_html( $sld . '.com' ) . '</a>', '<a href="' . esc_url( $sq( $sld . '.ca' ) ) . '">' . esc_html( $sld . '.ca' ) . '</a>' );
		}
		$h .= '<h2>Similar names to check</h2><p class="dbse-ideas">' . implode( ' ', $ideas ) . '</p>';
		return $h . ( $inline ? ( function_exists( 'db_dr_results_faq_html' ) ? db_dr_results_faq_html() : '' ) : db_dr_search_empty_form( 'domain' === $in['kind'] ? $in['name'] : $sld ) . db_dr_search_empty_more() ) . '</section>';
	}

	/**
	 * Search again.
	 *
	 * @param string $value Prefill.
	 * @return string
	 */
	function db_dr_search_empty_form( $value ) {
		if ( function_exists( 'db_dr_typeahead_want' ) ) {
			db_dr_typeahead_want( 'dbse-q' );
		}
		return '<form class="dbse-form" data-db-keep role="search" method="get" action="' . esc_url( home_url( '/' ) ) . '"><label class="screen-reader-text" for="dbse-q">Search domains</label>'
			. '<input id="dbse-q" type="search" name="s" value="' . esc_attr( $value ) . '" placeholder="Search a name, for example yourbrand.com" autocomplete="off" spellcheck="false"><input type="hidden" name="post_type" value="domain">'
			. '<button type="submit" class="dbse-btn">Search</button></form>';
	}

	/**
	 * Other ways forward.
	 *
	 * @return string
	 */
	function db_dr_search_empty_more() {
		return '<ul class="dbse-more">'
			. '<li><a href="' . esc_url( home_url( '/find-a-domain/' ) ) . '">Not sure what to search? Try the domain finder</a></li>'
			. '<li><a href="' . esc_url( home_url( '/all-domains/' ) ) . '">Browse all premium domains</a></li>'
			. '<li><a href="' . esc_url( home_url( '/acquire-premium-domain/' ) ) . '">Want a name someone owns? Our brokers can get it</a></li>'
			. '</ul>';
	}
}

// Empty search result: our panel inside the theme's header and footer.
add_filter(
	'template_include',
	function ( $template ) {
		global $wp_query;
		if ( is_admin() || ! is_search() || ! $wp_query instanceof WP_Query || $wp_query->have_posts() || '' === trim( (string) get_search_query( false ) ) ) {
			return $template;
		}
		$file = __DIR__ . '/db-search-empty-template.php';
		return is_readable( $file ) ? $file : $template;
	},
	99
);

add_action(
	'wp_head',
	function () {
		$here = is_search();
		if ( ! $here && is_singular() && function_exists( 'db_dr_showcase' ) && db_dr_showcase() ) {
			$p    = get_post();
			$here = $p && has_shortcode( (string) $p->post_content, 'db_domain_register' );
		}
		if ( ! $here ) {
			return;
		}
		echo '<style id="dbse-css">'
			. '.dbse{max-width:880px;margin:0 auto;padding:clamp(28px,5vw,64px) 16px;color:#0a1628}'
			. '.dbse h1{font-size:clamp(28px,4.4vw,44px);font-weight:800;letter-spacing:-.02em;margin:0 0 18px;word-break:break-all}.dbse h2{font-size:20px;font-weight:800;margin:32px 0 6px}'
			. '.dbse-lead,.dbse-help{color:#475467;margin:0 0 12px}'
			. '.dbse-hero{padding:22px;border:2px solid #e3e6ea;border-radius:14px;background:#fff}.dbse-hero p{margin:0 0 12px}.dbse-hero--ok{border-color:#9bd14b;background:#f7fdf0}.dbse-hero--taken{background:#f9fafb}'
			. '.dbse-k{font-size:13px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:#067647}.dbse-hero--taken .dbse-k{color:#6b7280}'
			. '.dbse-name{font-size:clamp(22px,3.6vw,32px);font-weight:800;word-break:break-all}.dbse-note{font-size:14px;color:#475467}'
			. '.dbse-btn{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:0 22px;border:0;border-radius:8px;background:#0b1f3a;color:#fff!important;font-weight:700;text-decoration:none!important;cursor:pointer}'
			. '.dbse-btn:focus-visible,.dbse-form input:focus-visible{outline:3px solid #9bd14b;outline-offset:2px}.dbse-btn--ghost{background:#fff;color:#0b1f3a!important;border:1.5px solid #c9ced6}.dbse-btn--sm{min-height:40px;padding:0 14px;font-size:14px}'
			. '.dbse-list{list-style:none;margin:10px 0 0;padding:0;display:grid;gap:8px}.dbse-list li{display:flex;flex-wrap:wrap;align-items:center;gap:8px 16px;padding:12px 16px;border:1px solid #e3e6ea;border-radius:10px;background:#fff}'
			. '.dbse-dn{flex:1 1 200px;font-weight:700;font-size:18px;color:#0a1628;word-break:break-all}.dbse-price{font-weight:700;font-variant-numeric:tabular-nums}.dbse-price--o{font-weight:600;color:#475467}'
			. '.dbse-ideas{display:flex;flex-wrap:wrap;gap:8px}.dbse-ideas a{padding:8px 14px;border:1px solid #c9ced6;border-radius:999px;font-weight:600;text-decoration:none}'
			. '.dbse-form{display:flex;flex-wrap:wrap;gap:8px;margin:32px 0 0}.dbse-form input{flex:1 1 260px;min-height:48px;padding:0 14px;border:1px solid #c9ced6;border-radius:8px;font-size:17px}'
			. '.dbse-more{margin:20px 0 0;padding-left:20px;display:grid;gap:6px}'
			. '</style>';
	},
	30
);

if ( ! function_exists( 'db_dr_idea_names_registry' ) ) {
	/**
	 * Recommended names that look free, from registry data (DNS first, cached 10 minutes,
	 * capped site-wide) for the page that has no price list yet. Names are checked in family
	 * order, with a limit per family; checking stops after twelve free names, thirty checks or about two and a half seconds.
	 *
	 * @param string   $sld   Typed name without extension.
	 * @param string[] $terms Close-meaning words.
	 * @param string[] $tlds  Extensions offered.
	 * @param string[] $skip  Names already shown.
	 * @return string[]
	 */
	function db_dr_idea_names_registry( $sld, array $terms, array $tlds, array $skip ) {
		$out    = array();
		$checks = 0;
		$per    = array();
		$caps   = db_dr_family_caps();
		$t0     = microtime( true );
		foreach ( db_dr_idea_families( $sld, $terms, $tlds ) as $pair ) {
			$n   = $pair[0] . $pair[1];
			$fam = $pair[2];
			// The typed word on other extensions is already in the main list.
			if ( in_array( $n, $skip, true ) || $pair[0] === $sld || ( $per[ $fam ] ?? 0 ) >= (int) ( $caps[ $fam ] ?? 3 ) ) {
				continue;
			}
			// At most thirty checks and about two and a half seconds, whatever DNS is doing.
			if ( ++$checks > 30 || microtime( true ) - $t0 > 2.5 ) {
				break;
			}
			if ( 'free' === db_dr_dns_looks_free( $n ) ) {
				$out[]         = $n;
				$per[ $fam ]   = ( $per[ $fam ] ?? 0 ) + 1;
				if ( count( $out ) >= 12 ) {
					break;
				}
			}
		}
		return $out;
	}
}

if ( ! function_exists( 'db_dr_dns_looks_free' ) ) {
	/**
	 * 'free', 'taken' or 'unknown' from name servers alone: a registered, working name has name
	 * servers in its zone. Instant and uses no registry quota, so it suits recommendations; the
	 * page says "looks available" and the team confirms before anything is registered. Cached 10 minutes.
	 *
	 * @param string $name Domain name.
	 * @return string
	 */
	function db_dr_dns_looks_free( $name ) {
		$key = 'db_dr_dns_' . md5( $name );
		$hit = get_transient( $key );
		if ( is_string( $hit ) && '' !== $hit ) {
			return $hit;
		}
		if ( ! function_exists( 'checkdnsrr' ) || ! checkdnsrr( 'com.', 'NS' ) ) {
			return 'unknown';
		}
		$st = checkdnsrr( $name . '.', 'NS' ) ? 'taken' : 'free';
		set_transient( $key, $st, 10 * MINUTE_IN_SECONDS );
		return $st;
	}
}
