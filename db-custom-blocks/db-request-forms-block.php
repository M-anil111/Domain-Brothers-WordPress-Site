<?php
/**
 * Request forms: one short form for each thing a visitor may need to ask for, instead of sending
 * everyone to the general contact page.
 *
 *   /request/hosting-advice/     help choosing a hosting plan
 *   /request/server-quote/       a VPS or dedicated server sized for them
 *   /request/email-setup/        business e-mail (Google Workspace or Microsoft 365) set up and moved
 *   /request/website-migration/  moving a website to us
 *   /request/domain-bulk-quote/  many names at once: buying, registering, transferring
 *   /request/partnership/        resellers, agencies, affiliates, press
 *
 * Every submission is saved in Tools > Form entries first (a failed e-mail never loses a request),
 * then e-mailed to the team, with a copy of the answers to the visitor. Spam: honeypot, Turnstile
 * when it is on, a per-address limit, same-origin check. A signed-in visitor's e-mail is filled in.
 * The pages are not indexed (nothing to rank for) and are never cached.
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'db_rf_forms' ) ) {
	/**
	 * Form definitions. Field types: text, email, tel, url, textarea, select, checks.
	 *
	 * @return array<string,array>
	 */
	function db_rf_forms() {
		$visits = array( 'Just starting', 'Under 10,000 a month', '10,000 to 100,000 a month', '100,000 to 1 million a month', 'Over 1 million a month', 'Not sure' );
		$panels = array( 'No control panel', 'cPanel', 'Plesk', 'DirectAdmin', 'Webuzo', 'Not sure' );
		return array(
			'hosting-advice'    => array(
				'title'   => 'Help me choose a hosting plan',
				'lead'    => 'Tell us what you are building. A person replies within one business day with the plan that fits, and why.',
				'subject' => 'Hosting advice request',
				'image'   => 'hosting/shared',
				'fields'  => array(
					array( 'what', 'select', 'What are you building?', true, array( 'A business website', 'A blog or portfolio', 'A WordPress site', 'An online store', 'A web app or API', 'A Windows or .NET application', 'E-mail only', 'Not sure yet' ) ),
					array( 'visits', 'select', 'Visitors you expect', false, $visits ),
					array( 'domain', 'text', 'Your domain, if you have one', false, array(), 'yourbrand.com' ),
					array( 'host', 'text', 'Where it is hosted now', false, array(), 'Leave empty for a new site' ),
					array( 'budget', 'select', 'Monthly budget', false, array( 'Under $5', '$5 to $20', '$20 to $100', 'Over $100', 'Not sure' ) ),
					array( 'notes', 'textarea', 'Anything we should know', false, array(), 'Software you use, deadlines, questions' ),
				),
			),
			'server-quote'      => array(
				'title'   => 'Get a VPS or dedicated server quote',
				'lead'    => 'Describe the workload. We size the server, set up the control panel and send you a clear price.',
				'subject' => 'Server quote request',
				'image'   => 'servers/dedicated',
				'fields'  => array(
					array( 'type', 'select', 'Which kind of server?', true, array( 'Linux VPS', 'Managed VPS', 'Windows VPS', 'Dedicated server', 'Not sure' ) ),
					array( 'os', 'select', 'Operating system', false, array( 'Ubuntu', 'CentOS', 'AlmaLinux', 'Windows Server', 'Not sure' ) ),
					array( 'panel', 'select', 'Control panel', false, $panels ),
					array( 'size', 'text', 'Size you have in mind', false, array(), 'For example 4 vCPU, 8 GB RAM, 160 GB disk' ),
					array( 'visits', 'select', 'Traffic or users', false, $visits ),
					array( 'extras', 'checks', 'Also needed', false, array( 'Backups', 'Managed by your team', 'A second IP address', 'Migration help' ) ),
					array( 'notes', 'textarea', 'What will it run?', true, array(), 'Sites, apps, databases, how many' ),
				),
			),
			'email-setup'       => array(
				'title'   => 'Set up business e-mail on my domain',
				'lead'    => 'Google Workspace or Microsoft 365, set up on your domain and your existing mail moved over, without a gap in delivery.',
				'subject' => 'Business e-mail setup request',
				'image'   => 'email/google-workspace',
				'fields'  => array(
					array( 'suite', 'select', 'Which suite?', true, array( 'Google Workspace', 'Microsoft 365', 'Not sure, advise me' ) ),
					array( 'domain', 'text', 'Your domain', true, array(), 'yourbrand.com' ),
					array( 'boxes', 'text', 'Number of mailboxes', true, array(), 'For example 5' ),
					array( 'from', 'text', 'Current e-mail provider', false, array(), 'Where your mail is today' ),
					array( 'move', 'checks', 'Should we also', false, array( 'Move existing mail', 'Set up on phones and laptops', 'Add spam and security rules' ) ),
					array( 'notes', 'textarea', 'Anything we should know', false ),
				),
			),
			'website-migration' => array(
				'title'   => 'Move my website to Domain Brothers',
				'lead'    => 'We copy your site, check it on the new server and switch over only when everything works. Nothing goes offline.',
				'subject' => 'Website migration request',
				'image'   => 'hosting/wordpress',
				'fields'  => array(
					array( 'domain', 'text', 'Website address', true, array(), 'yourbrand.com' ),
					array( 'host', 'text', 'Where it is hosted now', false, array(), 'For example GoDaddy' ),
					array( 'platform', 'select', 'What it runs on', false, array( 'WordPress', 'WooCommerce', 'Custom PHP', 'ASP.NET', 'A website builder', 'Not sure' ) ),
					array( 'what', 'checks', 'What should we move?', true, array( 'The website', 'E-mail mailboxes', 'DNS records', 'The domain name itself' ) ),
					array( 'notes', 'textarea', 'Anything we should know', false, array(), 'Size, traffic, deadlines. Please do not send passwords here.' ),
				),
			),
			'domain-bulk-quote' => array(
				'title'   => 'Quote for many domain names',
				'lead'    => 'Buying, registering or transferring a list of names? Send it once and get one answer with the prices.',
				'subject' => 'Bulk domain request',
				'image'   => 'hosting-plans',
				'fields'  => array(
					array( 'goal', 'select', 'What do you need?', true, array( 'Buy premium names', 'Register new names', 'Transfer names to us', 'Sell names through us', 'Something else' ) ),
					array( 'names', 'textarea', 'Your names, one per line', true, array(), "example.com\nexample.net" ),
					array( 'budget', 'select', 'Budget for the whole list', false, array( 'Under $1,000', '$1,000 to $10,000', '$10,000 to $100,000', 'Over $100,000', 'Not sure' ) ),
					array( 'notes', 'textarea', 'Anything we should know', false ),
				),
			),
			'question'          => array(
				'title'   => 'Ask a question',
				'lead'    => 'Not in the Help Center? Ask us. A person answers by e-mail within one business day, and good questions become new answers there.',
				'subject' => 'Question for the Help Center',
				'image'   => 'hosting-plans',
				'fields'  => array(
					array( 'topic', 'select', 'What is it about?', true, array( 'Domains and names', 'Premium domains', 'Payment plans and billing', 'Transfers and EPP codes', 'DNS and name servers', 'Hosting, VPS or servers', 'E-mail or SSL', 'My account', 'Something else' ) ),
					array( 'notes', 'textarea', 'Your question', true, array(), 'Be as specific as you can' ),
				),
			),
			'privacy-request'   => array(
				'title'   => 'Make a privacy request',
				'lead'    => 'See, correct or delete the personal data we hold about you, or stop marketing e-mails. We confirm it is you by e-mail first, then answer within the time the law allows.',
				'subject' => 'Privacy request',
				'image'   => 'hosting-plans',
				'fields'  => array(
					array( 'type', 'select', 'What do you want to do?', true, array( 'See the data you hold about me', 'Correct my data', 'Delete my data', 'Stop marketing e-mails', 'Something else about privacy' ) ),
					array( 'account', 'text', 'E-mail address of your account, if different', false, array(), 'The e-mail you use to sign in' ),
					array( 'notes', 'textarea', 'Details', true, array(), 'What should we find, change or delete?' ),
				),
			),
			'trademark-notice'  => array(
				'title'   => 'Report a trademark or copyright problem',
				'lead'    => 'Tell us which mark or work is affected and where you found the problem. Our team reviews notices and replies by e-mail.',
				'subject' => 'Trademark or copyright notice',
				'image'   => 'hosting-plans',
				'fields'  => array(
					array( 'kind', 'select', 'What is affected?', true, array( 'A trademark', 'A copyright', 'Both' ) ),
					array( 'owner', 'text', 'Rights owner', true, array(), 'Person or company that owns the mark or work' ),
					array( 'work', 'text', 'The mark or work', true, array(), 'Name and registration number if you have one' ),
					array( 'url', 'url', 'Address of the page or name concerned', true, array(), 'https://' ),
					array( 'good_faith', 'checks', 'Statement', true, array( 'I believe in good faith that the use is not authorised by the owner, the owner\'s agent or the law, and the information above is accurate.' ) ),
					array( 'signature', 'text', 'Your full name as signature', true ),
				),
			),
			'abuse-report'      => array(
				'title'   => 'Report abuse',
				'lead'    => 'Spam, phishing, malware or illegal content on a domain or site we host. Give us the address and what you saw.',
				'subject' => 'Abuse report',
				'image'   => 'hosting-plans',
				'fields'  => array(
					array( 'what', 'select', 'What happened?', true, array( 'Spam or phishing', 'Malware or a hacked site', 'Illegal content', 'Impersonation', 'Something else' ) ),
					array( 'url', 'url', 'Address of the site, page or e-mail source', true, array(), 'https://' ),
					array( 'notes', 'textarea', 'What did you see?', true, array(), 'Dates, screenshots described, e-mail headers' ),
				),
			),
			'billing-help'      => array(
				'title'   => 'Get help with a payment or invoice',
				'lead'    => 'A failed payment, a double charge, an invoice question or a payment plan question. Add the order number if you have it.',
				'subject' => 'Billing help',
				'image'   => 'hosting-plans',
				'fields'  => array(
					array( 'issue', 'select', 'What is the problem?', true, array( 'A payment failed', 'I was charged twice', 'Invoice or receipt question', 'Payment plan question', 'Refund question', 'Something else' ) ),
					array( 'order', 'text', 'Order or invoice number', false, array(), 'From your confirmation e-mail' ),
					array( 'domain', 'text', 'Domain concerned', false, array(), 'yourbrand.com' ),
					array( 'notes', 'textarea', 'Details', true, array(), 'What happened and when' ),
				),
			),
			'build-this-domain' => array(
				'title'   => 'Build something on this domain',
				'lead'    => 'A website, a store, a logo or an app for the name you own or plan to buy. Tell us the goal and get a plan and a price.',
				'subject' => 'Build enquiry',
				'image'   => 'hosting/wordpress',
				'fields'  => array(
					array( 'domain', 'text', 'The domain', true, array(), 'yourbrand.com' ),
					array( 'project', 'checks', 'What do you need?', true, array( 'A website', 'An online store', 'Logo and branding', 'A mobile app', 'Search and marketing', 'Hosting and e-mail' ) ),
					array( 'budget', 'select', 'Budget', false, array( 'Under $1,000', '$1,000 to $5,000', '$5,000 to $25,000', 'Over $25,000', 'Not sure' ) ),
					array( 'notes', 'textarea', 'Tell us the goal', false ),
				),
			),
			'account-help'      => array(
				'title'   => 'Get help with my account',
				'lead'    => 'Cannot sign in, a code that does not arrive, a new e-mail address or a security worry. We never ask for your code or password.',
				'subject' => 'Account help',
				'image'   => 'hosting-plans',
				'fields'  => array(
					array( 'issue', 'select', 'What do you need?', true, array( 'I cannot sign in', 'The code does not arrive', 'I want to change my e-mail address', 'I think someone else used my account', 'Delete my account', 'Something else' ) ),
					array( 'notes', 'textarea', 'Details', true, array(), 'What you see and what you tried' ),
				),
			),
			'seller-help'       => array(
				'title'   => 'Get help selling my domains',
				'lead'    => 'Ownership checks, pricing, offers and payouts for names listed with us. A broker answers within one business day.',
				'subject' => 'Seller help',
				'image'   => 'hosting-plans',
				'fields'  => array(
					array( 'issue', 'select', 'What do you need?', true, array( 'Verify ownership', 'Price my names', 'An offer on my name', 'Payout question', 'List many names at once', 'Something else' ) ),
					array( 'names', 'textarea', 'The names concerned', false, array(), 'One per line' ),
					array( 'notes', 'textarea', 'Details', true ),
				),
			),
			'partnership'       => array(
				'title'   => 'Work with Domain Brothers',
				'lead'    => 'Agencies, resellers, affiliates and press: tell us who you are and what you have in mind.',
				'subject' => 'Partnership or press enquiry',
				'image'   => 'hosting-plans',
				'fields'  => array(
					array( 'kind', 'select', 'You are a', true, array( 'Agency or freelancer', 'Reseller', 'Affiliate or publisher', 'Journalist or press', 'Investor', 'Something else' ) ),
					array( 'company', 'text', 'Company or site', false, array(), 'Name and website' ),
					array( 'notes', 'textarea', 'How can we work together?', true ),
				),
			),
		);
	}
}

