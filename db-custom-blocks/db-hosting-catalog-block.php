<?php
/**
 * SSL certificates page (/ssl-certificates/) and the shared page design used across the site:
 * hero, icons, logos, photos, cards (db_hc_* helpers). Web hosting, VPS, server and e-mail
 * services were removed on 8 Dec 2026; this file no longer lists them.
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'db_hc_visible' ) ) {
	/** The SSL page is public on the staging showcase only until certificates are on sale (filter `db_hc_visible`). */
	function db_hc_visible() {
		return (bool) apply_filters( 'db_hc_visible', function_exists( 'db_dr_showcase' ) && db_dr_showcase() );
	}
}

if ( ! function_exists( 'db_hc_ssl' ) ) {
	/** @return array<int,array<string,mixed>> */
	function db_hc_ssl() {
		return (array) apply_filters( 'db_hc_ssl', array(
			array( 'name' => 'Single Domain DV SSL', 'y' => 7.72, 'pts' => array( 'Protects one domain', 'Domain validation', '$10,000 warranty' ) ),
			array( 'name' => 'Multi Domain DV SSL', 'y' => 27.20, 'pop' => true, 'pts' => array( 'Includes 2 extra names (SAN)', 'Domain validation', 'Medium assurance' ) ),
			array( 'name' => 'Wildcard DV SSL', 'y' => 45.31, 'pts' => array( 'Main domain and unlimited subdomains', 'Domain validation', '$10,000 warranty' ) ),
		) );
	}
}

if ( ! function_exists( 'db_hc_pages' ) ) {
	/** @return array<string,array<string,mixed>> Slug (path under the site root) => page definition. */
	function db_hc_pages() {
		return array(
			'ssl-certificates' => array( 'title' => 'SSL certificates', 'lead' => 'Encrypt your site, show the padlock and avoid "Not secure" warnings. Certificates are issued after domain validation.', 'kind' => 'ssl',
				'features' => array( 'Help with Google rankings: secure sites are favoured', '2048-bit SHA-2 encryption between visitor and server', 'The padlock tells visitors they are in safe hands', 'Support by people, around the clock' ),
				'faq' => array( 'What is an SSL certificate?' => 'A file that lets browsers open an encrypted connection to your site, so logins and payments cannot be read in transit.', 'Do I need one?' => 'Yes for any site with forms, logins or payments. Browsers also warn visitors about sites without one.', 'DV, OV or EV?' => 'DV proves control of the domain and is issued fast. OV and EV also verify the organisation.', 'What is a wildcard certificate?' => 'One certificate for your main domain and all its subdomains.', 'What happens when it expires?' => 'Browsers show a warning until you renew, so renew before the end date.' ) ),
		);
	}
}


if ( ! function_exists( 'db_hc_seo' ) ) {
	/**
	 * Search data per page: focus keyword (kw), meta description, intro paragraphs that use the
	 * keyword in plain sentences (at least five uses on every page, checked by tests/seo/hosting-catalog-test.php)
	 * and the related pages linked at the bottom.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	function db_hc_seo() {
		return array(
			'ssl-certificates' => array( 'kw' => 'SSL certificate', 'meta' => 'Buy an SSL certificate to encrypt your site and show the padlock: single domain, multi-domain and wildcard from $7.72 a year.',
				'intro' => array( 'An SSL certificate encrypts the connection between your visitors and your site. Our SSL certificate plans start at $7.72 a year.', 'Without an SSL certificate, browsers warn visitors that your site is not secure. With one, they see the padlock.', 'Pick a single domain SSL certificate for one site, a multi-domain SSL certificate for several or a wildcard SSL certificate for a domain and all its subdomains.', 'Search engines favour secure sites, so an SSL certificate also helps your rankings.' ),
				'related' => array() ),
		);
	}
}

if ( ! function_exists( 'db_hc_url' ) ) {
	function db_hc_url( $slug ) {
		return home_url( '/' . $slug . '/' );
	}
}

if ( ! function_exists( 'db_hc_onpage' ) ) {
	/**
	 * On-page SEO data per page: the h1 (contains the focus keyword), the title tag (60 characters
	 * at most, keyword first) and one outside source worth reading on the subject.
	 *
	 * @param string $slug Page slug.
	 * @return array{h1:string,title:string,src:array{0:string,1:string}}
	 */
	function db_hc_onpage( $slug ) {
		$all = array(
			'ssl-certificates'       => array( 'SSL certificates', 'SSL Certificate from $7.72/yr | Domain Brothers', array( 'How certificates work, by Let\'s Encrypt', 'https://letsencrypt.org/how-it-works/' ) ),
		);
		$r = $all[ $slug ] ?? array( '', '', array( '', '' ) );
		return array( 'h1' => $r[0], 'title' => $r[1], 'src' => $r[2] );
	}
}

if ( ! function_exists( 'db_hc_head' ) ) {
	/** Title, description, canonical, Open Graph and JSON-LD for a catalog page. */
	function db_hc_head( $slug ) {
		$pages = db_hc_pages();
		$p     = $pages[ $slug ];
		$seo   = db_hc_seo()[ $slug ];
		$url   = db_hc_url( $slug );
		$op    = db_hc_onpage( $slug );
		$title = '' !== $op['title'] ? $op['title'] : $p['title'] . ' | Domain Brothers';
		list( $photo ) = db_hc_photo( $slug );
		$image = ( '' !== $photo && function_exists( 'plugins_url' ) ) ? plugins_url( 'assets/photos/' . $photo . '.webp', __FILE__ ) : '';
		$faq   = array();
		// The Help Center prints its own FAQPage markup for the page when it has answers for it.
		if ( ! ( function_exists( 'db_kb_has' ) && db_kb_has( $slug ) ) ) {
			foreach ( (array) ( $p['faq'] ?? array() ) as $q => $a ) {
				$faq[] = array( '@type' => 'Question', 'name' => $q, 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $a ) );
			}
		}
		$crumbs = array( array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => home_url( '/' ) ) );
		$crumbs[] = array( '@type' => 'ListItem', 'position' => count( $crumbs ) + 1, 'name' => $p['title'], 'item' => $url );
		$graph = array(
			array_filter( array( '@type' => 'WebPage', '@id' => $url . '#webpage', 'url' => $url, 'name' => $title, 'description' => $seo['meta'], 'isPartOf' => array( '@id' => home_url( '/#website' ) ), 'inLanguage' => 'en', 'breadcrumb' => array( '@id' => $url . '#breadcrumb' ),
				'primaryImageOfPage' => '' !== $image ? array( '@type' => 'ImageObject', 'url' => $image, 'width' => 1200, 'height' => 900 ) : null ) ),
			array( '@type' => 'BreadcrumbList', '@id' => $url . '#breadcrumb', 'itemListElement' => $crumbs ),
		);
		if ( $faq ) {
			$graph[] = array( '@type' => 'FAQPage', '@id' => $url . '#faq', 'mainEntity' => $faq );
		}
		// The service itself, with its price range. Until ordering opens the offer says so (PreOrder).
		$svc_prices = db_hc_prices( $p );
		$svc = array( '@type' => 'Service', '@id' => $url . '#service', 'name' => $op['h1'], 'serviceType' => $seo['kw'], 'description' => $seo['meta'], 'url' => $url,
			'provider' => array( '@type' => 'Organization', 'name' => 'Domain Brothers', 'url' => home_url( '/' ) ), 'areaServed' => 'Worldwide' );
		if ( '' !== $image ) {
			$svc['image'] = $image;
		}
		if ( $svc_prices ) {
			$svc['offers'] = array( '@type' => 'AggregateOffer', 'priceCurrency' => 'USD', 'lowPrice' => number_format( min( $svc_prices ), 2, '.', '' ), 'highPrice' => number_format( max( $svc_prices ), 2, '.', '' ), 'offerCount' => count( $svc_prices ),
				'availability' => db_hc_orderable() ? 'https://schema.org/InStock' : 'https://schema.org/PreOrder', 'url' => $url );
		}
		$graph[] = $svc;
		// Offers only once the plans can really be bought, never while the buttons say "Coming soon".
		$prices = db_hc_prices( $p );
		if ( $prices && db_hc_orderable() ) {
			$graph[] = array( '@type' => 'Product', '@id' => $url . '#product', 'name' => $p['title'], 'description' => $seo['meta'], 'brand' => array( '@type' => 'Brand', 'name' => 'Domain Brothers' ),
				'offers' => array( '@type' => 'AggregateOffer', 'priceCurrency' => 'USD', 'lowPrice' => number_format( min( $prices ), 2, '.', '' ), 'highPrice' => number_format( max( $prices ), 2, '.', '' ), 'offerCount' => count( $prices ), 'url' => $url ) );
		}
		$doc = array( '@context' => 'https://schema.org', '@graph' => $graph );
		add_action( 'wp_head', static function () use ( $seo, $url, $title, $doc, $image ) {
			echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
			if ( ! ( defined( 'DB_RANKMATH_OWNS_HEAD' ) && DB_RANKMATH_OWNS_HEAD ) ) {
				echo '<meta name="description" content="' . esc_attr( $seo['meta'] ) . '">' . "\n";
				echo '<meta property="og:type" content="website"><meta property="og:site_name" content="Domain Brothers"><meta property="og:title" content="' . esc_attr( $title ) . '"><meta property="og:description" content="' . esc_attr( $seo['meta'] ) . '"><meta property="og:url" content="' . esc_url( $url ) . '">'
					. ( '' !== $image ? '<meta property="og:image" content="' . esc_url( $image ) . '"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="900"><meta name="twitter:card" content="summary_large_image"><meta name="twitter:image" content="' . esc_url( $image ) . '">' : '' ) . "\n";
			}
			echo '<script type="application/ld+json">' . wp_json_encode( $doc, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		}, 1 );
		// db_sales_render() sets its own title at priority 40; these are later. Rank Math owns the head
		// on staging and production and has no data for these virtual pages, so it is fed here.
		foreach ( array( 'pre_get_document_title', 'rank_math/frontend/title', 'rank_math/opengraph/facebook/og_title', 'rank_math/opengraph/twitter/twitter_title' ) as $hook ) {
			add_filter( $hook, static function () use ( $title ) {
				return $title;
			}, 60 );
		}
		foreach ( array( 'rank_math/frontend/description', 'rank_math/opengraph/facebook/og_description', 'rank_math/opengraph/twitter/twitter_description' ) as $hook ) {
			add_filter( $hook, static function () use ( $seo ) {
				return $seo['meta'];
			}, 60 );
		}
		if ( '' !== $image ) {
			foreach ( array( 'rank_math/opengraph/facebook/image', 'rank_math/opengraph/twitter/image' ) as $hook ) {
				add_filter( $hook, static function () use ( $image ) {
					return $image;
				}, 60 );
			}
		}
	}
}

