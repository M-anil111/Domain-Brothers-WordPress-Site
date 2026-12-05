<?php
/**
 * Domain landing sections for the home page and the registration page.
 * Loaded by db-domainreg-block.php.
 *
 * One set of sections, in the site's own design:
 *   search band with extension chips and real "from" prices,
 *   extension price cards, why buy here, premium names, how it works, FAQ.
 *
 * Home page: added through the db_hp_sections filter, only while registration is
 * switched on (autoloaded flag db_dr_on_flag), or for an administrator who opens
 * /?db_home_preview=1. Nothing is advertised before it can be bought.
 * Registration page: shown under the search box when no search has been made.
 *
 * Every number shown is real: prices come from the cached WHMCS price list, the
 * listing count from the published listings. No customer counts, ratings or
 * comparisons with other companies.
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
	 * @param string $context 'home' (adds the search band) or 'page'.
	 * @return string
	 */
	function db_dr_landing_html( $context = 'page' ) {
		$s       = db_dr_settings();
		$pricing = get_transient( 'db_dr_pricing_' . $s['env'] . '_' . (int) $s['currency_id'] );
		if ( ! is_array( $pricing ) ) {
			// Never call WHMCS while rendering a public page; the hourly job refreshes prices.
			$pricing = array();
		}
		$from   = db_dr_from_prices( $pricing, $s['promoted_tlds'], $s['tlds'], 6 );
		$search = db_dr_url();
		$count  = (int) ( wp_count_posts( 'domain' )->publish ?? 0 );
		$svg    = function ( $path ) {
			return '<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $path . '</svg>';
		};
		$h = '<div class="dbl" id="db-domains-landing">';

		// 1. Search band (home only; the registration page already has its search box).
		if ( 'home' === $context ) {
			$lead = $from ? 'Get a ' . esc_html( $from[0]['tld'] ) . ' from ' . esc_html( db_dr_money( $from[0]['price'] ) ) . ( 1 === $from[0]['years'] ? '/yr' : ' for ' . (int) $from[0]['years'] . ' years' ) : 'Register a new domain';
			$h   .= '<section class="dbl-band" aria-labelledby="dbl-s-h"><div class="dbl-in"><p class="dbl-eyebrow">New domains and premium names, one search</p><h2 id="dbl-s-h" class="dbl-band-h">' . $lead . '</h2>'
				. '<form class="dbl-search" method="get" action="' . esc_url( $search ) . '" role="search"><label class="screen-reader-text" for="dbl-q">Type the domain you want</label>'
				. '<input id="dbl-q" name="q" type="search" placeholder="Type the domain you want" autocomplete="off" autocapitalize="none" spellcheck="false" maxlength="120" required><button type="submit">Search domains</button></form>';
			if ( $from ) {
				$h .= '<ul class="dbl-chips" aria-label="Popular extensions">';
				foreach ( $from as $f ) {
					$h .= '<li><span class="dbl-chip-t">' . esc_html( $f['tld'] ) . '</span> ' . esc_html( db_dr_money( $f['price'] ) ) . ( 1 === $f['years'] ? '' : '<small> / ' . (int) $f['years'] . ' yr</small>' ) . '</li>';
				}
				$h .= '</ul>';
			}
			$h .= '</div></section>';
		}

		// 2. Extension price cards.
		if ( $from ) {
			$h .= '<section class="dbl-sec" aria-labelledby="dbl-x-h"><div class="dbl-in"><h2 id="dbl-x-h" class="dbl-h">An extension that fits your brand</h2><p class="dbl-sub">Pick the ending that suits your business. Every price below is the real first-term price, with the renewal price beside it.</p><ul class="dbl-grid dbl-grid--3">';
			foreach ( $from as $f ) {
				$h .= '<li class="dbl-card"><p class="dbl-tld">' . esc_html( $f['tld'] ) . '</p><p class="dbl-price">' . esc_html( db_dr_money( $f['price'] ) ) . '<small>' . ( 1 === $f['years'] ? ' / first year' : ' / first ' . (int) $f['years'] . ' years' ) . '</small></p>'
					. ( null !== $f['renew'] ? '<p class="dbl-renew">Renews at ' . esc_html( db_dr_money( $f['renew'] ) ) . '/yr</p>' : '' )
					. '<a class="dbl-btn" href="' . esc_url( $search ) . '#dbdr-q">Search ' . esc_html( $f['tld'] ) . ' names</a></li>';
			}
			$h .= '</ul></div></section>';
		}

		// 3. Why buy here.
		$why = array(
			array( '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.500"/>', 'New and premium in one search', 'Search once to see names you can register today and established premium names' . ( $count > 0 ? ' from the ' . number_format( $count ) . ' we list' : '' ) . '.', $search, 'Search domains' ),
			array( '<path d="M4 6h16v11H9l-5 4z"/><path d="M8 10h8M8 13h5"/>', 'Brokers when the name is taken', 'If someone already owns the name you want, our brokers contact the owner for you, confidentially.', home_url( '/acquire-premium-domain/' ), 'Acquire a domain' ),
			array( '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M8 3v4M16 3v4"/>', 'Payment plans on premium names', 'Spread the price of a premium name over 3 to 12 months. The name is held for you while you pay.', home_url( '/payment-terms/' ), 'See payment plans' ),
			array( '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 018 0v3"/>', 'Secure checkout and transfers', 'Card payments run through Stripe. Names are registered with an ICANN-accredited registrar, and premium names are transferred step by step.', home_url( '/faqs/' ), 'How it works' ),
		);
		$h  .= '<section class="dbl-sec dbl-sec--tint" aria-labelledby="dbl-w-h"><div class="dbl-in"><h2 id="dbl-w-h" class="dbl-h">Buy your domain with confidence</h2><ul class="dbl-grid dbl-grid--4">';
		foreach ( $why as $w ) {
			$h .= '<li class="dbl-card dbl-card--why"><span class="dbl-ico">' . $svg( $w[0] ) . '</span><h3>' . esc_html( $w[1] ) . '</h3><p>' . esc_html( $w[2] ) . '</p><a href="' . esc_url( $w[3] ) . '">' . esc_html( $w[4] ) . '</a></li>';
		}
		$h .= '</ul></div></section>';

		// 4. Premium names.
		$prem = array(
			array( 'Browse premium domains', 'Short, memorable names with clear prices, filters and Make an offer.', home_url( '/all-domains/' ), 'Browse the marketplace' ),
			array( 'What is a name worth?', 'A broker reads the comparable sales and sends a written price range.', home_url( '/domain-appraisal-services/' ), 'Get an appraisal' ),
		);
		if ( function_exists( 'db_seller_enabled' ) && db_seller_enabled() ) {
			$prem[] = array( 'Sell your domains', 'List names you no longer use. You pay a commission only when a name sells.', home_url( '/sell-your-domains/' ), 'List your domains' );
		}
		$h .= '<section class="dbl-sec" aria-labelledby="dbl-p-h"><div class="dbl-in"><h2 id="dbl-p-h" class="dbl-h">Premium domains for brands and investors</h2><p class="dbl-sub">A premium name is one somebody already registered and is selling. It costs more than a new registration because it is short, memorable or already has a history.</p><ul class="dbl-grid dbl-grid--3">';
		foreach ( $prem as $p ) {
			$h .= '<li class="dbl-card"><h3>' . esc_html( $p[0] ) . '</h3><p>' . esc_html( $p[1] ) . '</p><a class="dbl-btn dbl-btn--ghost" href="' . esc_url( $p[2] ) . '">' . esc_html( $p[3] ) . '</a></li>';
		}
		$h .= '</ul></div></section>';

		// 5. How it works.
		$steps = array(
			array( 'Search', 'Type a name. You see which extensions are free and which premium names match.' ),
			array( 'Add to cart', 'Choose how many years, and add the other extensions that protect your brand.' ),
			array( 'Sign in and confirm', 'Sign in with a code we e-mail you, then enter the owner\'s contact details.' ),
			array( 'Pay and manage', 'Pay by card, Apple Pay or Google Pay. Your names appear in My domains, where you set name servers and renewals.' ),
		);
		$h    .= '<section class="dbl-sec dbl-sec--tint" aria-labelledby="dbl-hw-h"><div class="dbl-in dbl-two"><div><h2 id="dbl-hw-h" class="dbl-h">How registering a domain works</h2><p class="dbl-sub">Four steps, a few minutes.</p></div><ol class="dbl-steps">';
		foreach ( $steps as $i => $st ) {
			$h .= '<li><span class="dbl-n" aria-hidden="true">' . (int) ( $i + 1 ) . '</span><div><h3>' . esc_html( $st[0] ) . '</h3><p>' . esc_html( $st[1] ) . '</p></div></li>';
		}
		$h .= '</ol></div></section>';

		// 6. FAQ.
		$faq = db_dr_landing_faq();
		$h  .= '<section class="dbl-sec" aria-labelledby="dbl-f-h"><div class="dbl-in dbl-narrow"><h2 id="dbl-f-h" class="dbl-h">Domain questions</h2>';
		foreach ( $faq as $f ) {
			$h .= '<details class="dbl-faq"><summary>' . esc_html( $f[0] ) . '</summary><p>' . esc_html( $f[1] ) . '</p></details>';
		}
		$h .= '<p class="dbl-sub">More in our <a href="' . esc_url( home_url( '/faqs/' ) ) . '">FAQs</a> and the <a href="' . esc_url( home_url( '/domain-glossary/' ) ) . '">domain glossary</a>.</p></div></section>';

		return $h . '</div>' . db_dr_landing_css();
	}

	/**
	 * Styles for the landing sections (inline: the home page is served from the page cache).
	 *
	 * @return string
	 */
	function db_dr_landing_css() {
		return '<style id="dbl-css">'
			. '.dbl{--dbl-ink:#0b1f3a;--dbl-lime:#9bd14b;--dbl-line:#e3e6ea;--dbl-mute:#4b5563;color:var(--dbl-ink)}'
			. '.dbl-in{max-width:1320px;margin:0 auto;padding:0 clamp(16px,4vw,40px)}.dbl-narrow{max-width:860px}'
			. '.dbl-sec{padding:clamp(40px,6vw,80px) 0}.dbl-sec--tint{background:#f5f8fb}'
			. '.dbl-h{font-size:clamp(24px,3vw,36px);line-height:1.15;margin:0 0 10px;text-wrap:balance}.dbl-sub{color:var(--dbl-mute);max-width:65ch;margin:0 0 24px}'
			. '.dbl-band{background:var(--dbl-ink);color:#fff;padding:clamp(40px,6vw,72px) 0;text-align:center}'
			. '.dbl-eyebrow{margin:0 0 8px;font-size:13px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--dbl-lime)}'
			. '.dbl-band-h{color:#fff;font-size:clamp(28px,4.500vw,52px);line-height:1.08;margin:0 0 22px;text-wrap:balance}'
			. '.dbl-search{display:flex;gap:8px;max-width:760px;margin:0 auto;background:#fff;border-radius:14px;padding:8px}'
			. '.dbl-search input{flex:1 1 auto;min-width:0;min-height:52px;border:0;padding:0 14px;font-size:18px;border-radius:8px;color:var(--dbl-ink);background:#fff}'
			. '.dbl-search button{min-height:52px;padding:0 24px;border:0;border-radius:10px;background:var(--dbl-lime);color:var(--dbl-ink);font-weight:700;cursor:pointer;white-space:nowrap}'
			. '.dbl-search input:focus-visible,.dbl-search button:focus-visible,.dbl a:focus-visible,.dbl summary:focus-visible{outline:3px solid var(--dbl-lime);outline-offset:2px}'
			. '@media(max-width:560px){.dbl-search{flex-direction:column}}'
			. '.dbl-chips{list-style:none;display:flex;flex-wrap:wrap;justify-content:center;gap:8px;margin:18px 0 0;padding:0;font-size:14px;font-variant-numeric:tabular-nums}'
			. '.dbl-chips li{padding:6px 12px;border-radius:999px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.22)}.dbl-chip-t{font-weight:700;color:var(--dbl-lime)}'
			. '.dbl-grid{list-style:none;margin:0;padding:0;display:grid;gap:16px}.dbl-grid--3{grid-template-columns:repeat(auto-fit,minmax(240px,1fr))}.dbl-grid--4{grid-template-columns:repeat(auto-fit,minmax(230px,1fr))}'
			. '.dbl-card{display:flex;flex-direction:column;gap:8px;padding:22px;border:1px solid var(--dbl-line);border-radius:14px;background:#fff}'
			. '.dbl-card h3{font-size:18px;margin:0}.dbl-card p{margin:0;color:var(--dbl-mute)}.dbl-card>a:last-child{margin-top:auto}'
			. '.dbl-tld{font-size:28px;font-weight:800;color:var(--dbl-ink)!important}.dbl-price{font-size:22px;font-weight:700;color:var(--dbl-ink)!important;font-variant-numeric:tabular-nums}.dbl-price small{font-size:13px;font-weight:500;color:var(--dbl-mute)}.dbl-renew{font-size:13px}'
			. '.dbl a.dbl-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:0 18px;border-radius:10px;background:var(--dbl-ink);color:#fff!important;font-weight:600;text-decoration:none!important}'
			. '.dbl a.dbl-btn--ghost{background:#fff;color:var(--dbl-ink)!important;border:1px solid var(--dbl-ink)}'
			. '.dbl-ico{display:inline-grid;place-items:center;width:52px;height:52px;border-radius:12px;background:#eaf6d8;color:#3d6b00}'
			. '.dbl-card--why a{font-weight:600}'
			. '.dbl-two{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.400fr);gap:32px;align-items:start}@media(max-width:860px){.dbl-two{grid-template-columns:1fr}}'
			. '.dbl-steps{list-style:none;margin:0;padding:0;display:grid;gap:14px}.dbl-steps li{display:flex;gap:14px;align-items:flex-start;padding:16px;border:1px solid var(--dbl-line);border-radius:12px;background:#fff}'
			. '.dbl-steps h3{margin:0 0 2px;font-size:17px}.dbl-steps p{margin:0;color:var(--dbl-mute)}'
			. '.dbl-n{flex:none;display:inline-grid;place-items:center;width:34px;height:34px;border-radius:50%;background:var(--dbl-ink);color:#fff;font-weight:700}'
			// The theme colours headings, paragraphs and inputs; state ours explicitly.
			. '.dbl .dbl-band-h{color:#fff!important}.dbl .dbl-eyebrow{color:var(--dbl-lime)!important}.dbl .dbl-chips li{color:#fff!important}.dbl .dbl-chips small{color:#d5dbe3}'
			. '.dbl .dbl-search input{border:0!important;box-shadow:none!important;background:#fff!important;color:var(--dbl-ink)!important;margin:0}'
			. '.dbl .dbl-search button{background:var(--dbl-lime)!important;color:var(--dbl-ink)!important;margin:0}'
			. '.dbl .dbl-h,.dbl .dbl-card h3,.dbl .dbl-steps h3{color:var(--dbl-ink)!important}'
			. '@media(min-width:900px){.dbl-grid--3{grid-template-columns:repeat(3,minmax(0,1fr))}}'
			. '.dbl-faq{border-bottom:1px solid var(--dbl-line)}.dbl-faq summary{cursor:pointer;padding:16px 4px;font-weight:600;font-size:17px;list-style-position:outside}.dbl-faq p{margin:0 4px 16px;color:var(--dbl-mute);max-width:70ch}'
			. '</style>';
	}
}

// Home page: only while registration is live, or for an administrator's preview.
add_filter(
	'db_hp_sections',
	function ( $html ) {
		$preview = isset( $_GET['db_home_preview'] ) && current_user_can( 'manage_options' ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( '1' !== (string) get_option( 'db_dr_on_flag' ) && ! $preview ) {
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