if ( ! function_exists( 'db_rf_url' ) ) {
	/** Address of a request form. */
	function db_rf_url( $slug = '' ) {
		return home_url( '/request/' . ( '' === $slug ? '' : $slug . '/' ) );
	}
}

if ( ! function_exists( 'db_rf_link' ) ) {
	/** Link to a request form, or to the general contact page when the form does not exist. */
	function db_rf_link( $slug ) {
		return function_exists( 'db_rf_forms' ) && isset( db_rf_forms()[ $slug ] ) ? db_rf_url( $slug ) : home_url( '/contact-us/' );
	}
}

if ( ! function_exists( 'db_rf_slug' ) ) {
	/** The form slug of this request, '' for none, '_hub' for the index. */
	function db_rf_slug() {
		if ( is_admin() || ! function_exists( 'db_sales_request_path' ) ) {
			return '';
		}
		$path = trim( (string) db_sales_request_path(), '/' );
		if ( 'request' === $path ) {
			return '_hub';
		}
		if ( 0 === strpos( $path, 'request/' ) ) {
			$s = substr( $path, 8 );
			return isset( db_rf_forms()[ $s ] ) ? $s : '';
		}
		return '';
	}
}

if ( ! function_exists( 'db_rf_field_html' ) ) {
	/** One field, with its label, required marker and help. */
	function db_rf_field_html( array $f, $prefix ) {
		$name = $f[0];
		$id   = $prefix . '-' . $name;
		$lab  = esc_html( $f[2] ) . ( ! empty( $f[3] ) ? ' <span class="dbrf-req" aria-hidden="true">*</span>' : '' );
		$req  = ! empty( $f[3] ) ? ' required' : '';
		$ph   = isset( $f[5] ) ? ' placeholder="' . esc_attr( $f[5] ) . '"' : '';
		switch ( $f[1] ) {
			case 'textarea':
				return '<p class="dbrf-f"><label for="' . esc_attr( $id ) . '">' . $lab . '</label><textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="4" maxlength="3000"' . $req . $ph . '></textarea></p>';
			case 'select':
				$o = '<option value="">Choose one</option>';
				foreach ( (array) $f[4] as $v ) {
					$o .= '<option>' . esc_html( $v ) . '</option>';
				}
				return '<p class="dbrf-f"><label for="' . esc_attr( $id ) . '">' . $lab . '</label><select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . $req . '>' . $o . '</select></p>';
			case 'checks':
				$o = '';
				foreach ( (array) $f[4] as $v ) {
					$o .= '<label class="dbrf-c"><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $v ) . '"> <span>' . esc_html( $v ) . '</span></label>';
				}
				return '<fieldset class="dbrf-f dbrf-fs"><legend>' . $lab . '</legend>' . $o . '</fieldset>';
			default:
				$type = in_array( $f[1], array( 'email', 'tel', 'url' ), true ) ? $f[1] : 'text';
				return '<p class="dbrf-f"><label for="' . esc_attr( $id ) . '">' . $lab . '</label><input id="' . esc_attr( $id ) . '" type="' . esc_attr( $type ) . '" name="' . esc_attr( $name ) . '" maxlength="200"' . $req . $ph . ' autocomplete="off"></p>';
		}
	}
}

