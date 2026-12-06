<?php
/**
 * Tools > Notification deals: the offers listed on the Deals tab of the bell panel.
 * Up to six items (title, text, link and link label). With none saved, the built-in
 * truthful defaults in db_notify_deals() are shown.
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'db_notify_clean_items' ) ) {
	/**
	 * Pure: keeps complete, safe items from posted rows (at most six).
	 *
	 * @param mixed $rows Posted rows: arrays with title, text, url, link.
	 * @return array<int,array{title:string,text:string,url:string,link:string}>
	 */
	function db_notify_clean_items( $rows ) {
		$out = array();
		if ( ! is_array( $rows ) ) {
			return $out;
		}
		foreach ( $rows as $r ) {
			if ( ! is_array( $r ) || count( $out ) >= 6 ) {
				continue;
			}
			$title = mb_substr( trim( wp_strip_all_tags( (string) ( $r['title'] ?? '' ) ) ), 0, 60 );
			$text  = mb_substr( trim( wp_strip_all_tags( (string) ( $r['text'] ?? '' ) ) ), 0, 160 );
			$url   = trim( (string) ( $r['url'] ?? '' ) );
			$link  = mb_substr( trim( wp_strip_all_tags( (string) ( $r['link'] ?? '' ) ) ), 0, 30 );
			if ( '' === $title || '' === $text || ! preg_match( '#^https?://#i', $url ) ) {
				continue;
			}
			$out[] = array( 'title' => $title, 'text' => $text, 'url' => $url, 'link' => '' !== $link ? $link : 'Learn more' );
		}
		return $out;
	}
}

add_action(
	'admin_menu',
	function () {
		add_management_page( 'Notification deals', 'Notification deals', 'manage_options', 'db-notify-deals', 'db_notify_deals_admin' );
	}
);

if ( ! function_exists( 'db_notify_deals_admin' ) ) {
	/** The settings screen. */
	function db_notify_deals_admin() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( isset( $_POST['db_notify_save'] ) ) {
			check_admin_referer( 'db_notify_deals' );
			$rows = isset( $_POST['deal'] ) ? wp_unslash( $_POST['deal'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			update_option( 'db_notify_deals_items', db_notify_clean_items( $rows ), false );
			echo '<div class="notice notice-success"><p>Saved.</p></div>';
		}
		$saved = get_option( 'db_notify_deals_items' );
		$saved = is_array( $saved ) ? array_values( $saved ) : array();
		echo '<div class="wrap"><h1>Notification deals</h1><p>These are the items on the Deals tab of the bell panel for signed-in visitors. Only list offers customers can use today. Leave every row empty to show the built-in defaults (payment plans, making an offer).</p>'
			. '<form method="post">';
		wp_nonce_field( 'db_notify_deals' );
		echo '<table class="widefat striped"><thead><tr><th>Title</th><th>Text</th><th>Link (https://)</th><th>Link label</th></tr></thead><tbody>';
		for ( $i = 0; $i < 6; $i++ ) {
			$r = $saved[ $i ] ?? array( 'title' => '', 'text' => '', 'url' => '', 'link' => '' );
			echo '<tr>'
				. '<td><input type="text" class="regular-text" maxlength="60" name="deal[' . (int) $i . '][title]" value="' . esc_attr( (string) $r['title'] ) . '"></td>'
				. '<td><input type="text" class="large-text" maxlength="160" name="deal[' . (int) $i . '][text]" value="' . esc_attr( (string) $r['text'] ) . '"></td>'
				. '<td><input type="url" class="regular-text" name="deal[' . (int) $i . '][url]" value="' . esc_attr( (string) $r['url'] ) . '"></td>'
				. '<td><input type="text" maxlength="30" name="deal[' . (int) $i . '][link]" value="' . esc_attr( (string) $r['link'] ) . '"></td></tr>';
		}
		echo '</tbody></table><p><button class="button button-primary" name="db_notify_save" value="1">Save</button></p></form></div>';
	}
}
