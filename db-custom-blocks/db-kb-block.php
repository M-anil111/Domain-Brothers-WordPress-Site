<?php
/**
 * Knowledge base: the one place the site's questions and answers live.
 *
 *   /help/                         hub: search, categories, popular questions, ask a question
 *   /help/<category>/              the questions of one category
 *   /help/<category>/<slug>/       one question with its full answer
 *   /help-sitemap.xml              sitemap of the above
 *   /wp-json/db/v1/kb-search?q=    ranked answers (used by the hub search and the chat widget)
 *
 * Content lives in kb/<category>.php, one file per category, returning
 *   array( 'meta' => array( 'slug', 'title', 'intro', 'icon', 'keyword' ), 'items' => array( article, ... ) )
 * with article = array( 'slug', 'q', 'a' (HTML), 'tags' => [], 'pages' => [page slugs it also shows on],
 *                       'related' => [article slugs], 'pop' => bool, 'src' => [ [label, url] ] ).
 *
 * Answers may use tokens, filled when the page is drawn so an answer can never disagree with a price:
 *   {{site}}                       home URL without the trailing slash
 *   {{from:hosting/shared}}        lowest monthly price of a hosting page, for example $0.71
 *   {{price:hosting/shared:Basic}} monthly price of one plan
 *   {{rate:12}}                    payment-plan rate for a term in months, for example 10%
 *   {{terms}}                      payment-plan terms, for example 3, 6, 9 and 12 months
 *
 * Any page can print the questions that belong to it with db_kb_faq_html( $page_slug ): one FAQPage
 * JSON-LD per page, built from the same records.
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'db_kb_categories' ) ) {
	/**
	 * All categories with their articles, loaded once.
	 *
	 * @return array<string,array{meta:array,items:array}>
	 */
	function db_kb_categories() {
		static $all = null;
		if ( null !== $all ) {
			return $all;
		}
		$all = array();
		$files = glob( __DIR__ . '/kb/*.php' ) ?: array();
		sort( $files );
		foreach ( $files as $f ) {
			$d = include $f;
			if ( ! is_array( $d ) || empty( $d['meta']['slug'] ) || empty( $d['items'] ) ) {
				continue;
			}
			$d['order'] = (int) ( $d['meta']['order'] ?? 50 );
			$all[ $d['meta']['slug'] ] = $d;
		}
		// Answers published from Tools > Questions (option db_kb_user), added to their category.
		$user = get_option( 'db_kb_user', array() );
		if ( is_array( $user ) ) {
			foreach ( $user as $u ) {
				if ( ! is_array( $u ) || empty( $u['slug'] ) || empty( $u['q'] ) || empty( $u['a'] ) || empty( $u['cat'] ) || ! isset( $all[ $u['cat'] ] ) ) {
					continue;
				}
				$all[ $u['cat'] ]['items'][] = array(
					'slug'  => (string) $u['slug'],
					'q'     => (string) $u['q'],
					'a'     => (string) $u['a'],
					'tags'  => isset( $u['tags'] ) ? (array) $u['tags'] : array(),
					'pages' => array(),
					'pop'   => 0,
					'src'   => 'user',
				);
			}
		}
		uasort( $all, static function ( $a, $b ) {
			return $a['order'] <=> $b['order'];
		} );
		return $all;
	}
}

if ( ! function_exists( 'db_kb_url' ) ) {
	/** Address of the hub, a category or an article. */
	function db_kb_url( $cat = '', $slug = '' ) {
		return home_url( '/help/' . ( '' === $cat ? '' : $cat . '/' . ( '' === $slug ? '' : $slug . '/' ) ) );
	}
}

