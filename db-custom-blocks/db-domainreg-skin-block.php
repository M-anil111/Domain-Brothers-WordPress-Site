<?php
/**
 * Look of the domain search, cart, checkout and thank-you pages (registrar-style
 * layout in the Domain Brothers colours). Loaded by db-domainreg-block.php.
 *
 *   Search results  wide two-column page: results on the left, a cart panel on the
 *                   right (sticky on desktop, under the results on phones); exact
 *                   match as a large card with the price and button on its right.
 *   Cart, checkout  wider page, progress bar for the steps, sticky order summary,
 *                   payment methods and safety points under the main button.
 *   Thank you       confirmation mark and a "what happens next" list.
 *
 * Styles print after the base styles (priority 31), so they only refine them.
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'db_dr_cart_side_html' ) ) {
	/**
	 * Cart panel beside the search results.
	 *
	 * @return string
	 */
	function db_dr_cart_side_html() {
		$h     = '<div class="dbsr-card"><h2 class="dbsr-h">Your cart</h2>';
		$lines = array();
		if ( function_exists( 'db_dr_cart' ) && function_exists( 'db_dr_cart_validate' ) && db_dr_cart() ) {
			$pricing = db_dr_get_pricing();
			if ( ! is_wp_error( $pricing ) ) {
				list( $lines, ) = db_dr_cart_validate( db_dr_cart(), $pricing );
			}
		}
		if ( ! $lines ) {
			$h .= '<p class="dbsr-empty">Your cart is empty. Add a name to see the total here.</p>';
		} else {
			$h .= '<ul class="dbsr-lines">';
			foreach ( array_slice( $lines, 0, 8 ) as $l ) {
				$h .= '<li><span>' . esc_html( $l['d'] ) . ( isset( $l['k'] ) && 't' === $l['k'] ? ' <small>transfer</small>' : ' <small>' . (int) $l['y'] . ' yr</small>' ) . '</span><b>' . esc_html( db_dr_money( $l['price'] ) ) . '</b></li>';
			}
			if ( count( $lines ) > 8 ) {
				$h .= '<li><span>and ' . ( count( $lines ) - 8 ) . ' more</span></li>';
			}
			$h .= '</ul><p class="dbsr-sub"><span>Subtotal</span><b>' . esc_html( db_dr_money( db_dr_cart_subtotal( $lines ) ) ) . '</b></p>'
				. '<a class="dbdr-btn dbdr-btn--go dbdr-btn--full" href="' . esc_url( db_dr_url( 'customize' ) ) . '">Continue to cart</a>';
		}
		$h .= '</div>';
		// Facts that hold for every order.
		$h .= '<ul class="dbsr-why" aria-label="Why register with Domain Brothers">'
			. '<li><strong>Renewal price shown first</strong><span>You see what the name renews at before you buy.</span></li>'
			. '<li><strong>Secure checkout</strong><span>Card, Apple Pay or Google Pay, processed by Stripe.</span></li>'
			. '<li><strong>One account</strong><span>Names, DNS, renewals and premium purchases in one place.</span></li>'
			. '<li><strong>People who answer</strong><span>Reply to any e-mail from us and a person replies.</span></li>'
			. '</ul>';
		return $h;
	}

	/**
	 * Payment methods and safety points under a checkout button.
	 *
	 * @return string
	 */
	function db_dr_trust_html() {
		return '<ul class="dbdr-trust" aria-label="Payment and safety">'
			. '<li><svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3" fill="none" stroke="currentColor" stroke-width="2"/></svg>Encrypted payment by Stripe</li>'
			. '<li><svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path d="M3 10h18" stroke="currentColor" stroke-width="2"/></svg>Visa, Mastercard, Amex, Apple Pay, Google Pay</li>'
			. '<li><svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M12 3l8 3v6c0 5-3.500 8-8 9-4.500-1-8-4-8-9V6z" fill="none" stroke="currentColor" stroke-width="2"/></svg>Registered with an ICANN-accredited registrar</li>'
			. '</ul>';
	}
}

