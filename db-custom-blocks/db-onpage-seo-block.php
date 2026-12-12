<?php
/**
 * DB On-Page SEO Block — noscript fallback, image lazy-loading, 404 recovery
 *
 * Live audit of a real domain page (beta.domainbrothers.com/domains/fatality-ca/)
 * against a standard on-page SEO checklist found three genuine gaps —
 * everything else on the list (canonical tags, Open Graph/Twitter cards, a
 * meta keywords tag, BreadcrumbList structured data, rel=next/prev
 * pagination) was already implemented elsewhere in this plugin or the theme.
 * Deliberately NOT implemented from that same checklist: deliberately
 * stuffing extra "hidden text" beyond the legitimate .sr-only accessibility
 * use already on this site (footer social links) risks tripping Google's
 * hidden-text/cloaking guidelines for no real benefit: renaming already-live
 * uploaded image files (breaks every existing reference across hundreds of
 * posts for a minor, unproven ranking signal); content-strategy items
 * (anchor text, "keywordless" writing, content layering) are editorial
 * decisions, not something to patch in code.
 *
 * @package DomainBrothers
 */

defined( 'ABSPATH' ) || exit;

/* ─── 1. Descriptive <noscript> fallback ─────────────────────────────────── */

if ( ! function_exists( 'db_onpage_noscript_html' ) ) {
	function db_onpage_noscript_html() {
		$html  = '<noscript><div class="db-noscript-fallback" style="max-width:960px;margin:16px auto;padding:16px 20px;font-family:sans-serif;line-height:1.5;">';
		$html .= '<p>Domain Brothers is a premium domain name marketplace and brokerage — step-by-step transfers and flexible payment plans on every listing. Some page features on this site need JavaScript; the links below work without it:</p>';
		$html .= '<ul>';
		$html .= '<li><a href="' . esc_url( home_url( '/' ) ) . '">Home</a></li>';
		$html .= '<li><a href="' . esc_url( home_url( '/all-domains/' ) ) . '">Browse All Domains</a></li>';
		$html .= '<li><a href="' . esc_url( home_url( '/our-services/' ) ) . '">Our Services</a></li>';
		$html .= '<li><a href="' . esc_url( home_url( '/news/' ) ) . '">News</a></li>';
		$html .= '<li><a href="' . esc_url( home_url( '/contact-us/' ) ) . '">Contact Us</a></li>';
		$html .= '</ul></div></noscript>';
		return $html;
	}
}

if ( ! function_exists( 'db_onpage_inject_noscript' ) ) {
	function db_onpage_inject_noscript( $html ) {
		if ( ! is_string( $html ) ) {
			return $html;
		}
		$pos = stripos( $html, '<body' );
		if ( false === $pos ) {
			return $html;
		}
		$tag_end = strpos( $html, '>', $pos );
		if ( false === $tag_end ) {
			return $html;
		}
		$insert_at = $tag_end + 1;
		return substr( $html, 0, $insert_at ) . db_onpage_noscript_html() . substr( $html, $insert_at );
	}
}

add_action( 'template_redirect', function () {
	if ( is_admin() || is_feed() || is_robots() ) {
		return;
	}
	ob_start( 'db_onpage_inject_noscript' );
}, 23 );

/* ─── 2. Lazy-load images that aren't already loading-eager ──────────────── */

if ( ! function_exists( 'db_onpage_lazy_load_images' ) ) {
	/**
	 * The custom logo already carries loading="eager" fetchpriority="high"
	 * (WordPress core sets this automatically) — every other <img> on the
	 * site, audited live, had no loading attribute at all: trust-badge
	 * icons, footer logos, news thumbnails. Only adding the attribute where
	 * one isn't already present respects that existing eager/priority
	 * choice instead of fighting it.
	 */
	function db_onpage_lazy_load_images( $html ) {
		if ( ! is_string( $html ) || false === stripos( $html, '<img' ) ) {
			return $html;
		}
		// The first image in the main content area is usually the largest thing on
		// screen (a team photo, a post's lead image): it must not wait for lazy loading.
		$main  = preg_match( '/<main\b|\bid=["\'](?:primary|content|main)["\']/i', $html, $mm, PREG_OFFSET_CAPTURE ) ? (int) $mm[0][1] : -1;
		$first = true;
		return preg_replace_callback( '/<img\b[^>]*>/i', function ( $m ) use ( $main, &$first ) {
			$tag = $m[0][0];
			if ( $main >= 0 && $first && $m[0][1] > $main ) {
				$first = false;
				if ( false === stripos( $tag, 'loading=' ) ) {
					return $tag;
				}
			}
			if ( false !== stripos( $tag, 'loading=' ) ) {
				return $tag;
			}
			// The main image of a page (marked high priority) must load at once: lazy loading
			// it delays the largest paint the page is judged on.
			if ( preg_match( '/\bfetchpriority\s*=\s*["\']?high/i', $tag ) ) {
				return $tag;
			}
			return substr_replace( $tag, ' loading="lazy"', 4, 0 );
		}, $html, -1, $count, PREG_OFFSET_CAPTURE );
	}
}

add_action( 'template_redirect', function () {
	if ( is_admin() || is_feed() || is_robots() ) {
		return;
	}
	ob_start( 'db_onpage_lazy_load_images' );
}, 24 );

/* ─── 3. 404 page: search box + way back to real content ─────────────────── */

