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
			'hosting/shared' => array( 'title' => 'Web hosting', 'lead' => 'Fast shared hosting on NVMe storage, with a control panel, free SSL and daily backups on every plan.', 'kind' => 'linux', 'features' => $common,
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
			'servers/linux-vps' => array( 'title' => 'Linux VPS hosting', 'lead' => 'Linux VPS hosting with your own resources, full root access and KVM virtualisation, starting at $4.08 a month.', 'kind' => 'cards', 'unit' => 'per month, 24-month term',
				'cards' => array(
					array( 'VPS SM1', '$4.08', '$97.92 for 24 months (regular $242.40); renews at $7.80/month', array( '1 vCPU, 4 GB RAM', '50 GB enterprise SSD', '2 TB bandwidth', '1 dedicated IP', 'Linux OS' ) ),
					array( 'VPS SM2', '$6.46', '$155.04 for 24 months (regular $307.20); renews at $10.10/month', array( '2 vCPU, 8 GB RAM', '100 GB enterprise SSD', '2 TB bandwidth', '1 dedicated IP', 'Linux OS' ), true ),
					array( 'VPS SM3', '$9.45', '$226.80 for 24 months (regular $638.40); renews at $20.70/month', array( '4 vCPU, 16 GB RAM', '200 GB enterprise SSD', '2 TB bandwidth', '1 dedicated IP', 'Linux OS' ) ),
					array( 'VPS SM4', '$18.61', '$446.64 for 24 months (regular $1,262.40); renews at $41.10/month', array( '8 vCPU, 32 GB RAM', '400 GB enterprise SSD', '2 TB bandwidth', '1 dedicated IP', 'Linux OS' ) ),
				),
				'features' => array( 'Enterprise-grade hardware and low latency', 'Full root access and one-click software installs', 'DDoS protection and built-in network redundancy', 'Optimised storage for better performance', 'Support by phone, chat, WhatsApp and ticket', 'We aim for 99.9% uptime' ),
				'faq' => array( 'What is Linux VPS hosting?' => 'A virtual server running Linux with its own CPU, memory and storage, so other customers cannot slow it down.', 'What is the benefit of a VPS over shared hosting?' => 'Reserved resources, root access and room to run your own software, while still costing far less than a dedicated server.', 'Can I install a control panel?' => 'Yes. Webuzo, DirectAdmin, cPanel and Plesk are available.', 'Are backups included?' => 'Backup is optional: $1.50 a month for 10 GB.', 'Managed or self-managed?' => 'These plans are self-managed. For a server we look after, see managed VPS hosting.', 'Which Linux systems can I choose?' => 'Ubuntu, CentOS and AlmaLinux.' ) ),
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
			'hosting-deals' => array( 'title' => 'Hosting deals', 'lead' => 'Our current hosting deals: introductory prices on 36-month terms, with the regular price and your saving shown for every plan.', 'kind' => 'deals',
				'features' => array( 'The price shown is per month on the 36-month term', 'Renewal prices are shown before you buy', 'Every plan includes SSL, backups and a control panel' ),
				'faq' => array( 'How do hosting deals work?' => 'The introductory price applies to the first 36-month term. After that the plan renews at the renewal price shown.', 'Can I see the regular price?' => 'Yes. Every deal shows the regular price for the same term and the saving.' ) ),
			'website-builder' => array( 'title' => 'Website builder', 'lead' => 'Build a website without writing code. A website builder comes with our hosting plans, so you can go from idea to live site in one place.', 'kind' => 'info',
				'features' => array( 'Included with our hosting plans', 'Start from a design and change text and images', 'Works with the domain and hosting you choose here', 'Free SSL certificate on your site', 'Help from our team if you get stuck' ),
				'faq' => array( 'What is a website builder?' => 'A tool that lets you create pages by choosing a layout and editing text and images, with no coding.', 'Do I need hosting?' => 'Yes. The builder comes with our hosting plans, which also give you SSL, backups and a control panel.', 'Can I use my own domain?' => 'Yes. Register a domain with us or transfer the one you already own.' ) ),
			'ssl-certificates' => array( 'title' => 'SSL certificates', 'lead' => 'Encrypt your site, show the padlock and avoid "Not secure" warnings. Certificates are issued after domain validation.', 'kind' => 'ssl',
				'features' => array( 'Help with Google rankings: secure sites are favoured', '2048-bit SHA-2 encryption between visitor and server', 'The padlock tells visitors they are in safe hands', 'Support by people, around the clock' ),
				'faq' => array( 'What is an SSL certificate?' => 'A file that lets browsers open an encrypted connection to your site, so logins and payments cannot be read in transit.', 'Do I need one?' => 'Yes for any site with forms, logins or payments. Browsers also warn visitors about sites without one.', 'DV, OV or EV?' => 'DV proves control of the domain and is issued fast. OV and EV also verify the organisation.', 'What is a wildcard certificate?' => 'One certificate for your main domain and all its subdomains.', 'What happens when it expires?' => 'Browsers show a warning until you renew, so renew before the end date.' ) ),
		);
	}
}


