<?php
/**
 * Domain landing sections for the home page and the registration page.
 * Loaded by db-domainreg-block.php.
 *
 * One set of sections, in the site's own colours (navy and lime):
 *   hero with the search box, real "from" prices and an example of the results,
 *   a product grid (premium marketplace, new domains, transfer, name generator,
 *   brokers, hosting when it is on), extension prices, a trust strip, the four
 *   steps, and questions.
 *
 * Home page: added through the db_hp_sections filter, only while registration is
 * switched on (autoloaded flag db_dr_on_flag), or for an administrator who opens
 * /?db_home_preview=1. Nothing is advertised before it can be bought.
 * Registration page: shown under the search box when no search has been made.
 *
 * Every number shown is real: prices come from the cached WHMCS price list, the
 * listing count from the published listings. No customer counts, ratings or
 * comparisons with other companies. The hero's results card is an example and
 * shows no prices.
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'db_dr_landing_faq' ) ) {
	/**
	 * Questions and answers shown on the landing sections (also used for FAQ schema,
	 * so the marked-up text is exactly the visible text).
	 *
	 * @return array<int,array{0:string,1:string}>
	 */
	function db_dr_landing_faq() {
		return array(
			array( 'What is the difference between a new domain and a premium domain?', 'A new domain has never been registered, or was released, so you pay only the yearly registration fee. A premium domain is already owned and is being sold, usually because it is short or memorable. You pay the seller\'s price once, then the normal yearly renewal.' ),
			array( 'How long does registration take?', 'Most new registrations complete within a few minutes of payment. We e-mail you when the name is active.' ),
			array( 'What happens when my domain is due for renewal?', 'We e-mail you before the renewal date with a link to pay. You can also turn on automatic renewal payments: we e-mail you at least a day before charging your saved card, and you can turn it off at any time.' ),
			array( 'What is privacy protection?', 'Registries publish the owner\'s contact details in a public directory called WHOIS. Privacy protection replaces your details there, on extensions that allow it.' ),
			array( 'Can I move my domain to another registrar later?', 'Yes. The name is yours. After the first 60 days you can unlock it and get its transfer code from My domains.' ),
			array( 'Which extension should I choose?', 'A .com is the most widely recognised. A country extension such as .ca shows where you operate. Many businesses register several endings of the same name so nobody else can use them.' ),
			array( 'How do I pay?', 'By card, Apple Pay or Google Pay through Stripe. Prices are in US dollars, and any tax is shown before you pay.' ),
		);
	}
}

