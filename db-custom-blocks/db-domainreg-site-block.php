<?php
/**
 * Site-wide content and SEO for selling three things: premium domains (always),
 * new domain registrations, and hosting. Loaded by db-domainreg-block.php.
 *
 * Structure follows the large registrars (GoDaddy and others): Domains (register,
 * transfer, premium marketplace, sell), Hosting, Services, Learn.
 *
 * Nothing here advertises something that cannot be bought. Each change follows its
 * switch, read from autoloaded flags (no database query on cached pages):
 *   db_dr_on_flag       new domain registrations are live
 *   db_dr_hosting_flag  hosting is live
 * With both off the site reads exactly as before (a premium marketplace).
 *
 * Changes:
 *   - home page title and description
 *   - header mega menu and phone drawer (same panels)
 *   - /llms.txt summary and links
 *   - FAQ page topic for registrations, renewals and hosting
 *   - in-text links for "register a domain", "web hosting" and similar phrases
 *
 * Page text in WordPress (About, Services hub, etc.) is not rewritten automatically;
 * drafts are in docs/SITE_CONTENT_SEO_PLAN.md for approval.
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'db_dr_scope' ) ) {
	/**
	 * What is on sale right now, besides premium domains.
	 *
	 * @return array{register:bool,hosting:bool}
	 */
	function db_dr_scope() {
		$reg = '1' === (string) get_option( 'db_dr_on_flag' );
		// An administrator previews the launch state with ?db_home_preview=1.
		if ( ! $reg && isset( $_GET['db_home_preview'] ) && function_exists( 'current_user_can' ) && current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$reg = true;
		}
		if ( ! $reg && function_exists( 'db_dr_showcase' ) && db_dr_showcase() ) {
			$reg = true; // staging: everyone sees the launch state
		}
		return array( 'register' => $reg, 'hosting' => $reg && '1' === (string) get_option( 'db_dr_hosting_flag' ) );
	}
}

/* -------------------------------------------------------------- Home page */

foreach ( array( 'rank_math/frontend/title', 'pre_get_document_title' ) as $db_dr_hook ) {
	add_filter(
		$db_dr_hook,
		function ( $title ) {
			if ( ! is_front_page() || ( function_exists( 'db_rankmath_has_field' ) && db_rankmath_has_field( 'rank_math_title' ) ) ) {
				return $title;
			}
			$sc = db_dr_scope();
			if ( ! $sc['register'] ) {
				return $title;
			}
			return db_dr_home_seo( $sc )['title'];
		},
		26
	);
}
unset( $db_dr_hook );

add_filter(
	'rank_math/frontend/description',
	function ( $d ) {
		if ( ! is_front_page() || ( function_exists( 'db_rankmath_has_field' ) && db_rankmath_has_field( 'rank_math_description' ) ) ) {
			return $d;
		}
		$sc = db_dr_scope();
		return $sc['register'] ? db_dr_home_seo( $sc )['description'] : $d;
	},
	26
);

/* ------------------------------------------------------- Short addresses */

// Registrar-style short addresses (/whois/, ...). Only when nothing else lives there.
add_action(
	'template_redirect',
	function () {
		if ( ! is_404() ) {
			return;
		}
		$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$map  = apply_filters( 'db_dr_short_paths', array( 'whois' => function_exists( 'db_tp_url' ) ? db_tp_url( 'whois-lookup' ) : '' ) );
		if ( isset( $map[ $path ] ) && '' !== $map[ $path ] ) {
			wp_safe_redirect( $map[ $path ], 301 );
			exit;
		}
	},
	1
);

/* ---------------------------------------------------- Header and drawer */

