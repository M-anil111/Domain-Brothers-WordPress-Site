<?php
/**
 * Hosting and SSL catalog pages: /hosting/, /hosting/web/, /hosting/wordpress/,
 * /hosting/ecommerce/, /hosting/windows/ and /ssl-certificates/.
 *
 * Plan specs and prices are data (filter `db_hc_plans` lets the WHMCS price list override them).
 * Shown on staging (showcase) or when hosting is switched on; ordering stays closed until
 * hosting is on sale, so the plan buttons say "Coming soon" until then. Own wording; no supplier
 * name, no testimonials, no money-back or free-domain promises (policies are not decided yet).
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'db_hc_visible' ) ) {
	/** Catalog pages are public on staging showcase or when hosting is on. */
	function db_hc_visible() {
		if ( function_exists( 'db_dr_showcase' ) && db_dr_showcase() ) {
			return true;
		}
		return function_exists( 'db_dr_settings' ) && ! empty( db_dr_settings()['hosting_on'] );
	}
}

if ( ! function_exists( 'db_hc_plans' ) ) {
	/**
	 * Plan tables. Prices in USD: m = per month on the 36-month term, t = total for 36 months,
	 * r = regular 36-month price, n = renewal per month.
	 *
	 * @param string $kind linux|windows.
	 * @return array<int,array<string,mixed>>
	 */
	function db_hc_plans( $kind ) {
		$linux   = array(
			array( 'name' => 'Basic', 'tag' => 'Your first website, live today.', 'm' => 0.71, 't' => 25.56, 'r' => 61.20, 'n' => 1.51, 'sites' => '1 website', 'disk' => '10 GB NVMe SSD', 'visits' => '10,000 visits a month', 'bw' => '10,000 GB bandwidth' ),
			array( 'name' => 'Essential', 'tag' => 'Everything a small business needs to grow online.', 'm' => 1.20, 't' => 43.20, 'r' => 122.04, 'n' => 2.04, 'sites' => '5 websites', 'disk' => '25 GB NVMe SSD', 'visits' => '25,000 visits a month', 'bw' => '25,000 GB bandwidth', 'pop' => true ),
			array( 'name' => 'Professional', 'tag' => 'Built for growing brands and online stores.', 'm' => 2.16, 't' => 77.76, 'r' => 195.48, 'n' => 3.37, 'sites' => 'Unlimited websites', 'disk' => '50 GB NVMe SSD', 'visits' => '50,000 visits a month', 'bw' => '100,000 GB bandwidth' ),
			array( 'name' => 'Enterprise', 'tag' => 'Maximum power for agencies and high-traffic sites.', 'm' => 4.82, 't' => 173.52, 'r' => 342.00, 'n' => 7.23, 'sites' => 'Unlimited websites', 'disk' => '100 GB NVMe SSD', 'visits' => '100,000 visits a month', 'bw' => '200,000 GB bandwidth' ),
		);
		$windows = array(
			array( 'name' => 'Basic', 'tag' => 'A starting point for one .NET site.', 'm' => 1.20, 't' => 43.20, 'r' => 151.92, 'n' => 1.68, 'sites' => '1 website', 'disk' => '10 GB NVMe SSD', 'visits' => '10,000 visits a month', 'bw' => '10,000 GB bandwidth', 'db' => '1 MSSQL / MySQL database' ),
			array( 'name' => 'Essential', 'tag' => 'Room for several projects.', 'm' => 1.80, 't' => 64.80, 'r' => 217.08, 'n' => 2.40, 'sites' => '5 websites', 'disk' => '25 GB NVMe SSD', 'visits' => '25,000 visits a month', 'bw' => '25,000 GB bandwidth', 'db' => '10 MSSQL / MySQL databases', 'pop' => true ),
			array( 'name' => 'Professional', 'tag' => 'For busy business applications.', 'm' => 3.01, 't' => 108.36, 'r' => 325.80, 'n' => 3.97, 'sites' => 'Unlimited websites', 'disk' => '50 GB NVMe SSD', 'visits' => '100,000 visits a month', 'bw' => '50,000 GB bandwidth', 'db' => '20 MSSQL / MySQL databases' ),
			array( 'name' => 'Enterprise', 'tag' => 'Heavy applications and large teams.', 'm' => 6.63, 't' => 238.68, 'r' => 521.28, 'n' => 8.44, 'sites' => 'Unlimited websites', 'disk' => '100 GB NVMe SSD', 'visits' => '200,000 visits a month', 'bw' => '100,000 GB bandwidth', 'db' => '20 MSSQL / MySQL databases' ),
		);
		return (array) apply_filters( 'db_hc_plans', 'windows' === $kind ? $windows : $linux, $kind );
	}
}