if ( ! function_exists( 'db_dr_landing_html' ) ) {
	/**
	 * The landing sections.
	 *
	 * @param string $context 'home' (adds the hero) or 'page'.
	 * @return string
	 */
	function db_dr_landing_html( $context = 'page' ) {
		$s       = db_dr_settings();
		$pricing = get_transient( 'db_dr_pricing_' . $s['env'] . '_' . (int) $s['currency_id'] );
		if ( ! is_array( $pricing ) ) {
			// Never call WHMCS while rendering a public page; the hourly job refreshes prices.
			$pricing = array();
		}
		$from    = db_dr_from_prices( $pricing, $s['promoted_tlds'], $s['tlds'], 6 );
		$search  = db_dr_url();
		$count   = (int) ( wp_count_posts( 'domain' )->publish ?? 0 );
		$hosting = '1' === (string) get_option( 'db_dr_hosting_flag' );
		$svg     = function ( $path, $size = 24 ) {
			return '<svg viewBox="0 0 24 24" width="' . (int) $size . '" height="' . (int) $size . '" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $path . '</svg>';
		};
		$arrow   = '<span class="dbl-arr" aria-hidden="true">&rarr;</span>';
		$h       = '<div class="dbl" id="db-domains-landing">';

		// 1. Hero (home only; the registration page already has its search box).
		$top_banner = 'home' === $context && function_exists( 'db_dr_home_banner_html' ) && '' !== db_dr_home_banner_html();
		if ( 'home' === $context && ! $top_banner ) {
			$lead = $from ? 'Get a ' . esc_html( $from[0]['tld'] ) . ' from ' . esc_html( db_dr_money( $from[0]['price'] ) ) . ( 1 === $from[0]['years'] ? '/yr' : ' for ' . (int) $from[0]['years'] . ' years' ) : 'Find the name your business will be known by';
			if ( function_exists( 'db_dr_typeahead_want' ) ) {
				db_dr_typeahead_want( 'dbl-q' );
			}
			$h   .= '<section class="dbl-hero" aria-labelledby="dbl-s-h"><div class="dbl-in dbl-hero-g"><div class="dbl-hero-c">'
				. '<p class="dbl-eyebrow">New domains and premium names, one search</p><h2 id="dbl-s-h" class="dbl-hero-h">' . $lead . '</h2>'
				. '<p class="dbl-hero-p">Search once. See what you can register today, what is for sale as a premium name, and what our brokers can get for you.</p>'
				. '<form class="dbl-search" method="get" action="' . esc_url( $search ) . '" role="search"><label class="screen-reader-text" for="dbl-q">Type the domain you want</label>'
				. '<span class="dbl-search-i">' . $svg( '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.500-3.500"/>', 22 ) . '</span>'
				. '<input id="dbl-q" name="q" type="search" placeholder="Type the domain you want" autocomplete="off" autocapitalize="none" spellcheck="false" maxlength="120" required><button type="submit">Search</button></form>';
			if ( $from ) {
				$h .= '<ul class="dbl-chips" aria-label="Popular extensions">';
				foreach ( $from as $f ) {
					$h .= '<li><span class="dbl-chip-t">' . esc_html( $f['tld'] ) . '</span> ' . esc_html( db_dr_money( $f['price'] ) ) . ( 1 === $f['years'] ? '' : '<small> / ' . (int) $f['years'] . ' yr</small>' ) . '</li>';
				}
				$h .= '</ul>';
			}
			$h .= '<ul class="dbl-quick"><li><a href="' . esc_url( db_dr_url( 'transfer' ) ) . '">Transfer a domain</a></li><li><a href="' . esc_url( db_dr_url( 'namegen' ) ) . '">Name generator</a></li><li><a href="' . esc_url( db_dr_url( 'bulk' ) ) . '">Bulk search</a></li><li><a href="' . esc_url( home_url( '/all-domains/' ) ) . '">Premium domains</a></li></ul>'
				. '</div>'
				// An example of the results, for sighted visitors only: no prices, nothing claimed.
				. '<div class="dbl-mock" aria-hidden="true"><p class="dbl-mock-k">Example search</p><div class="dbl-mock-bar"><span></span>yourbrand</div><ul>'
				. '<li><b>yourbrand.com</b><i class="dbl-pill dbl-pill--prem">Premium</i></li>'
				. '<li><b>yourbrand.ca</b><i class="dbl-pill dbl-pill--ok">Available</i></li>'
				. '<li><b>yourbrand.co</b><i class="dbl-pill dbl-pill--ok">Available</i></li>'
				. '<li><b>yourbrand.io</b><i class="dbl-pill">Taken · ask a broker</i></li>'
				. '</ul></div></div></section>';
		}

		// 2. Everything in one place: product grid.
		$tiles = array(
			array( 'dbl-t--big', '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.500-3.500"/>', 'Domain names', 'Register a new name in minutes. See which extensions are free, with the first-year and renewal price side by side, and add them all in one click.', $search, 'Search domains' ),
			array( 'dbl-t--wide', '<path d="M12 3l2.600 5.600 6.100.700-4.500 4.200 1.200 6-5.400-3-5.400 3 1.200-6L3.300 9.300l6.100-.700z"/>', 'Premium domains', ( $count > 0 ? number_format( $count ) . ' established names for sale. ' : 'Established names for sale. ' ) . 'Buy now, make an offer, or pay over 3 to 12 months.', home_url( '/all-domains/' ), 'Browse the marketplace' ),
			array( '', '<path d="M4 8h13l-3-3M20 16H7l3 3"/>', 'Domain transfer', 'Move names from GoDaddy or any registrar. A transfer adds a year.', db_dr_url( 'transfer' ), 'Start a transfer' ),
			array( '', '<path d="M12 3v3M12 18v3M3 12h3M18 12h3M5.600 5.600l2.100 2.100M16.300 16.300l2.100 2.100M5.600 18.400l2.100-2.100M16.300 7.700l2.100-2.100"/><circle cx="12" cy="12" r="3"/>', 'Business name generator', 'Describe the business in a few words and get names with a free .com.', db_dr_url( 'namegen' ), 'Generate names' ),
			array( '', '<path d="M4 6h16v11H9l-5 4z"/><path d="M8 10h8M8 13h5"/>', 'Brokers for taken names', 'Someone owns the name you want? Our brokers contact the owner for you, confidentially.', home_url( '/acquire-premium-domain/' ), 'Acquire a domain' ),
		);
		if ( $hosting ) {
			$tiles[] = array( '', '<rect x="3" y="4" width="18" height="7" rx="2"/><rect x="3" y="13" width="18" height="7" rx="2"/><path d="M7 7.500h.010M7 16.500h.010"/>', 'Web hosting', 'Hosting for your website and e-mail, in the same order as your domain.', db_dr_url( 'hosting' ), 'See hosting plans' );
		} elseif ( function_exists( 'db_seller_enabled' ) && db_seller_enabled() ) {
			$tiles[] = array( '', '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>', 'Sell your domains', 'List names you no longer use. You pay a commission only when a name sells.', home_url( '/sell-your-domains/' ), 'List your domains' );
		} else {
			$tiles[] = array( '', '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>', 'What is a name worth?', 'A broker reads the comparable sales and sends a written price range.', home_url( '/domain-appraisal-services/' ), 'Get an appraisal' );
		}
		$tiles[] = array( '', '<path d="M4 6h16M4 12h16M4 18h10"/>', 'Bulk domain search', 'Check up to 50 names at once and add every free one.', db_dr_url( 'bulk' ), 'Search in bulk' );
		$tiles[] = array( '', '<circle cx="12" cy="12" r="9"/><path d="M12 8v4l2.500 2.500"/>', 'WHOIS lookup', 'Registrar, dates and status of any domain.', function_exists( 'db_tp_url' ) ? db_tp_url( 'whois-lookup' ) : home_url( '/domain-tools/' ), 'Look up a domain' );
		$h .= '<section class="dbl-sec" aria-labelledby="dbl-w-h"><div class="dbl-in"><p class="dbl-kicker">One place for your name</p><h2 id="dbl-w-h" class="dbl-h">Everything you need to own the right domain</h2><ul class="dbl-bento">';
		foreach ( $tiles as $t ) {
			$h .= '<li class="dbl-t ' . esc_attr( $t[0] ) . '"><span class="dbl-ico">' . $svg( $t[1] ) . '</span><h3>' . esc_html( $t[2] ) . '</h3><p>' . esc_html( $t[3] ) . '</p><a href="' . esc_url( $t[4] ) . '">' . esc_html( $t[5] ) . ' ' . $arrow . '</a></li>';
		}
		$h .= '</ul></div></section>';

		// 3. Extension prices.
		if ( $from ) {
			$h .= '<section class="dbl-sec dbl-sec--tint" aria-labelledby="dbl-x-h"><div class="dbl-in"><div class="dbl-head"><div><p class="dbl-kicker">Clear prices</p><h2 id="dbl-x-h" class="dbl-h">An extension that fits your brand</h2></div><a class="dbl-more" href="' . esc_url( db_dr_url( 'extensions' ) ) . '">All extensions and prices ' . $arrow . '</a></div><ul class="dbl-tlds">';
			foreach ( $from as $f ) {
				$h .= '<li><a href="' . esc_url( $search ) . '#dbdr-q"><span class="dbl-tld">' . esc_html( $f['tld'] ) . '</span><span class="dbl-price">' . esc_html( db_dr_money( $f['price'] ) ) . '<small>' . ( 1 === $f['years'] ? ' first year' : ' first ' . (int) $f['years'] . ' years' ) . '</small></span>'
					. ( null !== $f['renew'] ? '<span class="dbl-renew">Renews at ' . esc_html( db_dr_money( $f['renew'] ) ) . '/yr</span>' : '' )
					. '<span class="screen-reader-text">Search ' . esc_html( $f['tld'] ) . ' names</span></a></li>';
			}
			$h .= '</ul></div></section>';
		}

		// 4. Trust strip (facts about how we work; no counts or ratings).
		$trust = array(
			array( '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 018 0v3"/>', 'Secure payments', 'Card, Apple Pay and Google Pay through Stripe.' ),
			array( '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M8 3v4M16 3v4"/>', 'Payment plans', 'Premium names over 3 to 12 months.' ),
			array( '<path d="M12 21s7-3.500 7-9V6l-7-3-7 3v6c0 5.500 7 9 7 9z"/><path d="M9 12l2 2 4-4"/>', 'Accredited registrar', 'New names are registered with an ICANN-accredited registrar.' ),
			array( '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.500-4 4.500-6 8-6s6.500 2 8 6"/>', 'Real people', 'Brokers and support answer your e-mails.' ),
		);
		$h    .= '<section class="dbl-trust" aria-label="How we work"><div class="dbl-in"><ul>';
		foreach ( $trust as $t ) {
			$h .= '<li><span class="dbl-ico dbl-ico--sm">' . $svg( $t[0], 20 ) . '</span><div><strong>' . esc_html( $t[1] ) . '</strong><span>' . esc_html( $t[2] ) . '</span></div></li>';
		}
		$h .= '</ul></div></section>';

		// 5. How it works.
		$steps = array(
			array( 'Search', 'Type a name. You see which extensions are free and which premium names match.' ),
			array( 'Add to cart', 'Choose how many years, and add the other extensions that protect your brand.' ),
			array( 'Sign in and confirm', 'Sign in with a code we e-mail you, then enter the owner\'s contact details.' ),
			array( 'Pay and manage', 'Pay by card, Apple Pay or Google Pay. Manage name servers and renewals in My domains.' ),
		);
		$h    .= '<section class="dbl-sec" aria-labelledby="dbl-hw-h"><div class="dbl-in"><p class="dbl-kicker">Four steps, a few minutes</p><h2 id="dbl-hw-h" class="dbl-h">How registering a domain works</h2><ol class="dbl-steps">';
		foreach ( $steps as $i => $st ) {
			$h .= '<li><span class="dbl-n" aria-hidden="true">' . (int) ( $i + 1 ) . '</span><h3>' . esc_html( $st[0] ) . '</h3><p>' . esc_html( $st[1] ) . '</p></li>';
		}
		$h .= '</ol></div></section>';

		// 6. FAQ.
		$faq = db_dr_landing_faq();
		$h  .= '<section class="dbl-sec dbl-sec--tint" aria-labelledby="dbl-f-h"><div class="dbl-in dbl-two"><div class="dbl-two-a"><p class="dbl-kicker">Good to know</p><h2 id="dbl-f-h" class="dbl-h">Domain questions</h2>'
			. '<p class="dbl-sub">More in our <a href="' . esc_url( home_url( '/faqs/' ) ) . '">FAQs</a> and the <a href="' . esc_url( home_url( '/domain-glossary/' ) ) . '">domain glossary</a>.</p></div><div>';
		foreach ( $faq as $f ) {
			$h .= '<details class="dbl-faq"><summary>' . esc_html( $f[0] ) . '</summary><p>' . esc_html( $f[1] ) . '</p></details>';
		}
		$h .= '</div></div></section>';

		return $h . '</div>' . db_dr_landing_css();
	}

	/**
	 * Styles for the landing sections (inline: the home page is served from the page cache).
	 *
	 * @return string
	 */
	function db_dr_landing_css() {
		return '<style id="dbl-css">'
			. '.dbl{--dbl-ink:#0b1f3a;--dbl-deep:#071428;--dbl-lime:#9bd14b;--dbl-lime-d:#3d6b00;--dbl-line:#e1e6df;--dbl-mute:#4b5563;--dbl-tint:#f4f7f1;color:var(--dbl-ink)}'
			. '.dbl *{box-sizing:border-box}'
			. '.dbl-in{max-width:1320px;margin:0 auto;padding:0 clamp(16px,4vw,40px)}'
			. '.dbl-sec{padding:clamp(48px,7vw,96px) 0}.dbl-sec--tint{background:var(--dbl-tint)}'
			. '.dbl-kicker{margin:0 0 10px;font-size:13px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--dbl-lime-d)}'
			. '.dbl-h{font-size:clamp(26px,3.400vw,42px);line-height:1.1;letter-spacing:-.02em;font-weight:800;margin:0 0 28px;max-width:22ch;text-wrap:balance}'
			. '.dbl-sub{color:var(--dbl-mute);max-width:60ch;margin:0}'
			. '.dbl-head{display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:12px 24px;margin:0 0 28px}.dbl-head .dbl-h{margin:0}'
			. '.dbl a.dbl-more{font-weight:700;color:var(--dbl-ink);text-decoration:none}.dbl-arr{display:inline-block;transition:transform .2s ease}.dbl a:hover .dbl-arr{transform:translateX(4px)}'
			// Hero.
			. '.dbl-hero{position:relative;overflow:hidden;color:#fff;padding:clamp(48px,7vw,104px) 0;background:radial-gradient(900px 520px at 88% -10%,rgba(155,209,75,.24),transparent 62%),radial-gradient(760px 460px at -5% 115%,rgba(56,132,255,.2),transparent 60%),var(--dbl-deep)}'
			. '.dbl-hero:before{content:"";position:absolute;inset:0;background-image:linear-gradient(rgba(255,255,255,.05) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.05) 1px,transparent 1px);background-size:56px 56px;-webkit-mask-image:radial-gradient(ellipse at 70% 30%,#000 10%,transparent 70%);mask-image:radial-gradient(ellipse at 70% 30%,#000 10%,transparent 70%);pointer-events:none}'
			. '.dbl-hero-g{position:relative;display:grid;grid-template-columns:minmax(0,1.250fr) minmax(0,.750fr);gap:clamp(24px,5vw,72px);align-items:center}'
			. '.dbl-eyebrow{display:inline-block;margin:0 0 18px;padding:6px 12px;border-radius:999px;border:1px solid rgba(155,209,75,.45);background:rgba(155,209,75,.1);font-size:12.500px;font-weight:700;letter-spacing:.06em;text-transform:uppercase}'
			. '.dbl-hero-h{font-size:clamp(34px,5.400vw,68px);line-height:1.02;letter-spacing:-.03em;font-weight:800;margin:0 0 16px;text-wrap:balance}'
			. '.dbl-hero-p{font-size:clamp(16px,1.500vw,19px);line-height:1.55;max-width:52ch;margin:0 0 26px}'
			. '.dbl-search{display:flex;align-items:center;gap:6px;max-width:680px;background:#fff;border-radius:999px;padding:7px 7px 7px 20px;box-shadow:0 20px 50px rgba(0,0,0,.35),0 0 0 6px rgba(255,255,255,.08)}'
			. '.dbl-search-i{display:grid;place-items:center;color:#667085;flex:none}'
			. '.dbl-search input{flex:1 1 auto;min-width:0;min-height:52px;border:0;padding:0 8px;font-size:18px;background:transparent}'
			. '.dbl-search button{min-height:52px;padding:0 28px;border:0;border-radius:999px;font-weight:800;font-size:16px;cursor:pointer;white-space:nowrap;transition:transform .15s ease,filter .15s ease}.dbl-search button:hover{filter:brightness(1.06);transform:translateY(-1px)}'
			. '.dbl-search:focus-within{box-shadow:0 20px 50px rgba(0,0,0,.35),0 0 0 4px var(--dbl-lime)}'
			. '.dbl-search input:focus-visible{outline:0}.dbl-search button:focus-visible,.dbl a:focus-visible,.dbl summary:focus-visible{outline:3px solid var(--dbl-lime);outline-offset:3px}'
			. '.dbl-chips{list-style:none;display:flex;flex-wrap:wrap;gap:8px;margin:20px 0 0;padding:0;font-size:14px;font-variant-numeric:tabular-nums}'
			. '.dbl-chips li{padding:6px 12px;border-radius:999px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.18)}.dbl-chip-t{font-weight:800}'
			. '.dbl-quick{list-style:none;display:flex;flex-wrap:wrap;gap:6px 22px;margin:22px 0 0;padding:0;font-size:15px}.dbl-quick a{font-weight:600;text-decoration:underline;text-decoration-color:rgba(255,255,255,.35);text-underline-offset:4px}.dbl-quick a:hover{text-decoration-color:var(--dbl-lime)}'
			. '.dbl-mock{position:relative;padding:20px;border-radius:22px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.16);-webkit-backdrop-filter:blur(8px);backdrop-filter:blur(8px);box-shadow:0 30px 80px rgba(0,0,0,.35);transform:rotate(1.500deg)}'
			. '.dbl-mock-k{margin:0 0 10px;font-size:11.500px;font-weight:700;letter-spacing:.1em;text-transform:uppercase}'
			. '.dbl-mock-bar{display:flex;align-items:center;gap:10px;padding:12px 14px;border-radius:12px;background:#fff;color:var(--dbl-ink);font-weight:700;margin:0 0 12px}.dbl-mock-bar span{width:14px;height:14px;border-radius:50%;border:2.500px solid #98a2b3;flex:none}'
			. '.dbl-mock ul{list-style:none;margin:0;padding:0;display:grid;gap:8px}.dbl-mock li{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px 14px;border-radius:12px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.1);font-size:15px}.dbl-mock b{font-weight:700}'
			. '.dbl-pill{font-style:normal;font-size:12px;font-weight:700;padding:4px 10px;border-radius:999px;background:rgba(255,255,255,.14);white-space:nowrap}.dbl-pill--ok{background:var(--dbl-lime);color:var(--dbl-deep)}.dbl-pill--prem{background:#f3c94b;color:#3a2a00}'
			. '@media(max-width:960px){.dbl-hero-g{grid-template-columns:1fr}.dbl-mock{display:none}}'
			. '@media(max-width:520px){.dbl-search{border-radius:18px;flex-wrap:wrap;padding:8px}.dbl-search-i{display:none}.dbl-search input{flex-basis:100%;padding:0 10px}.dbl-search button{flex:1 1 100%;border-radius:12px}}'
			// Product grid.
			. '.dbl-bento{list-style:none;margin:0;padding:0;display:grid;gap:16px;grid-template-columns:repeat(4,minmax(0,1fr));grid-auto-rows:1fr}'
			. '.dbl-t{position:relative;display:flex;flex-direction:column;gap:10px;padding:26px;border:1px solid var(--dbl-line);border-radius:22px;background:#fff;transition:transform .2s ease,box-shadow .2s ease,border-color .2s ease}'
			. '.dbl-t:hover{transform:translateY(-3px);box-shadow:0 18px 40px rgba(11,31,58,.1);border-color:#c9d3c2}'
			. '.dbl-t h3{font-size:20px;line-height:1.2;letter-spacing:-.01em;font-weight:800;margin:6px 0 0}.dbl-t p{margin:0;color:var(--dbl-mute);font-size:15.500px;line-height:1.55}'
			. '.dbl-t a{margin-top:auto;padding-top:8px;font-weight:700;color:var(--dbl-ink);text-decoration:none}.dbl-t a:after{content:"";position:absolute;inset:0;border-radius:22px}'
			. '.dbl-t--big{grid-column:span 2;grid-row:span 2;justify-content:flex-end;color:#fff;border-color:transparent;background:radial-gradient(520px 320px at 100% 0,rgba(155,209,75,.3),transparent 60%),var(--dbl-ink);padding:clamp(26px,3vw,40px)}'
			. '.dbl-t--big h3{font-size:clamp(26px,2.800vw,36px);letter-spacing:-.02em}.dbl-t--big p{font-size:17px;max-width:38ch}.dbl-t--big a{margin-top:14px;align-self:flex-start;padding:14px 22px;border-radius:999px;background:var(--dbl-lime)}'
			. '.dbl-t--big .dbl-ico{margin-bottom:auto}'
			. '.dbl-t--wide{grid-column:span 2;border-color:#ead9a0;background:linear-gradient(120deg,#fffaf0,#fff3cf)}.dbl-t--wide h3{font-size:24px}.dbl-t--wide .dbl-ico{background:#f3c94b;color:#3a2a00}'
			. '.dbl-ico{display:inline-grid;place-items:center;width:48px;height:48px;border-radius:14px;background:#eaf6d8;color:var(--dbl-lime-d);flex:none}.dbl-t--big .dbl-ico{background:rgba(155,209,75,.18);color:var(--dbl-lime)}.dbl-ico--sm{width:40px;height:40px;border-radius:12px}'
			. '@media(max-width:1060px){.dbl-bento{grid-template-columns:repeat(2,minmax(0,1fr));grid-auto-rows:auto}}@media(max-width:600px){.dbl-bento{grid-template-columns:1fr}.dbl-t--big,.dbl-t--wide{grid-column:auto;grid-row:auto}}'
			// Extensions.
			. '.dbl-tlds{list-style:none;margin:0;padding:0;display:grid;gap:14px;grid-template-columns:repeat(auto-fit,minmax(190px,1fr))}'
			. '.dbl-tlds a{display:flex;flex-direction:column;gap:4px;padding:22px;border-radius:18px;background:#fff;border:1px solid var(--dbl-line);text-decoration:none;transition:transform .2s ease,box-shadow .2s ease}.dbl-tlds a:hover{transform:translateY(-3px);box-shadow:0 14px 32px rgba(11,31,58,.1)}'
			. '.dbl-tld{font-size:30px;font-weight:800;letter-spacing:-.02em}.dbl-price{font-size:20px;font-weight:700;font-variant-numeric:tabular-nums}.dbl-price small{font-size:13px;font-weight:500;color:var(--dbl-mute)}.dbl-renew{font-size:13px;color:var(--dbl-mute)}'
			// Trust strip.
			. '.dbl-trust{border-top:1px solid var(--dbl-line);border-bottom:1px solid var(--dbl-line);padding:26px 0;background:#fff}.dbl-trust ul{list-style:none;margin:0;padding:0;display:grid;gap:18px 28px;grid-template-columns:repeat(auto-fit,minmax(230px,1fr))}'
			. '.dbl-trust li{display:flex;gap:12px;align-items:center}.dbl-trust strong{display:block;font-size:15.500px}.dbl-trust span{font-size:14px;color:var(--dbl-mute)}.dbl-trust .dbl-ico{color:var(--dbl-lime-d)}'
			// Steps.
			. '.dbl-steps{list-style:none;margin:0;padding:0;display:grid;gap:28px 24px;grid-template-columns:repeat(4,minmax(0,1fr));counter-reset:none}'
			. '.dbl-steps li{position:relative;padding-top:22px;border-top:2px solid var(--dbl-line)}.dbl-steps li:before{content:"";position:absolute;top:-2px;left:0;width:56px;height:2px;background:var(--dbl-lime-d)}'
			. '.dbl-n{display:block;font-size:44px;line-height:1;font-weight:800;letter-spacing:-.03em;color:transparent;-webkit-text-stroke:1.500px var(--dbl-ink);margin:0 0 12px;font-variant-numeric:tabular-nums}'
			. '.dbl-steps h3{margin:0 0 6px;font-size:19px;font-weight:800}.dbl-steps p{margin:0;color:var(--dbl-mute);font-size:15.500px;line-height:1.55}'
			. '@media(max-width:900px){.dbl-steps{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:520px){.dbl-steps{grid-template-columns:1fr}}'
			// FAQ.
			. '.dbl-two{display:grid;grid-template-columns:minmax(0,.800fr) minmax(0,1.200fr);gap:clamp(24px,5vw,72px);align-items:start}.dbl-two-a{position:sticky;top:96px}.dbl-two .dbl-h{margin-bottom:14px}'
			. '@media(max-width:860px){.dbl-two{grid-template-columns:1fr}.dbl-two-a{position:static}}'
			. '.dbl-faq{border:1px solid var(--dbl-line);border-radius:16px;background:#fff;margin:0 0 10px;transition:box-shadow .2s ease}.dbl-faq[open]{box-shadow:0 10px 26px rgba(11,31,58,.07)}'
			. '.dbl-faq summary{cursor:pointer;display:flex;align-items:center;justify-content:space-between;gap:16px;padding:18px 20px;font-weight:700;font-size:17px;list-style:none;border-radius:16px}.dbl-faq summary::-webkit-details-marker{display:none}'
			. '.dbl-faq summary:after{content:"+";flex:none;display:grid;place-items:center;width:28px;height:28px;border-radius:50%;background:var(--dbl-tint);font-size:20px;font-weight:500;line-height:1;transition:transform .2s ease}.dbl-faq[open] summary:after{transform:rotate(45deg)}'
			. '.dbl-faq p{margin:0;padding:0 20px 18px;color:var(--dbl-mute);max-width:68ch;line-height:1.6}'
			// The theme colours headings, paragraphs, links and inputs; state ours explicitly.
			. '.dbl .dbl-hero-h,.dbl .dbl-hero-p,.dbl .dbl-mock-k,.dbl .dbl-mock li,.dbl .dbl-chips li,.dbl .dbl-quick a,.dbl .dbl-t--big h3{color:#fff!important}.dbl .dbl-hero-p,.dbl .dbl-mock-k{color:#d5dce6!important}.dbl .dbl-t--big p{color:#d5dce6!important}'
			. '.dbl .dbl-eyebrow,.dbl .dbl-chip-t{color:var(--dbl-lime)!important}.dbl .dbl-chips small{color:#d5dbe3}'
			. '.dbl .dbl-search input{border:0!important;box-shadow:none!important;background:transparent!important;color:var(--dbl-ink)!important;margin:0}'
			. '.dbl .dbl-search button{background:var(--dbl-lime)!important;color:var(--dbl-deep)!important;margin:0}'
			. '.dbl .dbl-h,.dbl .dbl-t h3,.dbl .dbl-steps h3,.dbl .dbl-tld,.dbl .dbl-price,.dbl .dbl-trust strong,.dbl .dbl-faq summary{color:var(--dbl-ink)!important}'
			. '.dbl .dbl-t--big a{color:var(--dbl-deep)!important}.dbl .dbl-kicker{color:var(--dbl-lime-d)!important}'
			. '.dbl li.dbl-t--big h3{color:#fff!important;font-size:clamp(26px,2.800vw,36px)!important}.dbl li.dbl-t--wide h3{font-size:24px!important}'
			. '.dbl h2.dbl-hero-h{font-size:clamp(34px,5.400vw,68px)!important;line-height:1.02!important;font-weight:800!important}.dbl h2.dbl-h{font-size:clamp(26px,3.400vw,42px)!important;line-height:1.1!important;font-weight:800!important}'
			. '.dbl .dbl-t h3{font-size:20px!important;font-weight:800!important}.dbl .dbl-steps h3{font-size:19px!important}'
			. '@media(prefers-reduced-motion:reduce){.dbl *{transition:none!important}.dbl-mock{transform:none}}'
			. '</style>';
	}
}

