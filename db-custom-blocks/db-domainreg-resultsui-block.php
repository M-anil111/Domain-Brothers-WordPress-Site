<?php
/**
 * Domain search results: what the visitor sees around the list.
 *
 *   - db_dr_ctx_trust_html()    one line of reassurance that fits what the visitor is doing (new name,
 *                           name already booked, premium listing, priced results) and rotates on
 *                           narrow screens instead of scrolling sideways;
 *   - db_dr_taken_card()    the "already booked" card: short copy, Jay Mehta's photo, one button;
 *   - db_dr_ext_bundle_html()   the same name on other extensions, next to the exact match, one click;
 *   - filters and sort      a sticky filter column (availability, extension, kind of match, length)
 *                           and a Sort menu at the top right, built in the browser from the rows
 *                           already on the page. Nothing is loaded twice and the list still works
 *                           without JavaScript.
 *
 * No discounts are shown or implied: the bundle only makes several extensions easy to add.
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'db_dr_trust_lines' ) ) {
	/**
	 * Reassurance lines for a context. Only statements that are true for that situation.
	 *
	 * @param string $ctx new | priced | taken | premium.
	 * @return string[]
	 */
	function db_dr_trust_lines( $ctx ) {
		switch ( $ctx ) {
			case 'taken':
				return array( 'A broker approaches the owner for you, in confidence', 'You never deal with the owner directly unless you want to', 'Secure transfer once a price is agreed', 'We answer within one business day' );
			case 'premium':
				return array( 'Buy now, or pay over 3 to 12 months', 'Make an offer: answered within one business day', 'Secure transfer to your account', 'Checkout by Stripe' );
			case 'priced':
				return array( 'Renewal price shown before you buy', 'Secure checkout by Stripe', 'One account for names, DNS and billing', 'Add several extensions in one click' );
			case 'tools':
				return array( 'Free, no sign-up needed', 'Results come from live DNS and registry data', 'We do not store the names you check', 'Questions? A person answers' );
			case 'market':
				return array( 'Every name is checked before it is listed', 'Buy now, or pay over 3 to 12 months', 'Make an offer: answered within one business day', 'Secure transfer to your account' );
			case 'service':
				return array( 'A fixed quote before any work starts', 'A named person on your project', 'Your domain and files stay yours', 'We reply within one business day' );
			case 'learn':
				return array( 'Written by the brokers who do the deals', 'Checked against live data', 'No jargon, no upsell', 'Ask us if something is unclear' );
			default:
				return array( 'One account for names, DNS and billing', 'Add several extensions in one click', 'Secure checkout by Stripe', 'Real people answer your questions' );
		}
	}
}

if ( ! function_exists( 'db_dr_trust_cards' ) ) {
	/**
	 * Four cards for a context: icon, headline, one line, and the page that backs it up.
	 * Only statements that are true for that situation (the same ones as db_dr_trust_lines()).
	 *
	 * @param string $ctx new | priced | taken | premium.
	 * @return array<int,array{0:string,1:string,2:string,3:string}> icon, headline, line, path.
	 */
	function db_dr_trust_cards( $ctx ) {
		$pay = '/payment-terms/';
		switch ( $ctx ) {
			case 'taken':
				return array(
					array( 'shield', 'In confidence', 'A broker approaches the owner for you.', '/acquire-premium-domain/' ),
					array( 'users', 'Never face to face', 'You deal with the owner directly only if you want to.', '/acquire-premium-domain/' ),
					array( 'lock', 'Secure transfer', 'Once a price is agreed, the name moves to your account.', $pay ),
					array( 'chat', 'We answer', 'A person replies within one business day.', '/request/question/' ),
				);
			case 'premium':
				return array(
					array( 'cart', 'Buy now', 'Or pay over 3 to 12 months.', $pay ),
					array( 'tag', 'Make an offer', 'Answered within one business day.', '/make-an-offer/' ),
					array( 'lock', 'Secure transfer', 'The name moves to your account.', $pay ),
					array( 'shield', 'Checkout by Stripe', 'We never see your card number.', $pay ),
				);
			default:
				return array(
					array( 'tag', 'Renewal price first', 'You see what a name renews at before you buy.', $pay ),
					array( 'lock', 'Secure checkout', 'Card, Apple Pay or Google Pay, by Stripe.', $pay ),
					array( 'users', 'One account', 'Names, DNS and billing in one place.', '/faqs/' ),
					array( 'chat', 'People who answer', 'A person replies within one business day.', '/request/question/' ),
				);
		}
	}
}

