<?php
/**
 * Domain registration: customer support tickets, kept in step with WHMCS
 * (supplier architecture of 9 Dec 2026, section 13). Loaded by db-domainreg-block.php.
 *
 * WHMCS holds the tickets the support team works from. This site shows them in the customer's
 * account under "Support", and the customer can open a ticket, reply and close it there:
 *
 *   customer -> WHMCS   OpenTicket, AddTicketReply, UpdateTicket (each sent once, never repeated)
 *   WHMCS -> customer   a signed event (ticket.created, ticket.reply.admin, ticket.status_changed)
 *                       and a poll every 5 minutes; each new staff reply is e-mailed once, keyed by
 *                       its reply ID. WHMCS sends the customer nothing: every e-mail is ours.
 *
 * Off until at least one support department is set in Tools > Domain registration
 * (departments are mapped by us; only mapped ones are offered). Internal notes are never read.
 * Not built yet: attachments (the next step once the staging WHMCS can confirm GetTicketAttachment).
 *
 * If WHMCS cannot take a new ticket, the message is not lost: it is saved in Tools > Form entries and
 * e-mailed to the team, and the customer is told it was received.
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'db_dr_tickets_depts' ) ) {
	/**
	 * Departments offered to customers.
	 *
	 * @return array<string,array{id:int,label:string}>
	 */
	function db_dr_tickets_depts() {
		$s = db_dr_settings();
		return db_dr_parse_depts( isset( $s['ticket_depts'] ) ? $s['ticket_depts'] : '' );
	}

	/** Whether the Support tab exists (a department is set and WHMCS is configured). */
	function db_dr_tickets_enabled() {
		$s = db_dr_settings();
		return (bool) db_dr_tickets_depts() && '' !== ( 'live' === $s['env'] ? $s['live_url'] : $s['staging_url'] ) && db_dr_has_credentials( $s['env'] );
	}
}

/* ------------------------------------------------------------------ Table */

if ( ! function_exists( 'db_dr_install_tickets' ) ) {
	/** Tickets we follow: who they belong to and which reply was last e-mailed (the dedupe key). */
	function db_dr_install_tickets() {
		if ( '1' === get_option( 'db_dr_tickets_v1' ) ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$wpdb->prefix}db_dr_tickets (
			ticket_id BIGINT UNSIGNED NOT NULL,
			client_id BIGINT UNSIGNED NOT NULL,
			email VARCHAR(190) NOT NULL,
			ref VARCHAR(20) NOT NULL DEFAULT '',
			subject VARCHAR(190) NOT NULL DEFAULT '',
			status VARCHAR(30) NOT NULL DEFAULT 'Open',
			notified_reply BIGINT UNSIGNED NOT NULL DEFAULT 0,
			closed_mailed TINYINT(1) NOT NULL DEFAULT 0,
			checked_at DATETIME NOT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (ticket_id),
			KEY client_id (client_id),
			KEY open_check (status, checked_at)
			) {$c};"
		);
		update_option( 'db_dr_tickets_v1', '1', false );
	}

	/**
	 * Our row for a ticket.
	 *
	 * @param int $ticket_id WHMCS ticket ID.
	 * @return array<string,mixed>|null
	 */
	function db_dr_tkt_row( $ticket_id ) {
		global $wpdb;
		db_dr_install_tickets();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$r = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}db_dr_tickets WHERE ticket_id = %d", (int) $ticket_id ), ARRAY_A );
		return $r ? $r : null;
	}

	/**
	 * Start following a ticket (no e-mail is sent here).
	 *
	 * @param array<string,mixed> $t     Ticket detail.
	 * @param string              $email Customer.
	 * @param string              $ref   Our reference, if we know it.
	 * @param int                 $notified Highest staff reply already known (so old replies are not e-mailed).
	 */
	function db_dr_tkt_follow( array $t, $email, $ref = '', $notified = 0 ) {
		global $wpdb;
		db_dr_install_tickets();
		$now = gmdate( 'Y-m-d H:i:s' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->prefix}db_dr_tickets ( ticket_id, client_id, email, ref, subject, status, notified_reply, checked_at, created_at ) VALUES ( %d, %d, %s, %s, %s, %s, %d, %s, %s )", $t['id'], $t['userid'], strtolower( $email ), $ref, substr( $t['subject'], 0, 190 ), $t['status'], (int) $notified, $now, $now ) );
	}
}

/* ----------------------------------------------------------------- Sending */

