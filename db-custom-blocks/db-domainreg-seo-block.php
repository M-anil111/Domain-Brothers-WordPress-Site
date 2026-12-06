<?php
/**
 * Domain registration: SEO, schema and ecommerce tracking.
 * Loaded by db-domainreg-block.php.
 *
 * SEO: one indexable address (the search landing; the hosting page when hosting
 * is on). Search results, cart, checkout, payment, confirmation and account views
 * are noindex, with their own titles. The canonical of every view is its landing.
 *
 * Schema: Service with the real price range from the WHMCS price list, and
 * FAQPage built from the visible questions. No price, no offer markup; no ratings
 * or review markup at all.
 *
 * Ecommerce tracking (GA4 names, pushed to window.dataLayer; Tag Manager decides
 * what is sent, under the visitor's consent choice): view_item_list, add_to_cart,
 * view_cart, begin_checkout, add_payment_info, purchase. "purchase" fires once per
 * order and only after the server has confirmed the payment with Stripe.
 * No e-mail address, name or other personal detail is ever pushed.
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'db_dr_seo_ctx' ) ) {
	/**
	 * The registration page's current view, or null on any other page.
	 *
	 * @return array{view:string,q:string,meta:array<string,mixed>}|null
	 */
	function db_dr_seo_ctx() {
		static $memo = false;
		if ( false !== $memo ) {
			return $memo;
		}
		$memo = null;
		if ( is_admin() || ! is_singular() ) {
			return $memo;
		}
		$post = get_post();
		if ( ! $post || ! has_shortcode( (string) $post->post_content, 'db_domain_register' ) ) {
			return $memo;
		}
		$view = db_dr_current_view();
		$q    = isset( $_GET['q'] ) && is_string( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$meta = db_dr_seo_meta( $view, $q );
		if ( 'hosting' === $view && ! ( function_exists( 'db_dr_hosting_on' ) && db_dr_hosting_on() ) ) {
			$meta['index'] = false; // a preview is never indexed
		}
		if ( 'transfer' === $view && ( ! db_dr_is_on() || isset( $_GET['tnames'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$meta['index'] = false; // a preview, or a check of someone's names
		}
		// Results of a bulk search or of the generator are never indexed; the extensions
		// page and bulk search only once selling is on (the generator works before).
		if ( in_array( $view, array( 'extensions', 'bulk', 'namegen' ), true ) && ( isset( $_GET['bnames'] ) || isset( $_GET['kw'] ) || ( 'namegen' !== $view && ! db_dr_is_on() ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$meta['index'] = false;
		}
		$memo = array( 'view' => $view, 'q' => $q, 'meta' => $meta );
		return $memo;
	}
}

// Titles and descriptions (Rank Math, and WordPress itself when Rank Math does not own the head).
foreach ( array( 'rank_math/frontend/title', 'pre_get_document_title' ) as $db_dr_hook ) {
	add_filter(
		$db_dr_hook,
		function ( $title ) {
			$c = db_dr_seo_ctx();
			return $c ? $c['meta']['title'] : $title;
		},
		30
	);
}
unset( $db_dr_hook );

add_filter(
	'rank_math/frontend/description',
	function ( $d ) {
		$c = db_dr_seo_ctx();
		return $c && '' !== $c['meta']['description'] ? $c['meta']['description'] : ( $c ? '' : $d );
	},
	30
);

// One canonical per landing: search results and steps all point at it.
add_filter(
	'rank_math/frontend/canonical',
	function ( $url ) {
		$c = db_dr_seo_ctx();
		if ( ! $c ) {
			return $url;
		}
		return in_array( $c['view'], array( 'hosting', 'transfer', 'extensions', 'bulk', 'namegen' ), true ) ? db_dr_url( $c['view'] ) : db_dr_url();
	},
	30
);

// Everything except the landings stays out of search.
add_filter(
	'rank_math/frontend/robots',
	function ( $robots ) {
		$c = db_dr_seo_ctx();
		if ( $c && ! $c['meta']['index'] && is_array( $robots ) ) {
			$robots['index']  = 'noindex';
			$robots['follow'] = 'follow';
		}
		return $robots;
	},
	30
);
add_filter(
	'wp_robots',
	function ( $robots ) {
		$c = db_dr_seo_ctx();
		if ( $c && ! $c['meta']['index'] ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
			unset( $robots['index'] );
		}
		return $robots;
	},
	30
);

// Schema on the search landing only (no search made, no step open).
add_action(
	'wp_head',
	function () {
		$c = db_dr_seo_ctx();
		if ( ! $c || '' !== $c['view'] || '' !== $c['q'] || ! db_dr_can_search() ) {
			return;
		}
		$s       = db_dr_settings();
		$pricing = get_transient( 'db_dr_pricing_' . $s['env'] . '_' . (int) $s['currency_id'] );
		$graph   = array();
		$service = db_dr_service_schema( db_dr_from_prices( is_array( $pricing ) ? $pricing : array(), $s['promoted_tlds'], $s['tlds'], 50 ), db_dr_url() );
		if ( $service ) {
			$graph[] = $service;
		}
		if ( function_exists( 'db_dr_landing_faq' ) ) {
			$graph[] = db_dr_faq_schema( db_dr_landing_faq() );
		}
		foreach ( $graph as $g ) {
			echo '<script type="application/ld+json">' . wp_json_encode( $g, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . '</script>' . "\n";
		}
	},
	40
);

/* ------------------------------------------------------ Ecommerce events */

if ( ! function_exists( 'db_dr_track_html' ) ) {
	/**
	 * The dataLayer event for the view being rendered ('' when there is none).
	 * Called by the shortcode, so it sees exactly what the visitor sees.
	 *
	 * @param string              $view View key ('' = search).
	 * @param array<string,mixed> $ctx  'results' for the search view.
	 * @return string
	 */
	function db_dr_track_html( $view, array $ctx = array() ) {
		$js = '';
		if ( '' === $view && ! empty( $ctx['results'] ) ) {
			$items = array();
			foreach ( $ctx['results'] as $r ) {
				if ( 'available' === $r['status'] ) {
					$items[] = array( 'd' => $r['domain'], 'price' => $r['price'], 'tld' => strstr( $r['domain'], '.' ) );
				}
			}
			if ( $items ) {
				$js .= db_dr_ga_push( 'view_item_list', array( 'item_list_id' => 'domain_search', 'item_list_name' => 'Domain search results', 'items' => db_dr_ga_items( $items ) ) );
			}
			$added = isset( $_GET['added'] ) ? strtolower( sanitize_text_field( wp_unslash( $_GET['added'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
			foreach ( $items as $it ) {
				if ( $it['d'] === $added && in_array( $added, wp_list_pluck( db_dr_cart(), 'd' ), true ) ) {
					$js .= db_dr_ga_push( 'add_to_cart', array( 'currency' => 'USD', 'value' => round( (float) $it['price'], 2 ), 'items' => db_dr_ga_items( array( $it ) ) ) );
				}
			}
		} elseif ( in_array( $view, array( 'cart', 'checkout' ), true ) ) {
			$pricing = db_dr_get_pricing();
			if ( ! is_wp_error( $pricing ) ) {
				list( $lines, ) = db_dr_cart_validate( db_dr_cart(), $pricing );
				if ( function_exists( 'db_dr_cart_hosting_lines' ) ) {
					$lines = array_merge( $lines, db_dr_cart_hosting_lines()[0] );
				}
				if ( $lines ) {
					$js .= db_dr_ga_push( 'cart' === $view ? 'view_cart' : 'begin_checkout', array( 'currency' => 'USD', 'value' => db_dr_cart_subtotal( $lines ), 'items' => db_dr_ga_items( $lines ) ) );
				}
			}
		} elseif ( in_array( $view, array( 'pay', 'done' ), true ) ) {
			$id = isset( $_GET['checkout'] ) ? sanitize_text_field( wp_unslash( $_GET['checkout'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
			$co = preg_match( '/^[0-9a-f\-]{36}$/', $id ) ? db_dr_row( 'checkouts', 'id', $id ) : null;
			// Only the order's owner; and "purchase" only once WHMCS has the payment.
			if ( $co && 0 === strcasecmp( $co['email'], db_dr_customer_email() ) ) {
				$cart  = json_decode( (string) $co['cart'], true );
				$lines = is_array( $cart ) && ! empty( $cart['lines'] ) ? $cart['lines'] : array();
				$items = db_dr_ga_items( $lines );
				if ( 'pay' === $view && ! db_dr_paid_status( $co['status'] ) ) {
					$js .= db_dr_ga_push( 'add_payment_info', array( 'currency' => 'USD', 'value' => round( (float) $co['balance'], 2 ), 'payment_type' => 'Stripe', 'items' => $items ) );
				} elseif ( 'done' === $view && db_dr_paid_status( $co['status'] ) ) {
					$sub = is_array( $cart ) && isset( $cart['sub'] ) ? (float) $cart['sub'] : (float) $co['total'];
					$js .= db_dr_ga_push(
						'purchase',
						array(
							'transaction_id' => $co['id'],
							'currency'       => 'USD',
							'value'          => round( (float) $co['total'], 2 ),
							'tax'            => round( max( 0, (float) $co['total'] - $sub ), 2 ),
							'items'          => $items,
						),
						$co['id']
					);
				}
			}
		}
		return '' !== $js ? '<script>' . $js . '</script>' : '';
	}
}