if ( ! function_exists( 'db_rf_css' ) ) {
	function db_rf_css() {
		return '<style>.dbrf{--ink:#0b1220;--mute:#5b6577;--line:#e6eaf0;display:grid;grid-template-columns:minmax(0,1.25fr) minmax(0,.75fr);gap:clamp(24px,4vw,56px);align-items:start;margin:8px 0 48px;color:#334155;font-size:17px;line-height:1.6}'
			. '.dbrf *{box-sizing:border-box}.dbrf-card{padding:clamp(22px,3vw,36px);border-radius:28px;background:#fff;border:1px solid var(--line);box-shadow:0 24px 50px -34px rgba(11,18,32,.45)}'
			. '.dbrf h2{margin:0 0 6px;font-size:clamp(24px,3vw,32px);line-height:1.15;color:var(--ink);letter-spacing:-.02em}.dbrf-lead{margin:0 0 22px;color:var(--mute)}'
			. '.dbrf-f{margin:0 0 16px;border:0;padding:0}.dbrf label,.dbrf legend{display:block;margin:0 0 6px;font-weight:700;color:var(--ink);font-size:15.5px}'
			. '.dbrf input[type=text],.dbrf input[type=email],.dbrf input[type=tel],.dbrf input[type=url],.dbrf select,.dbrf textarea{width:100%;min-height:50px;padding:12px 16px;border:1.5px solid #d5dbe4;border-radius:14px;background:#fff;font:inherit;color:var(--ink)}'
			. '.dbrf textarea{min-height:110px;resize:vertical}.dbrf input:focus,.dbrf select:focus,.dbrf textarea:focus{outline:3px solid #b5e61d;outline-offset:1px;border-color:var(--ink)}'
			. '.dbrf-fs{display:grid;gap:4px}.dbrf-c{display:flex!important;align-items:center;gap:10px;margin:0!important;padding:8px 2px;font-weight:500!important;cursor:pointer}.dbrf-c input{width:18px;height:18px;accent-color:var(--ink)}'
			. '.dbrf-req{color:#be123c}.dbrf-row{display:grid;grid-template-columns:1fr 1fr;gap:0 16px}.dbrf-hp{position:absolute!important;left:-9999px!important;height:0;overflow:hidden}'
			. '.dbrf-go{display:inline-flex;align-items:center;justify-content:center;min-height:54px;padding:0 32px;border:0;border-radius:999px;background:var(--ink);color:#fff;font-weight:700;font-size:17px;cursor:pointer}.dbrf-go:hover{background:#1b2a44}.dbrf-go:focus-visible{outline:3px solid #7aa300;outline-offset:3px}'
			. '.dbrf-note{margin:14px 0 0;font-size:14px;color:var(--mute)}.dbrf-err{margin:0 0 18px;padding:14px 18px;border-radius:14px;background:#ffe4e6;color:#9f1239;font-weight:600}'
			. '.dbrf-ok{padding:clamp(22px,3vw,36px);border-radius:28px;background:linear-gradient(135deg,#f3fbdc,#e6f6f3);border:1px solid #cfe7a3}.dbrf-ok h2{margin:0 0 8px}.dbrf-ok p{margin:0 0 12px}'
			. '.dbrf-side{display:grid;gap:18px}.dbrf-side img{display:block;width:100%;height:auto;border-radius:24px;aspect-ratio:4/3;object-fit:cover}'
			. '.dbrf-steps{list-style:none;counter-reset:s;margin:0;padding:0;display:grid;gap:14px}.dbrf-steps li{counter-increment:s;display:grid;grid-template-columns:36px 1fr;gap:12px;align-items:start}.dbrf-steps li:before{content:counter(s);display:grid;place-items:center;width:36px;height:36px;border-radius:50%;background:var(--ink);color:#b5e61d;font-weight:800}'
			. '.dbrf-steps b{display:block;color:var(--ink)}.dbrf-hub{list-style:none;margin:0 0 48px;padding:0;display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(min(100%,280px),1fr))}.dbrf-hub a{display:block;height:100%;padding:24px;border-radius:24px;border:1px solid var(--line);background:#fff;color:#334155!important;text-decoration:none!important}.dbrf-hub a:hover{box-shadow:0 22px 44px -26px rgba(11,18,32,.4)}.dbrf-hub b{display:block;margin:0 0 6px;font-size:20px;color:var(--ink)}'
			. '@media (max-width:900px){.dbrf{grid-template-columns:1fr}.dbrf-row{grid-template-columns:1fr}}</style>';
	}
}

