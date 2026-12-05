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
