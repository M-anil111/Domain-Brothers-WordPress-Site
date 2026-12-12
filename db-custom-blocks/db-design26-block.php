<?php
/**
 * Design 2026: the approved redesign, applied site-wide as the last style layer.
 *
 * One typeface for headings (Manrope, bundled), domain names in a monospace face
 * (JetBrains Mono, bundled), one heading scale for every hero, 24px cards, and
 * calm hover and press feedback. Body text stays on the device's system font, so
 * only two small font files are added (about 46 KB together).
 *
 * On staging it is on unless the option db_design26 is "0". On production it stays
 * off until the option db_design26 is set to "1".
 *
 * @package DomainBrothers
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'db_d26_on' ) ) {
	/**
	 * Whether the 2026 design layer is active for this site.
	 *
	 * @return bool
	 */
	function db_d26_on() {
		$opt = (string) get_option( 'db_design26', '' );
		if ( '0' === $opt ) {
			return false;
		}
		return '1' === $opt || ( function_exists( 'db_is_staging_host' ) && db_is_staging_host() );
	}

	/**
	 * The stylesheet.
	 *
	 * @return string
	 */
	function db_d26_css() {
		$f = esc_url( plugins_url( 'assets/fonts/', __FILE__ ) );
		// :not(#d26) lifts these rules above every earlier layer without naming each one.
		$h = 'html body:not(#d26)';
		$n = ':not(.fa):not([class^="fa-"]):not([class*=" fa-"])';
		$ph = esc_url( plugins_url( 'assets/photos/', __FILE__ ) );
		return "@font-face{font-family:Manrope;font-style:normal;font-weight:500 800;font-display:swap;src:url({$f}manrope-var-latin.woff2) format('woff2')}"
			. "@font-face{font-family:'JetBrains Mono';font-style:normal;font-weight:500;font-display:swap;src:url({$f}jetbrainsmono-500-latin.woff2) format('woff2')}"
			. ":root{--r-max:1320px;--d26-max:1320px;--d26-display:Manrope,var(--r-font);--d26-mono:'JetBrains Mono',ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;--d26-lime:#a6d93b;--d26-ease:cubic-bezier(.2,.7,.2,1);--r-r-card:24px}"
			// Headings: one face, one scale.
			. "{$h} :is(h1,h2,h3,h4){$n}{font-family:var(--d26-display)!important;letter-spacing:-.022em;text-wrap:balance}"
			. "{$h} :is(h1,h2){$n}{font-weight:800;line-height:1.08}"
			. "{$h} :is(h3,h4){$n}{font-weight:700;letter-spacing:-.012em;line-height:1.25}"
			. "{$h} h1{$n}{font-size:clamp(32px,4vw,54px)!important;line-height:1.05!important;letter-spacing:-.03em!important}"
			. "{$h} #content h2{$n}{font-size:clamp(26px,3.4vw,40px)}"
			. "{$h} :is(.db-hp-eyebrow,.eyebrow,.dbb-eyebrow,.dbs2-eyebrow,.dbhc-eyebrow){letter-spacing:.12em}"
			// Reading size on tablets and up.
			. "@media (min-width:600px){{$h}{font-size:17px}}"
			// Domain names read as names.
			. "{$h} :is(.dbrw-name,.dbfx-name,.dbdr-name,.db-dn,.dbpf-table th a,.dbx-name){font-family:var(--d26-mono)!important;letter-spacing:-.02em;font-weight:500}"
			// Cards: one radius, one lift.
			. "{$h} :is(.dbkb-cat,.db-an-hit,.dbhc-tile,.dbl-t,.dbwy-c,.dba-svc,.dblp-card,.dba-step,.dbc-help-card,.dba-founder,.dbs-card,.dbs-start-card,.serviceBox,.iconBox,.db-aud-col,.dbfx-side,.dbx-tr-form,.dbx-tr-side,.dbc-card,.dbc-direct,.dblp-form,.dbf-topics,.dbhc-card,.dbhc-link,.dbkb-help,.dbdr-card){border-radius:24px}"
			. "@media (hover:hover) and (prefers-reduced-motion:no-preference){{$h} :is(.dbkb-cat,.db-an-hit,.dbhc-tile,.dbl-t,.dbwy-c,.dba-svc,.dblp-card,.dbs-card,.dbs-start-card,.dbhc-card,.dbhc-link){transition:transform .45s var(--d26-ease),box-shadow .45s var(--d26-ease)}"
			. "{$h} :is(.dbkb-cat,.db-an-hit,.dbhc-tile,.dbl-t,.dbwy-c,.dba-svc,.dblp-card,.dbs-card,.dbs-start-card,.dbhc-card,.dbhc-link):hover{transform:translateY(-5px);box-shadow:0 28px 48px -30px rgba(10,22,40,.4)}}"
			// Home hero: photo ground, pill search, strip of names.
			. "{$h} .dbb{position:relative;isolation:isolate;overflow:hidden;padding-bottom:0;background:linear-gradient(180deg,rgba(10,22,40,.62) 0%,rgba(10,22,40,.35) 45%,#0a1628 100%),url({$ph}hub-640.webp) center/cover #0a1628}"
			. "@media (min-width:700px){{$h} .dbb{background-image:linear-gradient(180deg,rgba(10,22,40,.62) 0%,rgba(10,22,40,.35) 45%,#0a1628 100%),url({$ph}hub.webp)}}"
			. "{$h} .dbb .dbb-in{padding-bottom:clamp(28px,5vw,56px)}"
			. "{$h} .dbb .dbb-search{border-radius:999px;padding:6px}{$h} .dbb .dbb-search input{font-family:var(--d26-mono)!important;font-size:18px;min-height:56px;border-radius:999px}{$h} .dbb .dbb-search button{border-radius:999px!important}"
			. "{$h} .dbb .dbb-chips li{font-family:var(--d26-mono)!important;font-weight:500}"
			. ".d26-tick{border-top:1px solid rgba(255,255,255,.14);overflow:hidden}.d26-tick>div{display:flex;gap:40px;width:max-content;padding:16px 0;animation:d26tick 60s linear infinite}"
			. ".d26-tick span{font:500 14px/1 var(--d26-mono);color:#b8c3d9;white-space:nowrap}.d26-tick b{font-weight:500;color:#fff}.d26-tick u{text-decoration:none;color:var(--d26-lime)}"
			. "@keyframes d26tick{to{transform:translateX(-50%)}}@media (prefers-reduced-motion:reduce){.d26-tick>div{animation:none}}"
			// Domain names on list and account pages.
			. "{$h} :is(.db-hh-name,.db-dd-name,.dbx-row-name,.dbx-n,.db-domain-name,.dbpf-table th[scope=row] a,.d26-exts li){font-family:var(--d26-mono)!important;letter-spacing:-.02em}"
			// Register page steps: one column on phones (they were squeezed into two narrow columns).
			. "@media (max-width:760px){{$h} .dbl-steps{grid-template-columns:1fr!important;grid-auto-flow:row!important;grid-auto-columns:auto!important;gap:22px!important}}"
			// Hero text on every template: one lead size, one eyebrow style, one title weight.
			. "{$h} :is(.dbs2-hero-t,.dbhc-hero,.dba-hero-copy,.dbc-hero-copy,.dbs-hero-copy,.dbf-hero-text,.dbx-tr-hero,.dbl-head) :is(p.lead,.dbs2-lead,.dba-lead,.dbc-lead,.dbs-lead,.dbf-lead,.dbx-tr-lead,.dbl-lead,.dbhc-lead){font-size:clamp(16px,1.9vw,19px);line-height:1.6}"
			. "{$h} :is(.dbs2-hero-t,.dbhc-hero,.dba-hero-copy,.dbc-hero-copy,.dbs-hero-copy,.dbf-hero-text,.dbx-tr-hero,.dbl-head) :is(.eyebrow,[class*=eyebrow],[class*=kicker]){font-size:12px;font-weight:700;letter-spacing:.12em;text-transform:uppercase}"
			// Phones: leave room under the page so the Help button never sits on the last line.
			. "@media (max-width:700px){{$h} .site-footer{padding-bottom:72px}{$h} :is(.dbdr,.dbl,.d26) :is(h1,h2){overflow-wrap:anywhere}}"
			// One hero shape on every template: a rounded card in the shared 1320px container, not full-bleed.
			. "{$h} :is(.dba-hero.dba-bleed,.dbc-hero.dbc-bleed,.dbs-hero.dbs-full,.dbf-hero,.dbhc-hero,.dbx-tr-hero,.dbs2-hero):not(.dbs2-hero--photo){position:relative!important;left:auto!important;right:auto!important;width:auto!important;max-width:var(--d26-max)!important;margin:clamp(12px,2vw,24px) auto!important;border-radius:28px!important;padding:clamp(40px,6vw,72px) clamp(20px,4vw,56px)!important;box-sizing:border-box}"
			. "{$h} :is(.dba-hero.dba-bleed,.dbc-hero.dbc-bleed,.dbs-hero.dbs-full,.dbf-hero):not(.dbs2-hero--photo){background:linear-gradient(180deg,#eef4ff 0%,#f7fbff 100%)!important}"
			// Buttons: a small press.
			. "@media (prefers-reduced-motion:no-preference){{$h} :is(.db-act-buy,.db-act-offer,.dblp-btn,.db-aud-btn,.dbp-btn,.dba-btn,.dbs-btn,.dbhc-btn,.dblk-cta,.dbkb-btn,.dbf-btn,.dbdr-btn,.dbrw-ask):active{transform:scale(.97)}}"
			// Cards ease in as they enter the screen. Only small blocks: one taller than the screen never
			// finishes entering and would stay faded.
			. "@supports (animation-timeline:view()){@media (prefers-reduced-motion:no-preference){{$h} #content :is(.dbhc-card,.dbhc-tile,.dbl-t,.dbkb-cat,.dbwy-c,.dba-svc,.dblp-card,.dbs-card,.dba-step){animation:d26rise linear both;animation-timeline:view();animation-range:entry 0% entry 60%}@keyframes d26rise{from{opacity:.4;transform:translateY(22px)}to{opacity:1;transform:none}}}}";
	}
}