if ( ! function_exists( 'db_dr_bundle_html' ) ) {
	/**
	 * "Protect your name": the same name on the other extensions we sell that are free today,
	 * as checkboxes with a live total. Shows nothing when none are free. No discount is
	 * applied or claimed: the total is the sum of each name's first-year price.
	 *
	 * @param array<int,array<string,mixed>> $reg Registration lines in the cart.
	 * @return string
	 */
	function db_dr_bundle_html( array $reg ) {
		if ( ! $reg || ! function_exists( 'db_dr_other_extension_rows' ) ) {
			return '';
		}
		$last    = end( $reg );
		$name    = (string) $last['d'];
		$sld     = (string) strtok( $name, '.' );
		$in_cart = array_map( function ( $l ) { return (string) $l['d']; }, $reg );
		$rows    = db_dr_other_extension_rows( $sld . '', $in_cart, 6 );
		if ( ! $rows ) {
			return '';
		}
		$h = '<section class="dbcz-bd" aria-labelledby="dbcz-bd-h"><h3 id="dbcz-bd-h">Protect your name on other extensions</h3>'
			. '<p class="dbdr-help">These are free to register today. Book them now so nobody else takes ' . esc_html( $sld ) . ' on another extension.</p>'
			. '<form method="post" action="' . esc_url( db_dr_url() ) . '" class="dbcz-bd-f">' . db_dr_form_fields( 'add_many' ) . '<ul class="dbcz-bd-l">';
		foreach ( $rows as $r ) {
			$p  = isset( $r['price'] ) ? (float) $r['price'] : 0.0;
			$id = 'dbcz-bd-' . md5( $r['domain'] );
			$h .= '<li><label for="' . esc_attr( $id ) . '"><input type="checkbox" id="' . esc_attr( $id ) . '" name="dbdr_domains[]" value="' . esc_attr( $r['domain'] ) . '" data-price="' . esc_attr( (string) $p ) . '"> <span class="dbcz-bd-n">' . esc_html( $r['domain'] ) . '</span>'
				. '<span class="dbcz-bd-p">' . ( $p > 0 ? esc_html( db_dr_money( $p ) ) . ' first year' : '' ) . '</span></label></li>';
		}
		$h .= '</ul><p class="dbcz-bd-t" aria-live="polite" data-empty="Select names to see the total">Select names to see the total</p>'
			. '<button type="submit" class="dbdr-btn dbdr-btn--ghost dbcz-bd-go" disabled>Add selected to cart</button></form>'
			. '<style>.dbcz-bd{margin:24px 0;padding:20px;border:1px solid #d9dee7;border-radius:16px;background:#fff}.dbcz-bd h3{margin:0 0 6px;font-size:20px}'
			. '.dbcz-bd-l{list-style:none;margin:12px 0;padding:0;display:grid;gap:8px}.dbcz-bd-l label{display:flex;align-items:center;gap:10px;min-height:48px;padding:10px 12px;border:1.5px solid #d9dee7;border-radius:10px;cursor:pointer}'
			. '.dbcz-bd-l label:has(input:checked){border-color:#0b1f3a;background:#f4f9ea}.dbcz-bd-n{font-weight:700;flex:1 1 auto;overflow-wrap:normal}.dbcz-bd-p{color:#4b5563;font-size:14px;white-space:nowrap}'
			. '.dbcz-bd-t{font-weight:700;margin:0 0 12px}.dbcz-bd-go[disabled]{opacity:.5;cursor:not-allowed}</style>'
			. '<script>(function(){var f=document.currentScript.parentNode.querySelector(".dbcz-bd-f");if(!f){return;}var t=f.querySelector(".dbcz-bd-t"),b=f.querySelector(".dbcz-bd-go"),boxes=[].slice.call(f.querySelectorAll("input[type=checkbox]"));'
			. 'function up(){var n=0,s=0;boxes.forEach(function(x){if(x.checked){n++;s+=parseFloat(x.getAttribute("data-price"))||0;}});b.disabled=!n;t.textContent=n?n+" name"+(n===1?"":"s")+" selected: $"+s.toFixed(2)+" first year":t.getAttribute("data-empty");}'
			. 'boxes.forEach(function(x){x.addEventListener("change",up);});up();})();</script></section>';
		return $h;
	}
}

if ( ! function_exists( 'db_dr_view_customize' ) ) {
	/**
	 * "Customize your domain": the step between the results and the cart. The term
	 * and privacy protection for each new name, hosting when it is on sale, then
	 * Continue to cart. The form uses the cart's own update action.
	 *
	 * @param string|null $html Earlier answer.
	 * @param string      $v    View.
	 * @return string|null
	 */
	function db_dr_view_customize( $html, $v ) {
		if ( null !== $html || 'customize' !== $v ) {
			return $html;
		}
		$pricing = db_dr_get_pricing();
		$lines   = array();
		if ( ! is_wp_error( $pricing ) ) {
			list( $lines, ) = db_dr_cart_validate( db_dr_cart(), $pricing );
		}
		$reg = array_values( array_filter( $lines, function ( $l ) { return empty( $l['k'] ); } ) );
		if ( ! $reg ) {
			// Nothing to choose (empty cart, or transfers and hosting only): straight to the cart.
			return '<p class="dbdr-help">Nothing to customize.</p><a class="dbdr-btn" href="' . esc_url( db_dr_url( 'cart' ) ) . '">Go to your cart</a>';
		}
		$h = db_dr_flash_html() . '<p class="dbcz-added"><span aria-hidden="true">&#10003;</span> Added to cart</p><p class="dbcz-kind">Domain registration</p>'
			. '<h2 class="dbdr-h dbcz-h">' . esc_html( 1 === count( $reg ) ? $reg[0]['d'] : count( $reg ) . ' domains' ) . '</h2>'
			. '<form class="dbcz" method="post" action="' . esc_url( db_dr_url( 'cart' ) ) . '">' . db_dr_form_fields( 'update' ) . '<input type="hidden" name="privacy_sent" value="1">';
		foreach ( $reg as $l ) {
			$d   = $l['d'];
			$sid = 'dbcz-y-' . md5( $d );
			$h  .= '<section class="dbcz-card" aria-label="' . esc_attr( $d ) . '">' . ( count( $reg ) > 1 ? '<h3 class="dbcz-name">' . esc_html( $d ) . '</h3>' : '' )
				. '<p class="dbcz-row"><label for="' . esc_attr( $sid ) . '">Registration term</label><select id="' . esc_attr( $sid ) . '" name="years[' . esc_attr( $d ) . ']">';
			foreach ( $l['prices'] as $y => $p ) {
				$h .= '<option value="' . (int) $y . '"' . selected( (int) $y, (int) $l['y'], false ) . '>' . (int) $y . ' year' . ( 1 === (int) $y ? '' : 's' ) . ' — ' . esc_html( db_dr_money( $p ) ) . '</option>';
			}
			$h .= '</select></p>' . ( null !== $l['renew'] ? '<p class="dbdr-help">Renews at ' . esc_html( db_dr_money( $l['renew'] ) ) . '/yr. You can turn auto-renew off at any time.</p>' : '' );
			if ( $l['privacy_ok'] ) {
				$h .= '<label class="dbdr-addon dbcz-addon"><input type="checkbox" name="privacy[' . esc_attr( $d ) . ']" value="1"' . checked( 1, (int) $l['p'], false ) . '> <span><strong>Privacy protection</strong> <em class="dbcz-rec">Recommended</em>'
					. '<ul><li><b>Keeps your name, address, e-mail and phone</b> out of the public WHOIS directory.</li><li><b>Cuts spam and sales calls</b> that follow a new registration.</li></ul><small>Any charge is shown on the review step before you pay.</small></span></label>';
			}
			$h .= '</section>';
		}
		$h .= '<div class="dbcz-inc"><strong>Included with every domain</strong><ul><li>Name server and contact management in My domains</li><li>Transfer lock against unwanted transfers</li><li>Renewal reminders by e-mail before the name expires</li></ul></div>'
			. '<button type="submit" class="dbdr-btn dbcz-go">Continue to cart</button></form>';
		$h .= db_dr_bundle_html( $reg );
		if ( function_exists( 'db_dr_hosting_upsell_html' ) ) {
			$h .= db_dr_hosting_upsell_html( $reg[0]['d'] );
		}
		return $h;
	}
}
add_filter( 'db_dr_view_html', 'db_dr_view_customize', 10, 2 );