if ( ! function_exists( 'db_hc_seo' ) ) {
	/**
	 * Search data per page: focus keyword (kw), meta description, intro paragraphs that use the
	 * keyword in plain sentences (at least five uses on every page, checked by tests/seo/hosting-catalog-test.php)
	 * and the related pages linked at the bottom.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	function db_hc_seo() {
		return array(
			'hosting-plans' => array( 'kw' => 'hosting plans', 'meta' => 'Compare hosting plans for every site: shared, WordPress, eCommerce and Windows hosting, VPS, dedicated servers, SSL and business e-mail.',
				'intro' => array( 'Our hosting plans cover every stage of a website, from a first blog to a busy store. Each of our hosting plans includes fast NVMe storage, a control panel, SSL and daily backups on the shared range.', 'Start with shared hosting plans if you are launching, move to a VPS when traffic grows and choose a dedicated server for the heaviest work. All hosting plans are managed from one account, next to your domains.', 'Not sure which of the hosting plans fits? Compare the plans below, read the questions on each page or ask our team.' ),
				'related' => array( 'hosting/shared', 'servers/linux-vps', 'ssl-certificates', 'email/google-workspace' ) ),
			'hosting/shared' => array( 'kw' => 'cheap web hosting', 'meta' => 'Cheap web hosting on fast NVMe servers from $0.71 a month, with free SSL, daily backups and a control panel. Compare four plans.',
				'intro' => array( 'Looking for cheap web hosting that does not cut corners? Our cheap web hosting plans start at $0.71 a month on a 36-month term and run on NVMe storage with LiteSpeed web servers.', 'Cheap web hosting works well for small business sites, blogs and portfolios. You get a control panel, one-click installs, free SSL and daily backups on every plan.', 'Because cheap web hosting should still be dependable, each account has its own limits, so a busy neighbour cannot slow your site.', 'Choose the cheap web hosting plan that fits today and upgrade when your site grows.' ),
				'related' => array( 'hosting/wordpress', 'hosting/ecommerce', 'servers/linux-vps', 'ssl-certificates' ) ),
			'hosting/wordpress' => array( 'kw' => 'WordPress hosting', 'meta' => 'WordPress hosting with one-click install, LiteSpeed caching, daily backups and malware scanning. Plans from $0.71 a month.',
				'intro' => array( 'Good WordPress hosting makes a WordPress site quick, safe and easy to run. Our WordPress hosting plans start at $0.71 a month and install WordPress in one click.', 'Every WordPress hosting plan uses NVMe storage and LiteSpeed caching, so pages load fast and the admin screen stays responsive.', 'Security matters too. Our WordPress hosting scans for malware all day, filters attacks with a web application firewall and absorbs DDoS traffic.', 'If you run a shop on WooCommerce, see our eCommerce plans, which are WordPress hosting tuned for stores.' ),
				'related' => array( 'hosting/shared', 'hosting/ecommerce', 'ssl-certificates', 'servers/managed-vps' ) ),
			'hosting/ecommerce' => array( 'kw' => 'ecommerce hosting', 'meta' => 'eCommerce hosting for WooCommerce and online stores: fast pages, SSL at checkout, firewall and daily backups. Plans from $0.71 a month.',
				'intro' => array( 'Online stores need ecommerce hosting that stays fast and secure when customers check out. Our ecommerce hosting plans start at $0.71 a month and are tuned for WooCommerce.', 'Speed lifts sales, trust protects them and uptime keeps them coming. Ecommerce hosting gives you all three: NVMe storage, SSL and a firewall.', 'Pick the ecommerce hosting plan by visits and orders, from a first store to a high-traffic shop, and move up as you grow.', 'Every ecommerce hosting plan includes daily backups, malware scanning and DDoS protection.' ),
				'related' => array( 'hosting/wordpress', 'hosting/shared', 'ssl-certificates', 'servers/managed-vps' ) ),
			'hosting/windows' => array( 'kw' => 'Windows hosting', 'meta' => 'Windows hosting for ASP.NET, .NET Core and Microsoft SQL Server with Plesk and NVMe storage. Plans from $1.20 a month.',
				'intro' => array( 'Windows hosting runs ASP.NET, .NET Core and Microsoft SQL Server natively. Our Windows hosting plans start at $1.20 a month on a 36-month term.', 'Choose Windows hosting if your site uses MSSQL, classic ASP, IIS or the full .NET Framework. It avoids the compatibility problems of running them elsewhere.', 'Every Windows hosting plan includes the Plesk control panel, free SSL, daily backups and Git integration.', 'Need more power than Windows hosting on shared servers? See our Windows VPS plans.' ),
				'related' => array( 'servers/windows-vps', 'hosting/shared', 'ssl-certificates', 'servers/dedicated' ) ),
			'servers/linux-vps' => array( 'kw' => 'Linux VPS hosting', 'meta' => 'Linux VPS hosting on KVM with full root access and a dedicated IP, from $4.08 a month. Optional managed service and backup.',
				'intro' => array( 'Linux VPS hosting gives you a server of your own at a fraction of the cost of dedicated hardware. Our Linux VPS hosting starts at $4.08 a month.', 'With Linux VPS hosting you choose the distribution, install what you need and control the server with full root access.', 'Our Linux VPS hosting runs on KVM, so your CPU, memory and storage are reserved for you.', 'Prefer to leave the server care to us? Look at managed VPS hosting.' ),
				'related' => array( 'servers/managed-vps', 'servers/dedicated', 'hosting/shared', 'servers/windows-vps' ) ),
			'servers/managed-vps' => array( 'kw' => 'managed VPS hosting', 'meta' => 'Managed VPS hosting on KVM: our team handles updates, firewall and control panel. Eight plans from $41.90 a month.',
				'intro' => array( 'Managed VPS hosting gives you the power of a virtual server without the server work. Our managed VPS hosting plans start at $41.90 a month.', 'With managed VPS hosting our team provisions the server, installs the control panel, applies updates and configures the firewall.', 'Choose managed VPS hosting if you want to focus on your site or business, and self-managed if you like to run the server yourself.', 'Every managed VPS hosting plan has a dedicated IP, 2 TB of bandwidth and DDoS protection.' ),
				'related' => array( 'servers/linux-vps', 'servers/dedicated', 'hosting/wordpress', 'ssl-certificates' ) ),
			'servers/windows-vps' => array( 'kw' => 'Windows VPS hosting', 'meta' => 'Windows VPS hosting with remote desktop, a Windows licence and KVM virtualisation. Four plans from $11.70 a month.',
				'intro' => array( 'Windows VPS hosting gives you a Windows Server of your own, with remote desktop access and the licence included. Our Windows VPS hosting starts at $11.70 a month.', 'Use Windows VPS hosting for ASP.NET and MSSQL applications, remote desktops, CRM software, team tools or any program that needs Windows.', 'Windows VPS hosting is self-managed, but we still set up the server, fix hardware issues and help with the firewall.', 'Pick the Windows VPS hosting plan by CPU and memory and upgrade whenever you need more.' ),
				'related' => array( 'hosting/windows', 'servers/dedicated', 'servers/linux-vps', 'ssl-certificates' ) ),
			'servers/dedicated' => array( 'kw' => 'dedicated server hosting', 'meta' => 'Dedicated server hosting on bare metal in a US data centre: full root access, no setup fees and free reboots. Plans from $48.70 a month.',
				'intro' => array( 'Dedicated server hosting gives you a whole physical machine for your own use. Our dedicated server hosting starts at $48.70 a month with no setup fees.', 'Choose dedicated server hosting for busy websites, stores, databases, ERP systems, streaming and machine learning workloads.', 'Every dedicated server hosting plan includes full root access, a dedicated IPv4 address, RAID 1 storage and DDoS protection.', 'You can start on a VPS and move to dedicated server hosting when you need all the resources.' ),
				'related' => array( 'servers/managed-vps', 'servers/linux-vps', 'servers/windows-vps', 'hosting/ecommerce' ) ),
			'email/google-workspace' => array( 'kw' => 'Google Workspace', 'meta' => 'Google Workspace for business e-mail on your own domain: Gmail, Meet, Drive and Gemini AI from $2.90 per user a month.',
				'intro' => array( 'Google Workspace gives your business e-mail on your own domain, plus Meet, Drive, Docs and Gemini AI. Google Workspace plans start at $2.90 per user per month.', 'With Google Workspace your team writes from you@yourcompany.com and shares files in real time from any device.', 'We help you set up Google Workspace: verifying the domain, adding DNS records and creating users. We can also move your existing e-mail into Google Workspace.', 'Pick the Google Workspace plan by storage, meeting size and security needs. Ask us if you need more than 300 users.' ),
				'related' => array( 'email/microsoft-365', 'hosting/shared', 'ssl-certificates', 'hosting-plans' ) ),
			'email/microsoft-365' => array( 'kw' => 'Microsoft 365 email', 'meta' => 'Microsoft 365 email with Exchange, Teams and OneDrive from $2.30 per user a month, with setup and migration help.',
				'intro' => array( 'Microsoft 365 email brings Exchange mail, Teams, OneDrive and the Office apps together. Microsoft 365 email plans start at $2.30 per user per month.', 'Choose Microsoft 365 email if your team already works in Word, Excel, PowerPoint and Outlook.', 'We set up Microsoft 365 email, move your mailboxes and help your team get started.', 'Compare the three Microsoft 365 email plans below, or look at Google Workspace as an alternative.' ),
				'related' => array( 'email/google-workspace', 'hosting/shared', 'ssl-certificates', 'hosting-plans' ) ),
			'hosting-deals' => array( 'kw' => 'hosting deals', 'meta' => 'Hosting deals: introductory prices on 36-month hosting plans, with the regular price, your saving and the renewal price for every plan.',
				'intro' => array( 'These hosting deals show what you pay today and what you save against the regular price. Our hosting deals cover shared and Windows hosting.', 'Each of the hosting deals is a 36-month term with the monthly price shown, so you can compare plans fairly.', 'Before you choose among the hosting deals, check the renewal price in the last column. We show it so there are no surprises when the term ends.', 'Every plan in these hosting deals includes SSL, backups and a control panel.' ),
				'related' => array( 'hosting/shared', 'hosting/windows', 'hosting/wordpress', 'hosting-plans' ) ),
			'website-builder' => array( 'kw' => 'website builder', 'meta' => 'A website builder included with our hosting plans: build pages without code, with SSL, hosting and your own domain in one place.',
				'intro' => array( 'A website builder lets you create a site without writing code. Our website builder comes with our hosting plans, so there is nothing extra to install.', 'With the website builder you choose a layout, change the text and images, and publish on your own domain.', 'The website builder runs on the same account as your hosting and domain, which keeps everything in one place.', 'If you get stuck with the website builder, our team can help.', 'Pick a hosting plan to get the website builder, then add a domain.' ),
				'related' => array( 'hosting/shared', 'hosting/wordpress', 'ssl-certificates', 'hosting-plans' ) ),
			'ssl-certificates' => array( 'kw' => 'SSL certificate', 'meta' => 'Buy an SSL certificate to encrypt your site and show the padlock: single domain, multi-domain and wildcard from $7.72 a year.',
				'intro' => array( 'An SSL certificate encrypts the connection between your visitors and your site. Our SSL certificate plans start at $7.72 a year.', 'Without an SSL certificate, browsers warn visitors that your site is not secure. With one, they see the padlock.', 'Pick a single domain SSL certificate for one site, a multi-domain SSL certificate for several or a wildcard SSL certificate for a domain and all its subdomains.', 'Search engines favour secure sites, so an SSL certificate also helps your rankings.' ),
				'related' => array( 'hosting/shared', 'hosting/ecommerce', 'hosting-plans', 'email/google-workspace' ) ),
		);
	}
}

if ( ! function_exists( 'db_hc_url' ) ) {
	function db_hc_url( $slug ) {
		return home_url( '/' . $slug . '/' );
	}
}

if ( ! function_exists( 'db_hc_head' ) ) {
	/** Title, description, canonical, Open Graph and JSON-LD for a catalog page. */
	function db_hc_head( $slug ) {
		$pages = db_hc_pages();
		$p     = $pages[ $slug ];
		$seo   = db_hc_seo()[ $slug ];
		$url   = db_hc_url( $slug );
		$title = ( 'hosting-plans' === $slug ? 'Hosting plans' : $p['title'] ) . ' | Domain Brothers';
		$faq   = array();
		foreach ( (array) ( $p['faq'] ?? array() ) as $q => $a ) {
			$faq[] = array( '@type' => 'Question', 'name' => $q, 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $a ) );
		}
		$crumbs = array( array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => home_url( '/' ) ) );
		if ( 'hosting-plans' !== $slug ) {
			$crumbs[] = array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Hosting plans', 'item' => db_hc_url( 'hosting-plans' ) );
		}
		$crumbs[] = array( '@type' => 'ListItem', 'position' => count( $crumbs ) + 1, 'name' => $p['title'], 'item' => $url );
		$graph = array(
			array( '@type' => 'WebPage', '@id' => $url . '#webpage', 'url' => $url, 'name' => $title, 'description' => $seo['meta'], 'isPartOf' => array( '@id' => home_url( '/#website' ) ), 'inLanguage' => 'en' ),
			array( '@type' => 'BreadcrumbList', '@id' => $url . '#breadcrumb', 'itemListElement' => $crumbs ),
		);
		if ( $faq ) {
			$graph[] = array( '@type' => 'FAQPage', '@id' => $url . '#faq', 'mainEntity' => $faq );
		}
		// Offers only once the plans can really be bought, never while the buttons say "Coming soon".
		$prices = db_hc_prices( $p );
		if ( $prices && db_hc_orderable() ) {
			$graph[] = array( '@type' => 'Product', '@id' => $url . '#product', 'name' => $p['title'], 'description' => $seo['meta'], 'brand' => array( '@type' => 'Brand', 'name' => 'Domain Brothers' ),
				'offers' => array( '@type' => 'AggregateOffer', 'priceCurrency' => 'USD', 'lowPrice' => number_format( min( $prices ), 2, '.', '' ), 'highPrice' => number_format( max( $prices ), 2, '.', '' ), 'offerCount' => count( $prices ), 'url' => $url ) );
		}
		$doc = array( '@context' => 'https://schema.org', '@graph' => $graph );
		add_action( 'wp_head', static function () use ( $seo, $url, $title, $doc ) {
			echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
			if ( ! ( defined( 'DB_RANKMATH_OWNS_HEAD' ) && DB_RANKMATH_OWNS_HEAD ) ) {
				echo '<meta name="description" content="' . esc_attr( $seo['meta'] ) . '">' . "\n";
				echo '<meta property="og:type" content="website"><meta property="og:site_name" content="Domain Brothers"><meta property="og:title" content="' . esc_attr( $title ) . '"><meta property="og:description" content="' . esc_attr( $seo['meta'] ) . '"><meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
			}
			echo '<script type="application/ld+json">' . wp_json_encode( $doc, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		}, 1 );
		add_filter( 'pre_get_document_title', static function () use ( $title ) {
			return $title;
		}, 20 );
	}
}