if ( ! function_exists( 'db_hc_prices' ) ) {
	/** @return float[] The prices on a page, for AggregateOffer. */
	function db_hc_prices( array $p ) {
		$out = array();
		if ( ! isset( $p['kind'] ) || in_array( $p['kind'], array( 'deals', 'info', 'hub' ), true ) ) {
			return $out;
		}
		if ( 'ssl' === $p['kind'] ) {
			foreach ( db_hc_ssl() as $c ) {
				$out[] = (float) $c['y'];
			}
		} elseif ( 'cards' === $p['kind'] ) {
			foreach ( $p['cards'] as $c ) {
				if ( 0 === strpos( $c[1], '$' ) ) {
					$out[] = (float) str_replace( ',', '', substr( $c[1], 1 ) );
				}
			}
		}
		return $out;
	}
}

if ( ! function_exists( 'db_hc_orderable' ) ) {
	/** True once certificates are on sale (plan buttons are real). Not yet. */
	function db_hc_orderable() {
		return (bool) apply_filters( 'db_hc_orderable', false );
	}
}


if ( ! function_exists( 'db_hc_sections' ) ) {
	/**
	 * Extra sections per page, shown between "What is included" and the questions.
	 * Each: [ heading, type, items ]. Types: cards (title + text), steps (ordered), list, table (header row first).
	 * Only facts we were given are used; nothing is invented.
	 *
	 * @param string $slug Page slug.
	 * @return array<int,array{0:string,1:string,2:array}>
	 */
	function db_hc_sections( $slug ) {
		$all = array(
			'ssl-certificates' => array(
				array( 'How an SSL certificate keeps a site safe', 'steps', array(
					'A visitor arrives. Your certificate builds an encrypted tunnel between their browser and your server.',
					'The padlock appears next to your address, telling visitors they can trust the site.',
					'Data is protected. Personal details turn into unreadable code in transit, so attackers cannot read them.',
				) ),
				array( 'Why SSL matters', 'cards', array(
					array( 'Protects data everywhere', 'Logins and payments are encrypted.' ),
					array( 'Builds visitor confidence', 'A secure site shows you value privacy.' ),
					array( 'Boosts SEO', 'Search engines favour secure sites.' ),
					array( 'Secures every form', 'Logins, sign-ups and contact forms stay encrypted.' ),
					array( 'Essential for payments', 'Card details are protected in transit.' ),
					array( 'No "Not secure" warnings', 'Browsers warn about sites without SSL.' ),
				) ),
			),
		);
		return $all[ $slug ] ?? array();
	}
}

if ( ! function_exists( 'db_hc_icon' ) ) {
	/**
	 * A line icon chosen from the words of a label (decorative; aria-hidden).
	 *
	 * @param string $text Label the icon sits next to, or an icon name prefixed with "=".
	 * @param int    $size Pixel size.
	 * @return string Inline SVG.
	 */
	function db_hc_icon( $text, $size = 24 ) {
		$paths = array(
			'bolt'    => '<path d="M13 2 4 14h7l-1 8 9-12h-7z"/>',
			'shield'  => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="m9 12 2 2 4-4"/>',
			'lock'    => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
			'mail'    => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
			'chat'    => '<path d="M21 12a8 8 0 0 1-11.8 7L4 20l1.2-4.2A8 8 0 1 1 21 12z"/>',
			'server'  => '<rect x="3" y="4" width="18" height="7" rx="2"/><rect x="3" y="13" width="18" height="7" rx="2"/><path d="M7 7.5h.01M7 16.5h.01"/>',
			'stack'   => '<ellipse cx="12" cy="6" rx="8" ry="3"/><path d="M4 6v6c0 1.7 3.6 3 8 3s8-1.3 8-3V6M4 12v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"/>',
			'refresh' => '<path d="M20 11a8 8 0 0 0-14.9-3M4 4v4h4M4 13a8 8 0 0 0 14.9 3M20 20v-4h-4"/>',
			'panel'   => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M9 9v11"/>',
			'globe'   => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3.2 3 14.8 0 18M12 3c-3 3.2-3 14.8 0 18"/>',
			'code'    => '<path d="m8 7-5 5 5 5M16 7l5 5-5 5M14 4l-4 16"/>',
			'cart'    => '<path d="M3 4h2l2.4 11h10.2L20 7H6.3"/><circle cx="9" cy="19" r="1.5"/><circle cx="17" cy="19" r="1.5"/>',
			'tag'     => '<path d="M3 12V4h8l10 10-8 8z"/><path d="M7.5 8h.01"/>',
			'rocket'  => '<path d="M12 3c4 2 6 6 6 10l-3 3H9l-3-3c0-4 2-8 6-10z"/><circle cx="12" cy="10" r="2"/><path d="m9 16-1 5 4-2 4 2-1-5"/>',
			'chart'   => '<path d="M4 20V10M10 20V4M16 20v-8M22 20H2"/>',
			'users'   => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.5-3.5 3-5.5 6.5-5.5s6 2 6.5 5.5M16 5a3.5 3.5 0 0 1 0 7M18 14.5c2 .6 3.2 2.5 3.5 5.5"/>',
			'cloud'   => '<path d="M7 18a4 4 0 0 1-.5-8 6 6 0 0 1 11.6-1.5A4.5 4.5 0 0 1 18 18z"/>',
			'video'   => '<rect x="3" y="6" width="13" height="12" rx="2"/><path d="m16 10 5-3v10l-5-3"/>',
			'spark'   => '<path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8zM19 16l.7 2.3L22 19l-2.3.7L19 22l-.7-2.3L16 19l2.3-.7z"/>',
			'cpu'     => '<rect x="6" y="6" width="12" height="12" rx="2"/><path d="M9 2v4M15 2v4M9 18v4M15 18v4M2 9h4M2 15h4M18 9h4M18 15h4"/>',
			'key'     => '<circle cx="8" cy="15" r="4"/><path d="m11 12 9-9M16 7l3 3"/>',
			'window'  => '<path d="M3 5.5 11 4v7.5H3zM13 3.7 21 2.5v9h-8zM3 13h8v7.5l-8-1.5zM13 13h8v9l-8-1.2z"/>',
			'check'   => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
			'arrow'   => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		);
		$t     = strtolower( (string) $text );
		$name  = 'check';
		if ( '' !== $t && '=' === $t[0] ) {
			$name = substr( $t, 1 );
		} else {
			$rules = array(
				'lock'    => 'ssl|https|encrypt|padlock|certificate',
				'shield'  => 'malware|ddos|firewall|secur|protect|shield|isolation|spam|phishing|dispute|safe',
				'mail'    => 'mail|outlook|exchange|gmail',
				'chat'    => 'support|help|people|ticket|whatsapp|assist|team looks|we look after|managed by',
				'refresh' => 'backup|migrat|restore|renew|recover|update|maintenance',
				'window'  => 'windows|asp\.net|\.net|mssql|microsoft',
				'panel'   => 'panel|plesk|cpanel|webuzo|directadmin|dashboard|wordpress|website builder|layout',
				'cart'    => 'store|ecommerce|woocommerce|cart|\\bsell|checkout|payment|shop',
				'tag'     => 'pric|pocket|budget|cheap|deal|saving|cost|afford|spend',
				'bolt'    => 'nvme|fast|speed|quick|litespeed|performance|instant|latency|load|http\/2',
				'chart'   => 'uptime|seo|rank|statistic|analytic|traffic|grow|scal|visits|overselling',
				'rocket'  => 'setup|launch|install|one-click|1-click|start|publish|build|ready',
				'code'    => 'developer|coder|code|node|python|git|laravel|docker|programming|ssh|sftp|ubuntu|centos|almalinux|linux',
				'key'     => 'root|licen|access|remote desktop|rdp',
				'cpu'     => 'cpu|processor|xeon|ram|hardware|bare metal|vcpu|demanding|power',
				'stack'   => 'database|storage|raid|disk|drive|file',
				'video'   => 'meet|video|teams|streaming|media',
				'spark'   => '\bai\b|gemini|notebook|smart',
				'globe'   => 'domain|dns|network|data cent|global|anywhere|everywhere|device|operating system|ipv4',
				'users'   => 'user|agenc|collaborat|business|client|professional|look professional|ecosystem|enterprise',
				'cloud'   => 'cloud|vps|virtual|kvm|migration',
				'server'  => 'server|dedicated|host',
			);
			foreach ( $rules as $icon => $re ) {
				if ( preg_match( '#' . $re . '#', $t ) ) {
					$name = $icon;
					break;
				}
			}
		}
		if ( ! isset( $paths[ $name ] ) ) {
			$name = 'check';
		}
		return '<svg viewBox="0 0 24 24" width="' . (int) $size . '" height="' . (int) $size . '" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
	}
}