if ( ! function_exists( 'db_d26_ticker_html' ) ) {
	/**
	 * A slow strip of real names for sale under the home hero (from the listing index: real names,
	 * real prices). Decorative duplicate of what the page lists further down, so it is hidden from
	 * assistive technology and stops for reduced motion.
	 *
	 * @return string
	 */
	function db_d26_ticker_html() {
		if ( ! db_d26_on() || ! function_exists( 'db_domain_index' ) ) {
			return '';
		}
		$rows = array();
		foreach ( (array) db_domain_index() as $r ) {
			$name  = strtolower( trim( (string) ( $r['n'] ?? '' ) ) );
			$price = (float) ( $r['p'] ?? 0 );
			if ( $price >= 500 && $price <= 50000 && preg_match( '/^([a-z0-9][a-z0-9\-]{0,13})(\.[a-z0-9\-]{2,12})$/', $name, $m ) ) {
				$rows[] = array( $m[1], $m[2], $price );
			}
		}
		if ( count( $rows ) < 6 ) {
			return '';
		}
		usort( $rows, function ( $a, $b ) {
			return ( strlen( $a[0] ) <=> strlen( $b[0] ) ) ?: strcmp( $a[0] . $a[1], $b[0] . $b[1] );
		} );
		$rows = array_slice( $rows, 0, 12 );
		$one  = '';
		foreach ( $rows as $r ) {
			$one .= '<span><b>' . esc_html( $r[0] ) . '</b><u>' . esc_html( $r[1] ) . '</u> $' . esc_html( number_format( $r[2] ) ) . '</span>';
		}
		return '<div class="d26-tick" aria-hidden="true"><div>' . $one . $one . '</div></div>';
	}
}