if ( ! function_exists( 'db_rf_page' ) ) {
	/** Body of a form page: the form (or the thank-you), and a side column. */
	function db_rf_page( $slug, $err = '', $sent = false ) {
		$forms = db_rf_forms();
		$def   = $forms[ $slug ];
		$email = function_exists( 'db_wl_email' ) ? (string) db_wl_email() : '';
		$h     = '<!--dbs-own-hero-->' . db_rf_css();
		$h    .= '<section class="dbhc-hero" style="margin-top:20px"><div><p class="dbhc-eye">Domain Brothers</p><h1>' . esc_html( $def['title'] ) . '</h1><p class="dbhc-lead">' . esc_html( $def['lead'] ) . '</p></div></section><div class="dbrf" style="margin-top:36px">';
		if ( $sent ) {
			$h .= '<div class="dbrf-ok" role="status"><h2>Thank you, we have your request</h2><p>A member of our team replies by e-mail within one business day. We also sent a copy of your answers to your inbox.</p><p><a class="dbhc-btn" href="' . esc_url( home_url( '/' ) ) . '">Back to the home page</a></p></div>';
		} else {
			$h .= '<div class="dbrf-card"><h2>Your details</h2><p class="dbrf-lead">Fields marked * are required.</p>';
			if ( '' !== $err ) {
				$h .= '<p class="dbrf-err" role="alert">' . esc_html( $err ) . '</p>';
			}
			$h .= '<form method="post" action="' . esc_url( db_rf_url( $slug ) ) . '" novalidate>' . wp_nonce_field( 'db_rf_' . $slug, '_dbrf', true, false )
				. '<p class="dbrf-hp" aria-hidden="true"><label>Leave this empty<input type="text" name="db_hp_site" tabindex="-1" autocomplete="off"></label></p>'
				. '<div class="dbrf-row">'
				. '<p class="dbrf-f"><label for="dbrf-name">Your name <span class="dbrf-req" aria-hidden="true">*</span></label><input id="dbrf-name" type="text" name="rf_name" required maxlength="120" autocomplete="name"></p>'
				. '<p class="dbrf-f"><label for="dbrf-email">E-mail <span class="dbrf-req" aria-hidden="true">*</span></label><input id="dbrf-email" type="email" name="rf_email" required maxlength="200" autocomplete="email" value="' . esc_attr( $email ) . '"></p></div>'
				. '<p class="dbrf-f"><label for="dbrf-phone">Phone <span style="font-weight:500;color:#5b6577">(optional)</span></label><input id="dbrf-phone" type="tel" name="rf_phone" maxlength="40" autocomplete="tel"></p>';
			foreach ( $def['fields'] as $f ) {
				$h .= db_rf_field_html( $f, 'dbrf' );
			}
			$h .= '<div class="db-ts" style="margin:12px 0"></div><button type="submit" class="dbrf-go">Send my request</button>'
				. '<p class="dbrf-note">We use your details only to answer this request. Please do not send passwords: when we need access, we ask through a secure link.</p></form></div>';
		}
		$img = function_exists( 'db_hc_img' ) ? db_hc_img( 'help' ) : '';
		$h  .= '<aside class="dbrf-side">' . ( $img ? '<div>' . $img . '</div>' : '' ) . '<div><h2 style="font-size:22px">What happens next</h2><ol class="dbrf-steps"><li><span><b>We read it</b>A specialist, not a script, reads every request.</span></li><li><span><b>You get a straight answer</b>A reply by e-mail within one business day, with prices where they apply.</span></li><li><span><b>You decide</b>Nothing starts and nothing is charged until you say yes in writing.</span></li></ol></div></aside></div>';
		return $h;
	}
}