if ( ! function_exists( 'db_kb_tokens' ) ) {
	/** Fill {{tokens}} in an answer from the live data. */
	function db_kb_tokens( $html ) {
		if ( false === strpos( $html, '{{' ) ) {
			return $html;
		}
		return preg_replace_callback(
			'/\{\{([a-z]+)(?::([^}:]+))?(?::([^}]+))?\}\}/',
			static function ( $m ) {
				$k = $m[1];
				$a = $m[2] ?? '';
				$b = $m[3] ?? '';
				switch ( $k ) {
					case 'site':
						return untrailingslashit( home_url() );
					case 'from':
						if ( function_exists( 'db_hc_pages' ) && function_exists( 'db_hc_prices' ) && isset( db_hc_pages()[ $a ] ) ) {
							$p = db_hc_prices( db_hc_pages()[ $a ] );
							return $p ? db_hc_money( min( $p ) ) : '';
						}
						return '';
					case 'price':
						if ( function_exists( 'db_hc_pages' ) && isset( db_hc_pages()[ $a ] ) ) {
							$pg = db_hc_pages()[ $a ];
							$pl = in_array( $pg['kind'], array( 'linux', 'windows' ), true ) ? db_hc_plans( $pg['kind'] ) : array();
							foreach ( $pl as $row ) {
								if ( 0 === strcasecmp( $row['name'], $b ) ) {
									return db_hc_money( $row['m'] );
								}
							}
							foreach ( (array) ( $pg['cards'] ?? array() ) as $c ) {
								if ( 0 === strcasecmp( $c[0], $b ) ) {
									return (string) $c[1];
								}
							}
						}
						return '';
					case 'rate':
						return function_exists( 'db_plan_rate' ) ? rtrim( rtrim( number_format( (float) db_plan_rate( (int) $a ), 1 ), '0' ), '.' ) . '%' : '';
					case 'terms':
						if ( function_exists( 'db_plan_terms' ) ) {
							$t = array_map( 'intval', (array) db_plan_terms() );
							sort( $t );
							$last = array_pop( $t );
							return $t ? implode( ', ', $t ) . ' and ' . $last . ' months' : $last . ' months';
						}
						return '3, 6, 9 and 12 months';
				}
				return $m[0];
			},
			$html
		);
	}
}

if ( ! function_exists( 'db_kb_article' ) ) {
	/** One article with its category, or null. */
	function db_kb_article( $cat, $slug ) {
		$all = db_kb_categories();
		if ( ! isset( $all[ $cat ] ) ) {
			return null;
		}
		foreach ( $all[ $cat ]['items'] as $it ) {
			if ( $it['slug'] === $slug ) {
				return $it + array( 'cat' => $cat );
			}
		}
		return null;
	}
}

if ( ! function_exists( 'db_kb_all' ) ) {
	/** Flat list of articles, each with 'cat'. */
	function db_kb_all() {
		static $flat = null;
		if ( null === $flat ) {
			$flat = array();
			foreach ( db_kb_categories() as $slug => $c ) {
				foreach ( $c['items'] as $it ) {
					$flat[] = $it + array( 'cat' => $slug );
				}
			}
		}
		return $flat;
	}
}

if ( ! function_exists( 'db_kb_text' ) ) {
	/** Plain text of an answer (tokens filled, tags removed). */
	function db_kb_text( $html ) {
		return trim( preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( db_kb_tokens( $html ) ) ) ) );
	}
}

if ( ! function_exists( 'db_kb_search' ) ) {
	/**
	 * Articles ranked for a question.
	 *
	 * @param string $q   Question or keywords.
	 * @param int    $max Most results.
	 * @return array[] Articles with 'score'.
	 */
	function db_kb_search( $q, $max = 5 ) {
		$stop  = array( 'a', 'an', 'the', 'is', 'are', 'do', 'does', 'i', 'my', 'me', 'we', 'you', 'your', 'to', 'of', 'for', 'in', 'on', 'and', 'or', 'how', 'what', 'can', 'will', 'it', 'with', 'be', 'at', 'this', 'that', 'get', 'need', 'want' );
		$words = array_values( array_diff( preg_split( '/[^a-z0-9.]+/', strtolower( (string) $q ), -1, PREG_SPLIT_NO_EMPTY ), $stop ) );
		if ( ! $words ) {
			return array();
		}
		$out = array();
		foreach ( db_kb_all() as $it ) {
			$title = strtolower( $it['q'] );
			$tags  = strtolower( implode( ' ', (array) ( $it['tags'] ?? array() ) ) );
			$body  = strtolower( db_kb_text( $it['a'] ) );
			$score = 0;
			foreach ( $words as $w ) {
				if ( strlen( $w ) < 2 ) {
					continue;
				}
				$score += 5 * substr_count( $title, $w ) + 3 * substr_count( $tags, $w ) + min( 3, substr_count( $body, $w ) );
			}
			if ( $score > 0 ) {
				$out[] = $it + array( 'score' => $score );
			}
		}
		usort( $out, static function ( $a, $b ) {
			return $b['score'] <=> $a['score'];
		} );
		return array_slice( $out, 0, $max );
	}
}