if ( ! function_exists( 'db_hc_prices' ) ) {
	/** @return float[] The prices on a page, for AggregateOffer. */
	function db_hc_prices( array $p ) {
		$out = array();
		if ( ! isset( $p['kind'] ) || in_array( $p['kind'], array( 'deals', 'info', 'hub' ), true ) ) {
			return $out;
		}
		if ( in_array( $p['kind'], array( 'linux', 'windows' ), true ) ) {
			foreach ( db_hc_plans( $p['kind'] ) as $pl ) {
				$out[] = (float) $pl['m'];
			}
		} elseif ( 'ssl' === $p['kind'] ) {
			foreach ( db_hc_ssl() as $c ) {
				$out[] = (float) $c['y'];
			}
		} elseif ( 'cards' === $p['kind'] ) {
			foreach ( $p['cards'] as $c ) {
				if ( 0 === strpos( $c[1], '$' ) ) {
					$out[] = (float) str_replace( ',', '', substr( $c[1], 1 ) );
				}
			}
		}
		return $out;
	}
}

if ( ! function_exists( 'db_hc_orderable' ) ) {
	/** True once hosting is on sale (plan buttons are real). */
	function db_hc_orderable() {
		return function_exists( 'db_dr_settings' ) && ! empty( db_dr_settings()['hosting_on'] ) && function_exists( 'db_dr_can_order' ) && db_dr_can_order();
	}
}

