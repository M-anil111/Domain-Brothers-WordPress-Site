<?php
/**
 * The EPP code guide (/epp-guidelines/): a tab for each registrar with the steps to unlock the
 * domain and get the authorization code, a universal tab for any other registrar, then what to do
 * with the code. Registrar names are plain text here, never links. The steps are typical: menus
 * change, so every tab says what to look for in plain words as well.
 *
 * db_pages_epp_layout() (db-pages-block.php) calls db_epp_guide_html() when this file is loaded.
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'db_epp_registrars' ) ) {
	/**
	 * Registrar tabs: key => array( label, mark file or '', steps[], note ).
	 *
	 * @return array<string,array>
	 */
	function db_epp_registrars() {
		return array(
			'godaddy'  => array( 'GoDaddy', array(
				'Sign in and open your domain list (My Products, then Domains).',
				'Pick the domain and open its settings (Manage, then Domain Settings).',
				'Under Additional Settings, turn off Domain Lock (Transfer lock).',
				'Choose "Get authorization code". The code is sent to the registrant e-mail address.',
				'Turn off domain privacy if the transfer asks for a public registrant e-mail.',
			), 'The registrant e-mail must be current, because approvals and the code are sent there.' ),
			'namecheap' => array( 'Namecheap', array(
				'Sign in and open Domain List.',
				'Click Manage next to the domain.',
				'In the Domain tab, switch Domain Lock off (Transfer lock or Registrar lock).',
				'Find "Auth Code" and choose "Get auth code" or "Auth Code".',
				'The code is e-mailed to the registrant address.',
			), 'If you use their privacy service, keep it on: the new registrar can still use the e-mail on file.' ),
			'squarespace' => array( 'Squarespace Domains (formerly Google Domains)', array(
				'Sign in and open the Domains panel.',
				'Select the domain, then Transfer or Domain Settings.',
				'Unlock the domain (Transfer lock).',
				'Choose "Get authorization code" and copy the code shown or sent to you.',
				'Check that the registrant e-mail address is yours and confirmed.',
			), 'Domains moved from Google Domains keep the same steps under the Squarespace name.' ),
			'ionos'    => array( 'IONOS (1&1)', array(
				'Sign in and open Domains and SSL.',
				'Choose the domain and open its Settings.',
				'Under Transfer lock, switch the lock off.',
				'Select "Show authorization code" (also called the transfer or EPP code).',
				'Copy the code. It may be shown on screen or e-mailed.',
			), 'Some country extensions use a different transfer method: check the rules for the extension first.' ),
			'bluehost' => array( 'Bluehost', array(
				'Sign in and open Domains.',
				'Pick the domain and open its Settings.',
				'Turn off the Domain lock (Transfer lock).',
				'Request the transfer authorization code (EPP code). It is e-mailed to the registrant address.',
				'Make sure WHOIS privacy does not hide the only contact e-mail.',
			), 'A domain registered or moved in the last 60 days cannot be transferred yet.' ),
			'hostinger' => array( 'Hostinger', array(
				'Sign in and open Domains, then the domain.',
				'Open Transfer (or Domain Settings) for the domain.',
				'Disable the Domain lock.',
				'Select the option to get the authorization code (EPP code).',
				'Copy it. It is shown on screen and sent to the registrant e-mail.',
			), 'Keep the nameservers as they are until the transfer finishes, so the site stays online.' ),
			'wix'      => array( 'Wix', array(
				'Sign in and open Domains.',
				'Click the three dots next to the domain, then Transfer Away from Wix.',
				'Confirm that you want to move the domain. The lock is released for you.',
				'Choose "Get authorization code". The code is e-mailed to the owner of the domain.',
			), 'Wix may ask you to confirm by e-mail first. Check the spam folder.' ),
			'netsol'   => array( 'Network Solutions', array(
				'Sign in to Account Manager and open My Domain Names.',
				'Select the domain, then choose Edit Domain Lock or Transfer.',
				'Turn the lock off.',
				'Choose "Get EPP code" or "Authorization code" in the transfer section.',
				'The code is e-mailed to the registrant. Approve the e-mail if asked.',
			), 'Accounts with an account-protection PIN may need that PIN to release the code.' ),
			'cloudflare' => array( 'Cloudflare Registrar', array(
				'Sign in and open Domain Registration, then Manage Domains.',
				'Select the domain and choose Configuration.',
				'Turn off the Registrar lock.',
				'Choose "Transfer out" and copy the authorization code shown.',
			), 'Cloudflare shows the code on screen: copy it at once, it is long.' ),
			'any'      => array( 'Any other registrar', array(
				'Sign in to the account where the domain is registered.',
				'Open the domain list, then the settings of the domain you want to move.',
				'Look for "Domain lock", "Registrar lock" or "Transfer lock" and switch it off.',
				'Look for "Authorization code", "EPP code", "Auth code" or "Transfer key" and request it.',
				'Check the registrant e-mail address. Most registrars send the code there.',
				'If you cannot find it, search the registrar\'s help for "authorization code", or ask their support to send it.',
			), 'The words differ, but every registrar has these two switches: lock off, code out.' ),
		);
	}
}