if ( ! function_exists( 'db_kb_for_page' ) ) {
	/** Articles that belong on a page (listed in their 'pages'), popular first. */
	function db_kb_for_page( $page_slug, $n = 8 ) {
		$out = array();
		foreach ( db_kb_all() as $it ) {
			if ( in_array( $page_slug, (array) ( $it['pages'] ?? array() ), true ) ) {
				$out[] = $it;
			}
		}
		usort( $out, static function ( $a, $b ) {
			return (int) ! empty( $b['pop'] ) <=> (int) ! empty( $a['pop'] );
		} );
		return array_slice( $out, 0, $n );
	}
}

if ( ! function_exists( 'db_kb_has' ) ) {
	/** True when the Help Center has at least $min answers for the page (then it replaces the page's own FAQ). */
	function db_kb_has( $page_slug, $min = 3 ) {
		return count( db_kb_for_page( $page_slug, 50 ) ) >= $min;
	}
}

if ( ! function_exists( 'db_kb_css' ) ) {
	function db_kb_css() {
		return '<style id="dbkb-css">.dbkb{--ink:#0b1220;--mute:#5b6577;--line:#e6eaf0;color:#334155;font-size:17px;line-height:1.65}.dbkb *{box-sizing:border-box}'
			. '.dbkb h2{margin:0 0 14px;font-size:clamp(24px,3vw,34px);line-height:1.15;color:var(--ink);letter-spacing:-.02em}.dbkb-sec{margin-top:clamp(40px,5vw,64px)}'
			. '.dbkb-search{position:relative;max-width:680px;margin:0 0 8px}.dbkb-search input{width:100%;min-height:58px;padding:0 22px;border:1.5px solid #cfd6e0;border-radius:999px;background:#fff;font-size:18px;color:var(--ink)}.dbkb-search input:focus{outline:3px solid #b5e61d;border-color:var(--ink)}'
			. '.dbkb-res{list-style:none;margin:8px 0 0;padding:6px;border:1px solid var(--line);border-radius:20px;background:#fff;box-shadow:0 24px 50px -30px rgba(11,18,32,.5);display:none;position:absolute;left:0;right:0;z-index:5}.dbkb-res.is-on{display:block}.dbkb-res a{display:block;padding:12px 16px;border-radius:14px;color:var(--ink)!important;text-decoration:none!important;font-weight:600}.dbkb-res a:hover,.dbkb-res a:focus-visible{background:#f1f6e4}.dbkb-res small{display:block;font-weight:500;color:var(--mute)}'
			. '.dbkb-cats{list-style:none;margin:0;padding:0;display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr))}.dbkb-cat{display:flex;flex-direction:column;gap:10px;height:100%;padding:24px;border-radius:24px;background:#fff;border:1px solid var(--line);color:#334155!important;text-decoration:none!important;transition:transform .2s,box-shadow .2s}.dbkb-cat:hover{transform:translateY(-3px);box-shadow:0 22px 44px -26px rgba(11,18,32,.4)}.dbkb-cat b{font-size:19px;line-height:1.25;color:var(--ink)}.dbkb-cat span.dbkb-n{margin-top:auto;font-size:14px;font-weight:700;color:#0f5a63}'
			. '.dbkb-ic{display:grid;place-items:center;width:48px;height:48px;border-radius:14px;background:#eef6d2;color:#4d6600}.dbkb-cats>li:nth-child(5n+2) .dbkb-ic{background:#dff3f1;color:#0f5a63}.dbkb-cats>li:nth-child(5n+3) .dbkb-ic{background:#e3ecff;color:#1d4ed8}.dbkb-cats>li:nth-child(5n+4) .dbkb-ic{background:#efe7ff;color:#6d28d9}.dbkb-cats>li:nth-child(5n) .dbkb-ic{background:#fff1d6;color:#92400e}'
			. '.dbkb-list{list-style:none;margin:0;padding:0;border-top:1px solid var(--line)}.dbkb-list li{border-bottom:1px solid var(--line)}.dbkb-list a{display:flex;justify-content:space-between;gap:16px;align-items:center;padding:18px 4px;color:var(--ink)!important;text-decoration:none!important;font-weight:700;font-size:18px;line-height:1.35}.dbkb-list a:after{content:"\\2192";flex:none;color:var(--mute)}.dbkb-list a:hover{background:#f7f9fc}'
			. '.dbkb-art{max-width:780px}.dbkb-art .dbkb-a{font-size:18px;line-height:1.7}.dbkb-a p{margin:0 0 16px}.dbkb-a ul,.dbkb-a ol{margin:0 0 18px;padding-left:22px}.dbkb-a li{margin:0 0 8px}.dbkb-a a,.dbkb-faq a{color:#0f5a63;text-decoration:underline;text-underline-offset:3px;font-weight:600}.dbkb-a h3{margin:24px 0 8px;font-size:20px;color:var(--ink)}'
			. '.dbkb-help{margin-top:44px;padding:clamp(22px,3vw,34px);border-radius:28px;background:linear-gradient(135deg,#f3fbdc,#e6f6f3);border:1px solid #cfe7a3;display:flex;flex-wrap:wrap;gap:16px 28px;align-items:center;justify-content:space-between}.dbkb-help p{margin:0}.dbkb-help b{display:block;font-size:20px;color:var(--ink)}'
			. '.dbkb-btn{display:inline-flex;align-items:center;justify-content:center;min-height:50px;padding:0 26px;border-radius:999px;background:var(--ink);color:#fff!important;font-weight:700;text-decoration:none!important}.dbkb-btn--ghost{background:transparent;color:var(--ink)!important;box-shadow:inset 0 0 0 1.5px var(--ink)}'
			. '.dbkb-faq{margin-top:clamp(40px,5vw,64px)}.dbkb-faq details{border-bottom:1px solid var(--line)}.dbkb-faq details:first-of-type{border-top:1px solid var(--line)}.dbkb-faq summary{list-style:none;cursor:pointer;display:flex;justify-content:space-between;gap:16px;align-items:center;padding:18px 0;font-weight:700;font-size:18px;line-height:1.35;color:var(--ink)}.dbkb-faq summary::-webkit-details-marker{display:none}.dbkb-faq summary:after{content:"+";flex:none;width:32px;height:32px;border-radius:50%;background:#f4f6fa;display:grid;place-items:center;font-size:20px;font-weight:500}.dbkb-faq details[open] summary:after{content:"\\2212"}.dbkb-faq summary:focus-visible{outline:3px solid #7aa300;outline-offset:4px;border-radius:8px}.dbkb-faq .dbkb-a{padding:0 0 18px;font-size:17px}.dbkb-faq h2{margin-bottom:6px}.dbkb-faq .dbkb-more{margin:16px 0 0;font-weight:700}'
			. '@media (max-width:640px){.dbkb-help{flex-direction:column;align-items:stretch}.dbkb-btn{width:100%}}</style>';
	}
}

