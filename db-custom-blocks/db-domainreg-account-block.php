<?php
/**
 * Domain registration, stages 6 and 7: the customer's own domains and invoices.
 * Loaded by db-domainreg-block.php. Views on the [db_domain_register] page:
 *
 *   ?view=domains              list (GetClientsDomains)
 *   ?view=domain&id=N          one domain: name servers, contacts, transfer lock,
 *                              transfer code, auto-renew, renew now
 *   ?view=invoices             invoices (GetInvoices)
 *   ?view=invoice&id=N         one invoice, with Pay when unpaid
 *
 * Every domain action starts with an ownership check (guide 6.5 ownedDomain) and
 * runs only while the domain is Active (renewal: Active or Grace). WHMCS and
 * registrar text never reaches the customer. Transfer codes are shown once, in
 * the same response, after a fresh e-mail code, and are never stored or logged.
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'db_dr_my_client_id' ) ) {
	/**
	 * WHMCS client of the signed-in customer, or 0.
	 *
	 * @return int
	 */
	function db_dr_my_client_id() {
		$email = db_dr_customer_email();
		if ( '' === $email ) {
			return 0;
		}
		$row = db_dr_client_row( $email );
		return $row && 'done' === db_dr_client_next_step( $row ) ? (int) $row['client_id'] : 0;
	}

	/**
	 * True when WHMCS says this client is Inactive or Closed. Checked at most every 15 minutes
	 * per client; a failed or unclear answer counts as not on hold (viewing keeps working),
	 * and is not cached for long so the next page asks again.
	 *
	 * @param int $client_id Client.
	 * @return bool
	 */
	function db_dr_client_on_hold( $client_id ) {
		$client_id = (int) $client_id;
		if ( $client_id < 1 ) {
			return false;
		}
		$key  = 'db_dr_hold_' . $client_id;
		$seen = get_transient( $key );
		if ( false !== $seen ) {
			return 'hold' === $seen;
		}
		$r = db_dr_call( 'GetClientsDetails', array( 'clientid' => $client_id, 'stats' => false ) );
		if ( is_wp_error( $r ) ) {
			set_transient( $key, 'unknown', MINUTE_IN_SECONDS );
			return false;
		}
		$gate = db_dr_client_status_gate( isset( $r['status'] ) ? (string) $r['status'] : ( isset( $r['client']['status'] ) ? (string) $r['client']['status'] : '' ) );
		set_transient( $key, $gate, 15 * MINUTE_IN_SECONDS );
		db_dr_hold_note( $client_id, $gate );
		return 'hold' === $gate;
	}

	/**
	 * Remember the last clear answer per client (30 days) and tell the team once when it changes
	 * between active and on hold. No personal data in the message, only the client number.
	 *
	 * @param int    $client_id Client.
	 * @param string $gate      active | hold | unknown.
	 */
	function db_dr_hold_note( $client_id, $gate ) {
		if ( 'unknown' === $gate ) {
			return;
		}
		$key  = 'db_dr_holdlast_' . (int) $client_id;
		$last = get_transient( $key );
		set_transient( $key, $gate, 30 * DAY_IN_SECONDS );
		$changed = ( false === $last && 'hold' === $gate ) || ( false !== $last && $last !== $gate );
		if ( $changed ) {
			db_dr_hold_mail( $client_id, $gate );
		}
		if ( $changed && function_exists( 'db_dr_alert' ) ) {
			db_dr_alert( 'hold' === $gate
				? 'Client #' . (int) $client_id . ' is Inactive or Closed in WHMCS. Their account shows "on hold" and new orders and changes are paused.'
				: 'Client #' . (int) $client_id . ' is Active again in WHMCS. The hold on their account has been lifted.' );
		}
	}

	/**
	 * Read one client's list from WHMCS through a short cache.
	 *
	 * Fresh copies are reused for 5 minutes, so moving between account tabs does not ask WHMCS
	 * again. A last good copy is kept for 24 hours: when WHMCS does not answer, the customer
	 * still sees their names and invoices, with a line saying the details are being updated.
	 * Only list reads go through here; ownership checks and every write stay live.
	 * Nothing personal is added to what WHMCS already returned for this client.
	 *
	 * @param int                 $client_id Client.
	 * @param string              $command   GetClientsDomains | GetInvoices.
	 * @param array<string,mixed> $args      Request.
	 * @return array<string,mixed>|WP_Error
	 */
	function db_dr_client_read( $client_id, $command, array $args ) {
		$client_id = (int) $client_id;
		$ver       = (int) get_transient( 'db_dr_cv_' . $client_id );
		$key       = 'db_dr_cr_' . md5( $client_id . '|' . $ver . '|' . $command . '|' . wp_json_encode( $args ) );
		$hit       = get_transient( $key );
		if ( is_array( $hit ) ) {
			return $hit;
		}
		$r    = db_dr_call( $command, $args );
		$last = 'db_dr_cl_' . md5( $client_id . '|' . $command . '|' . wp_json_encode( $args ) );
		if ( is_wp_error( $r ) ) {
			$old = get_transient( $last );
			if ( is_array( $old ) ) {
				db_dr_stale_note( true );
				return $old;
			}
			return $r;
		}
		set_transient( $key, $r, 5 * MINUTE_IN_SECONDS );
		set_transient( $last, $r, DAY_IN_SECONDS );
		return $r;
	}

	/**
	 * Throw away this client's cached lists (after any change, payment, sign-in or WHMCS event).
	 *
	 * @param int $client_id Client.
	 */
	function db_dr_client_bump( $client_id ) {
		if ( (int) $client_id > 0 ) {
			set_transient( 'db_dr_cv_' . (int) $client_id, time(), DAY_IN_SECONDS );
		}
	}

	/**
	 * Whether this page is showing a saved copy because WHMCS did not answer.
	 *
	 * @param bool|null $set Pass true to mark it.
	 * @return bool
	 */
	function db_dr_stale_note( $set = null ) {
		static $stale = false;
		if ( true === $set ) {
			$stale = true;
		}
		return $stale;
	}

	/**
	 * The line shown above a saved copy.
	 *
	 * @return string
	 */
	function db_dr_stale_html() {
		return db_dr_stale_note() ? '<p class="dbdr-msg" role="status">We are updating your details. What you see was saved earlier today. Changes may not go through for a few minutes.</p>' : '';
	}

	/**
	 * Tell the customer once when their account goes on hold, and once when the hold ends.
	 * No supplier names; the address comes from our own link table.
	 *
	 * @param int    $client_id Client.
	 * @param string $gate      hold | active.
	 */
	function db_dr_hold_mail( $client_id, $gate ) {
		global $wpdb;
		if ( ! function_exists( 'db_dr_mail' ) ) {
			return;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$to = (string) $wpdb->get_var( $wpdb->prepare( "SELECT email FROM {$wpdb->prefix}db_dr_clients WHERE client_id = %d", (int) $client_id ) );
		if ( ! is_email( $to ) ) {
			return;
		}
		if ( 'hold' === $gate ) {
			db_dr_mail( $to, 'Your Domain Brothers account is on hold', "Your account is on hold, so new orders and changes are paused for now.\n\nYour domain names are not affected and keep working. You can still sign in and see your names and invoices.\n\nReply to this e-mail or contact us and we will sort it out:\n" . home_url( '/request/' ) );
		} else {
			db_dr_mail( $to, 'Your Domain Brothers account is active again', "The hold on your account has been lifted. You can order, renew and change your names again.\n\n" . db_dr_url( 'domains' ) );
		}
	}

	/**
	 * Forget the cached status so the next account page asks WHMCS again.
	 *
	 * @param int $client_id Client.
	 */
	function db_dr_hold_refresh( $client_id ) {
		if ( (int) $client_id > 0 ) {
			delete_transient( 'db_dr_hold_' . (int) $client_id );
			db_dr_client_bump( $client_id );
		}
	}

	// Every sign-in: the first account page after it checks the status live.
	add_action( 'db_wl_signed_in', function ( $email ) {
		$row = function_exists( 'db_dr_client_row' ) ? db_dr_client_row( strtolower( trim( (string) $email ) ) ) : null;
		if ( $row && ! empty( $row['client_id'] ) ) {
			db_dr_hold_refresh( (int) $row['client_id'] );
		}
	} );

	/**
	 * One domain, if it belongs to this client (guide 6.5).
	 *
	 * @param int $client_id Client.
	 * @param int $domain_id Domain.
	 * @return array<string,mixed>|WP_Error
	 */
	function db_dr_owned_domain( $client_id, $domain_id ) {
		if ( $client_id < 1 || $domain_id < 1 ) {
			return new WP_Error( 'db_dr_not_found', 'We could not find that domain.' );
		}
		$r = db_dr_call( 'GetClientsDomains', array( 'clientid' => (int) $client_id, 'domainid' => (int) $domain_id ) );
		if ( is_wp_error( $r ) ) {
			return db_dr_customer_wp_error( $r );
		}
		$list = db_dr_domains( $r );
		$d    = $list ? $list[0] : null;
		if ( ! $d || $d['userid'] !== (int) $client_id || $d['id'] !== (int) $domain_id ) {
			return new WP_Error( 'db_dr_not_found', 'We could not find that domain.' );
		}
		return $d;
	}

	/**
	 * Unpaid invoices of this client that include the domain (newest five checked).
	 *
	 * @param int    $client_id Client.
	 * @param string $domain    Name.
	 * @return int[] Invoice IDs.
	 */
	function db_dr_unpaid_invoices_for( $client_id, $domain ) {
		$r = db_dr_call( 'GetInvoices', array( 'userid' => (int) $client_id, 'status' => 'Unpaid', 'limitnum' => 5, 'orderby' => 'date', 'order' => 'desc' ) );
		if ( is_wp_error( $r ) ) {
			return array();
		}
		$ids = array();
		foreach ( db_dr_invoices( $r ) as $i ) {
			if ( $i['userid'] !== (int) $client_id ) {
				continue;
			}
			$inv = db_dr_call( 'GetInvoice', array( 'invoiceid' => $i['id'] ) );
			if ( ! is_wp_error( $inv ) && db_dr_invoice_mentions( db_dr_invoice( $inv ), $domain ) ) {
				$ids[] = $i['id'];
			}
		}
		return $ids;
	}

	/**
	 * A checkout row that lets the customer pay an existing invoice with the normal
	 * payment step (reused if one already exists for this invoice).
	 *
	 * @param string $email     Customer.
	 * @param int    $client_id Client.
	 * @param int    $invoice   Invoice (ownership already checked).
	 * @param string $what      Description for our records.
	 * @return string Checkout ID.
	 */
	function db_dr_invoice_checkout( $email, $client_id, $invoice, $what ) {
		global $wpdb;
		db_dr_ensure_tables();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$id = (string) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}db_dr_checkouts WHERE email = %s AND invoice_id = %d AND status IN ('awaiting_payment','paid','active','paid_issue') ORDER BY created_at DESC LIMIT 1", $email, (int) $invoice ) );
		if ( '' !== $id ) {
			return $id;
		}
		$id  = db_dr_uuid();
		$now = current_time( 'mysql', true );
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prefix . 'db_dr_checkouts',
			array(
				'id'         => $id,
				'email'      => $email,
				'client_id'  => (int) $client_id,
				'cart'       => wp_json_encode( array( 'lines' => array(), 'what' => $what ) ),
				'status'     => 'awaiting_payment',
				'invoice_id' => (int) $invoice,
				'created_at' => $now,
				'updated_at' => $now,
			)
		);
		return $id;
	}

	/**
	 * Tabs for the account views.
	 *
	 * @param string $current domains | invoices.
	 * @return string
	 */
	function db_dr_account_nav( $current ) {
		$hold = '';
		$hid  = function_exists( 'db_dr_my_client_id' ) ? db_dr_my_client_id() : 0;
		if ( $hid > 0 && db_dr_client_on_hold( $hid ) ) {
			$hold = '<p class="dbdr-msg" role="alert">' . esc_html( db_dr_client_hold_text() ) . ' <a href="' . esc_url( home_url( '/request/' ) ) . '">Contact us</a></p>';
		}
		$tabs = array( 'domains' => 'My domains' );
		$tabs['invoices'] = 'Invoices';
		$tabs['account']  = 'Account details';
		if ( function_exists( 'db_dr_tickets_enabled' ) && db_dr_tickets_enabled() ) {
			$tabs['tickets'] = 'Support';
		}
		$h    = '<nav class="dbdr-tabs" aria-label="Your domain account"><a href="' . esc_url( home_url( '/my-wishlist/' ) ) . '">&larr; My account</a>';
		foreach ( $tabs as $k => $label ) {
			$h .= '<a href="' . esc_url( db_dr_url( $k ) ) . '"' . ( $k === $current ? ' aria-current="page" class="is-on"' : '' ) . '>' . esc_html( $label ) . '</a>';
		}
		$find = '<form class="dbdr-find" role="search" method="get" action="' . esc_url( db_dr_url() ) . '" style="display:flex;gap:8px;max-width:560px;margin:0 0 16px">'
			. '<label class="screen-reader-text" for="dbdr-find-q">Search for a new domain</label>'
			. '<input id="dbdr-find-q" type="search" name="q" placeholder="Search for a new domain" autocomplete="off" spellcheck="false" maxlength="80" style="flex:1;min-width:0">'
			. '<button type="submit" class="dbdr-btn dbdr-btn--sm">Search</button></form>';
		return $h . '<a href="' . esc_url( db_dr_url() ) . '">Register a domain</a></nav>' . $hold . $find;
	}

	/**
	 * Common gate for account views: signed in and linked to a WHMCS client.
	 *
	 * @return int|string Client ID, or HTML to show instead.
	 */
	function db_dr_account_gate() {
		$email = db_dr_customer_email();
		if ( '' === $email ) {
			return '<h2 class="dbdr-h">Sign in to see your domains</h2><a class="dbdr-btn" href="' . esc_url( db_dr_signin_url( 'domains' ) ) . '">Sign in</a>';
		}
		$cid = db_dr_my_client_id();
		if ( $cid < 1 ) {
			return '<h2 class="dbdr-h">No domains yet</h2><p>Names you register with us appear here.</p><a class="dbdr-btn" href="' . esc_url( db_dr_url() ) . '">Find a domain</a>';
		}
		return $cid;
	}

	/**
	 * Date for display ("5 Dec 2026"), or a dash.
	 *
	 * @param string $ymd Y-m-d.
	 * @return string
	 */
	function db_dr_date( $ymd ) {
		$t = strtotime( (string) $ymd . ' 00:00:00 UTC' );
		return ( $t && '0000-00-00' !== $ymd ) ? gmdate( 'j M Y', $t ) : '—';
	}

	/**
	 * Account views, or null when $v is not one of them.
	 *
	 * @param string $v View.
	 * @return string|null
	 */
	function db_dr_account_view( $v ) {
		if ( ! in_array( $v, array( 'domains', 'domain', 'invoices', 'invoice', 'account' ), true ) ) {
			return null;
		}
		$gate = db_dr_account_gate();
		if ( is_string( $gate ) && db_dr_customer_email() !== '' && in_array( $v, array( 'invoices', 'invoice', 'account' ), true ) ) {
			// Signed in, no order yet: say what will appear here instead of "No domains yet".
			$gate = 'account' === $v
				? '<h2 class="dbdr-h">Your details are added with your first order</h2><p>The name, address and phone you enter at checkout are kept here, and you can change them at any time. Your sign-in e-mail and newsletter choices are in <a href="' . esc_url( add_query_arg( 'tab', 'profile', home_url( '/my-wishlist/' ) ) ) . '">your profile</a>.</p>'
				: '<h2 class="dbdr-h">No invoices yet</h2><p>Every order and renewal invoice appears here, with a receipt you can download.</p><a class="dbdr-btn" href="' . esc_url( db_dr_url() ) . '">Find a domain</a>';
		}
		if ( is_string( $gate ) ) {
			return db_dr_account_nav( 'invoice' === $v || 'invoices' === $v ? 'invoices' : ( 'account' === $v ? 'account' : 'domains' ) ) . $gate;
		}
		if ( 'account' === $v ) {
			return db_dr_view_account_details( $gate );
		}
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		switch ( $v ) {
			case 'domains':
				return db_dr_view_domains( $gate );
			case 'domain':
				return db_dr_view_domain( $gate, $id );
			case 'invoices':
				return db_dr_view_invoices( $gate );
			default:
				return db_dr_view_invoice( $gate, $id );
		}
	}

	/**
	 * Account details: the contact details on the customer's account, from WHMCS.
	 *
	 * @param int $cid Client.
	 * @return string
	 */
	function db_dr_view_account_details( $cid ) {
		$h = db_dr_account_nav( 'account' ) . db_dr_flash_html() . '<h2 class="dbdr-h">Account details</h2>';
		// Read from WHMCS each time: personal details are not stored on our side.
		$r = db_dr_call( 'GetClientsDetails', array( 'clientid' => $cid, 'stats' => false ) );
		if ( is_wp_error( $r ) ) {
			return $h . '<p class="dbdr-msg" role="alert">' . esc_html( db_dr_customer_wp_error( $r )->get_error_message() ) . '</p>';
		}
		$v = db_dr_client_form_values( $r );
		$f = function ( $name, $label, $req = true, $auto = '', $max = 100 ) use ( $v ) {
			return '<p class="dbdr-field"><label for="dbdr-a-' . esc_attr( $name ) . '">' . esc_html( $label ) . ( $req ? ' <span aria-hidden="true">*</span>' : ' <span class="dbdr-opt">(optional)</span>' ) . '</label>'
				. '<input id="dbdr-a-' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $v[ $name ] ?? '' ) . '" maxlength="' . (int) $max . '"' . ( $req ? ' required' : '' ) . ( '' !== $auto ? ' autocomplete="' . esc_attr( $auto ) . '"' : '' ) . '></p>';
		};
		$h .= '<p class="dbdr-help">These details are used for your invoices and as the default contact for new registrations. To change the contacts on a name you already own, open it in <a href="' . esc_url( db_dr_url( 'domains' ) ) . '">My domains</a>.</p>'
			. ( function_exists( 'db_acct_stepup_html' ) ? db_acct_stepup_html( db_dr_customer_email(), db_dr_url( 'account' ) ) : '' )
			. '<form class="dbdr-details" method="post" action="' . esc_url( db_dr_url( 'account' ) ) . '">' . db_dr_form_fields( 'acct_details' )
			. '<p class="dbdr-signed">Sign-in e-mail: <strong>' . esc_html( db_dr_customer_email() ) . '</strong> <span class="dbdr-pill dbdr-pill--ok">Verified</span>. To change it, use the Sign-in e-mail section below.</p>'
			. '<div class="dbdr-grid">'
			. $f( 'firstname', 'First name', true, 'given-name', 60 ) . $f( 'lastname', 'Last name', true, 'family-name', 60 )
			. $f( 'companyname', 'Company', false, 'organization' ) . $f( 'address1', 'Address', true, 'address-line1' )
			. $f( 'address2', 'Apartment, suite', false, 'address-line2' ) . $f( 'city', 'City', true, 'address-level2', 60 )
			. $f( 'state', 'State or province', true, 'address-level1', 60 ) . $f( 'postcode', 'Postal code', true, 'postal-code', 20 );
		$h .= '<p class="dbdr-field"><label for="dbdr-a-country">Country <span aria-hidden="true">*</span></label><select id="dbdr-a-country" name="country" required autocomplete="country"><option value="">Choose…</option>';
		foreach ( db_dr_countries() as $code => $name ) {
			$h .= '<option value="' . esc_attr( $code ) . '"' . selected( $code, $v['country'] ?? '', false ) . '>' . esc_html( $name ) . '</option>';
		}
		$h .= '</select></p>'
			. '<p class="dbdr-field dbdr-phone"><span class="dbdr-lab" id="dbdr-aph-l">Phone <span aria-hidden="true">*</span></span><span class="dbdr-ph"><input aria-labelledby="dbdr-aph-l" aria-label="Country code" name="phone_cc" value="' . esc_attr( '' !== ( $v['phone_cc'] ?? '' ) ? $v['phone_cc'] : '+1' ) . '" inputmode="tel" maxlength="5" required class="dbdr-cc"><input aria-labelledby="dbdr-aph-l" aria-label="Phone number" name="phone" value="' . esc_attr( $v['phone'] ?? '' ) . '" type="tel" autocomplete="tel-national" maxlength="25" required></span></p>'
			. $f( 'tax_id', 'Tax ID', false, '', 40 )
			. '</div><button type="submit" class="dbdr-btn">Save details</button></form>';
		if ( function_exists( 'db_wl_end_all_sessions' ) ) {
			$h .= '<div class="dbdr-card"><h3 class="dbdr-h3">Signed in on another device?</h3><p class="dbdr-help">This signs you out everywhere, including here. You sign back in with a new code.</p>'
				. '<form method="post" action="' . esc_url( db_dr_url( 'account' ) ) . '">' . db_dr_form_fields( 'acct_signout_all' ) . '<button type="submit" class="dbdr-btn dbdr-btn--sm">Sign out everywhere</button></form></div>';
		}
		if ( function_exists( 'db_ace_card_html' ) ) {
			$h .= db_ace_card_html( db_dr_customer_email(), db_dr_url( 'account' ) );
		}
		return $h;
	}

	/**
	 * My domains.
	 *
	 * @param int $cid Client.
	 * @return string
	 */
	function db_dr_view_domains( $cid ) {
		$h = db_dr_account_nav( 'domains' ) . db_dr_flash_html() . '<h2 class="dbdr-h">My domains</h2>';
		$ap = function_exists( 'db_dr_autopay_card_html' ) ? db_dr_autopay_card_html() : '';
		$r = db_dr_client_read( $cid, 'GetClientsDomains', array( 'clientid' => $cid, 'limitstart' => 0, 'limitnum' => 50 ) );
		if ( is_wp_error( $r ) ) {
			return $h . '<p class="dbdr-msg" role="alert">' . esc_html( db_dr_customer_wp_error( $r )->get_error_message() ) . '</p>';
		}
		$list = array_values( array_filter( db_dr_domains( $r ), function ( $d ) use ( $cid ) { return $d['userid'] === $cid; } ) );
		// Unpaid invoices (same short cache): one more tile, so nothing owed is missed.
		$ur     = db_dr_client_read( $cid, 'GetInvoices', array( 'userid' => $cid, 'limitstart' => 0, 'limitnum' => 50, 'orderby' => 'date', 'order' => 'desc', 'status' => 'Unpaid' ) );
		$unpaid = is_wp_error( $ur ) ? 0 : count( array_filter( db_dr_invoices( $ur ), function ( $i ) use ( $cid ) { return $i['userid'] === $cid; } ) );
		$h     .= db_dr_stale_html();
		if ( $unpaid > 0 ) {
			$h .= '<p class="dbdr-msg" role="status">You have ' . (int) $unpaid . ' unpaid ' . ( 1 === $unpaid ? 'invoice' : 'invoices' ) . '. <a href="' . esc_url( db_dr_url( 'invoices', array( 'status' => 'Unpaid' ) ) ) . '">View and pay</a></p>';
		}
		if ( ! $list ) {
			return $h . '<div class="dbdr-empty"><p>You have no domains yet.</p><a class="dbdr-btn" href="' . esc_url( db_dr_url() ) . '">Find a domain</a></div>';
		}
		$pf  = db_dr_portfolio( $list, time() );
		$tile = function ( $n, $label, $tone = '' ) {
			return '<li class="dbpf-tile' . ( '' !== $tone ? ' dbpf-tile--' . $tone : '' ) . '"><b>' . (int) $n . '</b><span>' . esc_html( $label ) . '</span></li>';
		};
		$h .= '<ul class="dbpf-sum" aria-label="Summary">' . $tile( $pf['total'], 1 === $pf['total'] ? 'domain' : 'domains' )
			. $tile( $pf['soon'], 'expiring in 30 days', $pf['soon'] ? 'warn' : '' )
			. $tile( $pf['off'], 'with auto-renew off', $pf['off'] ? 'warn' : '' )
			. ( $pf['expired'] ? $tile( $pf['expired'], 'expired', 'bad' ) : '' ) . '</ul>';
		// Search and filters work in the browser over the rows below (no extra requests).
		$h .= '<div class="dbpf-bar" data-dbpf><label class="screen-reader-text" for="dbpf-q">Search your domains</label><input id="dbpf-q" type="search" placeholder="Search your domains" autocomplete="off" spellcheck="false">'
			. '<div class="dbpf-chips" role="group" aria-label="Show"><button type="button" class="is-on" aria-pressed="true" data-f="all">All</button><button type="button" aria-pressed="false" data-f="soon">Expiring soon</button><button type="button" aria-pressed="false" data-f="off">Auto-renew off</button></div></div>';
		$h .= '<div class="dbdr-table-wrap"><table class="dbdr-table dbpf-table"><thead><tr><th scope="col">Domain</th><th scope="col">Status</th><th scope="col">Expires</th><th scope="col">Auto-renew</th><th scope="col"><span class="screen-reader-text">Actions</span></th></tr></thead><tbody>';
		foreach ( $list as $i => $d ) {
			$row  = $pf['rows'][ $i ];
			$days = db_dr_days_label( $row['days'] );
			$man  = db_dr_url( 'domain', array( 'id' => $d['id'] ) );
			$h   .= '<tr data-name="' . esc_attr( $d['domain'] ) . '" data-soon="' . ( $row['soon'] ? '1' : '0' ) . '" data-off="' . ( $row['off'] ? '1' : '0' ) . '"><th scope="row"><a href="' . esc_url( $man ) . '">' . esc_html( $d['domain'] ) . '</a></th><td><span class="dbdr-pill dbdr-pill--' . esc_attr( sanitize_html_class( strtolower( $d['status'] ) ) ) . '">' . esc_html( db_dr_domain_status_label( $d['status'] ) ) . '</span></td>'
				. '<td>' . esc_html( db_dr_date( $d['expirydate'] ) ) . ( '' !== $days && 'Active' === $d['status'] ? '<small class="dbpf-days' . ( $row['soon'] ? ' is-soon' : '' ) . '">' . esc_html( $days ) . '</small>' : '' ) . '</td>'
				. '<td><span class="dbpf-ar' . ( $d['autorenew'] ? ' is-on' : '' ) . '">' . ( $d['autorenew'] ? 'On' : 'Off' ) . '</span></td>'
				. '<td class="dbpf-act">' . ( $row['soon'] || $row['off'] ? '<a class="dbdr-link" href="' . esc_url( $man . '#dbdr-ren' ) . '">Renew<span class="screen-reader-text"> ' . esc_html( $d['domain'] ) . '</span></a>' : '' )
				. '<a class="dbdr-btn dbdr-btn--sm" href="' . esc_url( $man ) . '">Manage<span class="screen-reader-text"> ' . esc_html( $d['domain'] ) . '</span></a></td></tr>';
		}
		$h .= '</tbody></table><p class="dbpf-none" hidden>No domains match.</p></div>';
		$h .= '<script>(function(){var b=document.querySelector("[data-dbpf]");if(!b){return;}var q=b.querySelector("input"),f="all",rows=[].slice.call(document.querySelectorAll(".dbpf-table tbody tr")),none=document.querySelector(".dbpf-none");'
			. 'function run(){var t=q.value.trim().toLowerCase(),n=0;rows.forEach(function(r){var ok=(!t||r.dataset.name.indexOf(t)>-1)&&(f==="all"||r.dataset[f]==="1");r.hidden=!ok;n+=ok?1:0;});none.hidden=n>0;}'
			. 'q.addEventListener("input",run);[].forEach.call(b.querySelectorAll("[data-f]"),function(c){c.addEventListener("click",function(){f=c.dataset.f;[].forEach.call(b.querySelectorAll("[data-f]"),function(x){x.classList.toggle("is-on",x===c);x.setAttribute("aria-pressed",x===c?"true":"false");});run();});});})();</script>';
		return $h . $ap;
	}

	/**
	 * One domain with every action.
	 *
	 * @param int $cid Client.
	 * @param int $id  Domain.
	 * @return string
	 */
	function db_dr_view_domain( $cid, $id ) {
		global $db_dr_epp_once;
		$h = db_dr_account_nav( 'domains' ) . db_dr_flash_html();
		$d = db_dr_owned_domain( $cid, $id );
		if ( is_wp_error( $d ) ) {
			return $h . '<p class="dbdr-msg" role="alert">' . esc_html( $d->get_error_message() ) . '</p>';
		}
		$active = 'Active' === $d['status'];
		$tabs   = array( 'overview' => 'Overview', 'dns' => 'DNS', 'products' => 'Products', 'settings' => 'Settings' );
		$tab    = isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) && isset( $tabs[ $_GET['tab'] ] ) ? (string) $_GET['tab'] : 'overview'; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		$base   = db_dr_url( 'domain', array( 'id' => $d['id'] ) );
		$url    = add_query_arg( 'tab', $tab, $base );
		$form   = function ( $action, $inner, $extra = '' ) use ( $url, $d ) {
			return '<form method="post" action="' . esc_url( $url ) . '"' . $extra . '>' . db_dr_form_fields( $action ) . '<input type="hidden" name="dbdr_domain_id" value="' . (int) $d['id'] . '">' . $inner . '</form>';
		};

		$h .= '<style>.dbdr-dh{display:flex;flex-wrap:wrap;gap:12px 20px;align-items:center;justify-content:space-between;margin:0 0 6px}.dbdr-dh .dbdr-h{margin:0}'
			. '.dbdr-tabs{display:flex;gap:4px;overflow-x:auto;border-bottom:1px solid #d9dee7;margin:18px 0 22px}.dbdr-tabs a{display:inline-flex;align-items:center;min-height:48px;padding:0 20px;font-weight:700;color:#475569;text-decoration:none;border-bottom:4px solid transparent;white-space:nowrap}'
			. '.dbdr-tabs a[aria-current=page]{color:#0f172a;border-bottom-color:#14b8a6}.dbdr-tabs a:focus-visible{outline:3px solid #9bd14b;outline-offset:-3px}'
			. '.dbdr-ns{list-style:none;margin:0 0 16px;padding:0;border-top:1px solid #d9dee7}.dbdr-ns li{padding:14px 4px;border-bottom:1px solid #d9dee7;font-size:17px}'
			. '.dbdr-bar{display:flex;flex-wrap:wrap;gap:12px 20px;align-items:center;justify-content:space-between;padding:16px 20px;border-radius:12px;background:#f4f6f9;margin:0 0 16px}.dbdr-bar span{font-weight:700}'
			. '.dbdr-more{display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr))}.dbdr-more a{display:flex;flex-direction:column;gap:12px;padding:24px;border:1px solid #d9dee7;border-radius:20px;background:#fff;color:#0f172a;text-decoration:none}'
			. '.dbdr-more b{font-size:20px}.dbdr-more span{color:#475569;line-height:1.5}.dbdr-more em{font-style:normal;font-weight:700;text-decoration:underline;margin-top:auto}.dbdr-more a:focus-visible{outline:3px solid #9bd14b;outline-offset:2px}</style>';
		$h .= '<p class="dbdr-crumb"><a href="' . esc_url( db_dr_url( 'domains' ) ) . '">My domains</a> / ' . esc_html( $d['domain'] ) . '</p>'
			. '<div class="dbdr-dh"><h2 class="dbdr-h">' . esc_html( $d['domain'] ) . '</h2>'
			. ( $active ? '<a class="dbdr-btn" href="' . esc_url( add_query_arg( 'tab', 'products', $base ) ) . '">Use my domain</a>' : '' ) . '</div>'
			. '<p>Domain status: <span class="dbdr-pill dbdr-pill--' . esc_attr( sanitize_html_class( strtolower( $d['status'] ) ) ) . '">' . esc_html( db_dr_domain_status_label( $d['status'] ) ) . '</span></p>';

		if ( ! $active && ! in_array( $d['status'], array( 'Grace' ), true ) ) {
			return $h . '<p class="dbdr-help">Changes are available once the domain is active. Registration usually completes within a few minutes; transfers take 5 to 7 days.</p>';
		}

		// Transfer code shown once, in this response only (on whatever tab the visitor is on).
		if ( is_array( $db_dr_epp_once ) && (int) $db_dr_epp_once['id'] === $d['id'] ) {
			$h .= '<div class="dbdr-epp" role="status">' . ( '' !== $db_dr_epp_once['code']
				? '<p><strong>Transfer code for ' . esc_html( $d['domain'] ) . ':</strong></p><p><code class="dbdr-code">' . esc_html( $db_dr_epp_once['code'] ) . '</code></p><p class="dbdr-help">Copy it now. We do not keep it, and it will not be shown again.</p>'
				: '<p>The transfer code has been sent to the registrant e-mail address.</p>' ) . '</div>';
		}

		if ( $active ) {
			$h .= '<nav class="dbdr-tabs" aria-label="' . esc_attr( $d['domain'] ) . '">';
			foreach ( $tabs as $k => $label ) {
				$h .= '<a href="' . esc_url( add_query_arg( 'tab', $k, $base ) ) . '"' . ( $k === $tab ? ' aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a>';
			}
			$h .= '</nav>';
		} else {
			$tab = 'overview';
		}

		if ( 'overview' === $tab ) {
			$h .= '<dl class="dbdr-facts"><div><dt>Registered</dt><dd>' . esc_html( db_dr_date( $d['regdate'] ) ) . '</dd></div><div><dt>Expires</dt><dd>' . esc_html( db_dr_date( $d['expirydate'] ) ) . '</dd></div>'
				. '<div><dt>Renewal price</dt><dd>' . ( $d['renewal'] > 0 ? esc_html( db_dr_money( $d['renewal'] ) ) . ' / ' . (int) max( 1, $d['regperiod'] ) . ' yr' : '—' ) . '</dd></div></dl>';
			// Renewals are paid against the invoice WHMCS creates before expiry. There is no
			// renewal on demand (supplier architecture, owner answer of 9 Dec 2026).
			$open_inv = in_array( $d['status'], array( 'Active', 'Grace' ), true ) ? db_dr_unpaid_invoices_for( $cid, $d['domain'] ) : array();
			$h .= '<section class="dbdr-card" aria-labelledby="dbdr-ren"><h3 id="dbdr-ren">Renew</h3>';
			if ( $open_inv ) {
				$h .= '<p class="dbdr-help">Your renewal invoice is ready. Pay it before ' . esc_html( db_dr_date( $d['expirydate'] ) ) . ' to keep the domain.</p>';
			} else {
				$h .= '<p class="dbdr-help">We create your renewal invoice before the expiry date (' . esc_html( db_dr_date( $d['expirydate'] ) ) . ') and e-mail you the moment it is ready. You can pay it here then.'
					. ( $d['autorenew'] ? '' : ' Auto-renew is off, so the domain expires on that date unless you pay the invoice.' ) . '</p>';
			}
			$h .= '<div class="dbdr-actions">'
				. ( $open_inv ? $form( 'acct_renew', '<button class="dbdr-btn dbdr-btn--sm">Pay renewal invoice</button>', ' class="dbdr-inline"' ) : '' )
				. ( $active ? $form( 'acct_autorenew', '<input type="hidden" name="on" value="' . ( $d['autorenew'] ? '0' : '1' ) . '"><button class="dbdr-btn dbdr-btn--sm dbdr-btn--ghost">Turn auto-renew ' . ( $d['autorenew'] ? 'off' : 'on' ) . '</button>', ' class="dbdr-inline"' ) : '' )
				. '</div></section>';
			return $h . ( $active ? '' : '<p class="dbdr-help">Renew the domain to manage its settings again.</p>' );
		}

		if ( 'dns' === $tab ) {
			$ns  = db_dr_call( 'DomainGetNameservers', array( 'domainid' => $d['id'] ) );
			$cur = array();
			if ( ! is_wp_error( $ns ) ) {
				for ( $i = 1; $i <= 5; $i++ ) {
					if ( ! empty( $ns[ 'ns' . $i ] ) ) {
						$cur[] = strtolower( (string) $ns[ 'ns' . $i ] );
					}
				}
			}
			$def   = db_dr_settings()['nameservers'];
			$ours  = $def && $cur && ! array_diff( $cur, array_map( 'strtolower', (array) $def ) );
			$h    .= '<section class="dbdr-card" aria-labelledby="dbdr-nsh"><h3 id="dbdr-nsh">Name servers</h3>'
				. '<p class="dbdr-help">Name servers decide where your DNS is hosted and where you add, edit or delete DNS records (A, MX, TXT).</p>'
				. ( is_wp_error( $ns ) ? '<p class="dbdr-msg">We could not read the name servers right now.</p>' : '<div class="dbdr-bar"><span>' . ( $ours ? 'Using Domain Brothers name servers' : 'Using custom name servers' ) . '</span></div><h4>Name servers</h4><ul class="dbdr-ns">' . implode( '', array_map( function ( $n ) { return '<li>' . esc_html( $n ) . '</li>'; }, $cur ) ) . '</ul>' )
				. '<details class="dbdr-det"><summary class="dbdr-btn dbdr-btn--sm">Change name servers</summary>'
				. $form( 'acct_ns', '<p class="dbdr-field"><label for="dbdr-nsf">Name servers, one per line (2 to 5)</label><textarea id="dbdr-nsf" name="ns" rows="4">' . esc_textarea( implode( "\n", $cur ) ) . '</textarea></p><div class="dbdr-actions"><button class="dbdr-btn dbdr-btn--sm">Save name servers</button>' . ( $def ? '<button class="dbdr-link" name="use_default" value="1">Use Domain Brothers name servers</button>' : '' ) . '</div>' )
				. '</details><p class="dbdr-help">Changes can take up to 48 hours to spread.</p></section>';
			$h    .= '<section class="dbdr-card" aria-labelledby="dbdr-rec"><h3 id="dbdr-rec">DNS records</h3><p>Your domain is registered with us, and its DNS is managed where its name servers point'
				. ( $cur ? ': <strong>' . esc_html( implode( ', ', $cur ) ) . '</strong>' : '' ) . '. To change DNS records there, sign in to that provider. To manage DNS records elsewhere, change the name servers above.</p></section>';
			return $h;
		}

		if ( 'products' === $tab ) {
			$name  = esc_html( $d['domain'] );
			$items = array();
			if ( function_exists( 'db_hc_visible' ) && db_hc_visible() && function_exists( 'db_hc_url' ) ) {
				$items[] = array( 'SSL certificate', 'Build trust by adding an SSL certificate to ' . $name . '.', 'Get started', db_hc_url( 'ssl-certificates' ) );
			}
			$items[] = array( 'Connect domain', 'Point ' . $name . ' to an existing website by changing its name servers.', 'Connect domain', add_query_arg( 'tab', 'dns', $base ) );
			$items[] = array( 'Digital marketing', 'Get discovered online with search, ads and content.', 'Start marketing', home_url( '/digital-marketing-services/' ) );
			$h .= '<h3>More ways to grow</h3><div class="dbdr-more">';
			foreach ( $items as $it ) {
				$h .= '<a href="' . esc_url( $it[3] ) . '"><b>' . esc_html( $it[0] ) . '</b><span>' . wp_kses( $it[1], array() ) . '</span><em>' . esc_html( $it[2] ) . ' &rarr;</em></a>';
			}
			return $h . '</div>';
		}

		// Settings: contact details, transfer lock and transfer code.
		$wi = db_dr_call( 'DomainGetWhoisInfo', array( 'domainid' => $d['id'] ) );
		$h .= '<section class="dbdr-card" aria-labelledby="dbdr-ch"><h3 id="dbdr-ch">Contact details</h3>';
		if ( is_wp_error( $wi ) || ! db_dr_contact_groups( $wi ) ) {
			$h .= '<p class="dbdr-msg">We could not read the contact details right now.</p>';
		} else {
			$inner = '';
			foreach ( db_dr_contact_groups( $wi ) as $g => $fields ) {
				$inner .= '<fieldset class="dbdr-fs"><legend>' . esc_html( 'Admin' === $g ? 'Administrative' : ( 'Tech' === $g ? 'Technical' : $g ) ) . ' contact</legend><div class="dbdr-grid">';
				foreach ( $fields as $k => $v ) {
					$fid    = 'dbdr-c-' . md5( $g . $k );
					$inner .= '<p class="dbdr-field"><label for="' . esc_attr( $fid ) . '">' . esc_html( str_replace( '_', ' ', $k ) ) . '</label><input id="' . esc_attr( $fid ) . '" name="c[' . esc_attr( $g ) . '][' . esc_attr( $k ) . ']" value="' . esc_attr( $v ) . '" maxlength="200"></p>';
				}
				$inner .= '</div></fieldset>';
			}
			$inner .= '<label class="dbdr-check"><input type="checkbox" name="ack_lock" value="1"> <span>I understand that changing the registrant name, organisation or e-mail can lock the domain against transfers for 60 days.</span></label><button class="dbdr-btn dbdr-btn--sm">Save contact details</button>';
			$h     .= $form( 'acct_contacts', $inner );
		}
		$h .= '</section>';

		$lk     = db_dr_call( 'DomainGetLockingStatus', array( 'domainid' => $d['id'] ) );
		$locked = ! is_wp_error( $lk ) && in_array( strtolower( (string) ( $lk['lockstatus'] ?? '' ) ), array( 'locked', '1' ), true );
		$h     .= '<section class="dbdr-card" aria-labelledby="dbdr-lh"><h3 id="dbdr-lh">Transfer</h3>'
			. ( is_wp_error( $lk ) ? '<p class="dbdr-msg">We could not read the transfer lock right now.</p>' : '<div class="dbdr-bar"><span>Domain lock: ' . ( $locked ? 'On' : 'Off' ) . '</span></div><p>' . ( $locked ? 'The lock stops anyone moving the domain away.' : 'The domain can be transferred away. Turn the lock back on when you are not transferring.' ) . '</p>'
			. $form( 'acct_lock', '<input type="hidden" name="lock" value="' . ( $locked ? '0' : '1' ) . '">' . ( $locked ? '<label class="dbdr-check"><input type="checkbox" name="confirm" value="1" required> <span>Yes, unlock ' . esc_html( $d['domain'] ) . ' so it can be transferred.</span></label>' : '' ) . '<button class="dbdr-btn dbdr-btn--sm dbdr-btn--ghost">' . ( $locked ? 'Unlock' : 'Lock' ) . ' the domain</button>' ) );
		$block  = db_dr_epp_block_reason( $d, time(), false );
		if ( '' !== $block ) {
			$h .= '<p class="dbdr-help">Transfer code: ' . esc_html( $block ) . '</p>';
		} else {
			$h .= '<h4>Transfer to another registrar</h4><p class="dbdr-help">For your security we e-mail you a 6-digit code first.</p><div class="dbdr-actions">'
				. $form( 'acct_epp_code', '<button class="dbdr-btn dbdr-btn--sm dbdr-btn--ghost">E-mail me a code</button>', ' class="dbdr-inline"' )
				. $form( 'acct_epp', '<label for="dbdr-ec">Code</label> <input id="dbdr-ec" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required class="dbdr-codein"> <button class="dbdr-btn dbdr-btn--sm">Show transfer code</button>', ' class="dbdr-inline"' )
				. '</div>';
		}
		return $h . '</section>';
	}

	/**
	 * Invoices.
	 *
	 * @param int $cid Client.
	 * @return string
	 */
	function db_dr_view_invoices( $cid ) {
		$h   = db_dr_account_nav( 'invoices' ) . db_dr_flash_html() . '<h2 class="dbdr-h">Invoices</h2>';
		$tab = isset( $_GET['status'] ) && in_array( $_GET['status'], array( 'Unpaid', 'Paid' ), true ) ? (string) $_GET['status'] : ''; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		$h  .= '<p class="dbdr-filter">';
		foreach ( array( '' => 'All', 'Unpaid' => 'Unpaid', 'Paid' => 'Paid' ) as $k => $label ) {
			$h .= '<a href="' . esc_url( db_dr_url( 'invoices', '' !== $k ? array( 'status' => $k ) : array() ) ) . '"' . ( $k === $tab ? ' aria-current="page" class="is-on"' : '' ) . '>' . esc_html( $label ) . '</a> ';
		}
		$h   .= '</p>';
		$args = array( 'userid' => $cid, 'limitstart' => 0, 'limitnum' => 50, 'orderby' => 'date', 'order' => 'desc' );
		if ( '' !== $tab ) {
			$args['status'] = $tab;
		}
		$r = db_dr_client_read( $cid, 'GetInvoices', $args );
		if ( is_wp_error( $r ) ) {
			return $h . '<p class="dbdr-msg" role="alert">' . esc_html( db_dr_customer_wp_error( $r )->get_error_message() ) . '</p>';
		}
		$h   .= db_dr_stale_html();
		$cd   = db_dr_client_read( $cid, 'GetClientsDetails', array( 'clientid' => $cid, 'stats' => false ) );
		if ( ! is_wp_error( $cd ) ) {
			$credit = round( (float) ( $cd['credit'] ?? ( $cd['client']['credit'] ?? 0 ) ), 2 );
			if ( $credit > 0 ) {
				$h .= '<p class="dbdr-msg" role="status">Account credit: <strong>' . esc_html( db_dr_money( $credit ) ) . '</strong>. It is applied to your next invoice.</p>';
			}
		}
		$list = array_values( array_filter( db_dr_invoices( $r ), function ( $i ) use ( $cid ) { return $i['userid'] === $cid; } ) );
		if ( ! $list ) {
			return $h . '<p>No invoices.</p>';
		}
		$h .= '<div class="dbdr-table-wrap"><table class="dbdr-table"><thead><tr><th scope="col">Invoice</th><th scope="col">Date</th><th scope="col">Due</th><th scope="col">Total</th><th scope="col">Status</th><th scope="col"><span class="screen-reader-text">Actions</span></th></tr></thead><tbody>';
		foreach ( $list as $i ) {
			$h .= '<tr><th scope="row">#' . (int) $i['id'] . '</th><td>' . esc_html( db_dr_date( $i['date'] ) ) . '</td><td>' . esc_html( db_dr_date( $i['duedate'] ) ) . '</td><td>' . esc_html( db_dr_money( $i['total'] ) ) . '</td>'
				. '<td><span class="dbdr-pill dbdr-pill--' . esc_attr( sanitize_html_class( strtolower( $i['status'] ) ) ) . '">' . esc_html( $i['status'] ) . '</span></td>'
				. '<td><a class="dbdr-link" href="' . esc_url( db_dr_url( 'invoice', array( 'id' => $i['id'] ) ) ) . '">' . ( 'Unpaid' === $i['status'] ? 'View and pay' : 'View' ) . '<span class="screen-reader-text"> invoice ' . (int) $i['id'] . '</span></a></td></tr>';
		}
		return $h . '</tbody></table></div>';
	}

	/**
	 * One invoice.
	 *
	 * @param int $cid Client.
	 * @param int $id  Invoice.
	 * @return string
	 */
	function db_dr_view_invoice( $cid, $id ) {
		$h   = db_dr_account_nav( 'invoices' ) . db_dr_flash_html();
		$inv = db_dr_owned_invoice( $id, $cid );
		if ( is_wp_error( $inv ) ) {
			return $h . '<p class="dbdr-msg" role="alert">' . esc_html( $inv->get_error_message() ) . '</p>';
		}
		$s  = db_dr_settings();
		$h .= '<p class="dbdr-crumb"><a href="' . esc_url( db_dr_url( 'invoices' ) ) . '">Invoices</a> / #' . (int) $inv['id'] . '</p>'
			. '<article class="dbdr-invoice"><header class="dbdr-inv-head"><div><h2 class="dbdr-h">Invoice #' . (int) $inv['id'] . '</h2><span class="dbdr-pill dbdr-pill--' . esc_attr( sanitize_html_class( strtolower( $inv['status'] ) ) ) . '">' . esc_html( $inv['status'] ) . '</span></div>'
			. '<address class="dbdr-seller"><strong>' . esc_html( $s['invoice_name'] ) . '</strong><br>' . nl2br( esc_html( $s['invoice_address'] ) ) . ( '' !== $s['invoice_tax_id'] ? '<br>Tax ID: ' . esc_html( $s['invoice_tax_id'] ) : '' ) . '</address></header>'
			. '<table class="dbdr-table"><thead><tr><th scope="col">Description</th><th scope="col" class="num">Amount</th></tr></thead><tbody>';
		foreach ( $inv['items'] as $it ) {
			$h .= '<tr><td>' . esc_html( db_dr_invoice_line_label( $it['description'] ) ) . '</td><td class="num">' . esc_html( db_dr_money( $it['amount'] ) ) . '</td></tr>';
		}
		$h .= '</tbody><tfoot><tr><th scope="row">Subtotal</th><td class="num">' . esc_html( db_dr_money( $inv['subtotal'] ) ) . '</td></tr>'
			. ( $inv['tax'] > 0 ? '<tr><th scope="row">Tax</th><td class="num">' . esc_html( db_dr_money( $inv['tax'] ) ) . '</td></tr>' : '' )
			. '<tr><th scope="row">Total (USD)</th><td class="num"><strong>' . esc_html( db_dr_money( $inv['total'] ) ) . '</strong></td></tr>'
			. ( 'Unpaid' === $inv['status'] ? '<tr><th scope="row">Balance due</th><td class="num"><strong>' . esc_html( db_dr_money( $inv['balance'] ) ) . '</strong></td></tr>' : '' )
			. '</tfoot></table></article>';
		if ( 'Unpaid' === $inv['status'] && $inv['balance'] > 0 ) {
			$h .= '<form method="post" action="' . esc_url( db_dr_url( 'invoice', array( 'id' => $inv['id'] ) ) ) . '">' . db_dr_form_fields( 'acct_pay' ) . '<input type="hidden" name="invoice_id" value="' . (int) $inv['id'] . '"><button class="dbdr-btn">Pay ' . esc_html( db_dr_money( $inv['balance'] ) ) . '</button></form>';
		}
		return $h . '<p class="dbdr-help"><button type="button" class="dbdr-link" onclick="window.print()">Print or save as PDF</button></p>';
	}
}