if ( ! function_exists( 'db_dr_results_faq_html' ) ) {
	/**
	 * Questions under the search results (the same answers as the landing page).
	 *
	 * @return string
	 */
	function db_dr_results_faq_html() {
		if ( ! function_exists( 'db_dr_landing_faq' ) ) {
			return '';
		}
		$h = '<section class="dbrw-faqs" aria-labelledby="dbrw-faq-h"><h3 id="dbrw-faq-h">Frequently asked questions</h3>';
		foreach ( (array) db_dr_landing_faq() as $f ) {
			$h .= '<details class="dbrw-faq"><summary>' . esc_html( $f[0] ) . '</summary><p>' . esc_html( $f[1] ) . '</p></details>';
		}
		return $h . '</section>';
	}
}

if ( ! function_exists( 'db_dr_current_heading' ) ) {
	/**
	 * Heading for the registration page being shown, or '' to keep its title.
	 *
	 * @return string Plain text.
	 */
	function db_dr_current_heading() {
		static $memo = null;
		if ( null !== $memo ) {
			return $memo;
		}
		$memo = '';
		$pid  = (int) get_option( 'db_dr_page_id' );
		if ( ! $pid || ! is_page( $pid ) || ! function_exists( 'db_dr_current_view' ) ) {
			return $memo;
		}
		$q    = isset( $_GET['q'] ) && is_string( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$memo = db_dr_view_heading( db_dr_current_view(), $q );
		return $memo;
	}
}

// The page title (the theme's H1 and the breadcrumb) names the view: "Your cart",
// "My domains", "Results for brightcoffee", instead of "Register a domain" on every step.
add_filter(
	'the_title',
	function ( $title, $id = 0 ) {
		if ( is_admin() || (int) $id !== (int) get_option( 'db_dr_page_id' ) || (int) get_queried_object_id() !== (int) $id ) {
			return $title;
		}
		$h = db_dr_current_heading();
		return '' !== $h ? esc_html( $h ) : $title;
	},
	20,
	2
);

// The view's own top heading would repeat the new H1: drop it when it is the same words.
add_filter(
	'do_shortcode_tag',
	function ( $out, $tag ) {
		if ( 'db_domain_register' !== $tag || ! is_string( $out ) ) {
			return $out;
		}
		$h = db_dr_current_heading();
		if ( '' === $h ) {
			return $out;
		}
		$dup = '<h2 class="dbdr-h">' . esc_html( $h ) . '</h2>';
		$pos = strpos( $out, $dup );
		return false === $pos ? $out : substr_replace( $out, '', $pos, strlen( $dup ) );
	},
	10,
	2
);

add_action(
	'wp_head',
	function () {
		if ( ! is_singular() ) {
			return;
		}
		$post = get_post();
		if ( ! $post || ! has_shortcode( (string) $post->post_content, 'db_domain_register' ) ) {
			return;
		}
		echo '<style id="dbdr-skin">'
			// Shared tokens.
			. '.dbdr{--dk:#0b1f3a;--lime:#9bd14b;--lime-d:#4a7d12;--line:#e3e7ee;--mute:#4b5563;--tint:#f5f8f2}'
			// Primary action: lime on navy text, as on the home page.
			. '.dbdr .dbdr-btn{border-radius:10px;font-weight:700;transition:filter .15s ease,transform .15s ease}'
			. '.dbdr .dbdr-btn:hover{filter:brightness(1.08)}'
			. '.dbdr .dbdr-btn--go,.dbdr .dbdr-btn--lg,.dbdr-sum .dbdr-btn--full,.dbdr .dbdr-form .dbdr-btn{background:var(--lime)!important;color:var(--dk)!important}'
			. '.dbdr a.dbdr-btn:not(.dbdr-btn--go):not(.dbdr-btn--lg):not(.dbdr-btn--full):not(.dbdr-btn--ghost){display:inline-flex;align-items:center;color:#fff!important;text-decoration:none!important}'
			. '.dbdr-btn--full{display:flex;align-items:center;justify-content:center;width:100%;text-decoration:none}'
			// Search box: one rounded bar with the button inside.
			. '.dbdr-form .dbdr-row{position:relative;flex-wrap:nowrap;background:#fff;border:1.5px solid #c9ced6;border-radius:14px;padding:6px;gap:6px}'
			. '.dbdr-form .dbdr-row:focus-within{border-color:var(--dk);box-shadow:0 0 0 4px rgba(155,209,75,.35)}'
			. '.dbdr .dbdr-form .dbdr-row input{border:0!important;box-shadow:none!important;min-height:50px;font-size:18px;background:transparent}'
			. '.dbdr .dbdr-form .dbdr-row input:focus-visible{outline:0}'
			. '.dbdr .dbdr-form .dbdr-btn{background:var(--lime);color:var(--dk);min-height:50px;padding:0 26px}'
			. '@media(max-width:560px){.dbdr-form .dbdr-row{flex-wrap:wrap}.dbdr .dbdr-form .dbdr-btn{flex:1 1 100%}}'
			// Results page: wide, two columns.
			. '.dbdr--wide{max-width:1200px}'
			. '.dbsr{display:grid;grid-template-columns:minmax(0,1fr) 320px;gap:28px;align-items:start;margin-top:8px}'
			. '.dbsr-side{position:sticky;top:96px;display:grid;gap:16px}'
			. '.dbsr-card{border:1px solid var(--line);border-radius:16px;background:#fff;padding:20px;box-shadow:0 10px 30px rgba(11,31,58,.06)}'
			. '.dbdr .dbsr-h{font-size:18px;margin:0 0 12px}'
			. '.dbsr-empty{margin:0;color:var(--mute);font-size:15px}'
			. '.dbsr-lines{list-style:none;margin:0 0 12px;padding:0;display:grid;gap:8px}'
			. '.dbsr-lines li{display:flex;justify-content:space-between;gap:10px;font-size:15px}.dbsr-lines span{word-break:break-all}.dbsr-lines small{color:var(--mute);font-weight:500}'
			. '.dbsr-sub{display:flex;justify-content:space-between;margin:0 0 14px;padding-top:12px;border-top:1px solid var(--line);font-size:16px}'
			. '.dbsr-why{list-style:none;margin:0;padding:18px 20px;border-radius:16px;background:var(--tint);display:grid;gap:12px;font-size:14px}'
			. '.dbsr-why strong{display:block;color:var(--dk)}.dbsr-why span{color:var(--mute)}'
			. '@media(max-width:960px){.dbsr{grid-template-columns:1fr}.dbsr-side{position:static}}'
			. '@media(min-width:961px){.dbdr--wide .dbdr-bar{display:none}}'
			. '@media(prefers-reduced-motion:reduce){.dbdr .dbdr-addon input[type=checkbox],.dbdr .dbdr-addon input[type=checkbox]:before{transition:none}}'
			// Exact match: name on the left, price and button on the right.
			. '.dbdr .dbdr-hero{display:grid;grid-template-columns:minmax(0,1fr) auto;column-gap:24px;align-items:center;margin:20px 0 12px;padding:28px;border-radius:18px;box-shadow:0 12px 34px rgba(11,31,58,.07)}'
			. '.dbdr .dbdr-hero > *{grid-column:1}'
			. '.dbdr .dbdr-hero .dbdr-hero-buy{grid-column:2;grid-row:1 / span 4;flex-direction:column;align-items:flex-end;text-align:right;gap:6px}'
			. '.dbdr .dbdr-hero--ok{border-color:var(--lime);background:linear-gradient(135deg,#f7fdf0,#fff 60%)}'
			. '.dbdr .dbdr-hero-name{font-size:clamp(26px,3.600vw,40px);letter-spacing:-.02em;margin:6px 0 4px}'
			. '.dbdr .dbdr-hero .dbdr-price{font-size:30px}'
			. '.dbdr-hero--ok .dbdr-hero-k:before{content:"\2713";display:inline-grid;place-items:center;width:20px;height:20px;margin-right:8px;border-radius:50%;background:var(--lime);color:var(--dk);font-size:12px;vertical-align:-3px}'
			. '@media(max-width:640px){.dbdr .dbdr-hero{grid-template-columns:1fr;padding:22px}.dbdr .dbdr-hero .dbdr-hero-buy{grid-column:1;grid-row:auto;align-items:flex-start;text-align:left;margin-top:10px}}'
			// More options: tidy rows.
			. '.dbdr .dbdr-sub{font-size:20px;margin:28px 0 0}'
			. '.dbdr .dbdr-item{display:grid;grid-template-columns:minmax(0,1fr) auto auto;gap:6px 18px;padding:16px 18px;border-radius:12px;transition:border-color .15s ease,box-shadow .15s ease}'
			. '.dbdr .dbdr-item:hover{border-color:#c9d3c2;box-shadow:0 8px 20px rgba(11,31,58,.06)}'
			. '.dbdr .dbdr-item .dbdr-price{text-align:right}.dbdr .dbdr-item .dbdr-renew{grid-column:2;grid-row:2;text-align:right;margin-top:-4px}'
			. '.dbdr .dbdr-item .dbdr-addf,.dbdr .dbdr-item > .dbdr-btn{grid-column:3;grid-row:1 / span 2;align-self:center}'
			. '.dbdr .dbdr-item .dbdr-name{grid-row:1 / span 2;align-self:center}'
			. '@media(max-width:560px){.dbdr .dbdr-item{grid-template-columns:minmax(0,1fr) auto}.dbdr .dbdr-item .dbdr-name{grid-column:1 / -1;grid-row:auto}.dbdr .dbdr-item .dbdr-price{grid-column:1;text-align:left}.dbdr .dbdr-item .dbdr-renew{grid-column:1;grid-row:auto;text-align:left;margin:0}.dbdr .dbdr-item .dbdr-addf,.dbdr .dbdr-item > .dbdr-btn{grid-column:2;grid-row:2 / span 2}}'
			. '.dbdr-sugg a{display:inline-block;margin:4px 2px;padding:6px 12px;border:1px solid #c9ced6;border-radius:999px;font-weight:600;text-decoration:none}'
			// Cart and checkout.
			. '.dbdr--checkout{max-width:1120px}'
			. '.dbdr-steps{display:flex;gap:0;margin:0 0 26px;padding:0;list-style:none;counter-reset:none}'
			. '.dbdr-steps .dbdr-step{flex:1 1 0;position:relative;display:flex;flex-direction:column;align-items:center;gap:6px;font-size:14px;font-weight:600;color:var(--mute);text-align:center}'
			. '.dbdr-steps .dbdr-step:before{content:"";position:absolute;top:15px;left:-50%;width:100%;height:3px;background:var(--line);z-index:0}'
			. '.dbdr-steps .dbdr-step:first-child:before{display:none}'
			. '.dbdr-steps .dbdr-step--done:before,.dbdr-steps .dbdr-step--now:before{background:var(--lime)}'
			. '.dbdr-steps .dbdr-step-n{position:relative;z-index:1;display:grid;place-items:center;width:32px;height:32px;border-radius:50%;border:2px solid var(--line);background:#fff;font-size:14px}'
			. '.dbdr-steps .dbdr-step--done .dbdr-step-n{background:var(--lime);border-color:var(--lime);color:var(--dk)}'
			. '.dbdr-steps .dbdr-step--now{color:var(--dk)}.dbdr-steps .dbdr-step--now .dbdr-step-n{background:var(--dk);border-color:var(--dk);color:#fff}'
			. '.dbdr-cols{gap:28px!important}'
			. '.dbdr-sum{position:sticky;top:96px;border-radius:16px!important;box-shadow:0 12px 34px rgba(11,31,58,.08)}'
			. '.dbdr-sum-total dd{font-size:24px}'
			. '.dbdr-sum .dbdr-btn--full{min-height:54px;font-size:17px;margin-top:6px}'
			. '.dbdr-sum-trust{display:none}'
			. '.dbdr-trust{list-style:none;margin:14px 0 0;padding:0;display:grid;gap:8px;font-size:13px;color:var(--mute)}'
			. '.dbdr-trust li{display:flex;align-items:center;gap:8px}.dbdr-trust svg{flex:none;color:var(--lime-d)}'
			. '.dbdr-line{border-radius:14px!important}'
			// Thank you.
			. '.dbdr-done{text-align:center;max-width:720px;margin:0 auto;padding:clamp(24px,4vw,40px);border:1px solid var(--line);border-radius:20px;background:#fff;box-shadow:0 14px 40px rgba(11,31,58,.07)}'
			. '.dbdr-done-mark{display:grid;place-items:center;width:64px;height:64px;margin:0 auto 14px;border-radius:50%;background:var(--lime);color:var(--dk)}'
			. '.dbdr-done-list{display:inline-block;text-align:left;margin:4px auto 12px}'
			. '.dbdr-done-next{list-style:none;counter-reset:n;text-align:left;margin:20px 0;padding:0;display:grid;gap:12px}'
			. '.dbdr-done-next li{counter-increment:n;display:grid;grid-template-columns:32px 1fr;gap:12px;align-items:start;padding:14px 16px;border-radius:12px;background:var(--tint)}'
			. '.dbdr-done-next li:before{content:counter(n);display:grid;place-items:center;width:32px;height:32px;border-radius:50%;background:var(--dk);color:#fff;font-weight:700}'
			. '.dbdr-done-next strong{display:block}.dbdr-done-next span{color:var(--mute);font-size:15px}'
			. '.dbdr-done .dbdr-next{display:flex;flex-wrap:wrap;justify-content:center;gap:12px 20px;align-items:center}'
			// Account: tabs, portfolio summary, filters, table, quick settings.
			. '.dbdr-tabs{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 22px;padding:6px;border-radius:14px;background:#f1f3f6}'
			. '.dbdr .dbdr-tabs a{padding:10px 16px;border-radius:10px;font-weight:700;text-decoration:none!important;color:var(--dk)!important}'
			. '.dbdr .dbdr-tabs a.is-on{background:var(--dk);color:#fff!important}.dbdr .dbdr-tabs a:last-child{margin-left:auto;background:var(--lime)}'
			. '.dbpf-sum{list-style:none;margin:0 0 16px;padding:0;display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px}'
			. '.dbpf-tile{padding:16px 18px;border:1px solid var(--line);border-radius:14px;background:#fff}.dbpf-tile b{display:block;font-size:28px;line-height:1.1;color:var(--dk)}.dbpf-tile span{color:var(--mute);font-size:14px}'
			. '.dbpf-tile--warn{border-color:#f5c26b;background:#fffaf0}.dbpf-tile--bad{border-color:#f3a5a5;background:#fff5f5}'
			. '.dbpf-bar{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin:0 0 12px}'
			. '.dbdr .dbpf-bar input{flex:1 1 260px;min-height:44px;padding:0 14px;border:1px solid #c9ced6;border-radius:10px;font-size:16px}'
			. '.dbpf-chips{display:flex;flex-wrap:wrap;gap:6px}.dbdr .dbpf-chips button{min-height:40px;padding:0 14px;border:1px solid #c9ced6;border-radius:999px;background:#fff;color:var(--dk);font-weight:700;cursor:pointer}'
			. '.dbdr .dbpf-chips button.is-on{background:var(--dk);border-color:var(--dk);color:#fff}'
			. '.dbpf-table th a{color:var(--dk);font-weight:800;text-decoration:none}.dbpf-days{display:block;color:var(--mute);font-size:13px}.dbpf-days.is-soon{color:#b54708;font-weight:700}'
			. '.dbpf-ar{display:inline-block;padding:2px 10px;border-radius:999px;background:#f1f3f6;font-size:13px;font-weight:700}.dbpf-ar.is-on{background:#eaf6d8;color:var(--lime-d)}'
			. '.dbdr .dbdr-table{display:table!important;width:100%!important}.dbdr .dbpf-table tbody th{text-transform:none;letter-spacing:0;font-size:16px}.dbdr .dbpf-table th a{text-decoration:none!important;color:var(--dk)!important}.dbpf-act{white-space:nowrap;text-align:right}.dbpf-act > *{margin-left:12px;vertical-align:middle}.dbpf-none{margin:12px 0 0;color:var(--mute)}'
			. '.dbpf-quick{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px;margin:0 0 22px}'
			. '.dbpf-quick a{display:flex;flex-direction:column;gap:2px;padding:14px 16px;border:1px solid var(--line);border-radius:14px;background:#fff;text-decoration:none;color:var(--dk)}'
			. '.dbpf-quick a:hover{border-color:var(--lime)}.dbpf-quick span{font-size:13px;color:var(--mute)}'
			. '.dbdr-card h3{scroll-margin-top:110px}'
			. '.dbsr-filt{display:flex;flex-wrap:wrap;gap:6px;margin:12px 0 0}.dbdr .dbsr-filt button{min-height:38px;padding:0 14px;border:1px solid #c9ced6;border-radius:999px;background:#fff;color:var(--dk);font-weight:700;cursor:pointer}.dbdr .dbsr-filt button.is-on{background:var(--dk);border-color:var(--dk);color:#fff}'
			// Results page: the search bar comes first, in one row with an icon button.
			. '.dbdr--wide > .dbdr-h,.dbdr--wide .dbdr-form .dbdr-label{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}'
			. '.dbdr--wide{padding-top:8px}.dbdr--wide .dbdr-preview{font-size:14px;padding:8px 12px;margin-bottom:12px}'
			. '.dbdr--wide .dbdr-form .dbdr-row{flex-wrap:nowrap}'
			. '.dbdr.dbdr--wide .dbdr-form .dbdr-btn{flex:none;width:54px;min-width:54px;padding:0;font-size:0;background:var(--lime) url("data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 24 24%27 fill=%27none%27 stroke=%27%230b1f3a%27 stroke-width=%272.4%27 stroke-linecap=%27round%27%3E%3Ccircle cx=%2711%27 cy=%2711%27 r=%277%27/%3E%3Cpath d=%27M20 20l-3.500-3.500%27/%3E%3C/svg%3E") center/24px no-repeat!important}'
			. 'body:has(.dbdr--wide) .entry-header,body:has(.dbdr--wide) .page-header{margin-bottom:8px}'
			// Cart bar on the results: one full-width button with the count.
			. '.dbdr .dbdr-bar{background:transparent;box-shadow:none;padding:0;bottom:14px}'
			. '.dbdr .dbdr-bar a.dbdr-bar-go{display:flex;align-items:center;justify-content:center;gap:12px;width:100%;min-height:58px;border-radius:12px;background:var(--dk)!important;color:#fff!important;font-size:19px;font-weight:800;text-decoration:none!important;box-shadow:0 12px 30px rgba(11,31,58,.3)}'
			. '.dbdr-bar-go b{font-size:19px}'
			// Customize step.
			. '.dbcz-added{display:inline-flex;align-items:center;gap:8px;margin:0;padding:6px 12px;border-radius:6px;background:#c9f3e4;color:#064e3b;font-weight:800;letter-spacing:.06em;text-transform:uppercase;font-size:14px}'
			. '.dbcz-kind{margin:8px 0 18px;padding-bottom:18px;border-bottom:1px solid var(--line);font-weight:700;color:var(--dk)}'
			. '.dbdr .dbcz-h{font-size:clamp(28px,4.500vw,40px);letter-spacing:-.02em;overflow-wrap:anywhere}'
			. '.dbcz-card{padding:20px 0;border-bottom:1px solid var(--line)}.dbdr .dbcz-name{margin:0 0 10px;font-size:22px}'
			. '.dbcz-row{display:flex;flex-wrap:wrap;align-items:center;gap:8px 14px;margin:0 0 6px}.dbcz-row label{font-weight:700}'
			. '.dbdr .dbcz-row select{min-height:48px;padding:0 14px;border:2px solid var(--dk);border-radius:8px;font-size:16px;background:#fff}'
			. '.dbcz-rec{display:inline-block;margin-left:6px;padding:2px 8px;border-radius:4px;background:#c9f3e4;color:#064e3b;font-style:normal;font-size:12px;font-weight:800;letter-spacing:.06em;text-transform:uppercase}'
			. '.dbcz-inc{margin:22px 0;padding:20px;border-radius:14px;background:#f4f6f8}.dbcz-inc ul{margin:8px 0 0;padding-left:20px;color:var(--mute)}'
			. '.dbdr .dbcz-go{display:block;width:100%;min-height:58px;font-size:19px;border-radius:10px;background:var(--dk);color:#fff}'
			// Add-on as a switch with its points (cart and customize).
			. '.dbdr .dbdr-addon{gap:14px;padding:16px;border-radius:12px;font-size:15px;line-height:1.5}'
			. '.dbdr .dbdr-addon input[type=checkbox]{-webkit-appearance:none;appearance:none;flex:none;position:relative;width:52px;height:30px;margin:2px 0 0;border:2px solid #667085;border-radius:999px;background:#fff;cursor:pointer;transition:background .15s ease,border-color .15s ease}'
			. '.dbdr .dbdr-addon input[type=checkbox]:before{content:"";position:absolute;top:3px;left:3px;width:20px;height:20px;border-radius:50%;background:#667085;transition:transform .15s ease,background .15s ease}'
			. '.dbdr .dbdr-addon input[type=checkbox]:checked{background:#12b886;border-color:#12b886}.dbdr .dbdr-addon input[type=checkbox]:checked:before{transform:translateX(22px);background:#fff}'
			. '.dbdr .dbdr-addon input[type=checkbox]:focus-visible{outline:3px solid var(--lime);outline-offset:3px}'
			. '.dbdr-addon strong{font-size:17px;color:var(--dk)}.dbdr-addon ul{margin:8px 0 6px;padding-left:18px}.dbdr-addon li{margin:0 0 2px}.dbdr-addon small{color:var(--mute)}'
			// Cart: remove icon, tax note, help box, bottom bar on phones.
			. '.dbdr .dbck-rm{display:inline-grid;place-items:center;width:44px;height:44px;margin-left:auto;border:0;border-radius:10px;background:transparent;color:var(--dk);cursor:pointer}.dbdr .dbck-rm:hover{background:#f1f3f6;color:#b42318}'
			. '.dbdr .dbdr-line-opts{display:flex;flex-wrap:wrap;align-items:center;gap:8px 14px}'
			. '.dbck-tax{margin:16px 0 0;font-size:14px;color:var(--mute)}'
			. '.dbck-help{display:flex;gap:16px;align-items:center;margin:16px 0 0;padding:18px;border:1px solid var(--line);border-radius:12px;background:#fff}.dbck-help p{margin:2px 0 0;color:var(--mute);font-size:15px}'
			. '.dbck-help-i{flex:none;display:grid;place-items:center;width:44px;height:44px;border-radius:50%;background:#12b886;color:#fff;font-size:22px;font-weight:800}'
			. '.dbck-bar{display:none}'
			. '@media(max-width:860px){.dbck-bar{display:block;position:sticky;bottom:0;z-index:6;margin:18px -15px 0;padding:14px 15px;background:#fff;box-shadow:0 -8px 24px rgba(11,31,58,.12)}.dbdr .dbck-bar a.dbdr-btn{display:flex;align-items:center;justify-content:center;width:100%;min-height:56px;border-radius:10px;background:var(--dk)!important;color:#fff!important;font-size:18px;font-weight:800;text-decoration:none!important}}'
			// Results in rows: name, price, term note, "More like this", square cart button.
			. '.dbrw-list{list-style:none;margin:8px 0 0;padding:0}'
			. '.dbrw{display:flex;align-items:center;justify-content:space-between;gap:16px;margin:0;padding:22px 0;border-bottom:1px solid var(--line)}.dbrw[hidden]{display:none}'
			. '.dbrw-main{min-width:0;flex:1 1 auto}.dbrw-main p{margin:0}'
			. '.dbdr .dbrw-name,.dbdr .dbhx-name{font-weight:800;color:var(--dk);overflow-wrap:normal;word-break:normal;letter-spacing:-.01em}'
			. '.dbdr .dbrw-name{font-size:24px;line-height:1.2}.dbdr .dbhx-name{font-size:clamp(32px,5vw,48px);line-height:1.05;margin:10px 0 12px}'
			. '.dbrw-name b,.dbhx-name b{font-weight:800;color:#087443}.dbrw--premium .dbrw-name b,.dbhx--prem .dbhx-name b{color:#5b3fd6}'
			. '.dbrw--unavailable .dbrw-name,.dbrw--unavailable .dbrw-name b,.dbrw--unknown .dbrw-name,.dbrw--unknown .dbrw-name b{color:#667085}'
			. '.dbdr .dbrw-price{margin-top:8px;font-size:16px;color:var(--mute)}.dbrw-price b{font-size:22px;color:var(--dk);font-variant-numeric:tabular-nums;margin-right:4px}'
			. '.dbdr .dbrw-note{margin-top:4px;font-size:15px;color:var(--mute)}'
			. '.dbdr .dbrw-tags{margin:0 0 8px;display:flex;flex-wrap:wrap;gap:6px}'
			. '.dbrw-tag{display:inline-block;padding:4px 10px;border-radius:6px;background:#eef1f5;color:var(--dk);font-size:12px;font-weight:800;letter-spacing:.09em;text-transform:uppercase}'
			. '.dbrw-tag--ok{background:#c9f3e4;color:#064e3b}.dbrw-tag--gold{background:#fdecb0;color:#4a3500}.dbrw-tag--prem{background:#e7e0ff;color:#3b2a94}'
			. '.dbdr a.dbrw-more{display:inline-flex;align-items:center;gap:6px;margin-top:12px;padding:6px 12px;border:1px solid #c9ced6;border-radius:999px;font-size:14px;font-weight:600;color:var(--dk)!important;text-decoration:none!important;background:#fff}'
			. '.dbdr a.dbrw-more:hover{border-color:var(--dk)}'
			. '.dbdr .dbrw-cart{flex:none;display:grid;place-items:center;width:72px;height:72px;border:2px solid var(--dk);border-radius:12px;background:#fff;color:var(--dk)!important;cursor:pointer;text-decoration:none!important;font-size:26px;transition:background .15s ease,color .15s ease}'
			. '.dbdr .dbrw-cart:hover,.dbdr .dbrw-cart.is-in{background:var(--dk);color:#fff!important}.dbdr .dbrw-cart:focus-visible{outline:3px solid var(--lime);outline-offset:3px}'
			. '.dbrw-buys{display:flex;flex-wrap:wrap;gap:10px;margin-top:14px}'
			. '.dbdr a.dbrw-buy{display:inline-flex;align-items:center;justify-content:center;min-height:56px;padding:0 24px;border-radius:12px;font-size:18px;font-weight:800;text-decoration:none!important;background:var(--dk);color:#fff!important}'
			. '.dbdr a.dbrw-buy.dbdr-btn--ghost{background:#fff;color:var(--dk)!important;border:2px solid var(--dk)}'
			// Exact match card.
			. '.dbhx{margin:18px 0 14px;padding:clamp(20px,3vw,32px);border:1px solid #c9ced6;border-radius:16px;background:#fff}.dbhx p{margin:0}'
			. '.dbhx-buy{display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:14px 24px}'
			. '.dbdr .dbhx-price{font-size:16px;color:var(--mute)}.dbhx-price b{font-size:clamp(30px,4vw,40px);line-height:1;color:var(--dk);font-variant-numeric:tabular-nums;margin-right:6px}'
			. '.dbdr .dbhx .dbdr-btn--lg{min-height:58px;padding:0 34px;font-size:19px;background:var(--dk)!important;color:#fff!important;border-radius:10px}'
			. '.dbhx--prem{border-color:#cfc4ff;background:#faf8ff}.dbhx--taken{background:#f9fafb}'
			// Facts strip.
			. '.dbrw-strip{list-style:none;display:flex;gap:28px;margin:0 0 6px;padding:16px 18px;border-radius:12px;background:#c9f3e4;color:#064e3b;font-weight:600;overflow-x:auto;white-space:nowrap;scrollbar-width:none}'
			. '.dbrw-strip::-webkit-scrollbar{display:none}.dbrw-strip li{flex:none;margin:0}.dbrw-strip li:before{content:"\2713";margin-right:8px;font-weight:800}'
			// Questions.
			. '.dbrw-faqs{margin:40px 0 0}.dbdr .dbrw-faqs h3{font-size:clamp(24px,3vw,32px);text-align:center;margin:0 0 18px}'
			. '.dbrw-faq{border-top:1px solid var(--line)}.dbrw-faq:last-child{border-bottom:1px solid var(--line)}'
			. '.dbrw-faq summary{cursor:pointer;list-style:none;display:flex;align-items:center;justify-content:space-between;gap:16px;padding:22px 2px;font-size:18px;font-weight:700;color:var(--dk)}'
			. '.dbrw-faq summary::-webkit-details-marker{display:none}.dbrw-faq summary:after{content:"";flex:none;width:10px;height:10px;border-right:2px solid var(--dk);border-bottom:2px solid var(--dk);transform:rotate(45deg);transition:transform .2s ease}'
			. '.dbrw-faq[open] summary:after{transform:rotate(-135deg)}.dbrw-faq summary:focus-visible{outline:3px solid var(--lime);outline-offset:2px}'
			. '.dbdr .dbrw-faq p{margin:0;padding:0 2px 22px;color:var(--mute);max-width:70ch;line-height:1.6}'
			. '.dbdr a.dbrw-ask{display:inline-flex;align-items:center;min-height:44px;padding:0 16px;border:2px solid var(--dk);border-radius:10px;font-weight:700;color:var(--dk)!important;text-decoration:none!important;white-space:nowrap;background:#fff}'
			. '.dbrw-state{font-weight:700;color:#087443}.dbrw--unavailable .dbrw-state{color:#667085}'
			. '@media(max-width:560px){.dbrw{flex-direction:column;align-items:stretch;gap:10px;padding:14px 0}.dbdr .dbrw-name{font-size:20px;line-height:1.25}.dbdr .dbrw-price{margin-top:2px;font-size:14px}.dbrw-price b{font-size:18px}.dbdr .dbrw-note{margin-top:0;font-size:13px}.dbdr a.dbrw-ask{align-self:flex-start;min-height:40px;padding:0 14px;font-size:15px}.dbdr .dbrw-cart{align-self:flex-end}.dbdr .dbrw-cart{width:64px;height:64px}.dbdr a.dbrw-buy{flex:1 1 auto;padding:0 16px}.dbhx-buy .dbdr-addf,.dbhx-buy .dbdr-btn--lg{width:100%}.dbdr .dbhx .dbdr-btn--lg{width:100%}}'
			. '@media(prefers-reduced-motion:reduce){.dbdr .dbdr-btn,.dbdr .dbdr-item{transition:none}}'
			. '@media(prefers-reduced-motion:reduce){.dbdr .dbrw-cart,.dbrw-faq summary:after{transition:none}}'
			. '</style>';
	},
	31
);

/* Confetti on the button the visitor clicks (add to cart, ask us to register it): a short burst
   from the middle of that button, then the page carries on. Own code, no library; nothing when
   reduced motion is set; a click with a modifier key or on a new-tab link is left alone. */
add_action(
	'wp_footer',
	function () {
		if ( is_admin() ) {
			return;
		}
		echo '<script data-no-delay>(function(){if(window.matchMedia&&matchMedia("(prefers-reduced-motion: reduce)").matches){return;}'
			. 'var SEL=".dbrw-cart:not(.is-in),.dbrw-ask,.dbdr-bundle-add,.dbse-btn,.dbdr-link[href*=\"acquire-premium-domain\"],[data-burst]";'
			. 'function burst(el,done){var r=el.getBoundingClientRect(),c=document.createElement("canvas");c.setAttribute("aria-hidden","true");'
			. 'c.style.cssText="position:fixed;left:0;top:0;width:100vw;height:100vh;pointer-events:none;z-index:2147483000";document.body.appendChild(c);'
			. 'var x=c.getContext("2d"),d=Math.min(window.devicePixelRatio||1,2),w=c.width=innerWidth*d,h=c.height=innerHeight*d,'
			. 'ox=(r.left+r.width/2)*d,oy=(r.top+r.height/2)*d,cols=["#b5e61d","#0b1f3a","#f5c542","#4f9dfa","#ff6b6b","#ffffff"],p=[],i;'
			. 'for(i=0;i<70;i++){var a=Math.random()*Math.PI*2,v=(Math.random()*7+3)*d;p.push({x:ox,y:oy,vx:Math.cos(a)*v,vy:Math.sin(a)*v-3*d,s:(Math.random()*5+3)*d,r:Math.random()*6,vr:(Math.random()-.5)*.35,c:cols[i%cols.length]});}'
			. 'var t0=performance.now();function f(t){x.clearRect(0,0,w,h);p.forEach(function(q){q.vy+=.3*d;q.vx*=.985;q.x+=q.vx;q.y+=q.vy;q.r+=q.vr;x.save();x.translate(q.x,q.y);x.rotate(q.r);x.fillStyle=q.c;x.fillRect(-q.s/2,-q.s/4,q.s,q.s/2);x.restore();});'
			. 'if(t-t0<900){requestAnimationFrame(f);}else{c.remove();}}requestAnimationFrame(f);setTimeout(done,520);}'
			. 'document.addEventListener("click",function(e){if(e.defaultPrevented||e.button||e.metaKey||e.ctrlKey||e.shiftKey||e.altKey){return;}'
			. 'var el=e.target.closest&&e.target.closest(SEL);if(!el||el.dataset.dbBurst){return;}'
			. 'var go;if(el.tagName==="A"){if(el.target&&el.target!=="_self"){return;}go=function(){location.href=el.href;};}'
			. 'else if(el.form){var f=el.form;go=function(){el.dataset.dbBurst="1";if(f.requestSubmit){f.requestSubmit(el);}else{f.submit();}};}else{return;}'
			. 'e.preventDefault();burst(el,go);},true);})();</script>';
	},
	30
);