add_filter(
	'db_header_panels',
	function ( $panels ) {
		$sc = db_dr_scope();
		if ( ! $sc['register'] || ! is_array( $panels ) ) {
			return $panels;
		}
		// Registrar-style Domains panel: find, transfer and manage, premium marketplace.
		$find   = array(
			array( 'Domain name search', db_dr_url(), 'New and premium names in one search' ),
			array( 'Bulk domain search', db_dr_url( 'bulk' ), 'Check up to 50 names at once' ),
			array( 'Business name generator', db_dr_url( 'namegen' ), 'Name ideas with free .com domains' ),
			array( 'Domain extensions', db_dr_url( 'extensions' ), '.com, .ca, .io and more, with prices' ),
			array( 'WHOIS lookup', function_exists( 'db_tp_url' ) ? db_tp_url( 'whois-lookup' ) : home_url( '/domain-tools/' ), 'Registrar, dates and status of any domain' ),
		);
		$manage = array(
			array( 'Domain transfer', db_dr_url( 'transfer' ), 'Move names from GoDaddy or any registrar' ),
			array( 'My domains', db_dr_url( 'domains' ), 'Name servers, renewals and transfer codes' ),
			array( 'Domain broker', home_url( '/domain-brokerage-services/' ), 'We negotiate the name you want' ),
			array( 'Payment terms', home_url( '/payment-terms/' ), 'Card payments, plans and ownership' ),
		);
		foreach ( $panels as $i => $p ) {
			if ( isset( $p['label'] ) && 'Domains' === $p['label'] && isset( $p['cols'] ) && is_array( $p['cols'] ) ) {
				$premium = array();
				foreach ( $p['cols'] as $col ) {
					if ( is_array( $col ) && isset( $col[0], $col[1] ) && 'Browse' === $col[0] ) {
						$premium = array_slice( $col[1], 0, 5 );
					}
				}
				$premium[] = array( 'Domain finder', home_url( '/find-a-domain/' ), 'Describe the business, get matching names' );
				$premium[] = array( 'My wishlist', home_url( '/my-wishlist/' ), 'Saved names and price alerts' );
				$panels[ $i ]['href'] = db_dr_url();
				$panels[ $i ]['cols'] = array( array( 'Find a domain', $find ), array( 'Transfer and manage', $manage ), array( 'Premium domains', $premium ) );
				break;
			}
		}
		if ( $sc['hosting'] ) {
			$hosting = array(
				'label' => 'Hosting',
				'href'  => db_dr_url( 'hosting' ),
				'cols'  => array(
					array(
						'Hosting',
						array(
							array( 'Web hosting plans', db_dr_url( 'hosting' ), 'For your website and e-mail' ),
							array( 'My hosting', db_dr_url( 'myhosting' ), 'Your plans and control panel' ),
						),
					),
				),
			);
			// After Domains, before the rest.
			$at = 1;
			foreach ( $panels as $i => $p ) {
				if ( isset( $p['label'] ) && 'Domains' === $p['label'] ) {
					$at = $i + 1;
					break;
				}
			}
			array_splice( $panels, $at, 0, array( $hosting ) );
		}
		return $panels;
	}
);

// Tools that work for everyone, registrations on or off: WHOIS in the Domains panel.
add_filter(
	'db_header_panels',
	function ( $panels ) {
		if ( ! is_array( $panels ) || ! function_exists( 'db_tp_url' ) ) {
			return $panels;
		}
		foreach ( $panels as $i => $p ) {
			if ( isset( $p['label'], $p['cols'] ) && 'Domains' === $p['label'] && is_array( $p['cols'] ) ) {
				foreach ( $p['cols'] as $j => $col ) {
					if ( is_array( $col ) && isset( $col[0], $col[1] ) && 'Find and follow' === $col[0] && is_array( $col[1] ) ) {
						$add = array( array( 'WHOIS lookup', db_tp_url( 'whois-lookup' ), 'Registrar, dates and status of any domain' ) );
						// The name generator works before registrations open, once its page is published.
						$ng = (int) get_option( 'db_dr_namegen_page_id' );
						if ( '1' !== (string) get_option( 'db_dr_on_flag' ) && $ng && 'publish' === get_post_status( $ng ) ) {
							$add[] = array( 'Business name generator', get_permalink( $ng ), 'Name ideas with free .com domains' );
						}
						array_splice( $panels[ $i ]['cols'][ $j ][1], 1, 0, $add );
					}
				}
				break;
			}
		}
		return $panels;
	},
	9
);

/* --------------------------------------------------------------- llms.txt */

add_filter(
	'db_llms_pages',
	function ( $pages ) {
		$sc = db_dr_scope();
		if ( ! $sc['register'] || ! is_array( $pages ) ) {
			return $pages;
		}
		$home = rtrim( home_url( '/' ), '/' ) . '/';
		$rel  = function ( $url ) use ( $home ) {
			return 0 === strpos( $url, $home ) ? substr( $url, strlen( $home ) ) : $url;
		};
		$new = array(
			array( 'Register a domain', $rel( db_dr_url() ), 'Search new domain names with first-year and renewal prices, and premium names in the same results' ),
			array( 'Transfer a domain', $rel( db_dr_url( 'transfer' ) ), 'Move domains from GoDaddy or another registrar; each name is checked first and the transfer adds a year' ),
		);
		if ( $sc['hosting'] ) {
			$new[] = array( 'Web hosting', $rel( db_dr_url( 'hosting' ) ), 'Hosting plans, ordered with a domain in one checkout' );
		}
		return array( 'New domains and hosting' => $new ) + $pages;
	}
);
add_filter(
	'db_llms_summary',
	function ( $text ) {
		$sc = db_dr_scope();
		if ( ! $sc['register'] ) {
			return $text;
		}
		return 'Domain Brothers sells premium domain names (pay in full or over 3 to 12 months), new domain registrations' . ( $sc['hosting'] ? ' and web hosting' : '' ) . ', and offers domain brokerage. Premium domain sales are final. Contact: sales@domainbrothers.com';
	}
);