if ( ! function_exists( 'db_onpage_404_helper_html' ) ) {
	function db_onpage_404_helper_html() {
		$html  = '<div class="db-404-helper">';
		$html .= '<p>Here are a few places to start instead:</p>';
		$html .= '<form role="search" method="get" class="db-404-search" action="' . esc_url( home_url( '/' ) ) . '">';
		$html .= '<label class="screen-reader-text" for="db-404-s">Search</label>';
		$html .= '<input type="search" id="db-404-s" name="s" placeholder="Search domains or pages…" value="">';
		$html .= '<button type="submit">Search</button>';
		$html .= '</form>';
		$html .= '<ul class="db-404-links">';
		$html .= '<li><a href="' . esc_url( home_url( '/all-domains/' ) ) . '">Browse All Domains</a></li>';
		$html .= '<li><a href="' . esc_url( home_url( '/our-services/' ) ) . '">Our Services</a></li>';
		$html .= '<li><a href="' . esc_url( home_url( '/news/' ) ) . '">News</a></li>';
		$html .= '<li><a href="' . esc_url( home_url( '/contact-us/' ) ) . '">Contact Us</a></li>';
		$html .= '</ul></div>';
		$html .= '<style>.db-404-helper{max-width:420px;margin:28px auto 0;text-align:left;}';
		$html .= '.db-404-helper p{color:#5a6b85;font-size:15px;margin-bottom:12px;}';
		$html .= '.db-404-search{display:flex;gap:8px;margin-bottom:18px;}';
		$html .= '.db-404-search input{flex:1;padding:10px 14px;border:1px solid #d7e0ee;border-radius:8px;font-size:15px;}';
		$html .= '.db-404-search button{padding:10px 18px;border:0;border-radius:8px;background:#0a1628;color:#fff;font-size:14px;cursor:pointer;}';
		$html .= '.db-404-links{list-style:none;padding:0;margin:0;display:flex;flex-wrap:wrap;gap:10px 18px;justify-content:center;}';
		$html .= '.db-404-links a{color:#1857e0;font-size:14px;text-decoration:underline;}</style>';
		return $html;
	}
}

if ( ! function_exists( 'db_onpage_fix_404_page' ) ) {
	function db_onpage_fix_404_page( $html ) {
		if ( ! is_string( $html ) ) {
			return $html;
		}
		$marker = 'Back to Home</a>';
		$pos    = strpos( $html, $marker );
		if ( false === $pos ) {
			return $html;
		}
		$insert_at = $pos + strlen( $marker );
		return substr( $html, 0, $insert_at ) . db_onpage_404_helper_html() . substr( $html, $insert_at );
	}
}

add_action( 'template_redirect', function () {
	if ( ! is_404() ) {
		return;
	}
	ob_start( 'db_onpage_fix_404_page' );
}, 25 );

/* ─── 3b. Link/markup hygiene from the 2026-10-24 production HTTP audit ────── */

if ( ! function_exists( 'db_onpage_mask_scripts' ) ) {
	/**
	 * Copy of $html with every <script>/<style> body blanked to spaces of the
	 * same length, so offsets still line up but a "<!--" or "<h1" inside a JS
	 * string can't be mistaken for markup.
	 */
	function db_onpage_mask_scripts( $html ) {
		$masked = preg_replace_callback( '#(<(script|style)\b[^>]*>)(.*?)(</\2>)#is', function ( $m ) {
			return $m[1] . str_repeat( ' ', strlen( $m[3] ) ) . $m[4];
		}, $html );
		return is_string( $masked ) ? $masked : $html;
	}
}