if ( ! function_exists( 'db_hc_logo_map' ) ) {
	/** Brand word (regex) => logo file in assets/logos/. Marks only name the product they sit next to. */
	function db_hc_logo_map() {
		return array(
			"let's encrypt"  => 'letsencrypt',
			'openssl'        => 'openssl',
			'cloudflare'     => 'cloudflare',
			'stripe'         => 'stripe',
			'paypal'         => 'paypal',
			'visa'           => 'visa',
			'mastercard'     => 'mastercard',
		);
	}
}

if ( ! function_exists( 'db_hc_logos_in' ) ) {
	/**
	 * Logo keys for the brands named in a text (each file once, in order of appearance).
	 *
	 * @param string $text Label or sentence.
	 * @param int    $max  Most logos to return.
	 * @return string[]
	 */
	function db_hc_logos_in( $text, $max = 3 ) {
		$t   = strtolower( (string) $text );
		$hit = array();
		foreach ( db_hc_logo_map() as $re => $file ) {
			if ( preg_match( '#' . str_replace( '#', '\#', $re ) . '#', $t, $m, PREG_OFFSET_CAPTURE ) ) {
				$hit[ $file ] = min( $hit[ $file ] ?? PHP_INT_MAX, $m[0][1] );
			}
		}
		asort( $hit );
		return array_slice( array_keys( $hit ), 0, $max );
	}
}

if ( ! function_exists( 'db_hc_logo' ) ) {
	/** A bundled brand mark as an image (decorative: the product name is written next to it). */
	function db_hc_logo( $file, $size = 26 ) {
		$base = function_exists( 'plugins_url' ) ? plugins_url( 'assets/logos/', __FILE__ ) : '/assets/logos/';
		return '<img class="dbhc-logo" src="' . esc_url( $base . $file . '.svg' ) . '" alt="" width="' . (int) $size . '" height="' . (int) $size . '" loading="lazy" decoding="async">';
	}
}

if ( ! function_exists( 'db_hc_mark' ) ) {
	/** The brand logo when the text names a brand we have a mark for, else the line icon. */
	function db_hc_mark( $text, $size = 24 ) {
		$l = db_hc_logos_in( $text, 1 );
		return $l ? db_hc_logo( $l[0], $size ) : db_hc_icon( $text, $size );
	}
}

if ( ! function_exists( 'db_hc_form_url' ) ) {
	/** The request form that fits a page. */
	function db_hc_form_url( $slug ) {
		if ( ! function_exists( 'db_rf_url' ) ) {
			return home_url( '/contact-us/' );
		}
		return db_rf_url( 'question' );
	}
}

if ( ! function_exists( 'db_hc_hero' ) ) {
	/**
	 * Short headline and highlight chips per page (facts already on the page).
	 *
	 * @param string $slug Page slug.
	 * @return array{0:string,1:string[]}
	 */
	function db_hc_hero( $slug ) {
		$all = array(
			'ssl-certificates'       => array( 'Show the padlock. Earn the trust.', array( 'Domain validation', '2048-bit encryption', 'Wildcard option' ) ),
		);
		return $all[ $slug ] ?? array( '', array() );
	}
}

if ( ! function_exists( 'db_hc_unit' ) ) {
	/** "/month", "/year" or "/user/month" for the lowest price of a page. Pure. */
	function db_hc_unit( array $p ) {
		if ( 'ssl' === $p['kind'] ) {
			return '/year';
		}
		return '/month';
	}
}