if ( ! function_exists( 'db_d26_steps_html' ) ) {
	/**
	 * Numbered steps: the first three make the name yours, the rest are optional extras.
	 *
	 * @param array<int,array{0:string,1:string,2?:string,3?:string,4?:bool}> $steps title, text, link label, link, optional.
	 * @return string
	 */
	function db_d26_steps_html( array $steps ) {
		$h = '<ol class="d26-steps">';
		foreach ( $steps as $st ) {
			$opt = ! empty( $st[4] );
			$h  .= '<li class="d26-step' . ( $opt ? ' is-opt' : '' ) . '">' . ( $opt ? '<small>Optional</small>' : '' ) . '<h3>' . esc_html( $st[0] ) . '</h3><p>' . esc_html( $st[1] ) . '</p>'
				. ( ! empty( $st[3] ) ? '<a href="' . esc_url( $st[3] ) . '">' . esc_html( $st[2] ) . ' <span aria-hidden="true">&rarr;</span></a>' : '' ) . '</li>';
		}
		return $h . '</ol>';
	}

	/**
	 * Shared styles for the sections below (printed once per page).
	 *
	 * @return string
	 */
	function db_d26_sections_css() {
		static $done = false;
		if ( $done ) {
			return '';
		}
		$done = true;
		return '<style id="db-d26-sec">'
			. '.d26{max-width:1240px;margin:0 auto;padding:clamp(40px,7vw,88px) clamp(16px,4vw,32px);box-sizing:border-box}.d26 *{box-sizing:border-box}'
			. '.d26 .d26-eyebrow{margin:0 0 10px!important;font-size:12px!important;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:#2e7d14!important;line-height:1.2}'
			. '.d26 h2{margin:0 0 12px}.d26-lead{margin:0 0 28px;max-width:58ch;color:#4b5563;font-size:clamp(16px,2vw,19px)}'
			. '.d26-steps{list-style:none;margin:0;padding:0;display:grid;gap:14px;counter-reset:d26}'
			. '.d26-step{counter-increment:d26;display:grid;grid-template-columns:44px 1fr;column-gap:16px;row-gap:4px;padding:22px;border-radius:24px;background:#fff;box-shadow:0 1px 2px rgba(10,22,40,.05),0 8px 24px rgba(10,22,40,.06);min-width:0}'
			. '.d26 .d26-step>*{grid-column:2;margin:0!important}.d26 .d26-step h3{font-size:19px!important;align-self:center}.d26-step::before{content:counter(d26);grid-column:1;grid-row:1 / span 4;width:44px;height:44px;border-radius:50%;display:grid;place-items:center;background:#0a1628;color:#a6d93b;font:800 16px/1 var(--d26-display,inherit)}'
			. '.d26-step.is-opt::before{background:#a6d93b;color:#0a1628}.d26-step small{font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#64748b}'
			. '.d26 .d26-step p{color:#4b5563!important;font-size:15px!important}.d26-step a{font-weight:600;font-size:14px;color:#256510;text-decoration:none}.d26-step a:hover{text-decoration:underline}'
			. '.d26-bento{display:grid;gap:14px;margin:0 0 clamp(32px,5vw,56px)}'
			. '.d26-tile{position:relative;isolation:isolate;overflow:hidden;display:grid;align-content:end;gap:8px;min-height:230px;padding:26px;border-radius:24px;background:#f1f5f9;color:#0a1628!important;text-decoration:none!important;min-width:0;transition:transform .45s cubic-bezier(.2,.7,.2,1),box-shadow .45s cubic-bezier(.2,.7,.2,1)}'
			. '.d26-tile:hover{transform:translateY(-5px);box-shadow:0 28px 48px -30px rgba(10,22,40,.45)}'
			. '.d26-tile strong{font:700 20px/1.25 var(--d26-display,inherit);letter-spacing:-.012em}.d26-tile span{font-size:15px;color:#4b5563;max-width:44ch}.d26-tile em{font-style:normal;font-weight:600;font-size:14px;margin-top:4px}'
			. '.d26-tile b{justify-self:start;font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;padding:6px 9px;border-radius:6px;background:rgba(10,22,40,.07)}'
			. '.d26-tile.is-photo{min-height:300px;color:#fff!important}.d26-tile.is-photo img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;z-index:-2;transition:transform 1.2s cubic-bezier(.2,.7,.2,1)}.d26-tile.is-photo:hover img{transform:scale(1.05)}'
			. '.d26-tile.is-photo::after{content:"";position:absolute;inset:0;z-index:-1;background:linear-gradient(180deg,rgba(10,22,40,.05) 20%,rgba(10,22,40,.9) 100%)}.d26 .d26-tile.is-photo span{color:#dfe6f3!important}.d26 .d26-tile.is-photo strong,.d26 .d26-tile.is-dark strong{color:#fff!important}.d26-tile.is-photo em{color:#a6d93b}.d26-tile.is-photo b{background:rgba(255,255,255,.16);color:#a6d93b}'
			. '.d26-tile.is-dark{background:#0a1628;color:#fff!important}.d26 .d26-tile.is-dark span{color:#b8c3d9!important}.d26-tile.is-dark em{color:#a6d93b}.d26-tile.is-dark b{background:rgba(255,255,255,.12);color:#a6d93b}'
			. '.d26-protect{border-radius:28px;background:#0a1628;color:#fff;padding:clamp(24px,4vw,44px);display:grid;gap:20px;margin:0 0 14px}'
			. 'html body .d26 .d26-protect h2{color:#fff!important;margin:0 0 10px!important}html body .d26 .d26-protect p:not(.d26-eyebrow){margin:0!important;color:#c7d1e3!important;max-width:60ch}html body .d26 .d26-protect .d26-eyebrow{color:#a6d93b!important}'
			. '.d26-exts{display:flex;flex-wrap:wrap;gap:8px;margin:0;padding:0;list-style:none}.d26 .d26-exts li{color:#fff!important;margin:0!important;font:500 16px/1 var(--d26-mono,monospace)!important;padding:11px 14px;border-radius:999px;background:rgba(255,255,255,.08);box-shadow:inset 0 0 0 1px rgba(255,255,255,.16)}.d26-exts u{text-decoration:none;color:#a6d93b}'
			. '.d26-btn{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:0 24px;border-radius:999px;background:#a6d93b;color:#0a1628!important;font-weight:700!important;font-size:16px!important;text-transform:none!important;letter-spacing:0!important;text-decoration:none!important;border:0!important;cursor:pointer;justify-self:start}.d26-btn:hover{background:#b6e455}.d26 .d26-btn.is-navy{background:#0a1628!important;color:#fff!important;border-radius:999px!important}.d26 .d26-btn{background:#a6d93b!important;border-radius:999px!important}'
			. '.d26-find{border-radius:28px;background:#f1f5f9;padding:clamp(24px,4vw,44px);display:grid;gap:18px;align-items:center;margin:0 0 clamp(32px,5vw,56px)}.d26 .d26-find h2{margin:0 0 8px!important}.d26 .d26-find p:not(.d26-eyebrow){margin:0!important;color:#4b5563!important}'
			. '.d26-form{display:flex;gap:8px;background:#fff;border-radius:999px;padding:6px;box-shadow:inset 0 0 0 1.5px #dfe5ee;min-width:0}.d26-form input{flex:1;min-width:0;width:0;border:0!important;background:transparent!important;box-shadow:none!important;height:48px!important;padding:0 16px!important;font:500 16px/1 var(--d26-mono,monospace)!important;color:#0a1628}.d26-form input:focus{outline:0}.d26-form:focus-within{box-shadow:inset 0 0 0 2px #2e7d14}'
			. '@media (min-width:600px){.d26-steps{grid-template-columns:repeat(2,1fr)}.d26-bento{grid-template-columns:repeat(2,1fr)}.d26-bento .d26-tile:last-child:nth-child(odd){grid-column:1 / -1}.d26-find{grid-template-columns:1fr 1fr}}'
			. '@media (min-width:1000px){.d26-steps{grid-template-columns:repeat(3,1fr)}.d26-bento{grid-template-columns:repeat(6,1fr)}.d26-bento .d26-tile{grid-column:span 2}.d26-bento .d26-tile:last-child:nth-child(odd){grid-column:span 2}.d26-bento .d26-tile.is-half{grid-column:span 3}}'
			. '@media (prefers-reduced-motion:reduce){.d26-tile,.d26-tile img{transition:none}}'
			. '</style>';
	}

	/**
	 * Home page: services with photos, then the journey from search to launch.
	 *
	 * @return string
	 */
	function db_d26_services_html() {
		if ( ! db_d26_on() ) {
			return '';
		}
		$img   = plugins_url( 'assets/photos/', __FILE__ );
		$tile  = function ( $tag, $title, $text, $cta, $url, $class = '', $photo = '', $alt = '' ) use ( $img ) {
			return '<a class="d26-tile ' . esc_attr( $class ) . ( '' !== $photo ? ' is-photo' : '' ) . '" href="' . esc_url( $url ) . '">'
				. ( '' !== $photo ? '<img src="' . esc_url( $img . $photo ) . '" alt="' . esc_attr( $alt ) . '" width="640" height="427" loading="lazy" decoding="async">' : '' )
				. '<b>' . esc_html( $tag ) . '</b><strong>' . esc_html( $title ) . '</strong><span>' . esc_html( $text ) . '</span><em>' . esc_html( $cta ) . ' <span aria-hidden="true" style="color:inherit">&rarr;</span></em></a>';
		};
		$ssl   = function_exists( 'db_hc_visible' ) && db_hc_visible();
		$find  = function_exists( 'db_dr_url' ) ? db_dr_url() : home_url( '/register-a-domain/' );
		$h     = db_d26_sections_css() . '<section class="d26" aria-labelledby="d26-sv-h"><p class="d26-eyebrow">After the name</p><h2 id="d26-sv-h">One team, from the name to the launch</h2>'
			. '<p class="d26-lead">The same people who sell you the name can secure it, design the site and build the app.</p><div class="d26-bento">'
			. $tile( 'Website design', 'A website built for your name', 'Design, build and launch, from a one-page site to a full shop.', 'See website design', home_url( '/website-design-development/' ), 'is-half', 'shared-640.webp', 'Laptop showing an online shop design' )
			. $tile( 'Mobile apps', 'iPhone and Android apps', 'Planned, designed and built by our studio.', 'See app development', home_url( '/mobile-app-development-services/' ), 'is-half is-dark' )
			. ( $ssl ? $tile( 'SSL certificates', 'The padlock on day one', 'Certificates for one site, many sites or a whole business.', 'Compare certificates', home_url( '/ssl-certificates/' ), '', 'ssl-640.webp', 'Network cables in a server rack' ) : '' )
			. $tile( 'Marketing', 'Social media and search', 'Get the new name found and followed.', 'See marketing', home_url( '/digital-marketing-services/' ) )
			. $tile( 'All services', 'Not sure what you need?', 'Tell us about the project and we will point you the right way.', 'Ask for advice', function_exists( 'db_rf_link' ) ? home_url( '/request/' ) : home_url( '/contact-us/' ) )
			. '</div><p class="d26-eyebrow">How it works</p><h2>From search to launch</h2><p class="d26-lead">Three steps make the name yours. The rest is there when you want it.</p>';
		$steps = array(
			array( 'Find the name', 'Search new and premium names together.', 'Search names', $find ),
			array( 'Buy it your way', 'Pay in full, monthly, or by offer on premium names.', 'Browse premium names', home_url( '/all-domains/' ) ),
			array( 'We transfer, you own it', 'The name sits in your account, with an e-mail at every stage.', 'How transfers work', home_url( '/domain-transfer/' ) ),
			array( 'Protect the name', $ssl ? 'Add the other extensions and an SSL certificate.' : 'Add the other extensions so nobody else can.', 'Search extensions', $find, true ),
			array( 'Build on it', 'Website design, a mobile app, a logo.', 'Our services', home_url( '/our-services/' ), true ),
			array( 'Grow it', 'Marketing, more names, and one account for all of it.', 'See marketing', home_url( '/digital-marketing-services/' ), true ),
		);
		return $h . db_d26_steps_html( $steps ) . '</section>';
	}

	/**
	 * Premium domain page: own the name on other extensions, search new names, what happens next.
	 * No availability is claimed here; the button opens the live search for this name.
	 *
	 * @param string $name Listed domain, e.g. fatality.ca.
	 * @return string
	 */
	function db_d26_domain_extras( $name ) {
		if ( ! db_d26_on() || ! function_exists( 'db_dr_url' ) || ! ( ( function_exists( 'db_dr_showcase' ) && db_dr_showcase() ) || ( function_exists( 'db_dr_is_on' ) && db_dr_is_on() ) ) ) {
			return '';
		}
		$name = strtolower( trim( (string) $name ) );
		$dot  = strpos( $name, '.' );
		if ( false === $dot || $dot < 1 ) {
			return '';
		}
		$sld  = substr( $name, 0, $dot );
		$own  = substr( $name, $dot );
		if ( ! preg_match( '/^[a-z0-9-]{1,63}$/', $sld ) ) {
			return '';
		}
		$exts = array_slice( array_values( array_diff( array( '.com', '.net', '.org', '.io', '.co', '.ca' ), array( $own ) ) ), 0, 5 );
		$find = db_dr_url();
		$go   = add_query_arg( 'q', rawurlencode( $sld ), $find );
		$ssl  = function_exists( 'db_hc_visible' ) && db_hc_visible();
		$h    = db_d26_sections_css() . '<div class="d26"><section class="d26-protect" aria-labelledby="d26-pr-h"><div><p class="d26-eyebrow">Protect the name</p><h2 id="d26-pr-h">Own ' . esc_html( $sld ) . ' on every extension</h2>'
			. '<p>Buying ' . esc_html( $name ) . '? Check which other extensions are still free and add them in one order, so nobody else can register the look-alike.</p></div><ul class="d26-exts">';
		foreach ( $exts as $e ) {
			$h .= '<li>' . esc_html( $sld ) . '<u>' . esc_html( $e ) . '</u></li>';
		}
		$h .= '</ul><a class="d26-btn" href="' . esc_url( $go ) . '">Check and bundle extensions</a></section>'
			. '<section class="d26-find" aria-labelledby="d26-fd-h"><div><p class="d26-eyebrow">Not quite the one?</p><h2 id="d26-fd-h">Search new names too</h2><p>New names are registered by the year. Search any word and see what is free.</p></div>'
			. '<form class="d26-form" role="search" method="get" action="' . esc_url( $find ) . '"><label class="screen-reader-text" for="d26-q">Search for a new domain</label><input id="d26-q" type="search" name="q" placeholder="' . esc_attr( $sld ) . 'hq.com" autocomplete="off" spellcheck="false" maxlength="80"><button type="submit" class="d26-btn is-navy">Search</button></form></section>'
			. '<p class="d26-eyebrow">What happens next</p><h2>Buy it. We transfer it. Then build on it.</h2><p class="d26-lead">Three steps make ' . esc_html( $name ) . ' yours. The rest is optional.</p>';
		$steps = array(
			array( 'Buy ' . $name, 'In full, on a payment plan, or by offer. Card payments are processed by Stripe.' ),
			array( 'We transfer it', 'You get an e-mail at every stage.' ),
			array( 'You own it', 'It sits in your account, ready to use.' ),
			array( 'Add the other extensions', 'Register the ones that are still free in the same visit.', 'Check extensions', $go, true ),
			$ssl ? array( 'Secure it with SSL', 'A certificate for the site you put on it.', 'Compare certificates', home_url( '/ssl-certificates/' ), true ) : array( 'Design the brand', 'A logo and look that fit the name.', 'See the service', home_url( '/website-design-development/' ), true ),
			array( 'Let us build it', 'Website, mobile app and marketing from one team.', 'Our services', home_url( '/our-services/' ), true ),
		);
		return $h . db_d26_steps_html( $steps ) . '</div>';
	}
}

add_action(
	'wp_head',
	function () {
		if ( is_admin() || ! db_d26_on() ) {
			return;
		}
		echo '<link rel="preload" as="font" type="font/woff2" crossorigin href="' . esc_url( plugins_url( 'assets/fonts/manrope-var-latin.woff2', __FILE__ ) ) . '">';
		echo '<style id="db-design26">' . db_d26_css() . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput
	},
	200
);