if ( ! function_exists( 'db_kb_faq_pairs' ) ) {
	/**
	 * Questions of a page as plain pairs array( array( question, answer text ), ... ), or the
	 * fallback when the Help Center has fewer than $min for it. For older renderers that only take text.
	 */
	function db_kb_faq_pairs( $page_slug, array $fallback, $n = 8, $min = 3 ) {
		if ( ! db_kb_has( $page_slug, $min ) ) {
			return $fallback;
		}
		$out = array();
		foreach ( db_kb_for_page( $page_slug, $n ) as $it ) {
			$out[] = array( $it['q'], db_kb_text( $it['a'] ) );
		}
		return $out ?: $fallback;
	}
}

if ( ! function_exists( 'db_kb_faq_html' ) ) {
	/**
	 * The questions that belong to a page, as an accordion with ONE FAQPage JSON-LD.
	 *
	 * @param string $page_slug Page slug, for example 'hosting/shared' or 'domain-transfer'.
	 * @param int    $n         Most questions.
	 * @param string $title     Heading.
	 * @return string '' when nothing belongs to the page.
	 */
	function db_kb_faq_html( $page_slug, $n = 8, $title = 'Questions people ask' ) {
		$items = db_kb_for_page( $page_slug, $n );
		if ( ! $items ) {
			return '';
		}
		$h  = db_kb_css() . '<section class="dbkb dbkb-faq" aria-labelledby="dbkb-faq-h"><h2 id="dbkb-faq-h">' . esc_html( $title ) . '</h2>';
		$ld = array();
		foreach ( $items as $it ) {
			$ans  = db_kb_tokens( $it['a'] );
			$h   .= '<details><summary>' . esc_html( $it['q'] ) . '</summary><div class="dbkb-a">' . wp_kses_post( $ans ) . '<p><a href="' . esc_url( db_kb_url( $it['cat'], $it['slug'] ) ) . '">Read the full answer</a></p></div></details>';
			$ld[] = array( '@type' => 'Question', 'name' => $it['q'], 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => db_kb_text( $it['a'] ) ) );
		}
		$h .= '<p class="dbkb-more"><a href="' . esc_url( db_kb_url() ) . '">Browse the whole Help Center</a></p></section>'
			. '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $ld ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>';
		return $h;
	}
}