if ( ! function_exists( 'db_dr_ctx_trust_html' ) ) {
	/**
	 * The rotating trust line. Without JavaScript every line shows; with it one line shows at a time
	 * and changes every 4 seconds (paused on hover and focus, still with reduced motion).
	 *
	 * @param string $ctx Context, see db_dr_trust_lines().
	 * @return string
	 */
	function db_dr_ctx_trust_html( $ctx = 'new', $label = 'With every domain' ) {
		$GLOBALS['db_dr_has_results'] = true;
		$h = '<ul class="dbtr" data-rot aria-label="' . esc_attr( $label ) . '">';
		foreach ( db_dr_trust_lines( $ctx ) as $i => $t ) {
			$h .= '<li' . ( 0 === $i ? ' class="is-on"' : '' ) . '>' . esc_html( $t ) . '</li>';
		}
		$h .= '</ul>';
		if ( 'With every domain' !== $label || ! in_array( $ctx, array( 'new', 'priced', 'taken', 'premium' ), true ) ) {
			return $h;
		}
		// Search pages: four cards on wide screens, the rotating line on phones.
		$g = '<ul class="dbtc-g">';
		foreach ( db_dr_trust_cards( $ctx ) as $c ) {
			$g .= '<li><a class="dbtc-c" href="' . esc_url( home_url( $c[3] ) ) . '"><span class="dbtc-i" aria-hidden="true">' . ( function_exists( 'db_hc_icon' ) ? db_hc_icon( '=' . $c[0], 22 ) : '' ) . '</span><span class="dbtc-t"><b>' . esc_html( $c[1] ) . '</b><span>' . esc_html( $c[2] ) . '</span></span></a></li>';
		}
		return '<div class="dbtc" role="group" aria-label="' . esc_attr( $label ) . '">' . $g . '</ul>' . $h . '</div>';
	}
}

if ( ! function_exists( 'db_dr_ext_bundle_html' ) ) {
	/**
	 * The name on other extensions, as chips with their price when we have one.
	 *
	 * @param string $sld   Name without the extension.
	 * @param array  $names Rows: array( 'domain' => 'acme.net', 'price' => float|null ).
	 * @param string $mode  'ask' (staging: the team registers it) or 'cart' (add all to the cart).
	 * @param array  $extra Hidden form fields for 'cart' mode.
	 * @return string
	 */
	function db_dr_ext_bundle_html( $sld, array $names, $mode = 'ask', $extra = '' ) {
		if ( count( $names ) < 2 ) {
			return '';
		}
		$total = 0.0;
		$priced = true;
		$chips = '';
		foreach ( $names as $r ) {
			$dot    = strpos( $r['domain'], '.' );
			$chips .= '<li><span class="dbbn-n">' . esc_html( substr( $r['domain'], 0, $dot ) ) . '<b>' . esc_html( substr( $r['domain'], $dot ) ) . '</b></span>'
				. ( isset( $r['price'] ) && null !== $r['price'] ? '<span class="dbbn-p">' . esc_html( db_dr_money( $r['price'] ) ) . '</span>' : '' ) . '</li>';
			if ( isset( $r['price'] ) && null !== $r['price'] ) {
				$total += (float) $r['price'];
			} else {
				$priced = false;
			}
		}
		$list = implode( ',', wp_list_pluck( $names, 'domain' ) );
		$h    = '<div class="dbbn" role="group" aria-label="The same name on other extensions"><p class="dbbn-t"><strong>Also available</strong><span>Book the name on more extensions with one click.</span></p><ul class="dbbn-l">' . $chips . '</ul>';
		if ( 'cart' === $mode ) {
			$h .= '<form method="post" action="' . esc_url( db_dr_url( 'cart' ) ) . '">' . $extra . '<button type="submit" class="dbbn-b" data-burst>Add all ' . count( $names ) . ( $priced ? ' &middot; ' . esc_html( db_dr_money( $total ) ) : '' ) . '</button></form>';
		} else {
			$h .= '<a class="dbbn-b" data-burst href="' . esc_url( add_query_arg( 'domain', $list, home_url( '/acquire-premium-domain/' ) ) ) . '">Ask us to register all ' . count( $names ) . '</a>';
		}
		return $h . '</div>';
	}
}

if ( ! function_exists( 'db_dr_taken_card' ) ) {
	/**
	 * "Already booked": the name, one sentence, Jay Mehta's photo and the way to get it.
	 *
	 * @param string $name       Full domain.
	 * @param string $acquire    URL of the acquire form for it.
	 * @param string $bundle     Optional db_dr_ext_bundle_html() output.
	 * @return string
	 */
	function db_dr_taken_card( $name, $acquire, $bundle = '' ) {
		$GLOBALS['db_dr_has_results'] = true;
		$photo = content_url( '/uploads/2024/04/jaymehta.jpg' );
		return '<div class="dbtk"><div class="dbtk-main"><p class="dbtk-k"><span class="dbtk-dot" aria-hidden="true"></span>Already booked</p>'
			. '<p class="dbtk-name">' . esc_html( $name ) . '</p>'
			. '<p class="dbtk-p">Someone owns this name today. We can ask them to sell it, and negotiate for you.</p>'
			. '<div class="dbtk-who"><img src="' . esc_url( $photo ) . '" width="56" height="56" alt="Jay Mehta, co-founder of Domain Brothers" loading="lazy" decoding="async"><p><strong>Jay Mehta</strong><span>Co-founder, Domain Brothers. 27+ years in domain brokerage.</span></p></div>'
			. '<p class="dbtk-cta"><a class="dbbn-b" data-burst href="' . esc_url( $acquire ) . '">Help me acquire it</a></p></div>'
			. ( '' !== $bundle ? '<div class="dbtk-side">' . $bundle . '</div>' : '' ) . '</div>';
	}
}

