<?php
/**
 * "Move my website and e-mail" request (GoDaddy move, step 3).
 * Loaded by db-domainreg-block.php.
 *
 *   ?view=migrate   a short form for signed-in customers: the domain, the current
 *                   host, what to move (website, e-mail, DNS records) and notes.
 *
 * Shown only while hosting is on sale (or to an administrator's preview). A request
 * is saved with the other form entries (Tools > Form entries, CSV export), e-mailed
 * to the team and acknowledged to the customer. No passwords are asked for or
 * accepted: access is arranged afterwards through a secure link.
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'db_dr_view_migrate' ) ) {
	/**
	 * The request form, or null for another view.
	 *
	 * @param string|null $html Earlier answer.
	 * @param string      $v    View.
	 * @return string|null
	 */
	function db_dr_view_migrate( $html, $v ) {
		if ( null !== $html || 'migrate' !== $v ) {
			return $html;
		}
		if ( ! function_exists( 'db_dr_hosting_visible' ) || ! db_dr_hosting_visible() ) {
			return '<p>This service is not available yet.</p>';
		}
		$h = db_dr_flash_html() . '<div class="dbx"><h2 class="dbdr-h">Move your website and e-mail to Domain Brothers</h2>'
			. '<p class="dbx-lead">Tell us what you have today. Our team plans the move with you, copies your website and mailboxes, and switches over only when everything is checked, so nothing goes offline.</p>';
		$email = db_dr_customer_email();
		if ( '' === $email ) {
			return $h . '<p>Sign in first, so we know where to reply.</p><a class="dbdr-btn" href="' . esc_url( db_dr_signin_url( 'migrate' ) ) . '">Sign in or create an account</a></div>';
		}
		$h .= '<form class="dbdr-details" method="post" action="' . esc_url( db_dr_url( 'migrate' ) ) . '">' . db_dr_form_fields( 'migrate_request' )
			. '<p class="dbdr-signed">We will reply to <strong>' . esc_html( $email ) . '</strong>.</p>'
			. '<p class="dbdr-field"><label for="dbm-site">Domain of the website <span aria-hidden="true">*</span></label><input id="dbm-site" name="site" required maxlength="120" placeholder="yourbrand.com" autocomplete="off" autocapitalize="off" spellcheck="false"></p>'
			. '<p class="dbdr-field"><label for="dbm-host">Where it is hosted now <span class="dbdr-opt">(optional)</span></label><input id="dbm-host" name="host" maxlength="80" placeholder="For example GoDaddy"></p>'
			. '<fieldset class="dbdr-fs"><legend>What should we move? <span aria-hidden="true">*</span></legend>'
			. '<label class="dbdr-check"><input type="checkbox" name="what[]" value="website" checked> <span>The website</span></label>'
			. '<label class="dbdr-check"><input type="checkbox" name="what[]" value="email"> <span>E-mail mailboxes</span></label>'
			. '<label class="dbdr-check"><input type="checkbox" name="what[]" value="dns"> <span>DNS records</span></label></fieldset>'
			. '<p class="dbdr-field"><label for="dbm-mb">Number of mailboxes <span class="dbdr-opt">(optional)</span></label><input id="dbm-mb" name="mailboxes" type="number" min="0" max="500" inputmode="numeric"></p>'
			. '<p class="dbdr-field"><label for="dbm-notes">Anything we should know <span class="dbdr-opt">(optional)</span></label><textarea id="dbm-notes" name="notes" rows="4" maxlength="1000" placeholder="For example: a WordPress site with an online shop"></textarea></p>'
			. '<p class="dbdr-help">Please do not send passwords here. When we need access, we ask through a secure link.</p>'
			. '<button type="submit" class="dbdr-btn">Request the move</button></form>';
		return $h . '</div>';
	}
}
add_filter( 'db_dr_view_html', 'db_dr_view_migrate', 10, 2 );

add_action(
	'template_redirect',
	function () {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['dbdr_action'] ) || 'migrate_request' !== $_POST['dbdr_action'] || ! is_singular() ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
			return;
		}
		$post = get_post();
		if ( ! $post || ! has_shortcode( (string) $post->post_content, 'db_domain_register' ) || ! function_exists( 'db_dr_hosting_visible' ) || ! db_dr_hosting_visible() ) {
			return;
		}
		$back = db_dr_url( 'migrate' );
		if ( ! isset( $_POST['_dbdr'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_dbdr'] ) ), 'dbdr' ) || ( function_exists( 'db_wl_same_origin' ) && ! db_wl_same_origin() ) ) {
			db_dr_flash( 'That form expired. Please try again.' );
			wp_safe_redirect( $back, 303 );
			exit;
		}
		nocache_headers();
		$email = db_dr_customer_email();
		if ( '' === $email ) {
			wp_safe_redirect( db_dr_signin_url( 'migrate' ), 303 );
			exit;
		}
		// Three requests a day per customer is plenty.
		$key = 'db_dr_migrate_' . md5( $email );
		$n   = (int) get_transient( $key );
		if ( $n >= 3 ) {
			db_dr_flash( 'We already have your requests from today. Our team will reply by e-mail.' );
			wp_safe_redirect( $back, 303 );
			exit;
		}
		list( $f, $err ) = db_dr_migrate_fields( wp_unslash( $_POST ) ); // Validated per field in the lib.
		if ( $err ) {
			db_dr_flash( implode( ' ', $err ) );
			wp_safe_redirect( $back, 303 );
			exit;
		}
		set_transient( $key, $n + 1, DAY_IN_SECONDS );
		global $wpdb;
		if ( function_exists( 'db_form_entries_table' ) ) {
			// Saved before any e-mail, like every other form: a failed e-mail never loses a request.
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				db_form_entries_table(),
				array(
					'form_id'    => 0,
					'form_title' => 'Website and e-mail move',
					'page_url'   => mb_substr( $back, 0, 255 ),
					'email'      => mb_substr( $email, 0, 255 ),
					'data'       => wp_json_encode( $f + array( 'E-mail' => $email ) ),
				)
			);
		}
		$lines = array();
		foreach ( $f as $k => $v ) {
			if ( '' !== $v && '0' !== $v ) {
				$lines[] = '- ' . $k . ': ' . str_replace( "\n", ' ', $v );
			}
		}
		$s  = db_dr_settings();
		$to = is_email( $s['notice_email'] ) ? $s['notice_email'] : get_option( 'admin_email' );
		wp_mail( $to, '[Domain Brothers] Website move request: ' . $f['Domain'], "A customer asked us to move their website or e-mail.\n\nCustomer: " . $email . "\n" . implode( "\n", $lines ) . "\n\nAlso saved under Tools > Form entries." );
		db_dr_mail( $email, 'We have your request to move ' . $f['Domain'], "Thank you. We have your request:\n\n" . implode( "\n", $lines ) . "\n\nA member of our team will e-mail you within one business day with the plan and the price, before anything is changed. Please do not send passwords by e-mail; we will ask for access through a secure link." );
		db_dr_flash( 'Thank you. We have your request for ' . $f['Domain'] . ' and will e-mail you within one business day.', 'ok' );
		wp_safe_redirect( $back, 303 );
		exit;
	},
	6
);