if ( ! function_exists( 'db_hc_ssl' ) ) {
	/** @return array<int,array<string,mixed>> */
	function db_hc_ssl() {
		return (array) apply_filters( 'db_hc_ssl', array(
			array( 'name' => 'Single Domain DV SSL', 'y' => 7.72, 'pts' => array( 'Protects one domain', 'Domain validation', '$10,000 warranty' ) ),
			array( 'name' => 'Multi Domain DV SSL', 'y' => 27.20, 'pop' => true, 'pts' => array( 'Includes 2 extra names (SAN)', 'Domain validation', 'Medium assurance' ) ),
			array( 'name' => 'Wildcard DV SSL', 'y' => 45.31, 'pts' => array( 'Main domain and unlimited subdomains', 'Domain validation', '$10,000 warranty' ) ),
		) );
	}
}

if ( ! function_exists( 'db_hc_pages' ) ) {
	/** @return array<string,array<string,mixed>> Slug (path under the site root) => page definition. */
	function db_hc_pages() {
		$common = array(
			'Fast NVMe storage and LiteSpeed web servers',
			'Free SSL certificate and daily backups',
			'Control panel included, with one-click app installs',
			'Business e-mail on your own domain',
			'Malware scanning and DDoS protection',
			'Support by phone, chat, WhatsApp and ticket',
		);
		return array(
			'hosting-plans' => array( 'title' => 'Hosting plans', 'lead' => 'Hosting for every kind of site, from a first blog to a busy store. Pick a type, compare plans and move your site over with our help.', 'kind' => 'hub' ),
			'hosting/web-hosting' => array( 'title' => 'Web hosting', 'lead' => 'Fast shared hosting on NVMe storage, with a control panel, free SSL and daily backups on every plan.', 'kind' => 'linux', 'features' => $common,
				'faq' => array( 'Is shared hosting good for a small business or a blog?' => 'Yes. Shared hosting suits most small business sites, blogs and portfolios. You share the server, but each account has its own limits so one site cannot starve another.', 'Can I upgrade later?' => 'Yes. Move up to a larger plan, or to a VPS or dedicated server, when your traffic grows.', 'How many websites can I host?' => 'It depends on the plan: one on Basic, five on Essential and unlimited on Professional and Enterprise.', 'Can you move my existing site?' => 'Yes. Send us your login details and our team will move the site for you.' ) ),
			'hosting/wordpress' => array( 'title' => 'WordPress hosting', 'lead' => 'Hosting tuned for WordPress: one-click install, caching built in and security scanning that runs all day.', 'kind' => 'linux',
				'features' => array( 'One-click WordPress install', 'LiteSpeed caching and NVMe storage for fast pages', 'WooCommerce-ready resources', 'Malware scanning, web application firewall and DDoS protection', 'Free SSL certificate for HTTPS', 'Daily backups' ),
				'faq' => array( 'What is WordPress hosting?' => 'Hosting set up to run WordPress well: the right PHP and database versions, caching and a one-click installer.', 'Do I need to know how to code?' => 'No. You manage content in the WordPress editor. The control panel handles the rest.', 'How do I install WordPress?' => 'Open the control panel, choose the one-click installer, pick your domain and WordPress is ready in minutes.' ) ),
			'hosting/ecommerce' => array( 'title' => 'eCommerce hosting', 'lead' => 'Hosting for online stores: WooCommerce-ready, secure at checkout and built to stay up when a campaign brings a crowd.', 'kind' => 'linux',
				'features' => array( 'Tuned for WooCommerce and other popular carts', 'SSL for a trusted checkout', 'Hotlink protection and IP blocker', 'Firewall and DDoS protection', 'Daily backups', 'Room to grow from first orders to thousands a month' ),
				'faq' => array( 'Why do I need hosting made for stores?' => 'Stores handle payments and spikes in traffic. Fast pages, SSL and steady uptime protect sales and customer trust.', 'Which carts work?' => 'WooCommerce and other popular carts install from the control panel.' ) ),
			'hosting/windows' => array( 'title' => 'Windows hosting', 'lead' => 'Hosting for ASP.NET and .NET Core applications, with Microsoft SQL Server, Plesk and fast NVMe storage.', 'kind' => 'windows',
				'features' => array( 'ASP.NET, .NET Core, classic ASP and IIS support', 'Microsoft SQL Server and MySQL databases', 'Plesk control panel', 'Git integration', 'Free SSL certificate and daily backups', 'DDoS protection and web shield' ),
				'faq' => array( 'What is Windows hosting?' => 'Hosting on Windows Server. It runs ASP.NET, .NET Core and Microsoft SQL Server natively.', 'Can I run PHP on it?' => 'Yes. Current PHP versions are available.', 'Which control panel do I get?' => 'Plesk, to manage sites, mail, databases and files.', 'Is e-mail included?' => 'Yes. Create mailboxes on your own domain.' ) ),
			'email/google-workspace' => array( 'title' => 'Google Workspace', 'lead' => 'Business e-mail on your own domain with Gmail, Meet, Drive, Docs and Gemini AI. We set it up with you and can move your existing mail.', 'kind' => 'cards', 'unit' => 'per user per month',
				'cards' => array(
					array( 'Business Starter', '$2.90', 'Introductory price for new customers; regular price $4.60.', array( 'Custom business e-mail you@your-company.com', '30 GB pooled storage per person', 'Gemini AI assistant in Gmail', 'Video meetings', 'Up to 300 users' ) ),
					array( 'Business Standard', '$12.90', 'Introductory price for new customers; regular price $15.60.', array( '2 TB pooled storage per person', 'Gemini across Gmail, Docs and Meet', 'Meetings with recording and noise cancellation, 150 participants', 'Appointment booking pages', 'eSignature and migration tool' ), true ),
					array( 'Business Plus', '$21.90', 'Introductory price for new customers; regular price $25.60.', array( '5 TB pooled storage per person', '500-participant meetings with attendance tracking', 'Vault and advanced endpoint management', 'Standard support' ) ),
					array( 'Enterprise', 'Talk to us', 'Pricing on request.', array( 'S/MIME encryption and data loss prevention', 'In-domain live streaming, 1,000 participants', 'Enterprise data regions and endpoint management', 'No limit on users' ) ),
				),
				'features' => array( 'Phishing and spam protection that blocks more than 99.9% of attacks', 'Shared drives, real-time Docs, Sheets and Slides', 'Meet video and voice, Chat and Calendar in one place', 'Gemini, NotebookLM and AppSheet on supported plans', 'Setup help: domain verification, DNS records and user accounts', 'Migration of existing e-mail and data' ),
				'note' => 'Introductory prices apply for the first 12 months to new customers and the first 20 users; standard prices apply after. Plans cover up to 300 users. Taxes are extra.',
				'faq' => array( 'Can I use my own domain?' => 'Yes. Your addresses look like you@yourcompany.com.', 'What is a user?' => 'One person with a mailbox and their own storage.', 'Can I keep my existing mail?' => 'Yes. We can migrate your e-mail, contacts and calendar.', 'How is it different from a free Gmail account?' => 'You get your own domain, admin controls, more storage, support and business security features.' ) ),
			'email/microsoft-365' => array( 'title' => 'Microsoft 365 e-mail', 'lead' => 'Exchange e-mail, Teams, OneDrive and Office apps for your team, with setup and migration help.', 'kind' => 'cards', 'unit' => 'per user per month',
				'cards' => array(
					array( 'Business Basic', '$2.30', '', array( 'Web and mobile Office apps', 'Exchange, OneDrive, SharePoint and Teams', '1 TB OneDrive storage', 'Up to 300 users', '5 phones and 5 tablets per user' ) ),
					array( 'Business Standard', '$9.80', '', array( 'Outlook, Word, Excel, PowerPoint and Access (PC) installed apps', '1 TB OneDrive storage', 'Up to 300 users', '5 PCs or Macs, 5 phones and 5 tablets per user' ), true ),
					array( 'Business Premium', '$20.40', '', array( 'Everything in Standard', 'Advanced security and device management', '1 TB OneDrive storage', 'Up to 300 users' ) ),
				),
				'features' => array( 'Real-time collaboration on documents from any device', 'Teams, Outlook and SharePoint together', 'Cloud storage and sharing', 'Secure migration of your existing mailboxes', 'Onboarding help for your team' ),
				'faq' => array( 'Is it a one-time purchase?' => 'No. Microsoft 365 is a subscription, billed per user.', 'Can I move from another provider?' => 'Yes. We can transfer your e-mail, data and settings.', 'How many users can I have?' => 'Up to 300 users on these plans.' ) ),
			'servers/managed-vps' => array( 'title' => 'Managed VPS hosting', 'lead' => 'A VPS on KVM virtualisation that our team looks after: updates, firewall, monitoring and control-panel tasks.', 'kind' => 'cards', 'unit' => 'per month',
				'cards' => array(
					array( 'VPS M1', '$41.90', '2 vCPU, 2 GB RAM', array( '40 GB enterprise SSD', '2 TB bandwidth', 'Control panel', '1 dedicated IP' ) ),
					array( 'VPS M2', '$46.40', '2 vCPU, 4 GB RAM', array( '60 GB enterprise SSD', '2 TB bandwidth', 'Control panel', '1 dedicated IP' ), true ),
					array( 'VPS M3', '$50.30', '4 vCPU, 4 GB RAM', array( '80 GB enterprise SSD', '2 TB bandwidth', 'Control panel', '1 dedicated IP' ) ),
					array( 'VPS M4', '$55.50', '4 vCPU, 8 GB RAM', array( '100 GB enterprise SSD', '2 TB bandwidth', 'Control panel', '1 dedicated IP' ) ),
					array( 'VPS M5', '$61.40', '6 vCPU, 8 GB RAM', array( '120 GB enterprise SSD', '2 TB bandwidth', 'Control panel', '1 dedicated IP' ) ),
					array( 'VPS M6', '$67.90', '6 vCPU, 12 GB RAM', array( '160 GB enterprise SSD', '2 TB bandwidth', 'Control panel', '1 dedicated IP' ) ),
					array( 'VPS M7', '$72.40', '8 vCPU, 12 GB RAM', array( '200 GB enterprise SSD', '2 TB bandwidth', 'Control panel', '1 dedicated IP' ) ),
					array( 'VPS M8', '$80.90', '8 vCPU, 16 GB RAM', array( '250 GB enterprise SSD', '2 TB bandwidth', 'Control panel', '1 dedicated IP' ) ),
				),
				'features' => array( 'Full root access and one-click software installs', 'KVM virtualisation with live migration', 'DDoS protection and network redundancy', 'RAID 6 optimised storage', 'No overselling: the resources you buy are yours', 'Optional backup at $1.50 a month for 10 GB', 'Choice of web panels: Webuzo, DirectAdmin, cPanel and Plesk' ),
				'faq' => array( 'What is managed VPS hosting?' => 'A VPS where our team handles server setup, updates, firewall and control-panel tasks for you.', 'Managed or self-managed?' => 'Choose managed if you do not want to run the server yourself. Choose self-managed for full control and a lower price.', 'Can I install my own software?' => 'Yes. You have full root access.' ) ),
			'servers/windows-vps' => array( 'title' => 'Windows VPS hosting', 'lead' => 'A self-managed Windows Server VPS with remote desktop access, a Windows licence and KVM virtualisation.', 'kind' => 'cards', 'unit' => 'per month, 12-month term',
				'cards' => array(
					array( 'Win VPS SM1', '$11.70', '$140.40 for 12 months (regular $280.80); renews at $18.70/month', array( '1 vCPU, 4 GB RAM', '50 GB enterprise SSD', '2 TB bandwidth', '1 dedicated IP' ) ),
					array( 'Win VPS SM2', '$18.10', '$217.20 for 12 months (regular $434.40); renews at $29/month', array( '2 vCPU, 8 GB RAM', '100 GB enterprise SSD', '2 TB bandwidth', '1 dedicated IP' ), true ),
					array( 'Win VPS SM3', '$37.80', '$453.60 for 12 months (regular $826.80); renews at $55.10/month', array( '4 vCPU, 16 GB RAM', '200 GB enterprise SSD', '2 TB bandwidth', '1 dedicated IP' ) ),
					array( 'Win VPS SM4', '$73.70', '$884.40 for 12 months (regular $1,610.40); renews at $107.30/month', array( '8 vCPU, 32 GB RAM', '400 GB enterprise SSD', '2 TB bandwidth', '1 dedicated IP' ) ),
				),
				'features' => array( 'Windows licence and secure RDP access included', 'Windows Server 2019, 2022 and 2025', 'ASP.NET, .NET Core, PHP, MySQL and MSSQL', 'Free migration help and firewall setup', 'RAID 6 disk arrays and DDR4 RAM', 'Optional Plesk: Web Admin $14, Web Pro $21.50, Web Host $34 a month', 'Optional backup at $1.50 a month for 10 GB' ),
				'faq' => array( 'What is a Windows VPS?' => 'A virtual server running Windows Server that you control through remote desktop.', 'Can I upgrade later?' => 'Yes. Resources can be increased without rebuilding your applications.', 'Can I run several sites?' => 'Yes. Run as many sites and applications as the resources allow.' ) ),
			'servers/dedicated' => array( 'title' => 'Dedicated servers', 'lead' => 'Bare-metal servers in a US data centre with full root access, no setup fees and free reboots.', 'kind' => 'cards', 'unit' => 'per month',
				'cards' => array(
					array( 'D1', '$48.70', '2x Intel L5420 2.5 GHz, 8 cores', array( '16 GB DDR2', '500 GB SATA', '30 TB on a 1 Gbps port' ) ),
					array( 'D2', '$66.80', '2x Intel L5520 2.26 GHz, 8 cores', array( '24 GB DDR3', '500 GB SATA', '30 TB on a 1 Gbps port' ) ),
					array( 'D3', '$74.43', '2x Intel L5520 2.26 GHz, 8 cores', array( '48 GB DDR3', '1,000 GB SATA', '30 TB on a 1 Gbps port' ) ),
					array( 'D4', '$76.34', '2x Intel L5520 2.26 GHz, 8 cores', array( '48 GB DDR3', '2,000 GB SATA', '30 TB on a 1 Gbps port' ) ),
					array( 'D5', '$78.25', '2x Intel L5520 2.26 GHz, 8 cores', array( '48 GB DDR3', '2 x 1 TB SATA', '30 TB on a 1 Gbps port' ) ),
					array( 'D6', '$80.16', '2x Intel L5520 2.26 GHz, 8 cores', array( '64 GB DDR3', '1 TB SATA', '30 TB on a 1 Gbps port' ), true ),
					array( 'D7', '$118.33', '2x E5-2660 2.20 GHz, 16 cores', array( '64 GB DDR3', '2 TB SATA', '30 TB on a 1 Gbps port' ) ),
				),
				'features' => array( 'Bare metal: all resources are yours', 'Full root access and a choice of operating systems', 'Dedicated IPv4 address; extra IPs available', 'RAID 1 storage and DDoS protection', 'Redundant network connectivity', 'Optional control panels: Webuzo from $6.11, cPanel and Plesk', 'Optional backup at $1.50 a month for 10 GB' ),
				'faq' => array( 'What is a dedicated server?' => 'A whole physical server rented to you alone, with no sharing.', 'Do I get root access?' => 'Yes.', 'Which control panels are available?' => 'Webuzo, cPanel and Plesk as paid add-ons.', 'Can I move up from a VPS?' => 'Yes. We can help you migrate.' ) ),
			'ssl-certificates' => array( 'title' => 'SSL certificates', 'lead' => 'Encrypt your site, show the padlock and avoid "Not secure" warnings. Certificates are issued after domain validation.', 'kind' => 'ssl',
				'features' => array( 'Help with Google rankings: secure sites are favoured', '2048-bit SHA-2 encryption between visitor and server', 'The padlock tells visitors they are in safe hands', 'Support by people, around the clock' ),
				'faq' => array( 'What is an SSL certificate?' => 'A file that lets browsers open an encrypted connection to your site, so logins and payments cannot be read in transit.', 'Do I need one?' => 'Yes for any site with forms, logins or payments. Browsers also warn visitors about sites without one.', 'DV, OV or EV?' => 'DV proves control of the domain and is issued fast. OV and EV also verify the organisation.', 'What is a wildcard certificate?' => 'One certificate for your main domain and all its subdomains.', 'What happens when it expires?' => 'Browsers show a warning until you renew, so renew before the end date.' ) ),
		);
	}
}

