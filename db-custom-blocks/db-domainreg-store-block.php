<?php
/**
 * Domain registration, stages 2 and 3: customer accounts in WHMCS, and the
 * domain search with prices. Loaded by db-domainreg-block.php.
 *
 * Visitors see nothing until registration is switched on (db_dr_is_on()).
 * Until then the search page works for administrators only, as a preview.
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------ Tables */

if ( ! function_exists( 'db_dr_install' ) ) {
	/**
	 * Our link from a customer e-mail to a WHMCS client. WHMCS keeps the master
	 * copy of the client; this row only says which client is theirs.
	 */
	function db_dr_install() {
		if ( '1' === get_option( 'db_dr_db_v' ) ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$wpdb->prefix}db_dr_clients (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			email VARCHAR(190) NOT NULL,
			client_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			contact_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			emails_off TINYINT(1) NOT NULL DEFAULT 0,
			looked_up TINYINT(1) NOT NULL DEFAULT 0,
			status VARCHAR(20) NOT NULL DEFAULT 'new',
			last_error VARCHAR(255) NOT NULL DEFAULT '',
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY email (email),
			KEY client_id (client_id)
		) $c;"
		);
		update_option( 'db_dr_db_v', '1', true );
	}
}
add_action( 'admin_init', 'db_dr_install' );

/* ------------------------------------------------------ Stage 2: clients */