if ( ! function_exists( 'db_kb_route' ) ) {
	/** array( kind, cat, slug ) for this request, or null. */
	function db_kb_route() {
		if ( is_admin() || ! function_exists( 'db_sales_request_path' ) ) {
			return null;
		}
		$path = trim( (string) db_sales_request_path(), '/' );
		if ( 'help' === $path ) {
			return array( 'hub', '', '' );
		}
		if ( 0 !== strpos( $path, 'help/' ) ) {
			return null;
		}
		$p   = explode( '/', substr( $path, 5 ) );
		$all = db_kb_categories();
		if ( ! isset( $all[ $p[0] ] ) ) {
			return null;
		}
		if ( 1 === count( $p ) ) {
			return array( 'cat', $p[0], '' );
		}
		if ( 2 === count( $p ) && db_kb_article( $p[0], $p[1] ) ) {
			return array( 'art', $p[0], $p[1] );
		}
		return null;
	}
}

if ( ! function_exists( 'db_kb_head' ) ) {
	/** Title, description, canonical, Open Graph and JSON-LD for a help page. */
	function db_kb_head( $title, $desc, $url, array $extra_graph ) {
		$graph = array_merge(
			array(
				array( '@type' => 'WebPage', '@id' => $url . '#webpage', 'url' => $url, 'name' => $title, 'description' => $desc, 'isPartOf' => array( '@id' => home_url( '/#website' ) ), 'inLanguage' => 'en' ),
			),
			$extra_graph
		);
		foreach ( array( 'pre_get_document_title', 'rank_math/frontend/title', 'rank_math/opengraph/facebook/og_title', 'rank_math/opengraph/twitter/twitter_title' ) as $hook ) {
			add_filter( $hook, static function () use ( $title ) {
				return $title;
			}, 60 );
		}
		foreach ( array( 'rank_math/frontend/description', 'rank_math/opengraph/facebook/og_description', 'rank_math/opengraph/twitter/twitter_description' ) as $hook ) {
			add_filter( $hook, static function () use ( $desc ) {
				return $desc;
			}, 60 );
		}
		add_action( 'wp_head', static function () use ( $desc, $url, $graph ) {
			echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
			if ( ! ( defined( 'DB_RANKMATH_OWNS_HEAD' ) && DB_RANKMATH_OWNS_HEAD ) ) {
				echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
			}
			echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		}, 1 );
	}
}

if ( ! function_exists( 'db_kb_crumbs' ) ) {
	function db_kb_crumbs( array $trail ) {
		$items = array( array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => home_url( '/' ) ) );
		foreach ( $trail as $name => $url ) {
			$items[] = array( '@type' => 'ListItem', 'position' => count( $items ) + 1, 'name' => $name, 'item' => $url );
		}
		return array( '@type' => 'BreadcrumbList', '@id' => end( $trail ) . '#breadcrumb', 'itemListElement' => $items );
	}
}

if ( ! function_exists( 'db_kb_hero' ) ) {
	function db_kb_hero( $eyebrow, $h1, $lead, $extra = '' ) {
		$css = function_exists( 'db_hc_css' ) ? db_hc_css() : '';
		return '<!--dbs-own-hero-->' . $css . db_kb_css() . '<div class="dbhc"><section class="dbhc-hero" style="grid-template-columns:1fr;min-height:0"><div><p class="dbhc-eye">' . esc_html( $eyebrow ) . '</p><h1>' . esc_html( $h1 ) . '</h1><p class="dbhc-lead">' . esc_html( $lead ) . '</p>' . $extra . '</div></section></div>';
	}
}