if ( ! function_exists( 'db_dr_tkt_sync' ) ) {
	/**
	 * Bring our row up to date with WHMCS and e-mail what is new: a staff reply (once) and a close
	 * (once). The UPDATE only succeeds for the first caller, so an event and a poll that see the
	 * same reply send one e-mail between them.
	 *
	 * @param array<string,mixed> $row    Our row.
	 * @param array<string,mixed> $detail Ticket detail from WHMCS.
	 * @return bool Whether an e-mail was sent.
	 */
	function db_dr_tkt_sync( array $row, array $detail ) {
		global $wpdb;
		$t     = $wpdb->prefix . 'db_dr_tickets';
		$sent  = false;
		$reply = db_dr_ticket_new_staff_reply( $detail, (int) $row['notified_reply'] );
		if ( $reply ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$won = $wpdb->query( $wpdb->prepare( "UPDATE {$t} SET notified_reply = %d WHERE ticket_id = %d AND notified_reply < %d", $reply['id'], (int) $row['ticket_id'], $reply['id'] ) );
			if ( $won ) {
				$excerpt = wp_trim_words( $reply['message'], 60, '...' );
				db_dr_mail(
					$row['email'],
					'New reply to your support request: ' . ( '' !== $row['ref'] ? $row['ref'] . ' ' : '' ) . $detail['subject'],
					"Domain Brothers support replied to \"" . $detail['subject'] . "\":\n\n" . $excerpt . "\n\nRead the whole conversation and reply here:\n" . db_dr_url( 'ticket', array( 'id' => (int) $row['ticket_id'] ) )
				);
				$sent = true;
			}
		}
		if ( 'Closed' === $detail['status'] && empty( $row['closed_mailed'] ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( $wpdb->query( $wpdb->prepare( "UPDATE {$t} SET closed_mailed = 1 WHERE ticket_id = %d AND closed_mailed = 0", (int) $row['ticket_id'] ) ) ) {
				db_dr_mail( $row['email'], 'Your support request is closed: ' . $detail['subject'], "We closed \"" . $detail['subject'] . "\". If it is not solved, reply on the page below and it opens again:\n" . db_dr_url( 'ticket', array( 'id' => (int) $row['ticket_id'] ) ) );
			}
		}
		if ( 'Closed' !== $detail['status'] && ! empty( $row['closed_mailed'] ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->query( $wpdb->prepare( "UPDATE {$t} SET closed_mailed = 0 WHERE ticket_id = %d", (int) $row['ticket_id'] ) ); // reopened: a later close is told again
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->update( $t, array( 'status' => $detail['status'], 'subject' => substr( $detail['subject'], 0, 190 ), 'checked_at' => gmdate( 'Y-m-d H:i:s' ) ), array( 'ticket_id' => (int) $row['ticket_id'] ) );
		return $sent;
	}

	/**
	 * Read one ticket from WHMCS and make sure it belongs to this client.
	 *
	 * @param int $ticket_id Ticket.
	 * @param int $client_id Client that must own it.
	 * @return array<string,mixed>|WP_Error
	 */
	function db_dr_tkt_fetch( $ticket_id, $client_id ) {
		$r = db_dr_call( 'GetTicket', array( 'ticketid' => (int) $ticket_id ) );
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		$d = db_dr_ticket_detail( $r );
		if ( ! $d || (int) $d['userid'] !== (int) $client_id ) {
			return new WP_Error( 'db_dr_not_found', 'We could not find that request.' );
		}
		return $d;
	}
}

/* ------------------------------------------------------------ Events, polling */

// A signed WHMCS event about a ticket (see db-domainreg-hooks-block.php).
add_action(
	'db_dr_wh_ticket_event',
	function ( $ev ) {
		if ( ! db_dr_tickets_enabled() || empty( $ev['ref_id'] ) ) {
			return;
		}
		$tid = (int) $ev['ref_id'];
		$row = db_dr_tkt_row( $tid );
		global $wpdb;
		if ( ! $row ) {
			// A ticket staff opened, or one we have not seen: ours only if its client is one of our customers.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$c = $wpdb->get_row( $wpdb->prepare( "SELECT email FROM {$wpdb->prefix}db_dr_clients WHERE client_id = %d AND status = 'ok'", (int) $ev['client_id'] ), ARRAY_A );
			if ( ! $c ) {
				return;
			}
			$d = db_dr_tkt_fetch( $tid, (int) $ev['client_id'] );
			if ( is_wp_error( $d ) ) {
				return;
			}
			db_dr_tkt_follow( array( 'id' => $d['id'], 'userid' => $d['userid'], 'subject' => $d['subject'], 'status' => $d['status'] ), $c['email'], '', 0 );
			$row = db_dr_tkt_row( $tid );
			if ( ! $row ) {
				return;
			}
			if ( 'ticket.created' === $ev['type'] ) {
				db_dr_mail( $row['email'], 'We opened a support request for you: ' . $d['subject'], "Domain Brothers support opened \"" . $d['subject'] . "\" for you. You can read it and reply here:\n" . db_dr_url( 'ticket', array( 'id' => $tid ) ) );
			}
		}
		$d = db_dr_tkt_fetch( $tid, (int) $row['client_id'] );
		if ( ! is_wp_error( $d ) ) {
			db_dr_tkt_sync( $row, $d );
		}
	}
);

if ( ! function_exists( 'db_dr_tickets_reconcile' ) ) {
	/**
	 * Safety net: look again at the open tickets we follow, least recently checked first, so a lost
	 * event is caught within minutes. Closed tickets are looked at once more after a day.
	 *
	 * @param int $max Tickets per run.
	 * @return int Looked at.
	 */
	function db_dr_tickets_reconcile( $max = 15 ) {
		if ( ! db_dr_tickets_enabled() || '1' !== get_option( 'db_dr_tickets_v1' ) || ! db_dr_lock( 'tickets_reconcile' ) ) {
			return 0;
		}
		global $wpdb;
		$n = 0;
		try {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}db_dr_tickets WHERE created_at > %s AND ( status <> 'Closed' OR checked_at < %s ) ORDER BY checked_at ASC LIMIT %d", gmdate( 'Y-m-d H:i:s', time() - 45 * DAY_IN_SECONDS ), gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ), (int) $max ), ARRAY_A );
			foreach ( $rows as $row ) {
				$d = db_dr_tkt_fetch( (int) $row['ticket_id'], (int) $row['client_id'] );
				if ( is_wp_error( $d ) ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$wpdb->update( $wpdb->prefix . 'db_dr_tickets', array( 'checked_at' => gmdate( 'Y-m-d H:i:s' ) ), array( 'ticket_id' => (int) $row['ticket_id'] ) );
					continue;
				}
				db_dr_tkt_sync( $row, $d );
				++$n;
			}
		} finally {
			db_dr_unlock( 'tickets_reconcile' );
		}
		return $n;
	}
}

add_action(
	'db_dr_fast',
	function () {
		db_dr_tickets_reconcile( 15 );
	},
	30
);

/* ------------------------------------------------------------------- Views */

add_filter(
	'db_dr_view_html',
	function ( $html, $v ) {
		if ( null !== $html || ! in_array( $v, array( 'tickets', 'ticket', 'ticket-new' ), true ) || ! db_dr_tickets_enabled() ) {
			return $html;
		}
		$gate = db_dr_account_gate();
		if ( is_string( $gate ) ) {
			return db_dr_account_nav( 'tickets' ) . $gate;
		}
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		if ( 'ticket-new' === $v ) {
			return db_dr_view_ticket_new();
		}
		return 'ticket' === $v ? db_dr_view_ticket( $gate, $id ) : db_dr_view_tickets( $gate );
	},
	10,
	2
);

if ( ! function_exists( 'db_dr_view_tickets' ) ) {
	/**
	 * The customer's requests.
	 *
	 * @param int $cid WHMCS client.
	 * @return string
	 */
	function db_dr_view_tickets( $cid ) {
		$h = db_dr_account_nav( 'tickets' ) . db_dr_flash_html()
			. '<div class="dbdr-dh"><h2 class="dbdr-h">Support</h2><a class="dbdr-btn dbdr-btn--sm" href="' . esc_url( db_dr_url( 'ticket-new' ) ) . '">New request</a></div>';
		$r = db_dr_call( 'GetTickets', array( 'clientid' => (int) $cid, 'limitstart' => 0, 'limitnum' => 50 ) );
		if ( is_wp_error( $r ) ) {
			return $h . '<p class="dbdr-msg" role="alert">' . esc_html( db_dr_customer_wp_error( $r )->get_error_message() ) . '</p><p>You can also <a href="' . esc_url( home_url( '/request/question/' ) ) . '">send us a question</a>.</p>';
		}
		$list = array_values( array_filter( db_dr_tickets( $r ), function ( $t ) use ( $cid ) { return $t['userid'] === (int) $cid; } ) );
		if ( ! $list ) {
			return $h . '<p>You have no support requests yet. Questions about a name, a transfer or a bill? <a href="' . esc_url( db_dr_url( 'ticket-new' ) ) . '">Open a request</a> and a person replies by e-mail.</p>';
		}
		$h .= '<div class="dbdr-table-wrap"><table class="dbdr-table"><thead><tr><th scope="col">Request</th><th scope="col">Status</th><th scope="col">Last reply</th></tr></thead><tbody>';
		foreach ( $list as $t ) {
			$h .= '<tr><th scope="row"><a class="dbdr-link" href="' . esc_url( db_dr_url( 'ticket', array( 'id' => $t['id'] ) ) ) . '">' . esc_html( $t['subject'] ) . '</a></th>'
				. '<td><span class="dbdr-pill dbdr-pill--' . ( 'Closed' === $t['status'] ? 'paid' : 'unpaid' ) . '">' . esc_html( db_dr_ticket_status_label( $t['status'] ) ) . '</span></td>'
				. '<td>' . esc_html( db_dr_date( $t['lastreply'] ) ) . '</td></tr>';
		}
		return $h . '</tbody></table></div>';
	}

	/**
	 * One request with its conversation and a reply box.
	 *
	 * @param int $cid WHMCS client.
	 * @param int $id  Ticket.
	 * @return string
	 */
	function db_dr_view_ticket( $cid, $id ) {
		$h = db_dr_account_nav( 'tickets' ) . db_dr_flash_html();
		$d = db_dr_tkt_fetch( $id, $cid ); // only ever a ticket of this client
		if ( is_wp_error( $d ) ) {
			return $h . '<p class="dbdr-msg" role="alert">' . esc_html( 'db_dr_not_found' === $d->get_error_code() ? $d->get_error_message() : db_dr_customer_wp_error( $d )->get_error_message() ) . '</p><p><a class="dbdr-link" href="' . esc_url( db_dr_url( 'tickets' ) ) . '">&larr; All requests</a></p>';
		}
		$h .= '<p><a class="dbdr-link" href="' . esc_url( db_dr_url( 'tickets' ) ) . '">&larr; All requests</a></p><h2 class="dbdr-h">' . esc_html( $d['subject'] ) . '</h2>'
			. '<p class="dbdr-help"><span class="dbdr-pill dbdr-pill--' . ( 'Closed' === $d['status'] ? 'paid' : 'unpaid' ) . '">' . esc_html( db_dr_ticket_status_label( $d['status'] ) ) . '</span></p>'
			. '<style>.dbdr-msgs{list-style:none;margin:0 0 22px;padding:0;display:grid;gap:12px}.dbdr-msgs li{padding:14px 16px;border:1px solid #d9dee7;border-radius:12px;background:#fff}.dbdr-msgs li.is-staff{background:#f4f6f9}.dbdr-msgs b{display:block;font-size:14px;color:#334155}.dbdr-msgs time{font-size:13px;color:#5b6577}.dbdr-msgs p{margin:8px 0 0;white-space:pre-wrap;overflow-wrap:anywhere}</style><ol class="dbdr-msgs">';
		foreach ( $d['replies'] as $r ) {
			$h .= '<li class="' . ( $r['staff'] ? 'is-staff' : '' ) . '"><b>' . esc_html( $r['staff'] ? $r['name'] : 'You' ) . '</b><time>' . esc_html( db_dr_date( $r['date'] ) ) . '</time><p>' . esc_html( $r['message'] ) . '</p></li>';
		}
		$h .= '</ol>';
		$act = db_dr_url( 'ticket', array( 'id' => $d['id'] ) );
		$h  .= '<form method="post" action="' . esc_url( $act ) . '">' . db_dr_form_fields( 'tkt_reply' ) . '<input type="hidden" name="ticket_id" value="' . (int) $d['id'] . '">'
			. '<p class="dbdr-field"><label for="dbdr-tm">' . ( 'Closed' === $d['status'] ? 'Not solved? Reply to open it again' : 'Your reply' ) . '</label><textarea id="dbdr-tm" name="message" rows="5" maxlength="10000" required></textarea></p>'
			. '<button class="dbdr-btn dbdr-btn--sm">Send reply</button></form>';
		if ( 'Closed' !== $d['status'] ) {
			$h .= '<form method="post" action="' . esc_url( $act ) . '" class="dbdr-inline" style="margin-top:14px">' . db_dr_form_fields( 'tkt_close' ) . '<input type="hidden" name="ticket_id" value="' . (int) $d['id'] . '"><button class="dbdr-btn dbdr-btn--sm dbdr-btn--ghost">Close this request</button></form>';
		}
		return $h;
	}

	/**
	 * The new request form.
	 *
	 * @return string
	 */
	function db_dr_view_ticket_new() {
		$h  = db_dr_account_nav( 'tickets' ) . db_dr_flash_html() . '<p><a class="dbdr-link" href="' . esc_url( db_dr_url( 'tickets' ) ) . '">&larr; All requests</a></p><h2 class="dbdr-h">New support request</h2>'
			. '<p class="dbdr-help">A person replies by e-mail, usually within one business day. Please do not send passwords or card numbers.</p>'
			. '<form method="post" action="' . esc_url( db_dr_url( 'ticket-new' ) ) . '">' . db_dr_form_fields( 'tkt_new' )
			. '<p class="dbdr-field"><label for="dbdr-td">What is it about?</label><select id="dbdr-td" name="dept" required>';
		foreach ( db_dr_tickets_depts() as $k => $d ) {
			$h .= '<option value="' . esc_attr( $k ) . '">' . esc_html( $d['label'] ) . '</option>';
		}
		return $h . '</select></p>'
			. '<p class="dbdr-field"><label for="dbdr-ts">Subject</label><input id="dbdr-ts" name="subject" maxlength="120" required></p>'
			. '<p class="dbdr-field"><label for="dbdr-tm">Message</label><textarea id="dbdr-tm" name="message" rows="7" maxlength="10000" required></textarea></p>'
			. '<p class="dbdr-field"><label for="dbdr-tp">Priority</label><select id="dbdr-tp" name="priority"><option>Normal</option><option>High</option><option>Low</option></select></p>'
			. '<button class="dbdr-btn">Send request</button></form>';
	}
}

/* ------------------------------------------------------------------ Actions */

add_action(
	'template_redirect',
	function () {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['dbdr_action'] ) || ! is_singular() ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
			return;
		}
		$action = sanitize_key( wp_unslash( $_POST['dbdr_action'] ) );
		if ( 0 !== strpos( $action, 'tkt_' ) || ! db_dr_tickets_enabled() ) {
			return;
		}
		$post = get_post();
		if ( ! $post || ! has_shortcode( (string) $post->post_content, 'db_domain_register' ) ) {
			return;
		}
		if ( ! isset( $_POST['_dbdr'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_dbdr'] ) ), 'dbdr' ) || ( function_exists( 'db_wl_same_origin' ) && ! db_wl_same_origin() ) ) {
			db_dr_flash( 'That form expired. Please try again.' );
			wp_safe_redirect( db_dr_url( 'tickets' ), 303 );
			exit;
		}
		nocache_headers();
		$email = db_dr_customer_email();
		$cid   = db_dr_my_client_id();
		if ( '' === $email || $cid < 1 ) {
			wp_safe_redirect( db_dr_url( 'tickets' ), 303 );
			exit;
		}
		// At most 10 new requests, replies or closes an hour per customer (supplier architecture, section 19).
		if ( function_exists( 'db_wl_allow' ) && ! db_wl_allow( 'dbdr_tkt_' . md5( $email ), 10, HOUR_IN_SECONDS ) ) {
			db_dr_flash( 'Too many requests for now. Please try again in a little while.' );
			wp_safe_redirect( db_dr_url( 'tickets' ), 303 );
			exit;
		}
		$in  = wp_unslash( $_POST ); // Validated per field below.
		$tid = isset( $in['ticket_id'] ) ? absint( $in['ticket_id'] ) : 0;

		if ( 'tkt_new' === $action ) {
			list( $f, $err ) = db_dr_ticket_validate( $in, db_dr_tickets_depts() );
			if ( $err ) {
				db_dr_flash( implode( ' ', $err ) );
				wp_safe_redirect( db_dr_url( 'ticket-new' ), 303 );
				exit;
			}
			$dept = db_dr_tickets_depts()[ $f['dept'] ];
			$ref  = db_dr_ticket_ref( (int) get_option( 'db_dr_ticket_seq', 0 ) + 1 );
			update_option( 'db_dr_ticket_seq', (int) get_option( 'db_dr_ticket_seq', 0 ) + 1, false );
			$r = db_dr_call( 'OpenTicket', db_dr_ticket_open_params( $cid, $dept['id'], $f, $ref ) );
			if ( is_wp_error( $r ) || empty( $r['id'] ) ) {
				// Never lose what the customer wrote: keep it for the team and say so.
				db_dr_tkt_fallback( $email, $f, $ref, is_wp_error( $r ) ? $r->get_error_message() : 'WHMCS did not return a ticket ID.' );
				db_dr_flash( 'We received your request (' . $ref . ') and a person will reply by e-mail.', 'ok' );
				wp_safe_redirect( db_dr_url( 'tickets' ), 303 );
				exit;
			}
			db_dr_tkt_follow( array( 'id' => (int) $r['id'], 'userid' => $cid, 'subject' => $f['subject'], 'status' => 'Open' ), $email, $ref, 0 );
			db_dr_mail( $email, 'We received your support request: ' . $ref . ' ' . $f['subject'], "Thank you. We received \"" . $f['subject'] . "\" (" . $ref . ") and a person will reply by e-mail, usually within one business day.\n\nYou can follow it and reply here:\n" . db_dr_url( 'ticket', array( 'id' => (int) $r['id'] ) ) );
			db_dr_flash( 'Your request is sent. We will reply by e-mail.', 'ok' );
			wp_safe_redirect( db_dr_url( 'ticket', array( 'id' => (int) $r['id'] ) ), 303 );
			exit;
		}

		// Reply and close: the ticket must be this client's (read from WHMCS, never from the form).
		$d = db_dr_tkt_fetch( $tid, $cid );
		if ( is_wp_error( $d ) ) {
			db_dr_flash( 'We could not find that request.' );
			wp_safe_redirect( db_dr_url( 'tickets' ), 303 );
			exit;
		}
		$back = db_dr_url( 'ticket', array( 'id' => $d['id'] ) );
		if ( 'tkt_reply' === $action ) {
			$msg = trim( str_replace( array( "\r\n", "\r" ), "\n", wp_strip_all_tags_safe( isset( $in['message'] ) && is_string( $in['message'] ) ? $in['message'] : '' ) ) );
			if ( strlen( $msg ) < 2 || strlen( $msg ) > 10000 ) {
				db_dr_flash( 'Your reply must be 2 to 10,000 characters.' );
				wp_safe_redirect( $back, 303 );
				exit;
			}
			$r = db_dr_call( 'AddTicketReply', db_dr_ticket_reply_params( $d['id'], $cid, $msg ) );
			if ( is_wp_error( $r ) ) {
				db_dr_flash( 'unknown_outcome' === preg_replace( '/^db_dr_/', '', (string) $r->get_error_code() ) ? 'We could not confirm that your reply was sent. Please check this page in a minute before sending it again.' : db_dr_customer_wp_error( $r )->get_error_message() );
			} else {
				db_dr_flash( 'Your reply is sent.', 'ok' );
			}
			wp_safe_redirect( $back, 303 );
			exit;
		}
		if ( 'tkt_close' === $action ) {
			$r = db_dr_call( 'UpdateTicket', db_dr_ticket_close_params( $d['id'] ) );
			db_dr_flash( is_wp_error( $r ) ? db_dr_customer_wp_error( $r )->get_error_message() : 'This request is closed.', is_wp_error( $r ) ? 'error' : 'ok' );
			wp_safe_redirect( $back, 303 );
			exit;
		}
	},
	9
);

if ( ! function_exists( 'db_dr_tkt_fallback' ) ) {
	/**
	 * WHMCS could not take the ticket: keep the customer's words (Tools > Form entries) and tell the team.
	 *
	 * @param string              $email Customer.
	 * @param array<string,string> $f     Cleaned fields.
	 * @param string              $ref   Reference.
	 * @param string              $why   Error, for the team.
	 */
	function db_dr_tkt_fallback( $email, array $f, $ref, $why ) {
		error_log( 'db-domainreg: ticket ' . $ref . ' not accepted by WHMCS: ' . $why ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		if ( function_exists( 'db_form_entries_table' ) ) {
			global $wpdb;
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				db_form_entries_table(),
				array(
					'form_id'    => 0,
					'form_title' => mb_substr( 'Support request ' . $ref, 0, 200 ),
					'page_url'   => mb_substr( db_dr_url( 'ticket-new' ), 0, 255 ),
					'email'      => mb_substr( $email, 0, 255 ),
					'data'       => wp_json_encode( array( 'E-mail' => $email, 'Department' => $f['dept'], 'Subject' => $f['subject'], 'Message' => $f['message'], 'Priority' => $f['priority'], 'Why it is here' => $why ) ),
				)
			);
		}
		db_dr_alert( 'A support request (' . $ref . ') could not be sent to WHMCS and was kept as a form entry: ' . $why );
	}
}
