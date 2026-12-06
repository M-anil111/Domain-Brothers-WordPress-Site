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
		if ( '2' === get_option( 'db_dr_db_v' ) ) {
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
			autopay TINYINT(1) NOT NULL DEFAULT 0,
			stripe_cus VARCHAR(64) NOT NULL DEFAULT '',
			stripe_pm VARCHAR(64) NOT NULL DEFAULT '',
			stripe_card VARCHAR(40) NOT NULL DEFAULT '',
			stripe_mode VARCHAR(4) NOT NULL DEFAULT '',
			last_scan INT UNSIGNED NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY email (email),
			KEY client_id (client_id),
			KEY last_scan (last_scan)
		) $c;"
		);
		// Only remember success, so a failed upgrade is tried again.
		if ( $wpdb->get_var( "SHOW COLUMNS FROM {$wpdb->prefix}db_dr_clients LIKE 'last_scan'" ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			update_option( 'db_dr_db_v', '2', true );
		}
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
		$set   = array_intersect_key( $set, array_flip( array( 'client_id', 'contact_id', 'emails_off', 'looked_up', 'status', 'last_error', 'autopay', 'stripe_cus', 'stripe_pm', 'stripe_card', 'stripe_mode', 'last_scan' ) ) );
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
		$lock = 'client_' . $email;
		if ( ! db_dr_lock( $lock ) ) {
			return new WP_Error( 'db_dr_duplicate', 'We are already setting up your account. Please wait a moment.' );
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
			db_dr_unlock( $lock );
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
		// Keep the last list we got from WHMCS (not autoloaded) to log every price change.
		$last = get_option( 'db_dr_prices_last', array() );
		$prev = is_array( $last ) && isset( $last['prices'] ) && is_array( $last['prices'] ) ? $last['prices'] : null;
		if ( null !== $prev && function_exists( 'db_dr_sync_note' ) ) {
			$changes = db_dr_price_changes( $prev, $p );
			if ( $changes ) {
				db_dr_sync_note( 'prices', count( $changes ) . ' price change' . ( 1 === count( $changes ) ? '' : 's' ) . ': ' . implode( '; ', array_slice( $changes, 0, 6 ) ) . ( count( $changes ) > 6 ? '; …' : '' ) );
			}
		}
		update_option( 'db_dr_prices_last', array( 't' => time(), 'env' => $s['env'], 'prices' => $p ), false );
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
		$out = array( 'error' => '', 'notice' => '', 'reg_error' => '', 'sld' => '', 'results' => array(), 'premium' => array() );
		$pr  = db_dr_get_pricing();
		if ( is_wp_error( $pr ) ) {
			// Premium listings still show; standard registration says it is unavailable.
			$out['reg_error'] = db_dr_customer_wp_error( $pr )->get_error_message();
			$pr               = array();
		}
		// Only extensions with a USD price can be registered.
		$sold     = array_values( array_filter( $s['tlds'], function ( $t ) use ( $pr ) { return isset( $pr[ $t ] ); } ) );
		$promoted = array_values( array_intersect( $s['promoted_tlds'], $sold ) );
		$p        = db_dr_parse_search( $q, $sold ? $sold : $s['tlds'], $sold ? $promoted : $s['promoted_tlds'], 8 );
		if ( '' === $p['sld'] ) {
			$out['error'] = $p['error'];
			return $out;
		}
		$out['sld']    = $p['sld'];
		$out['notice'] = $sold ? $p['error'] : '';

		// Our premium listings: the exact names, and related names containing the search.
		$exact = array();
		foreach ( $p['tlds'] as $t ) {
			$exact[] = $p['sld'] . $t;
		}
		$typed_full = '' !== $p['typed_raw'] ? $p['sld'] . $p['typed_raw'] : '';
		if ( '' !== $typed_full && ! in_array( $typed_full, $exact, true ) ) {
			array_unshift( $exact, $typed_full );
		}
		$prem = db_dr_premium_lookup( $exact, $p['sld'] );
		// Premium names with a close meaning (extraordinary -> excellent). Only names that match a related word.
		$terms = function_exists( 'db_dr_related_terms' ) ? db_dr_related_terms( $p['sld'] ) : array();
		foreach ( array_slice( $terms, 0, 4 ) as $t ) {
			foreach ( db_dr_premium_lookup( array(), $t )['related'] as $it ) {
				$it['match'] = $t;
				$prem['related'][] = $it;
			}
		}
		// Premium names that use every word of the search, in any order (finalfantasy -> fantasyfinal, gamingfantasy).
		$tok = function_exists( 'db_dr_tokens' ) ? db_dr_tokens( $p['sld'] ) : array();
		if ( count( $tok ) >= 2 ) {
			$long = $tok;
			usort( $long, function ( $a, $b ) { return strlen( $b ) - strlen( $a ); } );
			foreach ( db_dr_premium_lookup( array(), $long[0] )['related'] as $it ) {
				foreach ( $tok as $w ) {
					if ( false === strpos( $it['domain'], $w ) ) {
						continue 2;
					}
				}
				$it['match'] = implode( ' ', $tok );
				$prem['related'][] = $it;
			}
		}
		$seen = array();
		$uniq = array();
		foreach ( $prem['related'] as $it ) {
			if ( ! isset( $seen[ $it['domain'] ] ) ) {
				$seen[ $it['domain'] ] = true;
				$uniq[]                = $it;
			}
		}
		$prem['related'] = db_dr_rank_premium( $uniq, $p['sld'], array_keys( $prem['exact'] ), 6 );

		$status = array();
		if ( $sold ) {
			$todo = array();
			foreach ( $p['tlds'] as $t ) {
				$d = $p['sld'] . $t;
				if ( isset( $prem['exact'][ $d ] ) ) {
					continue; // ours: no registry check needed
				}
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
		}
		$rows = array();
		if ( '' !== $typed_full && isset( $prem['exact'][ $typed_full ] ) && ! in_array( $p['typed_raw'], $p['tlds'], true ) ) {
			$rows[] = array( 'domain' => $typed_full, 'status' => 'unknown' ); // replaced by the premium row below
		}
		foreach ( $p['tlds'] as $t ) {
			$d = $p['sld'] . $t;
			if ( isset( $prem['exact'][ $d ] ) ) {
				$rows[] = array( 'domain' => $d, 'status' => 'unknown' );
			} elseif ( $sold && isset( $pr[ $t ] ) ) {
				$rows[] = db_dr_result_row( $d, isset( $status[ $d ] ) ? $status[ $d ] : 'unknown', $pr[ $t ] );
			}
		}
		$out['results'] = db_dr_merge_premium( $rows, $prem['exact'] );
		$out['premium'] = $prem['related'];
		// Recommendations: close-meaning and extended names that are free on our extensions.
		$out['ideas'] = $sold && function_exists( 'db_dr_idea_rows' ) ? db_dr_idea_rows( $p['sld'], $terms, $sold, $pr, $prem['exact'] ) : array();
		/** A finished search (the follow-up e-mail remembers a signed-in customer's free name). */
		do_action( 'db_dr_search_done', $out );
		return $out;
	}

	/**
	 * Our premium listings for a search.
	 *
	 * @param string[] $exact Exact names to look up.
	 * @param string   $sld   Search without extension (related names contain it).
	 * @return array{exact:array<string,array<string,mixed>>,related:array<int,array<string,mixed>>}
	 */
	function db_dr_premium_lookup( array $exact, $sld ) {
		global $wpdb;
		$out = array( 'exact' => array(), 'related' => array() );
		$exact = array_values( array_unique( array_map( 'strtolower', $exact ) ) );
		$ids   = array();
		if ( $exact ) {
			$ph  = implode( ',', array_fill( 0, count( $exact ), '%s' ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders
			$ids = array_merge( $ids, (array) $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'domain' AND post_status = 'publish' AND post_password = '' AND post_title IN ($ph)", $exact ) ) );
		}
		if ( strlen( $sld ) >= 3 ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$ids = array_merge( $ids, (array) $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'domain' AND post_status = 'publish' AND post_password = '' AND post_title LIKE %s ORDER BY CHAR_LENGTH(post_title) ASC LIMIT 40", '%' . $wpdb->esc_like( $sld ) . '%' ) ) );
		}
		$related = array();
		foreach ( array_unique( array_map( 'intval', $ids ) ) as $id ) {
			$post = get_post( $id );
			if ( ! $post || ( function_exists( 'db_acct_sellable' ) && ! db_acct_sellable( $post ) ) ) {
				continue;
			}
			$name = strtolower( trim( $post->post_title ) );
			if ( function_exists( 'db_stripe_domain_taken' ) && db_stripe_domain_taken( $name ) ) {
				continue; // sold or on an active payment plan
			}
			$state = function_exists( 'db_listing_state' ) ? db_listing_state( $post ) : 'offer';
			$price = 'standard' === $state && function_exists( 'db_dd_price' ) ? (float) db_dd_price( $post->ID ) : 0.0;
			$item  = array(
				'domain'    => $name,
				'price'     => $price > 0 ? $price : 0.0,
				'state'     => $price > 0 ? 'standard' : 'offer',
				'url'       => get_permalink( $post ),
				'offer_url' => function_exists( 'db_op_url' ) ? db_op_url( $name ) : add_query_arg( 'd', $name, home_url( '/make-an-offer/' ) ),
			);
			if ( in_array( $name, $exact, true ) ) {
				$out['exact'][ $name ] = $item;
			} else {
				$related[] = $item;
			}
		}
		$out['related'] = db_dr_rank_premium( $related, $sld, array_keys( $out['exact'] ), 6 );
		return $out;
	}

	/**
	 * Whether the current visitor may use the search (on, or an administrator previewing).
	 *
	 * @return bool
	 */
	function db_dr_can_search() {
		return db_dr_is_on() || current_user_can( 'manage_options' ) || ( function_exists( 'db_dr_showcase' ) && db_dr_showcase() );
	}
}

/* ---------------------------------------------------- Search page shortcode */

add_shortcode(
	'db_domain_register',
	function () {
		$view_key = db_dr_current_view();
		// The order's own pages stay reachable for its owner even while the search is off
		// (a payment taken just before switching off must still show its confirmation).
		if ( ! db_dr_can_search() && ! in_array( $view_key, array( 'pay', 'done', 'domains', 'domain', 'invoices', 'invoice', 'myhosting', 'account', 'namegen' ), true ) ) {
			return '';
		}
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		$preview = db_dr_is_on() || ! current_user_can( 'manage_options' ) ? '' : '<p class="dbdr-preview" role="note"><strong>Preview:</strong> ' . ( db_dr_showcase() ? 'visitors to this test site see these pages, but only administrators can use the cart.' : 'only administrators see this page.' ) . ' Domain registration is switched off.</p>';
		$show    = db_dr_showcase() && ! db_dr_can_order();
		if ( $show ) {
			$preview = '<p class="dbdr-preview" role="note"><strong>Test site:</strong> online ordering of new domains opens soon. You can search now, and our team registers a name for you on request.</p>';
			// The cart and checkout stay closed.
			if ( in_array( $view_key, array( 'cart', 'customize', 'checkout', 'hosting' ), true ) ) {
				return '<section class="dbdr dbdr--checkout">' . $preview . '<div class="dbx"><h2 class="dbdr-h">Ordering opens soon</h2><p class="dbx-lead">Tell us the name you want and our team registers it for you.</p><a class="dbdr-btn" style="display:inline-flex;align-items:center;color:#fff;text-decoration:none;margin-right:14px" href="' . esc_url( home_url( '/contact-us/' ) ) . '">Contact us</a> <a class="dbdr-link" href="' . esc_url( db_dr_url() ) . '">Search domains</a></div></section>';
			}
		}

		// Checkout steps (cart, details, payment, confirmation).
		if ( function_exists( 'db_dr_view' ) ) {
			$view = db_dr_view();
			if ( null !== $view ) {
				return '<section class="dbdr dbdr--checkout">' . $preview . $view . '</section>' . ( function_exists( 'db_dr_track_html' ) ? db_dr_track_html( $view_key ) : '' );
			}
		}

		$q    = isset( $_GET['q'] ) && is_string( $_GET['q'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_GET['q'] ) ), 0, 120 ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( function_exists( 'db_dr_typeahead_want' ) ) {
			db_dr_typeahead_want( 'dbdr-q' );
		}
		$html = '<section class="dbdr' . ( '' !== $q ? ' dbdr--wide' : '' ) . '" aria-labelledby="dbdr-h">' . $preview
			. '<h2 id="dbdr-h" class="dbdr-h">Find your perfect domain</h2>'
			. '<form class="dbdr-form" method="get" action="' . esc_url( get_permalink() ) . '" role="search">'
			. '<label class="dbdr-label" for="dbdr-q">Type the name you want</label>'
			. '<div class="dbdr-row"><input id="dbdr-q" name="q" type="search" value="' . esc_attr( $q ) . '" placeholder="yourbrand or yourbrand.com" autocomplete="off" autocapitalize="none" spellcheck="false" maxlength="120" required>'
			. '<button type="submit" class="dbdr-btn">Search domains</button></div></form>';
		if ( function_exists( 'db_dr_flash_html' ) ) {
			$html .= db_dr_flash_html();
		}

		if ( '' !== $q ) {
			// Results on the left, the cart panel on the right (db-domainreg-skin-block.php).
			$side  = ! $show && function_exists( 'db_dr_cart_side_html' );
			$html .= $side ? '<div class="dbsr"><div class="dbsr-main">' : '';
			$ip    = function_exists( 'db_wl_ip' ) ? db_wl_ip() : '';
			if ( function_exists( 'db_wl_allow' ) && ! db_wl_allow( 'dbdr_search_' . $ip, 30, MINUTE_IN_SECONDS ) ) {
				$html .= '<p class="dbdr-msg" role="alert">Too many searches in a minute. Please wait a moment and try again.</p>';
			} else {
				if ( $show && function_exists( 'db_dr_search_empty_html' ) ) {
					// No price list yet: registry status, our premium matches and ideas (the site-search panel).
					$html .= str_replace( array( '<h1 ', '</h1>' ), array( '<h2 ', '</h2>' ), db_dr_search_empty_html( $q, true ) );
				} else {
					$found = db_dr_search( $q );
					$html .= db_dr_results_html( $found, $q );
					if ( function_exists( 'db_dr_track_html' ) ) {
						$html .= db_dr_track_html( '', array( 'results' => $found['results'] ) );
					}
				}
			}
			if ( $side ) {
				$html .= '</div><aside class="dbsr-side" aria-label="Your cart">' . db_dr_cart_side_html() . '</aside></div>';
			}
		}
		$html .= $show ? '' : db_dr_cart_bar_html();
		$html .= '<p class="dbdr-note">' . ( $show ? '' : 'Prices are in US dollars, before any applicable tax. The renewal price is shown before you buy. ' )
			. 'Want a name someone already owns? <a href="' . esc_url( home_url( '/acquire-premium-domain/' ) ) . '">Our brokers can approach the owner</a>, or browse <a href="' . esc_url( home_url( '/all-domains/' ) ) . '">premium domains for sale</a>.</p>';
		$html .= '</section>';
		// No search yet: the landing sections (prices, why us, premium names, steps, FAQ).
		if ( '' === $q && function_exists( 'db_dr_landing_html' ) ) {
			$html .= db_dr_landing_html( 'page' );
		}
		return $html;
	}
);

if ( ! function_exists( 'db_dr_results_html' ) ) {
	/**
	 * Results: the exact match first as a large card, then more options.
	 *
	 * @param array<string,mixed> $r From db_dr_search().
	 * @param string              $q The search, to come back to after adding to the cart.
	 * @return string
	 */
	function db_dr_results_html( array $r, $q = '' ) {
		if ( '' !== $r['error'] ) {
			return '<p class="dbdr-msg" role="alert">' . esc_html( $r['error'] ) . '</p>';
		}
		$in_cart = function_exists( 'db_dr_cart' ) ? wp_list_pluck( db_dr_cart(), 'd' ) : array();
		$added   = isset( $_GET['added'] ) ? strtolower( sanitize_text_field( wp_unslash( $_GET['added'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$popular = (array) db_dr_settings()['promoted_tlds'];
		$cart_i  = '<svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.800" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h2l2.200 9.500h10.300L19.500 9H8"/><circle cx="9.500" cy="19" r="1.200"/><circle cx="16.500" cy="19" r="1.200"/><path d="M14 2.500v5M11.500 5h5"/></svg>';
		$more_i  = '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 11a8 8 0 1 0-2.300 5.700"/><path d="M20 5v6h-6"/></svg>';
		// "acme" + ".com": the extension is shown in the accent colour.
		$name = function ( $d ) {
			$dot = strpos( $d, '.' );
			return false === $dot ? esc_html( $d ) : esc_html( substr( $d, 0, $dot ) ) . '<b>' . esc_html( substr( $d, $dot ) ) . '</b>';
		};
		$more = function ( $d ) use ( $more_i ) {
			$sld = (string) strtok( $d, '.' );
			return '<a class="dbrw-more" href="' . esc_url( db_dr_url( 'namegen', array( 'kw' => $sld ) ) ) . '">' . $more_i . ' More like this<span class="screen-reader-text"> ' . esc_html( $d ) . '</span></a>';
		};
		// Square cart button, or a tick when the name is already in the cart.
		$button = function ( $row, $big = false ) use ( $in_cart, $q, $cart_i ) {
			if ( in_array( $row['domain'], $in_cart, true ) ) {
				return $big
					? '<a class="dbdr-btn dbdr-btn--in dbdr-btn--lg" href="' . esc_url( db_dr_url( 'customize' ) ) . '"><span aria-hidden="true">&#10003;</span> Continue<span class="screen-reader-text">: ' . esc_html( $row['domain'] ) . ' is in your cart</span></a>'
					: '<a class="dbrw-cart is-in" href="' . esc_url( db_dr_url( 'cart' ) ) . '" aria-label="' . esc_attr( $row['domain'] . ' is in your cart. View cart' ) . '"><span aria-hidden="true">&#10003;</span></a>';
			}
			return '<form method="post" action="' . esc_url( db_dr_url() ) . '" class="dbdr-addf">' . db_dr_form_fields( 'add' )
				. '<input type="hidden" name="dbdr_domain" value="' . esc_attr( $row['domain'] ) . '"><input type="hidden" name="back" value="' . esc_attr( $q ) . '">'
				. ( $big
					? '<button type="submit" class="dbdr-btn dbdr-btn--lg">Get it<span class="screen-reader-text">: add ' . esc_html( $row['domain'] ) . ' to cart</span></button>'
					: '<button type="submit" class="dbrw-cart" aria-label="' . esc_attr( 'Add ' . $row['domain'] . ' to cart' ) . '">' . $cart_i . '</button>' )
				. '</form>';
		};
		$price = function ( $row ) {
			$per = 1 === (int) $row['price_years'] ? 'for first year' : 'for ' . (int) $row['price_years'] . ' years';
			return '<p class="dbrw-price"><b>' . esc_html( db_dr_money( $row['price'] ) ) . '</b> ' . esc_html( $per ) . '</p>'
				. ( null !== $row['renew'] ? '<p class="dbrw-note">Renews at ' . esc_html( db_dr_money( $row['renew'] ) ) . '/yr</p>' : '' );
		};
		// Premium listing: Buy now at its price, the longest payment plan per month, or an offer.
		$prem_buy = function ( $row ) {
			if ( 'standard' === $row['state'] ) {
				$h = '<a class="dbdr-btn dbrw-buy" href="' . esc_url( $row['url'] ) . '">Buy ' . esc_html( '$' . number_format( (float) $row['price'], 0 ) ) . '<span class="screen-reader-text"> ' . esc_html( $row['domain'] ) . '</span></a>';
				if ( function_exists( 'db_plan_terms' ) && function_exists( 'db_plan_total_cents' ) ) {
					$terms = array_map( 'intval', (array) db_plan_terms() );
					$m     = $terms ? max( $terms ) : 0;
					if ( $m > 1 ) {
						$h .= '<a class="dbdr-btn dbdr-btn--ghost dbrw-buy" href="' . esc_url( $row['url'] ) . '">' . esc_html( db_dr_money( db_plan_total_cents( (float) $row['price'], $m ) / 100 / $m ) ) . '/mo<span class="screen-reader-text"> for ' . (int) $m . ' months, ' . esc_html( $row['domain'] ) . '</span></a>';
					}
				}
				return $h;
			}
			return '<a class="dbdr-btn dbrw-buy" href="' . esc_url( $row['offer_url'] ) . '">Make an offer<span class="screen-reader-text"> on ' . esc_html( $row['domain'] ) . '</span></a>'
				. '<a class="dbdr-btn dbdr-btn--ghost dbrw-buy" href="' . esc_url( $row['url'] ) . '">Details<span class="screen-reader-text"> of ' . esc_html( $row['domain'] ) . '</span></a>';
		};
		$prem_row = function ( $row ) use ( $name, $more, $prem_buy ) {
			return '<li class="dbrw dbrw--premium"><div class="dbrw-main"><p class="dbrw-tags"><span class="dbrw-tag dbrw-tag--prem">Premium</span> <span class="dbrw-tag dbrw-tag--ok">Sold by Domain Brothers</span></p>'
				. '<p class="dbrw-name">' . $name( $row['domain'] ) . '</p>' . $more( $row['domain'] ) . '<div class="dbrw-buys">' . $prem_buy( $row ) . '</div></div></li>';
		};

		$h = '<div class="dbdr-results" aria-live="polite">';
		if ( '' !== $added && in_array( $added, $in_cart, true ) ) {
			$h .= '<p class="dbdr-flash dbdr-flash--ok" role="status">' . esc_html( $added ) . ' is in your cart.</p>';
		}
		if ( '' !== $r['notice'] ) {
			$h .= '<p class="dbdr-msg">' . esc_html( $r['notice'] ) . '</p>';
		}
		$rows  = $r['results'];
		$first = array_shift( $rows );
		if ( $first ) {
			if ( 'premium' === $first['status'] ) {
				$h .= '<div class="dbhx dbhx--prem"><p class="dbrw-tags"><span class="dbrw-tag dbrw-tag--prem">Premium</span> <span class="dbrw-tag dbrw-tag--ok">Exact match</span></p><p class="dbhx-name">' . $name( $first['domain'] ) . '</p>'
					. '<p class="dbrw-note">An established name sold by Domain Brothers, with a secure transfer' . ( 'standard' === $first['state'] ? ' and payment plans' : '' ) . '.</p><div class="dbrw-buys">' . $prem_buy( $first ) . '</div></div>';
			} elseif ( 'available' === $first['status'] ) {
				$h .= '<div class="dbhx dbhx--ok"><p class="dbrw-tags"><span class="dbrw-tag dbrw-tag--gold">Exact match</span> <span class="dbrw-tag dbrw-tag--ok">Available</span></p><p class="dbhx-name">' . $name( $first['domain'] ) . '</p>'
					. '<div class="dbhx-buy"><div><p class="dbhx-price"><b>' . esc_html( db_dr_money( $first['price'] ) ) . '</b> ' . ( 1 === (int) $first['price_years'] ? 'for first year' : 'for ' . (int) $first['price_years'] . ' years' ) . '</p>'
					. ( null !== $first['renew'] ? '<p class="dbrw-note">Renews at ' . esc_html( db_dr_money( $first['renew'] ) ) . '/yr</p>' : '' ) . '</div>' . $button( $first, true ) . '</div></div>';
			} elseif ( 'unavailable' === $first['status'] ) {
				$h .= '<div class="dbhx dbhx--taken"><p class="dbrw-tags"><span class="dbrw-tag">Exact match</span> <span class="dbrw-tag">Taken</span></p><p class="dbhx-name">' . $name( $first['domain'] ) . '</p><p class="dbrw-note">Someone already owns this name. Our brokers can contact the owner for you, confidentially.</p>'
					. '<a class="dbdr-btn dbdr-btn--ghost" href="' . esc_url( add_query_arg( 'domain', $first['domain'], home_url( '/acquire-premium-domain/' ) ) ) . '">Ask us to acquire it</a></div>';
			} else {
				$h .= '<div class="dbhx"><p class="dbhx-name">' . $name( $first['domain'] ) . '</p><p class="dbrw-note">We could not check this name right now. Please try again in a minute.</p></div>';
			}
			// "Get them all": the exact name and its other available extensions in one click.
			$all = in_array( $first['status'], array( 'available', 'premium' ), true ) ? db_dr_results_bundle( $r['results'], $in_cart ) : array( 'names' => array() );
			if ( $all['names'] ) {
				$n     = count( $all['names'] );
				$lead  = 'premium' === $first['status'] ? 'Protect the name on other extensions' : 'Get the name on every extension';
				$h    .= '<form class="dbdr-all" method="post" action="' . esc_url( db_dr_url( 'cart' ) ) . '">' . db_dr_form_fields( 'growth_add_many' )
					. '<p class="dbdr-all-t"><strong>' . esc_html( $lead ) . '</strong> <span>' . esc_html( implode( ', ', $all['names'] ) ) . '</span></p>';
				foreach ( $all['names'] as $nm ) {
					$h .= '<input type="hidden" name="names[]" value="' . esc_attr( $nm ) . '">';
				}
				$h .= '<button type="submit" class="dbdr-btn">Add all ' . (int) $n . ' for ' . esc_html( db_dr_money( $all['total'] ) ) . '<small>/yr</small></button></form>';
			}
		}
		// What holds for every order (a strip that scrolls sideways on phones).
		$h .= '<ul class="dbrw-strip" tabindex="0" aria-label="With every domain"><li>Renewal price shown before you buy</li><li>Secure checkout by Stripe</li><li>One account for names, DNS and billing</li><li>People who answer</li></ul>';
		if ( $rows ) {
			// Filter chips by extension and availability, in the browser (no extra requests).
			$exts = array();
			foreach ( $rows as $row ) {
				$e = (string) strstr( $row['domain'], '.' );
				if ( '' !== $e && ! in_array( $e, $exts, true ) ) {
					$exts[] = $e;
				}
			}
			if ( count( $rows ) > 3 ) {
				$h .= '<div class="dbsr-filt" role="group" aria-label="Show"><button type="button" class="is-on" aria-pressed="true" data-x="">All</button><button type="button" aria-pressed="false" data-x="avail">Available</button>';
				foreach ( array_slice( $exts, 0, 8 ) as $e ) {
					$h .= '<button type="button" aria-pressed="false" data-x="' . esc_attr( $e ) . '">' . esc_html( $e ) . '</button>';
				}
				$h .= '</div><script>(function(){var g=document.querySelector(".dbsr-filt");if(!g){return;}var items=[].slice.call(document.querySelectorAll(".dbdr-results .dbrw-list--main .dbrw"));'
					. '[].forEach.call(g.querySelectorAll("button"),function(b){b.addEventListener("click",function(){var x=b.dataset.x;[].forEach.call(g.querySelectorAll("button"),function(o){o.classList.toggle("is-on",o===b);o.setAttribute("aria-pressed",o===b?"true":"false");});'
					. 'items.forEach(function(it){var n=(it.querySelector(".dbrw-name")||{}).textContent||"";it.hidden=!(x===""||(x==="avail"?it.classList.contains("dbrw--available")||it.classList.contains("dbrw--premium"):n.slice(-x.length)===x));});});});})();</script>';
			}
		if ( ! empty( $r['results'] ) ) {
			$h .= '<h3 class="dbdr-sub">Domains to book</h3><p class="dbdr-help">New names you register for 1 to 10 years, at the price shown.</p>';
		}
			$h .= '<ul class="dbrw-list dbrw-list--main">';
			foreach ( $rows as $row ) {
				if ( 'premium' === $row['status'] ) {
					$h .= $prem_row( $row );
					continue;
				}
				$tld = (string) strstr( $row['domain'], '.' );
				$h  .= '<li class="dbrw dbrw--' . esc_attr( $row['status'] ) . '"><div class="dbrw-main">'
					. ( in_array( $tld, $popular, true ) && 'available' === $row['status'] ? '<p class="dbrw-tags"><span class="dbrw-tag dbrw-tag--ok">Popular</span></p>' : '' )
					. '<p class="dbrw-name">' . $name( $row['domain'] ) . '</p>';
				if ( 'available' === $row['status'] ) {
					$h .= $price( $row ) . $more( $row['domain'] ) . '</div>' . $button( $row );
				} elseif ( 'unavailable' === $row['status'] ) {
					$h .= '<p class="dbrw-note">Taken. <a href="' . esc_url( add_query_arg( 'domain', $row['domain'], home_url( '/acquire-premium-domain/' ) ) ) . '">Ask us to acquire it</a></p></div>';
				} else {
					$h .= '<p class="dbrw-note">Could not check right now</p></div>';
				}
				$h .= '</li>';
			}
			$h .= '</ul>';
		}
		if ( '' !== $r['reg_error'] ) {
			$h .= '<p class="dbdr-msg">New registrations are unavailable right now. ' . esc_html( $r['reg_error'] ) . '</p>';
		}
		if ( ! empty( $r['premium'] ) ) {
			$h .= '<h3 class="dbdr-sub">Premium domains for &ldquo;' . esc_html( $r['sld'] ) . '&rdquo;</h3><p class="dbdr-help">Established names from our marketplace. Bought with Buy now or an offer, then transferred to you.</p><ul class="dbrw-list dbrw-list--prem">';
			foreach ( $r['premium'] as $row ) {
				$h .= $prem_row( $row );
			}
			$h .= '</ul><p class="dbdr-more"><a href="' . esc_url( home_url( '/all-domains/' ) ) . '">See all premium domains</a></p>';
		}
		if ( ! empty( $r['ideas'] ) ) {
			$h .= '<h3 class="dbdr-sub">More names you could book</h3><p class="dbdr-help">Names with a close meaning, or the name with a short word added, on the extensions we sell.</p><ul class="dbrw-list dbrw-list--ideas">';
			foreach ( $r['ideas'] as $row ) {
				$h .= '<li class="dbrw dbrw--available"><div class="dbrw-main"><p class="dbrw-name">' . $name( $row['domain'] ) . '</p><p class="dbrw-state">Available</p></div>' . $button( $row ) . '</li>';
			}
			$h .= '</ul>';
		} elseif ( '' !== $r['sld'] ) {
			$links = array();
			foreach ( db_dr_suggestions( $r['sld'] ) as $n ) {
				$links[] = '<a href="' . esc_url( add_query_arg( 'q', $n, db_dr_url() ) ) . '">' . esc_html( $n ) . '</a>';
			}
			$h .= '<p class="dbdr-sugg">Try also: ' . implode( ' ', $links ) . '</p>';
		}
		return $h . ( function_exists( 'db_dr_results_faq_html' ) ? db_dr_results_faq_html() : '' ) . '</div>';
	}

	/**
	 * Bar under the results while the cart has names.
	 *
	 * @return string
	 */
	function db_dr_cart_bar_html() {
		$n = function_exists( 'db_dr_cart' ) ? count( db_dr_cart() ) : 0;
		if ( ! $n ) {
			return '';
		}
		return '<div class="dbdr-bar" role="region" aria-label="Cart"><a class="dbdr-btn dbdr-bar-go" href="' . esc_url( db_dr_url( 'customize' ) ) . '">Continue to cart <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.800" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h2l2.200 9.500h10.300L19.500 9H8"/><circle cx="9.500" cy="19" r="1.200"/><circle cx="16.500" cy="19" r="1.200"/></svg> <b>' . (int) $n . '</b><span class="screen-reader-text"> item' . ( 1 === $n ? '' : 's' ) . ' in your cart</span></a></div>';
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
			. '.dbdr-msg{margin:16px 0 0}'
			. '.dbdr-hero{margin:24px 0 8px;padding:24px;border-radius:14px;border:2px solid #e3e6ea;background:#fff}.dbdr-hero--ok{border-color:#9bd14b;background:#f7fdf0}'
			. '.dbdr-hero-k{margin:0;font-size:13px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:#067647}.dbdr-hero--taken .dbdr-hero-k{color:#6b7280}'
			. '.dbdr-hero-name{margin:4px 0 12px;font-size:clamp(24px,4vw,36px);font-weight:800;word-break:break-all}'
			. '.dbdr-hero-buy{display:flex;flex-wrap:wrap;align-items:center;gap:10px 20px}.dbdr-hero .dbdr-price{font-size:24px}'
			. '.dbdr-price small{font-size:.6em;font-weight:600;color:#555}.dbdr-btn--lg{min-height:52px;padding:0 28px;font-size:17px}'
			. '.dbdr-btn--in{background:#067647}'
			. '.dbdr-hero--prem{border-color:#c9a227;background:#fffbea}.dbdr-hero--prem .dbdr-hero-k{color:#8a6d00}.dbdr-hero-sub{margin:0 0 12px;color:#444}'
			. '.dbdr-badge{display:inline-block;padding:2px 8px;border-radius:999px;background:#c9a227;color:#1f1600;font-size:12px;font-weight:700;letter-spacing:.02em;text-transform:none;margin-right:6px}'
			. '.dbdr-price--offer{font-weight:600;color:#444}.dbdr-help{font-size:14px;color:#555;margin:4px 0 0}.dbdr-addf{margin:0}.dbdr-sub{font-size:18px;margin:24px 0 0}'
			. '.dbdr-bar{position:sticky;bottom:12px;z-index:5;display:flex;justify-content:space-between;align-items:center;gap:12px;margin:20px 0 0;padding:12px 16px;border-radius:12px;background:#0b1f3a;color:#fff;box-shadow:0 8px 24px rgba(11,31,58,.25)}'
			. '.dbdr-all{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px 16px;margin:0 0 8px;padding:14px 16px;border:1px dashed #9bd14b;border-radius:10px;background:#fff}.dbdr-all-t{margin:0;flex:1 1 260px}.dbdr-all-t span{display:block;font-size:14px;color:#444;word-break:break-word}.dbdr-all .dbdr-btn small{font-size:.8em;font-weight:600;margin-left:2px}'
			. '.dbdr-bar .dbdr-btn{background:#9bd14b;color:#0b1f3a}.dbdr-note,.dbdr-sugg{font-size:14px;color:#444;margin:12px 0 0}'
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