if ( ! function_exists( 'db_hc_css' ) ) {
	/** Styles of the catalog pages (one block, printed once per page). */
	function db_hc_css() {
		return '<style>'
			. '.dbhc{--ink:#0b1220;--mute:#5b6577;--line:#e6eaf0;--soft:#f4f6fa;--lime:#b5e61d;max-width:none;margin:0;padding:0 0 8px;color:#334155;font-size:17px;line-height:1.6}'
			. '.dbhc *{box-sizing:border-box}.dbhc p{margin:0}'
			. '.dbhc h2{font-size:clamp(28px,3.4vw,44px);line-height:1.08;letter-spacing:-.02em;margin:0 0 12px;color:var(--ink);font-weight:800;text-wrap:balance}'
			. '.dbhc h3{margin:0;color:var(--ink);font-size:22px;line-height:1.2;letter-spacing:-.01em}'
			. '.dbhc-eye{display:inline-flex;align-items:center;gap:8px;padding:6px 14px;border-radius:999px;background:#eef6d2;color:#3f5200;font-size:13px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;margin:0 0 16px}'
			. '.dbhc-sec{margin-top:clamp(56px,7vw,96px)}.dbhc-sec--band{background:var(--soft);border-radius:36px;padding:clamp(36px,5vw,72px) clamp(20px,4vw,56px)}'
			. '.dbhc-head{max-width:780px;margin:0 auto clamp(28px,3vw,44px);text-align:center}.dbhc-head p.dbhc-sub{color:var(--mute);font-size:19px}'
			// Hero.
			. '.dbhc-hero{display:grid;grid-template-columns:minmax(0,1.1fr) minmax(0,.9fr);gap:clamp(24px,5vw,72px);align-items:center;padding:clamp(28px,5vw,64px);border-radius:36px;background:linear-gradient(135deg,#f6fbe6 0%,#eef3ff 55%,#e6f6f3 100%)}'
			. '.dbhc-hero h2{font-size:clamp(34px,4.6vw,60px);line-height:1.02;letter-spacing:-.03em;margin:0 0 18px}'
			. '.dbhc-from{display:flex;align-items:baseline;gap:8px;margin:0 0 24px;color:var(--mute);font-weight:600}.dbhc-from b{font-size:clamp(34px,4vw,48px);line-height:1;letter-spacing:-.03em;color:var(--ink);font-weight:800}'
			. '.dbhc-cta-row{display:flex;flex-wrap:wrap;gap:12px;margin:0 0 26px}'
			. '.dbhc-chips{list-style:none;margin:0;padding:0;display:flex;flex-wrap:wrap;gap:10px}.dbhc-chips li{display:inline-flex;align-items:center;gap:8px;padding:8px 14px;border-radius:999px;background:rgba(255,255,255,.8);border:1px solid rgba(11,18,32,.08);font-size:14.5px;font-weight:600;color:var(--ink)}.dbhc-chips svg{color:#4d6600}'
			. '.dbhc-art{display:block}.dbhc-svg{display:block;width:100%;height:auto;border-radius:28px;filter:drop-shadow(0 30px 40px rgba(11,18,32,.22))}'
			// Buttons.
			. '.dbhc-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:52px;padding:0 28px;border:0;border-radius:999px;background:var(--ink);color:#fff!important;font-weight:700;font-size:16px;text-decoration:none!important;cursor:pointer;transition:transform .2s ease,background .2s ease}'
			. '.dbhc-btn:hover{background:#1b2a44;transform:translateY(-1px)}.dbhc-btn:focus-visible,.dbhc a:focus-visible{outline:3px solid #7aa300;outline-offset:3px}'
			. '.dbhc-btn--ghost{background:transparent;color:var(--ink)!important;box-shadow:inset 0 0 0 1.5px var(--ink)}.dbhc-btn--ghost:hover{background:rgba(11,18,32,.06)}'
			. '.dbhc-btn--lime{background:var(--lime);color:#0b1220!important}.dbhc-btn--lime:hover{background:#c6f03a}'
			// Plan cards.
			. '.dbhc-grid{display:grid;gap:22px;grid-template-columns:repeat(auto-fit,minmax(min(100%,255px),1fr));align-items:stretch;padding-top:14px}'
			. '.dbhc-card{position:relative;display:flex;flex-direction:column;gap:14px;padding:30px 26px 26px;border-radius:28px;background:#fff;border:1px solid var(--line);box-shadow:0 1px 2px rgba(11,18,32,.04),0 16px 36px -22px rgba(11,18,32,.28);transition:transform .25s ease,box-shadow .25s ease}'
			. '.dbhc-card:hover{transform:translateY(-4px);box-shadow:0 1px 2px rgba(11,18,32,.04),0 26px 48px -22px rgba(11,18,32,.36)}'
			. '.dbhc-card.is-pop{background:linear-gradient(160deg,#0b1220 0%,#123440 100%);border-color:transparent;color:#cbd5e1}.dbhc-card.is-pop h3,.dbhc-card.is-pop .dbhc-price{color:#fff}.dbhc-card.is-pop .dbhc-note,.dbhc-card.is-pop .dbhc-price small{color:#a9b6c9}'
			. '.dbhc-pop{position:absolute;top:-13px;left:26px;padding:5px 12px;border-radius:999px;background:var(--lime);color:#0b1220;font-size:12px;font-weight:800;letter-spacing:.05em;text-transform:uppercase}'
			. '.dbhc-save{align-self:flex-start;padding:4px 10px;border-radius:999px;background:#eef6d2;color:#3f5200;font-size:13px;font-weight:800}.is-pop .dbhc-save{background:rgba(181,230,29,.16);color:var(--lime)}'
			. '.dbhc-price{font-size:46px;font-weight:800;letter-spacing:-.03em;line-height:1;color:var(--ink)}.dbhc-price small{font-size:15px;font-weight:600;letter-spacing:0;color:var(--mute)}'
			. '.dbhc-note{font-size:14.5px;line-height:1.5;color:var(--mute)}'
			. '.dbhc-card ul{list-style:none;margin:4px 0 6px;padding:16px 0 0;border-top:1px solid var(--line);display:grid;gap:10px}.is-pop ul{border-color:rgba(255,255,255,.14)}'
			. '.dbhc-card li{display:flex;gap:10px;align-items:flex-start;font-size:15.5px;line-height:1.45}'
			. '.dbhc-ck{flex:none;width:20px;height:20px;border-radius:50%;background:#eef6d2;color:#4d6600;display:grid;place-items:center;margin-top:1px}.is-pop .dbhc-ck{background:rgba(181,230,29,.18);color:var(--lime)}'
			. '.dbhc-card>.dbhc-btn,.dbhc-card>.dbhc-soon{margin-top:auto;align-self:stretch;text-align:center}'
			. '.dbhc-soon{display:inline-flex;align-items:center;justify-content:center;min-height:52px;padding:0 22px;border-radius:999px;background:#eef1f6;color:#475569;font-weight:700}.is-pop .dbhc-soon{background:rgba(255,255,255,.12);color:#e2e8f0}'
			. '.dbhc-fine{max-width:900px;margin:22px auto 0;text-align:center;font-size:14.5px;color:var(--mute)}'
			// Icon tiles.
			. '.dbhc-tiles{list-style:none;margin:0;padding:0;display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(min(100%,270px),1fr))}'
			. '.dbhc-tile{display:flex;flex-direction:column;gap:12px;padding:24px;border-radius:24px;background:#fff;border:1px solid var(--line);transition:transform .25s ease}.dbhc-tile:hover{transform:translateY(-3px)}'
			. '.dbhc-sec--band .dbhc-tile,.dbhc-sec--band .dbhc-checks li,.dbhc-sec--band .dbhc-steps li{border-color:transparent;box-shadow:0 1px 2px rgba(11,18,32,.05)}'
			. '.dbhc-tile b{font-size:18px;line-height:1.3;color:var(--ink)}.dbhc-tile span.dbhc-tx{color:var(--mute);font-size:15.5px;line-height:1.55}'
			. '.dbhc-ic{width:48px;height:48px;border-radius:14px;display:grid;place-items:center;background:#eef6d2;color:#4d6600}'
			. '.dbhc-tiles>li:nth-child(6n+2) .dbhc-ic{background:#dff3f1;color:#0f5a63}.dbhc-tiles>li:nth-child(6n+3) .dbhc-ic{background:#e3ecff;color:#1d4ed8}.dbhc-tiles>li:nth-child(6n+4) .dbhc-ic{background:#efe7ff;color:#6d28d9}.dbhc-tiles>li:nth-child(6n+5) .dbhc-ic{background:#fff1d6;color:#92400e}.dbhc-tiles>li:nth-child(6n) .dbhc-ic{background:#ffe4ea;color:#be123c}'
			// Check list.
			. '.dbhc-checks{list-style:none;margin:0;padding:0;display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(min(100%,270px),1fr))}.dbhc-checks li{display:flex;gap:12px;align-items:center;padding:16px 18px;border-radius:18px;background:#fff;border:1px solid var(--line);font-weight:600;color:var(--ink);line-height:1.4}.dbhc-checks .dbhc-ck{width:26px;height:26px}'
			// Steps.
			. '.dbhc-steps{list-style:none;counter-reset:dbhcs;margin:0;padding:0;display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr))}'
			. '.dbhc-steps li{counter-increment:dbhcs;display:flex;flex-direction:column;gap:8px;padding:24px;border-radius:24px;background:#fff;border:1px solid var(--line)}'
			. '.dbhc-steps li:before{content:counter(dbhcs);display:grid;place-items:center;width:42px;height:42px;border-radius:50%;background:var(--ink);color:var(--lime);font-weight:800;font-size:18px;margin-bottom:6px}'
			. '.dbhc-steps b{font-size:18px;color:var(--ink);line-height:1.3}.dbhc-steps span{color:var(--mute);font-size:15.5px}'
			// Tables.
			. '.dbhc-tw{overflow-x:auto;border-radius:24px;border:1px solid var(--line);background:#fff;box-shadow:0 16px 36px -26px rgba(11,18,32,.3)}.dbhc-tw:focus-visible{outline:3px solid #7aa300;outline-offset:3px}'
			. '.dbhc-t{border-collapse:collapse;width:100%;min-width:560px;font-size:16px;margin:0}.dbhc-t th,.dbhc-t td{padding:16px 20px;text-align:left;border:0;border-bottom:1px solid var(--line)}'
			. '.dbhc-t thead th{background:var(--ink);color:#fff;font-size:13px;letter-spacing:.06em;text-transform:uppercase}.dbhc-t tbody th{color:var(--ink);font-weight:700}.dbhc-t tbody tr:nth-child(even){background:#fafbfd}.dbhc-t tbody tr:last-child>*{border-bottom:0}'
			. '.dbhc-t .dbhc-save{display:inline-block}.dbhc-tlabel{margin:28px 0 14px;font-size:22px}'
			// Two-column text blocks, FAQ.
			. '.dbhc-split{display:grid;grid-template-columns:minmax(0,.8fr) minmax(0,1.4fr);gap:clamp(24px,5vw,72px);align-items:start}.dbhc-split .dbhc-body p{font-size:18px;line-height:1.7;margin:0 0 16px}.dbhc-split .dbhc-sub{color:var(--mute);font-size:18px;margin:0 0 20px}'
			. '.dbhc details{border-bottom:1px solid var(--line)}.dbhc details:first-of-type{border-top:1px solid var(--line)}'
			. '.dbhc summary{list-style:none;cursor:pointer;display:flex;justify-content:space-between;gap:16px;align-items:center;padding:20px 0;font-weight:700;font-size:18px;line-height:1.35;color:var(--ink)}.dbhc summary::-webkit-details-marker{display:none}'
			. '.dbhc summary:after{content:"+";flex:none;width:32px;height:32px;border-radius:50%;background:var(--soft);display:grid;place-items:center;font-size:20px;font-weight:500}.dbhc details[open] summary:after{content:"\2212"}'
			. '.dbhc summary:focus-visible{outline:3px solid #7aa300;outline-offset:4px;border-radius:8px}.dbhc details p{margin:0 0 20px;color:var(--mute)}'
			// Hub and related cards.
			. '.dbhc-links{list-style:none;margin:0;padding:0;display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(min(100%,270px),1fr))}'
			. '.dbhc-link{display:flex;flex-direction:column;gap:10px;height:100%;padding:24px;border-radius:24px;background:#fff;border:1px solid var(--line);color:#334155!important;text-decoration:none!important;transition:transform .25s ease,box-shadow .25s ease}'
			. '.dbhc-link:hover{transform:translateY(-4px);box-shadow:0 22px 44px -24px rgba(11,18,32,.34)}.dbhc-link b{font-size:20px;line-height:1.25;color:var(--ink)}.dbhc-link .dbhc-tx{color:var(--mute);font-size:15.5px;line-height:1.5}'
			. '.dbhc-link .dbhc-go{margin-top:auto;padding-top:8px;display:flex;justify-content:space-between;align-items:center;gap:10px;font-weight:700;color:var(--ink)}.dbhc-link .dbhc-go em{font-style:normal;color:var(--mute);font-weight:600;font-size:15px}.dbhc-link .dbhc-go span{display:inline-flex;align-items:center;gap:6px}'
			. '.dbhc-links>li:nth-child(6n+2) .dbhc-ic{background:#dff3f1;color:#0f5a63}.dbhc-links>li:nth-child(6n+3) .dbhc-ic{background:#e3ecff;color:#1d4ed8}.dbhc-links>li:nth-child(6n+4) .dbhc-ic{background:#efe7ff;color:#6d28d9}.dbhc-links>li:nth-child(6n+5) .dbhc-ic{background:#fff1d6;color:#92400e}.dbhc-links>li:nth-child(6n) .dbhc-ic{background:#ffe4ea;color:#be123c}'
			. '.dbhc-group{margin:36px 0 16px;font-size:14px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--mute)}'
			// Closing call to action.
			. '.dbhc-cta{margin-top:clamp(56px,7vw,96px);padding:clamp(36px,6vw,80px) clamp(20px,4vw,56px);border-radius:36px;background:radial-gradient(120% 150% at 100% 0%,#17707a 0%,#0b1220 58%);color:#cbd5e1;text-align:center}'
			. '.dbhc-cta h2{color:#fff}.dbhc-cta p{font-size:19px;color:#cbd5e1}'
			. '.dbhc-cta form{display:flex;gap:8px;max-width:620px;margin:28px auto 0;padding:8px;border-radius:999px;background:#fff}.dbhc-cta form:focus-within{box-shadow:0 0 0 4px rgba(181,230,29,.55)}'
			. '.dbhc-cta input{flex:1;min-width:0;min-height:52px;border:0;background:none;padding:0 18px;font-size:17px;color:#0b1220;outline:0}'
			// The theme styles h1, h2, li and p inside the page; these win over it.
			. '.db-sales-page .dbhc h2{font-size:clamp(28px,3.4vw,44px);line-height:1.08;font-weight:800;letter-spacing:-.02em;color:var(--ink)}'
			. '.db-sales-page .dbhc-hero h1{font-size:clamp(40px,5.4vw,72px);line-height:1;letter-spacing:-.035em;font-weight:800;color:var(--ink);margin:0 0 14px;text-wrap:balance}'
			. '.db-sales-page .dbhc .dbhc-tag{font-size:clamp(20px,2.2vw,28px);line-height:1.2;font-weight:700;letter-spacing:-.01em;color:#0f5a63;margin:0 0 12px}'
			. '.db-sales-page .dbhc .dbhc-lead{font-size:18px;line-height:1.6;color:#475569;max-width:52ch;margin:0 0 22px}'
			. '.db-sales-page .dbhc li{margin:0;color:inherit}.db-sales-page .dbhc-checks li,.db-sales-page .dbhc-chips li{color:var(--ink)}'
			. '.db-sales-page .dbhc-card.is-pop,.db-sales-page .dbhc-card.is-pop li{color:#e2e8f0}'
			. '.db-sales-page .dbhc-cta h2{color:#fff}.db-sales-page .dbhc-cta p{color:#cbd5e1}'
			. '.db-sales-page .dbhc h3.dbhc-group{margin:36px 0 16px;font-size:14px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--mute)}'
			. '.db-sales-page .dbhc h3.dbhc-tlabel{margin:28px 0 14px;font-size:22px}'
			. '.db-sales-page .dbhc .dbhc-eye{margin:0 0 16px}.db-sales-page .dbhc .dbhc-from{margin:0 0 24px}.db-sales-page .dbhc .dbhc-fine{margin:22px auto 0}.db-sales-page .dbhc-split .dbhc-sub{margin:0 0 20px}.db-sales-page .dbhc-split .dbhc-body p{margin:0 0 16px}.db-sales-page .dbhc details p{margin:0 0 20px}'
			. '.db-sales-page .dbhc-cta input[type=search]{border:0!important;box-shadow:none!important;background:none!important;border-radius:999px;margin:0}'
			. '.db-sales-page .dbhc-split .dbhc-body p.dbhc-src{font-size:15.5px;color:var(--mute)}.dbhc-src a{color:#0f5a63;font-weight:600;text-decoration:underline;text-underline-offset:3px}'
			. '.dbhc-logo{display:block;width:auto;height:auto;max-width:100%;flex:none}.dbhc-lg{display:inline-flex;gap:6px;flex:none;align-items:center}.dbhc-lg .dbhc-logo{width:26px;height:26px}.dbhc-card li.has-logo,.dbhc-checks li.has-logo{align-items:center}.dbhc-chips .dbhc-logo{width:16px;height:16px}'
			. '.dbhc-ic.is-logo{background:#fff!important;box-shadow:inset 0 0 0 1px var(--line)}.dbhc-ic .dbhc-logo{width:26px;height:26px}'
			. '.dbhc-calc{display:flex;flex-wrap:wrap;gap:14px 20px;align-items:end;padding:20px 22px;border-radius:20px;background:#fff;border:2px solid var(--line)}.dbhc-calc label{display:grid;gap:6px;font-weight:600}.dbhc-calc select,.dbhc-calc input{min-height:44px;padding:0 12px;border:1px solid #b9c8dd;border-radius:10px;font:inherit;background:#fff;color:inherit}.dbhc-calc-out{margin:0;font-size:18px;flex:1 1 220px}'
			. '.dbhc-os{display:grid;gap:18px}.dbhc-os-in{position:absolute;opacity:0;pointer-events:none}.dbhc-os-tabs{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,200px),1fr));gap:14px}'
			. '.dbhc-os-tab{display:flex;align-items:center;gap:14px;padding:18px 20px;border-radius:20px;background:#fff;border:2px solid var(--line);cursor:pointer;transition:border-color .2s,box-shadow .2s,transform .2s;font-size:18px;color:var(--ink)}.dbhc-os-tab:hover{transform:translateY(-2px);border-color:#c8d0dc}'
			. '.dbhc-os-tab .dbhc-logo{width:40px;height:40px}.dbhc-os-panel{display:none;padding:22px 24px;border-radius:20px;background:#fff;border:1px solid var(--line)}.dbhc-os-panel p{margin:0 0 6px;font-size:17px}.db-sales-page .dbhc-os-panel p.dbhc-os-note{font-size:14.5px;color:var(--mute);margin:8px 0 0}'
			. '#dbhc-os0-0:checked~.dbhc-os-tabs label[for=dbhc-os0-0],#dbhc-os0-1:checked~.dbhc-os-tabs label[for=dbhc-os0-1],#dbhc-os0-2:checked~.dbhc-os-tabs label[for=dbhc-os0-2]{border-color:#0b1220;box-shadow:0 14px 30px -18px rgba(11,18,32,.5)}'
			. '.dbhc-os-in:focus-visible+*{outline:0}.dbhc-os-in:nth-of-type(1):focus-visible~.dbhc-os-tabs .dbhc-os-tab:nth-child(1),.dbhc-os-in:nth-of-type(2):focus-visible~.dbhc-os-tabs .dbhc-os-tab:nth-child(2),.dbhc-os-in:nth-of-type(3):focus-visible~.dbhc-os-tabs .dbhc-os-tab:nth-child(3){outline:3px solid #7aa300;outline-offset:3px}'
			. '#dbhc-os0-0:checked~.dbhc-os-panels .dbhc-os-panel--0,#dbhc-os0-1:checked~.dbhc-os-panels .dbhc-os-panel--1,#dbhc-os0-2:checked~.dbhc-os-panels .dbhc-os-panel--2{display:block}'
			. '@keyframes dbhc-rise{from{opacity:0;transform:translateY(22px)}to{opacity:1;transform:none}}@keyframes dbhc-float{0%,100%{transform:translateY(0)}50%{transform:translateY(-9px)}}@keyframes dbhc-drift{0%,100%{transform:translate(0,0)}50%{transform:translate(18px,-14px)}}'
			. '.dbhc-hero>div:first-child>*{animation:dbhc-rise .7s cubic-bezier(.2,.7,.2,1) both}.dbhc-hero>div:first-child>*:nth-child(2){animation-delay:.07s}.dbhc-hero>div:first-child>*:nth-child(3){animation-delay:.14s}.dbhc-hero>div:first-child>*:nth-child(4){animation-delay:.21s}.dbhc-hero>div:first-child>*:nth-child(5){animation-delay:.28s}.dbhc-hero>div:first-child>*:nth-child(6){animation-delay:.35s}.dbhc-hero>div:first-child>*:nth-child(7){animation-delay:.42s}'
			. '.dbhc-hero .dbhc-photo{animation:dbhc-rise .9s .15s cubic-bezier(.2,.7,.2,1) both;transform-style:preserve-3d;perspective:900px}.dbhc-hero .dbhc-photo img{transition:transform .25s ease-out;transform:rotateY(var(--ry,0deg)) rotateX(var(--rx,0deg));will-change:transform}'
			. '.dbhc-float{animation:dbhc-float 5s ease-in-out infinite;transition:translate .25s ease-out;translate:var(--fx,0) var(--fy,0)}.dbhc-float--b{animation-delay:-2.4s}'
			. '.dbhc-hero:before,.dbhc-hero:after{content:"";position:absolute;border-radius:50%;pointer-events:none;filter:blur(40px);animation:dbhc-drift 14s ease-in-out infinite}.dbhc-hero:before{width:320px;height:320px;right:-80px;top:-100px;background:rgba(181,230,29,.35)}.dbhc-hero:after{width:280px;height:280px;left:-60px;bottom:-110px;background:rgba(23,112,122,.22);animation-delay:-6s}.dbhc-hero>*{position:relative;z-index:1}'
			. '@media (prefers-reduced-motion:reduce){.dbhc-hero *,.dbhc-hero:before,.dbhc-hero:after,.dbhc-hero .dbhc-photo{animation:none!important}.dbhc-hero .dbhc-photo img,.dbhc-float{transition:none;transform:none;translate:none}}'
			. '.dbhc-hero{margin-top:20px;min-height:min(560px,70vh);position:relative;overflow:hidden;background:radial-gradient(60% 80% at 100% 0%,rgba(181,230,29,.28) 0%,rgba(181,230,29,0) 60%),radial-gradient(50% 70% at 0% 100%,rgba(23,112,122,.16) 0%,rgba(23,112,122,0) 60%),linear-gradient(135deg,#f7fbea 0%,#eef3ff 55%,#e6f6f3 100%)}'
			. '.dbhc-photo{position:relative;margin:0}.db-sales-page .dbhc-photo img{display:block;width:100%;max-width:none;max-height:none;height:auto;aspect-ratio:4/3;object-fit:cover;border-radius:32px;box-shadow:0 40px 70px -30px rgba(11,18,32,.5),0 0 0 1px rgba(11,18,32,.06)}'
			. '.dbhc-float{position:absolute;display:inline-flex;align-items:center;gap:10px;padding:10px 16px 10px 10px;border-radius:18px;background:rgba(255,255,255,.92);-webkit-backdrop-filter:blur(12px);backdrop-filter:blur(12px);box-shadow:0 18px 40px -16px rgba(11,18,32,.45);font-weight:700;font-size:15px;color:#0b1220;line-height:1.2}'
			. '.dbhc-float .dbhc-ic{width:38px;height:38px;border-radius:12px}.dbhc-float--a{left:-18px;bottom:36px}.dbhc-float--b{right:-14px;top:32px}.dbhc-float--b .dbhc-ic{background:#0b1220;color:#b5e61d}'
			. '.dbhc-help{display:grid;grid-template-columns:minmax(0,.9fr) minmax(0,1.1fr);gap:clamp(24px,5vw,72px);align-items:center}.db-sales-page .dbhc-help .dbhc-sub{font-size:19px;color:var(--mute);margin:0 0 20px}.db-sales-page .dbhc-help .dbhc-chips{margin:0 0 24px}.dbhc-help .dbhc-chips li{background:var(--soft)}.db-sales-page .dbhc-help .dbhc-cta-row{margin:0}'
			. '.dbhc-card.is-pop{box-shadow:0 30px 60px -28px rgba(11,18,32,.7)}.dbhc-price{font-variant-numeric:tabular-nums}'
			. '@media (max-width:900px){.dbhc-help{grid-template-columns:1fr}.dbhc-float--a{left:10px;bottom:14px}.dbhc-float--b{right:10px;top:14px}.dbhc-float{font-size:13.5px;padding:8px 12px 8px 8px}.dbhc-float .dbhc-ic{width:30px;height:30px}}'
			. '@media (max-width:900px){.dbhc-hero{min-height:0}.dbhc-hero,.dbhc-split{grid-template-columns:1fr}.dbhc-art{max-width:420px}.dbhc-sec--band,.dbhc-hero,.dbhc-cta{border-radius:26px}}'
			. '@media (max-width:520px){.dbhc-cta-row .dbhc-btn{flex:1 1 100%}.dbhc-price{font-size:40px}}'
			. '@media (prefers-reduced-motion:reduce){.dbhc *{transition:none!important}.dbhc-card:hover,.dbhc-tile:hover,.dbhc-link:hover,.dbhc-btn:hover{transform:none}}'
			. '</style>';
	}
}

