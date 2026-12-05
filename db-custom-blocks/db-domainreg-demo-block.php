<?php
/**
 * Design preview with sample prices (staging, administrators only).
 * Loaded by db-domainreg-block.php.
 *
 * Until the supplier keys arrive there is no price list, so the priced search
 * results, cart and checkout cannot be seen. An administrator on the staging site
 * can switch on sample prices to review those designs:
 *
 *   /register-a-domain/?db_demo=1   on (a cookie keeps it on while browsing)
 *   /register-a-domain/?db_demo=0   off
 *
 * In this mode prices are invented sample figures, availability comes from public
 * registry data, every page says "Sample prices", and nothing can be ordered: the
 * order step is refused before any supplier or payment call. Never on production,
 * never for visitors.
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'db_dr_demo' ) ) {
	/**
	 * Whether this request uses sample prices.
	 *
	 * @return bool
	 */
	function db_dr_demo() {
		static $memo = null;
		if ( null !== $memo ) {
			return $memo;
		}
		$memo = false;
		if ( ! function_exists( 'db_is_staging_host' ) || ! db_is_staging_host() || ! function_exists( 'current_user_can' ) || ! did_action( 'init' ) || ! current_user_can( 'manage_options' ) ) {
			return false;
		}
		if ( function_exists( 'db_dr_is_on' ) && db_dr_is_on() ) {
			return false; // real prices exist: never mix them with samples
		}
		$memo = isset( $_COOKIE['db_dr_demo'] ) && '1' === $_COOKIE['db_dr_demo']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		return $memo;
	}

	/**
	 * Sample price list in the shape db_dr_pricing() returns.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	function db_dr_demo_pricing() {
		$base = array(
			'.com' => array( 11.99, 17.99, 11.99 ),
			'.ca'  => array( 9.99, 14.99, 9.99 ),
			'.io'  => array( 39.99, 54.99, 49.99 ),
			'.net' => array( 12.99, 18.99, 12.99 ),
			'.org' => array( 9.99, 16.99, 12.99 ),
			'.co'  => array( 7.99, 32.99, 24.99 ),
			'.ai'  => array( 79.99, 89.99, 89.99 ),
		);
		$out  = array();
		foreach ( $base as $tld => $p ) {
			$reg = array( 1 => $p[0] );
			for ( $y = 2; $y <= 10; $y++ ) {
				$reg[ $y ] = round( $p[0] + $p[1] * ( $y - 1 ), 2 );
			}
			$out[ $tld ] = array(
				'register' => $reg,
				'renew'    => array( 1 => $p[1] ),
				'transfer' => array( 1 => $p[2] ),
				'addons'   => array( 'dns' => true, 'email' => false, 'idprotect' => true ),
			);
		}
		return $out;
	}
}

// Switch on or off with ?db_demo=1 / ?db_demo=0 (administrators on staging).
add_action(
	'init',
	function () {
		if ( ! isset( $_GET['db_demo'] ) || ! function_exists( 'db_is_staging_host' ) || ! db_is_staging_host() || ! current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$on = '1' === (string) $_GET['db_demo']; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		setcookie( 'db_dr_demo', $on ? '1' : '', array( 'expires' => $on ? time() + 8 * HOUR_IN_SECONDS : time() - 3600, 'path' => '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
		$_COOKIE['db_dr_demo'] = $on ? '1' : '';
	},
	1
);

// Sample prices in place of the supplier's list.
add_filter(
	'db_dr_pricing_override',
	function ( $p ) {
		return db_dr_demo() ? db_dr_demo_pricing() : $p;
	}
);

// Availability from public registry data instead of the supplier.
add_filter(
	'db_dr_status_override',
	function ( $status, $names ) {
		if ( ! db_dr_demo() || ! function_exists( 'db_dr_search_rdap_status' ) ) {
			return $status;
		}
		$out = array();
		foreach ( $names as $n ) {
			$st        = db_dr_search_rdap_status( $n );
			$out[ $n ] = 'free' === $st ? 'available' : ( 'taken' === $st ? 'unavailable' : 'unknown' );
		}
		return $out;
	},
	10,
	2
);

// The order step is refused before any supplier or payment call.
add_action(
	'template_redirect',
	function () {
		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && db_dr_demo() && isset( $_POST['dbdr_action'] ) && in_array( $_POST['dbdr_action'], array( 'checkout', 'pay', 'acct_details', 'transfer_codes' ), true ) ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
			if ( function_exists( 'db_dr_flash' ) ) {
				db_dr_flash( 'Sample prices are on: ordering is switched off in this preview.' );
			}
			wp_safe_redirect( db_dr_url( 'checkout' ), 303 );
			exit;
		}
	},
	1
);

// A banner on every page of the preview.
add_filter(
	'db_dr_preview_note',
	function ( $note ) {
		if ( ! db_dr_demo() ) {
			return $note;
		}
		return '<p class="dbdr-preview dbdr-preview--demo" role="note"><strong>Sample prices:</strong> design preview for administrators. Prices are made up and nothing can be ordered. <a href="' . esc_url( add_query_arg( 'db_demo', '0', db_dr_url() ) ) . '">Turn off</a></p>';
	}
);
