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
			'servers/dedicated' => array( 'title' => 'Dedicated servers', 'lead' => 'Bare-metal servers with full root access, no setup fees and free reboots.', 'kind' => 'cards', 'unit' => 'per month',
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
			'servers/dedicated' => array( 'kw' => 'dedicated server hosting', 'meta' => 'Dedicated server hosting on bare metal: full root access, no setup fees and free reboots. Plans from $48.70 a month.',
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

if ( ! function_exists( 'db_hc_onpage' ) ) {
	/**
	 * On-page SEO data per page: the h1 (contains the focus keyword), the title tag (60 characters
	 * at most, keyword first) and one outside source worth reading on the subject.
	 *
	 * @param string $slug Page slug.
	 * @return array{h1:string,title:string,src:array{0:string,1:string}}
	 */
	function db_hc_onpage( $slug ) {
		$all = array(
			'hosting-plans'          => array( 'Hosting plans', 'Hosting Plans: Web, VPS, Servers & Email | Domain Brothers', array( 'Core Web Vitals, explained by Google', 'https://web.dev/articles/vitals' ) ),
			'hosting/shared'         => array( 'Cheap web hosting', 'Cheap Web Hosting from $0.71/mo | Domain Brothers', array( 'How Google looks at page experience', 'https://developers.google.com/search/docs/appearance/page-experience' ) ),
			'hosting/wordpress'      => array( 'WordPress hosting', 'WordPress Hosting from $0.71/mo | Domain Brothers', array( 'WordPress server requirements', 'https://wordpress.org/about/requirements/' ) ),
			'hosting/ecommerce'      => array( 'eCommerce hosting', 'Ecommerce Hosting for Online Stores | Domain Brothers', array( 'WooCommerce server requirements', 'https://woocommerce.com/document/server-requirements/' ) ),
			'hosting/windows'        => array( 'Windows hosting', 'Windows Hosting with ASP.NET & MSSQL | Domain Brothers', array( 'ASP.NET, from Microsoft', 'https://dotnet.microsoft.com/en-us/apps/aspnet' ) ),
			'hosting-deals'          => array( 'Hosting deals', 'Hosting Deals on 36-Month Plans | Domain Brothers', array( 'Core Web Vitals, explained by Google', 'https://web.dev/articles/vitals' ) ),
			'website-builder'        => array( 'Website builder', 'Website Builder: No Code Needed | Domain Brothers', array( 'Google\'s SEO starter guide', 'https://developers.google.com/search/docs/fundamentals/seo-starter-guide' ) ),
			'servers/linux-vps'      => array( 'Linux VPS hosting', 'Linux VPS Hosting from $4.08/mo | Domain Brothers', array( 'KVM, the Linux virtualisation project', 'https://linux-kvm.org/page/Main_Page' ) ),
			'servers/managed-vps'    => array( 'Managed VPS hosting', 'Managed VPS Hosting from $41.90/mo | Domain Brothers', array( 'KVM in the Linux kernel documentation', 'https://www.kernel.org/doc/html/latest/virt/kvm/index.html' ) ),
			'servers/windows-vps'    => array( 'Windows VPS hosting', 'Windows VPS Hosting from $11.70/mo | Domain Brothers', array( 'Windows Server documentation', 'https://learn.microsoft.com/en-us/windows-server/' ) ),
			'servers/dedicated'      => array( 'Dedicated server hosting', 'Dedicated Server Hosting from $48.70/mo | Domain Brothers', array( 'Why server response time matters', 'https://web.dev/articles/ttfb' ) ),
			'email/google-workspace' => array( 'Google Workspace', 'Google Workspace for Business Email | Domain Brothers', array( 'Google Workspace, from Google', 'https://workspace.google.com/' ) ),
			'email/microsoft-365'    => array( 'Microsoft 365 email', 'Microsoft 365 Email for Business | Domain Brothers', array( 'Microsoft 365 documentation', 'https://learn.microsoft.com/en-us/microsoft-365/' ) ),
			'ssl-certificates'       => array( 'SSL certificates', 'SSL Certificate from $7.72/yr | Domain Brothers', array( 'How certificates work, by Let\'s Encrypt', 'https://letsencrypt.org/how-it-works/' ) ),
		);
		$r = $all[ $slug ] ?? array( '', '', array( '', '' ) );
		return array( 'h1' => $r[0], 'title' => $r[1], 'src' => $r[2] );
	}
}

if ( ! function_exists( 'db_hc_head' ) ) {
	/** Title, description, canonical, Open Graph and JSON-LD for a catalog page. */
	function db_hc_head( $slug ) {
		$pages = db_hc_pages();
		$p     = $pages[ $slug ];
		$seo   = db_hc_seo()[ $slug ];
		$url   = db_hc_url( $slug );
		$op    = db_hc_onpage( $slug );
		$title = '' !== $op['title'] ? $op['title'] : $p['title'] . ' | Domain Brothers';
		list( $photo ) = db_hc_photo( $slug );
		$image = ( '' !== $photo && function_exists( 'plugins_url' ) ) ? plugins_url( 'assets/hosting/' . $photo . '.webp', __FILE__ ) : '';
		$faq   = array();
		// The Help Center prints its own FAQPage markup for the page when it has answers for it.
		if ( ! ( function_exists( 'db_kb_has' ) && db_kb_has( $slug ) ) ) {
			foreach ( (array) ( $p['faq'] ?? array() ) as $q => $a ) {
				$faq[] = array( '@type' => 'Question', 'name' => $q, 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $a ) );
			}
		}
		$crumbs = array( array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => home_url( '/' ) ) );
		if ( 'hosting-plans' !== $slug ) {
			$crumbs[] = array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Hosting plans', 'item' => db_hc_url( 'hosting-plans' ) );
		}
		$crumbs[] = array( '@type' => 'ListItem', 'position' => count( $crumbs ) + 1, 'name' => $p['title'], 'item' => $url );
		$graph = array(
			array_filter( array( '@type' => 'WebPage', '@id' => $url . '#webpage', 'url' => $url, 'name' => $title, 'description' => $seo['meta'], 'isPartOf' => array( '@id' => home_url( '/#website' ) ), 'inLanguage' => 'en', 'breadcrumb' => array( '@id' => $url . '#breadcrumb' ),
				'primaryImageOfPage' => '' !== $image ? array( '@type' => 'ImageObject', 'url' => $image, 'width' => 1200, 'height' => 900 ) : null ) ),
			array( '@type' => 'BreadcrumbList', '@id' => $url . '#breadcrumb', 'itemListElement' => $crumbs ),
		);
		if ( $faq ) {
			$graph[] = array( '@type' => 'FAQPage', '@id' => $url . '#faq', 'mainEntity' => $faq );
		}
		// The service itself, with its price range. Until ordering opens the offer says so (PreOrder).
		$svc_prices = db_hc_prices( $p );
		if ( 'hub' === $p['kind'] ) {
			$items = array();
			foreach ( $pages as $k => $pp ) {
				if ( $k !== $slug ) {
					$items[] = array( '@type' => 'ListItem', 'position' => count( $items ) + 1, 'name' => db_hc_onpage( $k )['h1'], 'url' => db_hc_url( $k ) );
				}
			}
			$graph[] = array( '@type' => 'ItemList', '@id' => $url . '#list', 'name' => 'Hosting plans', 'itemListElement' => $items );
		} else {
			$svc = array( '@type' => 'Service', '@id' => $url . '#service', 'name' => $op['h1'], 'serviceType' => $seo['kw'], 'description' => $seo['meta'], 'url' => $url,
				'provider' => array( '@type' => 'Organization', 'name' => 'Domain Brothers', 'url' => home_url( '/' ) ), 'areaServed' => 'Worldwide' );
			if ( '' !== $image ) {
				$svc['image'] = $image;
			}
			if ( $svc_prices ) {
				$svc['offers'] = array( '@type' => 'AggregateOffer', 'priceCurrency' => 'USD', 'lowPrice' => number_format( min( $svc_prices ), 2, '.', '' ), 'highPrice' => number_format( max( $svc_prices ), 2, '.', '' ), 'offerCount' => count( $svc_prices ),
					'availability' => db_hc_orderable() ? 'https://schema.org/InStock' : 'https://schema.org/PreOrder', 'url' => $url );
			}
			$graph[] = $svc;
		}
		// Offers only once the plans can really be bought, never while the buttons say "Coming soon".
		$prices = db_hc_prices( $p );
		if ( $prices && db_hc_orderable() ) {
			$graph[] = array( '@type' => 'Product', '@id' => $url . '#product', 'name' => $p['title'], 'description' => $seo['meta'], 'brand' => array( '@type' => 'Brand', 'name' => 'Domain Brothers' ),
				'offers' => array( '@type' => 'AggregateOffer', 'priceCurrency' => 'USD', 'lowPrice' => number_format( min( $prices ), 2, '.', '' ), 'highPrice' => number_format( max( $prices ), 2, '.', '' ), 'offerCount' => count( $prices ), 'url' => $url ) );
		}
		$doc = array( '@context' => 'https://schema.org', '@graph' => $graph );
		add_action( 'wp_head', static function () use ( $seo, $url, $title, $doc, $image ) {
			echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
			if ( ! ( defined( 'DB_RANKMATH_OWNS_HEAD' ) && DB_RANKMATH_OWNS_HEAD ) ) {
				echo '<meta name="description" content="' . esc_attr( $seo['meta'] ) . '">' . "\n";
				echo '<meta property="og:type" content="website"><meta property="og:site_name" content="Domain Brothers"><meta property="og:title" content="' . esc_attr( $title ) . '"><meta property="og:description" content="' . esc_attr( $seo['meta'] ) . '"><meta property="og:url" content="' . esc_url( $url ) . '">'
					. ( '' !== $image ? '<meta property="og:image" content="' . esc_url( $image ) . '"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="900"><meta name="twitter:card" content="summary_large_image"><meta name="twitter:image" content="' . esc_url( $image ) . '">' : '' ) . "\n";
			}
			echo '<script type="application/ld+json">' . wp_json_encode( $doc, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		}, 1 );
		// db_sales_render() sets its own title at priority 40; these are later. Rank Math owns the head
		// on staging and production and has no data for these virtual pages, so it is fed here.
		foreach ( array( 'pre_get_document_title', 'rank_math/frontend/title', 'rank_math/opengraph/facebook/og_title', 'rank_math/opengraph/twitter/twitter_title' ) as $hook ) {
			add_filter( $hook, static function () use ( $title ) {
				return $title;
			}, 60 );
		}
		foreach ( array( 'rank_math/frontend/description', 'rank_math/opengraph/facebook/og_description', 'rank_math/opengraph/twitter/twitter_description' ) as $hook ) {
			add_filter( $hook, static function () use ( $seo ) {
				return $seo['meta'];
			}, 60 );
		}
		if ( '' !== $image ) {
			foreach ( array( 'rank_math/opengraph/facebook/image', 'rank_math/opengraph/twitter/image' ) as $hook ) {
				add_filter( $hook, static function () use ( $image ) {
					return $image;
				}, 60 );
			}
		}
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
				array( 'Choose your Linux', 'os', array(
					array( 'Ubuntu', 'ubuntu', 'The most widely used server Linux. Large community, frequent updates and the newest software. A good first choice for websites, apps and developer tools.' ),
					array( 'CentOS', 'centos', 'A stable, enterprise-style Linux that changes slowly. Pick it when you follow guides written for Red Hat family systems or run older software.' ),
					array( 'AlmaLinux', 'almalinux', 'A free, community-run Red Hat compatible Linux built for long-term stability. A good fit for production sites and control panels such as cPanel.' ),
				) ),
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
				array( 'Choose your control panel', 'os', array(
					array( 'Webuzo', 'webuzo', 'Simple app management with one-click installs through Softaculous, from $3.05 a month. A light, friendly panel for one or a few sites.' ),
					array( 'cPanel', 'cpanel', 'The best-known hosting panel, with WHM for managing many accounts. Pick it when you resell hosting or follow guides written for cPanel.' ),
					array( 'DirectAdmin', 'directadmin', 'A fast, light panel that uses little memory, so more of your server goes to your sites.' ),
					array( 'Plesk', 'plesk', 'A polished panel with strong tools for WordPress and for agencies that manage many client sites.' ),
				), 'The panel is installed when your server is set up. Tell us your choice when you order, or ask us which fits.' ),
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
				array( 'Choose your Windows Server', 'os', array(
					array( 'Windows Server 2019', 'windows', 'A mature release that many business applications were built and tested on. Choose it when your software vendor names this version.' ),
					array( 'Windows Server 2022', 'windows', 'A widely used release with modern security defaults. A good all-round choice for new .NET and SQL Server projects.' ),
					array( 'Windows Server 2025', 'windows', 'The newest release. Choose it for a new project that will run for years and has no older version requirement.' ),
				), 'The version is set when your server is provisioned. Tell us your choice when you order.' ),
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
				array( 'Choose your control panel', 'os', array(
					array( 'cPanel', 'cpanel', 'The best-known hosting panel, with WHM for managing many accounts. Pick it when you resell hosting or follow guides written for cPanel.' ),
					array( 'DirectAdmin', 'directadmin', 'A fast, light panel that uses little memory, so more of your server goes to your sites.' ),
					array( 'Plesk', 'plesk', 'A polished panel with strong tools for WordPress and for agencies that manage many client sites.' ),
					array( 'Webuzo', 'webuzo', 'Simple app management with one-click installs through Softaculous. A light, friendly panel for a few sites.' ),
				), 'The panel is installed when your server is set up. Tell us your choice when you order, or ask us which fits.' ),
				array( 'Built for performance', 'cards', array(
					array( 'Bare metal', 'Dedicated resources for your workload.' ),
					array( 'Xeon processors', 'Strong CPUs for demanding tasks.' ),
					array( 'Remote management', 'Reach your server from anywhere.' ),
					array( 'Choice of operating system', 'Set the server up the way you need.' ),
					array( 'Network redundancy', 'High availability and minimal downtime.' ),
					array( 'Location confirmed before you order', 'Tell us where your visitors are and we confirm the server location that fits before you pay.' ),
				) ),
			),
			'email/google-workspace' => array(
				array( 'Work out your monthly price', 'seats' ),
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
				array( 'Work out your monthly price', 'seats' ),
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

if ( ! function_exists( 'db_hc_icon' ) ) {
	/**
	 * A line icon chosen from the words of a label (decorative; aria-hidden).
	 *
	 * @param string $text Label the icon sits next to, or an icon name prefixed with "=".
	 * @param int    $size Pixel size.
	 * @return string Inline SVG.
	 */
	function db_hc_icon( $text, $size = 24 ) {
		$paths = array(
			'bolt'    => '<path d="M13 2 4 14h7l-1 8 9-12h-7z"/>',
			'shield'  => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="m9 12 2 2 4-4"/>',
			'lock'    => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
			'mail'    => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
			'chat'    => '<path d="M21 12a8 8 0 0 1-11.8 7L4 20l1.2-4.2A8 8 0 1 1 21 12z"/>',
			'server'  => '<rect x="3" y="4" width="18" height="7" rx="2"/><rect x="3" y="13" width="18" height="7" rx="2"/><path d="M7 7.5h.01M7 16.5h.01"/>',
			'stack'   => '<ellipse cx="12" cy="6" rx="8" ry="3"/><path d="M4 6v6c0 1.7 3.6 3 8 3s8-1.3 8-3V6M4 12v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"/>',
			'refresh' => '<path d="M20 11a8 8 0 0 0-14.9-3M4 4v4h4M4 13a8 8 0 0 0 14.9 3M20 20v-4h-4"/>',
			'panel'   => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M9 9v11"/>',
			'globe'   => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3.2 3 14.8 0 18M12 3c-3 3.2-3 14.8 0 18"/>',
			'code'    => '<path d="m8 7-5 5 5 5M16 7l5 5-5 5M14 4l-4 16"/>',
			'cart'    => '<path d="M3 4h2l2.4 11h10.2L20 7H6.3"/><circle cx="9" cy="19" r="1.5"/><circle cx="17" cy="19" r="1.5"/>',
			'tag'     => '<path d="M3 12V4h8l10 10-8 8z"/><path d="M7.5 8h.01"/>',
			'rocket'  => '<path d="M12 3c4 2 6 6 6 10l-3 3H9l-3-3c0-4 2-8 6-10z"/><circle cx="12" cy="10" r="2"/><path d="m9 16-1 5 4-2 4 2-1-5"/>',
			'chart'   => '<path d="M4 20V10M10 20V4M16 20v-8M22 20H2"/>',
			'users'   => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.5-3.5 3-5.5 6.5-5.5s6 2 6.5 5.5M16 5a3.5 3.5 0 0 1 0 7M18 14.5c2 .6 3.2 2.5 3.5 5.5"/>',
			'cloud'   => '<path d="M7 18a4 4 0 0 1-.5-8 6 6 0 0 1 11.6-1.5A4.5 4.5 0 0 1 18 18z"/>',
			'video'   => '<rect x="3" y="6" width="13" height="12" rx="2"/><path d="m16 10 5-3v10l-5-3"/>',
			'spark'   => '<path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8zM19 16l.7 2.3L22 19l-2.3.7L19 22l-.7-2.3L16 19l2.3-.7z"/>',
			'cpu'     => '<rect x="6" y="6" width="12" height="12" rx="2"/><path d="M9 2v4M15 2v4M9 18v4M15 18v4M2 9h4M2 15h4M18 9h4M18 15h4"/>',
			'key'     => '<circle cx="8" cy="15" r="4"/><path d="m11 12 9-9M16 7l3 3"/>',
			'window'  => '<path d="M3 5.5 11 4v7.5H3zM13 3.7 21 2.5v9h-8zM3 13h8v7.5l-8-1.5zM13 13h8v9l-8-1.2z"/>',
			'check'   => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
			'arrow'   => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		);
		$t     = strtolower( (string) $text );
		$name  = 'check';
		if ( '' !== $t && '=' === $t[0] ) {
			$name = substr( $t, 1 );
		} else {
			$rules = array(
				'lock'    => 'ssl|https|encrypt|padlock|certificate',
				'shield'  => 'malware|ddos|firewall|secur|protect|shield|isolation|spam|phishing|dispute|safe',
				'mail'    => 'mail|outlook|exchange|gmail',
				'chat'    => 'support|help|people|ticket|whatsapp|assist|team looks|we look after|managed by',
				'refresh' => 'backup|migrat|restore|renew|recover|update|maintenance',
				'window'  => 'windows|asp\.net|\.net|mssql|microsoft',
				'panel'   => 'panel|plesk|cpanel|webuzo|directadmin|dashboard|wordpress|website builder|layout',
				'cart'    => 'store|ecommerce|woocommerce|cart|\\bsell|checkout|payment|shop',
				'tag'     => 'pric|pocket|budget|cheap|deal|saving|cost|afford|spend',
				'bolt'    => 'nvme|fast|speed|quick|litespeed|performance|instant|latency|load|http\/2',
				'chart'   => 'uptime|seo|rank|statistic|analytic|traffic|grow|scal|visits|overselling',
				'rocket'  => 'setup|launch|install|one-click|1-click|start|publish|build|ready',
				'code'    => 'developer|coder|code|node|python|git|laravel|docker|programming|ssh|sftp|ubuntu|centos|almalinux|linux',
				'key'     => 'root|licen|access|remote desktop|rdp',
				'cpu'     => 'cpu|processor|xeon|ram|hardware|bare metal|vcpu|demanding|power',
				'stack'   => 'database|storage|raid|disk|drive|file',
				'video'   => 'meet|video|teams|streaming|media',
				'spark'   => '\bai\b|gemini|notebook|smart',
				'globe'   => 'domain|dns|network|data cent|global|anywhere|everywhere|device|operating system|ipv4',
				'users'   => 'user|agenc|collaborat|business|client|professional|look professional|ecosystem|enterprise',
				'cloud'   => 'cloud|vps|virtual|kvm|migration',
				'server'  => 'server|dedicated|host',
			);
			foreach ( $rules as $icon => $re ) {
				if ( preg_match( '#' . $re . '#', $t ) ) {
					$name = $icon;
					break;
				}
			}
		}
		if ( ! isset( $paths[ $name ] ) ) {
			$name = 'check';
		}
		return '<svg viewBox="0 0 24 24" width="' . (int) $size . '" height="' . (int) $size . '" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
	}
}

if ( ! function_exists( 'db_hc_logo_map' ) ) {
	/** Brand word (regex) => logo file in assets/logos/. Marks only name the product they sit next to. */
	function db_hc_logo_map() {
		return array(
			'ubuntu'         => 'ubuntu',
			'centos'         => 'centos',
			'almalinux'      => 'almalinux',
			'debian'         => 'debian',
			'rocky'          => 'rockylinux',
			'cpanel'         => 'cpanel',
			'plesk'          => 'plesk',
			'woocommerce'    => 'woocommerce',
			'wordpress'      => 'wordpress',
			'windows'        => 'windows',
			'microsoft'      => 'microsoft',
			'gmail'          => 'gmail',
			'google drive'   => 'googledrive',
			'google meet|\\bmeet,|, meet\\b' => 'googlemeet',
			'google calendar' => 'googlecalendar',
			'gemini'         => 'googlegemini',
			'google workspace' => 'gmail',
			'\.net'          => 'dotnet',
			'asp\.net'       => 'dotnet',
			'php'            => 'php',
			'mysql'          => 'mysql',
			'mariadb'        => 'mariadb',
			'nginx'          => 'nginx',
			'docker'         => 'docker',
			'node\.?js'      => 'nodedotjs',
			'python'         => 'python',
			'laravel'        => 'laravel',
			'git\b'          => 'git',
			'kubernetes'     => 'kubernetes',
			"let's encrypt"  => 'letsencrypt',
			'openssl'        => 'openssl',
			'cloudflare'     => 'cloudflare',
			'stripe'         => 'stripe',
			'paypal'         => 'paypal',
			'visa'           => 'visa',
			'mastercard'     => 'mastercard',
			'directadmin'    => 'directadmin',
			'webuzo'         => 'webuzo',
			'softaculous'    => 'softaculous',
			'litespeed'      => 'litespeed',
			'microsoft teams|\\bteams,|, teams\\b' => 'teams',
			'outlook'        => 'outlook',
			'onedrive'       => 'onedrive',
			'\bkvm\b'        => 'kvm',
			'nvme'           => 'nvme',
			'raid 6'         => 'raid',
			'\bssh\b'        => 'ssh',
			'remote desktop' => 'rdp',
			'mssql|sql server' => 'mssql',
			'selinux'        => 'selinux',
			'http/2'         => 'http2',
			'sftp'           => 'sftp',
			'\bwhm\b'        => 'whm',
			'imunify'        => 'imunify',
		);
	}
}

if ( ! function_exists( 'db_hc_logos_in' ) ) {
	/**
	 * Logo keys for the brands named in a text (each file once, in order of appearance).
	 *
	 * @param string $text Label or sentence.
	 * @param int    $max  Most logos to return.
	 * @return string[]
	 */
	function db_hc_logos_in( $text, $max = 3 ) {
		$t   = strtolower( (string) $text );
		$hit = array();
		foreach ( db_hc_logo_map() as $re => $file ) {
			if ( preg_match( '#' . str_replace( '#', '\#', $re ) . '#', $t, $m, PREG_OFFSET_CAPTURE ) ) {
				$hit[ $file ] = min( $hit[ $file ] ?? PHP_INT_MAX, $m[0][1] );
			}
		}
		asort( $hit );
		return array_slice( array_keys( $hit ), 0, $max );
	}
}

if ( ! function_exists( 'db_hc_logo' ) ) {
	/** A bundled brand mark as an image (decorative: the product name is written next to it). */
	function db_hc_logo( $file, $size = 26 ) {
		$base = function_exists( 'plugins_url' ) ? plugins_url( 'assets/logos/', __FILE__ ) : '/assets/logos/';
		return '<img class="dbhc-logo" src="' . esc_url( $base . $file . '.svg' ) . '" alt="" width="' . (int) $size . '" height="' . (int) $size . '" loading="lazy" decoding="async">';
	}
}

if ( ! function_exists( 'db_hc_mark' ) ) {
	/** The brand logo when the text names a brand we have a mark for, else the line icon. */
	function db_hc_mark( $text, $size = 24 ) {
		$l = db_hc_logos_in( $text, 1 );
		return $l ? db_hc_logo( $l[0], $size ) : db_hc_icon( $text, $size );
	}
}

if ( ! function_exists( 'db_hc_form_url' ) ) {
	/** The request form that fits a page: servers, e-mail or general hosting advice. */
	function db_hc_form_url( $slug ) {
		if ( ! function_exists( 'db_rf_url' ) ) {
			return home_url( '/contact-us/' );
		}
		if ( 0 === strpos( $slug, 'servers/' ) ) {
			return db_rf_url( 'server-quote' );
		}
		if ( 0 === strpos( $slug, 'email/' ) ) {
			return db_rf_url( 'email-setup' );
		}
		return db_rf_url( 'hosting-advice' );
	}
}

if ( ! function_exists( 'db_hc_hero' ) ) {
	/**
	 * Short headline and highlight chips per page (facts already on the page).
	 *
	 * @param string $slug Page slug.
	 * @return array{0:string,1:string[]}
	 */
	function db_hc_hero( $slug ) {
		$all = array(
			'hosting-plans'          => array( 'Everything your website needs, in one place.', array( 'Hosting', 'Servers', 'Business e-mail', 'SSL' ) ),
			'hosting/shared'         => array( 'Fast hosting. Small price.', array( 'NVMe storage', 'Free SSL', 'Daily backups', 'Control panel' ) ),
			'hosting/wordpress'      => array( 'WordPress, at full speed.', array( 'One-click install', 'LiteSpeed caching', 'Free SSL', 'Malware scanning' ) ),
			'hosting/ecommerce'      => array( 'Hosting built to sell.', array( 'WooCommerce ready', 'SSL at checkout', 'Firewall', 'Daily backups' ) ),
			'hosting/windows'        => array( 'Made for .NET.', array( 'ASP.NET and .NET Core', 'Microsoft SQL Server', 'Plesk panel', 'Free SSL' ) ),
			'hosting-deals'          => array( 'More hosting. Less spend.', array( '36-month terms', 'Renewal price shown', 'SSL included' ) ),
			'website-builder'        => array( 'A website, without the code.', array( 'No coding', 'Your own domain', 'SSL included' ) ),
			'servers/linux-vps'      => array( 'A server of your own.', array( 'KVM virtualisation', 'Full root access', 'Dedicated IP', 'DDoS protection' ) ),
			'servers/managed-vps'    => array( 'A VPS we run for you.', array( 'Managed by our team', 'Control panel', 'Dedicated IP', 'DDoS protection' ) ),
			'servers/windows-vps'    => array( 'Windows Server, ready when you are.', array( 'Remote desktop', 'Licence included', 'KVM virtualisation', 'Dedicated IP' ) ),
			'servers/dedicated'      => array( 'All the power. All yours.', array( 'Bare metal', 'Full root access', '1 Gbps port', 'No setup fee' ) ),
			'email/google-workspace' => array( 'Business e-mail that works together.', array( 'Gmail', 'Meet', 'Drive', 'Gemini AI' ) ),
			'email/microsoft-365'    => array( 'Office and e-mail, everywhere.', array( 'Outlook', 'Teams', 'OneDrive', 'Office apps' ) ),
			'ssl-certificates'       => array( 'Show the padlock. Earn the trust.', array( 'Domain validation', '2048-bit encryption', 'Wildcard option' ) ),
		);
		return $all[ $slug ] ?? array( '', array() );
	}
}

if ( ! function_exists( 'db_hc_unit' ) ) {
	/** "/month", "/year" or "/user/month" for the lowest price of a page. Pure. */
	function db_hc_unit( array $p ) {
		if ( 'ssl' === $p['kind'] ) {
			return '/year';
		}
		return ( 'cards' === $p['kind'] && false !== strpos( (string) ( $p['unit'] ?? '' ), 'user' ) ) ? '/user/month' : '/month';
	}
}

if ( ! function_exists( 'db_hc_css' ) ) {
	/** Styles of the catalog pages (one block, printed once per page). */
	function db_hc_css() {
		return '<style>'
			. '.dbhc{--ink:#0b1220;--mute:#5b6577;--line:#e6eaf0;--soft:#f4f6fa;--lime:#b5e61d;max-width:none;margin:0;padding:0 0 8px;color:#334155;font-size:17px;line-height:1.6}'
			. '.dbhc *{box-sizing:border-box}.dbhc p{margin:0}'
			. '.dbhc h2{font-size:clamp(28px,3.4vw,44px);line-height:1.08;letter-spacing:-.02em;margin:0 0 12px;color:var(--ink);font-weight:800;text-wrap:balance}'
			. '.dbhc h3{margin:0;color:var(--ink);font-size:22px;line-height:1.2;letter-spacing:-.01em}'
			. '.dbhc-eye{display:inline-flex;align-items:center;gap:8px;padding:6px 14px;border-radius:999px;background:#eef6d2;color:#3f5200;font-size:13px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;margin:0 0 16px}'
			. '.dbhc-sec{margin-top:clamp(56px,7vw,96px)}.dbhc-sec--band{background:var(--soft);border-radius:36px;padding:clamp(36px,5vw,72px) clamp(20px,4vw,56px)}'
			. '.dbhc-head{max-width:780px;margin:0 auto clamp(28px,3vw,44px);text-align:center}.dbhc-head p.dbhc-sub{color:var(--mute);font-size:19px}'
			// Hero.
			. '.dbhc-hero{display:grid;grid-template-columns:minmax(0,1.1fr) minmax(0,.9fr);gap:clamp(24px,5vw,72px);align-items:center;padding:clamp(28px,5vw,64px);border-radius:36px;background:linear-gradient(135deg,#f6fbe6 0%,#eef3ff 55%,#e6f6f3 100%)}'
			. '.dbhc-hero h2{font-size:clamp(34px,4.6vw,60px);line-height:1.02;letter-spacing:-.03em;margin:0 0 18px}'
			. '.dbhc-from{display:flex;align-items:baseline;gap:8px;margin:0 0 24px;color:var(--mute);font-weight:600}.dbhc-from b{font-size:clamp(34px,4vw,48px);line-height:1;letter-spacing:-.03em;color:var(--ink);font-weight:800}'
			. '.dbhc-cta-row{display:flex;flex-wrap:wrap;gap:12px;margin:0 0 26px}'
			. '.dbhc-chips{list-style:none;margin:0;padding:0;display:flex;flex-wrap:wrap;gap:10px}.dbhc-chips li{display:inline-flex;align-items:center;gap:8px;padding:8px 14px;border-radius:999px;background:rgba(255,255,255,.8);border:1px solid rgba(11,18,32,.08);font-size:14.5px;font-weight:600;color:var(--ink)}.dbhc-chips svg{color:#4d6600}'
			. '.dbhc-art{display:block}.dbhc-svg{display:block;width:100%;height:auto;border-radius:28px;filter:drop-shadow(0 30px 40px rgba(11,18,32,.22))}'
			// Buttons.
			. '.dbhc-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:52px;padding:0 28px;border:0;border-radius:999px;background:var(--ink);color:#fff!important;font-weight:700;font-size:16px;text-decoration:none!important;cursor:pointer;transition:transform .2s ease,background .2s ease}'
			. '.dbhc-btn:hover{background:#1b2a44;transform:translateY(-1px)}.dbhc-btn:focus-visible,.dbhc a:focus-visible{outline:3px solid #7aa300;outline-offset:3px}'
			. '.dbhc-btn--ghost{background:transparent;color:var(--ink)!important;box-shadow:inset 0 0 0 1.5px var(--ink)}.dbhc-btn--ghost:hover{background:rgba(11,18,32,.06)}'
			. '.dbhc-btn--lime{background:var(--lime);color:#0b1220!important}.dbhc-btn--lime:hover{background:#c6f03a}'
			// Plan cards.
			. '.dbhc-grid{display:grid;gap:22px;grid-template-columns:repeat(auto-fit,minmax(min(100%,255px),1fr));align-items:stretch;padding-top:14px}'
			. '.dbhc-card{position:relative;display:flex;flex-direction:column;gap:14px;padding:30px 26px 26px;border-radius:28px;background:#fff;border:1px solid var(--line);box-shadow:0 1px 2px rgba(11,18,32,.04),0 16px 36px -22px rgba(11,18,32,.28);transition:transform .25s ease,box-shadow .25s ease}'
			. '.dbhc-card:hover{transform:translateY(-4px);box-shadow:0 1px 2px rgba(11,18,32,.04),0 26px 48px -22px rgba(11,18,32,.36)}'
			. '.dbhc-card.is-pop{background:linear-gradient(160deg,#0b1220 0%,#123440 100%);border-color:transparent;color:#cbd5e1}.dbhc-card.is-pop h3,.dbhc-card.is-pop .dbhc-price{color:#fff}.dbhc-card.is-pop .dbhc-note,.dbhc-card.is-pop .dbhc-price small{color:#a9b6c9}'
			. '.dbhc-pop{position:absolute;top:-13px;left:26px;padding:5px 12px;border-radius:999px;background:var(--lime);color:#0b1220;font-size:12px;font-weight:800;letter-spacing:.05em;text-transform:uppercase}'
			. '.dbhc-save{align-self:flex-start;padding:4px 10px;border-radius:999px;background:#eef6d2;color:#3f5200;font-size:13px;font-weight:800}.is-pop .dbhc-save{background:rgba(181,230,29,.16);color:var(--lime)}'
			. '.dbhc-price{font-size:46px;font-weight:800;letter-spacing:-.03em;line-height:1;color:var(--ink)}.dbhc-price small{font-size:15px;font-weight:600;letter-spacing:0;color:var(--mute)}'
			. '.dbhc-note{font-size:14.5px;line-height:1.5;color:var(--mute)}'
			. '.dbhc-card ul{list-style:none;margin:4px 0 6px;padding:16px 0 0;border-top:1px solid var(--line);display:grid;gap:10px}.is-pop ul{border-color:rgba(255,255,255,.14)}'
			. '.dbhc-card li{display:flex;gap:10px;align-items:flex-start;font-size:15.5px;line-height:1.45}'
			. '.dbhc-ck{flex:none;width:20px;height:20px;border-radius:50%;background:#eef6d2;color:#4d6600;display:grid;place-items:center;margin-top:1px}.is-pop .dbhc-ck{background:rgba(181,230,29,.18);color:var(--lime)}'
			. '.dbhc-card>.dbhc-btn,.dbhc-card>.dbhc-soon{margin-top:auto;align-self:stretch;text-align:center}'
			. '.dbhc-soon{display:inline-flex;align-items:center;justify-content:center;min-height:52px;padding:0 22px;border-radius:999px;background:#eef1f6;color:#475569;font-weight:700}.is-pop .dbhc-soon{background:rgba(255,255,255,.12);color:#e2e8f0}'
			. '.dbhc-fine{max-width:900px;margin:22px auto 0;text-align:center;font-size:14.5px;color:var(--mute)}'
			// Icon tiles.
			. '.dbhc-tiles{list-style:none;margin:0;padding:0;display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(min(100%,270px),1fr))}'
			. '.dbhc-tile{display:flex;flex-direction:column;gap:12px;padding:24px;border-radius:24px;background:#fff;border:1px solid var(--line);transition:transform .25s ease}.dbhc-tile:hover{transform:translateY(-3px)}'
			. '.dbhc-sec--band .dbhc-tile,.dbhc-sec--band .dbhc-checks li,.dbhc-sec--band .dbhc-steps li{border-color:transparent;box-shadow:0 1px 2px rgba(11,18,32,.05)}'
			. '.dbhc-tile b{font-size:18px;line-height:1.3;color:var(--ink)}.dbhc-tile span.dbhc-tx{color:var(--mute);font-size:15.5px;line-height:1.55}'
			. '.dbhc-ic{width:48px;height:48px;border-radius:14px;display:grid;place-items:center;background:#eef6d2;color:#4d6600}'
			. '.dbhc-tiles>li:nth-child(6n+2) .dbhc-ic{background:#dff3f1;color:#0f5a63}.dbhc-tiles>li:nth-child(6n+3) .dbhc-ic{background:#e3ecff;color:#1d4ed8}.dbhc-tiles>li:nth-child(6n+4) .dbhc-ic{background:#efe7ff;color:#6d28d9}.dbhc-tiles>li:nth-child(6n+5) .dbhc-ic{background:#fff1d6;color:#92400e}.dbhc-tiles>li:nth-child(6n) .dbhc-ic{background:#ffe4ea;color:#be123c}'
			// Check list.
			. '.dbhc-checks{list-style:none;margin:0;padding:0;display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(min(100%,270px),1fr))}.dbhc-checks li{display:flex;gap:12px;align-items:center;padding:16px 18px;border-radius:18px;background:#fff;border:1px solid var(--line);font-weight:600;color:var(--ink);line-height:1.4}.dbhc-checks .dbhc-ck{width:26px;height:26px}'
			// Steps.
			. '.dbhc-steps{list-style:none;counter-reset:dbhcs;margin:0;padding:0;display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr))}'
			. '.dbhc-steps li{counter-increment:dbhcs;display:flex;flex-direction:column;gap:8px;padding:24px;border-radius:24px;background:#fff;border:1px solid var(--line)}'
			. '.dbhc-steps li:before{content:counter(dbhcs);display:grid;place-items:center;width:42px;height:42px;border-radius:50%;background:var(--ink);color:var(--lime);font-weight:800;font-size:18px;margin-bottom:6px}'
			. '.dbhc-steps b{font-size:18px;color:var(--ink);line-height:1.3}.dbhc-steps span{color:var(--mute);font-size:15.5px}'
			// Tables.
			. '.dbhc-tw{overflow-x:auto;border-radius:24px;border:1px solid var(--line);background:#fff;box-shadow:0 16px 36px -26px rgba(11,18,32,.3)}.dbhc-tw:focus-visible{outline:3px solid #7aa300;outline-offset:3px}'
			. '.dbhc-t{border-collapse:collapse;width:100%;min-width:560px;font-size:16px;margin:0}.dbhc-t th,.dbhc-t td{padding:16px 20px;text-align:left;border:0;border-bottom:1px solid var(--line)}'
			. '.dbhc-t thead th{background:var(--ink);color:#fff;font-size:13px;letter-spacing:.06em;text-transform:uppercase}.dbhc-t tbody th{color:var(--ink);font-weight:700}.dbhc-t tbody tr:nth-child(even){background:#fafbfd}.dbhc-t tbody tr:last-child>*{border-bottom:0}'
			. '.dbhc-t .dbhc-save{display:inline-block}.dbhc-tlabel{margin:28px 0 14px;font-size:22px}'
			// Two-column text blocks, FAQ.
			. '.dbhc-split{display:grid;grid-template-columns:minmax(0,.8fr) minmax(0,1.4fr);gap:clamp(24px,5vw,72px);align-items:start}.dbhc-split .dbhc-body p{font-size:18px;line-height:1.7;margin:0 0 16px}.dbhc-split .dbhc-sub{color:var(--mute);font-size:18px;margin:0 0 20px}'
			. '.dbhc details{border-bottom:1px solid var(--line)}.dbhc details:first-of-type{border-top:1px solid var(--line)}'
			. '.dbhc summary{list-style:none;cursor:pointer;display:flex;justify-content:space-between;gap:16px;align-items:center;padding:20px 0;font-weight:700;font-size:18px;line-height:1.35;color:var(--ink)}.dbhc summary::-webkit-details-marker{display:none}'
			. '.dbhc summary:after{content:"+";flex:none;width:32px;height:32px;border-radius:50%;background:var(--soft);display:grid;place-items:center;font-size:20px;font-weight:500}.dbhc details[open] summary:after{content:"\2212"}'
			. '.dbhc summary:focus-visible{outline:3px solid #7aa300;outline-offset:4px;border-radius:8px}.dbhc details p{margin:0 0 20px;color:var(--mute)}'
			// Hub and related cards.
			. '.dbhc-links{list-style:none;margin:0;padding:0;display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(min(100%,270px),1fr))}'
			. '.dbhc-link{display:flex;flex-direction:column;gap:10px;height:100%;padding:24px;border-radius:24px;background:#fff;border:1px solid var(--line);color:#334155!important;text-decoration:none!important;transition:transform .25s ease,box-shadow .25s ease}'
			. '.dbhc-link:hover{transform:translateY(-4px);box-shadow:0 22px 44px -24px rgba(11,18,32,.34)}.dbhc-link b{font-size:20px;line-height:1.25;color:var(--ink)}.dbhc-link .dbhc-tx{color:var(--mute);font-size:15.5px;line-height:1.5}'
			. '.dbhc-link .dbhc-go{margin-top:auto;padding-top:8px;display:flex;justify-content:space-between;align-items:center;gap:10px;font-weight:700;color:var(--ink)}.dbhc-link .dbhc-go em{font-style:normal;color:var(--mute);font-weight:600;font-size:15px}.dbhc-link .dbhc-go span{display:inline-flex;align-items:center;gap:6px}'
			. '.dbhc-links>li:nth-child(6n+2) .dbhc-ic{background:#dff3f1;color:#0f5a63}.dbhc-links>li:nth-child(6n+3) .dbhc-ic{background:#e3ecff;color:#1d4ed8}.dbhc-links>li:nth-child(6n+4) .dbhc-ic{background:#efe7ff;color:#6d28d9}.dbhc-links>li:nth-child(6n+5) .dbhc-ic{background:#fff1d6;color:#92400e}.dbhc-links>li:nth-child(6n) .dbhc-ic{background:#ffe4ea;color:#be123c}'
			. '.dbhc-group{margin:36px 0 16px;font-size:14px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--mute)}'
			// Closing call to action.
			. '.dbhc-cta{margin-top:clamp(56px,7vw,96px);padding:clamp(36px,6vw,80px) clamp(20px,4vw,56px);border-radius:36px;background:radial-gradient(120% 150% at 100% 0%,#17707a 0%,#0b1220 58%);color:#cbd5e1;text-align:center}'
			. '.dbhc-cta h2{color:#fff}.dbhc-cta p{font-size:19px;color:#cbd5e1}'
			. '.dbhc-cta form{display:flex;gap:8px;max-width:620px;margin:28px auto 0;padding:8px;border-radius:999px;background:#fff}.dbhc-cta form:focus-within{box-shadow:0 0 0 4px rgba(181,230,29,.55)}'
			. '.dbhc-cta input{flex:1;min-width:0;min-height:52px;border:0;background:none;padding:0 18px;font-size:17px;color:#0b1220;outline:0}'
			// The theme styles h1, h2, li and p inside the page; these win over it.
			. '.db-sales-page .dbhc h2{font-size:clamp(28px,3.4vw,44px);line-height:1.08;font-weight:800;letter-spacing:-.02em;color:var(--ink)}'
			. '.db-sales-page .dbhc-hero h1{font-size:clamp(40px,5.4vw,72px);line-height:1;letter-spacing:-.035em;font-weight:800;color:var(--ink);margin:0 0 14px;text-wrap:balance}'
			. '.db-sales-page .dbhc .dbhc-tag{font-size:clamp(20px,2.2vw,28px);line-height:1.2;font-weight:700;letter-spacing:-.01em;color:#0f5a63;margin:0 0 12px}'
			. '.db-sales-page .dbhc .dbhc-lead{font-size:18px;line-height:1.6;color:#475569;max-width:52ch;margin:0 0 22px}'
			. '.db-sales-page .dbhc li{margin:0;color:inherit}.db-sales-page .dbhc-checks li,.db-sales-page .dbhc-chips li{color:var(--ink)}'
			. '.db-sales-page .dbhc-card.is-pop,.db-sales-page .dbhc-card.is-pop li{color:#e2e8f0}'
			. '.db-sales-page .dbhc-cta h2{color:#fff}.db-sales-page .dbhc-cta p{color:#cbd5e1}'
			. '.db-sales-page .dbhc h3.dbhc-group{margin:36px 0 16px;font-size:14px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--mute)}'
			. '.db-sales-page .dbhc h3.dbhc-tlabel{margin:28px 0 14px;font-size:22px}'
			. '.db-sales-page .dbhc .dbhc-eye{margin:0 0 16px}.db-sales-page .dbhc .dbhc-from{margin:0 0 24px}.db-sales-page .dbhc .dbhc-fine{margin:22px auto 0}.db-sales-page .dbhc-split .dbhc-sub{margin:0 0 20px}.db-sales-page .dbhc-split .dbhc-body p{margin:0 0 16px}.db-sales-page .dbhc details p{margin:0 0 20px}'
			. '.db-sales-page .dbhc-cta input[type=search]{border:0!important;box-shadow:none!important;background:none!important;border-radius:999px;margin:0}'
			. '.db-sales-page .dbhc-split .dbhc-body p.dbhc-src{font-size:15.5px;color:var(--mute)}.dbhc-src a{color:#0f5a63;font-weight:600;text-decoration:underline;text-underline-offset:3px}'
			. '.dbhc-logo{display:block;width:auto;height:auto;max-width:100%;flex:none}.dbhc-lg{display:inline-flex;gap:6px;flex:none;align-items:center}.dbhc-lg .dbhc-logo{width:26px;height:26px}.dbhc-card li.has-logo,.dbhc-checks li.has-logo{align-items:center}.dbhc-chips .dbhc-logo{width:16px;height:16px}'
			. '.dbhc-ic.is-logo{background:#fff!important;box-shadow:inset 0 0 0 1px var(--line)}.dbhc-ic .dbhc-logo{width:26px;height:26px}'
			. '.dbhc-calc{display:flex;flex-wrap:wrap;gap:14px 20px;align-items:end;padding:20px 22px;border-radius:20px;background:#fff;border:2px solid var(--line)}.dbhc-calc label{display:grid;gap:6px;font-weight:600}.dbhc-calc select,.dbhc-calc input{min-height:44px;padding:0 12px;border:1px solid #b9c8dd;border-radius:10px;font:inherit;background:#fff;color:inherit}.dbhc-calc-out{margin:0;font-size:18px;flex:1 1 220px}'
			. '.dbhc-os{display:grid;gap:18px}.dbhc-os-in{position:absolute;opacity:0;pointer-events:none}.dbhc-os-tabs{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,200px),1fr));gap:14px}'
			. '.dbhc-os-tab{display:flex;align-items:center;gap:14px;padding:18px 20px;border-radius:20px;background:#fff;border:2px solid var(--line);cursor:pointer;transition:border-color .2s,box-shadow .2s,transform .2s;font-size:18px;color:var(--ink)}.dbhc-os-tab:hover{transform:translateY(-2px);border-color:#c8d0dc}'
			. '.dbhc-os-tab .dbhc-logo{width:40px;height:40px}.dbhc-os-panel{display:none;padding:22px 24px;border-radius:20px;background:#fff;border:1px solid var(--line)}.dbhc-os-panel p{margin:0 0 6px;font-size:17px}.db-sales-page .dbhc-os-panel p.dbhc-os-note{font-size:14.5px;color:var(--mute);margin:8px 0 0}'
			. '#dbhc-os0-0:checked~.dbhc-os-tabs label[for=dbhc-os0-0],#dbhc-os0-1:checked~.dbhc-os-tabs label[for=dbhc-os0-1],#dbhc-os0-2:checked~.dbhc-os-tabs label[for=dbhc-os0-2]{border-color:#0b1220;box-shadow:0 14px 30px -18px rgba(11,18,32,.5)}'
			. '.dbhc-os-in:focus-visible+*{outline:0}.dbhc-os-in:nth-of-type(1):focus-visible~.dbhc-os-tabs .dbhc-os-tab:nth-child(1),.dbhc-os-in:nth-of-type(2):focus-visible~.dbhc-os-tabs .dbhc-os-tab:nth-child(2),.dbhc-os-in:nth-of-type(3):focus-visible~.dbhc-os-tabs .dbhc-os-tab:nth-child(3){outline:3px solid #7aa300;outline-offset:3px}'
			. '#dbhc-os0-0:checked~.dbhc-os-panels .dbhc-os-panel--0,#dbhc-os0-1:checked~.dbhc-os-panels .dbhc-os-panel--1,#dbhc-os0-2:checked~.dbhc-os-panels .dbhc-os-panel--2{display:block}'
			. '@keyframes dbhc-rise{from{opacity:0;transform:translateY(22px)}to{opacity:1;transform:none}}@keyframes dbhc-float{0%,100%{transform:translateY(0)}50%{transform:translateY(-9px)}}@keyframes dbhc-drift{0%,100%{transform:translate(0,0)}50%{transform:translate(18px,-14px)}}'
			. '.dbhc-hero>div:first-child>*{animation:dbhc-rise .7s cubic-bezier(.2,.7,.2,1) both}.dbhc-hero>div:first-child>*:nth-child(2){animation-delay:.07s}.dbhc-hero>div:first-child>*:nth-child(3){animation-delay:.14s}.dbhc-hero>div:first-child>*:nth-child(4){animation-delay:.21s}.dbhc-hero>div:first-child>*:nth-child(5){animation-delay:.28s}.dbhc-hero>div:first-child>*:nth-child(6){animation-delay:.35s}.dbhc-hero>div:first-child>*:nth-child(7){animation-delay:.42s}'
			. '.dbhc-hero .dbhc-photo{animation:dbhc-rise .9s .15s cubic-bezier(.2,.7,.2,1) both;transform-style:preserve-3d;perspective:900px}.dbhc-hero .dbhc-photo img{transition:transform .25s ease-out;transform:rotateY(var(--ry,0deg)) rotateX(var(--rx,0deg));will-change:transform}'
			. '.dbhc-float{animation:dbhc-float 5s ease-in-out infinite;transition:translate .25s ease-out;translate:var(--fx,0) var(--fy,0)}.dbhc-float--b{animation-delay:-2.4s}'
			. '.dbhc-hero:before,.dbhc-hero:after{content:"";position:absolute;border-radius:50%;pointer-events:none;filter:blur(40px);animation:dbhc-drift 14s ease-in-out infinite}.dbhc-hero:before{width:320px;height:320px;right:-80px;top:-100px;background:rgba(181,230,29,.35)}.dbhc-hero:after{width:280px;height:280px;left:-60px;bottom:-110px;background:rgba(23,112,122,.22);animation-delay:-6s}.dbhc-hero>*{position:relative;z-index:1}'
			. '@media (prefers-reduced-motion:reduce){.dbhc-hero *,.dbhc-hero:before,.dbhc-hero:after,.dbhc-hero .dbhc-photo{animation:none!important}.dbhc-hero .dbhc-photo img,.dbhc-float{transition:none;transform:none;translate:none}}'
			. '.dbhc-hero{margin-top:20px;min-height:min(560px,70vh);position:relative;overflow:hidden;background:radial-gradient(60% 80% at 100% 0%,rgba(181,230,29,.28) 0%,rgba(181,230,29,0) 60%),radial-gradient(50% 70% at 0% 100%,rgba(23,112,122,.16) 0%,rgba(23,112,122,0) 60%),linear-gradient(135deg,#f7fbea 0%,#eef3ff 55%,#e6f6f3 100%)}'
			. '.dbhc-photo{position:relative;margin:0}.db-sales-page .dbhc-photo img{display:block;width:100%;max-width:none;max-height:none;height:auto;aspect-ratio:4/3;object-fit:cover;border-radius:32px;box-shadow:0 40px 70px -30px rgba(11,18,32,.5),0 0 0 1px rgba(11,18,32,.06)}'
			. '.dbhc-float{position:absolute;display:inline-flex;align-items:center;gap:10px;padding:10px 16px 10px 10px;border-radius:18px;background:rgba(255,255,255,.92);-webkit-backdrop-filter:blur(12px);backdrop-filter:blur(12px);box-shadow:0 18px 40px -16px rgba(11,18,32,.45);font-weight:700;font-size:15px;color:#0b1220;line-height:1.2}'
			. '.dbhc-float .dbhc-ic{width:38px;height:38px;border-radius:12px}.dbhc-float--a{left:-18px;bottom:36px}.dbhc-float--b{right:-14px;top:32px}.dbhc-float--b .dbhc-ic{background:#0b1220;color:#b5e61d}'
			. '.dbhc-help{display:grid;grid-template-columns:minmax(0,.9fr) minmax(0,1.1fr);gap:clamp(24px,5vw,72px);align-items:center}.db-sales-page .dbhc-help .dbhc-sub{font-size:19px;color:var(--mute);margin:0 0 20px}.db-sales-page .dbhc-help .dbhc-chips{margin:0 0 24px}.dbhc-help .dbhc-chips li{background:var(--soft)}.db-sales-page .dbhc-help .dbhc-cta-row{margin:0}'
			. '.dbhc-card.is-pop{box-shadow:0 30px 60px -28px rgba(11,18,32,.7)}.dbhc-price{font-variant-numeric:tabular-nums}'
			. '@media (max-width:900px){.dbhc-help{grid-template-columns:1fr}.dbhc-float--a{left:10px;bottom:14px}.dbhc-float--b{right:10px;top:14px}.dbhc-float{font-size:13.5px;padding:8px 12px 8px 8px}.dbhc-float .dbhc-ic{width:30px;height:30px}}'
			. '@media (max-width:900px){.dbhc-hero{min-height:0}.dbhc-hero,.dbhc-split{grid-template-columns:1fr}.dbhc-art{max-width:420px}.dbhc-sec--band,.dbhc-hero,.dbhc-cta{border-radius:26px}}'
			. '@media (max-width:520px){.dbhc-cta-row .dbhc-btn{flex:1 1 100%}.dbhc-price{font-size:40px}}'
			. '@media (prefers-reduced-motion:reduce){.dbhc *{transition:none!important}.dbhc-card:hover,.dbhc-tile:hover,.dbhc-link:hover,.dbhc-btn:hover{transform:none}}'
			. '</style>';
	}
}

if ( ! function_exists( 'db_hc_checks_html' ) ) {
	/** A list of ticked lines. */
	function db_hc_checks_html( array $items ) {
		$h = '';
		foreach ( $items as $t ) {
			$logos = db_hc_logos_in( (string) $t, 3 );
			if ( $logos ) {
				$mark = '<span class="dbhc-lg">' . implode( '', array_map( 'db_hc_logo', $logos ) ) . '</span>';
			} else {
				$mark = '<span class="dbhc-ck">' . db_hc_icon( '=check', 13 ) . '</span>';
			}
			$h .= '<li' . ( $logos ? ' class="has-logo"' : '' ) . '>' . $mark . '<span>' . esc_html( (string) $t ) . '</span></li>';
		}
		return $h;
	}
}

if ( ! function_exists( 'db_hc_sections_html' ) ) {
	/** @return string HTML of the extra sections for a page, as alternating plain and tinted bands. */
	function db_hc_sections_html( $slug ) {
		$h = '';
		foreach ( db_hc_sections( $slug ) as $n => $sec ) {
			$h .= '<section class="dbhc-sec' . ( 1 === $n % 2 ? ' dbhc-sec--band' : '' ) . '"><div class="dbhc-head"><h2>' . esc_html( $sec[0] ) . '</h2></div>';
			if ( 'cards' === $sec[1] ) {
				$h .= '<ul class="dbhc-tiles">';
				foreach ( $sec[2] as $c ) {
					$h .= '<li class="dbhc-tile"><span class="dbhc-ic' . ( db_hc_logos_in( $c[0] . ' ' . $c[1], 1 ) ? ' is-logo' : '' ) . '">' . db_hc_mark( $c[0] . ' ' . $c[1] ) . '</span><b>' . esc_html( $c[0] ) . '</b><span class="dbhc-tx">' . esc_html( $c[1] ) . '</span></li>';
				}
				$h .= '</ul>';
			} elseif ( 'steps' === $sec[1] ) {
				$h .= '<ol class="dbhc-steps">';
				foreach ( $sec[2] as $t ) {
					$parts = explode( ': ', (string) $t, 2 );
					$h    .= 2 === count( $parts ) ? '<li><b>' . esc_html( $parts[0] ) . '</b><span>' . esc_html( ucfirst( $parts[1] ) ) . '</span></li>' : '<li><span>' . esc_html( (string) $t ) . '</span></li>';
				}
				$h .= '</ol>';
			} elseif ( 'os' === $sec[1] ) {
				$os_n = isset( $os_n ) ? $os_n + 1 : 0; // one id per chooser on the page
				$uid  = 'dbhc-os' . $os_n;
				$note = isset( $sec[3] ) ? (string) $sec[3] : 'You choose the system when you order a plan, and can reinstall with another one later.';
				$css  = '';
				foreach ( $sec[2] as $i => $o ) {
					$css .= '#' . $uid . '-' . $i . ':checked~.dbhc-os-tabs label[for=' . $uid . '-' . $i . ']{border-color:#0b1220;box-shadow:0 14px 30px -18px rgba(11,18,32,.5)}'
						. '#' . $uid . '-' . $i . ':checked~.dbhc-os-panels .dbhc-os-panel--' . $i . '{display:block}'
						. '#' . $uid . '-' . $i . ':focus-visible~.dbhc-os-tabs label[for=' . $uid . '-' . $i . ']{outline:3px solid #7aa300;outline-offset:3px}';
				}
				$h .= '<style>' . $css . '</style><div class="dbhc-os" role="radiogroup" aria-label="' . esc_attr( $sec[0] ) . '">';
				foreach ( $sec[2] as $i => $o ) {
					$h .= '<input class="dbhc-os-in" type="radio" name="' . $uid . '" id="' . $uid . '-' . $i . '"' . ( 0 === $i ? ' checked' : '' ) . '>';
				}
				$h .= '<div class="dbhc-os-tabs">';
				foreach ( $sec[2] as $i => $o ) {
					$h .= '<label class="dbhc-os-tab" for="' . $uid . '-' . $i . '">' . db_hc_logo( $o[1], 40 ) . '<b>' . esc_html( $o[0] ) . '</b></label>';
				}
				$h .= '</div><div class="dbhc-os-panels" aria-live="polite">';
				foreach ( $sec[2] as $i => $o ) {
					$h .= '<div class="dbhc-os-panel dbhc-os-panel--' . $i . '"><p><b>' . esc_html( $o[0] ) . '</b> ' . esc_html( $o[2] ) . '</p><p class="dbhc-os-note">' . esc_html( $note ) . '</p></div>';
				}
				$h .= '</div></div>';
			} elseif ( 'seats' === $sec[1] ) {
				// Seats calculator: price per user comes from this page's plan cards, so it can never disagree with them.
				$page  = db_hc_pages()[ $slug ] ?? array();
				$opts  = array();
				foreach ( (array) ( $page['cards'] ?? array() ) as $card ) {
					if ( preg_match( '/^\$(\d+(?:\.\d+)?)$/', (string) $card[1], $pm ) ) {
						$opts[] = array( (string) $card[0], (float) $pm[1] );
					}
				}
				if ( $opts ) {
					$h .= '<form class="dbhc-calc" onsubmit="return false" aria-label="' . esc_attr( $sec[0] ) . '"><label>Plan <select class="dbhc-calc-plan">';
					foreach ( $opts as $o ) {
						$h .= '<option value="' . esc_attr( (string) $o[1] ) . '">' . esc_html( $o[0] ) . ' ($' . esc_html( number_format( $o[1], 2 ) ) . ' per user)</option>';
					}
					$h .= '</select></label><label>Users <input class="dbhc-calc-n" type="number" min="1" max="300" value="5" inputmode="numeric"></label>'
						. '<p class="dbhc-calc-out" aria-live="polite">5 users: <b>$' . esc_html( number_format( $opts[0][1] * 5, 2 ) ) . '</b> a month</p></form>'
						. '<p class="dbhc-os-note">' . esc_html( (string) ( $sec[2] ?? 'Based on the price shown on the plan. Introductory pricing and taxes can differ; we confirm the exact total before you order.' ) ) . '</p>'
						. '<script data-no-delay>(function(){var f=document.currentScript.previousElementSibling.previousElementSibling;if(!f){return;}var p=f.querySelector(".dbhc-calc-plan"),n=f.querySelector(".dbhc-calc-n"),o=f.querySelector(".dbhc-calc-out");function u(){var c=Math.max(1,Math.min(300,parseInt(n.value,10)||1));o.innerHTML=c+(c===1?" user":" users")+": <b>$"+(c*parseFloat(p.value)).toFixed(2)+"</b> a month";}p.addEventListener("change",u);n.addEventListener("input",u);})();</script>';
				}
			} elseif ( 'list' === $sec[1] ) {
				$h .= '<ul class="dbhc-checks">' . db_hc_checks_html( $sec[2] ) . '</ul>';
			} elseif ( 'table' === $sec[1] ) {
				$rows = $sec[2];
				$head = array_shift( $rows );
				$h   .= '<div class="dbhc-tw" tabindex="0" role="region" aria-label="' . esc_attr( $sec[0] ) . '"><table class="dbhc-t"><thead><tr>';
				foreach ( $head as $i => $c ) {
					$h .= '' === $c && 0 === $i ? '<td></td>' : '<th scope="col">' . esc_html( $c ) . '</th>';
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
			$h .= '</section>';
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

if ( ! function_exists( 'db_hc_photo' ) ) {
	/**
	 * The stock photo of a page (bundled in assets/hosting/, sources in SOURCES.txt there).
	 *
	 * @param string $slug Page slug, or "help" for the shared help band.
	 * @return array{0:string,1:string} File base name and alt text.
	 */
	function db_hc_photo( $slug ) {
		$all = array(
			'hosting-plans'          => array( 'hub', 'City lights seen from space at night' ),
			'hosting/shared'         => array( 'shared', 'Laptop on a desk showing a website' ),
			'hosting/wordpress'      => array( 'wordpress', 'Laptop on a wooden table showing a website' ),
			'hosting/ecommerce'      => array( 'ecommerce', 'Shop owner taking an order by phone next to a laptop' ),
			'hosting/windows'        => array( 'windows', 'Two developers working at their desks' ),
			'hosting-deals'          => array( 'deals', 'Open laptop lit in bright colours' ),
			'website-builder'        => array( 'builder', 'Hands typing on a laptop' ),
			'servers/linux-vps'      => array( 'linux-vps', 'Aisle between server cabinets in a data centre' ),
			'servers/managed-vps'    => array( 'managed-vps', 'Engineer with a laptop next to server racks' ),
			'servers/windows-vps'    => array( 'windows-vps', 'Server rack with network equipment' ),
			'servers/dedicated'      => array( 'dedicated', 'Server racks with network cables' ),
			'email/google-workspace' => array( 'workspace', 'Two colleagues looking at a screen together' ),
			'email/microsoft-365'    => array( 'm365', 'Person working on a laptop at a table' ),
			'ssl-certificates'       => array( 'ssl', 'Blue network cables in a server' ),
			'help'                   => array( 'help', 'Person browsing a website on a laptop' ),
		);
		return $all[ $slug ] ?? array( '', '' );
	}
}

if ( ! function_exists( 'db_hc_img' ) ) {
	/**
	 * A responsive picture of a page.
	 *
	 * @param string $slug  Page slug or "help".
	 * @param bool   $first True for the image at the top of the page (loaded at once).
	 * @return string HTML, or '' when there is no photo.
	 */
	function db_hc_img( $slug, $first = false ) {
		list( $file, $alt ) = db_hc_photo( $slug );
		if ( '' === $file ) {
			return '';
		}
		$h1 = 'help' === $slug ? '' : db_hc_onpage( $slug )['h1'];
		if ( '' !== $h1 ) {
			$alt = $h1 . ': ' . lcfirst( $alt );
		}
		$base = function_exists( 'plugins_url' ) ? plugins_url( 'assets/hosting/', __FILE__ ) : '/assets/hosting/';
		return '<img src="' . esc_url( $base . $file . '.webp' ) . '" srcset="' . esc_url( $base . $file . '-640.webp' ) . ' 640w, ' . esc_url( $base . $file . '.webp' ) . ' 1200w" sizes="(max-width:900px) 92vw, 560px" width="1200" height="900" alt="' . esc_attr( $alt ) . '" decoding="async"' . ( $first ? ' fetchpriority="high"' : ' loading="lazy"' ) . '>';
	}
}

if ( ! function_exists( 'db_hc_plan_card' ) ) {
	/**
	 * One plan card.
	 *
	 * @param string   $name  Plan name.
	 * @param string   $price Price text ("$0.71" or "Talk to us").
	 * @param string   $unit  Text after the price.
	 * @param string   $note  Small print under the price.
	 * @param string[] $pts   Feature lines.
	 * @param bool     $pop   Most popular.
	 * @param string   $tag   Line under the name.
	 * @param int      $save  Saving in percent (0 = none).
	 * @return string
	 */
	function db_hc_plan_card( $name, $price, $unit, $note, array $pts, $pop = false, $tag = '', $save = 0 ) {
		$h = '<div class="dbhc-card' . ( $pop ? ' is-pop' : '' ) . '">' . ( $pop ? '<span class="dbhc-pop">Most popular</span>' : '' )
			. '<h3>' . esc_html( $name ) . '</h3>' . ( '' !== $tag ? '<p class="dbhc-note">' . esc_html( $tag ) . '</p>' : '' )
			. ( $save > 0 ? '<span class="dbhc-save">Save ' . (int) $save . '%</span>' : '' )
			. '<div class="dbhc-price">' . esc_html( $price ) . ( '' !== $unit ? '<small> ' . esc_html( $unit ) . '</small>' : '' ) . '</div>'
			. ( '' !== $note ? '<p class="dbhc-note">' . esc_html( $note ) . '</p>' : '' )
			. '<ul>' . db_hc_checks_html( $pts ) . '</ul>';
		// Ordering opens with the hosting switch; until then the button says so.
		return $h . '<span class="dbhc-soon" role="note">Coming soon</span></div>';
	}
}

if ( ! function_exists( 'db_hc_body' ) ) {
	/**
	 * @param string $slug Page slug.
	 * @return string HTML. The lead paragraph comes first: db_sales_render() moves it into the page header.
	 */
	function db_hc_body( $slug ) {
		$pages = db_hc_pages();
		$p     = $pages[ $slug ];
		$seo   = db_hc_seo()[ $slug ] ?? array();
		list( $headline, $chips ) = db_hc_hero( $slug );
		$op     = db_hc_onpage( $slug );
		$prices = db_hc_prices( $p );
		$plans  = ! in_array( $p['kind'], array( 'hub', 'info' ), true );

		$h = '<!--dbs-own-hero-->' . db_hc_css() . '<div class="dbhc">';

		// Hero: the page title, a short headline and the lead.
		$h .= '<section class="dbhc-hero"><div><p class="dbhc-eye">Domain Brothers</p><h1>' . esc_html( $op['h1'] ) . '</h1><p class="dbhc-tag">' . esc_html( $headline ) . '</p><p class="dbhc-lead">' . esc_html( $p['lead'] ) . '</p>';
		if ( $prices ) {
			$h .= '<p class="dbhc-from">From <b>' . esc_html( db_hc_money( min( $prices ) ) ) . '</b> ' . esc_html( db_hc_unit( $p ) ) . '</p>';
		}
		$h .= '<div class="dbhc-cta-row"><a class="dbhc-btn" href="' . ( $plans ? '#dbhc-plans' : esc_url( 'info' === $p['kind'] ? db_hc_url( 'hosting/shared' ) : '#dbhc-types' ) ) . '">' . ( $plans ? 'View plans' : ( 'info' === $p['kind'] ? 'See hosting plans' : 'Choose a type' ) ) . '</a>'
			. '<a class="dbhc-btn dbhc-btn--ghost" href="' . esc_url( db_hc_form_url( $slug ) ) . '">Get advice</a></div>';
		if ( $chips ) {
			$h .= '<ul class="dbhc-chips">';
			foreach ( $chips as $c ) {
				$h .= '<li>' . db_hc_mark( $c, 16 ) . esc_html( $c ) . '</li>';
			}
			$h .= '</ul>';
		}
		$h .= '</div><div class="dbhc-photo">' . db_hc_img( $slug, true );
		foreach ( array_slice( $chips, 0, 2 ) as $i => $c ) {
			$h .= '<span class="dbhc-float dbhc-float--' . ( $i ? 'b' : 'a' ) . '"><span class="dbhc-ic">' . db_hc_icon( $c, 20 ) . '</span>' . esc_html( $c ) . '</span>';
		}
		$h .= '</div></section>'
			// Pointer parallax: the photo tilts a little and the labels drift against it. Pointer devices only, never with reduced motion.
			. '<script>(function(){var h=document.querySelector(".dbhc-hero");if(!h||!matchMedia("(hover:hover) and (pointer:fine)").matches||matchMedia("(prefers-reduced-motion:reduce)").matches){return;}'
			. 'var im=h.querySelector(".dbhc-photo img"),fl=h.querySelectorAll(".dbhc-float"),raf=0,px=0,py=0;'
			. 'function paint(){raf=0;if(im){im.style.setProperty("--ry",(px*7).toFixed(2)+"deg");im.style.setProperty("--rx",(-py*6).toFixed(2)+"deg");}fl.forEach(function(f,i){var k=i?-1:1;f.style.setProperty("--fx",(px*18*k).toFixed(1)+"px");f.style.setProperty("--fy",(py*12*k).toFixed(1)+"px");});}'
			. 'h.addEventListener("pointermove",function(e){var r=h.getBoundingClientRect();px=(e.clientX-r.left)/r.width-.5;py=(e.clientY-r.top)/r.height-.5;if(!raf){raf=requestAnimationFrame(paint);}});'
			. 'h.addEventListener("pointerleave",function(){px=py=0;if(!raf){raf=requestAnimationFrame(paint);}});})();</script>';

		// Hub: every product, grouped.
		if ( 'hub' === $p['kind'] ) {
			$groups = array(
				'Hosting'             => array( 'hosting/shared' => 'server', 'hosting/wordpress' => 'panel', 'hosting/ecommerce' => 'cart', 'hosting/windows' => 'window', 'hosting-deals' => 'tag', 'website-builder' => 'rocket' ),
				'Servers'             => array( 'servers/linux-vps' => 'cloud', 'servers/managed-vps' => 'chat', 'servers/windows-vps' => 'window', 'servers/dedicated' => 'cpu' ),
				'E-mail and security' => array( 'email/google-workspace' => 'spark', 'email/microsoft-365' => 'mail', 'ssl-certificates' => 'lock' ),
			);
			$h .= '<section class="dbhc-sec" id="dbhc-types"><div class="dbhc-head"><h2>Choose a hosting type</h2><p class="dbhc-sub">Pick what you are building. Every option is managed from one account, next to your domains.</p></div>';
			foreach ( $groups as $label => $set ) {
				$h .= '<h3 class="dbhc-group">' . esc_html( $label ) . '</h3><ul class="dbhc-links">';
				foreach ( $set as $k => $icon ) {
					$pp   = db_hc_prices( $pages[ $k ] );
					$h   .= '<li><a class="dbhc-link" href="' . esc_url( db_hc_url( $k ) ) . '"><span class="dbhc-ic">' . db_hc_icon( '=' . $icon ) . '</span><b>' . esc_html( db_hc_onpage( $k )['h1'] ) . '</b><span class="dbhc-tx">' . esc_html( $pages[ $k ]['lead'] ) . '</span>'
						. '<span class="dbhc-go"><em>' . ( $pp ? 'From ' . esc_html( db_hc_money( min( $pp ) ) ) . esc_html( db_hc_unit( $pages[ $k ] ) ) : '' ) . '</em><span>See plans ' . db_hc_icon( '=arrow', 18 ) . '</span></span></a></li>';
				}
				$h .= '</ul>';
			}
			$h .= '</section>';
		}

		// Plans.
		if ( 'ssl' === $p['kind'] ) {
			$h .= '<section class="dbhc-sec" id="dbhc-plans"><div class="dbhc-head"><h2>Choose a certificate</h2><p class="dbhc-sub">Three ways to secure a site. All are issued after domain validation.</p></div><div class="dbhc-grid">';
			foreach ( db_hc_ssl() as $c ) {
				$h .= db_hc_plan_card( $c['name'], db_hc_money( $c['y'] ), '/year', '', $c['pts'], ! empty( $c['pop'] ) );
			}
			$h .= '</div></section>';
		} elseif ( 'deals' === $p['kind'] ) {
			$h .= '<section class="dbhc-sec" id="dbhc-plans"><div class="dbhc-head"><h2>Current deals</h2><p class="dbhc-sub">The monthly price on a 36-month term, next to the regular price and what the plan renews at.</p></div>';
			foreach ( array( 'linux' => 'Shared and WordPress hosting', 'windows' => 'Windows hosting' ) as $kind => $label ) {
				$h .= '<h3 class="dbhc-tlabel">' . esc_html( $label ) . '</h3><div class="dbhc-tw" tabindex="0" role="region" aria-label="' . esc_attr( $label ) . ' deals"><table class="dbhc-t"><thead><tr><th scope="col">Plan</th><th scope="col">Per month</th><th scope="col">36 months</th><th scope="col">Regular price</th><th scope="col">You save</th><th scope="col">Renews at</th></tr></thead><tbody>';
				foreach ( db_hc_plans( $kind ) as $pl ) {
					$save = $pl['r'] > 0 ? (int) round( 100 * ( 1 - $pl['t'] / $pl['r'] ) ) : 0;
					$h   .= '<tr><th scope="row">' . esc_html( $pl['name'] ) . '</th><td><strong>' . esc_html( db_hc_money( $pl['m'] ) ) . '</strong></td><td>' . esc_html( db_hc_money( $pl['t'] ) ) . '</td><td>' . esc_html( db_hc_money( $pl['r'] ) ) . '</td><td><span class="dbhc-save">' . (int) $save . '%</span></td><td>' . esc_html( db_hc_money( $pl['n'] ) ) . '/month</td></tr>';
				}
				$h .= '</tbody></table></div>';
			}
			$h .= '</section>';
		} elseif ( 'cards' === $p['kind'] ) {
			$h .= '<section class="dbhc-sec" id="dbhc-plans"><div class="dbhc-head"><h2>Compare plans</h2><p class="dbhc-sub">Prices are ' . esc_html( $p['unit'] ) . ', in US dollars.</p></div><div class="dbhc-grid">';
			foreach ( $p['cards'] as $c ) {
				$is_price = 0 === strpos( $c[1], '$' );
				$h       .= db_hc_plan_card( $c[0], $c[1], $is_price ? db_hc_unit( $p ) : '', $c[2], $c[3], ! empty( $c[4] ) );
			}
			$h .= '</div>' . ( ! empty( $p['note'] ) ? '<p class="dbhc-fine">' . esc_html( $p['note'] ) . '</p>' : '' ) . '</section>';
		} elseif ( in_array( $p['kind'], array( 'linux', 'windows' ), true ) ) {
			$h .= '<section class="dbhc-sec" id="dbhc-plans"><div class="dbhc-head"><h2>Compare plans</h2><p class="dbhc-sub">Monthly prices on a 36-month term, in US dollars. The renewal price is on every card.</p></div><div class="dbhc-grid">';
			foreach ( db_hc_plans( $p['kind'] ) as $pl ) {
				$pts = array();
				foreach ( array( 'sites', 'disk', 'visits', 'bw', 'db' ) as $k ) {
					if ( ! empty( $pl[ $k ] ) ) {
						$pts[] = $pl[ $k ];
					}
				}
				$save = $pl['r'] > 0 ? (int) round( 100 * ( 1 - $pl['t'] / $pl['r'] ) ) : 0;
				$h   .= db_hc_plan_card( $pl['name'], db_hc_money( $pl['m'] ), '/month', db_hc_money( $pl['t'] ) . ' for 36 months (regular price ' . db_hc_money( $pl['r'] ) . '). Renews at ' . db_hc_money( $pl['n'] ) . '/month.', $pts, ! empty( $pl['pop'] ), (string) $pl['tag'], $save );
			}
			$h .= '</div></section>';
		}

		// Overview: the longer explanation, kept out of the hero.
		if ( ! empty( $seo['intro'] ) ) {
			$h .= '<section class="dbhc-sec dbhc-split"><div><p class="dbhc-eye">Overview</p><h2>Is it right for you?</h2></div><div class="dbhc-body">';
			foreach ( (array) $seo['intro'] as $para ) {
				$h .= '<p>' . esc_html( $para ) . '</p>';
			}
			if ( '' !== $op['src'][1] ) {
				$h .= '<p class="dbhc-src">Further reading: <a href="' . esc_url( $op['src'][1] ) . '" rel="noopener">' . esc_html( $op['src'][0] ) . '</a>.</p>';
			}
			$h .= '</div></section>';
		}

		// What is included.
		if ( ! empty( $p['features'] ) ) {
			$h .= '<section class="dbhc-sec dbhc-sec--band"><div class="dbhc-head"><h2>What is included</h2></div><ul class="dbhc-tiles">';
			foreach ( $p['features'] as $f ) {
				$h .= '<li class="dbhc-tile"><span class="dbhc-ic' . ( db_hc_logos_in( $f, 1 ) ? ' is-logo' : '' ) . '">' . db_hc_mark( $f ) . '</span><b>' . esc_html( $f ) . '</b></li>';
			}
			$h .= '</ul></section>';
		}

		$h .= db_hc_sections_html( $slug );

		// Help band with a photo.
		$h .= '<section class="dbhc-sec dbhc-help"><div class="dbhc-photo dbhc-photo--sm">' . db_hc_img( 'help' ) . '</div><div><p class="dbhc-eye">Real people</p><h2>Not sure which one fits?</h2><p class="dbhc-sub">Tell us what you are building and we will point you to the right plan, and help you move an existing site.</p>'
			. '<ul class="dbhc-chips"><li>' . db_hc_icon( '=chat', 16 ) . 'Reply within one business day</li><li>' . db_hc_icon( '=refresh', 16 ) . 'Help moving your site</li></ul>'
			. '<p class="dbhc-cta-row"><a class="dbhc-btn" href="' . esc_url( db_hc_form_url( $slug ) ) . '">Help me choose</a></p></div></section>';

		// Questions: the Help Center's answers for this page, else the page's own.
		if ( function_exists( 'db_kb_has' ) && db_kb_has( $slug ) ) {
			$h .= '<div class="dbhc-sec">' . db_kb_faq_html( $slug, 8, 'Good to know' ) . '</div>';
		} elseif ( ! empty( $p['faq'] ) ) {
			$h .= '<section class="dbhc-sec dbhc-split"><div><p class="dbhc-eye">Questions</p><h2>Good to know</h2><p class="dbhc-sub">Not answered here? Our team replies within one business day.</p><a class="dbhc-btn dbhc-btn--ghost" href="' . esc_url( db_hc_form_url( $slug ) ) . '">Ask a question</a></div><div>';
			foreach ( $p['faq'] as $q => $a ) {
				$h .= '<details><summary>' . esc_html( $q ) . '</summary><p>' . esc_html( $a ) . '</p></details>';
			}
			$h .= '</div></section>';
		}

		// Related pages.
		$rel = array();
		foreach ( (array) ( $seo['related'] ?? array() ) as $rs ) {
			if ( isset( $pages[ $rs ] ) && $rs !== $slug ) {
				$rel[ db_hc_url( $rs ) ] = array( db_hc_onpage( $rs )['h1'], $pages[ $rs ]['lead'] );
			}
		}
		if ( 'hosting-plans' !== $slug ) {
			$rel[ db_hc_url( 'hosting-plans' ) ] = array( 'All hosting plans', 'Every hosting, server, e-mail and SSL option on one page.' );
		}
		$rel[ home_url( '/domain-transfer/' ) ] = array( 'Transfer a domain', 'Move a name you already own and manage it next to your hosting.' );
		$h .= '<section class="dbhc-sec"><div class="dbhc-head"><h2>Explore more</h2></div><ul class="dbhc-links">';
		foreach ( $rel as $url => $r ) {
			$h .= '<li><a class="dbhc-link" href="' . esc_url( $url ) . '"><span class="dbhc-ic">' . db_hc_icon( $r[0] ) . '</span><b>' . esc_html( $r[0] ) . '</b><span class="dbhc-tx">' . esc_html( $r[1] ) . '</span><span class="dbhc-go"><em></em><span>Open ' . db_hc_icon( '=arrow', 18 ) . '</span></span></a></li>';
		}
		$h .= '</ul></section>';

		// Closing call to action: the domain search.
		$reg = function_exists( 'db_dr_url' ) ? db_dr_url() : home_url( '/register-a-domain/' );
		$h  .= '<section class="dbhc-cta" aria-labelledby="dbhc-cta-h"><h2 id="dbhc-cta-h">Need a domain too?</h2><p>Search new and premium names in one place.</p>'
			. '<form method="get" action="' . esc_url( $reg ) . '" role="search"><label class="screen-reader-text" for="dbhc-q">Find a domain</label><input id="dbhc-q" name="q" type="search" placeholder="yourbrand.com" autocomplete="off" spellcheck="false" maxlength="120" required><button type="submit" class="dbhc-btn dbhc-btn--lime">Search</button></form></section>';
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
	db_sales_render( $p['title'], $p['title'], db_hc_body( $slug ) );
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