if ( ! function_exists( 'db_hc_checks_html' ) ) {
	/** A list of ticked lines. */
	function db_hc_checks_html( array $items ) {
		$h = '';
		foreach ( $items as $t ) {
			$logos = db_hc_logos_in( (string) $t, 3 );
			if ( $logos ) {
				$mark = '<span class="dbhc-lg">' . implode( '', array_map( 'db_hc_logo', $logos ) ) . '</span>';
			} else {
				$mark = '<span class="dbhc-ck">' . db_hc_icon( '=check', 13 ) . '</span>';
			}
			$h .= '<li' . ( $logos ? ' class="has-logo"' : '' ) . '>' . $mark . '<span>' . esc_html( (string) $t ) . '</span></li>';
		}
		return $h;
	}
}

if ( ! function_exists( 'db_hc_sections_html' ) ) {
	/** @return string HTML of the extra sections for a page, as alternating plain and tinted bands. */
	function db_hc_sections_html( $slug ) {
		$h = '';
		foreach ( db_hc_sections( $slug ) as $n => $sec ) {
			$h .= '<section class="dbhc-sec' . ( 1 === $n % 2 ? ' dbhc-sec--band' : '' ) . '"><div class="dbhc-head"><h2>' . esc_html( $sec[0] ) . '</h2></div>';
			if ( 'cards' === $sec[1] ) {
				$h .= '<ul class="dbhc-tiles">';
				foreach ( $sec[2] as $c ) {
					$h .= '<li class="dbhc-tile"><span class="dbhc-ic' . ( db_hc_logos_in( $c[0] . ' ' . $c[1], 1 ) ? ' is-logo' : '' ) . '">' . db_hc_mark( $c[0] . ' ' . $c[1] ) . '</span><b>' . esc_html( $c[0] ) . '</b><span class="dbhc-tx">' . esc_html( $c[1] ) . '</span></li>';
				}
				$h .= '</ul>';
			} elseif ( 'steps' === $sec[1] ) {
				$h .= '<ol class="dbhc-steps">';
				foreach ( $sec[2] as $t ) {
					$parts = explode( ': ', (string) $t, 2 );
					$h    .= 2 === count( $parts ) ? '<li><b>' . esc_html( $parts[0] ) . '</b><span>' . esc_html( ucfirst( $parts[1] ) ) . '</span></li>' : '<li><span>' . esc_html( (string) $t ) . '</span></li>';
				}
				$h .= '</ol>';
			} elseif ( 'os' === $sec[1] ) {
				$os_n = isset( $os_n ) ? $os_n + 1 : 0; // one id per chooser on the page
				$uid  = 'dbhc-os' . $os_n;
				$note = isset( $sec[3] ) ? (string) $sec[3] : 'You choose the system when you order a plan, and can reinstall with another one later.';
				$css  = '';
				foreach ( $sec[2] as $i => $o ) {
					$css .= '#' . $uid . '-' . $i . ':checked~.dbhc-os-tabs label[for=' . $uid . '-' . $i . ']{border-color:#0b1220;box-shadow:0 14px 30px -18px rgba(11,18,32,.5)}'
						. '#' . $uid . '-' . $i . ':checked~.dbhc-os-panels .dbhc-os-panel--' . $i . '{display:block}'
						. '#' . $uid . '-' . $i . ':focus-visible~.dbhc-os-tabs label[for=' . $uid . '-' . $i . ']{outline:3px solid #7aa300;outline-offset:3px}';
				}
				$h .= '<style>' . $css . '</style><div class="dbhc-os" role="radiogroup" aria-label="' . esc_attr( $sec[0] ) . '">';
				foreach ( $sec[2] as $i => $o ) {
					$h .= '<input class="dbhc-os-in" type="radio" name="' . $uid . '" id="' . $uid . '-' . $i . '"' . ( 0 === $i ? ' checked' : '' ) . '>';
				}
				$h .= '<div class="dbhc-os-tabs">';
				foreach ( $sec[2] as $i => $o ) {
					$h .= '<label class="dbhc-os-tab" for="' . $uid . '-' . $i . '">' . db_hc_logo( $o[1], 40 ) . '<b>' . esc_html( $o[0] ) . '</b></label>';
				}
				$h .= '</div><div class="dbhc-os-panels" aria-live="polite">';
				foreach ( $sec[2] as $i => $o ) {
					$h .= '<div class="dbhc-os-panel dbhc-os-panel--' . $i . '"><p><b>' . esc_html( $o[0] ) . '</b> ' . esc_html( $o[2] ) . '</p><p class="dbhc-os-note">' . esc_html( $note ) . '</p></div>';
				}
				$h .= '</div></div>';
			} elseif ( 'seats' === $sec[1] ) {
				// Seats calculator: price per user comes from this page's plan cards, so it can never disagree with them.
				$page  = db_hc_pages()[ $slug ] ?? array();
				$opts  = array();
				foreach ( (array) ( $page['cards'] ?? array() ) as $card ) {
					if ( preg_match( '/^\$(\d+(?:\.\d+)?)$/', (string) $card[1], $pm ) ) {
						$opts[] = array( (string) $card[0], (float) $pm[1] );
					}
				}
				if ( $opts ) {
					$h .= '<form class="dbhc-calc" onsubmit="return false" aria-label="' . esc_attr( $sec[0] ) . '"><label>Plan <select class="dbhc-calc-plan">';
					foreach ( $opts as $o ) {
						$h .= '<option value="' . esc_attr( (string) $o[1] ) . '">' . esc_html( $o[0] ) . ' ($' . esc_html( number_format( $o[1], 2 ) ) . ' per user)</option>';
					}
					$h .= '</select></label><label>Users <input class="dbhc-calc-n" type="number" min="1" max="300" value="5" inputmode="numeric"></label>'
						. '<p class="dbhc-calc-out" aria-live="polite">5 users: <b>$' . esc_html( number_format( $opts[0][1] * 5, 2 ) ) . '</b> a month</p></form>'
						. '<p class="dbhc-os-note">' . esc_html( (string) ( $sec[2] ?? 'Based on the price shown on the plan. Introductory pricing and taxes can differ; we confirm the exact total before you order.' ) ) . '</p>'
						. '<script data-no-delay>(function(){var f=document.currentScript.previousElementSibling.previousElementSibling;if(!f){return;}var p=f.querySelector(".dbhc-calc-plan"),n=f.querySelector(".dbhc-calc-n"),o=f.querySelector(".dbhc-calc-out");function u(){var c=Math.max(1,Math.min(300,parseInt(n.value,10)||1));o.innerHTML=c+(c===1?" user":" users")+": <b>$"+(c*parseFloat(p.value)).toFixed(2)+"</b> a month";}p.addEventListener("change",u);n.addEventListener("input",u);})();</script>';
				}
			} elseif ( 'list' === $sec[1] ) {
				$h .= '<ul class="dbhc-checks">' . db_hc_checks_html( $sec[2] ) . '</ul>';
			} elseif ( 'table' === $sec[1] ) {
				$rows = $sec[2];
				$head = array_shift( $rows );
				$h   .= '<div class="dbhc-tw" tabindex="0" role="region" aria-label="' . esc_attr( $sec[0] ) . '"><table class="dbhc-t"><thead><tr>';
				foreach ( $head as $i => $c ) {
					$h .= '' === $c && 0 === $i ? '<td></td>' : '<th scope="col">' . esc_html( $c ) . '</th>';
				}
				$h .= '</tr></thead><tbody>';
				foreach ( $rows as $r ) {
					$h .= '<tr>';
					foreach ( $r as $i => $c ) {
						$h .= 0 === $i ? '<th scope="row">' . esc_html( $c ) . '</th>' : '<td>' . esc_html( $c ) . '</td>';
					}
					$h .= '</tr>';
				}
				$h .= '</tbody></table></div>';
			}
			$h .= '</section>';
		}
		return $h;
	}
}