if ( ! function_exists( 'db_kb_help_card' ) ) {
	function db_kb_help_card() {
		$form = function_exists( 'db_rf_url' ) ? db_rf_url( 'hosting-advice' ) : home_url( '/contact-us/' );
		return '<aside class="dbkb-help"><p><b>Did not find your answer?</b>A person replies within one business day.</p><p><a class="dbkb-btn" href="' . esc_url( function_exists( 'db_rf_url' ) ? db_rf_url( 'question' ) : $form ) . '">Ask a question</a></p></aside>';
	}
}

add_action(
	'template_redirect',
	function () {
		$r = db_kb_route();
		if ( ! $r || ! function_exists( 'db_sales_render' ) ) {
			return;
		}
		list( $kind, $cat, $slug ) = $r;
		$cats = db_kb_categories();
		$wrap = static function ( $body ) {
			return $body;
		};
		if ( 'hub' === $kind ) {
			$total = count( db_kb_all() );
			$url   = db_kb_url();
			db_kb_head( 'Help Center: Domains, Hosting, E-mail and SSL Answers | Domain Brothers', 'Answers about domains, transfers, payment plans, hosting, VPS, e-mail and SSL, written by the Domain Brothers team. Search ' . $total . ' questions or ask your own.', $url, array( db_kb_crumbs( array( 'Help Center' => $url ) ) ) );
			$h  = db_kb_hero( 'Help Center', 'How can we help?', 'Straight answers about domains, transfers, payment plans, hosting and e-mail, from the people who run Domain Brothers.', '<div class="dbkb-search"><label class="screen-reader-text" for="dbkb-q">Search the Help Center</label><input id="dbkb-q" type="search" placeholder="Try: how do I transfer a domain" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="dbkb-res"><ul class="dbkb-res" id="dbkb-res" role="listbox"></ul></div>' );
			$h .= '<div class="dbkb"><section class="dbkb-sec"><h2>Browse by topic</h2><ul class="dbkb-cats">';
			foreach ( $cats as $s => $c ) {
				$h .= '<li><a class="dbkb-cat" href="' . esc_url( db_kb_url( $s ) ) . '"><span class="dbkb-ic">' . ( function_exists( 'db_hc_icon' ) ? db_hc_icon( '=' . ( $c['meta']['icon'] ?? 'globe' ), 24 ) : '' ) . '</span><b>' . esc_html( $c['meta']['title'] ) . '</b><span>' . esc_html( $c['meta']['intro'] ) . '</span><span class="dbkb-n">' . count( $c['items'] ) . ' answers</span></a></li>';
			}
			$h .= '</ul></section><section class="dbkb-sec"><h2>Popular questions</h2><ul class="dbkb-list">';
			$n = 0;
			foreach ( db_kb_all() as $it ) {
				if ( ! empty( $it['pop'] ) && $n < 10 ) {
					$h .= '<li><a href="' . esc_url( db_kb_url( $it['cat'], $it['slug'] ) ) . '">' . esc_html( $it['q'] ) . '</a></li>';
					$n++;
				}
			}
			$h .= '</ul></section>' . db_kb_help_card() . '</div>';
			// Search over a small inline index.
			$idx = array();
			foreach ( db_kb_all() as $it ) {
				$idx[] = array( $it['q'], db_kb_url( $it['cat'], $it['slug'] ), $cats[ $it['cat'] ]['meta']['title'], strtolower( implode( ' ', (array) ( $it['tags'] ?? array() ) ) ) );
			}
			$h .= '<script data-no-delay>(function(){var I=' . wp_json_encode( $idx, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . ',q=document.getElementById("dbkb-q"),r=document.getElementById("dbkb-res");if(!q){return;}'
				. 'var stop="a an the is are do does i my me we you your to of for in on and or how what can will it with be at this that".split(" ");'
				. 'q.addEventListener("input",function(){var w=q.value.toLowerCase().split(/[^a-z0-9.]+/).filter(function(x){return x&&stop.indexOf(x)<0;});r.innerHTML="";if(!w.length){r.classList.remove("is-on");q.setAttribute("aria-expanded","false");return;}'
				. 'var out=I.map(function(e){var s=0,t=e[0].toLowerCase();w.forEach(function(x){if(t.indexOf(x)>-1){s+=5;}if(e[3].indexOf(x)>-1){s+=3;}});return[s,e];}).filter(function(x){return x[0]>0;}).sort(function(a,b){return b[0]-a[0];}).slice(0,7);'
				. 'out.forEach(function(x){var li=document.createElement("li");li.setAttribute("role","option");var a=document.createElement("a");a.href=x[1][1];a.textContent=x[1][0];var s=document.createElement("small");s.textContent=x[1][2];a.appendChild(s);li.appendChild(a);r.appendChild(li);});'
				. 'if(!out.length){var li=document.createElement("li");var a=document.createElement("a");a.href=' . wp_json_encode( function_exists( 'db_rf_url' ) ? db_rf_url( 'question' ) : home_url( '/contact-us/' ) ) . ';a.textContent="No match. Ask us this question";li.appendChild(a);r.appendChild(li);}'
				. 'r.classList.add("is-on");q.setAttribute("aria-expanded","true");});document.addEventListener("click",function(e){if(!r.contains(e.target)&&e.target!==q){r.classList.remove("is-on");}});})();</script>';
			db_sales_render( 'Help Center', 'Help Center', $h );
			return;
		}
		if ( 'cat' === $kind ) {
			$c     = $cats[ $cat ];
			$url   = db_kb_url( $cat );
			$title = $c['meta']['title'] . ': Questions and Answers | Domain Brothers';
			$desc  = mb_substr( $c['meta']['intro'] . ' ' . count( $c['items'] ) . ' answers from the Domain Brothers team.', 0, 155 );
			db_kb_head( $title, $desc, $url, array( db_kb_crumbs( array( 'Help Center' => db_kb_url(), $c['meta']['title'] => $url ) ) ) );
			$h = db_kb_hero( 'Help Center', $c['meta']['title'], $c['meta']['intro'] ) . '<div class="dbkb"><section class="dbkb-sec"><ul class="dbkb-list">';
			foreach ( $c['items'] as $it ) {
				$h .= '<li><a href="' . esc_url( db_kb_url( $cat, $it['slug'] ) ) . '">' . esc_html( $it['q'] ) . '</a></li>';
			}
			$h .= '</ul></section>' . db_kb_help_card() . '</div>';
			db_sales_render( $c['meta']['title'], 'Help Center', $h );
			return;
		}
		// Article.
		$it    = db_kb_article( $cat, $slug );
		$c     = $cats[ $cat ];
		$url   = db_kb_url( $cat, $slug );
		$plain = db_kb_text( $it['a'] );
		$desc  = mb_substr( $plain, 0, 152 ) . ( mb_strlen( $plain ) > 152 ? '...' : '' );
		$title = mb_strlen( $it['q'] ) <= 44 ? $it['q'] . ' | Domain Brothers Help' : mb_substr( $it['q'], 0, 56 ) . ' | Domain Brothers';
		db_kb_head(
			$title,
			$desc,
			$url,
			array(
				db_kb_crumbs( array( 'Help Center' => db_kb_url(), $c['meta']['title'] => db_kb_url( $cat ), $it['q'] => $url ) ),
				array( '@type' => 'FAQPage', '@id' => $url . '#faq', 'mainEntity' => array( array( '@type' => 'Question', 'name' => $it['q'], 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $plain ) ) ) ),
				array( '@type' => 'Article', '@id' => $url . '#article', 'headline' => $it['q'], 'description' => $desc, 'mainEntityOfPage' => $url, 'inLanguage' => 'en', 'author' => array( '@type' => 'Organization', 'name' => 'Domain Brothers' ), 'publisher' => array( '@type' => 'Organization', 'name' => 'Domain Brothers', 'url' => home_url( '/' ) ) ),
			)
		);
		$h  = db_kb_hero( $c['meta']['title'], $it['q'], 'Answered by the Domain Brothers team.' ) . '<div class="dbkb"><article class="dbkb-sec dbkb-art"><div class="dbkb-a">' . wp_kses_post( db_kb_tokens( $it['a'] ) ) . '</div>';
		if ( ! empty( $it['src'] ) ) {
			$h .= '<p class="dbkb-a">Further reading: ';
			$parts = array();
			foreach ( (array) $it['src'] as $s ) {
				$parts[] = '<a href="' . esc_url( $s[1] ) . '" rel="noopener">' . esc_html( $s[0] ) . '</a>';
			}
			$h .= implode( ', ', $parts ) . '.</p>';
		}
		$rel = array();
		foreach ( (array) ( $it['related'] ?? array() ) as $rs ) {
			foreach ( db_kb_all() as $o ) {
				if ( $o['slug'] === $rs ) {
					$rel[] = $o;
					break;
				}
			}
		}
		if ( ! $rel ) {
			foreach ( array_slice( array_filter( $c['items'], static function ( $o ) use ( $slug ) {
				return $o['slug'] !== $slug;
			} ), 0, 4 ) as $o ) {
				$rel[] = $o + array( 'cat' => $cat );
			}
		}
		if ( $rel ) {
			$h .= '<h2 style="margin-top:36px">Related questions</h2><ul class="dbkb-list">';
			foreach ( array_slice( $rel, 0, 5 ) as $o ) {
				$h .= '<li><a href="' . esc_url( db_kb_url( $o['cat'], $o['slug'] ) ) . '">' . esc_html( $o['q'] ) . '</a></li>';
			}
			$h .= '</ul>';
		}
		$h .= '</article>' . db_kb_help_card() . '</div>';
		db_sales_render( $it['q'], 'Help Center', $h );
	},
	11
);