if ( ! function_exists( 'db_hc_sitemap_xml' ) ) {
	function db_hc_sitemap_xml() {
		$lastmod = gmdate( 'c', (int) filemtime( __FILE__ ) );
		$xml     = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
		foreach ( array_keys( db_hc_pages() ) as $slug ) {
			$xml .= '<url><loc>' . esc_url( db_hc_url( $slug ) ) . '</loc><lastmod>' . esc_html( $lastmod ) . '</lastmod></url>' . "\n";
		}
		return $xml . '</urlset>' . "\n";
	}
}


if ( ! function_exists( 'db_hc_sections' ) ) {
	/**
	 * Extra sections per page, shown between "What is included" and the questions.
	 * Each: [ heading, type, items ]. Types: cards (title + text), steps (ordered), list, table (header row first).
	 * Only facts we were given are used; nothing is invented.
	 *
	 * @param string $slug Page slug.
	 * @return array<int,array{0:string,1:string,2:array}>
	 */
	function db_hc_sections( $slug ) {
		$shared_cp = array( 'One-click installs of WordPress and other apps', 'Manage domains, subdomains and DNS', 'Upload and organise files quickly', 'Create business e-mail accounts', 'Database management tools', 'Visitor and performance statistics', 'Built-in security tools', 'Several programming environments' );
		$all = array(
			'hosting/shared' => array(
				array( 'Why choose our cheap web hosting', 'cards', array(
					array( 'Light on your pocket', 'Powerful features and dependable performance at a price that fits a small budget.' ),
					array( 'Fair renewal pricing', 'Renewal prices are shown on every plan, so there are no surprises later.' ),
					array( 'Easy setup', 'From activation to your first page, setup is simple and quick.' ),
					array( 'Enterprise hardware', 'Servers built on enterprise-grade hardware for speed and reliability.' ),
					array( 'NVMe-based servers', 'Faster page loads and smoother performance than older disks.' ),
					array( 'Malware protection', 'Continuous monitoring to catch threats early.' ),
					array( 'No overselling', 'Balanced server use keeps performance steady for every customer.' ),
					array( 'Uptime commitment', 'We aim for 99.9% uptime so your site stays online.' ),
				) ),
				array( 'A control panel that does the work', 'list', $shared_cp ),
			),
			'hosting/wordpress' => array(
				array( 'From blank page to published in five steps', 'steps', array(
					'Register your domain: a unique, memorable name that fits your topic.',
					'Choose your hosting plan: pick the size that fits your traffic.',
					'Install WordPress: the one-click installer sets it up in minutes.',
					'Pick a theme: choose a design that suits your brand.',
					'Start publishing: write posts, add images and grow your audience.',
				) ),
				array( 'Hosting that helps your search rankings', 'cards', array(
					array( 'Faster load times', 'Search engines favour quick sites, and NVMe storage with caching keeps pages fast.' ),
					array( 'Reliable uptime', 'A site that is online when crawlers visit builds trust and ranking.' ),
					array( 'Well-placed servers', 'Servers close to your visitors reduce delay.' ),
					array( 'Free SSL for HTTPS', 'HTTPS is a ranking signal, and it keeps visitors safe.' ),
				) ),
				array( 'How we protect your website', 'cards', array(
					array( 'Security scanning', 'Constant scans for malware, hacking attempts and injection attacks.' ),
					array( 'DDoS protection', 'Traffic is watched around the clock and suspicious floods are blocked.' ),
					array( 'Web application firewall', 'Requests are checked and suspicious ones blocked before they reach your site.' ),
				) ),
			),
			'hosting/ecommerce' => array(
				array( 'Pick a plan for the size of your store', 'table', array(
					array( 'Plan', 'Best for', 'Monthly visits' ),
					array( 'Basic', 'New stores and local businesses', 'Up to 10,000' ),
					array( 'Essential', 'Expanding brands and campaign spikes', 'Up to 25,000' ),
					array( 'Professional', 'Established stores with a large catalogue', 'Up to 50,000' ),
					array( 'Enterprise', 'High-traffic and large stores', 'Up to 100,000' ),
				) ),
				array( 'Built for selling', 'cards', array(
					array( 'Ready to sell', 'A pre-configured platform you can launch with one click.' ),
					array( 'Optimised for WooCommerce', 'Stable performance and quick pages for your store.' ),
					array( 'Several carts', 'Run more than one cart or store on the same plan.' ),
					array( 'Payment-friendly', 'Set up for secure checkouts and PCI-minded payment processing.' ),
				) ),
				array( 'Protection for your store', 'list', array( 'Free SSL certificate for a trusted checkout', 'Password-protected directories', 'Hotlink protection for your images and files', 'IP blocker for unwanted visitors', 'Built-in DDoS protection', 'Firewall that filters threats and intrusions' ) ),
			),
			'hosting/windows' => array(
				array( 'Who Windows hosting is for', 'cards', array(
					array( 'ASP.NET and .NET Core developers', 'Full support means fewer compatibility problems.' ),
					array( 'MSSQL database users', 'Microsoft SQL Server works best on Windows.' ),
					array( 'Teams in the Microsoft ecosystem', 'Fits your existing Microsoft tools and workflow.' ),
					array( 'Enterprise applications', 'A solid base for demanding business software.' ),
					array( 'Classic ASP and VBScript apps', 'Keep older applications running without a rebuild.' ),
					array( 'Full .NET Framework apps', 'All .NET components are supported.' ),
				) ),
				array( 'More Windows hosting features', 'list', array( 'Plesk control panel', 'Business e-mail accounts', '1-click script installs', 'Free website migration help', 'Web shield protection with DDoS filtering', 'HTTP/2 for faster delivery', 'Latest stable Windows Server, .NET and MSSQL versions', 'Support around the clock' ) ),
			),
			'servers/linux-vps' => array(
				array( 'A VPS for every kind of project', 'cards', array(
					array( 'Developers and coders', 'Host development environments, run Docker containers, deploy Node.js, Python and Laravel, manage Git repositories and build staging sites.' ),
					array( 'Growing businesses', 'High-traffic websites, CRM and ERP applications, company portals, eCommerce stores and internal tools.' ),
					array( 'Agencies and multi-site managers', 'Host several client websites, run reseller hosting with WHM and cPanel, and keep client backups together.' ),
					array( 'Demanding applications', 'Trading bots, AI tools, VPN hosting, automation tools and custom server applications.' ),
				) ),
				array( 'Choose your Linux', 'list', array( 'Ubuntu', 'CentOS', 'AlmaLinux' ) ),
				array( 'Everything a high-performance VPS needs', 'cards', array(
					array( 'Instant setup', 'Your VPS is ready in minutes.' ),
					array( 'No resource overselling', 'Your resources are reserved for you.' ),
					array( 'Live migration', 'A running server can move between hosts without downtime.' ),
					array( 'Fast network', 'Up to 250 Mb/s connectivity.' ),
					array( 'Free SSL certificate', 'Secure connections to your site.' ),
					array( 'SSH and SFTP access', 'Secure file and server management.' ),
					array( 'Strong isolation', 'KVM with SELinux and sVirt keeps virtual servers separate.' ),
					array( 'RAID 6 storage', 'Better fault tolerance and faster data handling.' ),
				) ),
				array( 'Control panels and backup', 'list', array( 'Webuzo with Softaculous, from $3.05 a month', 'DirectAdmin, cPanel and Plesk', 'Backup: $1.50 a month for 10 GB' ) ),
			),
			'servers/managed-vps' => array(
				array( 'Managed or self-managed', 'cards', array(
					array( 'Self-managed', 'You run the server. We still provision it, fix hardware issues, install the control panel, upgrade resources, set up the firewall and give standard support.' ),
					array( 'Fully managed', 'We also look after maintenance and updates, control-panel tasks, firewall management, domain support, service support and technical help from a senior technician.' ),
				) ),
				array( 'Powerful, safe and flexible', 'cards', array(
					array( 'No overselling', 'The resources you buy are the resources you get.' ),
					array( 'Live migration', 'KVM can move a running server between hosts without interrupting it.' ),
					array( 'Fast network', 'Up to 250 Mb/s connectivity.' ),
					array( 'Free SSL', 'Secure connections to your site.' ),
					array( 'SSH and SFTP', 'Secure remote access to manage files.' ),
					array( 'Instant setup', 'Your server is prepared as soon as you order.' ),
					array( 'RAID 6 storage', 'Two parity blocks for data protection and speed.' ),
					array( 'Strong isolation', 'KVM with SELinux and sVirt keeps virtual servers separate and secure.' ),
				) ),
				array( 'Control panels', 'list', array( 'Webuzo: simple app management with Softaculous, from $3.05 a month', 'DirectAdmin', 'cPanel', 'Plesk' ) ),
			),
			'servers/windows-vps' => array(
				array( 'Why a Windows VPS', 'cards', array(
					array( 'Familiar and easy', 'If you use Windows on your computer, managing the server feels natural.' ),
					array( 'Reach it from anywhere', 'Remote desktop lets you manage the server securely while you travel.' ),
					array( 'Built for Microsoft apps', 'Ideal for ASP.NET, MSSQL and other Microsoft technologies.' ),
					array( 'Easy to scale', 'Add resources as you grow without disrupting your applications.' ),
					array( 'Fits the Microsoft ecosystem', 'Works with Office, Outlook and other Microsoft tools.' ),
					array( 'Secure and steady', 'Regular updates, a firewall and full administrator control.' ),
				) ),
				array( 'What you can do with it', 'list', array( 'Host your website or blog', 'Run an online store', 'Host applications', 'Remote desktop access', 'Secure data storage', 'Team collaboration', 'Backup and recovery', 'Run CRM software' ) ),
				array( 'Plesk add-on prices', 'table', array(
					array( 'Edition', 'Per month' ),
					array( 'Web Admin', '$14.00' ),
					array( 'Web Pro', '$21.50' ),
					array( 'Web Host', '$34.00' ),
				) ),
				array( 'Self-managed, with help', 'list', array( 'Server provisioning and setup', 'Hardware-related fixes', 'Control panel installation', 'Server resource upgrades', 'Security firewall setup', 'Standard support' ) ),
			),
			'servers/dedicated' => array(
				array( 'What dedicated servers are used for', 'list', array( 'Website hosting', 'eCommerce platforms', 'Database management', 'ERP systems', 'Application hosting', 'Media streaming', 'Data analytics software', 'Data storage', 'IoT back-end infrastructure', 'Machine learning' ) ),
				array( 'Self-managed, with help', 'list', array( 'Server provisioning and setup', 'Hardware-related fixes', 'Control panel installation', 'Server resource upgrades', 'Security firewall setup', 'Standard support' ) ),
				array( 'Built for performance', 'cards', array(
					array( 'Bare metal', 'Dedicated resources for your workload.' ),
					array( 'Xeon processors', 'Strong CPUs for demanding tasks.' ),
					array( 'Remote management', 'Reach your server from anywhere.' ),
					array( 'Choice of operating system', 'Set the server up the way you need.' ),
					array( 'Network redundancy', 'High availability and minimal downtime.' ),
					array( 'US data centre', 'Low latency for visitors in the United States.' ),
				) ),
			),
			'email/google-workspace' => array(
				array( 'Compare the plans', 'table', array(
					array( '', 'Starter', 'Standard', 'Plus', 'Enterprise' ),
					array( 'Storage per user', '30 GB', '2 TB', '5 TB', '5 TB, more on request' ),
					array( 'Video meeting size', '100', '150', '500', '1,000' ),
					array( 'Meeting length', '24 hours', '24 hours', '24 hours', '24 hours' ),
					array( 'Maximum users', '300', '300', '300', 'No limit' ),
				) ),
				array( 'Why Google Workspace', 'cards', array(
					array( 'Look professional', 'Use you@yourcompany.com instead of a free address.' ),
					array( 'Communicate anywhere', 'Gmail, Meet and Chat work in the office and on the move.' ),
					array( 'Collaborate easily', 'Shared drives and live editing keep teams in step.' ),
					array( 'Stay productive', 'Secure storage and connected tools speed up everyday work.' ),
				) ),
			),
			'email/microsoft-365' => array(
				array( 'Compare the plans', 'table', array(
					array( '', 'Business Basic', 'Business Standard', 'Business Premium' ),
					array( 'Users', '1 to 300', '1 to 300', '1 to 300' ),
					array( 'Devices', 'Web and mobile apps', 'Up to 5 PCs or Macs, 5 tablets, 5 phones', 'Up to 5 PCs or Macs, 5 tablets, 5 phones' ),
					array( 'Storage per user', '1 TB', '1 TB', '1 TB' ),
				) ),
				array( 'Why Microsoft 365 e-mail', 'cards', array(
					array( 'Powerful tools', 'Industry-standard apps that keep your business organised.' ),
					array( 'Real-time collaboration', 'Work together on documents from anywhere.' ),
					array( 'Every device', 'Files sync across desktop, tablet and phone.' ),
					array( 'Cloud access', 'Store, edit and share without local storage limits.' ),
					array( 'One place for communication', 'Teams, Outlook and SharePoint bring chat, meetings, mail and files together.' ),
				) ),
			),
			'ssl-certificates' => array(
				array( 'How an SSL certificate keeps a site safe', 'steps', array(
					'A visitor arrives. Your certificate builds an encrypted tunnel between their browser and your server.',
					'The padlock appears next to your address, telling visitors they can trust the site.',
					'Data is protected. Personal details turn into unreadable code in transit, so attackers cannot read them.',
				) ),
				array( 'Why SSL matters', 'cards', array(
					array( 'Protects data everywhere', 'Logins and payments are encrypted.' ),
					array( 'Builds visitor confidence', 'A secure site shows you value privacy.' ),
					array( 'Boosts SEO', 'Search engines favour secure sites.' ),
					array( 'Secures every form', 'Logins, sign-ups and contact forms stay encrypted.' ),
					array( 'Essential for payments', 'Card details are protected in transit.' ),
					array( 'No "Not secure" warnings', 'Browsers warn about sites without SSL.' ),
				) ),
			),
		);
		return $all[ $slug ] ?? array();
	}
}