if ( ! function_exists( 'db_dr_client_row' ) ) {
	/**
	 * Our row for an e-mail.
	 *
	 * @param string $email E-mail.
	 * @return array<string,mixed>|null
	 */
	function db_dr_client_row( $email ) {
		global $wpdb;
		db_dr_install();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$r = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}db_dr_clients WHERE email = %s", strtolower( $email ) ), ARRAY_A );
		return $r ? $r : null;
	}

	/**
	 * Create or update our row.
	 *
	 * @param string              $email E-mail.
	 * @param array<string,mixed> $set   Columns.
	 */
	function db_dr_client_save( $email, array $set ) {
		global $wpdb;
		$email = strtolower( $email );
		$now   = current_time( 'mysql', true );
		$set   = array_intersect_key( $set, array_flip( array( 'client_id', 'contact_id', 'emails_off', 'looked_up', 'status', 'last_error' ) ) );
		if ( isset( $set['last_error'] ) ) {
			$set['last_error'] = mb_substr( (string) $set['last_error'], 0, 250 );
		}
		$set['updated_at'] = $now;
		if ( db_dr_client_row( $email ) ) {
			$wpdb->update( $wpdb->prefix . 'db_dr_clients', $set, array( 'email' => $email ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		} else {
			$wpdb->insert( $wpdb->prefix . 'db_dr_clients', array_merge( array( 'email' => $email, 'created_at' => $now ), $set ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
	}

	/**
	 * Make sure this customer has a WHMCS client in our group, owned by our owner
	 * user, with a notice contact and every WHMCS e-mail switched off (guide 7.1).
	 * Safe to call again after any failure: it continues where it stopped, and
	 * AddClient never runs twice for one e-mail (a lookup always comes first).
	 *
	 * @param string              $email  Signed-in customer's e-mail.
	 * @param array<string,mixed> $fields Contact details (validated again here); only needed when the client is new.
	 * @return int|WP_Error WHMCS client ID, or an error whose message is safe to show the customer.
	 */
	function db_dr_ensure_client( $email, array $fields = array() ) {
		$email = strtolower( trim( (string) $email ) );
		if ( false === filter_var( $email, FILTER_VALIDATE_EMAIL ) ) {
			return new WP_Error( 'db_dr_validation', 'Sign in again to continue.' );
		}
		$s = db_dr_settings();

		// One worker per e-mail at a time (two tabs, double clicks).
		$lock = 'db_dr_clock_' . md5( $email );
		if ( ! add_option( $lock, time(), '', 'no' ) ) {
			if ( (int) get_option( $lock ) > time() - 120 ) {
				return new WP_Error( 'db_dr_duplicate', 'We are already setting up your account. Please wait a moment.' );
			}
			update_option( $lock, time(), false ); // stale lock from a crashed request
		}
		try {
			for ( $guard = 0; $guard < 6; $guard++ ) {
				$row  = db_dr_client_row( $email );
				$step = db_dr_client_next_step( $row );

				if ( 'done' === $step ) {
					return (int) $row['client_id'];
				}
				if ( 'clash' === $step ) {
					return new WP_Error( 'db_dr_clash', 'We could not set up your account automatically. Our team will contact you.' );
				}

				if ( 'lookup' === $step ) {
					$r = db_dr_call( 'GetClients', array( 'search' => $email, 'limitnum' => 25 ) );
					if ( is_wp_error( $r ) ) {
						return db_dr_customer_wp_error( $r );
					}
					list( $match, $cid ) = db_dr_match_client( $r, $email, (int) $s['client_group_id'] );
					if ( 'clash' === $match ) {
						// Belongs to an existing Host IT Smart customer: never link to it (guide 7.1).
						db_dr_client_save( $email, array( 'looked_up' => 1, 'status' => 'clash', 'last_error' => 'E-mail already used by WHMCS client ' . $cid . ' outside our group.' ) );
						db_dr_alert( 'A customer could not be linked: their e-mail already belongs to a client outside the Domain Brothers group. Ask Host IT Smart to decide. Tools > Domain registration lists them.' );
						continue;
					}
					db_dr_client_save( $email, array( 'looked_up' => 1, 'client_id' => 'ours' === $match ? $cid : 0, 'status' => 'ours' === $match ? 'incomplete' : 'new' ) );
					continue;
				}

				if ( 'add' === $step ) {
					list( $f, $err ) = db_dr_client_fields( array_merge( $fields, array( 'email' => $email ) ) );
					if ( $err ) {
						return new WP_Error( 'db_dr_validation', reset( $err ), array( 'fields' => $err ) );
					}
					$r = db_dr_call( 'AddClient', db_dr_add_client_params( $f, $s, function_exists( 'db_wl_ip' ) ? db_wl_ip() : '' ) );
					if ( is_wp_error( $r ) || empty( $r['clientid'] ) ) {
						$code = is_wp_error( $r ) ? $r->get_error_code() : 'db_dr_api';
						if ( 'db_dr_unknown_outcome' === $code ) {
							// The client may exist now: look it up next time instead of adding again.
							db_dr_client_save( $email, array( 'looked_up' => 0, 'status' => 'new', 'last_error' => 'AddClient outcome unknown.' ) );
						} else {
							db_dr_client_save( $email, array( 'status' => 'error', 'last_error' => is_wp_error( $r ) ? $r->get_error_message() : 'AddClient returned no client ID.' ) );
						}
						return is_wp_error( $r ) ? db_dr_customer_wp_error( $r ) : new WP_Error( 'db_dr_api', 'Something went wrong. Please try again, or contact Domain Brothers support.' );
					}
					db_dr_client_save( $email, array( 'client_id' => (int) $r['clientid'], 'status' => 'incomplete', 'last_error' => '' ) );
					continue;
				}

				if ( 'contact' === $step ) {
					$r = db_dr_call( 'AddContact', db_dr_notice_contact_params( (int) $row['client_id'], (string) $s['notice_email'] ) );
					if ( is_wp_error( $r ) || empty( $r['contactid'] ) ) {
						db_dr_client_save( $email, array( 'status' => 'incomplete', 'last_error' => is_wp_error( $r ) ? $r->get_error_message() : 'AddContact returned no contact ID.' ) );
						return is_wp_error( $r ) ? db_dr_customer_wp_error( $r ) : new WP_Error( 'db_dr_api', 'Something went wrong. Please try again in a minute.' );
					}
					db_dr_client_save( $email, array( 'contact_id' => (int) $r['contactid'] ) );
					continue;
				}

				if ( 'emails_off' === $step ) {
					$r = db_dr_call( 'UpdateClient', db_dr_emails_off_params( (int) $row['client_id'] ) );
					if ( is_wp_error( $r ) ) {
						db_dr_client_save( $email, array( 'status' => 'incomplete', 'last_error' => $r->get_error_message() ) );
						return db_dr_customer_wp_error( $r );
					}
					db_dr_client_save( $email, array( 'emails_off' => 1, 'status' => 'ok', 'last_error' => '' ) );
					continue;
				}
			}
			return new WP_Error( 'db_dr_api', 'Something went wrong. Please try again, or contact Domain Brothers support.' );
		} finally {
			delete_option( $lock );
		}
	}

	/**
	 * Convert an API error into one the customer may see (never WHMCS text).
	 *
	 * @param WP_Error $e        Error from db_dr_call().
	 * @param bool     $domain   Whether it came from a domain command.
	 * @return WP_Error
	 */
	function db_dr_customer_wp_error( WP_Error $e, $domain = false ) {
		$kind            = preg_replace( '/^db_dr_/', '', (string) $e->get_error_code() );
		list( $code, $t ) = db_dr_customer_error( $kind, $e->get_error_message(), $domain );
		if ( 'WHMCS_AUTH' === $code ) {
			db_dr_alert( 'WHMCS refused our credentials or IP: ' . $e->get_error_message() );
		}
		return new WP_Error( 'db_dr_' . strtolower( $code ), $t );
	}

	/**
	 * Tell the team about something that needs a person (at most once an hour per message).
	 *
	 * @param string $msg Message (no personal data).
	 */
	function db_dr_alert( $msg ) {
		$key = 'db_dr_alert_' . md5( $msg );
		if ( false !== get_transient( $key ) ) {
			return;
		}
		set_transient( $key, 1, HOUR_IN_SECONDS );
		error_log( 'db-domainreg ALERT: ' . $msg ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		$s  = db_dr_settings();
		$to = is_email( $s['notice_email'] ) ? $s['notice_email'] : get_option( 'admin_email' );
		wp_mail( $to, '[Domain Brothers] Domain registration needs attention', $msg . "\n\n" . admin_url( 'tools.php?page=db-domainreg' ) );
	}
}

/* ---------------------------------------------- Stage 3: search and prices */

if ( ! function_exists( 'db_dr_get_pricing' ) ) {
	/**
	 * USD prices for the extensions we sell, cached 30 minutes.
	 *
	 * @param bool $fresh Skip the cache.
	 * @return array<string,array<string,mixed>>|WP_Error
	 */
	function db_dr_get_pricing( $fresh = false ) {
		$s   = db_dr_settings();
		$key = 'db_dr_pricing_' . $s['env'] . '_' . (int) $s['currency_id'];
		if ( ! $fresh ) {
			$c = get_transient( $key );
			if ( is_array( $c ) ) {
				return $c;
			}
		}
		if ( $s['currency_id'] < 1 ) {
			return new WP_Error( 'db_dr_config', 'The USD currency ID is not set.' );
		}
		$r = db_dr_call( 'GetTLDPricing', array( 'currencyid' => (int) $s['currency_id'] ) );
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		if ( isset( $r['currency']['code'] ) && 'USD' !== strtoupper( (string) $r['currency']['code'] ) ) {
			return new WP_Error( 'db_dr_config', 'Currency ' . (int) $s['currency_id'] . ' is ' . strtoupper( (string) $r['currency']['code'] ) . ', not USD.' );
		}
		$p = array_intersect_key( db_dr_pricing( $r ), array_flip( $s['tlds'] ) );
		set_transient( $key, $p, 30 * MINUTE_IN_SECONDS );
		return $p;
	}

	/**
	 * Run several read-only commands at once (guide: up to 8 in parallel).
	 * Falls back to one at a time when the parallel client is missing.
	 *
	 * @param string                           $action Read-only command.
	 * @param array<string,array<string,mixed>> $calls  key => params.
	 * @return array<string,array<string,mixed>|WP_Error>
	 */
	function db_dr_call_parallel( $action, array $calls ) {
		$s   = db_dr_settings();
		$env = $s['env'];
		$out = array();
		if ( ! db_dr_may_retry( $action ) || '' !== db_dr_command_policy( $action, ! empty( $s['enabled'] ) ) ) {
			foreach ( $calls as $k => $p ) {
				$out[ $k ] = new WP_Error( 'db_dr_refused', $action . ' cannot run in parallel.' );
			}
			return $out;
		}
		$url    = 'live' === $env ? $s['live_url'] : $s['staging_url'];
		$id     = db_dr_credential( $env, 'identifier' );
		$secret = db_dr_credential( $env, 'secret' );
		if ( '' === $url || '' === $id || '' === $secret || ! class_exists( '\WpOrg\Requests\Requests' ) ) {
			foreach ( $calls as $k => $p ) {
				$out[ $k ] = db_dr_call( $action, $p );
			}
			return $out;
		}
		$reqs = array();
		foreach ( $calls as $k => $p ) {
			$reqs[ $k ] = array(
				'url'     => $url,
				'type'    => 'POST',
				'headers' => array( 'Accept' => 'application/json' ),
				'data'    => db_dr_build_request( $id, $secret, $action, $p ),
			);
		}
		$started = microtime( true );
		try {
			$res = \WpOrg\Requests\Requests::request_multiple(
				$reqs,
				array(
					'timeout'          => 15,
					'connect_timeout'  => 8,
					'follow_redirects' => false,
					'verify'           => ABSPATH . WPINC . '/certificates/ca-bundle.crt',
					'useragent'        => 'DomainBrothers/' . ( defined( 'DB_BLOCKS_LOADED' ) ? DB_BLOCKS_LOADED : '1' ),
				)
			);
		} catch ( \Throwable $e ) {
			$res = array();
		}
		$ms = (int) round( ( microtime( true ) - $started ) * 1000 );
		foreach ( $calls as $k => $p ) {
			$r = isset( $res[ $k ] ) ? $res[ $k ] : null;
			if ( ! is_object( $r ) || ! isset( $r->status_code ) ) {
				// Network failure for this one: one ordinary retry through the wrapper.
				$out[ $k ] = db_dr_call( $action, $p );
				continue;
			}
			$parsed = db_dr_parse_response( (int) $r->status_code, (string) $r->body );
			$msg    = db_dr_scrub_text( $parsed['error'], array( $id, $secret ) );
			db_dr_log( $env, $action, $parsed['ok'], (int) $r->status_code, $ms, $msg );
			$out[ $k ] = $parsed['ok'] ? $parsed['data'] : new WP_Error( 'db_dr_' . ( '' !== $parsed['kind'] ? $parsed['kind'] : 'api' ), $msg );
		}
		return $out;
	}

	/**
	 * Search: availability for each extension, with prices. WHOIS answers cached 2 minutes.
	 *
	 * @param string $q What the visitor typed.
	 * @return array{error:string,notice:string,sld:string,results:array<int,array<string,mixed>>}
	 */
	function db_dr_search( $q ) {
		$s   = db_dr_settings();
		$out = array( 'error' => '', 'notice' => '', 'sld' => '', 'results' => array() );
		$pr  = db_dr_get_pricing();
		if ( is_wp_error( $pr ) ) {
			$out['error'] = db_dr_customer_wp_error( $pr )->get_error_message();
			return $out;
		}
		// Only extensions with a USD price can be sold.
		$sold     = array_values( array_filter( $s['tlds'], function ( $t ) use ( $pr ) { return isset( $pr[ $t ] ); } ) );
		$promoted = array_values( array_intersect( $s['promoted_tlds'], $sold ) );
		$p        = db_dr_parse_search( $q, $sold, $promoted, 8 );
		if ( '' === $p['sld'] ) {
			$out['error'] = $p['error'];
			return $out;
		}
		$out['sld']    = $p['sld'];
		$out['notice'] = $p['error'];

		$todo   = array();
		$status = array();
		foreach ( $p['tlds'] as $t ) {
			$d = $p['sld'] . $t;
			$c = get_transient( 'db_dr_whois_' . md5( $d ) );
			if ( is_string( $c ) ) {
				$status[ $d ] = $c;
			} else {
				$todo[ $d ] = array( 'domain' => $d );
			}
		}
		if ( $todo ) {
			foreach ( db_dr_call_parallel( 'DomainWhois', $todo ) as $d => $r ) {
				$st           = is_wp_error( $r ) ? 'unknown' : db_dr_whois_status( $r );
				$status[ $d ] = $st;
				if ( 'unknown' !== $st ) {
					set_transient( 'db_dr_whois_' . md5( $d ), $st, 2 * MINUTE_IN_SECONDS );
				}
			}
		}
		foreach ( $p['tlds'] as $t ) {
			$d                = $p['sld'] . $t;
			$out['results'][] = db_dr_result_row( $d, $status[ $d ], $pr[ $t ] );
		}
		return $out;
	}

	/**
	 * Whether the current visitor may use the search (on, or an administrator previewing).
	 *
	 * @return bool
	 */
	function db_dr_can_search() {
		return db_dr_is_on() || current_user_can( 'manage_options' );
	}
}

/* ---------------------------------------------------- Search page shortcode */

add_shortcode(
	'db_domain_register',
	function () {
		if ( ! db_dr_can_search() ) {
			return '';
		}
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		$q    = isset( $_GET['q'] ) && is_string( $_GET['q'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_GET['q'] ) ), 0, 120 ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$html = '<section class="dbdr" aria-labelledby="dbdr-h">';
		if ( ! db_dr_is_on() ) {
			$html .= '<p class="dbdr-preview" role="note"><strong>Preview:</strong> only administrators see this page. Domain registration is switched off.</p>';
		}
		$html .= '<h2 id="dbdr-h" class="dbdr-h">Register a new domain</h2>'
			. '<form class="dbdr-form" method="get" action="' . esc_url( get_permalink() ) . '" role="search">'
			. '<label class="dbdr-label" for="dbdr-q">Find your domain</label>'
			. '<div class="dbdr-row"><input id="dbdr-q" name="q" type="search" value="' . esc_attr( $q ) . '" placeholder="yourbrand or yourbrand.com" autocomplete="off" autocapitalize="none" spellcheck="false" maxlength="120" required>'
			. '<button type="submit" class="dbdr-btn">Search</button></div></form>';

		if ( '' !== $q ) {
			$ip = function_exists( 'db_wl_ip' ) ? db_wl_ip() : '';
			if ( function_exists( 'db_wl_allow' ) && ! db_wl_allow( 'dbdr_search_' . $ip, 30, MINUTE_IN_SECONDS ) ) {
				$html .= '<p class="dbdr-msg" role="alert">Too many searches in a minute. Please wait a moment and try again.</p>';
			} else {
				$r = db_dr_search( $q );
				$html .= db_dr_results_html( $r );
			}
		}
		$html .= '<p class="dbdr-note">Prices are in US dollars per year, before any applicable tax. Renewal prices are shown before you buy. '
			. 'Looking for a name someone already owns? <a href="' . esc_url( home_url( '/acquire-premium-domain/' ) ) . '">Our brokers can approach the owner</a>, or browse <a href="' . esc_url( home_url( '/all-domains/' ) ) . '">premium domains for sale</a>.</p>';
		return $html . '</section>';
	}
);

if ( ! function_exists( 'db_dr_results_html' ) ) {
	/**
	 * Results list.
	 *
	 * @param array<string,mixed> $r From db_dr_search().
	 * @return string
	 */
	function db_dr_results_html( array $r ) {
		if ( '' !== $r['error'] ) {
			return '<p class="dbdr-msg" role="alert">' . esc_html( $r['error'] ) . '</p>';
		}
		$h = '<div class="dbdr-results" aria-live="polite">';
		if ( '' !== $r['notice'] ) {
			$h .= '<p class="dbdr-msg">' . esc_html( $r['notice'] ) . '</p>';
		}
		$h      .= '<ul class="dbdr-list">';
		$any_off = false;
		foreach ( $r['results'] as $row ) {
			$d  = esc_html( $row['domain'] );
			$h .= '<li class="dbdr-item dbdr-' . esc_attr( $row['status'] ) . '"><span class="dbdr-name">' . $d . '</span>';
			if ( 'available' === $row['status'] ) {
				$per = 1 === (int) $row['price_years'] ? '/yr' : ' for ' . (int) $row['price_years'] . ' years';
				$h  .= '<span class="dbdr-state">Available</span><span class="dbdr-price">' . esc_html( db_dr_money( $row['price'] ) . $per ) . '</span>';
				if ( null !== $row['renew'] ) {
					$h .= '<span class="dbdr-renew">Renews at ' . esc_html( db_dr_money( $row['renew'] ) ) . '/yr</span>';
				}
				$h .= '<button type="button" class="dbdr-btn dbdr-add" disabled aria-describedby="dbdr-soon">Add to cart</button>';
			} elseif ( 'unavailable' === $row['status'] ) {
				$any_off = true;
				$h      .= '<span class="dbdr-state">Taken</span><a class="dbdr-link" href="' . esc_url( add_query_arg( 'domain', $row['domain'], home_url( '/acquire-premium-domain/' ) ) ) . '">Ask us to acquire it</a>';
			} else {
				$h .= '<span class="dbdr-state">Could not check right now</span>';
			}
			$h .= '</li>';
		}
		$h .= '</ul><p id="dbdr-soon" class="dbdr-note">Checkout opens soon.</p>';
		if ( $any_off && '' !== $r['sld'] ) {
			$links = array();
			foreach ( db_dr_suggestions( $r['sld'] ) as $n ) {
				$links[] = '<a href="' . esc_url( add_query_arg( 'q', $n, get_permalink() ) ) . '">' . esc_html( $n ) . '</a>';
			}
			$h .= '<p class="dbdr-sugg">Other ideas: ' . implode( ', ', $links ) . '</p>';
		}
		return $h . '</div>';
	}
}

// Styles only on pages that use the shortcode.
add_action(
	'wp_head',
	function () {
		if ( ! is_singular() ) {
			return;
		}
		$post = get_post();
		// Shortcode check first: the settings are not autoloaded, so read them only on this page.
		if ( ! $post || ! has_shortcode( (string) $post->post_content, 'db_domain_register' ) || ! db_dr_can_search() ) {
			return;
		}
		echo '<style id="dbdr-css">'
			. '.dbdr{max-width:880px;margin:0 auto;padding:clamp(24px,4vw,48px) 0}'
			. '.dbdr-h{margin:0 0 16px}'
			. '.dbdr-preview{background:#fff7e6;border:1px solid #f5c26b;border-radius:8px;padding:10px 14px;margin:0 0 20px}'
			. '.dbdr-label{display:block;font-weight:600;margin:0 0 6px}'
			. '.dbdr-row{display:flex;gap:8px;flex-wrap:wrap}'
			. '.dbdr-row input{flex:1 1 260px;min-height:48px;padding:0 14px;border:1px solid #c9ced6;border-radius:8px;font-size:17px}'
			. '.dbdr-btn{min-height:48px;padding:0 22px;border:0;border-radius:8px;background:#0b1f3a;color:#fff;font-weight:600;cursor:pointer}'
			. '.dbdr-btn:focus-visible,.dbdr-row input:focus-visible{outline:3px solid #9bd14b;outline-offset:2px}'
			. '.dbdr-btn[disabled]{opacity:.55;cursor:not-allowed}'
			. '.dbdr-list{list-style:none;margin:20px 0 8px;padding:0;display:grid;gap:8px}'
			. '.dbdr-item{display:flex;flex-wrap:wrap;align-items:center;gap:8px 16px;padding:14px 16px;border:1px solid #e3e6ea;border-radius:10px;background:#fff}'
			. '.dbdr-name{font-weight:700;font-size:18px;flex:1 1 200px;word-break:break-all}'
			. '.dbdr-state{font-size:14px;font-weight:600}'
			. '.dbdr-available .dbdr-state{color:#067647}.dbdr-unavailable .dbdr-state{color:#6b7280}'
			. '.dbdr-price{font-weight:700;font-variant-numeric:tabular-nums}.dbdr-renew{font-size:13px;color:#555}'
			. '.dbdr-msg{margin:16px 0 0}.dbdr-note,.dbdr-sugg{font-size:14px;color:#444;margin:12px 0 0}'
			. '</style>';
	},
	30
);

/* ---------------------------------------------------- Admin additions */

add_action(
	'admin_post_db_dr_page',
	function () {
		db_dr_guard( 'db_dr_page' );
		$existing = (int) get_option( 'db_dr_page_id' );
		if ( $existing && get_post( $existing ) ) {
			db_dr_notice( 'warn', 'The search page already exists.' );
			db_dr_back();
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'private',
				'post_title'   => 'Register a domain',
				'post_name'    => 'register-a-domain',
				'post_content' => '<!-- wp:shortcode -->[db_domain_register]<!-- /wp:shortcode -->',
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			db_dr_notice( 'error', 'Page not created: ' . $id->get_error_message() );
		} else {
			update_option( 'db_dr_page_id', (int) $id, false );
			db_dr_notice( 'ok', 'Search page created as a private page (administrators only). Publish it when registration goes live.' );
		}
		db_dr_back();
	}
);

add_action(
	'admin_post_db_dr_pricing',
	function () {
		db_dr_guard( 'db_dr_pricing' );
		$p = db_dr_get_pricing( true );
		if ( is_wp_error( $p ) ) {
			db_dr_notice( 'error', 'Prices not loaded: ' . $p->get_error_message() );
		} else {
			$s       = db_dr_settings();
			$missing = array_diff( $s['tlds'], array_keys( $p ) );
			db_dr_notice( $missing ? 'warn' : 'ok', count( $p ) . ' extensions have a USD price.' . ( $missing ? ' No price yet for: ' . implode( ', ', $missing ) . '.' : '' ) );
		}
		db_dr_back();
	}
);

if ( ! function_exists( 'db_dr_admin_store_section' ) ) {
	/**
	 * Extra section on Tools > Domain registration: search page, prices, customers.
	 */
	function db_dr_admin_store_section() {
		global $wpdb;
		$post = esc_url( admin_url( 'admin-post.php' ) );
		echo '<h2>Search page and prices</h2><p>';
		$pid = (int) get_option( 'db_dr_page_id' );
		if ( $pid && get_post( $pid ) ) {
			echo 'Search page: <a href="' . esc_url( get_permalink( $pid ) ) . '">' . esc_html( get_permalink( $pid ) ) . '</a> (' . esc_html( get_post_status( $pid ) ) . '). ';
		} else {
			echo '<form method="post" action="' . $post . '" style="display:inline-block;margin-right:8px">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			wp_nonce_field( 'db_dr_page' );
			echo '<input type="hidden" name="action" value="db_dr_page"><button class="button">Create the search page (private)</button></form>';
		}
		echo '<form method="post" action="' . $post . '" style="display:inline-block">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		wp_nonce_field( 'db_dr_pricing' );
		echo '<input type="hidden" name="action" value="db_dr_pricing"><button class="button">Reload prices from WHMCS</button></form></p>';
		echo '<p class="description">Prices are cached for 30 minutes and availability for 2 minutes. Any page can show the search with the shortcode <code>[db_domain_register]</code>.</p>';

		db_dr_install();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = (array) $wpdb->get_results( "SELECT email, client_id, contact_id, emails_off, status, last_error, updated_at FROM {$wpdb->prefix}db_dr_clients ORDER BY (status = 'ok') ASC, updated_at DESC LIMIT 50", ARRAY_A );
		echo '<h2>Customers linked to WHMCS</h2>';
		if ( ! $rows ) {
			echo '<p>None yet. A customer is linked at their first checkout.</p>';
			return;
		}
		echo '<table class="widefat striped" style="max-width:1100px"><thead><tr><th>E-mail</th><th>Client</th><th>Notice contact</th><th>WHMCS e-mails off</th><th>Status</th><th>Last error</th><th>Updated (UTC)</th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			echo '<tr><td>' . esc_html( $r['email'] ) . '</td><td>' . esc_html( $r['client_id'] ? $r['client_id'] : '—' ) . '</td><td>' . esc_html( $r['contact_id'] ? $r['contact_id'] : '—' ) . '</td><td>' . ( $r['emails_off'] ? 'Yes' : 'No' ) . '</td><td>' . ( 'clash' === $r['status'] ? '<strong style="color:#b42318">E-mail used by another WHMCS client</strong>' : esc_html( $r['status'] ) ) . '</td><td>' . esc_html( $r['last_error'] ) . '</td><td>' . esc_html( $r['updated_at'] ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
}
