<?php
/**
 * Acquire form prefill: "Ask us to acquire it" and "Ask us to register it" links
 * carry the domain as ?domain=name. The form shows that name, and a signed-in
 * customer's name, e-mail and phone from their account (WHMCS details). Values are
 * set in the server-rendered HTML, so they show before any script runs.
 *
 * Personal details are read from WHMCS on each render and never stored here.
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'db_acq_prefill' ) ) {
	/**
	 * Values for the acquire form.
	 *
	 * @return array{domain:string,name:string,email:string,phone:string}
	 */
	function db_acq_prefill() {
		static $memo = null;
		if ( null !== $memo ) {
			return $memo;
		}
		$out = array( 'domain' => '', 'name' => '', 'email' => '', 'phone' => '' );

		$raw = isset( $_GET['domain'] ) ? wp_unslash( $_GET['domain'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		$d   = strtolower( trim( sanitize_text_field( (string) $raw ) ) );
		if ( preg_match( '/^(?=.{1,253}$)([a-z0-9-]{1,63}\.)+[a-z]{2,24}$/', $d ) ) {
			$out['domain'] = $d;
		}

		$email = function_exists( 'db_wl_email' ) ? (string) db_wl_email() : '';
		if ( '' !== $email ) {
			$out['email'] = $email;
			$client       = function_exists( 'db_dr_client_row' ) ? db_dr_client_row( $email ) : null;
			$cid          = is_array( $client ) ? (int) ( $client['client_id'] ?? 0 ) : 0;
			if ( $cid > 0 && function_exists( 'db_dr_call' ) && function_exists( 'db_dr_client_form_values' ) ) {
				$r = db_dr_call( 'GetClientsDetails', array( 'clientid' => $cid, 'stats' => false ) );
				if ( ! is_wp_error( $r ) && is_array( $r ) ) {
					$v = db_dr_client_form_values( $r );
					$out['name']  = trim( ( $v['firstname'] ?? '' ) . ' ' . ( $v['lastname'] ?? '' ) );
					$out['phone'] = trim( ( $v['phone_cc'] ?? '' ) . ' ' . ( $v['phone'] ?? '' ) );
					if ( '' !== ( $v['email'] ?? '' ) ) {
						$out['email'] = (string) $v['email'];
					}
				}
			}
		}
		$memo = $out;
		return $out;
	}
}

add_filter(
	'wpcf7_form_tag',
	function ( $tag ) {
		if ( is_admin() || empty( $tag['name'] ) ) {
			return $tag;
		}
		$field = (string) $tag['name'];
		if ( ! in_array( $field, array( 'acquire-domain', 'acquire-contact-name', 'acquire-contact-email', 'acquire-contact-phone' ), true ) ) {
			return $tag;
		}
		$v   = db_acq_prefill();
		$map = array(
			'acquire-domain'        => $v['domain'],
			'acquire-contact-name'  => $v['name'],
			'acquire-contact-email' => $v['email'],
			'acquire-contact-phone' => $v['phone'],
		);
		if ( '' !== $map[ $field ] ) {
			$tag['values'] = array( $map[ $field ] );
		}
		return $tag;
	},
	20
);