// Home page: only while registration is live, or for an administrator's preview.
add_filter(
	'db_hp_sections',
	function ( $html ) {
		if ( ! function_exists( 'db_dr_scope' ) || ! db_dr_scope()['register'] ) {
			return $html;
		}
		return db_dr_landing_html( 'home' ) . $html;
	},
	5
);

// Keep the price list fresh for cached pages (they never call WHMCS themselves).
add_action(
	'db_dr_hourly',
	function () {
		if ( db_dr_is_on() ) {
			db_dr_get_pricing( true );
		}
	},
	5
);

if ( ! function_exists( 'db_dr_home_banner_html' ) ) {
	/**
	 * Top of the home page while registration is on (and in the staging showcase):
	 * a full-width banner with the search, then two equal cards, "New domain names"
	 * and "Premium domain names", and hosting as a third card only when it is on sale.
	 * Empty while registration is off: nothing is advertised before it can be bought.
	 *
	 * @return string
	 */
	function db_dr_home_banner_html() {
		if ( ! function_exists( 'db_dr_scope' ) || empty( db_dr_scope()['register'] ) ) {
			return '';
		}
		$s       = db_dr_settings();
		$pricing = get_transient( 'db_dr_pricing_' . $s['env'] . '_' . (int) $s['currency_id'] );
		$from    = is_array( $pricing ) ? db_dr_from_prices( $pricing, $s['promoted_tlds'], $s['tlds'], 6 ) : array();
		$hosting = ! empty( db_dr_scope()['hosting'] );
		if ( function_exists( 'db_dr_typeahead_want' ) ) {
			db_dr_typeahead_want( 'dbl-q' );
		}
		$chips = '';
		foreach ( (array) $s['promoted_tlds'] as $t ) {
			$chips .= '<li>' . esc_html( $t ) . '</li>';
		}
		$std = $from
			? 'from ' . esc_html( db_dr_money( $from[0]['price'] ) ) . ( 1 === (int) $from[0]['years'] ? ' a year' : ' for ' . (int) $from[0]['years'] . ' years' )
			: 'Prices are shown in search';
		$h  = '<section class="dbb" aria-labelledby="dbb-h"><div class="dbb-in">'
			. '<p class="dbb-eyebrow">Domain names and web hosting</p>'
			. '<h1 id="dbb-h" class="dbb-h1">Find your perfect domain</h1>'
			. '<p class="dbb-lead">Search once to register a new name, buy a premium name we sell, or ask our brokers to approach an owner.</p>'
			. '<form class="dbb-search" method="get" action="' . esc_url( db_dr_url() ) . '" role="search"><label class="screen-reader-text" for="dbl-q">Type the domain you want</label>'
			. '<input id="dbl-q" name="q" type="search" placeholder="Type a name, like yourbrand or yourbrand.com" autocomplete="off" autocapitalize="none" spellcheck="false" maxlength="120" required>'
			. '<button type="submit">Search</button></form>'
			. ( '' !== $chips ? '<ul class="dbb-chips" aria-label="Extensions we sell">' . $chips . '</ul>' : '' )
			. '</div></section>';
		$h .= '<section class="dbb-two" aria-labelledby="dbb-two-h"><h2 id="dbb-two-h" class="screen-reader-text">Two ways to get a domain</h2>'
			. '<article class="dbb-card"><p class="dbb-tag">New domain names</p><h3 class="dbb-card-h">Register a name nobody owns yet</h3>'
			. '<p class="dbb-price">' . $std . '</p>'
			. '<ul><li>The first-year price and the renewal price are shown before you buy</li><li>Register for 1 to 10 years in one checkout</li><li>Add privacy protection to keep your details out of public WHOIS</li><li>Move names you already own from another registrar (a transfer adds a year)</li></ul>'
			. '<a class="dbb-cta" href="' . esc_url( db_dr_url() ) . '">Search new domains</a></article>'
			. '<article class="dbb-card"><p class="dbb-tag dbb-tag--gold">Premium domain names</p><h3 class="dbb-card-h">Established names for sale</h3>'
			. '<p class="dbb-price">Buy now, pay over time, or make an offer</p>'
			. '<ul><li>Buy now at the listed price, or pay over 3 to 12 months</li><li>Make an offer and get a reply by e-mail</li><li>Brokers approach the owner for names that are not listed</li><li>The name is transferred to your account after payment</li></ul>'
			. '<a class="dbb-cta" href="' . esc_url( home_url( '/all-domains/' ) ) . '">Browse premium domains</a></article>';
		if ( $hosting ) {
			$h .= '<article class="dbb-card"><p class="dbb-tag dbb-tag--green">Web hosting</p><h3 class="dbb-card-h">Host your website and e-mail</h3>'
				. '<p class="dbb-price">Plans with a monthly or yearly price</p>'
				. '<ul><li>Add hosting to the same checkout as your domain</li><li>Your website and e-mail managed in one account</li></ul>'
				. '<a class="dbb-cta" href="' . esc_url( db_dr_url( 'hosting' ) ) . '">See hosting plans</a></article>';
		}
		// Sticky search: once the hero search scrolls out of view, a slim copy sits under the header.
		$stick = '<div class="dbb-stick" id="dbb-stick" hidden><form class="dbb-stick-f" method="get" action="' . esc_url( db_dr_url() ) . '" role="search"><label class="screen-reader-text" for="dbb-stick-q">Search domains</label>'
			. '<input id="dbb-stick-q" name="q" type="search" placeholder="Search a domain name" autocomplete="off" autocapitalize="none" spellcheck="false" maxlength="120" required>'
			. '<button type="submit">Search</button></form></div>'
			. '<script>(function(){var bar=document.getElementById("dbb-stick"),form=document.querySelector(".dbb-search");if(!bar||!form||!("IntersectionObserver" in window)){return;}'
			. 'function headerBottom(){var b=0,x=Math.floor(innerWidth/2);[].forEach.call(document.elementsFromPoint(x,1)||[],function(el){if(el===bar||bar.contains(el)){return;}var p=getComputedStyle(el).position;if((p==\'fixed\'||p==\'sticky\')&&el.getBoundingClientRect().bottom>b){b=el.getBoundingClientRect().bottom;}});return b;}'
			. 'new IntersectionObserver(function(e){var show=!e[0].isIntersecting&&e[0].boundingClientRect.top<0;bar.hidden=!show;bar.style.top=show?headerBottom()+"px":"";},{threshold:0}).observe(form);})();</script>';
		return $h . '</section>' . $stick . db_dr_home_banner_css();
	}
}