if ( ! function_exists( 'db_dr_why_cards_html' ) ) {
	/**
	 * Why register here: four cards with an icon, one line and a link to the Help Center answer,
	 * then the payment marks, then the questions people ask before they register.
	 *
	 * @return string
	 */
	function db_dr_why_cards_html() {
		$GLOBALS['db_dr_has_results'] = true;
		$ic = static function ( $n ) {
			return function_exists( 'db_hc_icon' ) ? db_hc_icon( '=' . $n, 24 ) : '';
		};
		$kb = static function ( $cat, $slug ) {
			return function_exists( 'db_kb_url' ) ? db_kb_url( $cat, $slug ) : home_url( '/faqs/' );
		};
		$cards = array(
			array( 'tag', 'Renewal price shown first', 'You see what a name renews at before you buy, so there is no surprise next year.', $kb( 'registration-and-renewal', 'how-do-domain-renewals-work' ) ),
			array( 'lock', 'Secure checkout', 'Card, Apple Pay or Google Pay, processed by Stripe. We never see your card number.', $kb( 'buying-and-payment-plans', 'what-payment-methods-do-you-accept' ) ),
			array( 'users', 'One account for everything', 'Names, DNS, renewals and premium purchases in one place, signed in with an e-mailed code.', $kb( 'account-and-security', 'how-do-i-sign-in-to-my-account' ) ),
			array( 'chat', 'People who answer', 'Reply to any e-mail from us and a person replies, within one business day.', home_url( '/request/' ) ),
		);
		$h = '<section class="dbwy" aria-labelledby="dbwy-h"><h2 id="dbwy-h">Why register with Domain Brothers</h2><ul class="dbwy-g">';
		foreach ( $cards as $c ) {
			$h .= '<li><a class="dbwy-c" href="' . esc_url( $c[3] ) . '"><span class="dbwy-i">' . $ic( $c[0] ) . '</span><b>' . esc_html( $c[1] ) . '</b><span>' . esc_html( $c[2] ) . '</span><em>Learn more &rarr;</em></a></li>';
		}
		$h .= '</ul>';
		if ( function_exists( 'db_hc_logo' ) ) {
			$h .= '<p class="dbwy-pay" aria-label="Payment methods"><span>Pay with</span>' . db_hc_logo( 'visa', 34 ) . db_hc_logo( 'mastercard', 34 ) . db_hc_logo( 'applepay', 34 ) . db_hc_logo( 'googlepay', 34 ) . db_hc_logo( 'stripe', 34 ) . '</p>';
		}
		$h .= '<ol class="dbwy-steps" aria-label="How it works"><li><b>Search</b><span>Type a name. We check it on every extension we sell.</span></li><li><b>Choose</b><span>Add one name, or the same name on several extensions in one click.</span></li><li><b>Pay and manage</b><span>Check out once, then manage DNS and renewals from your account.</span></li></ol></section>';
		return $h;
	}
}

add_action(
	'wp_footer',
	function () {
		if ( is_admin() || empty( $GLOBALS['db_dr_has_results'] ) ) {
			return;
		}
		echo '<style id="dbfx-css">' . db_dr_resultsui_css() . '</style><script data-no-delay>' . db_dr_resultsui_js() . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	},
	30
);

