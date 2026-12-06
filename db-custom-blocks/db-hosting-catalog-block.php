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
			'hosting' => array( 'title' => 'Web hosting', 'lead' => 'Hosting for every kind of site, from a first blog to a busy store. Pick a type, compare plans and move your site over with our help.', 'kind' => 'hub' ),
			'hosting/web' => array( 'title' => 'Web hosting', 'lead' => 'Fast shared hosting on NVMe storage, with a control panel, free SSL and daily backups on every plan.', 'kind' => 'linux', 'features' => $common,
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
			foreach ( array( 'hosting/web', 'hosting/wordpress', 'hosting/ecommerce', 'hosting/windows', 'ssl-certificates' ) as $k ) {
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