if ( ! function_exists( 'db_epp_guide_html' ) ) {
	/**
	 * Whole page body of the EPP guide.
	 *
	 * @param string $title        Page title.
	 * @param string $transfer_url Where "start the transfer" goes.
	 * @return string
	 */
	function db_epp_guide_html( $title, $transfer_url ) {
		$GLOBALS['db_dr_has_results'] = false;
		$base  = function_exists( 'plugins_url' ) ? plugins_url( 'assets/hosting/', __FILE__ ) : '';
		$tabs  = '';
		$panes = '';
		$ld    = array();
		$i     = 0;
		foreach ( db_epp_registrars() as $key => $r ) {
			$on    = 0 === $i;
			$tabs .= '<button type="button" role="tab" class="dbep-tab' . ( $on ? ' is-on' : '' ) . '" id="dbep-t-' . esc_attr( $key ) . '" aria-controls="dbep-p-' . esc_attr( $key ) . '" aria-selected="' . ( $on ? 'true' : 'false' ) . '"' . ( $on ? '' : ' tabindex="-1"' ) . '>' . esc_html( preg_replace( '/ \(.*\)$/', '', $r[0] ) ) . '</button>';
			$steps = '';
			$howto = array();
			foreach ( $r[1] as $n => $st ) {
				$steps  .= '<li>' . esc_html( $st ) . '</li>';
				$howto[] = array( '@type' => 'HowToStep', 'position' => $n + 1, 'name' => $st, 'text' => $st );
			}
			$panes .= '<div role="tabpanel" class="dbep-pane' . ( $on ? ' is-on' : '' ) . '" id="dbep-p-' . esc_attr( $key ) . '" aria-labelledby="dbep-t-' . esc_attr( $key ) . '"' . ( $on ? '' : ' hidden' ) . '><h3>Get your EPP code from ' . esc_html( $r[0] ) . '</h3><ol class="dbep-steps">' . $steps . '</ol><p class="dbep-note"><strong>Good to know:</strong> ' . esc_html( $r[2] ) . '</p></div>';
			if ( 'any' !== $key ) {
				$ld[] = array( '@type' => 'HowTo', 'name' => 'How to get your EPP code from ' . $r[0], 'step' => $howto, 'totalTime' => 'PT10M' );
			}
			$i++;
		}
		$css = function_exists( 'db_hc_css' ) ? db_hc_css() : '';
		$h   = $css . db_epp_css() . '<div class="dbhc"><section class="dbhc-hero" style="margin-top:20px"><div><p class="dbhc-eye">Transfers</p><h1>' . esc_html( $title ) . '</h1><p class="dbhc-tag">Get the code. Move the name.</p>'
			. '<p class="dbhc-lead">An EPP code (also called an authorization or auth code) is the password your current registrar issues so a domain can move to another registrar. Choose where your domain is today for the exact steps.</p>'
			. '<div class="dbhc-cta-row"><a class="dbhc-btn" href="#dbep-guide">Choose your registrar</a><a class="dbhc-btn dbhc-btn--ghost" href="' . esc_url( $transfer_url ) . '">Start a transfer</a></div>'
			. '<ul class="dbhc-chips"><li>' . db_hc_icon( '=key', 16 ) . 'Unlock the domain</li><li>' . db_hc_icon( '=mail', 16 ) . 'Get the code</li><li>' . db_hc_icon( '=shield', 16 ) . 'Send it securely</li></ul></div>'
			. '<div class="dbhc-photo"><img src="' . esc_url( $base . 'ssl.webp' ) . '" srcset="' . esc_url( $base . 'ssl-640.webp' ) . ' 640w, ' . esc_url( $base . 'ssl.webp' ) . ' 1200w" sizes="(max-width:900px) 92vw, 560px" width="1200" height="900" alt="Blue network cables in a server rack, a picture of the connection a domain transfer moves between registrars" fetchpriority="high" decoding="async"></div></section>'
			. '<section class="dbhc-sec" id="dbep-guide"><div class="dbhc-head"><h2>How to get your EPP code, by registrar</h2><p class="dbhc-sub">The menus change from time to time. Each tab says what to look for, so you can find it even if the names differ.</p></div>'
			. '<div class="dbep"><div class="dbep-tabs" role="tablist" aria-label="Registrars">' . $tabs . '</div>' . $panes . '</div></section>'
			. '<section class="dbhc-sec dbhc-sec--band"><div class="dbhc-head"><h2>Before you send the code</h2></div><ul class="dbhc-tiles">'
			. '<li class="dbhc-tile"><span class="dbhc-ic">' . db_hc_icon( '=refresh', 24 ) . '</span><b>The name is over 60 days old</b><span class="dbhc-tx">A new registration or a recent transfer cannot move for 60 days.</span></li>'
			. '<li class="dbhc-tile"><span class="dbhc-ic">' . db_hc_icon( '=lock', 24 ) . '</span><b>The lock is off</b><span class="dbhc-tx">A locked domain refuses every transfer, even with a correct code.</span></li>'
			. '<li class="dbhc-tile"><span class="dbhc-ic">' . db_hc_icon( '=mail', 24 ) . '</span><b>The e-mail is current</b><span class="dbhc-tx">Codes and approvals go to the registrant address on file.</span></li>'
			. '<li class="dbhc-tile"><span class="dbhc-ic">' . db_hc_icon( '=shield', 24 ) . '</span><b>The code goes only to us</b><span class="dbhc-tx">Use our form. Codes we receive are stored encrypted and erased after 30 days.</span></li></ul></section>'
			. '<section class="dbhc-sec"><div class="dbhc-head"><h2>Next steps</h2></div><ul class="dbhc-links">'
			. '<li><a class="dbhc-link" href="' . esc_url( $transfer_url ) . '"><span class="dbhc-ic">' . db_hc_icon( '=refresh', 24 ) . '</span><b>Transfer a domain to us</b><span class="dbhc-tx">Send the code through our secure form and we handle the move.</span><span class="dbhc-go"><em></em><span>Open ' . db_hc_icon( '=arrow', 18 ) . '</span></span></a></li>'
			. '<li><a class="dbhc-link" href="' . esc_url( home_url( '/domain-tools/whois-lookup/' ) ) . '"><span class="dbhc-ic">' . db_hc_icon( '=globe', 24 ) . '</span><b>Check the registrar and dates</b><span class="dbhc-tx">Our free WHOIS lookup shows who the registrar is and when the name was registered.</span><span class="dbhc-go"><em></em><span>Open ' . db_hc_icon( '=arrow', 18 ) . '</span></span></a></li>'
			. '<li><a class="dbhc-link" href="' . esc_url( home_url( '/domain-tools/dns-lookup/' ) ) . '"><span class="dbhc-ic">' . db_hc_icon( '=stack', 24 ) . '</span><b>Copy your DNS records first</b><span class="dbhc-tx">Keep website and e-mail running by noting your records before the move.</span><span class="dbhc-go"><em></em><span>Open ' . db_hc_icon( '=arrow', 18 ) . '</span></span></a></li>'
			. '<li><a class="dbhc-link" href="' . esc_url( function_exists( 'db_rf_url' ) ? db_rf_url( 'question' ) : home_url( '/contact-us/' ) ) . '"><span class="dbhc-ic">' . db_hc_icon( '=chat', 24 ) . '</span><b>Stuck? Ask a person</b><span class="dbhc-tx">Tell us the registrar and what you see. We reply within one business day.</span><span class="dbhc-go"><em></em><span>Open ' . db_hc_icon( '=arrow', 18 ) . '</span></span></a></li></ul></section>'
			. ( function_exists( 'db_kb_faq_html' ) ? db_kb_faq_html( 'epp-guidelines', 8, 'EPP code questions' ) : '' )
			. '<p class="dbhc-fine">For the technical background, read ICANN\'s <a href="https://www.icann.org/resources/pages/transfer-policy-2016-06-01-en" rel="noopener">Transfer Policy</a>.</p></div>'
			. '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => array_slice( $ld, 0, 3 ) ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>';
		// Tabs: arrow keys, Home and End move between them; the first tab is open without JavaScript.
		$h .= '<script data-no-delay>(function(){var w=document.querySelector(".dbep");if(!w){return;}var t=[].slice.call(w.querySelectorAll(".dbep-tab")),p=[].slice.call(w.querySelectorAll(".dbep-pane"));'
			. 'function show(i,f){t.forEach(function(b,k){var on=k===i;b.classList.toggle("is-on",on);b.setAttribute("aria-selected",on?"true":"false");b.tabIndex=on?0:-1;p[k].hidden=!on;p[k].classList.toggle("is-on",on);});if(f){t[i].focus();}}'
			. 't.forEach(function(b,i){b.addEventListener("click",function(){show(i,false);});b.addEventListener("keydown",function(e){var k=e.key,n=i;if(k==="ArrowRight"||k==="ArrowDown"){n=(i+1)%t.length;}else if(k==="ArrowLeft"||k==="ArrowUp"){n=(i-1+t.length)%t.length;}else if(k==="Home"){n=0;}else if(k==="End"){n=t.length-1;}else{return;}e.preventDefault();show(n,true);});});'
			. 'var m=location.hash.match(/^#dbep-t-(.+)$/);if(m){var x=t.findIndex(function(b){return b.id==="dbep-t-"+m[1];});if(x>-1){show(x,false);}}})();</script>';
		return $h;
	}
}

