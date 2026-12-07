<?php
/**
 * Domain registration, stages 4 and 5: cart, checkout and payment.
 * Loaded by db-domainreg-block.php.
 *
 * Flow (all on the [db_domain_register] page, one view per step):
 *   search  -> add to cart (stays on results)
 *   ?view=cart      term, privacy, order summary
 *   sign in         existing e-mail code sign-in, returns to ?view=checkout
 *   ?view=checkout  registrant details, name servers, .ca fields, agreement
 *                   -> WHMCS client (stage 2) -> AddOrder once -> GetInvoice
 *   ?view=pay       invoice summary + Stripe Payment Element (USD)
 *   ?view=done      payment confirmed server-side, recorded with AddInvoicePayment
 *
 * Rules from the build guide: AddOrder is sent once per checkout; the browser
 * never decides that something is paid (only a verified PaymentIntent does);
 * the amount paid always equals the invoice balance; a payment is recorded at
 * most once (GetTransactions first); WHMCS registers the name itself once the
 * invoice is Paid.
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------ Tables */

add_action(
	'admin_init',
	function () {
		if ( '1' !== get_option( 'db_dr_db_v2' ) ) {
			db_dr_install_checkout_tables();
		}
	}
);

if ( ! function_exists( 'db_dr_install_checkout_tables' ) ) {
	/**
	 * Checkouts and payments. WHMCS stays the master copy of orders and invoices;
	 * these rows only drive our own steps and stop anything happening twice.
	 */
	function db_dr_install_checkout_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$wpdb->prefix}db_dr_checkouts (
			id CHAR(36) NOT NULL,
			email VARCHAR(190) NOT NULL,
			client_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			cart LONGTEXT NOT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'creating',
			order_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			invoice_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			domain_ids VARCHAR(255) NOT NULL DEFAULT '',
			total DECIMAL(12,2) NOT NULL DEFAULT 0,
			balance DECIMAL(12,2) NOT NULL DEFAULT 0,
			last_error VARCHAR(255) NOT NULL DEFAULT '',
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY email (email),
			KEY invoice_id (invoice_id),
			KEY status (status)
		) $c;"
		);
		dbDelta(
			"CREATE TABLE {$wpdb->prefix}db_dr_payments (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			checkout_id CHAR(36) NOT NULL,
			email VARCHAR(190) NOT NULL,
			invoice_id BIGINT UNSIGNED NOT NULL,
			pi_id VARCHAR(64) NOT NULL,
			mode VARCHAR(4) NOT NULL DEFAULT 'test',
			amount_cents BIGINT UNSIGNED NOT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'created',
			attempts INT UNSIGNED NOT NULL DEFAULT 0,
			last_error VARCHAR(255) NOT NULL DEFAULT '',
			captured_at DATETIME NULL,
			recorded_at DATETIME NULL,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY pi_id (pi_id),
			KEY invoice_id (invoice_id),
			KEY status (status)
		) $c;"
		);
		// Only remember success: a failed dbDelta must be retried on the next request.
		$have = (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->prefix . 'db_dr_payments' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( $wpdb->prefix . 'db_dr_payments' === $have ) {
			update_option( 'db_dr_db_v2', '1', true );
		}
	}

	/**
	 * Make sure the tables exist before a checkout writes to them.
	 */
	function db_dr_ensure_tables() {
		if ( '1' !== get_option( 'db_dr_db_v2' ) ) {
			db_dr_install_checkout_tables();
		}
		if ( function_exists( 'db_dr_install' ) ) {
			db_dr_install();
		}
	}

	/**
	 * Read one row.
	 *
	 * @param string $table 'checkouts' | 'payments'.
	 * @param string $col   Column.
	 * @param mixed  $val   Value.
	 * @return array<string,mixed>|null
	 */
	function db_dr_row( $table, $col, $val ) {
		global $wpdb;
		$t = $wpdb->prefix . ( 'payments' === $table ? 'db_dr_payments' : 'db_dr_checkouts' );
		if ( ! in_array( $col, array( 'id', 'pi_id', 'invoice_id' ), true ) ) {
			return null;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$r = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE {$col} = %s ORDER BY created_at DESC LIMIT 1", (string) $val ), ARRAY_A );
		return $r ? $r : null;
	}

	/**
	 * Update one row.
	 *
	 * @param string              $table 'checkouts' | 'payments'.
	 * @param array<string,mixed> $where Where.
	 * @param array<string,mixed> $set   Columns.
	 */
	function db_dr_update( $table, array $where, array $set ) {
		global $wpdb;
		if ( isset( $set['last_error'] ) ) {
			$set['last_error'] = mb_substr( (string) $set['last_error'], 0, 250 );
		}
		$set['updated_at'] = current_time( 'mysql', true );
		$wpdb->update( $wpdb->prefix . ( 'payments' === $table ? 'db_dr_payments' : 'db_dr_checkouts' ), $set, $where ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
}

/* ------------------------------------------------------------- Helpers */

if ( ! function_exists( 'db_dr_url' ) ) {
	/**
	 * Link to a step of the registration page.
	 *
	 * @param string              $view '' (search) | cart | checkout | pay | done.
	 * @param array<string,mixed> $args Extra query arguments.
	 * @return string
	 */
	function db_dr_url( $view = '', array $args = array() ) {
		// Hosting has its own page (better for search than ?view=hosting) once it is created.
		// Transfers likewise, once their page is published.
		$own = array( 'hosting' => 'db_dr_hosting_page_id', 'transfer' => 'db_dr_transfer_page_id', 'extensions' => 'db_dr_extensions_page_id', 'bulk' => 'db_dr_bulk_page_id', 'namegen' => 'db_dr_namegen_page_id' );
		$hp  = isset( $own[ $view ] ) ? (int) get_option( $own[ $view ] ) : 0;
		if ( $hp && 'publish' === get_post_status( $hp ) ) {
			return $args ? add_query_arg( array_map( 'rawurlencode', $args ), get_permalink( $hp ) ) : get_permalink( $hp );
		}
		$pid  = (int) get_option( 'db_dr_page_id' );
		$base = $pid ? get_permalink( $pid ) : home_url( '/register-a-domain/' );
		if ( '' !== $view ) {
			$args = array_merge( array( 'view' => $view ), $args );
		}
		return $args ? add_query_arg( array_map( 'rawurlencode', $args ), $base ) : $base;
	}

	/**
	 * The view being shown: ?view=, or the view a page sets in its shortcode
	 * ([db_domain_register view="hosting"] on /web-hosting/).
	 *
	 * @return string
	 */
	function db_dr_current_view() {
		static $memo = null;
		if ( null !== $memo ) {
			return $memo;
		}
		$v = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( '' === $v && is_singular() ) {
			$post = get_post();
			if ( $post && preg_match( '/\[db_domain_register\s+[^\]]*view=["\']?(hosting|transfer|extensions|bulk|namegen)/', (string) $post->post_content, $m ) ) {
				$v = $m[1];
			}
		}
		return $memo = $v;
	}

	/**
	 * Cart signing key (never leaves the server).
	 *
	 * @return string
	 */
	function db_dr_cart_key() {
		return hash_hmac( 'sha256', 'db-dr-cart', wp_salt( 'auth' ) );
	}

	/**
	 * Current cart lines.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	function db_dr_cart() {
		static $memo = null;
		if ( null === $memo ) {
			$memo = isset( $_COOKIE['db_dr_cart'] ) ? db_dr_cart_decode( wp_unslash( (string) $_COOKIE['db_dr_cart'] ), db_dr_cart_key() ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- signed and validated by db_dr_cart_decode().
		}
		return $memo;
	}

	/**
	 * Save the cart cookie (30 days; HttpOnly; empty cart deletes it).
	 *
	 * @param array<int,array<string,mixed>> $lines Lines.
	 */
	function db_dr_cart_save( array $lines ) {
		$lines = array_map( 'db_dr_cart_line_store', array_values( $lines ) );
		$opts  = array(
			'expires'  => $lines ? time() + 30 * DAY_IN_SECONDS : time() - 3600,
			'path'     => COOKIEPATH ? COOKIEPATH : '/',
			'secure'   => is_ssl(),
			'httponly' => true,
			'samesite' => 'Lax',
		);
		setcookie( 'db_dr_cart', $lines ? db_dr_cart_encode( $lines, db_dr_cart_key() ) : '', $opts );
		if ( function_exists( 'db_dr_cart_remember' ) ) {
			db_dr_cart_remember( $lines ); // saved cart for signed-in customers (reminders)
		}
	}

	/**
	 * The stored form of one cart line (domain or hosting plan).
	 *
	 * @param array<string,mixed> $l Line.
	 * @return array<string,mixed>
	 */
	function db_dr_cart_line_store( array $l ) {
		if ( isset( $l['k'] ) && 'h' === $l['k'] ) {
			return array( 'k' => 'h', 'pid' => (int) $l['pid'], 'c' => (string) $l['c'], 'd' => (string) $l['d'] );
		}
		if ( isset( $l['k'] ) && 't' === $l['k'] ) {
			return array( 'k' => 't', 'd' => (string) $l['d'] ); // never the authorisation code
		}
		return array( 'd' => $l['d'], 'y' => (int) $l['y'], 'p' => empty( $l['p'] ) ? 0 : 1 );
	}

	/**
	 * Names transferred in by a stored checkout.
	 *
	 * @param mixed $cart Decoded checkout cart.
	 * @return string[]
	 */
	function db_dr_cart_transfer_names( $cart ) {
		$out = array();
		if ( is_array( $cart ) && ! empty( $cart['lines'] ) && is_array( $cart['lines'] ) ) {
			foreach ( $cart['lines'] as $l ) {
				if ( is_array( $l ) && isset( $l['k'] ) && 't' === $l['k'] && ! empty( $l['d'] ) ) {
					$out[] = (string) $l['d'];
				}
			}
		}
		return $out;
	}

	/**
	 * Domain names registered by a stored checkout (hosting lines left out).
	 *
	 * @param mixed $cart Decoded checkout cart.
	 * @return string[]
	 */
	function db_dr_cart_reg_names( $cart ) {
		$out = array();
		if ( is_array( $cart ) && ! empty( $cart['lines'] ) && is_array( $cart['lines'] ) ) {
			foreach ( $cart['lines'] as $l ) {
				if ( is_array( $l ) && empty( $l['k'] ) && ! empty( $l['d'] ) ) {
					$out[] = (string) $l['d'];
				}
			}
		}
		return $out;
	}

	/**
	 * Hosting plans in a stored checkout, as labels ("Starter hosting for acme.com").
	 *
	 * @param mixed $cart Decoded checkout cart.
	 * @return string[]
	 */
	function db_dr_cart_hosting_labels( $cart ) {
		$out = array();
		if ( is_array( $cart ) && ! empty( $cart['lines'] ) && is_array( $cart['lines'] ) ) {
			foreach ( $cart['lines'] as $l ) {
				if ( is_array( $l ) && isset( $l['k'] ) && 'h' === $l['k'] ) {
					$out[] = (string) ( $l['name'] ?? 'Hosting' ) . ' hosting' . ( ! empty( $l['d'] ) ? ' for ' . $l['d'] : '' );
				}
			}
		}
		return $out;
	}

	/**
	 * Signed-in customer's e-mail (existing sign-in), or ''.
	 *
	 * @return string
	 */
	function db_dr_customer_email() {
		return function_exists( 'db_wl_email' ) ? (string) db_wl_email() : '';
	}

	/**
	 * Sign-in link that comes back to a step.
	 *
	 * @param string $view Step.
	 * @return string
	 */
	function db_dr_signin_url( $view = 'checkout' ) {
		return add_query_arg( array( 'auth' => 'signin', 'next' => rawurlencode( db_dr_url( $view ) ) ), home_url( '/my-wishlist/' ) );
	}

	/**
	 * A random UUID v4.
	 *
	 * @return string
	 */
	function db_dr_uuid() {
		return function_exists( 'wp_generate_uuid4' ) ? wp_generate_uuid4() : sprintf( '%04x%04x-%04x-4%03x-%04x-%04x%04x%04x', wp_rand( 0, 0xffff ), wp_rand( 0, 0xffff ), wp_rand( 0, 0xffff ), wp_rand( 0, 0xfff ), wp_rand( 0x8000, 0xbfff ), wp_rand( 0, 0xffff ), wp_rand( 0, 0xffff ), wp_rand( 0, 0xffff ) );
	}

	/**
	 * Queue a one-time message for the next view (per browser, 5 minutes).
	 *
	 * @param string $msg  Text.
	 * @param string $type ok | error.
	 */
	function db_dr_flash( $msg, $type = 'error' ) {
		$sid = function_exists( 'db_wl_sid' ) ? db_wl_sid() : md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$k   = 'db_dr_flash_' . md5( (string) $sid );
		$cur = get_transient( $k );
		$cur = is_array( $cur ) ? $cur : array();
		$cur[] = array( $type, (string) $msg );
		set_transient( $k, array_slice( $cur, -5 ), 5 * MINUTE_IN_SECONDS );
	}

	/**
	 * Messages queued by db_dr_flash(), as HTML.
	 *
	 * @return string
	 */
	function db_dr_flash_html() {
		$sid = function_exists( 'db_wl_sid' ) ? db_wl_sid() : md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$k   = 'db_dr_flash_' . md5( (string) $sid );
		$cur = get_transient( $k );
		if ( ! is_array( $cur ) || ! $cur ) {
			return '';
		}
		delete_transient( $k );
		$h = '';
		foreach ( $cur as $m ) {
			$h .= '<p class="dbdr-flash dbdr-flash--' . esc_attr( 'ok' === $m[0] ? 'ok' : 'error' ) . '" role="' . ( 'ok' === $m[0] ? 'status' : 'alert' ) . '">' . esc_html( $m[1] ) . '</p>';
		}
		return $h;
	}

	/**
	 * Step bar (cart, sign in, details, payment, done).
	 *
	 * @param string $current Key of the current step.
	 * @return string
	 */
	function db_dr_steps_html( $current ) {
		$steps = array( 'cart' => 'Cart', 'signin' => 'Sign in', 'checkout' => 'Details', 'pay' => 'Payment', 'done' => 'Done' );
		$keys  = array_keys( $steps );
		$at    = array_search( $current, $keys, true );
		$h     = '<ol class="dbdr-steps" aria-label="Checkout steps">';
		foreach ( $keys as $i => $k ) {
			$state = $i < $at ? 'done' : ( $i === $at ? 'now' : 'next' );
			$h    .= '<li class="dbdr-step dbdr-step--' . $state . '"' . ( 'now' === $state ? ' aria-current="step"' : '' ) . '><span class="dbdr-step-n" aria-hidden="true">' . ( 'done' === $state ? '&#10003;' : (int) ( $i + 1 ) ) . '</span>' . esc_html( $steps[ $k ] ) . '</li>';
		}
		return $h . '</ol>';
	}

	/**
	 * Stripe API call with the site's active keys (db-stripe-block.php).
	 *
	 * @param string              $method GET | POST.
	 * @param string              $path   e.g. /v1/payment_intents.
	 * @param array<string,mixed> $body   Form fields.
	 * @param string              $idem   Idempotency key (POST).
	 * @return array<string,mixed>|WP_Error
	 */
	function db_dr_stripe( $method, $path, array $body = array(), $idem = '' ) {
		if ( ! function_exists( 'db_stripe_keys' ) ) {
			return new WP_Error( 'db_dr_stripe', 'Stripe is not available.' );
		}
		$sec = (string) db_stripe_keys()['sec'];
		if ( '' === $sec ) {
			return new WP_Error( 'db_dr_stripe', 'Stripe keys are not set.' );
		}
		$headers = array( 'Authorization' => 'Bearer ' . $sec );
		if ( '' !== $idem ) {
			$headers['Idempotency-Key'] = $idem;
		}
		$args = array( 'method' => $method, 'headers' => $headers, 'timeout' => 25, 'sslverify' => true );
		$url  = 'https://api.stripe.com' . $path;
		if ( 'GET' === $method ) {
			$url = $body ? $url . '?' . http_build_query( $body ) : $url;
		} else {
			$args['body'] = $body;
		}
		$r = wp_remote_request( $url, $args );
		if ( is_wp_error( $r ) ) {
			error_log( 'db-domainreg: Stripe ' . $path . ' failed: ' . $r->get_error_message() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			return new WP_Error( 'db_dr_stripe', 'The payment service is busy. Please try again.' );
		}
		$data = json_decode( (string) wp_remote_retrieve_body( $r ), true );
		$code = (int) wp_remote_retrieve_response_code( $r );
		if ( $code >= 400 || ! is_array( $data ) ) {
			error_log( 'db-domainreg: Stripe ' . $path . ' HTTP ' . $code . ': ' . ( is_array( $data ) ? (string) ( $data['error']['message'] ?? '' ) : 'non-JSON' ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			// Code db_dr_stripe_api = Stripe answered and refused (a decline, a bad request);
			// db_dr_stripe = no answer. The error details are for our logic, never shown.
			return new WP_Error( 'db_dr_stripe_api', 'We could not start the payment. Please refresh the page or contact Domain Brothers support.', is_array( $data ) && isset( $data['error'] ) && is_array( $data['error'] ) ? $data['error'] : array() );
		}
		return $data;
	}

	/**
	 * GetInvoice and check that it belongs to this client (guide 6.5 ownedInvoice).
	 *
	 * @param int $invoice_id Invoice.
	 * @param int $client_id  Client of the signed-in customer.
	 * @return array<string,mixed>|WP_Error db_dr_invoice() shape.
	 */
	function db_dr_owned_invoice( $invoice_id, $client_id ) {
		$r = db_dr_call( 'GetInvoice', array( 'invoiceid' => (int) $invoice_id ) );
		if ( is_wp_error( $r ) ) {
			return db_dr_customer_wp_error( $r );
		}
		$inv = db_dr_invoice( $r );
		if ( (int) $client_id < 1 || $inv['userid'] !== (int) $client_id ) {
			return new WP_Error( 'db_dr_not_found', 'We could not find that order.' );
		}
		return $inv;
	}
}

/* ------------------------------------------------ No caching on these pages */

// Carts, prices and orders are per visitor: send no-cache headers before any output.
add_action(
	'template_redirect',
	function () {
		if ( ! is_singular() ) {
			return;
		}
		$post = get_post();
		if ( $post && has_shortcode( (string) $post->post_content, 'db_domain_register' ) ) {
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true );
			}
			nocache_headers();
		}
	},
	4
);

/* ----------------------------------------------------- Form posts (PRG) */

add_action(
	'template_redirect',
	function () {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['dbdr_action'] ) || ! is_singular() ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
			return;
		}
		$post = get_post();
		if ( ! $post || ! has_shortcode( (string) $post->post_content, 'db_domain_register' ) || ! function_exists( 'db_dr_can_order' ) || ! db_dr_can_order() ) {
			return;
		}
		if ( ! isset( $_POST['_dbdr'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_dbdr'] ) ), 'dbdr' ) || ( function_exists( 'db_wl_same_origin' ) && ! db_wl_same_origin() ) ) {
			db_dr_flash( 'That form expired. Please try again.' );
			wp_safe_redirect( db_dr_url( 'cart' ), 303 );
			exit;
		}
		nocache_headers();
		$action = sanitize_key( wp_unslash( $_POST['dbdr_action'] ) );
		$in     = wp_unslash( $_POST ); // Validated per field below.
		switch ( $action ) {
			case 'add':
				$back = isset( $in['back'] ) && is_string( $in['back'] ) ? mb_substr( $in['back'], 0, 120 ) : '';
				$d    = isset( $in['dbdr_domain'] ) && is_string( $in['dbdr_domain'] ) ? strtolower( trim( $in['dbdr_domain'] ) ) : '';
				$err  = 'Choose a name to add.';
				if ( preg_match( '/^[a-z0-9\-]{1,63}(\.[a-z0-9\-]{2,63}){1,2}$/', $d ) ) {
					list( $lines, $err ) = db_dr_cart_add( db_dr_cart(), $d, 1 );
					if ( '' === $err ) {
						db_dr_cart_save( $lines );
					}
				}
				if ( '' !== $err ) {
					db_dr_flash( $err );
				}
				wp_safe_redirect( '' !== $back ? db_dr_url( '', array( 'q' => $back, 'added' => $d ) ) : db_dr_url( 'cart' ), 303 );
				exit;

			case 'add_many':
				// The same name on other extensions: up to 8 names, each checked and priced by db_dr_cart_add().
				$want  = isset( $in['dbdr_domains'] ) && is_array( $in['dbdr_domains'] ) ? array_slice( $in['dbdr_domains'], 0, 8 ) : array();
				$lines = db_dr_cart();
				$first = '';
				$err   = 'Choose at least one name to add.';
				foreach ( $want as $d ) {
					$d = is_string( $d ) ? strtolower( trim( $d ) ) : '';
					if ( ! preg_match( '/^[a-z0-9\-]{1,63}(\.[a-z0-9\-]{2,63}){1,2}$/', $d ) ) {
						continue;
					}
					list( $try, $e ) = db_dr_cart_add( $lines, $d, 1 );
					if ( '' === $e ) {
						$lines = $try;
						$first = '' === $first ? $d : $first;
						$err   = '';
					} elseif ( '' !== $err && 0 === strpos( $err, 'Choose' ) ) {
						$err = $e;
					}
				}
				if ( '' === $err ) {
					db_dr_cart_save( $lines );
				} else {
					db_dr_flash( $err );
				}
				wp_safe_redirect( '' !== $first ? db_dr_url( 'customize', array( 'added' => $first ) ) : db_dr_url( 'cart' ), 303 );
				exit;

			case 'update':
				$lines = db_dr_cart();
				$years = isset( $in['years'] ) && is_array( $in['years'] ) ? $in['years'] : array();
				$priv  = isset( $in['privacy'] ) && is_array( $in['privacy'] ) ? $in['privacy'] : array();
				$rm    = isset( $in['remove'] ) && is_string( $in['remove'] ) ? strtolower( $in['remove'] ) : '';
				$rmh   = isset( $in['remove_h'] ) && is_string( $in['remove_h'] ) && ctype_digit( $in['remove_h'] ) ? (int) $in['remove_h'] : -1;
				$hcyc  = isset( $in['hcycle'] ) && is_array( $in['hcycle'] ) ? $in['hcycle'] : array();
				$out   = array();
				foreach ( $lines as $i => $l ) {
					if ( isset( $l['k'] ) && 'h' === $l['k'] ) {
						if ( $i === $rmh ) {
							db_dr_flash( 'The hosting plan was removed from your cart.', 'ok' );
							continue;
						}
						if ( isset( $hcyc[ $i ] ) && is_string( $hcyc[ $i ] ) && isset( db_dr_cycles()[ $hcyc[ $i ] ] ) ) {
							$l['c'] = $hcyc[ $i ];
						}
						$out[] = $l;
						continue;
					}
					if ( $l['d'] === $rm ) {
						continue;
					}
					if ( isset( $l['k'] ) && 't' === $l['k'] ) {
						$out[] = $l; // a transfer has no term or privacy choice
						continue;
					}
					if ( isset( $years[ $l['d'] ] ) ) {
						$l['y'] = max( 1, min( 10, (int) $years[ $l['d'] ] ) );
					}
					if ( isset( $in['privacy_sent'] ) ) {
						$l['p'] = empty( $priv[ $l['d'] ] ) ? 0 : 1;
					}
					$out[] = $l;
				}
				db_dr_cart_save( $out );
				if ( '' !== $rm ) {
					db_dr_flash( $rm . ' was removed from your cart.', 'ok' );
				}
				wp_safe_redirect( db_dr_url( 'cart' ), 303 );
				exit;

			case 'checkout':
				$to = db_dr_place_order( $in );
				wp_safe_redirect( $to, 303 );
				exit;
		}
	},
	5
);

if ( ! function_exists( 'db_dr_place_order' ) ) {
	/**
	 * Details form submitted: link the client, place the order once, read the invoice.
	 *
	 * @param array<string,mixed> $in Form input.
	 * @return string Where to go next.
	 */
	function db_dr_place_order( array $in ) {
		$email = db_dr_customer_email();
		if ( '' === $email ) {
			return db_dr_signin_url( 'checkout' );
		}
		if ( ! db_dr_is_on() ) {
			// The preview never creates orders: writes are refused while switched off.
			db_dr_flash( 'Domain registration is switched off, so orders cannot be placed yet (preview).' );
			return db_dr_url( 'checkout' );
		}
		if ( function_exists( 'db_dr_whmcs_down' ) && db_dr_whmcs_down() ) {
			db_dr_flash( 'Domain services are temporarily unavailable. Your cart is saved; please try again in a few minutes.' );
			return db_dr_url( 'checkout' );
		}
		// Prices straight from WHMCS for the order itself, never an older cached list.
		$pricing = db_dr_get_pricing( true );
		if ( is_wp_error( $pricing ) ) {
			db_dr_flash( db_dr_customer_wp_error( $pricing )->get_error_message() );
			return db_dr_url( 'checkout' );
		}
		list( $lines, $notes ) = db_dr_cart_validate( db_dr_cart(), $pricing );
		// Hosting plans from a fresh WHMCS product list, like the domain prices.
		list( $hlines, $hnotes ) = function_exists( 'db_dr_cart_hosting_lines' ) ? db_dr_cart_hosting_lines( true ) : array( array(), array() );
		foreach ( array_merge( $notes, $hnotes ) as $n ) {
			db_dr_flash( $n );
		}
		if ( $hnotes ) {
			return db_dr_url( 'cart' ); // the customer must see what changed before paying
		}
		if ( ! $lines && ! $hlines ) {
			return db_dr_url( 'cart' );
		}
		if ( empty( $in['agree'] ) ) {
			db_dr_flash( 'Accept the registration agreement to continue.' );
			return db_dr_url( 'checkout' );
		}
		list( $extra, $xerr ) = db_dr_extra_fields( $lines, $in );
		// Authorisation codes for transfers: typed here, sent to WHMCS, never stored by us.
		$epp     = array();
		$epp_in  = isset( $in['epp'] ) && is_array( $in['epp'] ) ? $in['epp'] : array();
		foreach ( $lines as $l ) {
			if ( isset( $l['k'] ) && 't' === $l['k'] ) {
				$code = isset( $epp_in[ $l['d'] ] ) && is_string( $epp_in[ $l['d'] ] ) ? trim( $epp_in[ $l['d'] ] ) : '';
				if ( ! db_dr_epp_valid( $code ) ) {
					$xerr[ 'epp_' . $l['d'] ] = 'Enter the authorisation code for ' . $l['d'] . ' (from your current registrar).';
				} else {
					$epp[ $l['d'] ] = $code;
				}
			}
		}
		if ( $xerr ) {
			foreach ( $xerr as $e ) {
				db_dr_flash( $e );
			}
			return db_dr_url( 'checkout' );
		}
		$s  = db_dr_settings();
		$ns = $s['nameservers'];
		if ( isset( $in['ns_mode'] ) && 'own' === $in['ns_mode'] ) {
			list( $ns, $nerr ) = db_dr_parse_nameservers( isset( $in['ns'] ) && is_string( $in['ns'] ) ? $in['ns'] : '' );
			if ( '' !== $nerr || count( $ns ) < 2 ) {
				db_dr_flash( '' !== $nerr ? $nerr : 'Enter at least two name servers, or use ours.' );
				return db_dr_url( 'checkout' );
			}
		}

		db_dr_ensure_tables();
		// Double click / second tab: one checkout per customer at a time.
		$lock = 'order_' . $email;
		if ( ! db_dr_lock( $lock ) ) {
			db_dr_flash( 'We are already placing your order. Please wait a moment.' );
			return db_dr_url( 'checkout' );
		}
		try {
			// An earlier order whose outcome is unclear must be resolved first, or a
			// second AddOrder could register the same names twice (guide 9.4).
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$open = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}db_dr_checkouts WHERE email = %s AND status IN ('creating','needs_review') AND created_at > %s", $email, gmdate( 'Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS ) ) );
			if ( $open > 0 ) {
				db_dr_alert( 'A customer tried to order again while an earlier checkout is still unresolved. Resolve it on Tools > Domain registration.' );
				db_dr_flash( 'We are still confirming your previous order. Our team will e-mail you shortly; please do not order these names again.' );
				return db_dr_url( 'cart' );
			}

			// Names must still be free (cached answers are up to 2 minutes old; check again).
			$calls = array();
			foreach ( $lines as $l ) {
				$calls[ $l['d'] ] = array( 'domain' => $l['d'] );
			}
			$xfer = array_column( array_filter( $lines, function ( $l ) { return isset( $l['k'] ) && 't' === $l['k']; } ), 'd' );
			$gone = array();
			$free = array();
			foreach ( db_dr_call_parallel( 'DomainWhois', $calls ) as $d => $r ) {
				$st = is_wp_error( $r ) ? 'unknown' : db_dr_whois_status( $r );
				if ( in_array( $d, $xfer, true ) ) {
					// A transfer needs a registered name; a free one is registered instead.
					if ( 'available' === $st ) {
						$free[] = $d;
					}
				} elseif ( 'available' !== $st ) {
					$gone[] = $d;
				}
			}
			if ( $gone || $free ) {
				$drop = array_merge( $gone, $free );
				db_dr_cart_save( array_values( array_filter( db_dr_cart(), function ( $l ) use ( $drop ) { return empty( $l['d'] ) || ! in_array( $l['d'], $drop, true ); } ) ) );
				if ( $gone ) {
					db_dr_flash( 'No longer available, so removed from your cart: ' . implode( ', ', $gone ) . '.' );
				}
				if ( $free ) {
					db_dr_flash( 'Not registered by anyone, so there is nothing to transfer: ' . implode( ', ', $free ) . '. Search for it to register it.' );
				}
				return db_dr_url( 'cart' );
			}

			$client = db_dr_ensure_client( $email, $in );
			if ( is_wp_error( $client ) ) {
				db_dr_flash( $client->get_error_message() );
				return db_dr_url( 'checkout' );
			}
			if ( ! empty( $in['autopay'] ) ) {
				db_dr_client_save( $email, array( 'autopay' => 1 ) ); // explicit, unticked-by-default consent
			}

			$id  = db_dr_uuid();
			$now = current_time( 'mysql', true );
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prefix . 'db_dr_checkouts',
				array(
					'id'         => $id,
					'email'      => $email,
					'client_id'  => (int) $client,
					'cart'       => wp_json_encode( array( 'lines' => array_merge( $lines, $hlines ), 'ns' => $ns, 'sub' => round( db_dr_cart_subtotal( $lines ) + db_dr_cart_subtotal( $hlines ), 2 ) ) ),
					'status'     => 'creating',
					'created_at' => $now,
					'updated_at' => $now,
				)
			);
			$started = time();
			$r       = db_dr_call( 'AddOrder', db_dr_add_order_params( (int) $client, $lines, $s, $ns, $extra, function_exists( 'db_wl_ip' ) ? db_wl_ip() : '', $hlines, $epp ) );
			unset( $epp, $epp_in );

			if ( is_wp_error( $r ) && 'db_dr_unknown_outcome' === $r->get_error_code() ) {
				// Guide 9.4 step 4: find the order before doing anything else.
				db_dr_update( 'checkouts', array( 'id' => $id ), array( 'status' => 'needs_review', 'last_error' => 'AddOrder outcome unknown.' ) );
				$o     = db_dr_call( 'GetOrders', array( 'userid' => (int) $client, 'limitnum' => 5 ) );
				$found = is_wp_error( $o ) ? null : db_dr_match_order( $o, array_values( array_filter( array_merge( wp_list_pluck( $lines, 'd' ), wp_list_pluck( $hlines, 'd' ) ) ) ), $started - 600, $s['whmcs_tz'] );
				if ( $found ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$taken = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}db_dr_checkouts WHERE order_id = %d AND id <> %s", (int) $found['order_id'], $id ) );
					$found = $taken ? null : $found;
				}
				if ( ! $found ) {
					db_dr_alert( 'A checkout (' . $id . ') has an AddOrder with an unknown outcome and no matching order yet. Check WHMCS before the customer retries.' );
					db_dr_flash( 'We could not confirm your order yet. Our team has been told and will e-mail you. Please do not order these names again.' );
					return db_dr_url( 'cart' );
				}
				$r = array( 'orderid' => $found['order_id'], 'invoiceid' => $found['invoice_id'], 'domainids' => '' );
			} elseif ( is_wp_error( $r ) ) {
				db_dr_update( 'checkouts', array( 'id' => $id ), array( 'status' => 'failed', 'last_error' => $r->get_error_message() ) );
				db_dr_flash( db_dr_customer_wp_error( $r, true )->get_error_message() );
				return db_dr_url( 'checkout' );
			}
			if ( empty( $r['orderid'] ) || empty( $r['invoiceid'] ) ) {
				db_dr_update( 'checkouts', array( 'id' => $id ), array( 'status' => 'needs_review', 'last_error' => 'AddOrder returned no order or invoice ID.' ) );
				db_dr_alert( 'Checkout ' . $id . ': AddOrder answered without an order or invoice ID.' );
				db_dr_flash( 'We could not confirm your order yet. Our team has been told and will e-mail you.' );
				return db_dr_url( 'cart' );
			}
			db_dr_update(
				'checkouts',
				array( 'id' => $id ),
				array(
					'status'     => 'awaiting_payment',
					'order_id'   => (int) $r['orderid'],
					'invoice_id' => (int) $r['invoiceid'],
					'domain_ids' => mb_substr( (string) ( $r['domainids'] ?? '' ), 0, 250 ),
					'last_error' => '',
				)
			);
			$inv = db_dr_owned_invoice( (int) $r['invoiceid'], (int) $client );
			if ( ! is_wp_error( $inv ) ) {
				db_dr_update( 'checkouts', array( 'id' => $id ), array( 'total' => $inv['total'], 'balance' => $inv['balance'] ) );
				// WHMCS is the price authority. If its invoice differs from what the cart showed,
				// our cached price list is stale: refresh it, tell the customer and log it.
				if ( abs( $inv['subtotal'] - db_dr_cart_subtotal( $lines ) - db_dr_cart_subtotal( $hlines ) ) > 0.004 ) {
					db_dr_get_pricing( true );
					db_dr_flash( 'Prices were updated since you opened your cart. The amounts below are the current prices.', 'ok' );
					error_log( 'db-domainreg: invoice ' . (int) $r['invoiceid'] . ' subtotal ' . $inv['subtotal'] . ' differs from cart subtotal ' . ( db_dr_cart_subtotal( $lines ) + db_dr_cart_subtotal( $hlines ) ) . '; price list refreshed' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				}
			}
			db_dr_cart_save( array() );
			return db_dr_url( 'pay', array( 'checkout' => $id ) );
		} finally {
			db_dr_unlock( $lock );
		}
	}
}

/* ------------------------------------------------------- Record payments */

if ( ! function_exists( 'db_dr_record_payment' ) ) {
	/**
	 * Record a verified Stripe payment in WHMCS (guide 10.3). Shared by the
	 * return page, the webhook and the retry job; safe to call any number of times.
	 *
	 * @param string $pi_id PaymentIntent ID.
	 * @return string recorded | captured (will retry) | needs_review | failed | unknown
	 */
	function db_dr_record_payment( $pi_id ) {
		$row = db_dr_row( 'payments', 'pi_id', $pi_id );
		if ( ! $row ) {
			return 'unknown';
		}
		if ( 'recorded' === $row['status'] || 'needs_review' === $row['status'] ) {
			return $row['status'];
		}
		$lock = 'pay_' . $pi_id;
		if ( ! db_dr_lock( $lock ) ) {
			return 'captured'; // another request is recording it right now
		}
		try {
			$row = db_dr_row( 'payments', 'pi_id', $pi_id ); // fresh, now that we hold the lock
			if ( 'recorded' === $row['status'] || 'needs_review' === $row['status'] ) {
				return $row['status'];
			}
			// The browser never decides: read the PaymentIntent from Stripe.
			$pi = db_dr_stripe( 'GET', '/v1/payment_intents/' . rawurlencode( $pi_id ), array( 'expand' => array( 'latest_charge.balance_transaction' ) ) );
			if ( is_wp_error( $pi ) ) {
				return db_dr_payment_retry_later( $row, 'Stripe read failed.' );
			}
			if ( in_array( (string) ( $pi['status'] ?? '' ), array( 'canceled', 'requires_payment_method' ), true ) && 'created' === $row['status'] ) {
				return 'failed';
			}
			$why = db_dr_pi_matches( $pi, $row );
			if ( '' !== $why ) {
				if ( 'succeeded' === ( $pi['status'] ?? '' ) ) {
					db_dr_update( 'payments', array( 'id' => $row['id'] ), array( 'status' => 'needs_review', 'last_error' => 'PaymentIntent does not match: ' . $why ) );
					db_dr_alert( 'Payment ' . $pi_id . ' succeeded but does not match its invoice (' . $why . '). Refund or record it by hand.' );
					return 'needs_review';
				}
				return 'unknown'; // processing: the webhook will come back.
			}
			if ( 'created' === $row['status'] ) {
				db_dr_update( 'payments', array( 'id' => $row['id'] ), array( 'status' => 'captured', 'captured_at' => current_time( 'mysql', true ) ) );
				$row['status'] = 'captured';
			}
			if ( function_exists( 'db_dr_autopay_capture' ) ) {
				db_dr_autopay_capture( $pi, $row );
			}

			$tx = db_dr_call( 'GetTransactions', array( 'transid' => $pi_id ) );
			if ( is_wp_error( $tx ) ) {
				return db_dr_payment_retry_later( $row, $tx->get_error_message() );
			}
			$step = db_dr_payment_next_step( $row, db_dr_has_transaction( $tx, $pi_id ) );
			if ( 'mark_recorded' === $step ) {
				return db_dr_payment_mark_recorded( $row );
			}
			$ir = db_dr_call( 'GetInvoice', array( 'invoiceid' => (int) $row['invoice_id'] ) );
			if ( is_wp_error( $ir ) ) {
				return db_dr_payment_retry_later( $row, $ir->get_error_message() );
			}
			$inv  = db_dr_invoice( $ir );
			$step = db_dr_payment_next_step( $row, false, $inv );
			if ( 'review_status' === $step || 'review_amount' === $step ) {
				$why = 'review_status' === $step ? 'invoice is ' . $inv['status'] : 'invoice balance ' . $inv['balance'] . ' differs from the amount paid';
				db_dr_update( 'payments', array( 'id' => $row['id'] ), array( 'status' => 'needs_review', 'last_error' => $why ) );
				db_dr_alert( 'Payment ' . $pi_id . ' for invoice ' . $row['invoice_id'] . ' was not recorded: ' . $why . '. Refund or credit the customer by hand.' );
				return 'needs_review';
			}
			$s    = db_dr_settings();
			$fee  = isset( $pi['latest_charge']['balance_transaction']['fee'] ) ? round( (int) $pi['latest_charge']['balance_transaction']['fee'] / 100, 2 ) : 0;
			$paid = db_dr_call(
				'AddInvoicePayment',
				array(
					'invoiceid' => (int) $row['invoice_id'],
					'transid'   => $pi_id,
					'gateway'   => $s['payment_method'],
					'date'      => db_dr_whmcs_date( time(), $s['whmcs_tz'] ),
					'amount'    => number_format( (int) $row['amount_cents'] / 100, 2, '.', '' ),
					'fees'      => number_format( $fee, 2, '.', '' ),
					'noemail'   => 1,
				)
			);
			if ( is_wp_error( $paid ) ) {
				// Safe to retry later: GetTransactions runs first every time.
				return db_dr_payment_retry_later( $row, $paid->get_error_message() );
			}
			return db_dr_payment_mark_recorded( $row );
		} finally {
			db_dr_unlock( $lock );
		}
	}

	/**
	 * Mark a payment recorded, the checkout paid, and tell the customer.
	 *
	 * @param array<string,mixed> $row Payment row.
	 * @return string
	 */
	function db_dr_payment_mark_recorded( array $row ) {
		db_dr_update( 'payments', array( 'id' => $row['id'] ), array( 'status' => 'recorded', 'recorded_at' => current_time( 'mysql', true ), 'last_error' => '' ) );
		$co = db_dr_row( 'checkouts', 'id', $row['checkout_id'] );
		if ( $co && ! db_dr_paid_status( $co['status'] ) ) {
			db_dr_update( 'checkouts', array( 'id' => $co['id'] ), array( 'status' => 'paid', 'balance' => 0 ) );
			$cart  = json_decode( (string) $co['cart'], true );
			$names = db_dr_cart_reg_names( $cart );
			$xfers = function_exists( 'db_dr_cart_transfer_names' ) ? db_dr_cart_transfer_names( $cart ) : array();
			$what  = is_array( $cart ) && ! empty( $cart['what'] ) ? (string) $cart['what'] : '';
			$ref   = (int) $co['order_id'] ? 'order ' . (int) $co['order_id'] : 'invoice ' . (int) $co['invoice_id'];
			$body  = "Thank you. We received your payment of " . db_dr_money( (int) $row['amount_cents'] / 100 ) . ' for ' . $ref . ".\n\n"
				. ( $names
					? 'Names: ' . implode( ', ', $names ) . "\n\nRegistration usually completes within a few minutes. We will e-mail you if anything needs your attention.\n\n"
					: ( '' !== $what && ! $xfers ? $what . "\n\n" : '' ) )
				. ( $xfers ? 'Transfers: ' . implode( ', ', $xfers ) . "\n\nA transfer takes up to 5 to 7 days. If your current registrar e-mails you to approve it, approving it finishes it sooner.\n\n" : '' )
				. ( db_dr_cart_hosting_labels( $cart ) ? implode( "\n", db_dr_cart_hosting_labels( $cart ) ) . "\n\nYour hosting is set up after payment; you will find it in My hosting with a link to its control panel.\n\n" : '' )
				. "Details:\n" . db_dr_url( 'done', array( 'checkout' => $co['id'] ) );
			db_dr_mail( $co['email'], 'Payment received: ' . $ref, $body );
		}
		return 'recorded';
	}

	/**
	 * Keep a payment captured and try again in 5 minutes, for up to 2 hours (guide 10.3 step 6).
	 *
	 * @param array<string,mixed> $row Payment row.
	 * @param string              $why Reason (no personal data).
	 * @return string
	 */
	function db_dr_payment_retry_later( array $row, $why ) {
		$n     = (int) $row['attempts'] + 1;
		$since = strtotime( ( ! empty( $row['captured_at'] ) ? $row['captured_at'] : $row['created_at'] ) . ' UTC' );
		if ( $since && time() - $since > 2 * HOUR_IN_SECONDS ) {
			db_dr_update( 'payments', array( 'id' => $row['id'] ), array( 'status' => 'needs_review', 'attempts' => $n, 'last_error' => $why ) );
			db_dr_alert( 'Payment ' . $row['pi_id'] . ' could not be recorded in WHMCS after 2 hours: ' . $why );
			return 'needs_review';
		}
		db_dr_update( 'payments', array( 'id' => $row['id'] ), array( 'attempts' => $n, 'last_error' => $why ) );
		if ( ! wp_next_scheduled( 'db_dr_record_retry' ) ) {
			wp_schedule_single_event( time() + 5 * MINUTE_IN_SECONDS, 'db_dr_record_retry' );
		}
		return 'captured';
	}

	/**
	 * Stripe webhook events for this module (metadata type "domainreg"),
	 * called from db-stripe-block.php after the signature is verified.
	 *
	 * @param string              $type Event type.
	 * @param array<string,mixed> $pi   PaymentIntent object.
	 * @return string Log status.
	 */
	function db_dr_stripe_event( $type, array $pi ) {
		$id = (string) ( $pi['id'] ?? '' );
		if ( '' === $id || ! db_dr_row( 'payments', 'pi_id', $id ) ) {
			return 'ignored (unknown domain registration payment)';
		}
		if ( 'payment_intent.succeeded' === $type ) {
			return 'domain registration: ' . db_dr_record_payment( $id );
		}
		if ( 'payment_intent.payment_failed' === $type ) {
			$row = db_dr_row( 'payments', 'pi_id', $id );
			if ( $row && 'created' === $row['status'] ) {
				db_dr_update( 'payments', array( 'id' => $row['id'] ), array( 'last_error' => 'Card declined or payment failed; the customer can try again.' ) );
			}
			return 'domain registration: payment failed';
		}
		return 'ignored';
	}
}

add_action(
	'db_dr_record_retry',
	function () {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$ids = (array) $wpdb->get_col( "SELECT pi_id FROM {$wpdb->prefix}db_dr_payments WHERE status = 'captured' OR ( status = 'created' AND attempts > 0 ) ORDER BY updated_at ASC LIMIT 20" );
		foreach ( $ids as $pi ) {
			db_dr_record_payment( (string) $pi );
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$left = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}db_dr_payments WHERE status = 'captured' OR ( status = 'created' AND attempts > 0 )" );
		if ( $left && ! wp_next_scheduled( 'db_dr_record_retry' ) ) {
			wp_schedule_single_event( time() + 5 * MINUTE_IN_SECONDS, 'db_dr_record_retry' );
		}
	}
);

/* --------------------------------------------------------------- Views */

if ( ! function_exists( 'db_dr_view' ) ) {
	/**
	 * Render a checkout step, or null for the search view.
	 *
	 * @return string|null
	 */
	function db_dr_view() {
		$v = db_dr_current_view();
		switch ( $v ) {
			case 'cart':
				return db_dr_view_cart();
			case 'checkout':
				return db_dr_view_checkout();
			case 'pay':
				return db_dr_view_pay();
			case 'done':
				return db_dr_view_done();
		}
		$xv = apply_filters( 'db_dr_view_html', null, $v );
		if ( null !== $xv ) {
			return $xv;
		}
		if ( function_exists( 'db_dr_transfer_view' ) ) {
			$tv = db_dr_transfer_view( $v );
			if ( null !== $tv ) {
				return $tv;
			}
		}
		if ( function_exists( 'db_dr_hosting_view' ) ) {
			$hv = db_dr_hosting_view( $v );
			if ( null !== $hv ) {
				return $hv;
			}
		}
		return function_exists( 'db_dr_account_view' ) ? db_dr_account_view( $v ) : null;
	}

	/**
	 * Nonce field and action.
	 *
	 * @param string $action Action.
	 * @return string
	 */
	function db_dr_form_fields( $action ) {
		return wp_nonce_field( 'dbdr', '_dbdr', false, false ) . '<input type="hidden" name="dbdr_action" value="' . esc_attr( $action ) . '">';
	}

	/**
	 * Order summary box.
	 *
	 * @param array<int,array<string,string>> $rows    [label, amount].
	 * @param string                          $total   Total label value.
	 * @param string                          $button  Button / link HTML.
	 * @param string                          $note    Small print.
	 * @return string
	 */
	function db_dr_summary_html( array $rows, $total, $button, $note = '' ) {
		$h = '<aside class="dbdr-sum" aria-labelledby="dbdr-sum-h"><h2 id="dbdr-sum-h" class="dbdr-sum-h">Order summary</h2><dl class="dbdr-sum-rows">';
		foreach ( $rows as $r ) {
			$h .= '<div><dt>' . esc_html( $r[0] ) . '</dt><dd>' . esc_html( $r[1] ) . '</dd></div>';
		}
		$h .= '<div class="dbdr-sum-total"><dt>Total (USD)</dt><dd>' . esc_html( $total ) . '</dd></div></dl>' . $button;
		if ( '' !== $note ) {
			$h .= '<p class="dbdr-sum-note">' . $note . '</p>';
		}
		return $h . '<p class="dbdr-sum-trust">Secure payment by Stripe. Your name is registered with an ICANN-accredited registrar.</p>' . ( function_exists( 'db_dr_trust_html' ) ? db_dr_trust_html() : '' ) . '</aside>';
	}

	/**
	 * Cart view.
	 *
	 * @return string
	 */
	function db_dr_view_cart() {
		$h       = db_dr_steps_html( 'cart' ) . db_dr_flash_html() . '<h2 class="dbdr-h">Your cart</h2>';
		$trash   = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.800" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v6M14 11v6"/></svg>';
		$pricing = db_dr_get_pricing();
		if ( is_wp_error( $pricing ) ) {
			return $h . '<p class="dbdr-msg" role="alert">' . esc_html( db_dr_customer_wp_error( $pricing )->get_error_message() ) . '</p>';
		}
		list( $lines, $notes ) = db_dr_cart_validate( db_dr_cart(), $pricing );
		list( $hlines, $hnotes ) = function_exists( 'db_dr_cart_hosting_lines' ) ? db_dr_cart_hosting_lines() : array( array(), array() );
		foreach ( array_merge( $notes, $hnotes ) as $n ) {
			$h .= '<p class="dbdr-flash dbdr-flash--error" role="alert">' . esc_html( $n ) . '</p>';
		}
		if ( ! $lines && ! $hlines ) {
			return $h . '<div class="dbdr-empty"><p>Your cart is empty.</p><a class="dbdr-btn" href="' . esc_url( db_dr_url() ) . '">Search for a domain</a></div>';
		}
		$h .= '<div class="dbdr-cols"><form class="dbdr-cart" method="post" action="' . esc_url( db_dr_url( 'cart' ) ) . '">' . db_dr_form_fields( 'update' ) . '<input type="hidden" name="privacy_sent" value="1"><ul class="dbdr-lines">';
		foreach ( $hlines as $hl ) {
			$hid = 'dbdr-hc-' . (int) $hl['i'];
			$h  .= '<li class="dbdr-line dbdr-line--h"><div class="dbdr-line-top"><span class="dbdr-name">' . esc_html( $hl['name'] ) . ' <small>hosting' . ( '' !== $hl['d'] ? ' for ' . esc_html( $hl['d'] ) : '' ) . '</small></span><span class="dbdr-price">' . esc_html( db_dr_money( $hl['price'] ) ) . '</span></div>'
				. '<div class="dbdr-line-opts"><label for="' . esc_attr( $hid ) . '">Billing</label> <select id="' . esc_attr( $hid ) . '" name="hcycle[' . (int) $hl['i'] . ']" onchange="this.form.submit()">';
			foreach ( $hl['cycles'] as $c => $p ) {
				$h .= '<option value="' . esc_attr( $c ) . '"' . selected( $c, $hl['c'], false ) . '>' . esc_html( db_dr_cycles()[ $c ][0] . ' — ' . db_dr_money( $p ) . ( db_dr_cycles()[ $c ][1] > 1 ? ' (' . db_dr_money( $p / db_dr_cycles()[ $c ][1] ) . '/mo)' : '' ) ) . '</option>';
			}
			$h .= '</select><span class="dbdr-renew">Renews at the same price</span><button type="submit" class="dbck-rm" name="remove_h" value="' . (int) $hl['i'] . '">' . $trash . '<span class="screen-reader-text">Remove ' . esc_html( $hl['name'] ) . '</span></button></div></li>';
		}
		foreach ( $lines as $l ) {
			$d = $l['d'];
			if ( isset( $l['k'] ) && 't' === $l['k'] ) {
				$h .= '<li class="dbdr-line dbdr-line--t"><div class="dbdr-line-top"><span class="dbdr-name">' . esc_html( $d ) . ' <small>transfer</small></span><span class="dbdr-price">' . esc_html( db_dr_money( $l['price'] ) ) . '</span></div>'
					. '<div class="dbdr-line-opts"><span class="dbdr-renew">Adds 1 year to the expiry date' . ( null !== $l['renew'] ? '. Renews at ' . esc_html( db_dr_money( $l['renew'] ) ) . '/yr' : '' ) . '</span>'
					. '<span class="dbdr-nudge">You will enter the authorisation code at checkout.</span>'
					. '<button type="submit" class="dbck-rm" name="remove" value="' . esc_attr( $d ) . '">' . $trash . '<span class="screen-reader-text">Remove ' . esc_html( $d ) . '</span></button></div></li>';
				continue;
			}
			$sid = 'dbdr-y-' . md5( $d );
			$h  .= '<li class="dbdr-line"><div class="dbdr-line-top"><span class="dbdr-name">' . esc_html( $d ) . '</span><span class="dbdr-price">' . esc_html( db_dr_money( $l['price'] ) ) . '</span></div>'
				. '<div class="dbdr-line-opts"><label for="' . esc_attr( $sid ) . '">Term</label> <select id="' . esc_attr( $sid ) . '" name="years[' . esc_attr( $d ) . ']" onchange="this.form.submit()">';
			foreach ( $l['prices'] as $y => $p ) {
				$per = round( $p / $y, 2 );
				$h  .= '<option value="' . (int) $y . '"' . selected( (int) $y, (int) $l['y'], false ) . '>' . (int) $y . ' year' . ( 1 === (int) $y ? '' : 's' ) . ' — ' . esc_html( db_dr_money( $p ) ) . ( $y > 1 ? ' (' . esc_html( db_dr_money( $per ) ) . '/yr)' : '' ) . '</option>';
			}
			$h .= '</select>';
			if ( null !== $l['renew'] ) {
				$h .= '<span class="dbdr-renew">Renews at ' . esc_html( db_dr_money( $l['renew'] ) ) . '/yr</span>';
			}
			$maxy = (int) max( $l['years'] );
			if ( $maxy > (int) $l['y'] ) {
				$h .= '<span class="dbdr-nudge">Register for ' . $maxy . ' years and you will not need to renew until ' . (int) ( gmdate( 'Y' ) + $maxy ) . '.</span>';
			}
			$h .= '<button type="submit" class="dbck-rm" name="remove" value="' . esc_attr( $d ) . '">' . $trash . '<span class="screen-reader-text">Remove ' . esc_html( $d ) . '</span></button></div>';
			if ( $l['privacy_ok'] ) {
				$h .= '<label class="dbdr-addon"><input type="checkbox" name="privacy[' . esc_attr( $d ) . ']" value="1"' . checked( 1, (int) $l['p'], false ) . ' onchange="this.form.submit()"> <span><strong>Privacy protection</strong><ul><li><b>Keeps your name, address, e-mail and phone</b> out of the public WHOIS directory.</li><li><b>Cuts spam and sales calls</b> that follow a new registration.</li></ul><small>Any charge is shown on the review step before you pay.</small></span></label>';
			}
			$h .= '</li>';
		}
		$h .= '</ul><noscript><button type="submit" class="dbdr-btn dbdr-btn--ghost">Update cart</button></noscript>'
			. '<p class="dbdr-more"><a href="' . esc_url( db_dr_url() ) . '">Search for another domain</a></p></form>';
		$sub   = round( db_dr_cart_subtotal( $lines ) + db_dr_cart_subtotal( $hlines ), 2 );
		$rows  = array();
		if ( $lines ) {
			$rows[] = array( count( $lines ) . ' domain' . ( 1 === count( $lines ) ? '' : 's' ), db_dr_money( db_dr_cart_subtotal( $lines ) ) );
		}
		if ( $hlines ) {
			$rows[] = array( count( $hlines ) . ' hosting plan' . ( 1 === count( $hlines ) ? '' : 's' ), db_dr_money( db_dr_cart_subtotal( $hlines ) ) );
		}
		$rows[] = array( 'Taxes', 'Calculated at review' );
		$email = db_dr_customer_email();
		$btn   = '<a class="dbdr-btn dbdr-btn--full" href="' . esc_url( '' !== $email ? db_dr_url( 'checkout' ) : db_dr_signin_url( 'checkout' ) ) . '">' . ( '' !== $email ? 'Continue to checkout' : 'Sign in to check out' ) . '</a>';
		$h    .= db_dr_summary_html( $rows, db_dr_money( $sub ), $btn, '' !== $email ? '' : 'New here? Signing in creates your free account with a 6-digit e-mail code. No password.' ) . '</div>';
		// Phones: the total and the way forward stay in reach at the bottom of the screen.
		$h    .= '<p class="dbck-tax">Subtotal in US dollars. It does not include applicable taxes.</p>'
			. '<div class="dbck-help"><span class="dbck-help-i" aria-hidden="true">&#10003;</span><div><strong>Questions before you pay?</strong><p>Reply to any e-mail from us or use the contact page, and a person answers. <a href="' . esc_url( db_rf_link( 'billing-help' ) ) . '">Contact us</a></p></div></div>'
			. '<div class="dbck-bar"><a class="dbdr-btn" href="' . esc_url( '' !== $email ? db_dr_url( 'checkout' ) : db_dr_signin_url( 'checkout' ) ) . '">Ready for checkout ' . esc_html( db_dr_money( $sub ) ) . '</a></div>';
		if ( function_exists( 'db_dr_cart_remember' ) ) {
			db_dr_cart_remember( db_dr_cart() );
		}
		$reg_lines = array_values( array_filter( $lines, function ( $l ) { return empty( $l['k'] ); } ) );
		if ( $reg_lines && function_exists( 'db_dr_bundle_html' ) ) {
			$h .= db_dr_bundle_html( $reg_lines, $pricing );
		}
		if ( $lines && ! $hlines && function_exists( 'db_dr_hosting_upsell_html' ) ) {
			$h .= db_dr_hosting_upsell_html( $lines[0]['d'] );
		}
		return $h;
	}

	/**
	 * Details view.
	 *
	 * @return string
	 */
	function db_dr_view_checkout() {
		$email = db_dr_customer_email();
		if ( '' === $email ) {
			return db_dr_steps_html( 'signin' ) . '<h2 class="dbdr-h">Sign in to check out</h2><p>We will bring you straight back here.</p><a class="dbdr-btn" href="' . esc_url( db_dr_signin_url( 'checkout' ) ) . '">Sign in or create an account</a>';
		}
		$pricing = db_dr_get_pricing();
		if ( is_wp_error( $pricing ) ) {
			return db_dr_steps_html( 'checkout' ) . '<p class="dbdr-msg" role="alert">' . esc_html( db_dr_customer_wp_error( $pricing )->get_error_message() ) . '</p>';
		}
		list( $lines, ) = db_dr_cart_validate( db_dr_cart(), $pricing );
		list( $hlines, ) = function_exists( 'db_dr_cart_hosting_lines' ) ? db_dr_cart_hosting_lines() : array( array(), array() );
		if ( ! $lines && ! $hlines ) {
			return db_dr_steps_html( 'cart' ) . '<div class="dbdr-empty"><p>Your cart is empty.</p><a class="dbdr-btn" href="' . esc_url( db_dr_url() ) . '">Search for a domain</a></div>';
		}
		$s      = db_dr_settings();
		$row    = db_dr_client_row( $email );
		$linked = $row && 'done' === db_dr_client_next_step( $row );
		$f      = function ( $name, $label, $type = 'text', $req = true, $auto = '', $extra = '' ) {
			return '<p class="dbdr-field"><label for="dbdr-' . esc_attr( $name ) . '">' . esc_html( $label ) . ( $req ? ' <span aria-hidden="true">*</span>' : ' <span class="dbdr-opt">(optional)</span>' ) . '</label>'
				. '<input id="dbdr-' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" type="' . esc_attr( $type ) . '"' . ( $req ? ' required' : '' ) . ( '' !== $auto ? ' autocomplete="' . esc_attr( $auto ) . '"' : '' ) . $extra . '></p>';
		};

		$h  = db_dr_steps_html( 'checkout' ) . db_dr_flash_html() . '<h2 class="dbdr-h">Registrant details</h2>';
		$h .= '<div class="dbdr-cols"><form class="dbdr-details" method="post" action="' . esc_url( db_dr_url( 'checkout' ) ) . '">' . db_dr_form_fields( 'checkout' );
		$h .= '<p class="dbdr-signed">Signed in as <strong>' . esc_html( $email ) . '</strong>.</p>';
		if ( $linked ) {
			$h .= '<p>Your names will be registered with the contact details on your account.</p>';
		} else {
			$h .= '<fieldset class="dbdr-fs"><legend>Registrant contact</legend><p class="dbdr-help">The legal owner of the names. Registries require accurate details; we keep them private where the extension allows.</p><div class="dbdr-grid">'
				. $f( 'firstname', 'First name', 'text', true, 'given-name', ' maxlength="60"' )
				. $f( 'lastname', 'Last name', 'text', true, 'family-name', ' maxlength="60"' )
				. $f( 'companyname', 'Company', 'text', false, 'organization', ' maxlength="100"' )
				. $f( 'address1', 'Address', 'text', true, 'address-line1', ' maxlength="100"' )
				. $f( 'address2', 'Apartment, suite', 'text', false, 'address-line2', ' maxlength="100"' )
				. $f( 'city', 'City', 'text', true, 'address-level2', ' maxlength="60"' )
				. $f( 'state', 'State or province', 'text', true, 'address-level1', ' maxlength="60"' )
				. $f( 'postcode', 'Postal code', 'text', true, 'postal-code', ' maxlength="20"' );
			$h .= '<p class="dbdr-field"><label for="dbdr-country">Country <span aria-hidden="true">*</span></label><select id="dbdr-country" name="country" required autocomplete="country"><option value="">Choose…</option>';
			foreach ( db_dr_countries() as $code => $name ) {
				$h .= '<option value="' . esc_attr( $code ) . '"' . selected( $code, 'CA', false ) . '>' . esc_html( $name ) . '</option>';
			}
			$h .= '</select></p>'
				. '<p class="dbdr-field dbdr-phone"><span class="dbdr-lab" id="dbdr-ph-l">Phone <span aria-hidden="true">*</span></span><span class="dbdr-ph"><input aria-labelledby="dbdr-ph-l" aria-label="Country code" name="phone_cc" value="+1" inputmode="tel" maxlength="5" required class="dbdr-cc"><input aria-labelledby="dbdr-ph-l" aria-label="Phone number" name="phone" type="tel" autocomplete="tel-national" maxlength="25" required></span></p>'
				. $f( 'tax_id', 'Tax ID', 'text', false, '', ' maxlength="40"' )
				. '</div></fieldset>';
		}
		$xfer = array_values( array_filter( $lines, function ( $l ) { return isset( $l['k'] ) && 't' === $l['k']; } ) );
		if ( $xfer ) {
			$h .= '<fieldset class="dbdr-fs"><legend>Authorisation codes</legend><p class="dbdr-help">Your current registrar gives you a code for each name (also called an EPP or transfer code). '
				. '<a href="' . esc_url( db_dr_url( 'transfer' ) ) . '#dbdr-godaddy" target="_blank" rel="noopener">How to get it from GoDaddy</a>. We pass each code to the registry and do not keep it.</p>';
			foreach ( $xfer as $i => $l ) {
				$h .= '<p class="dbdr-field"><label for="dbdr-epp-' . (int) $i . '">Code for ' . esc_html( $l['d'] ) . ' <span aria-hidden="true">*</span></label>'
					. '<input id="dbdr-epp-' . (int) $i . '" name="epp[' . esc_attr( $l['d'] ) . ']" type="text" required maxlength="64" autocomplete="off" autocapitalize="off" spellcheck="false"></p>';
			}
			$h .= '<p class="dbdr-help">Transferred names keep their current name servers, so your website and e-mail keep working.</p></fieldset>';
		}
		$own = '';
		$h  .= '<fieldset class="dbdr-fs"><legend>Name servers' . ( $xfer ? ' for new registrations' : '' ) . '</legend>'
			. '<label class="dbdr-radio"><input type="radio" name="ns_mode" value="ours" checked> <span>Use Domain Brothers name servers (recommended). Point the name anywhere later.</span></label>'
			. '<label class="dbdr-radio"><input type="radio" name="ns_mode" value="own"> <span>Use my own name servers</span></label>'
			. '<p class="dbdr-field"><label for="dbdr-ns">Your name servers, one per line</label><textarea id="dbdr-ns" name="ns" rows="3" placeholder="ns1.example.com&#10;ns2.example.com">' . esc_textarea( $own ) . '</textarea></p></fieldset>';
		if ( in_array( '.ca', wp_list_pluck( array_filter( $lines, function ( $l ) { return empty( $l['k'] ); } ), 'tld' ), true ) ) {
			$h .= '<fieldset class="dbdr-fs"><legend>.ca requirements (CIRA)</legend><p class="dbdr-help">.ca names are for Canadians and Canadian organisations.</p>'
				. '<p class="dbdr-field"><label for="dbdr-calt">Registrant legal type <span aria-hidden="true">*</span></label><select id="dbdr-calt" name="ca_legal_type" required><option value="">Choose…</option>';
			foreach ( db_dr_ca_legal_types() as $v => $label ) {
				$h .= '<option value="' . esc_attr( $v ) . '">' . esc_html( $label ) . '</option>';
			}
			$h .= '</select></p><label class="dbdr-check"><input type="checkbox" name="ca_agree" value="1" required> <span>I accept the <a href="https://www.cira.ca/en/resources/documents/domains/registrant-agreement/" target="_blank" rel="noopener">CIRA registrant agreement</a>.</span></label>'
				. '<label class="dbdr-check"><input type="checkbox" name="ca_whois_optout" value="1" checked> <span>Keep my details out of the public .ca WHOIS (individuals).</span></label></fieldset>';
		}
		if ( ! $row || empty( $row['autopay'] ) ) {
			$h .= '<label class="dbdr-check dbdr-autopay"><input type="checkbox" name="autopay" value="1"> <span><strong>Renew automatically.</strong> Save my card and charge it for renewals of my domains at the renewal price shown. You e-mail me before every charge, and I can turn this off at any time in My domains.</span></label>';
		} else {
			$h .= '<p class="dbdr-help">Automatic renewal payments are on for your account. Change this in <a href="' . esc_url( db_dr_url( 'domains' ) ) . '">My domains</a>.</p>';
		}
		$h .= '<p class="dbdr-help"><strong>No refunds:</strong> domain registrations, renewals and transfers are final once paid. See the <a href="' . esc_url( home_url( '/refund-policy/' ) ) . '" target="_blank" rel="noopener">refund policy</a>.</p>';
		$h .= '<label class="dbdr-check dbdr-agree"><input type="checkbox" name="agree" value="1" required> <span>I agree to the <a href="' . esc_url( home_url( '/terms-of-use/' ) ) . '" target="_blank" rel="noopener">Domain Brothers terms</a> and the registrar\'s registration agreement, and I have read the <a href="https://www.icann.org/resources/pages/benefits-2013-09-16-en" target="_blank" rel="noopener">registrant benefits and responsibilities</a>.</span></label>';
		$h .= '<button type="submit" class="dbdr-btn dbdr-btn--full">Review and pay</button>';
		if ( ! db_dr_is_on() ) {
			$h .= '<p class="dbdr-help">Preview: placing an order is blocked while registration is switched off.</p>';
		}
		$h   .= '</form>';
		$rows = array();
		foreach ( $lines as $l ) {
			if ( isset( $l['k'] ) && 't' === $l['k'] ) {
				$rows[] = array( $l['d'] . ' (transfer, +1 yr)', db_dr_money( $l['price'] ) );
				continue;
			}
			$rows[] = array( $l['d'] . ' (' . $l['y'] . ' yr' . ( 1 === (int) $l['y'] ? '' : 's' ) . ( $l['p'] ? ', privacy' : '' ) . ')', db_dr_money( $l['price'] ) );
		}
		foreach ( $hlines as $hl ) {
			$rows[] = array( $hl['name'] . ' hosting (' . strtolower( db_dr_cycles()[ $hl['c'] ][0] ) . ')', db_dr_money( $hl['price'] ) );
		}
		$rows[] = array( 'Taxes', 'Calculated next' );
		$h     .= db_dr_summary_html( $rows, db_dr_money( db_dr_cart_subtotal( $lines ) + db_dr_cart_subtotal( $hlines ) ), '<a class="dbdr-link" href="' . esc_url( db_dr_url( 'cart' ) ) . '">Edit cart</a>' ) . '</div>';
		return $h;
	}

	/**
	 * The signed-in customer's checkout from ?checkout=, or an error message.
	 *
	 * @return array<string,mixed>|string
	 */
	function db_dr_my_checkout() {
		$email = db_dr_customer_email();
		$id    = isset( $_GET['checkout'] ) ? sanitize_text_field( wp_unslash( $_GET['checkout'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( '' === $email ) {
			return '<p>Sign in to see your order.</p><a class="dbdr-btn" href="' . esc_url( add_query_arg( array( 'auth' => 'signin', 'next' => rawurlencode( db_dr_url( isset( $_GET['view'] ) && 'pay' === $_GET['view'] ? 'pay' : 'done', preg_match( '/^[0-9a-f\-]{36}$/', $id ) ? array( 'checkout' => $id ) : array() ) ) ), home_url( '/my-wishlist/' ) ) ) . '">Sign in</a>';
		}
		$co = preg_match( '/^[0-9a-f\-]{36}$/', $id ) ? db_dr_row( 'checkouts', 'id', $id ) : null;
		if ( ! $co || 0 !== strcasecmp( $co['email'], $email ) ) {
			return '<p class="dbdr-msg" role="alert">We could not find that order.</p>';
		}
		return $co;
	}

	/**
	 * Payment view.
	 *
	 * @return string
	 */
	function db_dr_view_pay() {
		$h  = db_dr_steps_html( 'pay' ) . db_dr_flash_html();
		$co = db_dr_my_checkout();
		if ( is_string( $co ) ) {
			return $h . $co;
		}
		if ( db_dr_paid_status( $co['status'] ) ) {
			return $h . '<p>This order is paid. <a href="' . esc_url( db_dr_url( 'done', array( 'checkout' => $co['id'] ) ) ) . '">See your order</a>.</p>';
		}
		$inv = db_dr_owned_invoice( (int) $co['invoice_id'], (int) $co['client_id'] );
		if ( is_wp_error( $inv ) ) {
			return $h . '<p class="dbdr-msg" role="alert">' . esc_html( $inv->get_error_message() ) . '</p>';
		}
		if ( 'Paid' === $inv['status'] ) {
			return $h . '<p>This order is paid. <a href="' . esc_url( db_dr_url( 'done', array( 'checkout' => $co['id'] ) ) ) . '">See your order</a>.</p>';
		}
		if ( 'Unpaid' !== $inv['status'] || $inv['balance'] <= 0 ) {
			return $h . '<p class="dbdr-msg" role="alert">This order can no longer be paid online. Please contact Domain Brothers support.</p>';
		}
		$pending = db_dr_pending_payment( $co );
		if ( '' !== $pending ) {
			return $h . '<div class="dbdr-done"><h2 class="dbdr-h">' . ( 'processing' === $pending ? 'Your payment is processing' : 'Payment received' ) . '</h2><p>We are confirming order ' . (int) $co['order_id'] . '. You do not need to pay again; we will e-mail ' . esc_html( $co['email'] ) . ' when it is confirmed.</p><a class="dbdr-link" href="' . esc_url( db_dr_url( 'done', array( 'checkout' => $co['id'] ) ) ) . '">Check the status</a></div>';
		}
		if ( ! db_dr_is_on() ) {
			return $h . '<p class="dbdr-msg" role="alert">Online payment is paused right now. Please try again later or contact Domain Brothers support.</p>';
		}
		$cents = db_dr_cents( $inv['balance'] );
		$pay   = db_dr_payment_intent( $co, $inv, $cents );
		if ( is_wp_error( $pay ) ) {
			return $h . '<p class="dbdr-msg" role="alert">' . esc_html( $pay->get_error_message() ) . '</p>';
		}
		$rows = array();
		foreach ( $inv['items'] as $it ) {
			$rows[] = array( db_dr_invoice_line_label( $it['description'] ), db_dr_money( $it['amount'] ) );
		}
		if ( $inv['tax'] > 0 ) {
			$rows[] = array( 'Tax', db_dr_money( $inv['tax'] ) );
		}
		if ( abs( $inv['balance'] - $inv['total'] ) > 0.001 ) {
			$rows[] = array( 'Already paid', db_dr_money( $inv['total'] - $inv['balance'] ) );
		}
		$pub = function_exists( 'db_stripe_keys' ) ? (string) db_stripe_keys()['pub'] : '';
		$ret = db_dr_url( 'done', array( 'checkout' => $co['id'] ) );
		$h  .= '<h2 class="dbdr-h">Review and pay</h2><div class="dbdr-cols"><form id="dbdr-pay" class="dbdr-payform"><p class="dbdr-help">' . ( (int) $co['order_id'] ? 'Order ' . (int) $co['order_id'] : 'Invoice ' . (int) $inv['id'] ) . '. Pay by card, Apple Pay or Google Pay.' . ( function_exists( 'db_dr_autopay_on' ) && db_dr_autopay_on( $co['email'] ) ? ' Your card will be saved for automatic renewals; you can turn that off in My domains.' : '' ) . '</p>'
			. '<div id="dbdr-pe" class="dbdr-pe"><p class="dbdr-help">Loading secure payment form…</p></div>'
			. '<button id="dbdr-paybtn" type="submit" class="dbdr-btn dbdr-btn--full" disabled>Pay ' . esc_html( db_dr_money( $cents / 100 ) ) . '</button>'
			. '<p id="dbdr-payerr" class="dbdr-msg" role="alert" hidden></p></form>'
			. db_dr_summary_html( $rows, db_dr_money( $inv['balance'] ), '', 'Prices in US dollars. Names renew yearly at the renewal price unless you turn auto-renew off.' ) . '</div>';
		$cfg = wp_json_encode( array( 'pk' => $pub, 'cs' => $pay['client_secret'], 'ret' => $ret, 'email' => $co['email'] ) );
		$h  .= '<script src="https://js.stripe.com/v3/" data-no-delay></script>'
			. '<script data-no-delay>(function(){var c=' . $cfg . ';function go(){if(!window.Stripe){return setTimeout(go,150);}var s=Stripe(c.pk),el=s.elements({clientSecret:c.cs,appearance:{theme:"stripe",variables:{colorPrimary:"#0b1f3a",borderRadius:"8px"}}}),pe=el.create("payment",{defaultValues:{billingDetails:{email:c.email}}});document.getElementById("dbdr-pe").innerHTML="";pe.mount("#dbdr-pe");var b=document.getElementById("dbdr-paybtn"),er=document.getElementById("dbdr-payerr");pe.on("ready",function(){b.disabled=false;});document.getElementById("dbdr-pay").addEventListener("submit",function(e){e.preventDefault();b.disabled=true;er.hidden=true;s.confirmPayment({elements:el,confirmParams:{return_url:c.ret,receipt_email:c.email}}).then(function(r){if(r.error){er.textContent=r.error.type==="card_error"||r.error.type==="validation_error"?r.error.message:"The payment did not go through. Please try again.";er.hidden=false;b.disabled=false;}});});}go();})();</script>';
		return $h;
	}

	/**
	 * Whether this checkout already has a payment in flight (fix for double charges):
	 * a recorded, captured or review payment, or a PaymentIntent that succeeded or
	 * is still processing.
	 *
	 * @param array<string,mixed> $co Checkout row.
	 * @return string '' | 'received' | 'processing'
	 */
	function db_dr_pending_payment( array $co ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT pi_id, status FROM {$wpdb->prefix}db_dr_payments WHERE checkout_id = %s AND status <> 'canceled' ORDER BY created_at DESC LIMIT 5", $co['id'] ), ARRAY_A );
		foreach ( $rows as $r ) {
			if ( in_array( $r['status'], array( 'captured', 'recorded', 'needs_review' ), true ) ) {
				return 'received';
			}
			$pi = db_dr_stripe( 'GET', '/v1/payment_intents/' . rawurlencode( $r['pi_id'] ) );
			if ( is_wp_error( $pi ) ) {
				return 'processing'; // cannot tell: safer not to offer a second payment
			}
			if ( 'succeeded' === ( $pi['status'] ?? '' ) ) {
				db_dr_record_payment( $r['pi_id'] );
				return 'received';
			}
			if ( 'processing' === ( $pi['status'] ?? '' ) ) {
				return 'processing';
			}
		}
		return '';
	}

	/**
	 * Create or reuse the PaymentIntent for this invoice and amount (30 minutes).
	 *
	 * @param array<string,mixed> $co    Checkout row.
	 * @param array<string,mixed> $inv   Invoice.
	 * @param int                 $cents Amount (the current balance).
	 * @return array{client_secret:string,pi_id:string}|WP_Error
	 */
	function db_dr_payment_intent( array $co, array $inv, $cents ) {
		global $wpdb;
		$mode = function_exists( 'db_stripe_mode' ) ? db_stripe_mode() : 'test';
		$mode = 'live' === $mode ? 'live' : 'test';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$old = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}db_dr_payments WHERE invoice_id = %d AND amount_cents = %d AND mode = %s AND status = 'created' AND created_at > %s ORDER BY created_at DESC LIMIT 1", (int) $inv['id'], (int) $cents, $mode, gmdate( 'Y-m-d H:i:s', time() - 30 * MINUTE_IN_SECONDS ) ), ARRAY_A );
		// Automatic renewals: the customer opted in, so this payment also saves the card.
		$cus = function_exists( 'db_dr_autopay_customer' ) ? db_dr_autopay_customer( $co['email'], $mode ) : '';
		if ( $old ) {
			$pi = db_dr_stripe( 'GET', '/v1/payment_intents/' . rawurlencode( $old['pi_id'] ) );
			// Reuse only if it saves the card exactly when the customer expects it to.
			if ( ! is_wp_error( $pi ) && ! empty( $pi['client_secret'] ) && in_array( $pi['status'], array( 'requires_payment_method', 'requires_confirmation', 'requires_action' ), true ) && ( '' !== $cus ) === ! empty( $pi['customer'] ) ) {
				return array( 'client_secret' => (string) $pi['client_secret'], 'pi_id' => (string) $pi['id'] );
			}
		}
		// The amount changed (tax, credit): cancel this checkout's older open PaymentIntents first.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$stale = (array) $wpdb->get_col( $wpdb->prepare( "SELECT pi_id FROM {$wpdb->prefix}db_dr_payments WHERE checkout_id = %s AND status = 'created' AND amount_cents <> %d", $co['id'], (int) $cents ) );
		foreach ( $stale as $sp ) {
			$c = db_dr_stripe( 'POST', '/v1/payment_intents/' . rawurlencode( $sp ) . '/cancel' );
			if ( ! is_wp_error( $c ) && 'canceled' === ( $c['status'] ?? '' ) ) {
				db_dr_update( 'payments', array( 'pi_id' => $sp ), array( 'status' => 'canceled' ) );
			}
		}
		$body = array(
			'amount'                             => (int) $cents,
			'currency'                           => 'usd',
			'automatic_payment_methods[enabled]' => 'true',
			'receipt_email'                      => $co['email'],
			'description'                        => 'Domain Brothers, invoice ' . (int) $inv['id'],
			'metadata[type]'                     => 'domainreg',
			'metadata[whmcs_invoice_id]'         => (string) (int) $inv['id'],
			'metadata[whmcs_order_id]'           => (string) (int) $co['order_id'],
			'metadata[checkout_id]'              => $co['id'],
		);
		if ( '' !== $cus ) {
			$body['customer']           = $cus;
			$body['setup_future_usage'] = 'off_session';
		}
		$pi = db_dr_stripe( 'POST', '/v1/payment_intents', $body, 'dbdr-' . $co['id'] . '-' . (int) $cents . '-' . (int) floor( time() / 1800 ) . ( '' !== $cus ? '-s' : '' ) );
		if ( is_wp_error( $pi ) || empty( $pi['id'] ) || empty( $pi['client_secret'] ) ) {
			return is_wp_error( $pi ) ? $pi : new WP_Error( 'db_dr_stripe', 'We could not start the payment. Please try again.' );
		}
		$now = current_time( 'mysql', true );
		db_dr_ensure_tables();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query(
			$wpdb->prepare(
				"INSERT IGNORE INTO {$wpdb->prefix}db_dr_payments (checkout_id, email, invoice_id, pi_id, mode, amount_cents, status, created_at, updated_at) VALUES (%s, %s, %d, %s, %s, %d, 'created', %s, %s)", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$co['id'],
				$co['email'],
				(int) $inv['id'],
				(string) $pi['id'],
				$mode,
				(int) $cents,
				$now,
				$now
			)
		);
		if ( ! db_dr_row( 'payments', 'pi_id', (string) $pi['id'] ) ) {
			// Without our row a payment could never be recorded: do not let the customer pay.
			db_dr_stripe( 'POST', '/v1/payment_intents/' . rawurlencode( (string) $pi['id'] ) . '/cancel' );
			db_dr_alert( 'A domain registration payment could not be saved (database error), so it was cancelled before payment.' );
			return new WP_Error( 'db_dr_db', 'We could not start the payment. Please try again in a minute.' );
		}
		return array( 'client_secret' => (string) $pi['client_secret'], 'pi_id' => (string) $pi['id'] );
	}

	/**
	 * Confirmation view. Payment is confirmed from Stripe on the server, never from the URL.
	 *
	 * @return string
	 */
	function db_dr_view_done() {
		$co = db_dr_my_checkout();
		if ( is_string( $co ) ) {
			return db_dr_steps_html( 'done' ) . $co;
		}
		$pi_id = isset( $_GET['payment_intent'] ) ? sanitize_text_field( wp_unslash( $_GET['payment_intent'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$state = db_dr_paid_status( $co['status'] ) ? 'recorded' : '';
		if ( '' === $state && preg_match( '/^pi_[A-Za-z0-9]{8,60}$/', $pi_id ) ) {
			$row = db_dr_row( 'payments', 'pi_id', $pi_id );
			if ( $row && $row['checkout_id'] === $co['id'] ) {
				$state = db_dr_record_payment( $pi_id );
			}
		}
		$cart  = json_decode( (string) $co['cart'], true );
		$xfers = db_dr_cart_transfer_names( $cart );
		$names = array_merge( db_dr_cart_reg_names( $cart ), array_map( function ( $n ) { return $n . ' (transfer)'; }, $xfers ), db_dr_cart_hosting_labels( $cart ) );
		$what  = is_array( $cart ) && ! empty( $cart['what'] ) ? (string) $cart['what'] : '';
		$list  = '<ul class="dbdr-done-list">';
		foreach ( $names ? $names : array( $what ) as $n ) {
			$list .= '' !== $n ? '<li>' . esc_html( $n ) . '</li>' : '';
		}
		$list .= '</ul>';
		$ref   = (int) $co['order_id'] ? 'Order ' . (int) $co['order_id'] : 'Invoice ' . (int) $co['invoice_id'];
		if ( 'recorded' === $state ) {
			$next = '<ol class="dbdr-done-next">'
				. ( $names ? '<li><div><strong>We register your names</strong><span>Usually within a few minutes. We e-mail you when each one is done.</span></div></li>' : '' )
				. '<li><div><strong>Your receipt</strong><span>Sent to ' . esc_html( $co['email'] ) . ' and kept under Invoices in your account.</span></div></li>'
				. '<li><div><strong>Manage everything in My domains</strong><span>Name servers, DNS records, contact details, auto-renew and transfer codes.</span></div></li>'
				. '</ol>';
			return db_dr_steps_html( 'done' ) . '<div class="dbdr-done"><span class="dbdr-done-mark" aria-hidden="true"><svg viewBox="0 0 24 24" width="30" height="30"><path d="M5 12.500l4.500 4.500L19 7.500" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg></span><h2 class="dbdr-h">Thank you, your payment is complete</h2><p>' . esc_html( $ref ) . ( $names ? ( $xfers ? '. Your order:' : '. We are registering:' ) : ':' ) . '</p>' . $list
				. '<p>' . ( $names ? 'Registration usually completes within a few minutes. ' : '' ) . 'A receipt is on its way to ' . esc_html( $co['email'] ) . '.</p>'
				. $next
				. ( $xfers ? '<p class="dbdr-help">Transfers take up to 5 to 7 days. Your current registrar may e-mail you to approve the transfer; approving it finishes sooner. Follow each one in My domains.</p>' : '' )
				. '<p class="dbdr-next"><a class="dbdr-btn" href="' . esc_url( db_dr_url( 'domains' ) ) . '">Go to my domains</a> <a class="dbdr-link" href="' . esc_url( db_dr_url() ) . '">Register another domain</a></p></div>';
		}
		if ( in_array( $state, array( 'captured', 'needs_review' ), true ) ) {
			return db_dr_steps_html( 'done' ) . '<div class="dbdr-done"><h2 class="dbdr-h">Payment received</h2><p>We are confirming order ' . (int) $co['order_id'] . ' for:</p>' . $list . '<p>You do not need to do anything. We will e-mail ' . esc_html( $co['email'] ) . ' as soon as it is confirmed.</p></div>';
		}
		return db_dr_steps_html( 'pay' ) . '<p class="dbdr-msg" role="alert">We have not received the payment for order ' . (int) $co['order_id'] . ' yet. If you were charged, it will appear here within a few minutes.</p><a class="dbdr-btn" href="' . esc_url( db_dr_url( 'pay', array( 'checkout' => $co['id'] ) ) ) . '">Back to payment</a>';
	}

	/**
	 * Countries for the registrant form (ISO 3166-1 alpha-2), common ones first.
	 *
	 * @return array<string,string>
	 */
	function db_dr_countries() {
		$first = array( 'CA' => 'Canada', 'US' => 'United States', 'GB' => 'United Kingdom', 'AU' => 'Australia', 'IN' => 'India' );
		$rest  = array(
			'AR' => 'Argentina', 'AT' => 'Austria', 'BE' => 'Belgium', 'BR' => 'Brazil', 'CH' => 'Switzerland', 'CL' => 'Chile', 'CN' => 'China', 'CO' => 'Colombia',
			'CZ' => 'Czechia', 'DE' => 'Germany', 'DK' => 'Denmark', 'EG' => 'Egypt', 'ES' => 'Spain', 'FI' => 'Finland', 'FR' => 'France', 'GR' => 'Greece',
			'HK' => 'Hong Kong', 'HU' => 'Hungary', 'ID' => 'Indonesia', 'IE' => 'Ireland', 'IL' => 'Israel', 'IT' => 'Italy', 'JP' => 'Japan', 'KE' => 'Kenya',
			'KR' => 'South Korea', 'MX' => 'Mexico', 'MY' => 'Malaysia', 'NG' => 'Nigeria', 'NL' => 'Netherlands', 'NO' => 'Norway', 'NZ' => 'New Zealand',
			'PE' => 'Peru', 'PH' => 'Philippines', 'PK' => 'Pakistan', 'PL' => 'Poland', 'PT' => 'Portugal', 'RO' => 'Romania', 'SA' => 'Saudi Arabia',
			'SE' => 'Sweden', 'SG' => 'Singapore', 'TH' => 'Thailand', 'TR' => 'Türkiye', 'TW' => 'Taiwan', 'UA' => 'Ukraine', 'AE' => 'United Arab Emirates',
			'VN' => 'Vietnam', 'ZA' => 'South Africa',
		);
		asort( $rest );
		return $first + $rest;
	}
}

/* ------------------------------------------------------ Checkout styles */

add_action(
	'wp_head',
	function () {
		if ( ! is_singular() ) {
			return;
		}
		$post = get_post();
		if ( ! $post || ! has_shortcode( (string) $post->post_content, 'db_domain_register' ) || ! function_exists( 'db_dr_can_order' ) || ! db_dr_can_order() ) {
			return;
		}
		echo '<style id="dbdr-checkout-css">'
			. '.dbdr-steps{display:flex;flex-wrap:wrap;gap:6px 18px;list-style:none;margin:0 0 24px;padding:0;font-size:14px}'
			. '.dbdr-step{display:flex;align-items:center;gap:8px;color:#6b7280}.dbdr-step--now{color:#0b1f3a;font-weight:700}.dbdr-step--done{color:#067647}'
			. '.dbdr-step-n{display:inline-grid;place-items:center;width:26px;height:26px;border-radius:50%;border:2px solid currentColor;font-size:12px;font-weight:700}'
			. '.dbdr-step--now .dbdr-step-n{background:#0b1f3a;border-color:#0b1f3a;color:#fff}'
			. '.dbdr-cols{display:grid;grid-template-columns:minmax(0,1fr) 320px;gap:24px;align-items:start}'
			. '@media(max-width:860px){.dbdr-cols{grid-template-columns:1fr}}'
			. '.dbdr-lines{list-style:none;margin:0;padding:0;display:grid;gap:10px}'
			. '.dbdr-line{border:1px solid #e3e6ea;border-radius:12px;padding:16px;background:#fff}'
			. '.dbdr-line-top{display:flex;justify-content:space-between;gap:12px;align-items:baseline}'
			. '.dbdr-line-opts{display:flex;flex-wrap:wrap;align-items:center;gap:8px 14px;margin-top:10px;font-size:14px}'
			. '.dbdr-line-opts select{min-height:40px;border:1px solid #c9ced6;border-radius:8px;padding:0 8px}'
			. '.dbdr-addon{display:flex;gap:10px;align-items:flex-start;margin-top:12px;padding:12px;border-radius:10px;background:#f5f8fb;font-size:14px}'
			. '.dbdr-link{background:none;border:0;padding:0;color:#0b5cad;text-decoration:underline;cursor:pointer;font:inherit}'
			. '.dbdr-btn--full{width:100%;margin-top:12px}.dbdr-btn--ghost{background:#fff;color:#0b1f3a;border:1px solid #0b1f3a}'
			. 'a.dbdr-btn{display:inline-flex;align-items:center;justify-content:center;text-decoration:none}'
			. '.dbdr-sum{position:sticky;top:96px;border:1px solid #e3e6ea;border-radius:12px;padding:18px;background:#fff}'
			. '.dbdr-sum-h{font-size:18px;margin:0 0 10px}.dbdr-sum-rows{margin:0}.dbdr-sum-rows div{display:flex;justify-content:space-between;gap:10px;padding:6px 0;font-size:14px}'
			. '.dbdr-sum-rows dd{margin:0;font-variant-numeric:tabular-nums;text-align:right}'
			. '.dbdr-sum-total{border-top:1px solid #e3e6ea;margin-top:6px;padding-top:10px!important;font-weight:700;font-size:16px!important}'
			. '.dbdr-sum-note,.dbdr-sum-trust{font-size:12px;color:#555;margin:10px 0 0}'
			. '.dbdr-fs{border:1px solid #e3e6ea;border-radius:12px;padding:16px;margin:0 0 16px}.dbdr-fs legend{font-weight:700;padding:0 6px}'
			. '.dbdr-grid{display:grid;grid-template-columns:1fr 1fr;gap:0 14px}@media(max-width:600px){.dbdr-grid{grid-template-columns:1fr}}'
			. '.dbdr-field{margin:0 0 12px}.dbdr-field label,.dbdr-lab{display:block;font-size:14px;font-weight:600;margin:0 0 4px}'
			. '.dbdr-field input,.dbdr-field select,.dbdr-field textarea,.dbdr-ph input{width:100%;min-height:44px;border:1px solid #c9ced6;border-radius:8px;padding:8px 10px;font-size:16px;box-sizing:border-box}'
			. '.dbdr-ph{display:flex;gap:8px}.dbdr-ph .dbdr-cc{max-width:84px}'
			. '.dbdr-opt{font-weight:400;color:#6b7280}.dbdr-help{font-size:14px;color:#555;margin:0 0 12px}'
			. '.dbdr-radio,.dbdr-check{display:flex;gap:10px;align-items:flex-start;margin:0 0 10px;font-size:15px}'
			. '.dbdr-agree{margin:16px 0}'
			. '.dbdr-flash{padding:10px 14px;border-radius:8px;margin:0 0 12px}.dbdr-flash--error{background:#fef3f2;border:1px solid #fda29b}.dbdr-flash--ok{background:#ecfdf3;border:1px solid #6ce9a6}'
			. '.dbdr-pe{min-height:120px;margin:0 0 8px}.dbdr-done-list{font-weight:700}.dbdr-next{display:flex;gap:16px;align-items:center;flex-wrap:wrap}'
			. '.dbdr-empty{padding:24px;border:1px dashed #c9ced6;border-radius:12px;text-align:center}'
			. '.dbdr-input,.dbdr-line input[type=checkbox],.dbdr-check input,.dbdr-radio input{accent-color:#0b1f3a}'
			. '.dbdr-line select:focus-visible,.dbdr-field :focus-visible,.dbdr-link:focus-visible,a.dbdr-btn:focus-visible{outline:3px solid #9bd14b;outline-offset:2px}'
			// The theme styles every button and link; keep ours as designed.
			. '.dbdr button.dbdr-link{background:none!important;border:0!important;box-shadow:none!important;min-height:0!important;padding:0!important;color:#0b5cad!important;font-weight:500;text-decoration:underline}'
			. '.dbdr a.dbdr-btn,.dbdr a.dbdr-btn:visited,.dbdr a.dbdr-btn:hover{color:#fff!important;text-decoration:none!important}'
			. '.dbdr .dbdr-bar a.dbdr-btn{background:#9bd14b!important;color:#0b1f3a!important}'
			. '.dbdr a.dbdr-btn--ghost,.dbdr a.dbdr-btn--ghost:visited{background:#fff!important;color:#0b1f3a!important}'
			. '.dbdr .dbdr-sum-h,.dbdr .dbdr-h{margin-top:0!important}.dbdr .dbdr-sum-h{font-size:18px!important;line-height:1.3}'
			. '</style>';
	},
	31
);

/* ------------------------------------------------------ Admin: review list */

if ( ! function_exists( 'db_dr_admin_checkout_section' ) ) {
	/**
	 * Checkouts and payments that need a person, on Tools > Domain registration.
	 */
	function db_dr_admin_checkout_section() {
		global $wpdb;
		db_dr_ensure_tables();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$cos = (array) $wpdb->get_results( "SELECT id, email, status, order_id, invoice_id, total, last_error, updated_at FROM {$wpdb->prefix}db_dr_checkouts ORDER BY (status IN ('creating','needs_review')) DESC, updated_at DESC LIMIT 30", ARRAY_A );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$pays = (array) $wpdb->get_results( "SELECT pi_id, mode, invoice_id, amount_cents, status, attempts, last_error, updated_at FROM {$wpdb->prefix}db_dr_payments ORDER BY (status IN ('captured','needs_review')) DESC, updated_at DESC LIMIT 30", ARRAY_A );
		echo '<h2>Orders</h2>';
		if ( ! $cos ) {
			echo '<p>No orders yet.</p>';
		} else {
			echo '<p class="description">"Needs review" blocks that customer from ordering again until you resolve it: check WHMCS for the order first.</p><table class="widefat striped" style="max-width:1100px"><thead><tr><th>Checkout</th><th>Customer</th><th>Status</th><th>Order</th><th>Invoice</th><th>Total</th><th>Last error</th><th>Updated (UTC)</th><th></th></tr></thead><tbody>';
			foreach ( $cos as $c ) {
				$bad = in_array( $c['status'], array( 'creating', 'needs_review' ), true );
				echo '<tr><td><code>' . esc_html( substr( $c['id'], 0, 8 ) ) . '</code></td><td>' . esc_html( $c['email'] ) . '</td><td>' . ( $bad ? '<strong style="color:#b42318">' . esc_html( $c['status'] ) . '</strong>' : esc_html( $c['status'] ) ) . '</td><td>' . esc_html( $c['order_id'] ? $c['order_id'] : '—' ) . '</td><td>' . esc_html( $c['invoice_id'] ? $c['invoice_id'] : '—' ) . '</td><td>' . esc_html( db_dr_money( $c['total'] ) ) . '</td><td>' . esc_html( $c['last_error'] ) . '</td><td>' . esc_html( $c['updated_at'] ) . '</td><td>';
				if ( $bad ) {
					echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
					wp_nonce_field( 'db_dr_resolve' );
					echo '<input type="hidden" name="action" value="db_dr_resolve"><input type="hidden" name="checkout" value="' . esc_attr( $c['id'] ) . '"><input name="order_id" type="number" min="0" class="small-text" placeholder="Order ID" title="WHMCS order ID if one exists"> <button class="button" onclick="return confirm(\'Mark this checkout resolved?\')">Resolve</button></form>';
				}
				echo '</td></tr>';
			}
			echo '</tbody></table>';
		}
		echo '<h2>Payments</h2>';
		if ( ! $pays ) {
			echo '<p>No payments yet.</p>';
			return;
		}
		echo '<table class="widefat striped" style="max-width:1100px"><thead><tr><th>Stripe payment</th><th>Mode</th><th>Invoice</th><th>Amount</th><th>Status</th><th>Tries</th><th>Last error</th><th>Updated (UTC)</th></tr></thead><tbody>';
		foreach ( $pays as $p ) {
			$bad = in_array( $p['status'], array( 'captured', 'needs_review' ), true );
			echo '<tr><td><code>' . esc_html( $p['pi_id'] ) . '</code></td><td>' . esc_html( $p['mode'] ) . '</td><td>' . esc_html( $p['invoice_id'] ) . '</td><td>' . esc_html( db_dr_money( (int) $p['amount_cents'] / 100 ) ) . '</td><td>' . ( $bad ? '<strong style="color:#b42318">' . esc_html( $p['status'] ) . '</strong>' : esc_html( $p['status'] ) ) . '</td><td>' . esc_html( $p['attempts'] ) . '</td><td>' . esc_html( $p['last_error'] ) . '</td><td>' . esc_html( $p['updated_at'] ) . '</td></tr>';
		}
		echo '</tbody></table><p class="description">"Captured" payments are retried every 5 minutes for 2 hours. "Needs review" means a person must record or refund it.</p>';
	}
}

add_action(
	'admin_post_db_dr_resolve',
	function () {
		db_dr_guard( 'db_dr_resolve' );
		$id  = isset( $_POST['checkout'] ) ? sanitize_text_field( wp_unslash( $_POST['checkout'] ) ) : '';
		$oid = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
		$co  = preg_match( '/^[0-9a-f\-]{36}$/', $id ) ? db_dr_row( 'checkouts', 'id', $id ) : null;
		if ( ! $co || ! in_array( $co['status'], array( 'creating', 'needs_review' ), true ) ) {
			db_dr_notice( 'error', 'That checkout does not need review.' );
			db_dr_back();
		}
		$set = array( 'status' => 'resolved', 'last_error' => 'Resolved by user ' . get_current_user_id() . '.' );
		if ( $oid ) {
			// Link the real order: it must belong to this customer's client.
			$o     = db_dr_call( 'GetOrders', array( 'id' => $oid ) );
			$order = ! is_wp_error( $o ) && isset( $o['orders']['order'][0] ) ? $o['orders']['order'][0] : null;
			if ( ! $order || (int) ( $order['userid'] ?? 0 ) !== (int) $co['client_id'] ) {
				db_dr_notice( 'error', 'Order ' . $oid . ' was not found for this customer\'s WHMCS client.' );
				db_dr_back();
			}
			$set = array_merge( $set, array( 'status' => 'awaiting_payment', 'order_id' => $oid, 'invoice_id' => (int) ( $order['invoiceid'] ?? 0 ) ) );
		}
		db_dr_update( 'checkouts', array( 'id' => $id ), $set );
		error_log( 'db-domainreg: checkout ' . $id . ' resolved by user ' . get_current_user_id() . ( $oid ? ' with order ' . $oid : '' ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		db_dr_notice( 'ok', $oid ? 'Checkout linked to order ' . $oid . '. The customer can pay it from: ' . db_dr_url( 'pay', array( 'checkout' => $id ) ) : 'Checkout resolved. The customer can order again.' );
		db_dr_back();
	}
);
