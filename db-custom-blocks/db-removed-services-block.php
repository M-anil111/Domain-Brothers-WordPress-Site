<?php
/**
 * Web hosting, VPS, dedicated server, website builder and e-mail services were dropped on
 * 8 Dec 2026. Their old addresses answer with a permanent redirect to the nearest live page, so
 * links, bookmarks and search results do not end on a 404.
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'db_removed_target' ) ) {
	/**
	 * The live path an old path now redirects to, or ''. Pure: tested offline.
	 *
	 * @param string $path Request path such as "/hosting/shared/" (no query string).
	 * @return string Path with leading and trailing slash, or ''.
	 */
	function db_removed_target( $path ) {
		$p = strtolower( trim( (string) $path, '/' ) );
		if ( '' === $p ) {
			return '';
		}
		if ( 'hosting-sitemap.xml' === $p ) {
			return '/sitemap_index.xml';
		}
		$services = array( 'hosting', 'servers', 'email', 'hosting-plans', 'hosting-deals', 'website-builder', 'web-hosting-maintenance-services' );
		$first    = explode( '/', $p )[0];
		if ( in_array( $first, $services, true ) ) {
			return '/our-services/';
		}
		if ( 0 === strpos( $p, 'help/' ) ) {
			$second = explode( '/', $p )[1] ?? '';
			if ( in_array( $second, array( 'web-hosting', 'vps-and-servers', 'email-and-ssl' ), true ) ) {
				return 'email-and-ssl' === $second ? '/help/ssl-certificates/' : '/help/';
			}
		}
		if ( 0 === strpos( $p, 'request/' ) ) {
			$form = explode( '/', $p )[1] ?? '';
			if ( in_array( $form, array( 'hosting-advice', 'server-quote', 'email-setup', 'website-migration' ), true ) ) {
				return '/request/';
			}
		}
		return '';
	}
}

add_action(
	'template_redirect',
	static function () {
		if ( is_admin() || ! isset( $_SERVER['REQUEST_URI'] ) ) {
			return;
		}
		$path = (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH );
		$home = rtrim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
		if ( '' !== $home && 0 === strpos( $path, $home . '/' ) ) {
			$path = substr( $path, strlen( $home ) );
		}
		$to = db_removed_target( $path );
		if ( '' === $to ) {
			return;
		}
		wp_safe_redirect( home_url( $to ), 301 );
		exit;
	},
	-900
);