if ( ! function_exists( 'db_hc_art' ) ) {
	/**
	 * A decorative illustration for the intro of a page (inline SVG, no image request).
	 *
	 * @param string $slug Page slug.
	 * @return string
	 */
	function db_hc_art( $slug ) {
		$k = 'ssl-certificates' === $slug ? 'lock' : 'servers';
		$bg   = '<defs><linearGradient id="dbhcg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#0b1220"/><stop offset="1" stop-color="#14606a"/></linearGradient></defs><rect width="480" height="340" rx="28" fill="url(#dbhcg)"/>'
			. '<g fill="#ffffff" opacity=".07"><circle cx="60" cy="50" r="3"/><circle cx="110" cy="50" r="3"/><circle cx="160" cy="50" r="3"/><circle cx="60" cy="90" r="3"/><circle cx="110" cy="90" r="3"/><circle cx="160" cy="90" r="3"/><circle cx="380" cy="290" r="3"/><circle cx="420" cy="290" r="3"/><circle cx="380" cy="250" r="3"/><circle cx="420" cy="250" r="3"/></g>';
		$lime = '#9bd14b';
		switch ( $k ) {
			case 'mail':
				$g = '<rect x="110" y="95" width="260" height="170" rx="18" fill="#fff"/><path d="M118 108l112 85a20 20 0 0 0 24 0l112-85" fill="none" stroke="#0b1220" stroke-width="12" stroke-linecap="round" stroke-linejoin="round"/><circle cx="360" cy="105" r="30" fill="' . $lime . '"/><path d="M346 105l10 10 18-20" fill="none" stroke="#0b1220" stroke-width="8" stroke-linecap="round" stroke-linejoin="round"/>';
				break;
			case 'lock':
				$g = '<path d="M240 70l105 38v70c0 60-45 92-105 112-60-20-105-52-105-112v-70z" fill="#fff"/><rect x="200" y="162" width="80" height="62" rx="12" fill="#0b1220"/><path d="M212 162v-18a28 28 0 0 1 56 0v18" fill="none" stroke="#0b1220" stroke-width="12"/><circle cx="240" cy="192" r="9" fill="' . $lime . '"/>';
				break;
			case 'browser':
				$g = '<rect x="95" y="80" width="290" height="190" rx="16" fill="#fff"/><rect x="95" y="80" width="290" height="38" rx="16" fill="#e2e8f0"/><circle cx="118" cy="99" r="6" fill="#ef4444"/><circle cx="138" cy="99" r="6" fill="#f59e0b"/><circle cx="158" cy="99" r="6" fill="' . $lime . '"/><rect x="118" y="140" width="120" height="14" rx="7" fill="#0b1220"/><rect x="118" y="166" width="190" height="10" rx="5" fill="#94a3b8"/><rect x="118" y="186" width="160" height="10" rx="5" fill="#94a3b8"/><rect x="118" y="220" width="86" height="30" rx="15" fill="' . $lime . '"/><rect x="270" y="140" width="95" height="90" rx="12" fill="#14606a"/>';
				break;
			case 'tag':
				$g = '<path d="M130 120l120-20 110 110-100 100L130 220z" fill="#fff"/><circle cx="180" cy="150" r="14" fill="#0b1220"/><text x="268" y="238" font-family="Arial,sans-serif" font-size="64" font-weight="800" fill="#0b1220" transform="rotate(45 268 238)">%</text><circle cx="360" cy="90" r="30" fill="' . $lime . '"/>';
				break;
			case 'rack':
				$g = '<rect x="150" y="62" width="180" height="216" rx="14" fill="#fff"/>';
				foreach ( array( 80, 130, 180, 230 ) as $y ) {
					$g .= '<rect x="166" y="' . $y . '" width="148" height="36" rx="8" fill="#0b1220"/><circle cx="188" cy="' . ( $y + 18 ) . '" r="6" fill="' . $lime . '"/><rect x="214" y="' . ( $y + 13 ) . '" width="80" height="10" rx="5" fill="#334155"/>';
				}
				break;
			case 'cloud':
				$g = '<path d="M150 190a50 50 0 0 1 8-99 70 70 0 0 1 134-8 55 55 0 0 1 18 107z" fill="#fff"/><rect x="190" y="205" width="100" height="26" rx="8" fill="#0b1220"/><rect x="190" y="238" width="100" height="26" rx="8" fill="#0b1220"/><circle cx="206" cy="218" r="5" fill="' . $lime . '"/><circle cx="206" cy="251" r="5" fill="' . $lime . '"/>';
				break;
			case 'globe':
				$g = '<circle cx="240" cy="170" r="98" fill="#fff"/><g fill="none" stroke="#0b1220" stroke-width="8"><ellipse cx="240" cy="170" rx="42" ry="98"/><path d="M142 170h196M156 120h168M156 220h168"/></g><circle cx="338" cy="100" r="22" fill="' . $lime . '"/>';
				break;
			default:
				$g = '<rect x="140" y="82" width="200" height="56" rx="12" fill="#fff"/><rect x="140" y="150" width="200" height="56" rx="12" fill="#fff"/><rect x="140" y="218" width="200" height="56" rx="12" fill="#fff"/>';
				foreach ( array( 110, 178, 246 ) as $y ) {
					$g .= '<circle cx="170" cy="' . $y . '" r="8" fill="' . $lime . '"/><rect x="198" y="' . ( $y - 5 ) . '" width="110" height="10" rx="5" fill="#0b1220"/>';
				}
		}
		return '<svg class="dbhc-svg" viewBox="0 0 480 340" role="presentation" focusable="false" aria-hidden="true">' . $bg . $g . '</svg>';
	}
}