if ( ! function_exists( 'db_dr_resultsui_css' ) ) {
	/** Styles of the cards, the rotating line, the filter column and the sort menu. */
	function db_dr_resultsui_css() {
		return '
.dbtr{list-style:none;margin:10px 0 18px;padding:0;display:flex;flex-wrap:wrap;gap:8px 22px;font-weight:600;color:#064e3b;background:#d7f5e8;border-radius:14px;padding:14px 18px}
.dbtr li{margin:0;display:flex;align-items:center;gap:8px}.dbtr li:before{content:"\\2713";font-weight:800}
.dbtr.is-rot{position:relative;display:block;min-height:68px;padding:0 18px;overflow:hidden}
.dbtr.is-rot li{position:absolute;left:18px;right:18px;top:0;bottom:0;align-items:center;transform:translateY(110%);pointer-events:none}.dbtr.is-rot.is-ready li{transition:transform .45s ease}
.dbtr.is-rot li.is-on{transform:none;pointer-events:auto}.dbtr.is-rot li.is-out{transform:translateY(-110%)}
@media (prefers-reduced-motion:reduce){.dbtr.is-rot li{transition:none}}
.dbtk{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(0,.85fr);gap:24px;margin:18px 0;padding:clamp(20px,3vw,34px);border-radius:24px;background:linear-gradient(135deg,#fff7ed 0%,#fff 60%);border:1px solid #f1d9bd;box-shadow:0 24px 50px -34px rgba(120,53,15,.5)}
.dbtk-k{display:inline-flex;align-items:center;gap:8px;margin:0 0 6px;padding:5px 12px;border-radius:999px;background:#fde8d2;color:#9a3412;font-size:13px;font-weight:800;letter-spacing:.06em;text-transform:uppercase}
.dbtk-dot{width:8px;height:8px;border-radius:50%;background:#ea580c}
.dbtk-name{margin:6px 0 6px;font-size:clamp(28px,4.4vw,44px);line-height:1.05;font-weight:800;letter-spacing:-.02em;color:#0b1220;overflow-wrap:anywhere}
.dbtk-p{margin:0 0 16px;font-size:17px;color:#475569;max-width:46ch}
.dbtk-who{display:flex;align-items:center;gap:14px;margin:0 0 18px}.dbtk-who img{width:56px;height:56px;border-radius:50%;object-fit:cover;box-shadow:0 0 0 3px #fff,0 6px 16px -6px rgba(11,18,32,.5)}
.dbtk-who p{margin:0;display:grid;gap:2px;font-size:14.5px;color:#64748b}.dbtk-who strong{color:#0b1220;font-size:16px}
.dbtk-cta{margin:0}
.dbbn-b{display:inline-flex;align-items:center;justify-content:center;min-height:50px;padding:0 26px;border:0;border-radius:999px;background:#0b1220;color:#fff!important;font-weight:700;font-size:16px;text-decoration:none!important;cursor:pointer;transition:transform .2s,background .2s}.dbbn-b:hover{background:#1b2a44;transform:translateY(-1px)}.dbbn-b:focus-visible{outline:3px solid #7aa300;outline-offset:3px}
.dbbn{padding:18px;border-radius:18px;background:#fff;border:1px solid #e6eaf0;display:grid;gap:12px;align-content:start}
.dbbn-t{margin:0;display:grid;gap:2px}.dbbn-t span{font-size:14.5px;color:#64748b}
.dbbn-l{list-style:none;margin:0;padding:0;display:flex;flex-wrap:wrap;gap:8px}.dbbn-l li{margin:0;display:inline-flex;align-items:center;gap:8px;padding:7px 12px;border-radius:12px;background:#f4f6fa;font-weight:700;color:#0b1220;font-size:15px}
.dbbn-n b{color:#087443}.dbbn-p{font-weight:600;color:#64748b;font-size:13.5px}
@media (max-width:820px){.dbtk{grid-template-columns:1fr}}
/* filters and sort */
.dbfx{display:grid;grid-template-columns:260px minmax(0,1fr);gap:28px;align-items:start;margin:22px 0}
.dbfx-side{position:sticky;top:96px;max-height:calc(100vh - 112px);overflow:auto;padding:18px;border-radius:18px;border:1px solid #e6eaf0;background:#fff}
body .dbfx-side .dbfx-g h3{margin:0 0 8px;padding:0;font-size:12.5px;line-height:1.3;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#64748b;border:0}.dbfx-g{min-width:0}
.dbfx-g{margin:0 0 18px;padding:0 0 16px;border:0;border-bottom:1px solid #eef1f5}.dbfx-g:last-child{border:0;margin:0;padding:0}
.dbfx-g label{display:flex;align-items:center;gap:10px;padding:6px 2px;font-size:15.5px;color:#1f2937;cursor:pointer}.dbfx-g label small{margin-left:auto;color:#5b6577;font-weight:600}
.dbfx-g input{width:18px;height:18px;accent-color:#0b1220;flex:none}
.dbfx-top{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:0 0 14px;flex-wrap:wrap}.dbfx-count{margin:0;font-weight:700;color:#0b1220}
.dbfx-sort{display:flex;align-items:center;gap:8px;margin-left:auto;white-space:nowrap}.dbfx-sort label{font-size:14px;color:#64748b;white-space:nowrap}.dbfx-sort select{width:auto;max-width:100%}.dbfx-sort select{min-height:42px;padding:0 34px 0 14px;border:1.5px solid #d5dbe4;border-radius:12px;background:#fff;font-size:15px;font-weight:600;color:#0b1220}
.dbfx-reset{border:0;background:none;color:#0f5a63;font-weight:700;cursor:pointer;padding:6px 0;text-decoration:underline}
.dbfx-open{display:none}
.dbfx-main [hidden]{display:none!important}.dbfx-empty{padding:24px;border-radius:16px;background:#f4f6fa;color:#475569}
.dbwy{margin:34px 0 8px;color:#334155}.dbwy h2{margin:0 0 16px;font-size:clamp(22px,2.6vw,30px);line-height:1.15;color:#0b1220;letter-spacing:-.02em}
.dbwy-g{list-style:none;margin:0;padding:0;display:grid;gap:14px;grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr))}
.dbwy-c{display:flex;flex-direction:column;gap:8px;height:100%;padding:20px;border-radius:20px;background:#fff;border:1px solid #e6eaf0;color:#334155!important;text-decoration:none!important;transition:transform .2s,box-shadow .2s}.dbwy-c:hover{transform:translateY(-3px);box-shadow:0 20px 40px -26px rgba(11,18,32,.45)}
.dbwy-c b{font-size:18px;line-height:1.25;color:#0b1220}.dbwy-c span{font-size:15px;line-height:1.5;color:#5b6577}.dbwy-c em{margin-top:auto;font-style:normal;font-weight:700;font-size:14px;color:#0f5a63}
.dbwy-i{display:grid!important;place-items:center;width:44px;height:44px;border-radius:13px;background:#eef6d2;color:#4d6600!important}.dbwy-g li:nth-child(2) .dbwy-i{background:#e3ecff;color:#1d4ed8!important}.dbwy-g li:nth-child(3) .dbwy-i{background:#efe7ff;color:#6d28d9!important}.dbwy-g li:nth-child(4) .dbwy-i{background:#fff1d6;color:#92400e!important}
.dbwy-pay{display:flex;flex-wrap:wrap;align-items:center;gap:14px;margin:18px 0 0;font-size:14px;font-weight:700;color:#64748b}.dbwy-pay .dbhc-logo{width:auto;height:30px}
.dbwy-steps{list-style:none;counter-reset:w;margin:22px 0 0;padding:0;display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(min(100%,230px),1fr))}.dbwy-steps li{counter-increment:w;display:grid;gap:4px;padding:18px 18px 18px 64px;position:relative;border-radius:18px;background:#f4f6fa}.dbwy-steps li:before{content:counter(w);position:absolute;left:18px;top:18px;display:grid;place-items:center;width:34px;height:34px;border-radius:50%;background:#0b1220;color:#b5e61d;font-weight:800}.dbwy-steps b{color:#0b1220}.dbwy-steps span{font-size:15px;color:#5b6577}
/* result rows: name and badges on the left, price in the middle, one action on the right */
body .dbfx-main ul.dbrw-list,body .dbfx-main ul.dbse-list{list-style:none;margin:0 0 22px;padding:0;display:grid;gap:12px}
body .dbfx-main li.dbrw,body .dbfx-main ul.dbse-list>li{display:grid;grid-template-columns:minmax(0,1fr) auto auto;gap:6px 22px;align-items:center;margin:0;padding:18px 22px;border:1px solid #e6eaf0;border-radius:18px;background:#fff;transition:box-shadow .2s,border-color .2s,transform .2s}
body .dbfx-main li.dbrw:hover,body .dbfx-main ul.dbse-list>li:hover{border-color:#c8d0dc;box-shadow:0 16px 36px -24px rgba(11,18,32,.45);transform:translateY(-1px)}
body .dbfx-main li.dbrw--available{border-left:4px solid #1f9d63}body .dbfx-main li.dbrw--unavailable{background:#fafbfc}body .dbfx-main li.dbrw--premium{border-left:4px solid #6d4be0}
body .dbfx-main li.dbrw .dbrw-main{display:grid;gap:4px;min-width:0}
body .dbfx-main li.dbrw .dbrw-name{margin:0;font-size:clamp(19px,2.2vw,24px);line-height:1.2;font-weight:800;color:#0b1220;overflow-wrap:anywhere}
.dbrw-chips{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 2px}.dbrw-chip{display:inline-flex;align-items:center;padding:3px 10px;border-radius:999px;font-size:12px;font-weight:800;letter-spacing:.04em;text-transform:uppercase;background:#eef1f6;color:#475569}
.dbrw-chip--ok{background:#dcf5e7;color:#0b6b3a}.dbrw-chip--prem{background:#ece6ff;color:#4c2fb8}.dbrw-chip--no{background:#eceff3;color:#475569}.dbrw-chip--kind{background:#fff;box-shadow:inset 0 0 0 1px #d5dbe4;color:#475569}
body .dbfx-main li.dbrw .dbrw-price{margin:0;text-align:right;font-size:14px;color:#64748b}body .dbfx-main li.dbrw .dbrw-price b{display:block;font-size:22px;color:#0b1220;font-variant-numeric:tabular-nums}
body .dbfx-main li.dbrw .dbrw-note{margin:0;font-size:13.5px;color:#64748b}
body .dbfx-main li.dbrw .dbrw-ask,body .dbfx-main li.dbrw .dbrw-buy{white-space:nowrap}
@media (max-width:640px){body .dbfx-main li.dbrw,body .dbfx-main ul.dbse-list>li{grid-template-columns:1fr;gap:10px;padding:16px}body .dbfx-main li.dbrw .dbrw-price{text-align:left}}
@media (max-width:900px){.dbfx{grid-template-columns:1fr}.dbfx-open{display:inline-flex;align-items:center;gap:8px;min-height:42px;padding:0 16px;border:1.5px solid #0b1220;border-radius:12px;background:#fff;font-weight:700;cursor:pointer}
.dbfx-side{position:fixed;inset:auto 0 0 0;top:auto;max-height:78vh;z-index:100003;border-radius:22px 22px 0 0;transform:translateY(105%);transition:transform .3s ease;box-shadow:0 -20px 50px rgba(11,18,32,.3);padding:20px 20px 28px}.dbfx.is-sheet .dbfx-side{transform:none}
.dbfx-close{display:block!important;margin:0 0 12px auto}}
.dbfx-close{display:none;border:0;background:#0b1220;color:#fff;border-radius:999px;padding:9px 18px;font-weight:700}
@media (prefers-reduced-motion:reduce){.dbfx-side{transition:none}}
/* trust cards (wide screens); the rotating line stays for phones */
.dbtc{margin:10px 0 18px}.dbtc .dbtr{margin:0}
.dbtc-g{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.dbtc-g li{margin:0}
body .dbtc-c{display:flex;align-items:flex-start;gap:12px;height:100%;padding:14px 16px;border:1px solid #e6eaf0;border-radius:16px;background:#fff;color:#334155!important;text-decoration:none!important;transition:transform .2s,box-shadow .2s,border-color .2s}
body .dbtc-c:hover{transform:translateY(-2px);border-color:#c8d0dc;box-shadow:0 16px 34px -24px rgba(11,18,32,.45)}
body .dbtc-c:focus-visible{outline:3px solid #7aa300;outline-offset:2px}
.dbtc-i{flex:none;display:grid;place-items:center;width:40px;height:40px;border-radius:12px;background:#eef6d2;color:#4d6600}
.dbtc-g li:nth-child(2) .dbtc-i{background:#e3ecff;color:#1d4ed8}.dbtc-g li:nth-child(3) .dbtc-i{background:#efe7ff;color:#6d28d9}.dbtc-g li:nth-child(4) .dbtc-i{background:#fff1d6;color:#92400e}
.dbtc-t{display:grid;gap:2px;min-width:0}.dbtc-t b{font-size:15.5px;line-height:1.25;color:#0b1220}.dbtc-t span{font-size:14px;line-height:1.4;color:#5b6577}
.dbtc .dbtr{display:none}
@media (max-width:1100px){.dbtc-g{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media (max-width:640px){.dbtc-g{display:none}.dbtc .dbtr{display:flex}.dbtc .dbtr.is-rot{display:block}}
@media (prefers-reduced-motion:reduce){body .dbtc-c{transition:none}}
/* compact rows: name and badge on one line, one small action, wider results area */
.dbdr:has(.dbfx),.dbse:has(.dbfx){max-width:1180px}
body .dbfx-main ul.dbrw-list,body .dbfx-main ul.dbse-list{gap:8px;margin-bottom:26px}
body .dbfx-main li.dbrw,body .dbfx-main ul.dbse-list>li{padding:12px 16px 12px 18px;border-radius:14px;gap:6px 18px}
body .dbfx-main li.dbrw .dbrw-main{display:flex;flex-wrap:wrap;align-items:center;gap:4px 12px}
body .dbfx-main li.dbrw .dbrw-name{order:1;font-size:clamp(18px,1.9vw,22px)}
body .dbfx-main li.dbrw .dbrw-chips{order:2;margin:0}
body .dbfx-main li.dbrw .dbrw-note{order:3;flex-basis:100%}
body .dbfx-main li.dbrw a.dbrw-ask,body .dbfx-main li.dbrw .dbrw-buy,body .dbfx-main li.dbrw .dbrw-cart{min-height:42px;padding:0 18px;font-size:15px;border-radius:999px}
body .dbfx-main li.dbrw--unavailable a.dbrw-ask{border-width:1.5px;font-weight:600}
.dbrw-chip{padding:2px 9px;font-size:11px}
body .dbfx-main h2.dbdr-sub,body .dbfx-main h3.dbdr-sub{margin:6px 0 10px;font-size:20px}
body .dbfx-main .dbdr-help,body .dbfx-main .dbse-help{margin:0 0 12px}
@media (max-width:640px){
.dbfx-top{flex-wrap:nowrap;gap:10px;margin-bottom:10px}.dbfx-count{font-size:14px;white-space:nowrap}
.dbfx-sort label{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)}.dbfx-sort{margin-left:auto}.dbfx-sort select{min-height:40px;font-size:14px;padding:0 28px 0 10px}
.dbfx{margin-top:10px}
body .dbfx-main li.dbrw a.dbrw-ask,body .dbfx-main li.dbrw .dbrw-buy,body .dbfx-main li.dbrw .dbrw-cart{width:100%;justify-content:center}
}
';
	}
}

if ( ! function_exists( 'db_dr_resultsui_js' ) ) {
	/** Rotation of the trust line, and the filter column and sort menu built from the rows on the page. */
	function db_dr_resultsui_js() {
		return <<<'JS'
(function(){
var rm=window.matchMedia&&matchMedia("(prefers-reduced-motion: reduce)").matches;
/* Rotating trust line: one line at a time, on every width. */
[].forEach.call(document.querySelectorAll(".dbtr[data-rot]"),function(ul){
  var li=[].slice.call(ul.children);if(li.length<2){return;}
  ul.classList.add("is-rot");setTimeout(function(){ul.classList.add("is-ready");},120);var i=0,t,paused=false;
  function step(){if(paused||document.hidden){return;}var o=li[i];i=(i+1)%li.length;var n=li[i];o.classList.add("is-out");o.classList.remove("is-on");n.classList.remove("is-out");n.classList.add("is-on");setTimeout(function(){o.classList.remove("is-out");},500);}
  t=setInterval(step,4000);
  ul.addEventListener("mouseenter",function(){paused=true;});ul.addEventListener("mouseleave",function(){paused=false;});
  ul.addEventListener("focusin",function(){paused=true;});ul.addEventListener("focusout",function(){paused=false;});
});
/* Filters and sort. */
var lists=[].slice.call(document.querySelectorAll("ul.dbrw-list,ul.dbse-list"));
var rows=[];
lists.forEach(function(ul){var kind=ul.classList.contains("dbrw-list--ideas")?"var":ul.classList.contains("dbrw-list--prem")||ul.classList.contains("dbse-list")?"prem":"same";
  [].forEach.call(ul.children,function(li){var nm=li.querySelector(".dbrw-name,.dbse-dn");if(!nm){return;}var txt=nm.textContent.trim().toLowerCase();var dot=txt.indexOf(".");
    var p=li.querySelector(".dbrw-price b,.dbse-price");var pv=p?parseFloat(p.textContent.replace(/[^0-9.]/g,"")):NaN;
    var st=li.classList.contains("dbrw--available")?"avail":li.classList.contains("dbrw--unavailable")?"taken":li.classList.contains("dbrw--premium")||kind==="prem"?"prem":"unk";
    rows.push({el:li,ul:ul,i:rows.length,tld:dot<0?"":txt.slice(dot),sld:dot<0?txt:txt.slice(0,dot),kind:kind,st:st,price:pv});});});
rows.forEach(function(r){var m=r.el.querySelector(".dbrw-main");if(!m||m.querySelector(".dbrw-chips,.dbrw-tags")){return;}var c=document.createElement("p");c.className="dbrw-chips";
  function chip(t,k){var s=document.createElement("span");s.className="dbrw-chip dbrw-chip--"+k;s.textContent=t;c.appendChild(s);}
  chip(r.st==="avail"?"Available":r.st==="taken"?"Already booked":r.st==="prem"?"Premium":"Not checked",r.st==="avail"?"ok":r.st==="prem"?"prem":"no");
  if(r.kind!=="same"){chip(r.kind==="var"?"Variation":"Premium listing","kind");}
  if(r.sld.length<=6){chip("Short","kind");}
  m.insertBefore(c,m.firstChild);
  var nt=m.querySelector(".dbrw-note"),sp=nt&&nt.querySelector(".dbrw-state");if(sp&&nt.children.length===1&&nt.textContent.trim()===sp.textContent.trim()){nt.hidden=true;}});
if(rows.length<4){return;}
var first=lists[0];var anchor=first.previousElementSibling;while(anchor&&!/^H[23]$/.test(anchor.tagName)&&anchor.previousElementSibling&&!anchor.classList.contains("dbdr-help")){anchor=anchor.previousElementSibling;}
var startEl=first;var p=first.previousElementSibling;while(p&&(/^H[23]$/.test(p.tagName)||p.classList.contains("dbdr-help")||p.classList.contains("dbse-help"))){startEl=p;p=p.previousElementSibling;}
var wrap=document.createElement("div");wrap.className="dbfx";
var side=document.createElement("aside");side.className="dbfx-side";side.setAttribute("aria-label","Filter results");
var main=document.createElement("div");main.className="dbfx-main";
startEl.parentNode.insertBefore(wrap,startEl);wrap.appendChild(side);wrap.appendChild(main);
/* move every block from startEl up to (not including) the FAQ into main */
var node=startEl,stop=null;
var kids=[];var cur=startEl;while(cur&&cur!==wrap){var nx=cur.nextSibling;kids.push(cur);cur=nx;if(cur&&cur.nodeType===1&&(cur.classList.contains("dbrw-faq")||cur.id==="dbrw-faq"||cur.matches("section.dbrw-faq,.dbdr-faq,.dbse-more,form.dbse-form"))){break;}}
kids.forEach(function(k){if(k!==wrap){main.appendChild(k);}});
function uniq(a){return a.filter(function(v,i){return a.indexOf(v)===i;});}
var tlds=uniq(rows.map(function(r){return r.tld;}).filter(Boolean));
var has={avail:rows.some(function(r){return r.st==="avail";}),taken:rows.some(function(r){return r.st==="taken";}),prem:rows.some(function(r){return r.st==="prem";}),prices:rows.some(function(r){return !isNaN(r.price);}),vars:rows.some(function(r){return r.kind==="var";})};
function cnt(f){return rows.filter(f).length;}
function box(g,val,label,n,on){return '<label><input type="checkbox" data-g="'+g+'" value="'+val+'"'+(on?' checked':'')+'> <span>'+label+'</span><small>'+n+'</small></label>';}
var h='<button type="button" class="dbfx-close">Done</button>';
h+='<fieldset class="dbfx-g"><h3>Availability</h3>';
if(has.avail){h+=box("st","avail","Available",cnt(function(r){return r.st==="avail";}),true);}
if(has.prem){h+=box("st","prem","Premium listings",cnt(function(r){return r.st==="prem";}),true);}
if(has.taken){h+=box("st","taken","Already booked",cnt(function(r){return r.st==="taken";}),true);}
h+=box("st","unk","Not checked",cnt(function(r){return r.st==="unk";}),true)+'</fieldset>';
h+='<fieldset class="dbfx-g"><h3>Extension</h3>';tlds.slice(0,14).forEach(function(t){h+=box("tld",t,t,cnt(function(r){return r.tld===t;}),true);});h+='</fieldset>';
h+='<fieldset class="dbfx-g"><h3>Kind of match</h3>'+box("kind","same","Same name, other extensions",cnt(function(r){return r.kind==="same";}),true);
if(has.vars){h+=box("kind","var","Variations and similar meaning",cnt(function(r){return r.kind==="var";}),true);}
if(has.prem){h+=box("kind","prem","Premium names",cnt(function(r){return r.kind==="prem";}),true);}h+='</fieldset>';
h+='<fieldset class="dbfx-g"><h3>Name</h3>'+box("opt","short","Short: 8 letters or fewer",cnt(function(r){return r.sld.length<=8;}),false)+box("opt","nohy","No hyphens or digits",cnt(function(r){return !/[-0-9]/.test(r.sld);}),false)+'</fieldset>';
h+='<button type="button" class="dbfx-reset">Reset filters</button>';
side.innerHTML=h;
var top=document.createElement("div");top.className="dbfx-top";
top.innerHTML='<button type="button" class="dbfx-open" aria-expanded="false">Filters</button><p class="dbfx-count" role="status" aria-live="polite"></p><div class="dbfx-sort"><label for="dbfx-s">Sort by</label><select id="dbfx-s"><option value="best">Best match</option>'+(has.prices?'<option value="pa">Price: low to high</option><option value="pd">Price: high to low</option>':'')+'<option value="len">Name length: short first</option><option value="az">Name: A to Z</option><option value="ext">Extension</option></select></div>';
wrap.parentNode.insertBefore(top,wrap);
var empty=document.createElement("p");empty.className="dbfx-empty";empty.hidden=true;empty.textContent="No names match these filters. Reset the filters to see everything.";main.appendChild(empty);
function checked(g){return [].filter.call(side.querySelectorAll('input[data-g="'+g+'"]'),function(i){return i.checked;}).map(function(i){return i.value;});}
function apply(){var st=checked("st"),tl=checked("tld"),kd=checked("kind"),short=side.querySelector('input[value="short"]').checked,nohy=side.querySelector('input[value="nohy"]').checked,n=0;
  rows.forEach(function(r){var ok=st.indexOf(r.st)>-1&&(!r.tld||tl.indexOf(r.tld)>-1)&&kd.indexOf(r.kind)>-1&&(!short||r.sld.length<=8)&&(!nohy||!/[-0-9]/.test(r.sld));r.el.hidden=!ok;if(ok){n++;}});
  top.querySelector(".dbfx-count").textContent=n+(n===1?" name":" names");empty.hidden=n>0;
  /* hide section headings whose list is empty */
  lists.forEach(function(ul){var any=[].some.call(ul.children,function(li){return !li.hidden;});ul.hidden=!any;var p=ul.previousElementSibling;while(p&&(/^H[23]$/.test(p.tagName)||/(dbdr|dbse)-help$/.test(p.className))){p.hidden=!any;p=p.previousElementSibling;}});}
function rk(r){return r.st==="prem"?0:r.st==="avail"?1:r.st==="unk"?2:3;}
function sort(){var v=top.querySelector("select").value;lists.forEach(function(ul){var items=rows.filter(function(r){return r.ul===ul;});
  items.sort(function(a,b){switch(v){case"pa":return (isNaN(a.price)?1e9:a.price)-(isNaN(b.price)?1e9:b.price)||a.i-b.i;case"pd":return (isNaN(b.price)?-1:b.price)-(isNaN(a.price)?-1:a.price)||a.i-b.i;case"len":return a.sld.length-b.sld.length||a.i-b.i;case"az":return a.sld.localeCompare(b.sld)||a.tld.localeCompare(b.tld);case"ext":return a.tld.localeCompare(b.tld)||a.i-b.i;default:return rk(a)-rk(b)||a.i-b.i;}});
  items.forEach(function(r){ul.appendChild(r.el);});});}
side.addEventListener("change",apply);top.querySelector("select").addEventListener("change",sort);
side.querySelector(".dbfx-reset").addEventListener("click",function(){[].forEach.call(side.querySelectorAll("input"),function(i){i.checked=i.dataset.g!=="opt";});top.querySelector("select").value="best";sort();apply();});
var open=top.querySelector(".dbfx-open");function sheet(on){wrap.classList.toggle("is-sheet",on);open.setAttribute("aria-expanded",on?"true":"false");}
open.addEventListener("click",function(){sheet(true);});side.querySelector(".dbfx-close").addEventListener("click",function(){sheet(false);});
document.addEventListener("keydown",function(e){if(e.key==="Escape"){sheet(false);}});
sort();apply();
/* every same-name row is taken: show the available close names first */
(function(){var ideas=document.querySelector("ul.dbrw-list--ideas"),same=lists[0];
if(!ideas||same===ideas||rows.some(function(r){return r.ul===same&&r.st!=="taken";})){return;}
function isHead(n){return n&&(/^H[23]$/.test(n.tagName)||/(dbdr|dbse)-help$/.test(n.className));}
var blk=[ideas],p=ideas.previousElementSibling;while(isHead(p)){blk.unshift(p);p=p.previousElementSibling;}
var at=same,h=same.previousElementSibling;while(isHead(h)){at=h;h=h.previousElementSibling;}
blk.forEach(function(n){at.parentNode.insertBefore(n,at);});})();
})();
JS;
	}
}