/* -------------------------------------------------------------- FAQ page */

add_filter(
	'db_faq_topics',
	function ( $topics ) {
		$sc = db_dr_scope();
		if ( ! $sc['register'] || ! is_array( $topics ) ) {
			return $topics;
		}
		$items = array();
		foreach ( db_dr_landing_faq() as $f ) {
			$items[] = array( 'q' => $f[0], 'a' => esc_html( $f[1] ) );
		}
		if ( $sc['hosting'] && function_exists( 'db_dr_hosting_faq' ) ) {
			foreach ( db_dr_hosting_faq() as $f ) {
				$items[] = array( 'q' => $f[0], 'a' => esc_html( $f[1] ) );
			}
		}
		array_splice(
			$topics,
			1,
			0,
			array(
				array(
					'id'    => 'registration',
					'title' => $sc['hosting'] ? 'New domains, renewals and hosting' : 'New domains and renewals',
					'intro' => 'Registering a new name, renewing it, and keeping it.',
					'icon'  => 'layers',
					'items' => $items,
				),
			)
		);
		return $topics;
	}
);

/* ------------------------------------------------------- In-text links */

add_filter(
	'db_autolink_map',
	function ( $map ) {
		$sc = db_dr_scope();
		if ( ! $sc['register'] || ! is_array( $map ) ) {
			return $map;
		}
		$path = wp_parse_url( db_dr_url(), PHP_URL_PATH );
		$add  = array( array( 'register (?:a|your) (?:new )?domain(?: name)?|domain (?:name )?registration|new domain names?', $path ) );
		// "Web hosting" is not linked: the in-text linker links whole pages, and hosting is a
		// view of the registration page, so the anchor would land on domain search.
		return array_merge( $add, $map );
	}
);

/* ------------------------------------------------- Page text (CMS pages) */

if ( ! function_exists( 'db_dr_page_addition' ) ) {
	/**
	 * Text added to an existing WordPress page while the products it mentions are on
	 * sale (docs/SITE_CONTENT_SEO_PLAN.md, section 3). Returns [position, html] or null.
	 *
	 * @param string              $slug Page slug.
	 * @param array<string,bool>  $sc   From db_dr_scope().
	 * @return array{0:string,1:string}|null
	 */
	function db_dr_page_addition( $slug, array $sc ) {
		if ( empty( $sc['register'] ) ) {
			return null;
		}
		$card = function ( $title, $text, $url, $cta ) {
			return '<li><h3>' . esc_html( $title ) . '</h3><p>' . esc_html( $text ) . '</p><a href="' . esc_url( $url ) . '">' . esc_html( $cta ) . ' <span aria-hidden="true">&rarr;</span></a></li>';
		};
		switch ( $slug ) {
			case 'about-us':
				return array(
					'before',
					'<div class="dbpa"><p class="dbpa-lead">Domain Brothers helps you get the right name and get online. We sell premium domain names, with payment plans over 3 to 12 months, and register new domains at clear prices' . ( ! empty( $sc['hosting'] ) ? ', and we host your website and e-mail, all from one account' : '' ) . '. When the name you want is already owned, our brokers contact the owner for you.</p></div>',
				);
			case 'our-services':
				$cards = $card( 'Register a new domain', 'Search once to see the names you can register today, with first-year and renewal prices.', db_dr_url(), 'Register a domain' )
					. $card( 'Transfer a domain to us', 'Move names from GoDaddy or any registrar. We check each name first, and a transfer adds a year.', db_dr_url( 'transfer' ), 'Start a transfer' );
				if ( ! empty( $sc['hosting'] ) ) {
					$cards .= $card( 'Web hosting', 'Hosting for your website and e-mail, ordered with your domain in one checkout.', db_dr_url( 'hosting' ), 'See hosting plans' );
				}
				return array( 'before', '<div class="dbpa"><h2>Domains' . ( ! empty( $sc['hosting'] ) ? ' and hosting' : '' ) . '</h2><ul class="dbpa-cards">' . $cards . '</ul></div>' );
			case 'domain-management-services':
				return array(
					'after',
					'<div class="dbpa"><h2>Manage names you register with us</h2><p>Names you register with us are managed from <a href="' . esc_url( db_dr_url( 'domains' ) ) . '">My domains</a>: name servers, contact details, transfer lock, transfer codes and renewals. Turn on automatic renewal payments and we e-mail you before every charge.</p></div>',
				);
			case 'payment-terms':
				return array(
					'after',
					'<div class="dbpa"><h2>New domains, transfers' . ( ! empty( $sc['hosting'] ) ? ' and hosting' : '' ) . '</h2><p>New domain registrations, transfers' . ( ! empty( $sc['hosting'] ) ? ' and hosting' : '' ) . ' are paid in full by card, Apple Pay or Google Pay, in US dollars. Renewals are invoiced before the due date; automatic renewal payments are optional and can be turned off in My domains. Payment plans apply to premium domains only.</p></div>',
				);
		}
		return null;
	}
}