add_action(
	'template_redirect',
	function () {
		if ( is_admin() || ! function_exists( 'db_sales_request_path' ) || 'help-sitemap.xml' !== db_sales_request_path() ) {
			return;
		}
		status_header( 200 );
		header( 'Content-Type: application/xml; charset=UTF-8' );
		echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>' . esc_url( db_kb_url() ) . '</loc></url>';
		foreach ( db_kb_categories() as $s => $c ) {
			echo '<url><loc>' . esc_url( db_kb_url( $s ) ) . '</loc></url>';
			foreach ( $c['items'] as $it ) {
				echo '<url><loc>' . esc_url( db_kb_url( $s, $it['slug'] ) ) . '</loc></url>';
			}
		}
		echo '</urlset>';
		exit;
	},
	11
);

add_filter(
	'redirect_canonical',
	function ( $redirect ) {
		return db_kb_route() ? false : $redirect;
	},
	9
);
add_filter(
	'pre_redirect_guess_404_permalink',
	function ( $pre ) {
		return db_kb_route() ? false : $pre;
	}
);

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'db/v1',
			'/kb-search',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'args'                => array( 'q' => array( 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ) ),
				'callback'            => function ( WP_REST_Request $req ) {
					$q = mb_substr( (string) $req['q'], 0, 200 );
					if ( function_exists( 'db_wl_allow' ) && function_exists( 'db_wl_ip' ) && ! db_wl_allow( 'kb_s_' . md5( db_wl_ip() ), 60, MINUTE_IN_SECONDS ) ) {
						return new WP_REST_Response( array( 'results' => array() ), 429 );
					}
					$out = array();
					foreach ( db_kb_search( $q, 3 ) as $it ) {
						$out[] = array( 'id' => $it['cat'] . '/' . $it['slug'], 'q' => $it['q'], 'a' => wp_kses_post( db_kb_tokens( $it['a'] ) ), 'url' => db_kb_url( $it['cat'], $it['slug'] ), 'score' => $it['score'] );
					}
					return rest_ensure_response( array( 'results' => $out ) );
				},
			)
		);
	}
);

// The Help Center sitemap was served at /help-sitemap.xml but never advertised: add it to Rank Math's sitemap index and to robots.txt.
add_filter(
	'rank_math/sitemap/index',
	function ( $xml ) {
		return $xml . '<sitemap><loc>' . esc_url( home_url( '/help-sitemap.xml' ) ) . '</loc><lastmod>' . esc_html( gmdate( 'c', (int) filemtime( __FILE__ ) ) ) . '</lastmod></sitemap>';
	}
);
add_filter(
	'robots_txt',
	function ( $output ) {
		return false !== strpos( (string) $output, '/help-sitemap.xml' ) ? $output : $output . "\nSitemap: " . home_url( '/help-sitemap.xml' ) . "\n";
	}
);