if ( ! function_exists( 'db_hc_sections_html' ) ) {
	/** @return string HTML of the extra sections for a page. */
	function db_hc_sections_html( $slug ) {
		$h = '';
		foreach ( db_hc_sections( $slug ) as $sec ) {
			$h .= '<h2>' . esc_html( $sec[0] ) . '</h2>';
			if ( 'cards' === $sec[1] ) {
				$h .= '<ul class="dbhc-feat">';
				foreach ( $sec[2] as $c ) {
					$h .= '<li><strong>' . esc_html( $c[0] ) . '</strong><br>' . esc_html( $c[1] ) . '</li>';
				}
				$h .= '</ul>';
			} elseif ( 'steps' === $sec[1] ) {
				$h .= '<ol class="dbhc-steps">';
				foreach ( $sec[2] as $t ) {
					$h .= '<li>' . esc_html( $t ) . '</li>';
				}
				$h .= '</ol>';
			} elseif ( 'list' === $sec[1] ) {
				$h .= '<ul class="dbhc-feat dbhc-tick">';
				foreach ( $sec[2] as $t ) {
					$h .= '<li>' . esc_html( $t ) . '</li>';
				}
				$h .= '</ul>';
			} elseif ( 'table' === $sec[1] ) {
				$rows = $sec[2];
				$head = array_shift( $rows );
				$h   .= '<div class="dbhc-tw"><table class="dbhc-t"><thead><tr>';
				foreach ( $head as $c ) {
					$h .= '<th scope="col">' . esc_html( $c ) . '</th>';
				}
				$h .= '</tr></thead><tbody>';
				foreach ( $rows as $r ) {
					$h .= '<tr>';
					foreach ( $r as $i => $c ) {
						$h .= 0 === $i ? '<th scope="row">' . esc_html( $c ) . '</th>' : '<td>' . esc_html( $c ) . '</td>';
					}
					$h .= '</tr>';
				}
				$h .= '</tbody></table></div>';
			}
		}
		return $h;
	}
}