if ( ! function_exists( 'db_dr_page_addition_html' ) ) {
	/**
	 * The addition for the page being shown, with its styles.
	 *
	 * @param string $slug Page slug.
	 * @return array{0:string,1:string}|null Position ('before' | 'after') and HTML.
	 */
	function db_dr_page_addition_html( $slug ) {
		$add = db_dr_page_addition( (string) $slug, db_dr_scope() );
		if ( ! $add ) {
			return null;
		}
		$css = '<style>.dbpa{max-width:1320px;margin:0 auto 32px;padding:0 15px}.dbpa h2{font-size:clamp(22px,2.600vw,30px);font-weight:800;margin:0 0 14px}.dbpa-lead{font-size:19px;line-height:1.6;max-width:70ch}'
			. '.dbpa-cards{list-style:none;margin:0;padding:0;display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(260px,1fr))}.dbpa-cards li{display:flex;flex-direction:column;gap:8px;padding:24px;border:1px solid #e1e6df;border-radius:20px;background:#fff}'
			. '.dbpa-cards h3{margin:0;font-size:20px;font-weight:800}.dbpa-cards p{margin:0;color:#4b5563}.dbpa-cards a{margin-top:auto;font-weight:700}</style>';
		return array( $add[0], $add[1] . $css );
	}
}

// Text placed before the page goes in early; text placed after it goes in once the
// service template (priority 26) has rebuilt the page, or it would be thrown away.
foreach ( array( 'before' => 12, 'after' => 30 ) as $db_dr_pos => $db_dr_prio ) {
	add_filter(
		'the_content',
		function ( $content ) use ( $db_dr_pos ) {
			if ( is_admin() || ! is_page() || ! in_the_loop() || ! is_main_query() ) {
				return $content;
			}
			$post = get_post();
			$add  = $post ? db_dr_page_addition_html( (string) $post->post_name ) : null;
			if ( ! $add || $add[0] !== $db_dr_pos ) {
				return $content;
			}
			return 'before' === $db_dr_pos ? $add[1] . $content : $content . $add[1];
		},
		$db_dr_prio
	);
}
unset( $db_dr_pos, $db_dr_prio );

// Payment terms is drawn by db-payment-plans-block.php, not from a WordPress page.
add_filter(
	'db_pp_extra_html',
	function ( $html ) {
		$add = db_dr_page_addition_html( 'payment-terms' );
		return $add ? $html . $add[1] : $html;
	}
);

/* ------------------------------------------------ Explore block and schema */

// "Explore Domain Brothers": registration, transfer and hosting entries while on sale.
add_filter(
	'db_link_hub_items',
	function ( $items ) {
		$sc = db_dr_scope();
		if ( ! $sc['register'] || ! is_array( $items ) ) {
			return $items;
		}
		$path = function ( $url ) {
			$p = (string) wp_parse_url( $url, PHP_URL_PATH );
			$q = (string) wp_parse_url( $url, PHP_URL_QUERY );
			return $p . ( '' !== $q ? '?' . $q : '' );
		};
		$new  = array(
			array( $path( db_dr_url() ), 'Register a domain', 'New names with first-year and renewal prices.' ),
			array( $path( db_dr_url( 'transfer' ) ), 'Transfer a domain', 'Move names from GoDaddy or any registrar.' ),
		);
		if ( $sc['hosting'] ) {
			$new[] = array( $path( db_dr_url( 'hosting' ) ), 'Web hosting', 'Hosting for your website and e-mail.' );
		}
		array_splice( $items, 1, 0, $new );
		return $items;
	}
);

// Organization description names what is on sale (Rank Math's JSON-LD).
add_filter(
	'rank_math/json_ld',
	function ( $data ) {
		$sc = db_dr_scope();
		if ( ! $sc['register'] || ! is_array( $data ) ) {
			return $data;
		}
		foreach ( $data as $k => $node ) {
			$types = isset( $node['@type'] ) ? (array) $node['@type'] : array();
			if ( in_array( 'Organization', $types, true ) ) {
				$data[ $k ]['description'] = 'Domain Brothers sells premium domain names with payment plans, registers and transfers new domain names' . ( $sc['hosting'] ? ', provides web hosting' : '' ) . ' and offers domain brokerage.';
			}
		}
		return $data;
	},
	120
);