if ( ! function_exists( 'db_epp_css' ) ) {
	function db_epp_css() {
		return '<style>.dbep{margin:0 auto;max-width:980px}.dbep-tabs{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 18px}.dbep-tab{min-height:46px;padding:0 20px;border:1.5px solid #d5dbe4;border-radius:999px;background:#fff;color:#0b1220;font:inherit;font-weight:700;cursor:pointer;transition:background .2s,color .2s,border-color .2s}.dbep-tab:hover{border-color:#0b1220}.dbep-tab.is-on{background:#0b1220;color:#fff;border-color:#0b1220}.dbep-tab:focus-visible{outline:3px solid #7aa300;outline-offset:3px}'
			. '.dbep-pane{padding:clamp(22px,3vw,36px);border-radius:28px;background:#fff;border:1px solid #e6eaf0;box-shadow:0 24px 50px -36px rgba(11,18,32,.5)}.dbep-pane h3{margin:0 0 16px;font-size:clamp(20px,2.4vw,26px);line-height:1.2;color:#0b1220}'
			. '.dbep-steps{list-style:none;counter-reset:e;margin:0 0 18px;padding:0;display:grid;gap:12px}.dbep-steps li{counter-increment:e;position:relative;padding:14px 16px 14px 62px;border-radius:16px;background:#f4f6fa;font-size:17px;line-height:1.5;color:#1f2937}.dbep-steps li:before{content:counter(e);position:absolute;left:16px;top:12px;display:grid;place-items:center;width:32px;height:32px;border-radius:50%;background:#0b1220;color:#b5e61d;font-weight:800}'
			. '.dbep-note{margin:0;padding:14px 18px;border-radius:14px;background:#eef6d2;color:#3f5200;font-size:15.5px}'
			. '@media (max-width:640px){.dbep-tabs{flex-wrap:nowrap;overflow-x:auto;padding-bottom:6px;scrollbar-width:thin}.dbep-tab{flex:none}.dbep-steps li{padding-left:56px}}</style>';
	}
}