if ( ! function_exists( 'db_rf_hub' ) ) {
	/** The index of all forms. */
	function db_rf_hub() {
		$h = '<!--dbs-own-hero-->' . db_rf_css() . '<section class="dbhc-hero" style="margin-top:20px"><div><p class="dbhc-eye">Domain Brothers</p><h1>Ask us for what you need</h1><p class="dbhc-lead">Pick the request that fits. Each form asks only what we need to give you a straight answer within one business day.</p></div></section><ul class="dbrf-hub" style="margin-top:36px">';
		foreach ( db_rf_forms() as $slug => $d ) {
			$h .= '<li><a href="' . esc_url( db_rf_url( $slug ) ) . '"><b>' . esc_html( $d['title'] ) . '</b>' . esc_html( $d['lead'] ) . '</a></li>';
		}
		return $h . '</ul>';
	}
}

add_action(
	'template_redirect',
	function () {
		$slug = db_rf_slug();
		if ( '' === $slug || ! function_exists( 'db_sales_render' ) ) {
			return;
		}
		nocache_headers();
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		header( 'X-Robots-Tag: noindex, follow' );
		if ( '_hub' === $slug ) {
			db_sales_render( 'Request a quote or advice', 'Requests', db_rf_hub(), true );
			return;
		}
		$def  = db_rf_forms()[ $slug ];
		$err  = '';
		$sent = isset( $_GET['sent'] ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			$err = db_rf_handle( $slug, $def );
			if ( '' === $err ) {
				wp_safe_redirect( add_query_arg( 'sent', '1', db_rf_url( $slug ) ), 303 );
				exit;
			}
		}
		db_sales_render( $def['title'], $def['title'], db_rf_page( $slug, $err, $sent ), true );
	},
	11
);