/* ---------------------------------------------------------- Account actions */

add_action(
	'template_redirect',
	function () {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['dbdr_action'] ) || ! is_singular() ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
			return;
		}
		$action = sanitize_key( wp_unslash( $_POST['dbdr_action'] ) );
		if ( 0 !== strpos( $action, 'acct_' ) ) {
			return;
		}
		$post = get_post();
		if ( ! $post || ! has_shortcode( (string) $post->post_content, 'db_domain_register' ) ) {
			return;
		}
		if ( ! isset( $_POST['_dbdr'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_dbdr'] ) ), 'dbdr' ) || ( function_exists( 'db_wl_same_origin' ) && ! db_wl_same_origin() ) ) {
			db_dr_flash( 'That form expired. Please try again.' );
			wp_safe_redirect( db_dr_url( 'domains' ), 303 );
			exit;
		}
		db_dr_client_bump( db_dr_my_client_id() ); // any change: the next page reads fresh lists
		nocache_headers();
		$email = db_dr_customer_email();
		$cid   = db_dr_my_client_id();
		if ( '' === $email || $cid < 1 ) {
			wp_safe_redirect( db_dr_url( 'domains' ), 303 );
			exit;
		}
		$in = wp_unslash( $_POST ); // Validated per field below.

		if ( 'acct_pay' === $action ) {
			$iid = isset( $in['invoice_id'] ) ? absint( $in['invoice_id'] ) : 0;
			$inv = db_dr_owned_invoice( $iid, $cid );
			if ( is_wp_error( $inv ) || 'Unpaid' !== $inv['status'] ) {
				db_dr_flash( is_wp_error( $inv ) ? $inv->get_error_message() : 'This invoice is not open for payment.' );
				wp_safe_redirect( db_dr_url( 'invoices' ), 303 );
				exit;
			}
			wp_safe_redirect( db_dr_url( 'pay', array( 'checkout' => db_dr_invoice_checkout( $email, $cid, $iid, 'Invoice ' . $iid ) ) ), 303 );
			exit;
		}

		if ( 'stepup_send' === $action && function_exists( 'db_wl_send_code' ) ) {
			if ( db_wl_send_code( $email ) ) {
				db_dr_flash( 'We sent a 6-digit code to your e-mail.', 'ok' );
			} else {
				db_dr_flash( 'Too many codes were requested. Please try again later.' );
			}
			wp_safe_redirect( db_dr_url( 'account' ), 303 );
			exit;
		}
		if ( 'stepup_check' === $action && function_exists( 'db_wl_check_code' ) && function_exists( 'db_acct_stepup_grant' ) ) {
			$code = isset( $in['code'] ) && is_string( $in['code'] ) ? $in['code'] : '';
			if ( db_wl_check_code( $email, $code ) ) {
				db_acct_stepup_grant();
				db_acct_audit( $email, 'stepup' );
				db_dr_flash( 'Confirmed. You can change your details now.', 'ok' );
			} else {
				db_dr_flash( 'That code did not work. Check it, or ask for a new one.' );
			}
			wp_safe_redirect( db_dr_url( 'account' ), 303 );
			exit;
		}
		if ( 'acct_email_start' === $action && function_exists( 'db_ace_start' ) ) {
			if ( function_exists( 'db_acct_stepup_ok' ) && ! db_acct_stepup_ok() ) {
				db_dr_flash( 'Confirm it is you with a code before changing your e-mail.' );
			} else {
				$err = db_ace_start( $email, isset( $in['new_email'] ) && is_string( $in['new_email'] ) ? sanitize_email( $in['new_email'] ) : '' );
				'' === $err ? db_dr_flash( 'We sent a code to the new address. Enter it below.', 'ok' ) : db_dr_flash( $err );
			}
			wp_safe_redirect( db_dr_url( 'account' ), 303 );
			exit;
		}
		if ( 'acct_email_confirm' === $action && function_exists( 'db_ace_confirm' ) ) {
			if ( function_exists( 'db_acct_stepup_ok' ) && ! db_acct_stepup_ok() ) {
				db_dr_flash( 'Confirm it is you with a code before changing your e-mail.' );
			} else {
				list( $okc, $msgc ) = db_ace_confirm( $email, $cid, isset( $in['code'] ) && is_string( $in['code'] ) ? $in['code'] : '' );
				$okc ? db_dr_flash( $msgc, 'ok' ) : db_dr_flash( $msgc );
			}
			wp_safe_redirect( db_dr_url( 'account' ), 303 );
			exit;
		}
		if ( 'acct_signout_all' === $action && function_exists( 'db_wl_end_all_sessions' ) ) {
			if ( function_exists( 'db_acct_audit' ) ) {
				db_acct_audit( $email, 'signout_all' );
			}
			db_wl_end_all_sessions( $email );
			wp_safe_redirect( home_url( '/my-wishlist/?auth=signin' ), 303 );
			exit;
		}
		if ( 'acct_details' === $action ) {
			if ( function_exists( 'db_acct_stepup_ok' ) && ! db_acct_stepup_ok() ) {
				db_dr_flash( 'Confirm it is you with a code before changing your details.' );
				wp_safe_redirect( db_dr_url( 'account' ), 303 );
				exit;
			}
			// The sign-in e-mail stays as it is: it links this account to its client.
			list( $f, $err ) = db_dr_client_fields( array_merge( $in, array( 'email' => $email ) ) );
			if ( $err ) {
				db_dr_flash( implode( ' ', $err ) );
				wp_safe_redirect( db_dr_url( 'account' ), 303 );
				exit;
			}
			$r = db_dr_call( 'UpdateClient', db_dr_update_client_params( $cid, $f ) );
			if ( is_wp_error( $r ) ) {
				db_dr_flash( db_dr_customer_wp_error( $r )->get_error_message() );
			} else {
				db_dr_flash( 'Your account details are saved.', 'ok' );
				if ( function_exists( 'db_acct_audit' ) ) {
					db_acct_audit( $email, 'details' );
					db_acct_notify_change( $email );
				}
			}
			wp_safe_redirect( db_dr_url( 'account' ), 303 );
			exit;
		}

		$did  = isset( $in['dbdr_domain_id'] ) ? absint( $in['dbdr_domain_id'] ) : 0;
		$back = db_dr_url( 'domain', array( 'id' => $did ) );
		if ( isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) && in_array( $_GET['tab'], array( 'overview', 'dns', 'products', 'settings' ), true ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$back = add_query_arg( 'tab', (string) $_GET['tab'], $back ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		}
		if ( db_dr_client_on_hold( $cid ) ) {
			db_dr_flash( db_dr_client_hold_text() );
			wp_safe_redirect( $back, 303 );
			exit;
		}
		$d    = db_dr_owned_domain( $cid, $did );
		if ( is_wp_error( $d ) ) {
			db_dr_flash( $d->get_error_message() );
			wp_safe_redirect( db_dr_url( 'domains' ), 303 );
			exit;
		}
		$ok = function ( $msg ) use ( $back ) {
			db_dr_flash( $msg, 'ok' );
			wp_safe_redirect( $back, 303 );
			exit;
		};
		$fail = function ( $msg ) use ( $back ) {
			db_dr_flash( $msg );
			wp_safe_redirect( $back, 303 );
			exit;
		};
		$res = function ( $r, $msg ) use ( $ok, $fail ) {
			if ( is_wp_error( $r ) ) {
				$fail( db_dr_customer_wp_error( $r, true )->get_error_message() );
			}
			$ok( $msg );
		};

		if ( 'acct_renew' === $action ) {
			if ( ! in_array( $d['status'], array( 'Active', 'Grace' ), true ) ) {
				$fail( 'This domain cannot be renewed online. Please contact Domain Brothers support.' );
			}
			// A renewal invoice may already exist (WHMCS creates them before expiry): pay that one.
			$open = db_dr_unpaid_invoices_for( $cid, $d['domain'] );
			if ( $open ) {
				wp_safe_redirect( db_dr_url( 'pay', array( 'checkout' => db_dr_invoice_checkout( $email, $cid, $open[0], 'Renewal ' . $d['domain'] ) ) ), 303 );
				exit;
			}
			// No renewal invoice yet: we never create one (WHMCS does, before expiry).
			$fail( 'Your renewal invoice is not ready yet. We create it before the expiry date and e-mail you as soon as it is ready.' );
		}

		if ( 'Active' !== $d['status'] ) {
			$fail( 'Changes are available once the domain is active.' );
		}

		switch ( $action ) {
			case 'acct_autorenew':
				$on = ! empty( $in['on'] );
				$res( db_dr_call( 'UpdateClientDomain', array( 'domainid' => $d['id'], 'donotrenew' => $on ? 0 : 1 ) ), 'Auto-renew is now ' . ( $on ? 'on' : 'off' ) . '.' );
				break;

			case 'acct_ns':
				if ( ! empty( $in['use_default'] ) ) {
					$ns = db_dr_settings()['nameservers'];
				} else {
					list( $ns, $err ) = db_dr_parse_nameservers( isset( $in['ns'] ) && is_string( $in['ns'] ) ? $in['ns'] : '' );
					if ( '' !== $err || count( $ns ) < 2 ) {
						$fail( '' !== $err ? $err : 'Enter at least two name servers.' );
					}
				}
				$p = array( 'domainid' => $d['id'] );
				foreach ( array_values( $ns ) as $i => $hn ) {
					$p[ 'ns' . ( $i + 1 ) ] = $hn;
				}
				$res( db_dr_call( 'DomainUpdateNameservers', $p ), 'Name servers saved. Changes can take up to 48 hours to spread.' );
				break;

			case 'acct_lock':
				$lock = ! empty( $in['lock'] );
				if ( ! $lock && empty( $in['confirm'] ) ) {
					$fail( 'Tick the box to confirm the unlock.' );
				}
				$res( db_dr_call( 'DomainUpdateLockingStatus', array( 'domainid' => $d['id'], 'lockstatus' => $lock ? 1 : 0 ) ), 'Transfer lock is now ' . ( $lock ? 'on' : 'off' ) . '.' );
				break;

			case 'acct_contacts':
				$wi = db_dr_call( 'DomainGetWhoisInfo', array( 'domainid' => $d['id'] ) );
				if ( is_wp_error( $wi ) ) {
					$fail( db_dr_customer_wp_error( $wi, true )->get_error_message() );
				}
				$before = db_dr_contact_groups( $wi );
				$sent   = isset( $in['c'] ) && is_array( $in['c'] ) ? $in['c'] : array();
				$groups = array();
				foreach ( $before as $g => $fields ) {
					foreach ( $fields as $k => $v ) {
						// Only the registrar's own fields, all of them (guide 11.2).
						$groups[ $g ][ $k ] = isset( $sent[ $g ][ $k ] ) && is_string( $sent[ $g ][ $k ] ) ? $sent[ $g ][ $k ] : $v;
					}
				}
				if ( isset( $groups['Registrant'] ) && db_dr_contact_change_locks( $before['Registrant'] ?? array(), $groups['Registrant'] ) && empty( $in['ack_lock'] ) ) {
					$fail( 'This change can lock the domain against transfers for 60 days. Tick the box to confirm.' );
				}
				$res( db_dr_call( 'DomainUpdateWhoisInfo', array( 'domainid' => $d['id'], 'xml' => db_dr_contacts_xml( $groups ) ) ), 'Contact details saved.' );
				break;

			case 'acct_epp_code':
				if ( '' !== db_dr_epp_block_reason( $d, time(), false ) ) {
					$fail( db_dr_epp_block_reason( $d, time(), false ) );
				}
				if ( ! function_exists( 'db_wl_send_code' ) || ! db_wl_send_code( $email ) ) {
					$fail( 'We could not send a code right now. Please wait a few minutes and try again.' );
				}
				$ok( 'We e-mailed a 6-digit code to ' . $email . '. Enter it below.' );
				break;

			case 'acct_epp':
				$code = isset( $in['code'] ) && is_string( $in['code'] ) ? $in['code'] : '';
				if ( ! function_exists( 'db_wl_check_code' ) || ! db_wl_check_code( $email, $code ) ) {
					$fail( 'That code did not work. Ask for a new one.' );
				}
				$why = db_dr_epp_block_reason( $d, time(), (bool) db_dr_unpaid_invoices_for( $cid, $d['domain'] ) );
				if ( '' !== $why ) {
					$fail( $why );
				}
				$r = db_dr_call( 'DomainRequestEPP', array( 'domainid' => $d['id'] ) );
				if ( is_wp_error( $r ) ) {
					$fail( db_dr_customer_wp_error( $r, true )->get_error_message() );
				}
				// Shown once in this same response; never stored, logged or redirected with.
				global $db_dr_epp_once;
				$db_dr_epp_once = array(
					'id'   => $d['id'],
					'code' => isset( $r['eppcode'] ) ? html_entity_decode( (string) $r['eppcode'], ENT_QUOTES, 'UTF-8' ) : '',
				);
				error_log( 'db-domainreg: transfer code requested for domain ' . (int) $d['id'] . ' by its owner' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				$_GET['view'] = 'domain';
				$_GET['id']   = (string) $d['id'];
				return; // Let WordPress render the page with the code in it.
		}
	},
	6
);

/* ------------------------------------------------------------- Styles */

add_action(
	'wp_head',
	function () {
		if ( ! is_singular() ) {
			return;
		}
		$post = get_post();
		if ( ! $post || ! has_shortcode( (string) $post->post_content, 'db_domain_register' ) ) {
			return;
		}
		echo '<style id="dbdr-account-css">'
			. '.dbdr-tabs{display:flex;flex-wrap:wrap;gap:4px 18px;margin:0 0 20px;border-bottom:1px solid #e3e6ea}'
			. '.dbdr-tabs a{padding:10px 2px;text-decoration:none;color:#444;border-bottom:3px solid transparent;font-weight:600}.dbdr-tabs a.is-on{color:#0b1f3a;border-color:#9bd14b}'
			. '.dbdr-table-wrap{overflow-x:auto}.dbdr-table{width:100%;border-collapse:collapse;font-size:15px}'
			. '.dbdr-table th,.dbdr-table td{padding:12px 10px;border-bottom:1px solid #e3e6ea;text-align:left;vertical-align:middle}.dbdr-table thead th{font-size:13px;color:#555;font-weight:600}'
			. '.dbdr-table .num{text-align:right;font-variant-numeric:tabular-nums}.dbdr-table tbody th{font-weight:700}'
			. '.dbdr-pill{display:inline-block;padding:2px 10px;border-radius:999px;font-size:13px;font-weight:600;background:#eef1f4;color:#344054}'
			. '.dbdr-pill--active,.dbdr-pill--paid{background:#ecfdf3;color:#067647}.dbdr-pill--grace,.dbdr-pill--unpaid{background:#fff7e6;color:#8a5300}'
			. '.dbdr-pill--redemption,.dbdr-pill--expired,.dbdr-pill--fraud,.dbdr-pill--cancelled{background:#fef3f2;color:#b42318}'
			. '.dbdr-soon{font-size:12px;font-weight:700;color:#b54708}.dbdr-btn--sm{min-height:38px;padding:0 14px;font-size:14px}'
			. '.dbdr-crumb{font-size:14px;margin:0 0 6px}.dbdr-facts{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin:0 0 20px}'
			. '.dbdr-facts div{border:1px solid #e3e6ea;border-radius:10px;padding:12px}.dbdr-facts dt{font-size:13px;color:#555}.dbdr-facts dd{margin:4px 0 0;font-weight:700}'
			. '.dbdr-card{border:1px solid #e3e6ea;border-radius:12px;padding:18px;margin:0 0 16px;background:#fff}.dbdr-card h3{margin:0 0 8px;font-size:18px}.dbdr-card h4{margin:16px 0 4px}'
			. '.dbdr-actions{display:flex;flex-wrap:wrap;gap:10px 16px;align-items:center}.dbdr-inline{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin:0}'
			. '.dbdr-inline select,.dbdr-codein{min-height:38px;border:1px solid #c9ced6;border-radius:8px;padding:0 8px}.dbdr-codein{width:110px;letter-spacing:.2em}'
			. '.dbdr-epp{border:2px solid #9bd14b;background:#f7fdf0;border-radius:12px;padding:16px;margin:0 0 16px}.dbdr-code{font-size:20px;padding:6px 10px;background:#fff;border-radius:6px;word-break:break-all;user-select:all}'
			. '.dbdr-filter a{margin-right:12px;font-weight:600}.dbdr-filter a.is-on{text-decoration:none;color:#0b1f3a}'
			. '.dbdr-inv-head{display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;margin:0 0 16px}.dbdr-seller{font-style:normal;font-size:14px;text-align:right}'
			. '@media print{.dbdr-tabs,.dbdr-crumb,.dbdr-preview,header,footer,nav,form,.dbdr-help{display:none!important}}'
			. '</style>';
	},
	32
);

/* ------------------------------------------------- Admin: customer links */

if ( ! function_exists( 'db_dr_admin_clients_section' ) ) {
	/**
	 * Tools > Domain registration: the customers linked to WHMCS, how the link went, and whether
	 * WHMCS has them on hold. E-mail addresses are shown to administrators only.
	 */
	function db_dr_admin_clients_section() {
		global $wpdb;
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$t      = $wpdb->prefix . 'db_dr_clients';
		$filter = isset( $_GET['dbdr_clients'] ) && in_array( $_GET['dbdr_clients'], array( 'problem' ), true ) ? 'problem' : ''; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		$where  = 'problem' === $filter ? "WHERE status NOT IN ('ok','new') OR last_error <> ''" : '';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = (array) $wpdb->get_results( "SELECT email, client_id, status, last_error, autopay, updated_at FROM {$t} {$where} ORDER BY updated_at DESC LIMIT 100", ARRAY_A );
		$base = admin_url( 'tools.php?page=db-domainreg' );
		echo '<h2 id="dbdr-clients">Customers linked to WHMCS</h2><p style="max-width:860px">A customer is linked at their first order. WHMCS status is checked at every sign-in and at most every 15 minutes after that; a customer who is Inactive or Closed in WHMCS sees "on hold" and cannot order or change anything. Lists in the account are cached for 5 minutes and cleared by any change, payment or WHMCS event.</p>';
		echo '<p><a href="' . esc_url( $base . '#dbdr-clients' ) . '"' . ( '' === $filter ? ' style="font-weight:600"' : '' ) . '>Latest 100</a> | <a href="' . esc_url( add_query_arg( 'dbdr_clients', 'problem', $base ) . '#dbdr-clients' ) . '"' . ( 'problem' === $filter ? ' style="font-weight:600"' : '' ) . '>Needs attention</a></p>';
		if ( ! $rows ) {
			echo '<p>' . ( 'problem' === $filter ? 'Nothing needs attention.' : 'No customers are linked yet.' ) . '</p>';
			return;
		}
		echo '<table class="widefat striped" style="max-width:1100px"><thead><tr><th>E-mail</th><th>WHMCS client</th><th>Link</th><th>WHMCS status</th><th>Auto-pay</th><th>Last error</th><th>Updated (UTC)</th><th></th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			$cid  = (int) $r['client_id'];
			$last = $cid > 0 ? get_transient( 'db_dr_holdlast_' . $cid ) : false;
			$st   = 'hold' === $last ? 'On hold' : ( 'active' === $last ? 'Active' : 'Not checked yet' );
			echo '<tr><td>' . esc_html( $r['email'] ) . '</td><td>' . ( $cid > 0 ? '#' . (int) $cid : '—' ) . '</td><td>' . esc_html( $r['status'] ) . '</td><td>' . esc_html( $st ) . '</td><td>' . ( (int) $r['autopay'] ? 'On' : 'Off' ) . '</td><td>' . esc_html( $r['last_error'] ) . '</td><td>' . esc_html( $r['updated_at'] ) . '</td><td>';
			if ( $cid > 0 ) {
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:0"><input type="hidden" name="action" value="db_dr_client_recheck"><input type="hidden" name="client_id" value="' . (int) $cid . '">';
				wp_nonce_field( 'db_dr_client_recheck' );
				echo '<button class="button button-small">Check now</button></form>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	}

	add_action(
		'admin_post_db_dr_client_recheck',
		function () {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( 'Not allowed.', 403 );
			}
			check_admin_referer( 'db_dr_client_recheck' );
			$cid = isset( $_POST['client_id'] ) ? absint( $_POST['client_id'] ) : 0;
			if ( $cid > 0 ) {
				db_dr_hold_refresh( $cid );
				db_dr_client_on_hold( $cid ); // asks WHMCS now and records the answer
			}
			wp_safe_redirect( admin_url( 'tools.php?page=db-domainreg#dbdr-clients' ) );
			exit;
		}
	);
}

/* ------------------------------------------------ Daily summary for the team */

if ( ! function_exists( 'db_dr_daily_summary' ) ) {
	/**
	 * Once a day, one e-mail listing what needs a person: orders and payments marked
	 * needs_review, and customer links with an error. Nothing is sent when all counts are zero.
	 * Counts only, no personal data.
	 */
	function db_dr_daily_summary() {
		global $wpdb;
		if ( ! db_dr_is_on() || false !== get_transient( 'db_dr_daily_summary_sent' ) ) {
			return;
		}
		set_transient( 'db_dr_daily_summary_sent', 1, 23 * HOUR_IN_SECONDS );
		$p = $wpdb->prefix;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$orders   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$p}db_dr_checkouts WHERE status = 'needs_review'" );
		$payments = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$p}db_dr_payments WHERE status = 'needs_review'" );
		$links    = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$p}db_dr_clients WHERE status NOT IN ('ok','new') OR last_error <> ''" );
		// phpcs:enable
		if ( $orders + $payments + $links < 1 ) {
			return;
		}
		$s  = db_dr_settings();
		$to = is_email( $s['notice_email'] ) ? $s['notice_email'] : get_option( 'admin_email' );
		wp_mail(
			$to,
			'[Domain Brothers] Domain registration: daily summary',
			"Needs a person today:\n\nOrders to review: {$orders}\nPayments to review: {$payments}\nCustomer links with a problem: {$links}\n\n" . admin_url( 'tools.php?page=db-domainreg' )
		);
	}
	add_action( 'db_dr_hourly', 'db_dr_daily_summary', 60 );
}