if ( ! function_exists( 'db_hc_slug' ) ) {
	function db_hc_slug() {
		if ( is_admin() || ! function_exists( 'db_sales_request_path' ) ) {
			return '';
		}
		$path = trim( (string) db_sales_request_path(), '/' );
		return isset( db_hc_pages()[ $path ] ) ? $path : '';
	}
}

if ( ! function_exists( 'db_hc_money' ) ) {
	function db_hc_money( $v ) {
		return '$' . number_format( (float) $v, 2 );
	}
}

if ( ! function_exists( 'db_hc_body' ) ) {
	/**
	 * @param string $slug Page slug.
	 * @return string HTML.
	 */
	function db_hc_body( $slug ) {
		$pages = db_hc_pages();
		$p     = $pages[ $slug ];
		$soon  = '<span class="dbhc-soon" role="note">Coming soon</span>';
		$h     = '<style>.dbhc{max-width:1200px;margin:0 auto;padding:0 20px 56px;color:#374151}.dbhc h2{font-size:clamp(22px,2.6vw,30px);margin:40px 0 12px;color:#0f172a}.dbhc-lead{font-size:18px;line-height:1.6;max-width:760px;margin:0 0 24px}'
			. '.dbhc-grid{display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(min(100%,250px),1fr))}.dbhc-card{display:flex;flex-direction:column;gap:10px;padding:22px;border:1px solid #d9dee7;border-radius:16px;background:#fff}'
			. '.dbhc-card.is-pop{border:2px solid #0b1f3a}.dbhc-pop{align-self:flex-start;padding:2px 10px;border-radius:999px;background:#0b1f3a;color:#fff;font-size:12px;font-weight:700}.dbhc-card h3{margin:0;font-size:22px;color:#0f172a}'
			. '.dbhc-price{font-size:34px;font-weight:800;color:#0f172a}.dbhc-price small{font-size:15px;font-weight:600;color:#475569}.dbhc-card ul{list-style:none;margin:0;padding:0;display:grid;gap:8px}.dbhc-card li:before{content:"\2713";color:#0a7c4a;font-weight:800;margin-right:8px}'
			. '.dbhc-note{font-size:14px;color:#475569;margin:0}.dbhc-soon{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:0 22px;border:2px dashed #94a3b8;border-radius:999px;font-weight:700;color:#475569;margin-top:auto}'
			. '.dbhc-btn{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:0 24px;border-radius:999px;background:#0b1f3a;color:#fff!important;font-weight:700;text-decoration:none!important}'
			. '.dbhc-feat{list-style:none;margin:0;padding:0;display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr))}.dbhc-feat li{padding:16px 18px;border:1px solid #d9dee7;border-radius:14px;background:#fff}'
			. '.dbhc details{border:1px solid #d9dee7;border-radius:12px;background:#fff;padding:0 18px;margin:0 0 10px}.dbhc summary{cursor:pointer;min-height:48px;display:flex;align-items:center;font-weight:700;color:#0f172a}.dbhc details p{margin:0 0 16px}</style>'
			. '<div class="dbhc"><p class="dbhc-lead">' . esc_html( $p['lead'] ) . '</p>';
		if ( 'hub' === $p['kind'] ) {
			$h .= '<div class="dbhc-grid">';
			foreach ( array( 'hosting/web-hosting', 'hosting/wordpress', 'hosting/ecommerce', 'hosting/windows', 'servers/managed-vps', 'servers/windows-vps', 'servers/dedicated', 'email/google-workspace', 'email/microsoft-365', 'ssl-certificates' ) as $k ) {
				$h .= '<div class="dbhc-card"><h3>' . esc_html( $pages[ $k ]['title'] ) . '</h3><p class="dbhc-note">' . esc_html( $pages[ $k ]['lead'] ) . '</p><a class="dbhc-btn" href="' . esc_url( home_url( '/' . $k . '/' ) ) . '">See plans</a></div>';
			}
			return $h . '</div></div>';
		}
		if ( 'ssl' === $p['kind'] ) {
			$h .= '<h2>Choose a certificate</h2><div class="dbhc-grid">';
			foreach ( db_hc_ssl() as $c ) {
				$h .= '<div class="dbhc-card' . ( ! empty( $c['pop'] ) ? ' is-pop' : '' ) . '">' . ( ! empty( $c['pop'] ) ? '<span class="dbhc-pop">Most popular</span>' : '' ) . '<h3>' . esc_html( $c['name'] ) . '</h3><div class="dbhc-price">' . esc_html( db_hc_money( $c['y'] ) ) . '<small>/year</small></div><ul>';
				foreach ( $c['pts'] as $pt ) {
					$h .= '<li>' . esc_html( $pt ) . '</li>';
				}
				$h .= '</ul>' . $soon . '</div>';
			}
			$h .= '</div>';
		} elseif ( 'cards' === $p['kind'] ) {
			$h .= '<h2>Compare plans</h2><div class="dbhc-grid">';
			foreach ( $p['cards'] as $c ) {
				$h .= '<div class="dbhc-card' . ( ! empty( $c[4] ) ? ' is-pop' : '' ) . '">' . ( ! empty( $c[4] ) ? '<span class="dbhc-pop">Most popular</span>' : '' ) . '<h3>' . esc_html( $c[0] ) . '</h3>'
					. '<div class="dbhc-price">' . esc_html( $c[1] ) . ( 0 === strpos( $c[1], '$' ) ? '<small> ' . esc_html( $p['unit'] ) . '</small>' : '' ) . '</div>';
				if ( '' !== $c[2] ) {
					$h .= '<p class="dbhc-note">' . esc_html( $c[2] ) . '</p>';
				}
				$h .= '<ul>';
				foreach ( $c[3] as $pt ) {
					$h .= '<li>' . esc_html( $pt ) . '</li>';
				}
				$h .= '</ul>' . $soon . '</div>';
			}
			$h .= '</div>' . ( ! empty( $p['note'] ) ? '<p class="dbhc-note">' . esc_html( $p['note'] ) . '</p>' : '' );
		} else {
			$h .= '<h2>Compare plans</h2><div class="dbhc-grid">';
			foreach ( db_hc_plans( $p['kind'] ) as $pl ) {
				$h .= '<div class="dbhc-card' . ( ! empty( $pl['pop'] ) ? ' is-pop' : '' ) . '">' . ( ! empty( $pl['pop'] ) ? '<span class="dbhc-pop">Most popular</span>' : '' ) . '<h3>' . esc_html( $pl['name'] ) . '</h3><p class="dbhc-note">' . esc_html( $pl['tag'] ) . '</p>'
					. '<div class="dbhc-price">' . esc_html( db_hc_money( $pl['m'] ) ) . '<small>/month</small></div>'
					. '<p class="dbhc-note">' . esc_html( db_hc_money( $pl['t'] ) ) . ' for 36 months (regular price ' . esc_html( db_hc_money( $pl['r'] ) ) . '). Renews at ' . esc_html( db_hc_money( $pl['n'] ) ) . '/month.</p><ul>';
				foreach ( array( 'sites', 'disk', 'visits', 'bw', 'db' ) as $k ) {
					if ( ! empty( $pl[ $k ] ) ) {
						$h .= '<li>' . esc_html( $pl[ $k ] ) . '</li>';
					}
				}
				$h .= '</ul>' . $soon . '</div>';
			}
			$h .= '</div>';
		}
		if ( ! empty( $p['features'] ) ) {
			$h .= '<h2>What is included</h2><ul class="dbhc-feat">';
			foreach ( $p['features'] as $f ) {
				$h .= '<li>' . esc_html( $f ) . '</li>';
			}
			$h .= '</ul>';
		}
		if ( ! empty( $p['faq'] ) ) {
			$h .= '<h2>Questions</h2>';
			foreach ( $p['faq'] as $q => $a ) {
				$h .= '<details><summary>' . esc_html( $q ) . '</summary><p>' . esc_html( $a ) . '</p></details>';
			}
		}
		$h .= '<h2>Need a domain too?</h2><p><a class="dbhc-btn" href="' . esc_url( function_exists( 'db_dr_url' ) ? db_dr_url() : home_url( '/register-a-domain/' ) ) . '">Search for a domain</a></p>';
		return $h . '</div>';
	}
}

add_action( 'template_redirect', function () {
	$slug = db_hc_slug();
	if ( '' === $slug || ! db_hc_visible() || ! function_exists( 'db_sales_render' ) ) {
		return;
	}
	$p = db_hc_pages()[ $slug ];
	add_action( 'wp_head', function () {
		echo '<meta name="robots" content="noindex,follow">' . "\n";
	}, 1 );
	db_sales_render( $p['title'], $p['title'], db_hc_body( $slug ) );
}, 11 );