if ( ! function_exists( 'db_hc_slug' ) ) {
	function db_hc_slug() {
		if ( is_admin() || ! function_exists( 'db_sales_request_path' ) ) {
			return '';
		}
		$path = trim( (string) db_sales_request_path(), '/' );
		return isset( db_hc_pages()[ $path ] ) ? $path : '';
	}
}

if ( ! function_exists( 'db_hc_money' ) ) {
	function db_hc_money( $v ) {
		return '$' . number_format( (float) $v, 2 );
	}
}

if ( ! function_exists( 'db_hc_photo' ) ) {
	/**
	 * The stock photo of a page (bundled in assets/photos/, sources in SOURCES.txt there).
	 *
	 * @param string $slug Page slug, or "help" for the shared help band.
	 * @return array{0:string,1:string} File base name and alt text.
	 */
	function db_hc_photo( $slug ) {
		$all = array(
			'city'      => array( 'hub', 'City lights seen from space at night' ),
			'shared'    => array( 'shared', 'Laptop on a desk showing a website' ),
			'wordpress' => array( 'wordpress', 'Laptop on a wooden table showing a website' ),
			'deals'     => array( 'deals', 'Open laptop lit in bright colours' ),
			'builder'   => array( 'builder', 'Hands typing on a laptop' ),
			'ssl-certificates' => array( 'ssl', 'Blue network cables in a server' ),
			'help'      => array( 'help', 'Person browsing a website on a laptop' ),
		);
		return $all[ $slug ] ?? array( '', '' );
	}
}

if ( ! function_exists( 'db_hc_img' ) ) {
	/**
	 * A responsive picture of a page.
	 *
	 * @param string $slug  Page slug or "help".
	 * @param bool   $first True for the image at the top of the page (loaded at once).
	 * @return string HTML, or '' when there is no photo.
	 */
	function db_hc_img( $slug, $first = false ) {
		list( $file, $alt ) = db_hc_photo( $slug );
		if ( '' === $file ) {
			return '';
		}
		$h1 = 'help' === $slug ? '' : db_hc_onpage( $slug )['h1'];
		if ( '' !== $h1 ) {
			$alt = $h1 . ': ' . lcfirst( $alt );
		}
		$base = function_exists( 'plugins_url' ) ? plugins_url( 'assets/photos/', __FILE__ ) : '/assets/photos/';
		return '<img src="' . esc_url( $base . $file . '.webp' ) . '" srcset="' . esc_url( $base . $file . '-640.webp' ) . ' 640w, ' . esc_url( $base . $file . '.webp' ) . ' 1200w" sizes="(max-width:900px) 92vw, 560px" width="1200" height="900" alt="' . esc_attr( $alt ) . '" decoding="async"' . ( $first ? ' fetchpriority="high"' : ' loading="lazy"' ) . '>';
	}
}

if ( ! function_exists( 'db_hc_plan_card' ) ) {
	/**
	 * One plan card.
	 *
	 * @param string   $name  Plan name.
	 * @param string   $price Price text ("$0.71" or "Talk to us").
	 * @param string   $unit  Text after the price.
	 * @param string   $note  Small print under the price.
	 * @param string[] $pts   Feature lines.
	 * @param bool     $pop   Most popular.
	 * @param string   $tag   Line under the name.
	 * @param int      $save  Saving in percent (0 = none).
	 * @return string
	 */
	function db_hc_plan_card( $name, $price, $unit, $note, array $pts, $pop = false, $tag = '', $save = 0 ) {
		$h = '<div class="dbhc-card' . ( $pop ? ' is-pop' : '' ) . '">' . ( $pop ? '<span class="dbhc-pop">Most popular</span>' : '' )
			. '<h3>' . esc_html( $name ) . '</h3>' . ( '' !== $tag ? '<p class="dbhc-note">' . esc_html( $tag ) . '</p>' : '' )
			. ( $save > 0 ? '<span class="dbhc-save">Save ' . (int) $save . '%</span>' : '' )
			. '<div class="dbhc-price">' . esc_html( $price ) . ( '' !== $unit ? '<small> ' . esc_html( $unit ) . '</small>' : '' ) . '</div>'
			. ( '' !== $note ? '<p class="dbhc-note">' . esc_html( $note ) . '</p>' : '' )
			. '<ul>' . db_hc_checks_html( $pts ) . '</ul>';
		// Until certificates are on sale the button says so.
		return $h . '<span class="dbhc-soon" role="note">Coming soon</span></div>';
	}
}