if ( ! function_exists( 'db_hc_art' ) ) {
	/**
	 * A decorative illustration for the intro of a page (inline SVG, no image request).
	 *
	 * @param string $slug Page slug.
	 * @return string
	 */
	function db_hc_art( $slug ) {
		$k = 'servers';
		if ( false !== strpos( $slug, 'email' ) ) {
			$k = 'mail';
		} elseif ( 'ssl-certificates' === $slug ) {
			$k = 'lock';
		} elseif ( 'website-builder' === $slug ) {
			$k = 'browser';
		} elseif ( 'hosting-deals' === $slug ) {
			$k = 'tag';
		} elseif ( false !== strpos( $slug, 'dedicated' ) ) {
			$k = 'rack';
		} elseif ( false !== strpos( $slug, 'vps' ) ) {
			$k = 'cloud';
		} elseif ( 'hosting-plans' === $slug ) {
			$k = 'globe';
		}
		$bg   = '<defs><linearGradient id="dbhcg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#0b1220"/><stop offset="1" stop-color="#14606a"/></linearGradient></defs><rect width="480" height="340" rx="28" fill="url(#dbhcg)"/>'
			. '<g fill="#ffffff" opacity=".07"><circle cx="60" cy="50" r="3"/><circle cx="110" cy="50" r="3"/><circle cx="160" cy="50" r="3"/><circle cx="60" cy="90" r="3"/><circle cx="110" cy="90" r="3"/><circle cx="160" cy="90" r="3"/><circle cx="380" cy="290" r="3"/><circle cx="420" cy="290" r="3"/><circle cx="380" cy="250" r="3"/><circle cx="420" cy="250" r="3"/></g>';
		$lime = '#9bd14b';
		switch ( $k ) {
			case 'mail':
				$g = '<rect x="110" y="95" width="260" height="170" rx="18" fill="#fff"/><path d="M118 108l112 85a20 20 0 0 0 24 0l112-85" fill="none" stroke="#0b1220" stroke-width="12" stroke-linecap="round" stroke-linejoin="round"/><circle cx="360" cy="105" r="30" fill="' . $lime . '"/><path d="M346 105l10 10 18-20" fill="none" stroke="#0b1220" stroke-width="8" stroke-linecap="round" stroke-linejoin="round"/>';
				break;
			case 'lock':
				$g = '<path d="M240 70l105 38v70c0 60-45 92-105 112-60-20-105-52-105-112v-70z" fill="#fff"/><rect x="200" y="162" width="80" height="62" rx="12" fill="#0b1220"/><path d="M212 162v-18a28 28 0 0 1 56 0v18" fill="none" stroke="#0b1220" stroke-width="12"/><circle cx="240" cy="192" r="9" fill="' . $lime . '"/>';
				break;
			case 'browser':
				$g = '<rect x="95" y="80" width="290" height="190" rx="16" fill="#fff"/><rect x="95" y="80" width="290" height="38" rx="16" fill="#e2e8f0"/><circle cx="118" cy="99" r="6" fill="#ef4444"/><circle cx="138" cy="99" r="6" fill="#f59e0b"/><circle cx="158" cy="99" r="6" fill="' . $lime . '"/><rect x="118" y="140" width="120" height="14" rx="7" fill="#0b1220"/><rect x="118" y="166" width="190" height="10" rx="5" fill="#94a3b8"/><rect x="118" y="186" width="160" height="10" rx="5" fill="#94a3b8"/><rect x="118" y="220" width="86" height="30" rx="15" fill="' . $lime . '"/><rect x="270" y="140" width="95" height="90" rx="12" fill="#14606a"/>';
				break;
			case 'tag':
				$g = '<path d="M130 120l120-20 110 110-100 100L130 220z" fill="#fff"/><circle cx="180" cy="150" r="14" fill="#0b1220"/><text x="268" y="238" font-family="Arial,sans-serif" font-size="64" font-weight="800" fill="#0b1220" transform="rotate(45 268 238)">%</text><circle cx="360" cy="90" r="30" fill="' . $lime . '"/>';
				break;
			case 'rack':
				$g = '<rect x="150" y="62" width="180" height="216" rx="14" fill="#fff"/>';
				foreach ( array( 80, 130, 180, 230 ) as $y ) {
					$g .= '<rect x="166" y="' . $y . '" width="148" height="36" rx="8" fill="#0b1220"/><circle cx="188" cy="' . ( $y + 18 ) . '" r="6" fill="' . $lime . '"/><rect x="214" y="' . ( $y + 13 ) . '" width="80" height="10" rx="5" fill="#334155"/>';
				}
				break;
			case 'cloud':
				$g = '<path d="M150 190a50 50 0 0 1 8-99 70 70 0 0 1 134-8 55 55 0 0 1 18 107z" fill="#fff"/><rect x="190" y="205" width="100" height="26" rx="8" fill="#0b1220"/><rect x="190" y="238" width="100" height="26" rx="8" fill="#0b1220"/><circle cx="206" cy="218" r="5" fill="' . $lime . '"/><circle cx="206" cy="251" r="5" fill="' . $lime . '"/>';
				break;
			case 'globe':
				$g = '<circle cx="240" cy="170" r="98" fill="#fff"/><g fill="none" stroke="#0b1220" stroke-width="8"><ellipse cx="240" cy="170" rx="42" ry="98"/><path d="M142 170h196M156 120h168M156 220h168"/></g><circle cx="338" cy="100" r="22" fill="' . $lime . '"/>';
				break;
			default:
				$g = '<rect x="140" y="82" width="200" height="56" rx="12" fill="#fff"/><rect x="140" y="150" width="200" height="56" rx="12" fill="#fff"/><rect x="140" y="218" width="200" height="56" rx="12" fill="#fff"/>';
				foreach ( array( 110, 178, 246 ) as $y ) {
					$g .= '<circle cx="170" cy="' . $y . '" r="8" fill="' . $lime . '"/><rect x="198" y="' . ( $y - 5 ) . '" width="110" height="10" rx="5" fill="#0b1220"/>';
				}
		}
		return '<svg class="dbhc-svg" viewBox="0 0 480 340" role="presentation" focusable="false" aria-hidden="true">' . $bg . $g . '</svg>';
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
		$h     = '<style>.dbhc{max-width:none;margin:0;padding:0 0 56px;color:#374151}.dbhc-intro{display:grid;grid-template-columns:minmax(0,1.35fr) minmax(0,1fr);gap:56px;align-items:center;margin:8px 0 8px}.dbhc-art{display:block}.dbhc-svg{display:block;width:100%;height:auto;border-radius:28px}@media (max-width:960px){.dbhc-intro{grid-template-columns:1fr;gap:24px}.dbhc-art{display:none}}.dbhc-card>.dbhc-btn,.dbhc-card>.dbhc-soon{margin-top:auto;align-self:stretch;text-align:center}.dbhc h2{font-size:clamp(22px,2.6vw,30px);margin:40px 0 12px;color:#0f172a}.dbhc-steps{margin:0;padding-left:22px;display:grid;gap:10px;max-width:760px}.dbhc-tick li:before{content:"\2713";color:#0a7c4a;font-weight:800;margin-right:8px}.dbhc-tw{overflow-x:auto}.dbhc-t{border-collapse:collapse;min-width:480px;width:100%;background:#fff}.dbhc-t th,.dbhc-t td{padding:12px 14px;border:1px solid #d9dee7;text-align:left}.dbhc-t thead th{background:#f1f5f9}.dbhc-p{font-size:17px;line-height:1.7;max-width:none;margin:0 0 14px}.dbhc-rel{display:flex;flex-wrap:wrap;gap:10px;list-style:none;margin:0;padding:0}.dbhc-rel a{display:inline-flex;align-items:center;min-height:44px;padding:0 18px;border:1.5px solid #0b1f3a;border-radius:999px;color:#0b1f3a;font-weight:700;text-decoration:none}.dbhc-lead{font-size:20px;line-height:1.6;max-width:none;margin:0 0 20px;color:#0f172a}'
			. '.dbhc-grid{display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(min(100%,250px),1fr))}.dbhc-card{display:flex;flex-direction:column;gap:10px;padding:22px;border:1px solid #d9dee7;border-radius:16px;background:#fff}'
			. '.dbhc-card.is-pop{border:2px solid #0b1f3a}.dbhc-pop{align-self:flex-start;padding:2px 10px;border-radius:999px;background:#0b1f3a;color:#fff;font-size:12px;font-weight:700}.dbhc-card h3{margin:0;font-size:22px;color:#0f172a}'
			. '.dbhc-price{font-size:34px;font-weight:800;color:#0f172a}.dbhc-price small{font-size:15px;font-weight:600;color:#475569}.dbhc-card ul{list-style:none;margin:0;padding:0;display:grid;gap:8px}.dbhc-card li:before{content:"\2713";color:#0a7c4a;font-weight:800;margin-right:8px}'
			. '.dbhc-note{font-size:14px;color:#475569;margin:0}.dbhc-soon{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:0 22px;border:2px dashed #94a3b8;border-radius:999px;font-weight:700;color:#475569;margin-top:auto}'
			. '.dbhc-btn{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:0 24px;border-radius:999px;background:#0b1f3a;color:#fff!important;font-weight:700;text-decoration:none!important}'
			. '.dbhc-feat{list-style:none;margin:0;padding:0;display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr))}.dbhc-feat li{padding:16px 18px;border:1px solid #d9dee7;border-radius:14px;background:#fff}'
			. '.dbhc details{border:1px solid #d9dee7;border-radius:12px;background:#fff;padding:0 18px;margin:0 0 10px}.dbhc summary{cursor:pointer;min-height:48px;display:flex;align-items:center;font-weight:700;color:#0f172a}.dbhc details p{margin:0 0 16px}</style>'
			. '<div class="dbhc"><div class="dbhc-intro"><div class="dbhc-introtxt"><p class="dbhc-lead">' . esc_html( $p['lead'] ) . '</p>';
		foreach ( (array) ( db_hc_seo()[ $slug ]['intro'] ?? array() ) as $para ) {
			$h .= '<p class="dbhc-p">' . esc_html( $para ) . '</p>';
		}
		$h .= '</div><div class="dbhc-art">' . db_hc_art( $slug ) . '</div></div>';
		if ( 'hub' === $p['kind'] ) {
			$h .= '<h2>Choose a hosting type</h2><div class="dbhc-grid">';
			foreach ( array( 'hosting/shared', 'hosting/wordpress', 'hosting/ecommerce', 'hosting/windows', 'hosting-deals', 'website-builder', 'servers/linux-vps', 'servers/managed-vps', 'servers/windows-vps', 'servers/dedicated', 'email/google-workspace', 'email/microsoft-365', 'ssl-certificates' ) as $k ) {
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
		} elseif ( 'deals' === $p['kind'] ) {
			foreach ( array( 'linux' => 'Shared and WordPress hosting', 'windows' => 'Windows hosting' ) as $kind => $label ) {
				$h .= '<h2>' . esc_html( $label ) . '</h2><div class="dbhc-tw"><table class="dbhc-t"><thead><tr><th scope="col">Plan</th><th scope="col">Per month</th><th scope="col">36 months</th><th scope="col">Regular price</th><th scope="col">You save</th><th scope="col">Renews at</th></tr></thead><tbody>';
				foreach ( db_hc_plans( $kind ) as $pl ) {
					$save = $pl['r'] > 0 ? (int) round( 100 * ( 1 - $pl['t'] / $pl['r'] ) ) : 0;
					$h   .= '<tr><th scope="row">' . esc_html( $pl['name'] ) . '</th><td>' . esc_html( db_hc_money( $pl['m'] ) ) . '</td><td>' . esc_html( db_hc_money( $pl['t'] ) ) . '</td><td>' . esc_html( db_hc_money( $pl['r'] ) ) . '</td><td>' . (int) $save . '%</td><td>' . esc_html( db_hc_money( $pl['n'] ) ) . '/month</td></tr>';
				}
				$h .= '</tbody></table></div>';
			}
		} elseif ( 'info' === $p['kind'] ) {
			$h .= '<p><a class="dbhc-btn" href="' . esc_url( db_hc_url( 'hosting/shared' ) ) . '">See hosting plans</a></p>';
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
		$h .= db_hc_sections_html( $slug );
		if ( ! empty( $p['faq'] ) ) {
			$h .= '<h2>Questions</h2>';
			foreach ( $p['faq'] as $q => $a ) {
				$h .= '<details><summary>' . esc_html( $q ) . '</summary><p>' . esc_html( $a ) . '</p></details>';
			}
		}
		$h .= '<h2>Related pages</h2><ul class="dbhc-rel">';
		foreach ( (array) ( db_hc_seo()[ $slug ]['related'] ?? array() ) as $rs ) {
			if ( isset( $pages[ $rs ] ) ) {
				$h .= '<li><a href="' . esc_url( db_hc_url( $rs ) ) . '">' . esc_html( $pages[ $rs ]['title'] ) . '</a></li>';
			}
		}
		$h .= '<li><a href="' . esc_url( db_hc_url( 'hosting-plans' ) ) . '">All hosting plans</a></li><li><a href="' . esc_url( home_url( '/domain-transfer/' ) ) . '">Transfer a domain</a></li></ul>';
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
	db_hc_head( $slug );
	$back = 'hosting-plans' === $slug ? '' : '<p><a class="dbhc-back" href="' . esc_url( db_hc_url( 'hosting-plans' ) ) . '">&larr; All hosting plans</a></p>';
	db_sales_render( $p['title'], $p['title'], $back . db_hc_body( $slug ) );
}, 11 );

add_action( 'template_redirect', function () {
	if ( is_admin() || ! function_exists( 'db_sales_request_path' ) || 'hosting-sitemap.xml' !== db_sales_request_path() || ! db_hc_visible() ) {
		return;
	}
	status_header( 200 );
	header( 'Content-Type: application/xml; charset=UTF-8' );
	echo db_hc_sitemap_xml(); // phpcs:ignore WordPress.Security.EscapeOutput
	exit;
}, 2 );

add_filter( 'robots_txt', function ( $output ) {
	return db_hc_visible() && ! ( function_exists( 'db_dr_showcase' ) && db_dr_showcase() ) ? $output . "\nSitemap: " . home_url( '/hosting-sitemap.xml' ) . "\n" : $output;
} );

add_filter( 'rank_math/sitemap/index', function ( $xml ) {
	return db_hc_visible() && ! ( function_exists( 'db_dr_showcase' ) && db_dr_showcase() ) ? $xml . '<sitemap><loc>' . esc_url( home_url( '/hosting-sitemap.xml' ) ) . '</loc><lastmod>' . esc_html( gmdate( 'c', (int) filemtime( __FILE__ ) ) ) . '</lastmod></sitemap>' : $xml;
} );

/* A top-level "Hosting" menu (desktop mega menu and phone drawer), shown while the catalog is visible. */
add_filter( 'db_header_panels', function ( $panels ) {
	if ( ! function_exists( 'db_hc_visible' ) || ! db_hc_visible() ) {
		return $panels;
	}
	$u   = static function ( $slug ) {
		return db_hc_url( $slug );
	};
	$new = array(
		'label' => 'Hosting',
		'href'  => $u( 'hosting-plans' ),
		'cols'  => array(
			array( 'Hosting', array(
				array( 'Shared hosting', $u( 'hosting/shared' ), 'Fast and cheap, for a first site' ),
				array( 'WordPress hosting', $u( 'hosting/wordpress' ), 'One-click install, built-in caching' ),
				array( 'eCommerce hosting', $u( 'hosting/ecommerce' ), 'For WooCommerce and online stores' ),
				array( 'Windows hosting', $u( 'hosting/windows' ), 'ASP.NET and Microsoft SQL Server' ),
				array( 'Hosting deals', $u( 'hosting-deals' ), 'Introductory prices and savings' ),
				array( 'Website builder', $u( 'website-builder' ), 'Build a site without code' ),
			) ),
			array( 'Servers', array(
				array( 'Linux VPS', $u( 'servers/linux-vps' ), 'Your own server from $4.08 a month' ),
				array( 'Managed VPS', $u( 'servers/managed-vps' ), 'We look after the server' ),
				array( 'Windows VPS', $u( 'servers/windows-vps' ), 'Remote desktop and licence included' ),
				array( 'Dedicated servers', $u( 'servers/dedicated' ), 'Bare metal, full root access' ),
			) ),
			array( 'E-mail and security', array(
				array( 'Google Workspace', $u( 'email/google-workspace' ), 'Business e-mail with Gmail and Meet' ),
				array( 'Microsoft 365 e-mail', $u( 'email/microsoft-365' ), 'Exchange, Teams and OneDrive' ),
				array( 'SSL certificates', $u( 'ssl-certificates' ), 'Encrypt your site, show the padlock' ),
			) ),
		),
		'card'  => array( 'Not sure what you need?', 'Tell us about your site and we point you to the right plan.', 'Compare hosting plans', $u( 'hosting-plans' ) ),
	);
	$out = array();
	$put = false;
	foreach ( $panels as $p ) {
		if ( ! $put && isset( $p['label'] ) && 'Services' === $p['label'] ) {
			$out[] = $new;
			$put   = true;
		}
		$out[] = $p;
	}
	if ( ! $put ) {
		$out[] = $new;
	}
	return $out;
} );