if ( ! function_exists( 'db_rf_handle' ) ) {
	/**
	 * Validate, save and send a submission.
	 *
	 * @param string $slug Form slug.
	 * @param array  $def  Definition.
	 * @return string Error message, or '' when the request was accepted.
	 */
	function db_rf_handle( $slug, array $def ) {
		// phpcs:disable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		$post = wp_unslash( $_POST );
		if ( ! isset( $post['_dbrf'] ) || ! wp_verify_nonce( sanitize_key( $post['_dbrf'] ), 'db_rf_' . $slug ) || ( function_exists( 'db_wl_same_origin' ) && ! db_wl_same_origin() ) ) {
			return 'That form expired. Please try again.';
		}
		if ( ! empty( $post['db_hp_site'] ) ) {
			return ''; // A bot filled the hidden field: pretend it worked.
		}
		$ip = function_exists( 'db_wl_ip' ) ? db_wl_ip() : '';
		if ( function_exists( 'db_ts_verify' ) && ! db_ts_verify( $post['cf-turnstile-response'] ?? '', $ip ) ) {
			return 'We could not confirm you are a person. Please complete the check and send again.';
		}
		$name  = trim( sanitize_text_field( $post['rf_name'] ?? '' ) );
		$email = sanitize_email( $post['rf_email'] ?? '' );
		if ( '' === $name || ! is_email( $email ) ) {
			return 'Please enter your name and a valid e-mail address.';
		}
		// Three requests an hour per address, ten per hour per network address.
		if ( function_exists( 'db_wl_allow' ) && ( ! db_wl_allow( 'rf_e_' . md5( strtolower( $email ) ), 3, HOUR_IN_SECONDS ) || ( '' !== $ip && ! db_wl_allow( 'rf_i_' . md5( $ip ), 10, HOUR_IN_SECONDS ) ) ) ) {
			return 'We already have your requests. Our team will reply by e-mail.';
		}
		$data = array( 'Name' => $name, 'E-mail' => $email, 'Phone' => sanitize_text_field( $post['rf_phone'] ?? '' ) );
		foreach ( $def['fields'] as $f ) {
			$key = $f[0];
			$raw = $post[ $key ] ?? '';
			if ( 'checks' === $f[1] ) {
				$vals = array_values( array_intersect( array_map( 'sanitize_text_field', (array) $raw ), (array) $f[4] ) );
				$val  = implode( ', ', $vals );
			} elseif ( 'select' === $f[1] ) {
				$val = in_array( (string) $raw, (array) $f[4], true ) ? (string) $raw : '';
			} elseif ( 'textarea' === $f[1] ) {
				$val = trim( sanitize_textarea_field( (string) $raw ) );
			} else {
				$val = trim( sanitize_text_field( (string) $raw ) );
			}
			if ( ! empty( $f[3] ) && '' === $val ) {
				return 'Please fill in: ' . $f[2] . '.';
			}
			$data[ $f[2] ] = mb_substr( $val, 0, 3000 );
		}
		// phpcs:enable
		// A name was given: it also becomes a lead in the CRM, so a broker sees it with the others.
		$lead_domain = '';
		foreach ( array( 'domain', 'names' ) as $k ) {
			if ( ! empty( $post[ $k ] ) && is_string( $post[ $k ] ) ) {
				$lead_domain = strtolower( trim( (string) strtok( sanitize_textarea_field( $post[ $k ] ), "\n, " ) ) );
				break;
			}
		}
		if ( '' !== $lead_domain && function_exists( 'db_crm_create_lead' ) && preg_match( '/^[a-z0-9-]+(\.[a-z0-9-]+)+$/', $lead_domain ) ) {
			db_crm_create_lead( array( 'domain' => $lead_domain, 'name' => $name, 'email' => $email, 'phone' => $data['Phone'], 'message' => $def['subject'], 'source' => 'inquiry' ) );
		}
		global $wpdb;
		if ( function_exists( 'db_form_entries_table' ) ) {
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				db_form_entries_table(),
				array(
					'form_id'    => 0,
					'form_title' => mb_substr( $def['subject'], 0, 200 ),
					'page_url'   => mb_substr( db_rf_url( $slug ), 0, 255 ),
					'email'      => mb_substr( $email, 0, 255 ),
					'data'       => wp_json_encode( $data ),
				)
			);
		}
		$lines = array();
		foreach ( $data as $k => $v ) {
			if ( '' !== $v ) {
				$lines[] = $k . ': ' . str_replace( "\r", '', $v );
			}
		}
		$to = get_option( 'admin_email' );
		if ( function_exists( 'db_dr_settings' ) ) {
			$s = db_dr_settings();
			if ( ! empty( $s['notice_email'] ) && is_email( $s['notice_email'] ) ) {
				$to = $s['notice_email'];
			}
		}
		$headers = array( 'Reply-To: ' . $name . ' <' . $email . '>' );
		wp_mail( $to, '[Domain Brothers] ' . $def['subject'] . ': ' . $name, $def['subject'] . "\n\n" . implode( "\n", $lines ) . "\n\nAlso saved under Tools > Form entries.", $headers );
		wp_mail( $email, 'We have your request: ' . $def['title'], "Thank you, " . $name . ". We have your request:\n\n" . implode( "\n", $lines ) . "\n\nA member of our team will reply within one business day. Nothing starts and nothing is charged until you agree in writing. Please do not send passwords by e-mail.\n\nDomain Brothers" );
		return '';
	}
}

// WordPress guesses a near match for /request/ and redirects; the index is ours.
add_filter(
	'redirect_canonical',
	function ( $redirect ) {
		return '' !== db_rf_slug() ? false : $redirect;
	},
	9
);
add_filter(
	'pre_redirect_guess_404_permalink',
	function ( $pre ) {
		return '' !== db_rf_slug() ? false : $pre;
	}
);
