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
				. '<a class="dbdr-btn dbdr-btn--go dbdr-btn--full" href="' . esc_url( db_dr_url( 'cart' ) ) . '">Continue to cart</a>';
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
			. '@media(prefers-reduced-motion:reduce){.dbdr .dbdr-btn,.dbdr .dbdr-item{transition:none}}'
			. '</style>';
	},
	31
);
