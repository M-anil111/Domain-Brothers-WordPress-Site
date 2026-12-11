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
		return "@font-face{font-family:Manrope;font-style:normal;font-weight:500 800;font-display:swap;src:url({$f}manrope-var-latin.woff2) format('woff2')}"
			. "@font-face{font-family:'JetBrains Mono';font-style:normal;font-weight:500;font-display:swap;src:url({$f}jetbrainsmono-500-latin.woff2) format('woff2')}"
			. ":root{--d26-display:Manrope,var(--r-font);--d26-mono:'JetBrains Mono',ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;--d26-lime:#a6d93b;--d26-ease:cubic-bezier(.2,.7,.2,1);--r-r-card:24px}"
			// Headings: one face, one scale.
			. "{$h} :is(h1,h2,h3,h4){$n}{font-family:var(--d26-display)!important;letter-spacing:-.022em;text-wrap:balance}"
			. "{$h} :is(h1,h2){$n}{font-weight:800;line-height:1.08}"
			. "{$h} :is(h3,h4){$n}{font-weight:700;letter-spacing:-.012em;line-height:1.25}"
			. "{$h} h1{$n}{font-size:clamp(34px,5.4vw,60px)!important;line-height:1.05!important;letter-spacing:-.03em!important}"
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
			// Buttons: a small press.
			. "@media (prefers-reduced-motion:no-preference){{$h} :is(.db-act-buy,.db-act-offer,.dblp-btn,.db-aud-btn,.dbp-btn,.dba-btn,.dbs-btn,.dbhc-btn,.dblk-cta,.dbkb-btn,.dbf-btn,.dbdr-btn,.dbrw-ask):active{transform:scale(.97)}}"
			// Cards ease in as they enter the screen. Only small blocks: one taller than the screen never
			// finishes entering and would stay faded.
			. "@supports (animation-timeline:view()){@media (prefers-reduced-motion:no-preference){{$h} #content :is(.dbhc-card,.dbhc-tile,.dbl-t,.dbkb-cat,.dbwy-c,.dba-svc,.dblp-card,.dbs-card,.dba-step){animation:d26rise linear both;animation-timeline:view();animation-range:entry 0% entry 60%}@keyframes d26rise{from{opacity:.4;transform:translateY(22px)}to{opacity:1;transform:none}}}}";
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