if ( ! function_exists( 'db_onpage_set_rel' ) ) {
	/**
	 * Adds rel tokens to one <a …> tag. Attributes are read as whole
	 * name=value units, so rel text inside another attribute (title="rel='me'")
	 * is not mistaken for rel, and an unquoted rel=nofollow is kept.
	 *
	 * @param string   $tag    The opening <a> tag.
	 * @param string[] $tokens Tokens that must be present.
	 */
	function db_onpage_set_rel( $tag, array $tokens ) {
		if ( preg_match_all( '/\s([a-zA-Z_:][-a-zA-Z0-9_:.]*)(?:\s*=\s*("[^"]*"|\'[^\']*\'|[^\s"\'>]+))?/', $tag, $attrs, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
			foreach ( $attrs as $a ) {
				if ( 0 !== strcasecmp( $a[1][0], 'rel' ) ) {
					continue;
				}
				$value = isset( $a[2] ) ? trim( $a[2][0], '"\'' ) : '';
				$have  = preg_split( '/\s+/', strtolower( $value ), -1, PREG_SPLIT_NO_EMPTY );
				$add   = array_diff( $tokens, $have );
				if ( ! $add ) {
					return $tag;
				}
				$new = ' rel="' . esc_attr( trim( $value . ' ' . implode( ' ', $add ) ) ) . '"';
				return substr_replace( $tag, $new, $a[0][1], strlen( $a[0][0] ) );
			}
		}
		return substr_replace( $tag, ' rel="' . implode( ' ', $tokens ) . '"', 2, 0 );
	}
}

if ( ! function_exists( 'db_onpage_in_comment' ) ) {
	/** True when byte offset $pos sits inside an HTML comment. */
	function db_onpage_in_comment( $html, $pos ) {
		$head  = substr( $html, 0, $pos );
		$open  = strrpos( $head, '<!--' );
		$close = strrpos( $head, '-->' );
		return false !== $open && ( false === $close || $close < $open );
	}
}

if ( ! function_exists( 'db_onpage_has_live_h1' ) ) {
	/**
	 * True when the page has an <h1> outside an HTML comment. /sold/ ships
	 * its only heading as "<!--<h1 class="page-title">…-->", which a plain
	 * stripos() counted as present, so the page went out with no <h1>.
	 */
	function db_onpage_has_live_h1( $html ) {
		$offset = 0;
		while ( false !== ( $pos = stripos( $html, '<h1', $offset ) ) ) {
			$next = substr( $html, $pos + 3, 1 );
			if ( ( '>' === $next || ctype_space( $next ) ) && ! db_onpage_in_comment( $html, $pos ) ) {
				return true;
			}
			$offset = $pos + 3;
		}
		return false;
	}
}

if ( ! function_exists( 'db_onpage_html_hygiene' ) ) {
	/**
	 * Fixes the audit's site-wide markup failures in one pass:
	 *  - target="_blank" links without rel="noopener" (footer social icons on
	 *    every page, outbound news-source links, domain "visit" links);
	 *  - http:// links/images to hosts verified to serve valid HTTPS
	 *    (own domain, domaining.com, domaingang.com, thedomains.com,
	 *    domainnamewire.com, dnqueen.net, morganlinton.com, dnjournal.com,
	 *    domainingtips.com, circleid.com, tldinvestors.com, blog.101domain.com,
	 *    domainsherpa.com, dotweekly.com; each checked 2026-10-24). Hosts without working TLS (domainpulse.com
	 *    expired cert, dropgrabs.com, parked .ca names) are left alone,
	 *    since rewriting them would break the link;
	 *  - the theme repeating id="browse_by_domain" on every sidebar table;
	 *  - /payment-cancel/'s template, which builds asset URLs as
	 *    home_url() . 'wp-content/…' ("…domainbrothers.comwp-content", so
	 *    the page rendered unstyled) and hard-codes <title>DomainBrothers</title>.
	 */
	function db_onpage_html_hygiene( $html ) {
		// Pasted content on /epp-guidelines/ uses curly quotes (rel=”nofollow”),
		// which browsers read as part of the value, not as a quoted attribute.
		if ( false !== strpos( $html, '=”' ) ) {
			// Byte pattern, no /u: with /u one invalid UTF-8 byte anywhere on the
			// page makes preg_replace return null, which blanked the page.
			$html = preg_replace( '/(<a\b[^>]*\s(?:rel|target))=”([^"<>]*?)”/', '$1="$2"', $html );
		}
		if ( false !== stripos( $html, 'target=' ) ) {
			// Links written inside scripts (the theme's site-map appends <a> tags from a
			// JavaScript string) are left alone: adding rel="..." there broke the string.
			$html = preg_replace_callback( '/<script\b.*?<\/script>|<a\b[^>]*\btarget\s*=\s*["\']?_blank\b[^>]*>/is', function ( $m ) {
				return 0 === stripos( $m[0], '<script' ) ? $m[0] : db_onpage_set_rel( $m[0], array( 'noopener' ) );
			}, $html );
		}

		if ( false !== stripos( $html, 'http://' ) ) {
			$home  = preg_quote( (string) wp_parse_url( home_url(), PHP_URL_HOST ), '#' );
			$hosts = '(?:www\.)?(?:domainbrothers\.com|domaining\.com|domaingang\.com|thedomains\.com|domainnamewire\.com|dnqueen\.net|morganlinton\.com|dnjournal\.com|domainingtips\.com|circleid\.com|tldinvestors\.com|blog\.101domain\.com|domainsherpa\.com|dotweekly\.com)|' . $home;
			$html  = preg_replace( '#(\s(?:href|src)\s*=\s*["\'])http://(' . $hosts . ')(?=[/"\'?:])#i', '$1https://$2', $html );
		}

		// Internal links without a trailing slash ("/domain-category/business",
		// "/privacy-policy" in the theme's footer and sidebar on every page)
		// each cost a 301; domain links with capitals ("/domains/skiClub-ca/")
		// point at a non-canonical URL. Rewrite both to the real permalink.
		$host = preg_quote( (string) wp_parse_url( home_url(), PHP_URL_HOST ), '#' );
		// The value must end at the same quote that opened it (or at a ?/#
		// inside it), so a JS string such as '<a href="/news'+s+'">' is not
		// read as an href that ends at the "'".
		$html = preg_replace_callback( '~(\shref=(["\']))(https://' . $host . ')?(/[A-Za-z0-9/_-]*[A-Za-z0-9_-])(?=\2|[#?])~', function ( $m ) {
			if ( '' === $m[3] && 0 === strpos( $m[4], '//' ) ) {
				return $m[0];
			}
			$path = $m[4];
			if ( 0 === stripos( $path, '/domains/' ) ) {
				$path = strtolower( $path );
			}
			if ( preg_match( '#^/(?:wp-|cdn-cgi/|okf/)#', $path ) ) {
				return $m[0];
			}
			return $m[1] . $m[3] . $path . '/';
		}, $html );
		// Path only: stop at ?/# so case-sensitive query values survive.
		$html = preg_replace_callback( '~(\shref=["\'](?:https://' . $host . ')?/domains/)([^"\'/?#]*[A-Z][^"\'/?#]*)~', function ( $m ) {
			return $m[1] . strtolower( $m[2] );
		}, $html );

		$first = strpos( $html, 'id="browse_by_domain"' );
		if ( false !== $first ) {
			$n      = 1;
			$offset = $first + 21;
			while ( false !== ( $pos = strpos( $html, 'id="browse_by_domain"', $offset ) ) ) {
				++$n;
				$html   = substr_replace( $html, 'id="browse_by_domain-' . $n . '"', $pos, 21 );
				$offset = $pos + 21;
			}
		}

		// Accessibility (axe-core WCAG 2.1 AA scan, 2026-10-24):
		// - the theme's viewport meta sets maximum-scale=1, user-scalable=no,
		//   so visitors cannot pinch-zoom (critical, every page);
		// - Contact Form 7 forms on /offer/ put "<label>Name</label><br>"
		//   beside the field instead of around it, so fields have no name;
		// - /news/ cards wrap a duplicate image link in an aria-hidden
		//   <figure>, which keyboard focus still reaches.
		if ( false !== stripos( $html, 'user-scalable' ) || false !== stripos( $html, 'maximum-scale' ) ) {
			$html = preg_replace_callback( '#<meta\s+name=["\']viewport["\']\s+content=["\']([^"\']*)["\']#i', function ( $m ) {
				$c = preg_replace( '/\s*,?\s*(?:maximum-scale\s*=\s*[\d.]+|user-scalable\s*=\s*(?:no|0))/i', '', $m[1] );
				return str_replace( $m[1], trim( $c, ' ,' ), $m[0] );
			}, $html );
		}
		if ( false !== strpos( $html, 'wpcf7-form-control-wrap' ) ) {
			$html = preg_replace_callback( '#<label>([^<]{1,80})</label>((?:\s|<br\s*/?>)*<span class="wpcf7-form-control-wrap"[^>]*>\s*<(?:input|textarea|select)\b)(?![^>]*\saria-label=)#i', function ( $m ) {
				$text = trim( preg_replace( '/\s+/', ' ', $m[1] ) );
				return '<label>' . $m[1] . '</label>' . $m[2] . ' aria-label="' . esc_attr( $text ) . '"';
			}, $html );
		}
		if ( false !== strpos( $html, 'aria-hidden="true">' ) ) {
			$html = preg_replace( '#(<figure\b[^>]*\baria-hidden="true"[^>]*>\s*<a\b)(?![^>]*tabindex)#i', '$1 tabindex="-1"', $html );
		}

		// "View our privacy policy <a>here</a>" on every domain page: link
		// text that says nothing out of context (Lighthouse link-text).
		$html = preg_replace( '#View our privacy policy\s*<a href="([^"]*privacy-policy/?)">here</a>#', 'View our <a href="$1">privacy policy</a>', $html );

		// The theme blocks cut/copy/paste on phone and offer-amount fields
		// (inline onpaste="return false;" and jQuery .bind("cut copy paste")),
		// which stops buyers pasting a number and breaks autofill tools
		// (Lighthouse paste-preventing-inputs). Remove the inline handlers and
		// rename the jQuery event list so those handlers never fire.
		if ( false !== stripos( $html, 'paste' ) ) {
			$html = preg_replace( '#\son(?:paste|copy|cut)\s*=\s*"return false;?"#i', '', $html );
			$html = str_replace( '.bind("cut copy paste"', '.bind("db-noop-cut-copy-paste"', $html );
		}

		// Theme trust icons on domain pages: no width/height (layout shift,
		// CLS 0.08 in Lighthouse), alt="happy" on the best-price badge and a
		// misspelt "Gaurentee".
		if ( false !== strpos( $html, 'DomainFolio/assets/images/' ) ) {
			$icons = array(
				'Best-Price-icon.png'      => array( 115, 100, 'Best price guarantee' ),
				// The other four sit beside text that says the same thing, so
				// their alt is redundant (Lighthouse image-redundant-alt).
				// No dimensions for these: the theme sizes them in CSS by one
				// axis, and width/height attributes then distorted them
				// (payment_icon rendered 71x42).
				'securityseal-green.png'   => array( 0, 0, '' ),
				'money_back_guarantee.png' => array( 0, 0, '' ),
				'domain.png'               => array( 0, 0, '' ),
				'payment_icon.png'         => array( 0, 0, '' ),
			);
			$html = preg_replace_callback( '#<img\b[^>]*DomainFolio/assets/images/(Best-Price-icon|securityseal-green|money_back_guarantee|domain|payment_icon)\.png[^>]*>#', function ( $m ) use ( $icons ) {
				$tag  = $m[0];
				$icon = $icons[ $m[1] . '.png' ];
				if ( $icon[0] && false === stripos( $tag, ' width=' ) ) {
					$tag = substr_replace( $tag, ' width="' . $icon[0] . '" height="' . $icon[1] . '"', 4, 0 );
				}
				if ( preg_match( '/\salt\s*=/i', $tag ) ) {
					$tag = preg_replace( '/\salt\s*=\s*("[^"]*"|\'[^\']*\')/i', ' alt="' . $icon[2] . '"', $tag );
				} else {
					$tag = substr_replace( $tag, ' alt="' . $icon[2] . '"', 4, 0 );
				}
				return $tag;
			}, $html );
		}

		// The domain-page banner is a CSS background (and on another host),
		// so the browser found it late: LCP 8.3 s on mobile. Preload it.
		// Not with the redesign: it hides that banner image (modern.css) and the
		// domain page preloads its own hero (db-modern-block.php), so this
		// preload only fetched an unused image from the production host.
		if ( ! preg_match( '#<body[^>]*class="[^"]*\bdb-ui-active\b#', $html ) && false !== strpos( $html, 'banner_bg' ) && preg_match( '#class="banner_bg[^"]*"[^>]*style="background-image:\s*url\([\'"]?(https?://[^\'")\s]+)#', $html, $bg ) ) {
			$pre = '<link rel="preload" as="image" href="' . esc_url( $bg[1] ) . '" fetchpriority="high">';
			$pos = stripos( $html, '</head>' );
			if ( false !== $pos ) {
				$html = substr_replace( $html, $pre . "\n", $pos, 0 );
			}
		}

		// Homepage feature/service cards use <h4> straight under the section
		// <h2> (Lighthouse heading-order); they are third-level headings.
		if ( ! empty( $GLOBALS['db_onpage_ctx']['front'] ) && false !== strpos( $html, '<h4 class="wp-block-heading">' ) ) {
			$html = preg_replace( '#<h4 class="wp-block-heading">([^<]*(?:<(?!/h4)[^<]*)*)</h4>#', '<h3 class="wp-block-heading">$1</h3>', $html );
		}
		// The sidebar "Browse by" grids are layout tables (links only, no
		// header row), announced as data tables (Lighthouse td-has-header).
		$html = str_replace( '<table class="table table-bordered sidebar-table">', '<table class="table table-bordered sidebar-table" role="presentation">', $html );
		// Theme copy on every domain page.
		$html = str_replace( 'Other Domain you might be interested In:', 'Other domains you might be interested in:', $html );

		if ( false !== strpos( $html, '.comwp-content/' ) ) {
			$html = str_replace( '.comwp-content/', '.com/wp-content/', $html );
		}
		if ( ! empty( $GLOBALS['db_onpage_ctx']['payment_cancel'] ) && function_exists( 'db_seo_utility_slugs' ) ) {
			$slugs = db_seo_utility_slugs();
			$html  = str_replace( '<title>DomainBrothers</title>', '<title>' . esc_html( $slugs['payment-cancel'] ) . '</title>', $html );
		}
		return $html;
	}
}

/*
 * Contrast and link fixes from the axe-core WCAG 2.1 AA scan (2026-10-24):
 * body links (#2563eb on #334155 text) were distinguishable by colour alone
 * at 2:1; the theme's green (#67BD3C) with white text is 2.35:1; greys #999,
 * #888 and #777 on white fail 4.5:1; core button blocks rendered the site's
 * link blue on their dark default background (2.32:1).
 */
add_action( 'wp_head', function () {
	echo '<style id="db-a11y-css">'
		. 'main p a:not([class]),.entry-content a:not([class]),.about_cnt p a,.your_Offer p a,.iconBox p a:not([class]){text-decoration:underline;text-underline-offset:2px}'
		. '.your_Offer p a{color:#1d4ed8}'
		. '.domain-detail-form>h3{color:#0b1f05!important}'
		. 'body .cta_box a.cta_cstm_btn{background-color:#2e7d14!important;border-color:#2e7d14!important;color:#fff!important}'
		. '.about_cnt>h2,.db-dd>h2,.thankyou_right>h2{color:#3a7a1c!important}'
		. '.amount{color:#5f6368!important}'
		. '.badge-sold{background-color:#5f5f5f!important}'
		. '.db-plan-schedule th{color:#4b5563!important}'
		. '.wp-block-button__link:not(.has-text-color){color:#fff!important}'
		. 'img[src*="DomainFolio/assets/images/Best-Price-icon"]{height:auto}'
		. '</style>' . "\n";
}, 99 );

/*
 * Old news posts hotlink third-party images over http://. The site's CSP
 * (upgrade-insecure-requests) loads them over https, and several source
 * hosts no longer serve them at all (domainpulse.com: 403/expired cert,
 * dropgrabs.com: offline), so readers saw broken-image boxes. Hide any
 * image that fails to load; registered in <head> so it catches errors that
 * fire before DOMContentLoaded.
 */
add_action( 'wp_head', function () {
	echo "<script>document.addEventListener('error',function(e){var t=e.target;if(t&&t.tagName==='IMG'&&t.closest&&t.closest('.site-main, main, article')){t.style.display='none';var c=t.closest('.wp-caption');if(c){c.style.display='none';}}},true);</script>\n";
}, 2 );

/* ─── 4. Pages with no <h1>, and <img> tags with no alt attribute ─────────── */

if ( ! function_exists( 'db_onpage_fix_h1_and_alt' ) ) {
	/**
	 * Crawl of ~170 sampled pages found two static pages (/domain-transfer/,
	 * /4-character-domains/) whose templates render no <h1> at all, and
	 * theme images (security/ICANN badges, contact icons) with no alt
	 * attribute. db_seo_promote_archive_h1() only covers archives, so this
	 * handles the remaining singular pages: promote a .page-title heading if
	 * the template has one, otherwise add a screen-reader-only <h1> carrying
	 * the real page title (a11y text, not extra keywords). Plain string
	 * work only — no backtracking-prone patterns on page-sized input.
	 */
	function db_onpage_fix_h1_and_alt( $html ) {
		if ( ! is_string( $html ) ) {
			return $html;
		}
		// Not the front page: its hero <h1> is added by a later output buffer,
		// so at this point the page looked h1-less and "Featured Top Domains"
		// was promoted too — two <h1>s on the homepage (tests/qa SEO-home-h1).
		$orig = $html;
		$h    = db_onpage_html_hygiene( $html );
		if ( is_string( $h ) && '' !== $h ) {
			$html = $h;
		}
		// Context captured at template_redirect: templates such as /sold/
		// call query_posts(), so is_singular() is false by flush time.
		$ctx = isset( $GLOBALS['db_onpage_ctx'] ) ? $GLOBALS['db_onpage_ctx'] : array( 'singular' => false, 'title' => '' );
		// Heading/comment checks run on a copy with script bodies blanked,
		// so "<!--" or "<h1" inside a JS string is not read as markup.
		// A page whose content brings its own <h1> (the About and Contact heroes)
		// also gets the theme's <h1 class="entry-title">: two <h1>s. The page's
		// own heading stays the <h1>; the theme title keeps its class and look.
		$mask = db_onpage_mask_scripts( $html );
		if ( substr_count( strtolower( $mask ), '<h1' ) > 1 && preg_match( '#<h1(\s+class="entry-title")>([^<]*)</h1>#i', $mask, $m, PREG_OFFSET_CAPTURE ) && ! db_onpage_in_comment( $mask, $m[0][1] ) ) {
			$html = substr_replace( $html, '<div' . $m[1][0] . '>' . $m[2][0] . '</div>', $m[0][1], strlen( $m[0][0] ) );
		}
		$mask = db_onpage_mask_scripts( $html );
		if ( $ctx['singular'] && ! db_onpage_has_live_h1( $mask ) ) {
			$done = false;
			// Skip commented-out copies: /sold/ keeps its old heading as
			// "<!--<h2 class="page-title">…-->" just above the live one.
			$offset = 0;
			while ( ! $done && preg_match( '#<h2((?:\s+[a-z-]+="[^"]*")*\s+class="[^"]*\bpage-title\b[^"]*"(?:\s+[a-z-]+="[^"]*")*)>([^<]*(?:<(?!/h2)[^<]*)*)</h2>#i', $mask, $m, PREG_OFFSET_CAPTURE, $offset ) ) {
				if ( db_onpage_in_comment( $mask, $m[0][1] ) ) {
					$offset = $m[0][1] + strlen( $m[0][0] );
					continue;
				}
				$html = substr_replace( $html, '<h1' . $m[1][0] . '>' . $m[2][0] . '</h1>', $m[0][1], strlen( $m[0][0] ) );
				$done = true;
			}
			if ( ! $done ) {
				// Templates with no <main> (e.g. /paypal-ipn/) get it straight
				// after <body>.
				$pos = stripos( $mask, '<main' );
				if ( false === $pos ) {
					$pos = stripos( $mask, '<body' );
				}
				$end = false === $pos ? false : strpos( $mask, '>', $pos );
				if ( false !== $end ) {
					$h1   = '<h1 class="screen-reader-text">' . esc_html( $ctx['title'] ) . '</h1>';
					$html = substr_replace( $html, $h1, $end + 1, 0 );
				}
			}
		}
		if ( false !== stripos( $html, '<img' ) ) {
			$html = preg_replace_callback( '/<img\b[^>]*>/i', function ( $m ) {
				$tag = $m[0];
				if ( preg_match( '/\salt\s*=/i', $tag ) ) {
					return $tag;
				}
				$alt = '';
				if ( preg_match( '/\ssrc="([^"]+)"/i', $tag, $s ) ) {
					$base = pathinfo( wp_parse_url( $s[1], PHP_URL_PATH ) ?: '', PATHINFO_FILENAME );
					$alt  = trim( preg_replace( '/[-_]+/', ' ', preg_replace( '/-?\d+x\d+$/', '', $base ) ) );
				}
				return substr_replace( $tag, ' alt="' . esc_attr( $alt ) . '"', 4, 0 );
			}, $html );
		}
		// The theme's footer logo is marked 200x70; the file is 200x54 (Lighthouse image-aspect-ratio).
		if ( is_string( $html ) && false !== strpos( $html, 'logo1.png' ) ) {
			$html = preg_replace( '#(<img\b[^>]*?\bwidth="200"\s+height=")70("[^>]*?/uploads/2016/11/logo1\.png)#i', '${1}54$2', $html );
		}
		// Premium domain deals: the theme's two filter selects have no label (Lighthouse select-name).
		if ( is_string( $html ) && false !== strpos( $html, 'tld_info' ) ) {
			$html = preg_replace( '#<select(?![^>]*\baria-label=)([^>]*\bid="charlen")#', '<select aria-label="Name length"$1', $html );
			$html = preg_replace( '#<select(?![^>]*\baria-label=)([^>]*\bid="tld")#', '<select aria-label="Extension"$1', $html );
		}
		if ( is_string( $html ) ) {
			$html = db_onpage_heading_levels( $html );
		}
		// Never send an empty page: if a rewrite failed (PCRE errors return
		// null), fall back to the original markup.
		return ( is_string( $html ) && '' !== $html ) ? $html : $orig;
	}
}

if ( ! function_exists( 'db_onpage_heading_levels' ) ) {
	/**
	 * Headings that skip a level (an <h4> straight under an <h2>, as in page
	 * content and accordion titles) get an aria-level that follows the outline,
	 * so screen readers (and Lighthouse heading-order) see a proper hierarchy.
	 * The tag, and so its look, stays the same. Siblings keep one level: the
	 * outline is tracked with a stack of (original level, announced level).
	 * Pure function: tested offline in tests/seo/html-hygiene-test.php.
	 */
	function db_onpage_heading_levels( $html ) {
		$body = stripos( $html, '<body' );
		if ( false === $body || false === stripos( $html, '<h', $body ) ) {
			return $html;
		}
		$stack = array();
		// Comments and scripts are passed through untouched.
		$out   = preg_replace_callback( '#<!--.*?-->|<script\b.*?</script>|<h([1-6])\b([^>]*)>#is', function ( $m ) use ( &$stack ) {
			if ( empty( $m[1] ) ) {
				return $m[0];
			}
			$lvl = (int) $m[1];
			if ( preg_match( '#\baria-level\s*=\s*["\']?(\d)#i', $m[2], $al ) ) {
				$lvl = (int) $al[1];
				while ( $stack && $stack[ count( $stack ) - 1 ][0] >= $lvl ) {
					array_pop( $stack );
				}
				$stack[] = array( $lvl, $lvl );
				return $m[0];
			}
			while ( $stack && $stack[ count( $stack ) - 1 ][0] >= $lvl ) {
				array_pop( $stack );
			}
			// The first heading of an outline may be any level; later ones step down by one at most.
			$said    = $stack ? min( $lvl, $stack[ count( $stack ) - 1 ][1] + 1 ) : $lvl;
			$stack[] = array( $lvl, $said );
			return $said === $lvl ? $m[0] : '<h' . $m[1] . $m[2] . ' aria-level="' . $said . '">';
		}, substr( $html, $body ) );
		return is_string( $out ) ? substr( $html, 0, $body ) . $out : $html;
	}
}

// Contact Form 7 fields whose visible text is not tied to them (Domain transfer form).
add_filter( 'wpcf7_form_elements', function ( $form ) {
	$names = array(
		'EPPDomainName'  => 'Domain name',
		'OrderNumber'    => 'Order number',
		'EPPCode'        => 'EPP code',
		'DomainEPPCode'  => 'EPP code',
		'BuyerName'      => 'Buyer name',
		'Buyer_EmailID'  => 'Buyer email',
		'BuyerReceiptNo' => 'Receipt number',
	);
	foreach ( $names as $name => $label ) {
		$form = preg_replace( '#<input\b(?![^>]*\baria-label=)([^>]*\bname="' . preg_quote( $name, '#' ) . '")#', '<input aria-label="' . esc_attr( $label ) . '"$1', $form );
	}
	// Unlock the domain? Yes / No radios.
	$form = preg_replace_callback( '#<input\b(?![^>]*\baria-label=)([^>]*\bname="unlock_domain"[^>]*\bvalue="(Yes|No)")#', function ( $m ) {
		return '<input aria-label="Unlock the domain: ' . $m[2] . '"' . $m[1];
	}, $form );
	// Any other visible field with no label at all gets a name made from its field name
	// (EPPDomainPrice -> "EPP domain price"), so it is never announced as just "edit text".
	$labelled = array();
	if ( preg_match_all( '#<label\b[^>]*\bfor="([^"]+)"#i', $form, $lm ) ) {
		$labelled = array_flip( $lm[1] );
	}
	$form = preg_replace_callback( '#<(input|select|textarea)\b(?![^>]*\b(?:aria-label|aria-labelledby|placeholder)=)(?![^>]*\btype="(?:hidden|submit|button|radio|checkbox)")([^>]*)>#i', function ( $m ) use ( $labelled ) {
		if ( preg_match( '#\bid="([^"]+)"#', $m[2], $id ) && isset( $labelled[ $id[1] ] ) ) {
			return $m[0];
		}
		// Only the theme's own fields (capitalised names such as EPPDomainPrice); standard
		// CF7 fields (your-name, ...) are usually wrapped in a visible <label>, which wins.
		if ( ! preg_match( '#\bname="([A-Z][^"\[]*)#', $m[2], $n ) ) {
			return $m[0];
		}
		$words = trim( preg_replace( '/\s+/', ' ', preg_replace( '/([a-z])([A-Z])|([A-Z])([A-Z][a-z])|[_-]+/', '$1$3 $2$4', $n[1] ) ) );
		$words = preg_replace_callback( '/\b([A-Z][a-z]+)\b/', function ( $w ) {
			return strtolower( $w[1] );
		}, $words );
		$words = ucfirst( $words );
		return '' === $words ? $m[0] : '<' . $m[1] . ' aria-label="' . esc_attr( $words ) . '"' . $m[2] . '>';
	}, $form );
	return $form;
} );

add_action( 'template_redirect', function () {
	if ( is_admin() || is_feed() || is_robots() ) {
		return;
	}
	// Not the front page: its hero <h1> is added by a later output buffer.
	$GLOBALS['db_onpage_ctx'] = array(
		'singular'       => is_singular() && ! is_front_page(),
		'title'          => is_singular() ? get_the_title( get_queried_object_id() ) : '',
		'payment_cancel' => is_page( 'payment-cancel' ),
		'front'          => is_front_page(),
	);
	ob_start( 'db_onpage_fix_h1_and_alt' );
}, 26 );

/* ─── 5. Imported news content: trackers, affiliate links, pasted ids ─────── */

if ( ! function_exists( 'db_onpage_clean_imported_content' ) ) {
	/**
	 * Most news posts were imported from other blogs' RSS feeds (2017–2023)
	 * and carry that source's markup. A full crawl of staging found:
	 *  - Commission Junction and Amazon affiliate tracking pixels/widgets
	 *    (ftjcfx.com, kqzyfj.com, tkqlhce.com, amazon-adsystem.com, …) and
	 *    a Business Wire tracking pixel: third-party trackers on our pages.
	 *    Removed;
	 *  - links through affiliate redirectors: kept, but marked
	 *    rel="sponsored nofollow" as Google requires for paid links;
	 *  - images over http:// (110+ posts). The CSP already upgrades them,
	 *    so this only makes the markup say what the browser does;
	 *  - pasted ids that clash with the theme (id="main", id="content") or
	 *    repeat inside a post (Yahoo Mail "yui_…" / "m_…" ids). Stripped.
	 */
	function db_onpage_clean_imported_content( $content ) {
		if ( ! is_string( $content ) || '' === $content ) {
			return $content;
		}
		$trackers = '(?:[a-z0-9-]+\.)*(?:ftjcfx\.com|kqzyfj\.com|tkqlhce\.com|jdoqocy\.com|dpbolvw\.net|anrdoezrs\.net|lduhtrp\.net|tqlkg\.com|awltovhc\.com|yceml\.net|emjcd\.com|amazon-adsystem\.com|cts\.businesswire\.com)';
		$orig     = $content;
		$content  = preg_replace( '#<iframe\b[^>]*\ssrc=["\'](?:https?:)?//' . $trackers . '[/"\'][^>]*>.*?</iframe>#is', '', $content );
		$content  = preg_replace( '#<img\b[^>]*\ssrc=["\'](?:https?:)?//' . $trackers . '[/"\'][^>]*>#i', '', $content );
		$content  = preg_replace( '#<script\b[^>]*\ssrc=["\'](?:https?:)?//' . $trackers . '[/"\'][^>]*>\s*</script>#i', '', $content );

		$content = preg_replace_callback( '#<a\b[^>]*\shref=["\']https?://(?:[a-z0-9-]+\.)*(?:kqzyfj\.com|tkqlhce\.com|jdoqocy\.com|dpbolvw\.net|anrdoezrs\.net|amzn\.to|amazon\.com/[^"\']*tag=)[^>]*>#i', function ( $m ) {
			return db_onpage_set_rel( $m[0], array( 'sponsored', 'nofollow' ) );
		}, $content );

		// CJ link code fakes the browser status bar (onmouseover="window.status=
		// 'http://www.godaddy.com'") so the affiliate redirect is hidden.
		if ( false !== stripos( $content, 'window.status' ) ) {
			$content = preg_replace( '#\son(?:mouseover|mouseout)\s*=\s*"[^"]*window\.status[^"]*"#i', '', $content );
		}
		$content = preg_replace( '#(<img\b[^>]*\ssrc=["\'])http://#i', '$1https://', $content );

		// Keep an id that the post itself links to (href="#page").
		$content = preg_replace_callback( '#\sid=["\'](main|content|primary|secondary|page|masthead|colophon|yui_[^"\']*|m_\d[^"\']*)["\']#i', function ( $m ) use ( $content ) {
			return ( false !== strpos( $content, 'href="#' . $m[1] . '"' ) || false !== strpos( $content, "href='#" . $m[1] . "'" ) ) ? $m[0] : '';
		}, $content );
		// Any other id repeated inside one post (e.g. two id="article-text"
		// from a pasted source page): keep the first, drop the repeats.
		$seen    = array();
		$content = preg_replace_callback( '#\sid=(["\'])([^"\']+)\1#', function ( $m ) use ( &$seen ) {
			if ( isset( $seen[ $m[2] ] ) ) {
				return '';
			}
			$seen[ $m[2] ] = true;
			return $m[0];
		}, $content );
		return ( is_string( $content ) && '' !== $content ) ? $content : $orig;
	}
}

add_filter( 'the_content', function ( $content ) {
	if ( is_admin() || is_feed() ) {
		return $content;
	}
	return db_onpage_clean_imported_content( $content );
}, 30 );

// Accessibility (axe colour-contrast, 2026-11-14): the About page's eyebrows on
// white sections use the brand lime (#94bf1e, 2.2:1 on white). The page keeps
// the lime on dark sections; on white the eyebrow uses a darker lime (5.8:1).
add_action( 'wp_head', function () {
	if ( is_page( 'about-us' ) ) {
		echo '<style id="db-a11y-about">#dba-about .dba-story-copy>.dba-eyebrow,#dba-about .dba-beyond>.dba-eyebrow{color:#4f6f0f}</style>' . "\n";
	}
	// Breadcrumb links on the About and Contact pages were 23px tall (WCAG 2.2 target size is 24px).
	if ( is_page( array( 'about-us', 'contact-us' ) ) ) {
		echo '<style id="db-a11y-crumbs">.dba-crumbs a,.dbc-crumbs a{display:inline-flex;align-items:center;min-height:24px}</style>' . "\n";
	}
	// Older news posts colour words with inline color:red (#f00 is 3.5:1 on the light quote
	// background); a deeper red keeps the emphasis and reads at 6:1 or better.
	if ( is_singular( 'post' ) ) {
		// Bootstrap's label colours in older market reports are 2.5-3.9:1 with white text.
		echo '<style id="db-a11y-labels">.entry-content .label-success{background:#2e7d32!important}.entry-content .label-danger{background:#c62828!important}.entry-content .label-warning{background:#8a5a00!important}.entry-content .label-info{background:#0b6e8a!important}</style>' . "\n";
		echo '<style id="db-a11y-red">.entry-content [style*="color:red"],.entry-content [style*="color: red"],.entry-content [style*="#ff0000"],.entry-content [style*="#FF0000"]{color:#b00000!important}</style>' . "\n";
	}
}, 99 );

if ( ! function_exists( 'db_onpage_unblock_paste' ) ) {
	/**
	 * Removes the theme's paste, copy and cut blocking on phone fields (inline handlers and the jQuery
	 * event list). Pure: tested offline.
	 *
	 * @param string $html Page HTML.
	 * @return string
	 */
	function db_onpage_unblock_paste( $html ) {
		$html = (string) $html;
		if ( false === stripos( $html, 'paste' ) ) {
			return $html;
		}
		$html = (string) preg_replace( '#\son(?:paste|copy|cut)\s*=\s*"return false;?"#i', '', $html );
		return str_replace( array( '.bind("cut copy paste"', ".bind('cut copy paste'" ), array( '.bind("db-noop-cut-copy-paste"', ".bind('db-noop-cut-copy-paste'" ), $html );
	}
}

/*
 * The theme's footer script blocks pasting into phone fields on pages the plugin draws itself (the
 * offer page), where the later hygiene buffer never sees the final HTML (WCAG 3.3.8; QA check
 * A11Y-offer-paste failed on 9 Dec 2026). One early buffer covers every front-end page.
 */
add_action(
	'template_redirect',
	static function () {
		if ( is_admin() || is_feed() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		ob_start( 'db_onpage_unblock_paste' );
	},
	-498
);