if ( ! function_exists( 'db_hc_body' ) ) {
	/**
	 * @param string $slug Page slug.
	 * @return string HTML. The lead paragraph comes first: db_sales_render() moves it into the page header.
	 */
	function db_hc_body( $slug ) {
		$pages = db_hc_pages();
		$p     = $pages[ $slug ];
		$seo   = db_hc_seo()[ $slug ] ?? array();
		list( $headline, $chips ) = db_hc_hero( $slug );
		$op     = db_hc_onpage( $slug );
		$prices = db_hc_prices( $p );

		$h = '<!--dbs-own-hero-->' . db_hc_css() . '<div class="dbhc">';

		// Hero: the page title, a short headline and the lead.
		$h .= '<section class="dbhc-hero"><div><p class="dbhc-eye">Domain Brothers</p><h1>' . esc_html( $op['h1'] ) . '</h1><p class="dbhc-tag">' . esc_html( $headline ) . '</p><p class="dbhc-lead">' . esc_html( $p['lead'] ) . '</p>';
		if ( $prices ) {
			$h .= '<p class="dbhc-from">From <b>' . esc_html( db_hc_money( min( $prices ) ) ) . '</b> ' . esc_html( db_hc_unit( $p ) ) . '</p>';
		}
		$h .= '<div class="dbhc-cta-row"><a class="dbhc-btn" href="#dbhc-plans">View plans</a>'
			. '<a class="dbhc-btn dbhc-btn--ghost" href="' . esc_url( db_hc_form_url( $slug ) ) . '">Get advice</a></div>';
		if ( $chips ) {
			$h .= '<ul class="dbhc-chips">';
			foreach ( $chips as $c ) {
				$h .= '<li>' . db_hc_mark( $c, 16 ) . esc_html( $c ) . '</li>';
			}
			$h .= '</ul>';
		}
		$h .= '</div><div class="dbhc-photo">' . db_hc_img( $slug, true );
		foreach ( array_slice( $chips, 0, 2 ) as $i => $c ) {
			$h .= '<span class="dbhc-float dbhc-float--' . ( $i ? 'b' : 'a' ) . '"><span class="dbhc-ic">' . db_hc_icon( $c, 20 ) . '</span>' . esc_html( $c ) . '</span>';
		}
		$h .= '</div></section>'
			// Pointer parallax: the photo tilts a little and the labels drift against it. Pointer devices only, never with reduced motion.
			. '<script>(function(){var h=document.querySelector(".dbhc-hero");if(!h||!matchMedia("(hover:hover) and (pointer:fine)").matches||matchMedia("(prefers-reduced-motion:reduce)").matches){return;}'
			. 'var im=h.querySelector(".dbhc-photo img"),fl=h.querySelectorAll(".dbhc-float"),raf=0,px=0,py=0;'
			. 'function paint(){raf=0;if(im){im.style.setProperty("--ry",(px*7).toFixed(2)+"deg");im.style.setProperty("--rx",(-py*6).toFixed(2)+"deg");}fl.forEach(function(f,i){var k=i?-1:1;f.style.setProperty("--fx",(px*18*k).toFixed(1)+"px");f.style.setProperty("--fy",(py*12*k).toFixed(1)+"px");});}'
			. 'h.addEventListener("pointermove",function(e){var r=h.getBoundingClientRect();px=(e.clientX-r.left)/r.width-.5;py=(e.clientY-r.top)/r.height-.5;if(!raf){raf=requestAnimationFrame(paint);}});'
			. 'h.addEventListener("pointerleave",function(){px=py=0;if(!raf){raf=requestAnimationFrame(paint);}});})();</script>';

		// Plans.
		if ( 'ssl' === $p['kind'] ) {
			$h .= '<section class="dbhc-sec" id="dbhc-plans"><div class="dbhc-head"><h2>Choose a certificate</h2><p class="dbhc-sub">Three ways to secure a site. All are issued after domain validation.</p></div><div class="dbhc-grid">';
			foreach ( db_hc_ssl() as $c ) {
				$h .= db_hc_plan_card( $c['name'], db_hc_money( $c['y'] ), '/year', '', $c['pts'], ! empty( $c['pop'] ) );
			}
			$h .= '</div></section>';
		}

		// Overview: the longer explanation, kept out of the hero.
		if ( ! empty( $seo['intro'] ) ) {
			$h .= '<section class="dbhc-sec dbhc-split"><div><p class="dbhc-eye">Overview</p><h2>Is it right for you?</h2></div><div class="dbhc-body">';
			foreach ( (array) $seo['intro'] as $para ) {
				$h .= '<p>' . esc_html( $para ) . '</p>';
			}
			if ( '' !== $op['src'][1] ) {
				$h .= '<p class="dbhc-src">Further reading: <a href="' . esc_url( $op['src'][1] ) . '" rel="noopener">' . esc_html( $op['src'][0] ) . '</a>.</p>';
			}
			$h .= '</div></section>';
		}

		// What is included.
		if ( ! empty( $p['features'] ) ) {
			$h .= '<section class="dbhc-sec dbhc-sec--band"><div class="dbhc-head"><h2>What is included</h2></div><ul class="dbhc-tiles">';
			foreach ( $p['features'] as $f ) {
				$h .= '<li class="dbhc-tile"><span class="dbhc-ic' . ( db_hc_logos_in( $f, 1 ) ? ' is-logo' : '' ) . '">' . db_hc_mark( $f ) . '</span><b>' . esc_html( $f ) . '</b></li>';
			}
			$h .= '</ul></section>';
		}

		$h .= db_hc_sections_html( $slug );

		// Help band with a photo.
		$h .= '<section class="dbhc-sec dbhc-help"><div class="dbhc-photo dbhc-photo--sm">' . db_hc_img( 'help' ) . '</div><div><p class="dbhc-eye">Real people</p><h2>Not sure which certificate fits?</h2><p class="dbhc-sub">Tell us which site you want to secure and we will point you to the right certificate.</p>'
			. '<ul class="dbhc-chips"><li>' . db_hc_icon( '=chat', 16 ) . 'Reply within one business day</li></ul>'
			. '<p class="dbhc-cta-row"><a class="dbhc-btn" href="' . esc_url( db_hc_form_url( $slug ) ) . '">Help me choose</a></p></div></section>';

		// Questions: the Help Center's answers for this page, else the page's own.
		if ( function_exists( 'db_kb_has' ) && db_kb_has( $slug ) ) {
			$h .= '<div class="dbhc-sec">' . db_kb_faq_html( $slug, 8, 'Good to know' ) . '</div>';
		} elseif ( ! empty( $p['faq'] ) ) {
			$h .= '<section class="dbhc-sec dbhc-split"><div><p class="dbhc-eye">Questions</p><h2>Good to know</h2><p class="dbhc-sub">Not answered here? Our team replies within one business day.</p><a class="dbhc-btn dbhc-btn--ghost" href="' . esc_url( db_hc_form_url( $slug ) ) . '">Ask a question</a></div><div>';
			foreach ( $p['faq'] as $q => $a ) {
				$h .= '<details><summary>' . esc_html( $q ) . '</summary><p>' . esc_html( $a ) . '</p></details>';
			}
			$h .= '</div></section>';
		}

		// Related pages.
		$rel = array();
		foreach ( (array) ( $seo['related'] ?? array() ) as $rs ) {
			if ( isset( $pages[ $rs ] ) && $rs !== $slug ) {
				$rel[ db_hc_url( $rs ) ] = array( db_hc_onpage( $rs )['h1'], $pages[ $rs ]['lead'] );
			}
		}
		$rel[ home_url( '/domain-transfer/' ) ] = array( 'Transfer a domain', 'Move a name you already own and manage it in one account.' );
		$h .= '<section class="dbhc-sec"><div class="dbhc-head"><h2>Explore more</h2></div><ul class="dbhc-links">';
		foreach ( $rel as $url => $r ) {
			$h .= '<li><a class="dbhc-link" href="' . esc_url( $url ) . '"><span class="dbhc-ic">' . db_hc_icon( $r[0] ) . '</span><b>' . esc_html( $r[0] ) . '</b><span class="dbhc-tx">' . esc_html( $r[1] ) . '</span><span class="dbhc-go"><em></em><span>Open ' . db_hc_icon( '=arrow', 18 ) . '</span></span></a></li>';
		}
		$h .= '</ul></section>';

		// Closing call to action: the domain search.
		$reg = function_exists( 'db_dr_url' ) ? db_dr_url() : home_url( '/register-a-domain/' );
		$h  .= '<section class="dbhc-cta" aria-labelledby="dbhc-cta-h"><h2 id="dbhc-cta-h">Need a domain too?</h2><p>Search new and premium names in one place.</p>'
			. '<form method="get" action="' . esc_url( $reg ) . '" role="search"><label class="screen-reader-text" for="dbhc-q">Find a domain</label><input id="dbhc-q" name="q" type="search" placeholder="yourbrand.com" autocomplete="off" spellcheck="false" maxlength="120" required><button type="submit" class="dbhc-btn dbhc-btn--lime">Search</button></form></section>';
		return $h . '</div>';
	}
}

add_action( 'template_redirect', function () {
	$slug = db_hc_slug();
	if ( '' === $slug || ! db_hc_visible() || ! function_exists( 'db_sales_render' ) ) {
		return;
	}
	$p = db_hc_pages()[ $slug ];
	db_hc_head( $slug );
	db_sales_render( $p['title'], $p['title'], db_hc_body( $slug ) );
}, 11 );