if ( ! function_exists( 'db_dr_home_banner_css' ) ) {
	/** Styles for the top banner and the two cards (printed with the banner, so cached pages have them). */
	function db_dr_home_banner_css() {
		return '<style id="dbb-css">'
			. '.dbb{background:#0b1f3a;color:#fff;padding:clamp(36px,6vw,72px) 0}'
			. '.dbb-in{max-width:1200px;margin:0 auto;padding:0 16px}'
			. '.dbb .dbb-eyebrow{margin:0 0 12px;color:#9bd14b;font-size:13px;font-weight:800;letter-spacing:.12em;text-transform:uppercase}'
			. 'html body .dbb .dbb-h1{margin:0 0 14px;color:#fff!important;font-size:clamp(36px,5.500vw,64px);line-height:1.02;font-weight:800;letter-spacing:-.025em}'
			. '.dbb .dbb-lead{margin:0;max-width:60ch;color:#d6dee9;font-size:clamp(16px,1.600vw,19px);line-height:1.55}'
			. '.dbb-search{display:flex;gap:8px;max-width:820px;margin:26px 0 0;padding:8px;border-radius:14px;background:#fff;box-shadow:0 24px 60px rgba(0,0,0,.35)}'
			. '.dbb-search input{flex:1 1 auto;min-width:0;min-height:64px;padding:0 18px;border:0;background:transparent;color:#0b1f3a;font-size:20px}'
			. '.dbb-stick{position:fixed;left:0;right:0;top:0;z-index:99995;padding:10px 16px;background:#fff;border-bottom:1px solid #d9dee7;box-shadow:0 8px 24px rgba(11,31,58,.14)}'
			. '.dbb-stick[hidden]{display:none}.dbb-stick-f{display:flex;gap:8px;max-width:1200px;margin:0 auto}'
			. '.dbb-stick-f input{flex:1 1 auto;min-width:0;min-height:46px;padding:0 14px;border:1.5px solid #c9ced6;border-radius:10px;background:#fff;color:#0b1f3a;font-size:16px}'
			. '.dbb-stick-f input:focus-visible{outline:3px solid #9bd14b;outline-offset:1px}'
			. 'html body .dbb-stick-f button{min-height:46px;padding:0 22px;border:0;border-radius:10px;background:#9bd14b!important;color:#0b1f3a!important;font-weight:800;cursor:pointer}'
			. '.dbb-search input:focus-visible{outline:0}.dbb-search:focus-within{box-shadow:0 24px 60px rgba(0,0,0,.35),0 0 0 4px #9bd14b}'
			. 'html body .dbb .dbb-search button{min-height:56px;padding:0 30px;border:0;border-radius:10px;background:#9bd14b!important;color:#0b1f3a!important;font-size:17px;font-weight:800;cursor:pointer}'
			. '.dbb-chips{list-style:none;display:flex;flex-wrap:wrap;gap:8px;margin:18px 0 0;padding:0;font-size:15px;font-weight:700}'
			. '.dbb-chips li{padding:6px 14px;border-radius:999px;background:rgba(255,255,255,.12);color:#fff}'
			. '.dbb-two{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:20px;max-width:1200px;margin:0 auto;padding:clamp(28px,4vw,48px) 16px;background:#fff}'
			. '.dbb-card{display:flex;flex-direction:column;gap:12px;padding:30px;border:1px solid #d9dee7;border-radius:18px;background:#fff;color:#0b1f3a}'
			. '.dbb-tag{margin:0;display:inline-block;align-self:flex-start;padding:5px 12px;border-radius:6px;background:#d9f5c9;color:#24420b;font-size:12px;font-weight:800;letter-spacing:.08em;text-transform:uppercase}'
			. '.dbb-tag--gold{background:#fdecb0;color:#4a3500}.dbb-tag--green{background:#c9f3e4;color:#064e3b}'
			. 'html body .dbb-card .dbb-card-h{margin:0;color:#0b1f3a!important;font-size:clamp(22px,2.400vw,28px);line-height:1.2;font-weight:800}'
			. '.dbb-card .dbb-price{margin:0;color:#0b1f3a;font-size:18px;font-weight:800}'
			. '.dbb-card ul{margin:0;padding-left:20px;display:grid;gap:8px;color:#374151;line-height:1.5}'
			. 'html body .dbb-card a.dbb-cta{margin-top:auto;display:inline-flex;align-items:center;justify-content:center;align-self:flex-start;min-height:52px;padding:0 24px;border-radius:10px;background:#0b1f3a!important;color:#fff!important;font-weight:700;text-decoration:none!important}'
			. '@media(prefers-reduced-motion:reduce){.dbb-search{transition:none}}'
			. '</style>';
	}
}
