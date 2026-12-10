<?php
/**
 * Domain registration (white-label, Host IT Smart WHMCS backend): pure rules.
 *
 * No WordPress calls in this file, so every rule is tested offline by
 * tests/domainreg/domainreg-test.php. The WordPress side (settings screen,
 * HTTP calls, cron) is db-domainreg-block.php.
 *
 * Source of the rules: "White-Label Domain Registration: Developer Build Guide"
 * (Host IT Smart). Only our server ever talks to WHMCS; visitors never see it.
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'DB_DR_TESTING' ) ) {
	exit;
}

if ( ! function_exists( 'db_dr_allowed_commands' ) ) {
	/**
	 * The WHMCS API commands the API role allows. Anything else is refused
	 * before a request is made, so a coding mistake can never reach WHMCS.
	 *
	 * @return string[]
	 */
	function db_dr_allowed_commands() {
		return array(
			'GetCurrencies', 'GetTLDPricing', 'DomainWhois',
			'AddClient', 'AddContact', 'GetClients', 'GetClientsDetails', 'UpdateClient',
			'AddOrder', 'AcceptOrder', 'GetOrders', 'GetClientsDomains',
			'DomainGetNameservers', 'DomainUpdateNameservers',
			'DomainGetWhoisInfo', 'DomainUpdateWhoisInfo',
			'DomainGetLockingStatus', 'DomainUpdateLockingStatus',
			'DomainRequestEPP', 'UpdateClientDomain',
			'GetInvoices', 'GetInvoice', 'GetTransactions', 'AddInvoicePayment',
			'AddUser',
			'GetTicket', 'GetTickets', 'GetSupportDepartments', 'OpenTicket', 'AddTicketReply', 'UpdateTicket',
		);
	}

	/**
	 * Commands that change something. They are sent once and never repeated
	 * automatically: a repeat could create a second client, order or payment.
	 *
	 * @return string[]
	 */
	function db_dr_never_retry_commands() {
		return array(
			'AddClient', 'AddOrder', 'AcceptOrder', 'AddInvoicePayment', 'UpdateClient', 'UpdateClientDomain',
			'DomainUpdateNameservers', 'DomainUpdateWhoisInfo', 'DomainUpdateLockingStatus',
			'DomainRequestEPP', 'AddContact', 'AddUser', 'OpenTicket', 'AddTicketReply', 'UpdateTicket',
		);
	}

	/**
	 * Commands we never send. We never register, renew, transfer or cancel at the registrar
	 * directly: that is WHMCS's job. AcceptOrder is allowed since 9 Dec 2026 (supplier
	 * architecture, section 7 step 4): it asks WHMCS to start the registration of a PAID
	 * order, it does not talk to the registrar from here.
	 *
	 * @return string[]
	 */
	function db_dr_forbidden_commands() {
		return array( 'DomainRegister', 'DomainRenew', 'DomainTransfer', 'CancelOrder', 'DeleteClient' );
	}

	/**
	 * Read-only commands (safe to repeat once after a network error).
	 *
	 * @return string[]
	 */
	function db_dr_read_commands() {
		return array_values( array_diff( db_dr_allowed_commands(), db_dr_never_retry_commands() ) );
	}

	/**
	 * Whether a command may be sent now.
	 *
	 * @param string $action  WHMCS command name (case-sensitive, as WHMCS expects).
	 * @param bool   $enabled Whether selling is switched on in the settings.
	 * @return string Empty when allowed, otherwise the reason.
	 */
	function db_dr_command_policy( $action, $enabled ) {
		$action = (string) $action;
		if ( in_array( $action, db_dr_forbidden_commands(), true ) ) {
			return $action . ' is never sent: registrar actions run inside WHMCS, not from this site.';
		}
		if ( ! in_array( $action, db_dr_allowed_commands(), true ) ) {
			return $action . ' is not one of the commands the API role allows.';
		}
		// While selling is off, only reads and the one-time owner user set-up may run.
		// AddInvoicePayment stays allowed: a payment already taken must still be recorded.
		if ( ! $enabled && ! in_array( $action, array( 'AddUser', 'AddInvoicePayment' ), true ) && in_array( $action, db_dr_never_retry_commands(), true ) ) {
			return $action . ' changes data and domain registration is switched off.';
		}
		return '';
	}

	/**
	 * Whether a command may be repeated once after a network failure.
	 *
	 * @param string $action WHMCS command.
	 * @return bool
	 */
	function db_dr_may_retry( $action ) {
		return in_array( (string) $action, db_dr_read_commands(), true );
	}

	/**
	 * Replace credentials and personal data with a marker before anything is logged.
	 * Works on nested arrays; keys are matched case-insensitively.
	 *
	 * @param mixed $data Request fields or a decoded response.
	 * @return mixed
	 */
	function db_dr_redact( $data ) {
		static $keys = null;
		if ( null === $keys ) {
			$keys = array_flip(
				array(
					'identifier', 'secret', 'password', 'password2', 'accesskey', 'apikey', 'api_key',
					'email', 'firstname', 'lastname', 'fullname', 'companyname', 'address1', 'address2',
					'city', 'state', 'postcode', 'phonenumber', 'phone', 'tax_id', 'taxid',
					'eppcode', 'epp', 'transferauthcode', 'authcode', 'ip', 'lastlogin',
				)
			);
		}
		if ( ! is_array( $data ) ) {
			return $data;
		}
		$out = array();
		foreach ( $data as $k => $v ) {
			if ( is_string( $k ) && isset( $keys[ strtolower( $k ) ] ) ) {
				$out[ $k ] = '' === $v || null === $v ? '' : '[redacted]';
			} elseif ( is_array( $v ) ) {
				$out[ $k ] = db_dr_redact( $v );
			} else {
				$out[ $k ] = $v;
			}
		}
		return $out;
	}

	/**
	 * Remove secrets that WHMCS sometimes echoes inside free text (an error
	 * message can quote the identifier). Also masks e-mail addresses.
	 *
	 * @param string   $text    Message.
	 * @param string[] $secrets Values to remove.
	 * @return string
	 */
	function db_dr_scrub_text( $text, array $secrets = array() ) {
		$text = (string) $text;
		foreach ( $secrets as $s ) {
			$s = (string) $s;
			if ( strlen( $s ) >= 6 ) {
				$text = str_replace( $s, '[redacted]', $text );
			}
		}
		$text = preg_replace( '/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', '[email]', $text );
		return mb_substr( trim( (string) $text ), 0, 300 );
	}

	/**
	 * Normalise a WHMCS API address. Accepts the site root or the full
	 * /includes/api.php path; refuses anything that is not plain https.
	 *
	 * @param string $url Input.
	 * @return array{0:string,1:string} [url, error]
	 */
	function db_dr_normalise_api_url( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return array( '', '' );
		}
		$p = parse_url( $url );
		if ( ! is_array( $p ) || empty( $p['host'] ) || empty( $p['scheme'] ) ) {
			return array( '', 'The API address is not a valid URL.' );
		}
		if ( 'https' !== strtolower( $p['scheme'] ) ) {
			return array( '', 'The API address must start with https://.' );
		}
		if ( isset( $p['user'] ) || isset( $p['pass'] ) || isset( $p['query'] ) || isset( $p['fragment'] ) ) {
			return array( '', 'The API address must not contain a user name, password or query string.' );
		}
		$host = strtolower( $p['host'] );
		if ( ! preg_match( '/^(?=.{4,253}$)([a-z0-9](?:[a-z0-9\-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $host ) ) {
			return array( '', 'The API address must use a public host name.' );
		}
		$path = isset( $p['path'] ) ? rtrim( $p['path'], '/' ) : '';
		if ( ! preg_match( '#/includes/api\.php$#', $path ) ) {
			if ( preg_match( '#\.php$#', $path ) ) {
				return array( '', 'The API address must end in /includes/api.php.' );
			}
			$path .= '/includes/api.php';
		}
		$port = isset( $p['port'] ) ? ':' . (int) $p['port'] : '';
		return array( 'https://' . $host . $port . $path, '' );
	}

	/**
	 * Parse a list of name servers (one per line, commas or spaces).
	 *
	 * @param string $raw Input.
	 * @return array{0:string[],1:string} [hosts, error]
	 */
	function db_dr_parse_nameservers( $raw ) {
		$parts = preg_split( '/[\s,;]+/', strtolower( trim( (string) $raw ) ), -1, PREG_SPLIT_NO_EMPTY );
		$out   = array();
		foreach ( $parts as $h ) {
			$h = rtrim( $h, '.' );
			if ( ! preg_match( '/^(?=.{4,253}$)([a-z0-9](?:[a-z0-9\-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $h ) ) {
				return array( array(), '"' . $h . '" is not a valid name server.' );
			}
			if ( ! in_array( $h, $out, true ) ) {
				$out[] = $h;
			}
		}
		if ( $out && ( count( $out ) < 2 || count( $out ) > 5 ) ) {
			return array( array(), 'Enter between 2 and 5 name servers (registries require at least 2).' );
		}
		return array( $out, '' );
	}

	/**
	 * Parse a list of extensions ("com, .net co.uk"). Stored with a leading dot.
	 *
	 * @param string $raw Input.
	 * @return array{0:string[],1:string} [tlds, error]
	 */
	function db_dr_parse_tlds( $raw ) {
		$parts = preg_split( '/[\s,;]+/', strtolower( trim( (string) $raw ) ), -1, PREG_SPLIT_NO_EMPTY );
		$out   = array();
		foreach ( $parts as $t ) {
			$t = '.' . ltrim( $t, '.' );
			if ( ! preg_match( '/^\.[a-z0-9](?:[a-z0-9\-]{0,61}[a-z0-9])?(?:\.[a-z]{2,63})?$/', $t ) ) {
				return array( array(), '"' . $t . '" is not a valid extension.' );
			}
			if ( ! in_array( $t, $out, true ) ) {
				$out[] = $t;
			}
		}
		if ( count( $out ) > 200 ) {
			return array( array(), 'At most 200 extensions.' );
		}
		return array( $out, '' );
	}

	/**
	 * Default settings (no secrets here; those are stored separately).
	 *
	 * @return array<string,mixed>
	 */
	function db_dr_default_settings() {
		return array(
			'enabled'         => false,
			'env'             => 'staging',
			'live_url'        => 'https://manage.hostitsmart.com/includes/api.php',
			'staging_url'     => '',
			'client_group_id' => 0,
			'owner_user_id'   => 0,
			'currency_id'     => 0,
			'payment_method'  => 'mailin',
			'notice_email'    => '',
			'nameservers'     => array(),
			'tlds'            => array( '.com', '.net', '.org', '.io', '.co', '.ca', '.ai' ),
			'promoted_tlds'   => array( '.com', '.ca', '.io' ),
			'invoice_name'    => 'Domain Brothers',
			'invoice_tax_id'  => '',
			'invoice_address' => '',
			'whmcs_tz'        => 'Asia/Kolkata',
			'accept_order'    => true,
			'reminder_expiry'  => '30, 14, 7, 3, 1, 0',
			'reminder_invoice' => '14, 3, 0, -1, -3, -7',
			'webhook_ips'     => '',
			'ticket_depts'    => '',
		);
	}

	/**
	 * Validate the settings form. Unknown keys are dropped.
	 *
	 * @param array<string,mixed> $in      Raw input (already unslashed).
	 * @param array<string,mixed> $current Saved settings (used for kept values).
	 * @return array{0:array<string,mixed>,1:string[]} [settings, errors]
	 */
	function db_dr_validate_settings( array $in, array $current ) {
		$s   = array_merge( db_dr_default_settings(), $current );
		$err = array();

		$s['env'] = isset( $in['env'] ) && 'live' === $in['env'] ? 'live' : 'staging';

		foreach ( array( 'live_url' => 'Live', 'staging_url' => 'Staging' ) as $k => $label ) {
			if ( array_key_exists( $k, $in ) ) {
				list( $u, $e ) = db_dr_normalise_api_url( $in[ $k ] );
				if ( '' !== $e ) {
					$err[] = $label . ': ' . $e;
				} else {
					$s[ $k ] = $u;
				}
			}
		}

		foreach ( array( 'client_group_id', 'owner_user_id', 'currency_id' ) as $k ) {
			if ( array_key_exists( $k, $in ) ) {
				$v = trim( (string) $in[ $k ] );
				if ( '' === $v ) {
					$s[ $k ] = 0;
				} elseif ( ctype_digit( $v ) && strlen( $v ) <= 9 ) {
					$s[ $k ] = (int) $v;
				} else {
					$err[] = ucfirst( str_replace( '_', ' ', $k ) ) . ' must be a whole number.';
				}
			}
		}

		if ( array_key_exists( 'payment_method', $in ) ) {
			$v = strtolower( trim( (string) $in['payment_method'] ) );
			if ( preg_match( '/^[a-z0-9_]{1,40}$/', $v ) ) {
				$s['payment_method'] = $v;
			} else {
				$err[] = 'Payment method must be the WHMCS system name, for example mailin.';
			}
		}

		if ( array_key_exists( 'accept_order_f', $in ) ) {
			$s['accept_order'] = ! empty( $in['accept_order'] );
		}
		foreach ( array( 'reminder_expiry' => array( 'Expiry reminder days', array( 30, 14, 7, 3, 1, 0 ) ), 'reminder_invoice' => array( 'Renewal invoice reminder days', array( 14, 3, 0, -1, -3, -7 ) ) ) as $k => $def ) {
			if ( array_key_exists( $k, $in ) ) {
				$days = db_dr_parse_days( $in[ $k ], array() );
				if ( $days ) {
					$s[ $k ] = implode( ', ', $days );
				} else {
					$err[] = $def[0] . ': enter whole numbers from -60 to 120 separated by commas, up to 8 (for example ' . implode( ', ', $def[1] ) . ').';
				}
			}
		}
		if ( array_key_exists( 'ticket_depts', $in ) ) {
			$lines = array();
			foreach ( db_dr_parse_depts( $in['ticket_depts'] ) as $k => $d ) {
				$lines[] = $k . ': ' . $d['id'] . ': ' . $d['label'];
			}
			$s['ticket_depts'] = implode( "\n", $lines );
		}
		if ( array_key_exists( 'webhook_ips', $in ) ) {
			list( $ips, $e ) = db_dr_parse_ip_list( $in['webhook_ips'] );
			if ( '' !== $e ) {
				$err[] = $e;
			} else {
				$s['webhook_ips'] = implode( ', ', $ips );
			}
		}

		if ( array_key_exists( 'notice_email', $in ) ) {
			$v = trim( (string) $in['notice_email'] );
			if ( '' === $v || false !== filter_var( $v, FILTER_VALIDATE_EMAIL ) ) {
				$s['notice_email'] = $v;
			} else {
				$err[] = 'Notices mailbox is not a valid e-mail address.';
			}
		}

		if ( array_key_exists( 'nameservers', $in ) ) {
			list( $ns, $e ) = db_dr_parse_nameservers( $in['nameservers'] );
			if ( '' !== $e ) {
				$err[] = $e;
			} elseif ( '' !== db_dr_brand_leak( implode( ' ', $ns ) ) ) {
				// Customers see their name servers: they must be white-label (e.g. ns1.domainbrothers.com).
				$err[] = 'Name servers must be white-label addresses on our own domain (for example ns1.domainbrothers.com). Customers see them, so the supplier\'s name servers cannot be used.';
			} else {
				$s['nameservers'] = $ns;
			}
		}

		foreach ( array( 'tlds' => 'Extensions sold', 'promoted_tlds' => 'Promoted extensions' ) as $k => $label ) {
			if ( array_key_exists( $k, $in ) ) {
				list( $t, $e ) = db_dr_parse_tlds( $in[ $k ] );
				if ( '' !== $e ) {
					$err[] = $label . ': ' . $e;
				} else {
					$s[ $k ] = $t;
				}
			}
		}
		$extra = array_diff( $s['promoted_tlds'], $s['tlds'] );
		if ( $extra ) {
			$err[]              = 'Promoted extensions must also be sold: ' . implode( ', ', $extra ) . '.';
			$s['promoted_tlds'] = array_values( array_intersect( $s['promoted_tlds'], $s['tlds'] ) );
		}

		if ( array_key_exists( 'whmcs_tz', $in ) ) {
			$v = trim( (string) $in['whmcs_tz'] );
			if ( in_array( $v, timezone_identifiers_list(), true ) ) {
				$s['whmcs_tz'] = $v;
			} else {
				$err[] = 'WHMCS time zone must be a name such as Asia/Kolkata.';
			}
		}

		$text = array(
			'invoice_name'    => 120,
			'invoice_tax_id'  => 60,
			'invoice_address' => 400,
		);
		foreach ( $text as $k => $max ) {
			if ( array_key_exists( $k, $in ) ) {
				$v = trim( preg_replace( '/[^\P{C}\n]+/u', '', (string) $in[ $k ] ) );
				if ( 'invoice_address' !== $k ) {
					$v = preg_replace( '/\s+/', ' ', $v );
				}
				$s[ $k ] = mb_substr( $v, 0, $max );
			}
		}

		$want_on      = ! empty( $in['enabled'] );
		$s['enabled'] = false;
		if ( $want_on ) {
			$missing = db_dr_missing_for_launch( $s, true );
			if ( $missing ) {
				$err[] = 'Domain registration stays off until these are set: ' . implode( '; ', $missing ) . '.';
			} else {
				$s['enabled'] = true;
			}
		}
		return array( $s, $err );
	}

	/**
	 * What is still missing before selling can be switched on.
	 *
	 * @param array<string,mixed> $s           Settings.
	 * @param bool                $have_secret Whether the identifier and secret for the chosen environment are saved.
	 * @return string[] Human-readable items.
	 */
	function db_dr_missing_for_launch( array $s, $have_secret ) {
		$s    = array_merge( db_dr_default_settings(), $s );
		$miss = array();
		$url  = 'live' === $s['env'] ? $s['live_url'] : $s['staging_url'];
		if ( '' === $url ) {
			$miss[] = ucfirst( $s['env'] ) . ' API address';
		}
		if ( ! $have_secret ) {
			$miss[] = ucfirst( $s['env'] ) . ' API identifier and secret';
		}
		if ( $s['client_group_id'] < 1 ) {
			$miss[] = 'client group ID';
		}
		if ( $s['owner_user_id'] < 1 ) {
			$miss[] = 'owner user ID';
		}
		if ( $s['currency_id'] < 1 ) {
			$miss[] = 'USD currency ID';
		}
		if ( '' === $s['notice_email'] ) {
			$miss[] = 'notices mailbox';
		}
		if ( count( $s['nameservers'] ) < 2 ) {
			$miss[] = 'default name servers';
		}
		if ( ! $s['tlds'] ) {
			$miss[] = 'extensions sold';
		}
		if ( '' === $s['invoice_name'] || '' === $s['invoice_address'] ) {
			$miss[] = 'invoice legal name and address';
		}
		return $miss;
	}

	/**
	 * Build the POST body for one WHMCS API call.
	 *
	 * @param string              $identifier API credential identifier.
	 * @param string              $secret     API credential secret.
	 * @param string              $action     Command.
	 * @param array<string,mixed> $params     Command parameters.
	 * @return array<string,mixed>
	 */
	function db_dr_build_request( $identifier, $secret, $action, array $params ) {
		// Our own fields always win; a parameter can never replace the credentials or the command.
		unset( $params['identifier'], $params['secret'], $params['action'], $params['responsetype'], $params['username'], $params['password'], $params['accesskey'] );
		return array_merge(
			$params,
			array(
				'identifier'   => (string) $identifier,
				'secret'       => (string) $secret,
				'action'       => (string) $action,
				'responsetype' => 'json',
			)
		);
	}

	/**
	 * Turn a WHMCS HTTP response into a result.
	 *
	 * @param int    $code HTTP status.
	 * @param string $body Response body.
	 * @return array{ok:bool,data:array<string,mixed>,error:string,kind:string}
	 *   kind: '' | 'auth' | 'ip' | 'http' | 'format' | 'api'
	 */
	function db_dr_parse_response( $code, $body ) {
		$code = (int) $code;
		$data = json_decode( (string) $body, true );
		if ( ! is_array( $data ) ) {
			if ( $code >= 500 ) {
				return array( 'ok' => false, 'data' => array(), 'error' => 'WHMCS answered with a server error (HTTP ' . $code . ').', 'kind' => 'http' );
			}
			if ( 403 === $code ) {
				return array( 'ok' => false, 'data' => array(), 'error' => 'WHMCS refused the request (HTTP 403). The server IP is probably not on the API allow-list yet.', 'kind' => 'ip' );
			}
			return array( 'ok' => false, 'data' => array(), 'error' => 'WHMCS did not answer with JSON (HTTP ' . $code . '). Check the API address.', 'kind' => 'format' );
		}
		if ( isset( $data['result'] ) && 'success' === $data['result'] ) {
			return array( 'ok' => true, 'data' => $data, 'error' => '', 'kind' => '' );
		}
		$msg  = isset( $data['message'] ) ? (string) $data['message'] : 'WHMCS returned an error without a message.';
		$kind = 'api';
		if ( preg_match( '/invalid ip/i', $msg ) ) {
			$kind = 'ip';
			$msg .= ' Ask Host IT Smart to add our server IP to the API allow-list.';
		} elseif ( preg_match( '/authentication failed|invalid (?:api )?credentials|invalid permissions|not allowed/i', $msg ) ) {
			$kind = preg_match( '/permission|not allowed/i', $msg ) ? 'api' : 'auth';
		}
		return array( 'ok' => false, 'data' => $data, 'error' => $msg, 'kind' => $kind );
	}

	/**
	 * Currencies from a GetCurrencies response, as id => "USD ($)".
	 *
	 * @param array<string,mixed> $data Decoded response.
	 * @return array<int,string>
	 */
	function db_dr_currencies( array $data ) {
		$out  = array();
		$list = isset( $data['currencies']['currency'] ) && is_array( $data['currencies']['currency'] ) ? $data['currencies']['currency'] : array();
		foreach ( $list as $c ) {
			if ( is_array( $c ) && isset( $c['id'], $c['code'] ) ) {
				$out[ (int) $c['id'] ] = strtoupper( (string) $c['code'] ) . ( isset( $c['prefix'] ) && '' !== $c['prefix'] ? ' (' . $c['prefix'] . ')' : '' );
			}
		}
		ksort( $out );
		return $out;
	}

	/**
	 * Key used to stop the same write from being sent twice in quick succession
	 * (double click, two tabs). Built from the command and its parameters.
	 *
	 * @param string              $action Command.
	 * @param array<string,mixed> $params Parameters.
	 * @return string
	 */
	function db_dr_write_lock_key( $action, array $params ) {
		// Generated values (a fresh random password) must not make a repeat look new.
		unset( $params['password2'], $params['password'], $params['date'] );
		ksort( $params );
		return 'db_dr_w_' . substr( hash( 'sha256', $action . '|' . json_encode( $params ) ), 0, 32 );
	}

	/* ------------------------------------------------ Stage 2: customer accounts */

	/**
	 * WHMCS phone format "+CC.NUMBER" from a country calling code and a number.
	 *
	 * @param string $cc  Calling code ("1", "+44").
	 * @param string $num Number with any spacing.
	 * @return string Empty when invalid.
	 */
	function db_dr_format_phone( $cc, $num ) {
		$cc  = preg_replace( '/\D+/', '', (string) $cc );
		$num = preg_replace( '/\D+/', '', (string) $num );
		if ( ! preg_match( '/^[1-9]\d{0,2}$/', $cc ) || strlen( $num ) < 4 || strlen( $cc . $num ) > 15 ) {
			return '';
		}
		return '+' . $cc . '.' . $num;
	}

	/**
	 * Validate the contact details we send to AddClient / UpdateClient.
	 * Only these fields ever reach WHMCS from customer input (guide 7.3).
	 *
	 * @param array<string,mixed> $in Raw input.
	 * @return array{0:array<string,string>,1:array<string,string>} [fields, errors by field]
	 */
	function db_dr_client_fields( array $in ) {
		$text = function ( $k, $max ) use ( $in ) {
			$v = isset( $in[ $k ] ) && is_scalar( $in[ $k ] ) ? (string) $in[ $k ] : '';
			$v = preg_replace( '/[^\P{C}]+/u', '', $v );
			return mb_substr( trim( preg_replace( '/\s+/u', ' ', $v ) ), 0, $max );
		};
		$f   = array(
			'firstname'   => $text( 'firstname', 60 ),
			'lastname'    => $text( 'lastname', 60 ),
			'companyname' => $text( 'companyname', 100 ),
			'email'       => strtolower( $text( 'email', 190 ) ),
			'address1'    => $text( 'address1', 100 ),
			'address2'    => $text( 'address2', 100 ),
			'city'        => $text( 'city', 60 ),
			'state'       => $text( 'state', 60 ),
			'postcode'    => strtoupper( $text( 'postcode', 20 ) ),
			'country'     => strtoupper( $text( 'country', 2 ) ),
			'phonenumber' => db_dr_format_phone( $text( 'phone_cc', 5 ), $text( 'phone', 25 ) ),
			'tax_id'      => $text( 'tax_id', 40 ),
		);
		$err = array();
		foreach ( array( 'firstname' => 'First name', 'lastname' => 'Last name', 'address1' => 'Address', 'city' => 'City', 'state' => 'State or province', 'postcode' => 'Postal code' ) as $k => $label ) {
			if ( '' === $f[ $k ] ) {
				$err[ $k ] = $label . ' is required.';
			}
		}
		if ( false === filter_var( $f['email'], FILTER_VALIDATE_EMAIL ) ) {
			$err['email'] = 'Enter a valid e-mail address.';
		}
		if ( ! preg_match( '/^[A-Z]{2}$/', $f['country'] ) ) {
			$err['country'] = 'Choose a country.';
		}
		if ( '' === $f['phonenumber'] ) {
			$err['phone'] = 'Enter a phone number with its country code.';
		}
		if ( '' !== $f['postcode'] && ! preg_match( '/^[A-Z0-9][A-Z0-9 \-]{1,18}[A-Z0-9]$/', $f['postcode'] ) ) {
			$err['postcode'] = 'Enter a valid postal code.';
		}
		if ( preg_match( '/[<>]/', implode( '', $f ) ) ) {
			$err['form'] = 'Remove the < and > characters.';
		}
		return array( $f, $err );
	}

	/**
	 * What a WHMCS client status means for the customer area.
	 *
	 * @param string $status Status from GetClientsDetails (Active, Inactive, Closed).
	 * @return string 'active', 'hold' (Inactive or Closed) or 'unknown' (empty or new wording: fail open for viewing).
	 */
	function db_dr_client_status_gate( $status ) {
		$s = strtolower( trim( (string) $status ) );
		if ( 'active' === $s ) {
			return 'active';
		}
		if ( 'inactive' === $s || 'closed' === $s ) {
			return 'hold';
		}
		return 'unknown';
	}

	/**
	 * Customer wording when the account is on hold (no supplier names).
	 *
	 * @return string
	 */
	function db_dr_client_hold_text() {
		return 'Your account is on hold, so new orders and changes are paused. Your names are not affected. Contact us and we will sort it out.';
	}

	/**
	 * Form values for Account details from a GetClientsDetails answer (phone split into
	 * country code and number, as the form asks for them).
	 *
	 * @param array<string,mixed> $data GetClientsDetails response.
	 * @return array<string,string>
	 */
	function db_dr_client_form_values( array $data ) {
		$c   = isset( $data['client'] ) && is_array( $data['client'] ) ? $data['client'] : $data;
		$get = function ( $k ) use ( $c ) {
			return isset( $c[ $k ] ) && is_scalar( $c[ $k ] ) ? trim( (string) $c[ $k ] ) : '';
		};
		$out = array();
		foreach ( array( 'firstname', 'lastname', 'companyname', 'email', 'address1', 'address2', 'city', 'state', 'postcode' ) as $k ) {
			$out[ $k ] = $get( $k );
		}
		$out['country'] = strtoupper( '' !== $get( 'countrycode' ) ? $get( 'countrycode' ) : $get( 'country' ) );
		$out['tax_id']  = '' !== $get( 'tax_id' ) ? $get( 'tax_id' ) : $get( 'taxid' );
		$phone          = $get( 'phonenumberformatted' ) ? $get( 'phonenumberformatted' ) : $get( 'phonenumber' );
		$out['phone_cc'] = '';
		$out['phone']    = '';
		if ( preg_match( '/^\+?(\d{1,3})\.(.+)$/', $phone, $m ) ) {
			$out['phone_cc'] = '+' . $m[1];
			$out['phone']    = trim( $m[2] );
		} elseif ( '' !== $phone ) {
			$cc              = $get( 'phonecc' );
			$out['phone_cc'] = '' !== $cc ? '+' . ltrim( $cc, '+' ) : '';
			$out['phone']    = $phone;
		}
		return $out;
	}

	/**
	 * UpdateClient parameters for Account details. The e-mail is never changed here:
	 * it links the Domain Brothers sign-in to the WHMCS client.
	 *
	 * @param int                  $clientid Client.
	 * @param array<string,string> $f        Validated fields (db_dr_client_fields).
	 * @return array<string,mixed>
	 */
	function db_dr_update_client_params( $clientid, array $f ) {
		$p = array( 'clientid' => (int) $clientid );
		foreach ( array( 'firstname', 'lastname', 'companyname', 'address1', 'address2', 'city', 'state', 'postcode', 'country', 'phonenumber', 'tax_id' ) as $k ) {
			if ( array_key_exists( $k, $f ) ) {
				$p[ $k ] = (string) $f[ $k ];
			}
		}
		return $p;
	}

	/**
	 * Per-client notice address by plus-addressing (whmcs-notices+1042@example.com).
	 *
	 * @param string $mailbox  Notices mailbox.
	 * @param int    $clientid WHMCS client ID.
	 * @return string
	 */
	function db_dr_notice_address( $mailbox, $clientid ) {
		$at = strrpos( (string) $mailbox, '@' );
		if ( false === $at || (int) $clientid < 1 ) {
			return (string) $mailbox;
		}
		$local = substr( $mailbox, 0, $at );
		$local = false !== strpos( $local, '+' ) ? substr( $local, 0, strpos( $local, '+' ) ) : $local;
		return $local . '+' . (int) $clientid . substr( $mailbox, $at );
	}

	/**
	 * AddClient parameters (guide 7.1 step 3).
	 *
	 * @param array<string,string> $f  Validated fields.
	 * @param array<string,mixed>  $s  Settings.
	 * @param string               $ip Customer IP.
	 * @return array<string,mixed>
	 */
	function db_dr_add_client_params( array $f, array $s, $ip ) {
		$p = $f;
		if ( '' === $p['tax_id'] ) {
			unset( $p['tax_id'] );
		}
		return array_merge(
			$p,
			array(
				'owner_user_id' => (int) $s['owner_user_id'],
				'groupid'       => (int) $s['client_group_id'],
				'currency'      => (int) $s['currency_id'],
				'noemail'       => 1,
				'clientip'      => (string) $ip,
				'taxexempt'     => 1, // Domain Brothers is the seller and charges no tax (supplier architecture, section 4). Verify on 8.4.1.
			)
		);
	}

	/**
	 * AddContact parameters for the notice contact (guide 7.1 step 4).
	 *
	 * @param int    $clientid Client.
	 * @param string $mailbox  Notices mailbox.
	 * @return array<string,mixed>
	 */
	function db_dr_notice_contact_params( $clientid, $mailbox ) {
		return array(
			'clientid'                      => (int) $clientid,
			'firstname'                     => 'Domain Brothers',
			'lastname'                      => 'Notices',
			'email'                         => db_dr_notice_address( $mailbox, $clientid ),
			'email_preferences[general]'    => 0,
			'email_preferences[product]'    => 0,
			'email_preferences[domain]'     => 1,
			'email_preferences[invoice]'    => 0,
			'email_preferences[support]'    => 0,
			'email_preferences[affiliate]'  => 0,
		);
	}

	/**
	 * UpdateClient parameters that switch off every WHMCS e-mail to the customer (step 5).
	 *
	 * @param int $clientid Client.
	 * @return array<string,mixed>
	 */
	function db_dr_emails_off_params( $clientid ) {
		$p = array( 'clientid' => (int) $clientid );
		foreach ( array( 'general', 'product', 'domain', 'invoice', 'support', 'affiliate' ) as $k ) {
			$p[ 'email_preferences[' . $k . ']' ] = 0;
		}
		return $p;
	}

	/**
	 * The next step for linking a customer to a WHMCS client. The steps resume
	 * after any failure and AddClient can never run twice for one e-mail.
	 *
	 * @param array<string,mixed>|null $row Our row (client_id, contact_id, emails_off, status, looked_up).
	 * @return string lookup | add | contact | emails_off | done | clash
	 */
	function db_dr_client_next_step( $row ) {
		if ( ! is_array( $row ) ) {
			return 'lookup';
		}
		if ( isset( $row['status'] ) && 'clash' === $row['status'] ) {
			return 'clash';
		}
		if ( empty( $row['client_id'] ) ) {
			return empty( $row['looked_up'] ) ? 'lookup' : 'add';
		}
		if ( empty( $row['contact_id'] ) ) {
			return 'contact';
		}
		if ( empty( $row['emails_off'] ) ) {
			return 'emails_off';
		}
		return 'done';
	}

	/**
	 * Read a GetClients search: our existing client for this e-mail, or a clash.
	 *
	 * @param array<string,mixed> $data     Decoded response.
	 * @param string              $email    E-mail searched.
	 * @param int                 $group_id Our client group.
	 * @return array{0:string,1:int} ['none'|'ours'|'clash', client id]
	 */
	function db_dr_match_client( array $data, $email, $group_id ) {
		$list = isset( $data['clients']['client'] ) && is_array( $data['clients']['client'] ) ? $data['clients']['client'] : array();
		foreach ( $list as $c ) {
			if ( ! is_array( $c ) || ! isset( $c['email'], $c['id'] ) ) {
				continue;
			}
			// GetClients search is a partial match on name and e-mail: compare exactly.
			if ( 0 !== strcasecmp( trim( (string) $c['email'] ), trim( (string) $email ) ) ) {
				continue;
			}
			if ( (int) $group_id > 0 && isset( $c['groupid'] ) && (int) $c['groupid'] === (int) $group_id ) {
				return array( 'ours', (int) $c['id'] );
			}
			return array( 'clash', (int) $c['id'] );
		}
		return array( 'none', 0 );
	}

	/**
	 * What the customer sees for a WHMCS error (guide 6.3). Never the raw message.
	 *
	 * @param string $kind  Error kind from db_dr_parse_response() / WP_Error code suffix.
	 * @param string $msg   Raw message (for matching only).
	 * @param bool   $is_domain_command Whether the command was a domain change.
	 * @return array{0:string,1:string} [code, customer text]
	 */
	function db_dr_customer_error( $kind, $msg, $is_domain_command = false ) {
		$msg = (string) $msg;
		if ( in_array( $kind, array( 'auth', 'ip', 'config', 'refused' ), true ) || preg_match( '/authentication failed|invalid ip|invalid permissions/i', $msg ) ) {
			return array( 'WHMCS_AUTH', 'Something went wrong on our side. Please try again later.' );
		}
		if ( in_array( $kind, array( 'network', 'http', 'format', 'unknown_outcome' ), true ) ) {
			return array( 'WHMCS_UNAVAILABLE', 'The service is busy. Please try again in a minute.' );
		}
		if ( 'duplicate' === $kind ) {
			return array( 'DUPLICATE', 'We are already working on this request. Please wait a moment.' );
		}
		if ( preg_match( '/not found/i', $msg ) ) {
			return array( 'NOT_FOUND', 'We could not find that.' );
		}
		if ( preg_match( '/phone/i', $msg ) ) {
			return array( 'VALIDATION', 'Please check the phone number, including its country code.' );
		}
		if ( preg_match( '/ns1 and ns2|nameserver/i', $msg ) ) {
			return array( 'VALIDATION', 'Please enter at least two name servers.' );
		}
		if ( preg_match( '/not valid|invalid|required/i', $msg ) ) {
			return array( 'VALIDATION', 'Please check the details you entered.' );
		}
		if ( $is_domain_command ) {
			return array( 'REGISTRAR_ERROR', 'The registry did not accept this change. Please check the details or contact Domain Brothers support.' );
		}
		return array( 'ERROR', 'Something went wrong. Please try again, or contact Domain Brothers support.' );
	}

	/* ------------------------------------------------ Stage 3: search and pricing */

	/**
	 * Split a search into the name and the extensions to check (guide 8.2).
	 *
	 * @param string   $q        What the visitor typed.
	 * @param string[] $sold     Extensions we sell (with dots), in settings order.
	 * @param string[] $promoted Promoted extensions (with dots).
	 * @param int      $max      Most extensions to check.
	 * @return array{sld:string,tlds:string[],typed:string,error:string}
	 */
	function db_dr_parse_search( $q, array $sold, array $promoted, $max = 8 ) {
		$out = array( 'sld' => '', 'tlds' => array(), 'typed' => '', 'typed_raw' => '', 'error' => '' );
		$q   = strtolower( trim( (string) $q ) );
		$q   = preg_replace( '#^[a-z][a-z0-9+.\-]*://#', '', $q );
		$q   = preg_replace( '#[/?\#].*$#', '', $q );
		$q   = preg_replace( '/\s+/', '', $q );
		$q   = preg_replace( '/^www\./', '', $q );
		$q   = rtrim( $q, '.' );
		if ( '' === $q ) {
			$out['error'] = 'Type a name to search.';
			return $out;
		}
		if ( preg_match( '/[^\x20-\x7e]/', $q ) ) {
			$out['error'] = 'Names with accents or non-Latin letters are not supported yet.';
			return $out;
		}
		$sld   = $q;
		$typed = '';
		$dot   = strpos( $q, '.' );
		if ( false !== $dot ) {
			$sld   = substr( $q, 0, $dot );
			$typed = substr( $q, $dot );
		}
		if ( ! preg_match( '/^[a-z0-9](?:[a-z0-9\-]{0,61}[a-z0-9])?$/', $sld ) ) {
			$out['error'] = 'Use 1 to 63 letters, numbers or hyphens, not starting or ending with a hyphen.';
			return $out;
		}
		if ( strlen( $sld ) >= 4 && '--' === substr( $sld, 2, 2 ) && 'xn' !== substr( $sld, 0, 2 ) ) {
			$out['error'] = 'Names cannot have two hyphens in the third and fourth places.';
			return $out;
		}
		$out['sld']       = $sld;
		$out['typed_raw'] = $typed;
		$list             = array();
		if ( '' !== $typed ) {
			if ( ! in_array( $typed, $sold, true ) ) {
				$out['error'] = 'We do not sell ' . $typed . ' names yet. Here are other extensions for "' . $sld . '".';
			} else {
				$list[]       = $typed;
				$out['typed'] = $typed;
			}
		}
		foreach ( array_merge( $promoted, $sold ) as $t ) {
			if ( in_array( $t, $sold, true ) && ! in_array( $t, $list, true ) ) {
				$list[] = $t;
			}
		}
		$out['tlds'] = array_slice( $list, 0, max( 1, (int) $max ) );
		return $out;
	}

	/**
	 * Prices from a GetTLDPricing response, keyed by extension with a dot.
	 *
	 * @param array<string,mixed> $data Decoded response.
	 * @return array<string,array{register:array<int,float>,renew:array<int,float>,transfer:array<int,float>,addons:array<string,bool>}>
	 */
	function db_dr_pricing( array $data ) {
		$out = array();
		$raw = isset( $data['pricing'] ) && is_array( $data['pricing'] ) ? $data['pricing'] : array();
		foreach ( $raw as $tld => $p ) {
			if ( ! is_array( $p ) || ! preg_match( '/^[a-z0-9.\-]+$/', (string) $tld ) ) {
				continue;
			}
			$row = array( 'register' => array(), 'renew' => array(), 'transfer' => array(), 'addons' => array() );
			foreach ( array( 'register', 'renew', 'transfer' ) as $k ) {
				if ( isset( $p[ $k ] ) && is_array( $p[ $k ] ) ) {
					foreach ( $p[ $k ] as $years => $price ) {
						$y = (int) $years;
						$v = is_numeric( $price ) ? round( (float) $price, 2 ) : -1;
						// WHMCS uses -1 (or 0 for some setups) for "not offered".
						if ( $y >= 1 && $y <= 10 && $v > 0 ) {
							$row[ $k ][ $y ] = $v;
						}
					}
					ksort( $row[ $k ] );
				}
			}
			if ( isset( $p['addons'] ) && is_array( $p['addons'] ) ) {
				foreach ( array( 'dns', 'email', 'idprotect' ) as $a ) {
					$row['addons'][ $a ] = ! empty( $p['addons'][ $a ] );
				}
			}
			if ( $row['register'] ) {
				$out[ '.' . ltrim( strtolower( (string) $tld ), '.' ) ] = $row;
			}
		}
		return $out;
	}

	/**
	 * Availability from a DomainWhois response.
	 *
	 * @param array<string,mixed> $data Decoded response.
	 * @return string available | unavailable | unknown
	 */
	function db_dr_whois_status( array $data ) {
		$st = isset( $data['status'] ) ? strtolower( (string) $data['status'] ) : '';
		if ( 'available' === $st ) {
			return 'available';
		}
		if ( in_array( $st, array( 'unavailable', 'registered', 'taken' ), true ) ) {
			return 'unavailable';
		}
		return 'unknown';
	}

	/**
	 * A result row for the page: never contains the raw WHOIS text.
	 *
	 * @param string              $domain  Full name.
	 * @param string              $status  available | unavailable | unknown.
	 * @param array<string,mixed> $pricing Row from db_dr_pricing() or empty.
	 * @return array<string,mixed>
	 */
	function db_dr_result_row( $domain, $status, array $pricing ) {
		$row = array( 'domain' => (string) $domain, 'status' => $status );
		if ( 'available' === $status && ! empty( $pricing['register'] ) ) {
			$years             = array_keys( $pricing['register'] );
			$row['years']      = $years;
			$row['price']      = $pricing['register'][ $years[0] ];
			$row['price_years'] = $years[0];
			$row['renew']      = isset( $pricing['renew'][1] ) ? $pricing['renew'][1] : null;
		} elseif ( 'available' === $status ) {
			$row['status'] = 'unknown'; // no price: cannot be sold
		}
		return $row;
	}

	/**
	 * Simple suggestions when the exact name is taken (no suggestion API exists).
	 *
	 * @param string $sld Name without extension.
	 * @param int    $max How many.
	 * @return string[] Names without extension.
	 */
	function db_dr_suggestions( $sld, $max = 4 ) {
		$out = array();
		foreach ( array( 'get' . $sld, $sld . 'hq', 'try' . $sld, $sld . 'app', 'my' . $sld, $sld . 'online' ) as $n ) {
			if ( strlen( $n ) <= 63 && $n !== $sld ) {
				$out[] = $n;
			}
		}
		return array_slice( $out, 0, max( 0, (int) $max ) );
	}

	/**
	 * What a site search is looking for: a domain name ("triviamins.com"), a word
	 * that could be one ("triviamins", "trivia mins"), or general text.
	 *
	 * @param string $s Search as typed.
	 * @return array{kind:string,sld:string,name:string,tld:string} kind: domain | word | text
	 */
	function db_dr_search_intent( $s ) {
		$raw = strtolower( trim( (string) $s ) );
		$raw = preg_replace( '#^[a-z]+://#', '', $raw );
		$raw = preg_replace( '#^www\.#', '', (string) $raw );
		$raw = rtrim( preg_replace( '#[/?\#].*$#', '', (string) $raw ), '.' );
		$out = array( 'kind' => 'text', 'sld' => '', 'name' => '', 'tld' => '' );
		if ( preg_match( '/^([a-z0-9](?:[a-z0-9\-]{0,61}[a-z0-9])?)((?:\.[a-z0-9\-]{2,63}){1,2})$/', (string) $raw, $m ) ) {
			return array( 'kind' => 'domain', 'sld' => $m[1], 'name' => $raw, 'tld' => $m[2] );
		}
		// One to three short words: join them, as registrars do ("trivia mins" -> triviamins).
		$words = preg_split( '/\s+/', (string) $raw, -1, PREG_SPLIT_NO_EMPTY );
		if ( $words && count( $words ) <= 3 ) {
			$joined = preg_replace( '/[^a-z0-9\-]/', '', implode( '', $words ) );
			$joined = trim( (string) $joined, '-' );
			if ( strlen( $joined ) >= 2 && strlen( $joined ) <= 63 && strlen( $joined ) >= strlen( implode( '', $words ) ) - 2 ) {
				return array( 'kind' => 'word', 'sld' => $joined, 'name' => '', 'tld' => '' );
			}
		}
		return $out;
	}

	/**
	 * White label: the supplier behind our domains and hosting is never shown to
	 * customers. Returns the supplier word found in a customer-facing value, or ''.
	 *
	 * @param string $text Text, URL or host name.
	 * @return string
	 */
	function db_dr_brand_leak( $text ) {
		$t = strtolower( (string) $text );
		foreach ( array( 'hostitsmart', 'host it smart', 'host-it-smart', 'host_it_smart', 'resellerclub', 'whmcs' ) as $w ) {
			if ( false !== strpos( $t, $w ) ) {
				return $w;
			}
		}
		return '';
	}

	/**
	 * Customer-facing text from WHMCS (plan names, features) with any supplier
	 * name replaced by ours.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	function db_dr_brand_scrub( $text ) {
		$out = preg_replace( '/host[\s\-_]*it[\s\-_]*smart|resellerclub/i', 'Domain Brothers', (string) $text );
		return (string) preg_replace( '/\bwhmcs\b/i', 'account', (string) $out );
	}

	/**
	 * Plain e-mail text as safe HTML for the branded template: paragraphs on blank
	 * lines, line breaks kept, "- " lines as a list, https links clickable.
	 *
	 * @param string $text Plain text.
	 * @return string
	 */
	function db_dr_text_to_html( $text ) {
		$out    = array();
		$blocks = preg_split( '/\n\s*\n/', str_replace( "\r", '', trim( (string) $text ) ) );
		$link   = function ( $s ) {
			$s = htmlspecialchars( $s, ENT_QUOTES, 'UTF-8' );
			return preg_replace( '#(https://[^\s<>"\']+[^\s<>"\'.,;:!?)])#', '<a href="$1">$1</a>', $s );
		};
		foreach ( (array) $blocks as $b ) {
			$lines = explode( "\n", $b );
			if ( count( array_filter( $lines, function ( $l ) { return 0 === strpos( ltrim( $l ), '- ' ); } ) ) === count( $lines ) ) {
				$out[] = '<ul>' . implode( '', array_map( function ( $l ) use ( $link ) { return '<li>' . $link( substr( ltrim( $l ), 2 ) ) . '</li>'; }, $lines ) ) . '</ul>';
				continue;
			}
			// A heading line followed by a list ("In your cart:" then "- a.com").
			if ( count( $lines ) > 1 && count( array_filter( array_slice( $lines, 1 ), function ( $l ) { return 0 === strpos( ltrim( $l ), '- ' ); } ) ) === count( $lines ) - 1 ) {
				$out[] = '<p>' . $link( $lines[0] ) . '</p><ul>' . implode( '', array_map( function ( $l ) use ( $link ) { return '<li>' . $link( substr( ltrim( $l ), 2 ) ) . '</li>'; }, array_slice( $lines, 1 ) ) ) . '</ul>';
				continue;
			}
			$out[] = '<p>' . implode( '<br>', array_map( $link, $lines ) ) . '</p>';
		}
		return implode( "\n", $out );
	}

	/**
	 * Money for display: "$12.99".
	 *
	 * @param float $v Amount in USD.
	 * @return string
	 */
	function db_dr_money( $v ) {
		return '$' . number_format( (float) $v, 2 );
	}

	/* ------------------------------------------------ Stage 4: cart and checkout */

	/**
	 * Signed cart cookie value. Lines: [ ['d' => 'name.com', 'y' => 1, 'p' => 0|1], ... ]
	 * (p = privacy protection). The signature stops a visitor editing the cookie.
	 *
	 * @param array<int,array<string,mixed>> $lines Lines.
	 * @param string                         $key   Signing key.
	 * @return string
	 */
	function db_dr_cart_encode( array $lines, $key ) {
		$json = json_encode( array_values( $lines ) );
		$b64  = rtrim( strtr( base64_encode( (string) $json ), '+/', '-_' ), '=' );
		return $b64 . '.' . substr( hash_hmac( 'sha256', $b64, (string) $key ), 0, 32 );
	}

	/**
	 * Read a signed cart cookie. Anything tampered with or malformed is an empty cart.
	 *
	 * @param string $raw Cookie value.
	 * @param string $key Signing key.
	 * @return array<int,array<string,mixed>>
	 */
	function db_dr_cart_decode( $raw, $key ) {
		$raw = (string) $raw;
		if ( strlen( $raw ) > 3800 || ! preg_match( '/^([A-Za-z0-9_\-]+)\.([0-9a-f]{32})$/', $raw, $m ) ) {
			return array();
		}
		if ( ! hash_equals( substr( hash_hmac( 'sha256', $m[1], (string) $key ), 0, 32 ), $m[2] ) ) {
			return array();
		}
		$data = json_decode( (string) base64_decode( strtr( $m[1], '-_', '+/' ) ), true );
		if ( ! is_array( $data ) ) {
			return array();
		}
		$out = array();
		foreach ( $data as $l ) {
			if ( is_array( $l ) && isset( $l['k'] ) && 't' === $l['k'] ) {
				// Transfer in: the name only. The authorisation code is never kept in the cart.
				if ( isset( $l['d'] ) && is_string( $l['d'] ) && preg_match( '/^[a-z0-9\-]{1,63}(\.[a-z0-9\-]{2,63}){1,2}$/', $l['d'] ) ) {
					$out[] = array( 'k' => 't', 'd' => $l['d'] );
				}
				continue;
			}
			if ( is_array( $l ) && isset( $l['k'] ) ) {
				continue; // a line kind this site no longer sells (an old hosting line) is dropped
			}
			if ( is_array( $l ) && isset( $l['d'] ) && is_string( $l['d'] ) && preg_match( '/^[a-z0-9\-]{1,63}(\.[a-z0-9\-]{2,63}){1,2}$/', $l['d'] ) ) {
				$out[] = array( 'd' => $l['d'], 'y' => max( 1, min( 10, (int) ( $l['y'] ?? 1 ) ) ), 'p' => empty( $l['p'] ) ? 0 : 1 );
			}
		}
		return array_slice( $out, 0, 20 );
	}

	/**
	 * Add a name to the cart (no duplicates, 20 lines at most).
	 *
	 * @param array<int,array<string,mixed>> $lines Lines.
	 * @param string                         $domain Name.
	 * @param int                            $years  Years.
	 * @return array{0:array<int,array<string,mixed>>,1:string} [lines, error]
	 */
	function db_dr_cart_add( array $lines, $domain, $years = 1 ) {
		$domain = strtolower( trim( (string) $domain ) );
		foreach ( $lines as $l ) {
			if ( empty( $l['k'] ) && $l['d'] === $domain ) {
				return array( $lines, '' );
			}
		}
		if ( count( $lines ) >= 20 ) {
			return array( $lines, 'Your cart is full (20 names). Check out, then start a new order.' );
		}
		$lines[] = array( 'd' => $domain, 'y' => max( 1, (int) $years ), 'p' => 0 );
		return array( $lines, '' );
	}

	/**
	 * Add a transfer-in to the cart (no duplicates of the same name in any form).
	 *
	 * @param array<int,array<string,mixed>> $lines  Lines.
	 * @param string                         $domain Name.
	 * @return array{0:array<int,array<string,mixed>>,1:string} [lines, error]
	 */
	function db_dr_cart_add_transfer( array $lines, $domain ) {
		$domain = strtolower( trim( (string) $domain ) );
		foreach ( $lines as $l ) {
			if ( ( empty( $l['k'] ) || 't' === $l['k'] ) && isset( $l['d'] ) && $l['d'] === $domain ) {
				return array( $lines, '' );
			}
		}
		if ( count( $lines ) >= 20 ) {
			return array( $lines, 'Your cart is full (20 names). Check out, then start a new order.' );
		}
		$lines[] = array( 'k' => 't', 'd' => $domain );
		return array( $lines, '' );
	}

	/**
	 * Names from a pasted list (one per line, or separated by commas or spaces).
	 * Web addresses are reduced to the name; duplicates are dropped.
	 *
	 * @param string $text Pasted text.
	 * @param int    $max  Most names kept.
	 * @return array{names:string[],invalid:string[],more:bool}
	 */
	function db_dr_parse_name_list( $text, $max = 20 ) {
		$out   = array( 'names' => array(), 'invalid' => array(), 'more' => false );
		$parts = preg_split( '/[\s,;]+/', strtolower( (string) $text ), -1, PREG_SPLIT_NO_EMPTY );
		foreach ( (array) $parts as $p ) {
			$p = preg_replace( '#^[a-z]+://#', '', $p );
			$p = preg_replace( '#[/?\#].*$#', '', (string) $p );
			$p = rtrim( preg_replace( '/^www\./', '', (string) $p ), '.' );
			if ( '' === $p ) {
				continue;
			}
			if ( ! preg_match( '/^[a-z0-9](?:[a-z0-9\-]{0,61}[a-z0-9])?(\.[a-z0-9\-]{2,63}){1,2}$/', $p ) ) {
				if ( count( $out['invalid'] ) < 10 ) {
					$out['invalid'][] = $p;
				}
				continue;
			}
			if ( in_array( $p, $out['names'], true ) ) {
				continue;
			}
			if ( count( $out['names'] ) >= max( 1, (int) $max ) ) {
				$out['more'] = true;
				break;
			}
			$out['names'][] = $p;
		}
		return $out;
	}

	/**
	 * Verdict for one name on the transfer page, from our transfer price list and
	 * its registry (RDAP) answer.
	 *
	 * @param string                   $name   Name.
	 * @param float|null               $price  Our transfer price, or null when we do not take that extension.
	 * @param int|null                 $code   RDAP HTTP status, null when the lookup failed.
	 * @param array<string,mixed>|null $rdap   RDAP answer (on 200).
	 * @param int                      $now    Now.
	 * @param string[]                 $sure404 Extensions whose registries answer 404 reliably for free names.
	 * @return array{state:string,reason:string,price:float|null,expires:int}
	 *         state: ready | blocked | unregistered | unknown | unsupported
	 */
	function db_dr_transfer_verdict( $name, $price, $code, $rdap, $now, array $sure404 = array( 'com', 'net', 'org', 'ca', 'io', 'co', 'info', 'biz', 'app', 'dev', 'xyz' ) ) {
		$out = array( 'state' => 'unknown', 'reason' => '', 'price' => null === $price ? null : (float) $price, 'expires' => 0 );
		if ( null === $price ) {
			$out['state']  = 'unsupported';
			$out['reason'] = 'We do not take transfers of this extension yet.';
			return $out;
		}
		$tld = strtolower( (string) substr( (string) strrchr( (string) $name, '.' ), 1 ) );
		if ( 404 === $code && in_array( $tld, $sure404, true ) ) {
			$out['state']  = 'unregistered';
			$out['reason'] = 'Nobody has registered this name, so there is nothing to transfer. You can register it instead.';
			return $out;
		}
		if ( 200 === $code && is_array( $rdap ) ) {
			$c              = db_dr_transfer_check( $rdap, $now );
			$out['state']   = $c['ok'] ? 'ready' : 'blocked';
			$out['reason']  = $c['ok'] ? 'Unlocked and older than 60 days. Have your authorisation code ready.' : $c['reason'];
			$out['expires'] = $c['expires'];
			return $out;
		}
		$out['reason'] = 'We could not check this name with its registry right now. You can still add it; the transfer starts if the name is unlocked and the code is right.';
		return $out;
	}

	/**
	 * Offers for a premium buyer once the sale is paid (thank-you page and sale
	 * e-mail): keep the name in a Domain Brothers account, renew it for up to 10
	 * years there, and register the other extensions of the same name.
	 *
	 * @param string $domain      The premium name bought.
	 * @param string $transfer    Transfer page URL.
	 * @param string $search      Registration search URL (without query).
	 * @param string $mydomains   My domains URL.
	 * @return array<int,array{key:string,title:string,text:string,cta:string,url:string}>
	 */
	function db_dr_premium_offers( $domain, $transfer, $search, $mydomains ) {
		$domain = strtolower( trim( (string) $domain ) );
		$dot    = strpos( $domain, '.' );
		if ( false === $dot || $dot < 1 || ! preg_match( '/^[a-z0-9\-]{1,63}(\.[a-z0-9\-]{2,63}){1,2}$/', $domain ) ) {
			return array();
		}
		$sld = substr( $domain, 0, $dot );
		$sep = false === strpos( (string) $search, '?' ) ? '?' : '&';
		$tsp = false === strpos( (string) $transfer, '?' ) ? '?' : '&';
		return array(
			array(
				'key'   => 'bundle',
				'title' => 'Protect ' . $sld . ' on other extensions',
				'text'  => 'Register the other extensions of ' . $sld . ' so nobody else can use your new name. See which are free and add them all in one click.',
				'cta'   => 'See ' . $sld . ' extensions',
				'url'   => $search . $sep . 'q=' . rawurlencode( $sld ),
			),
			array(
				'key'   => 'keep',
				'title' => 'Keep ' . $domain . ' with us',
				'text'  => 'Manage ' . $domain . ' in your Domain Brothers account with your other names: name servers, renewals and transfer lock in one place. Once it has been in your name for 60 days, transfer it here; the transfer adds a year.',
				'cta'   => 'How to transfer it here',
				'url'   => $transfer . $tsp . 'tnames=' . rawurlencode( $domain ),
			),
			array(
				'key'   => 'renew',
				'title' => 'Renew for up to 10 years',
				'text'  => 'A premium name is worth protecting. When it is in your account, renew it for up to 10 years, the most registries allow, and turn on automatic renewal payments so it never expires by accident.',
				'cta'   => 'Go to My domains',
				'url'   => $mydomains,
			),
		);
	}

	/**
	 * A plain-text copy of a name's public DNS records, to keep before a transfer
	 * (zone-file style, so any DNS provider can import or retype it).
	 *
	 * @param string                         $name    Domain.
	 * @param array<int,array<string,mixed>> $records dns_get_record() rows (host, type, ttl, and the value fields).
	 * @param int                            $now     Time of the copy.
	 * @return string
	 */
	function db_dr_dns_copy_text( $name, array $records, $now ) {
		$name  = strtolower( rtrim( (string) $name, '.' ) );
		$lines = array(
			'; DNS records for ' . $name . ', copied ' . gmdate( 'Y-m-d H:i', (int) $now ) . ' UTC by Domain Brothers',
			'; Keep this file. If you change name servers later, re-create these records at the new DNS provider.',
			'$ORIGIN ' . $name . '.',
			'',
		);
		$rows  = array();
		foreach ( $records as $r ) {
			if ( ! is_array( $r ) || empty( $r['type'] ) || empty( $r['host'] ) ) {
				continue;
			}
			$host = strtolower( rtrim( (string) $r['host'], '.' ) );
			if ( $host !== $name && substr( $host, -strlen( '.' . $name ) ) !== '.' . $name ) {
				continue; // only this name and its subdomains
			}
			$label = $host === $name ? '@' : substr( $host, 0, -strlen( '.' . $name ) );
			$ttl   = max( 60, (int) ( $r['ttl'] ?? 3600 ) );
			$type  = strtoupper( (string) $r['type'] );
			switch ( $type ) {
				case 'A':
					$val = (string) ( $r['ip'] ?? '' );
					break;
				case 'AAAA':
					$val = (string) ( $r['ipv6'] ?? '' );
					break;
				case 'CNAME':
				case 'NS':
					$val = rtrim( (string) ( $r['target'] ?? '' ), '.' ) . '.';
					break;
				case 'MX':
					$val = (int) ( $r['pri'] ?? 10 ) . ' ' . rtrim( (string) ( $r['target'] ?? '' ), '.' ) . '.';
					break;
				case 'TXT':
					$txt = isset( $r['entries'] ) && is_array( $r['entries'] ) ? implode( '', $r['entries'] ) : (string) ( $r['txt'] ?? '' );
					$val = '"' . str_replace( array( '\\', '"' ), array( '\\\\', '\\"' ), $txt ) . '"';
					break;
				case 'CAA':
					$val = (int) ( $r['flags'] ?? 0 ) . ' ' . (string) ( $r['tag'] ?? '' ) . ' "' . (string) ( $r['value'] ?? '' ) . '"';
					break;
				default:
					continue 2;
			}
			if ( '' === trim( $val, '." ' ) ) {
				continue;
			}
			$rows[ $label . ' ' . $type . ' ' . $val ] = sprintf( '%-24s %6d IN %-5s %s', $label, $ttl, $type, $val );
		}
		ksort( $rows );
		if ( ! $rows ) {
			$lines[] = '; No public records were found for this name.';
		}
		return implode( "\n", array_merge( $lines, array_values( $rows ) ) ) . "\n";
	}

	/**
	 * Names for a bulk search: one per line or separated by commas or spaces; a word
	 * without an extension gets the default one (".com"), as registrars do.
	 *
	 * @param string $text Pasted text.
	 * @param string $tld  Default extension, with the dot.
	 * @param int    $max  Most names.
	 * @return array{names:string[],invalid:string[],more:bool}
	 */
	function db_dr_bulk_names( $text, $tld = '.com', $max = 50 ) {
		$parts = preg_split( '/[\s,;]+/', strtolower( (string) $text ), -1, PREG_SPLIT_NO_EMPTY );
		$fixed = array();
		foreach ( (array) $parts as $p ) {
			$bare = preg_replace( '#^[a-z]+://#', '', (string) $p );
			$bare = rtrim( preg_replace( '#[/?\#].*$#', '', (string) $bare ), '.' );
			$fixed[] = ( '' !== $bare && false === strpos( $bare, '.' ) ) ? $bare . $tld : $bare;
		}
		return db_dr_parse_name_list( implode( "\n", $fixed ), $max );
	}

	/**
	 * Business name ideas from one to three keywords: the words themselves, joined
	 * pairs, common prefixes and suffixes, and short blends. Deterministic, so a
	 * search always shows the same ideas; each idea is 3 to 20 letters.
	 *
	 * @param string $text Keywords as typed.
	 * @param int    $max  Most ideas.
	 * @return string[] Names without an extension.
	 */
	function db_dr_name_ideas( $text, $max = 24 ) {
		$words = array();
		foreach ( preg_split( '/[^a-z0-9]+/', strtolower( (string) $text ), -1, PREG_SPLIT_NO_EMPTY ) as $w ) {
			if ( strlen( $w ) >= 2 && ! in_array( $w, array( 'the', 'and', 'for', 'of', 'a', 'an', 'my' ), true ) && ! in_array( $w, $words, true ) ) {
				$words[] = $w;
			}
			if ( count( $words ) >= 3 ) {
				break;
			}
		}
		if ( ! $words ) {
			return array();
		}
		$ideas = array();
		$add   = function ( $n ) use ( &$ideas ) {
			if ( strlen( $n ) >= 3 && strlen( $n ) <= 20 && ! in_array( $n, $ideas, true ) ) {
				$ideas[] = $n;
			}
		};
		$add( implode( '', $words ) );
		foreach ( $words as $i => $a ) {
			foreach ( $words as $j => $b ) {
				if ( $i !== $j ) {
					$add( $a . $b );
				}
			}
		}
		$main     = $words[0];
		$suffixes = array( 'hq', 'hub', 'labs', 'co', 'works', 'studio', 'now', 'pro', 'ly', 'ify', 'base', 'spot', 'house', 'shop', 'club', 'nest', 'craft', 'box', 'bay', 'lane', 'point', 'wise', 'able', 'ster' );
		$prefixes = array( 'get', 'try', 'go', 'my', 'hey', 'join', 'use', 'the', 'true', 'pure', 'bright', 'little', 'urban', 'neo' );
		if ( count( $words ) > 1 ) {
			$a = $words[0];
			$b = $words[1];
			// Blends and the pair with a short ending come first: they are most often free.
			$add( substr( $a, 0, max( 3, (int) ceil( strlen( $a ) / 2 ) ) ) . $b );
			$add( $a . substr( $b, 0, max( 3, (int) ceil( strlen( $b ) / 2 ) ) ) );
			foreach ( array( 'co', 'hq', 'hub', 'house', 'labs', 'club' ) as $s ) {
				$add( $a . $b . $s );
			}
			foreach ( array( 'get', 'try', 'the', 'my' ) as $p ) {
				$add( $p . $a . $b );
			}
		}
		// Each ending and beginning on every word in turn, so all words get ideas.
		$n = max( count( $suffixes ), count( $prefixes ) );
		for ( $k = 0; $k < $n; $k++ ) {
			foreach ( $words as $w ) {
				if ( isset( $suffixes[ $k ] ) ) {
					$add( $w . $suffixes[ $k ] );
				}
				if ( isset( $prefixes[ $k ] ) ) {
					$add( $prefixes[ $k ] . $w );
				}
			}
		}
		$add( $main );
		return array_slice( $ideas, 0, max( 1, (int) $max ) );
	}

	/**
	 * Rows for the domain extensions page: every extension with a one-year register
	 * price, its renewal and transfer price, and a group (popular, country, generic).
	 * Prices are WHMCS's own; nothing is shown without a register price.
	 *
	 * @param array<string,array> $pricing  From db_dr_pricing().
	 * @param string[]            $promoted Promoted extensions, shown first in that order.
	 * @return array<int,array{tld:string,group:string,register:float,renew:float|null,transfer:float|null}>
	 */
	function db_dr_extension_rows( array $pricing, array $promoted ) {
		$rows = array();
		foreach ( $pricing as $t => $p ) {
			$t = (string) $t;
			if ( empty( $p['register'] ) || ! is_array( $p['register'] ) ) {
				continue;
			}
			$reg = isset( $p['register'][1] ) ? (float) $p['register'][1] : (float) reset( $p['register'] );
			if ( $reg <= 0 ) {
				continue;
			}
			$bare  = ltrim( $t, '.' );
			$group = in_array( $t, $promoted, true ) ? 'popular' : ( preg_match( '/^[a-z]{2}$/', $bare ) || preg_match( '/\.[a-z]{2}$/', $bare ) ? 'country' : 'generic' );
			$rows[] = array(
				'tld'      => $t,
				'group'    => $group,
				'register' => $reg,
				'renew'    => isset( $p['renew'][1] ) ? (float) $p['renew'][1] : null,
				'transfer' => isset( $p['transfer'][1] ) ? (float) $p['transfer'][1] : null,
			);
		}
		$order = array_flip( array_values( $promoted ) );
		$gw    = array( 'popular' => 0, 'generic' => 1, 'country' => 2 );
		usort(
			$rows,
			function ( $a, $b ) use ( $order, $gw ) {
				if ( $gw[ $a['group'] ] !== $gw[ $b['group'] ] ) {
					return $gw[ $a['group'] ] - $gw[ $b['group'] ];
				}
				if ( 'popular' === $a['group'] ) {
					return ( $order[ $a['tld'] ] ?? 0 ) - ( $order[ $b['tld'] ] ?? 0 );
				}
				return strcmp( $a['tld'], $b['tld'] );
			}
		);
		return $rows;
	}

	/**
	 * Whether an authorisation (EPP) code looks usable: 4 to 64 visible characters,
	 * no spaces. Registrars use letters, digits and symbols, so nothing else is assumed.
	 *
	 * @param string $code Code as typed.
	 * @return bool
	 */
	function db_dr_epp_valid( $code ) {
		return 1 === preg_match( '/^[\x21-\x7E]{4,64}$/', (string) $code );
	}

	/**
	 * Can this registered name be transferred now? Read from its registry (RDAP)
	 * record: transfer lock, the 60-day rules after registration and after a
	 * transfer, a transfer already running, or deletion under way.
	 *
	 * @param array<string,mixed> $rdap RDAP domain answer.
	 * @param int                 $now  Now.
	 * @return array{ok:bool,reason:string,expires:int,from:int}
	 */
	function db_dr_transfer_check( array $rdap, $now ) {
		$status = array();
		foreach ( (array) ( $rdap['status'] ?? array() ) as $s ) {
			$status[] = strtolower( trim( (string) $s ) );
		}
		$ev = array();
		foreach ( (array) ( $rdap['events'] ?? array() ) as $e ) {
			if ( is_array( $e ) && isset( $e['eventAction'], $e['eventDate'] ) ) {
				$t = strtotime( (string) $e['eventDate'] );
				if ( $t ) {
					$ev[ strtolower( (string) $e['eventAction'] ) ] = (int) $t;
				}
			}
		}
		$out = array( 'ok' => false, 'reason' => '', 'expires' => (int) ( $ev['expiration'] ?? 0 ), 'from' => 0 );
		$has = function ( $words ) use ( $status ) {
			foreach ( $status as $s ) {
				if ( str_replace( array( ' ', '_', '-' ), '', $s ) === str_replace( ' ', '', $words ) ) {
					return true;
				}
			}
			return false;
		};
		if ( $has( 'pending delete' ) || $has( 'redemption period' ) ) {
			$out['reason'] = 'This name is being deleted. Restore it at your current registrar first.';
			return $out;
		}
		if ( $has( 'pending transfer' ) ) {
			$out['reason'] = 'A transfer of this name is already in progress.';
			return $out;
		}
		if ( $has( 'server transfer prohibited' ) ) {
			$out['reason'] = 'The registry has locked this name against transfers. Ask your current registrar why.';
			return $out;
		}
		$wait = 60 * 86400;
		foreach ( array( 'registration' => 'Registered', 'transfer' => 'Transferred' ) as $k => $label ) {
			if ( isset( $ev[ $k ] ) && (int) $now - $ev[ $k ] < $wait ) {
				$out['from']   = $ev[ $k ] + $wait;
				$out['reason'] = $label . ' less than 60 days ago. Registries allow a transfer from ' . gmdate( 'j M Y', $out['from'] ) . '.';
				return $out;
			}
		}
		if ( $has( 'client transfer prohibited' ) ) {
			$out['reason'] = 'Locked at your current registrar. Turn off the transfer lock there, then check again.';
			return $out;
		}
		$out['ok'] = true;
		return $out;
	}

	/**
	 * Extension of a name with a dot, matched against the extensions we sell
	 * (longest first, so .co.uk wins over .uk).
	 *
	 * @param string   $domain Name.
	 * @param string[] $sold   Extensions.
	 * @return string Empty when not sold.
	 */
	function db_dr_tld_of( $domain, array $sold ) {
		usort( $sold, function ( $a, $b ) { return strlen( $b ) - strlen( $a ); } );
		foreach ( $sold as $t ) {
			if ( strlen( $domain ) > strlen( $t ) && substr( $domain, -strlen( $t ) ) === $t && false === strpos( substr( $domain, 0, -strlen( $t ) ), '.' ) ) {
				return $t;
			}
		}
		return '';
	}

	/**
	 * Check every cart line against current prices: unsold extensions are removed,
	 * a term that is not offered falls back to the shortest one, privacy only where
	 * the extension supports it.
	 *
	 * @param array<int,array<string,mixed>> $lines   Lines.
	 * @param array<string,array>            $pricing From db_dr_pricing().
	 * @return array{0:array<int,array<string,mixed>>,1:string[]} [lines with prices, notes]
	 */
	function db_dr_cart_validate( array $lines, array $pricing ) {
		$out   = array();
		$notes = array();
		foreach ( $lines as $l ) {
			if ( isset( $l['k'] ) && 't' !== $l['k'] ) {
				continue; // unknown line kind
			}
			if ( isset( $l['k'] ) && 't' === $l['k'] ) {
				// A transfer adds one year at the transfer price.
				$t = db_dr_tld_of( $l['d'], array_keys( $pricing ) );
				if ( '' === $t || empty( $pricing[ $t ]['transfer'] ) ) {
					$notes[] = $l['d'] . ' was removed: we do not take transfers of that extension.';
					continue;
				}
				$tp    = $pricing[ $t ]['transfer'];
				$ty    = isset( $tp[1] ) ? 1 : (int) array_keys( $tp )[0];
				$out[] = array(
					'k'          => 't',
					'd'          => $l['d'],
					'y'          => $ty,
					'p'          => 0,
					'tld'        => $t,
					'price'      => (float) $tp[ $ty ],
					'years'      => array( $ty ),
					'prices'     => array( $ty => (float) $tp[ $ty ] ),
					'renew'      => isset( $pricing[ $t ]['renew'][1] ) ? (float) $pricing[ $t ]['renew'][1] : null,
					'privacy_ok' => false,
				);
				continue;
			}
			$t = db_dr_tld_of( $l['d'], array_keys( $pricing ) );
			if ( '' === $t || empty( $pricing[ $t ]['register'] ) ) {
				$notes[] = $l['d'] . ' was removed: we no longer sell that extension.';
				continue;
			}
			$reg = $pricing[ $t ]['register'];
			$y   = (int) $l['y'];
			if ( ! isset( $reg[ $y ] ) ) {
				$keys = array_keys( $reg );
				$y    = (int) $keys[0];
				$notes[] = $l['d'] . ': that term is not offered, so it is set to ' . $y . ' year' . ( 1 === $y ? '' : 's' ) . '.';
			}
			$privacy_ok = ! empty( $pricing[ $t ]['addons']['idprotect'] );
			$out[]      = array(
				'd'          => $l['d'],
				'y'          => $y,
				'p'          => $privacy_ok && ! empty( $l['p'] ) ? 1 : 0,
				'tld'        => $t,
				'price'      => (float) $reg[ $y ],
				'years'      => array_keys( $reg ),
				'prices'     => $reg,
				'renew'      => isset( $pricing[ $t ]['renew'][1] ) ? (float) $pricing[ $t ]['renew'][1] : null,
				'privacy_ok' => $privacy_ok,
			);
		}
		return array( $out, $notes );
	}

	/**
	 * Cart subtotal (before tax; the WHMCS invoice adds any tax).
	 *
	 * @param array<int,array<string,mixed>> $lines Validated lines.
	 * @return float
	 */
	function db_dr_cart_subtotal( array $lines ) {
		$t = 0.0;
		foreach ( $lines as $l ) {
			$t += (float) $l['price'];
		}
		return round( $t, 2 );
	}

	/**
	 * Legal types for .ca (CIRA), as WHMCS's standard .ca fields name them.
	 * VERIFY the exact field names and values with Host IT Smart (steps item 10).
	 *
	 * @return array<string,string> value => label
	 */
	function db_dr_ca_legal_types() {
		$v = array(
			'Canadian Citizen', 'Permanent Resident of Canada', 'Corporation', 'Partnership Registered in Canada',
			'Trust established in Canada', 'Canadian Unincorporated Association', 'Canadian Trade Union',
			'Canadian Political Party', 'Canadian Educational Institution', 'Canadian Hospital',
			'Canadian Library Archive or Museum', 'Government', 'Aboriginal Peoples', 'Indian Band',
			'Legal Representative of a Canadian Citizen', 'Trade-mark registered in Canada', 'Official mark registered in Canada',
		);
		return array_combine( $v, $v );
	}

	/**
	 * Extra registry fields for each cart line that needs them.
	 *
	 * @param array<int,array<string,mixed>> $lines Validated lines.
	 * @param array<string,mixed>            $in    Form input.
	 * @return array{0:array<string,array<string,string>>,1:array<string,string>} [fields by domain, errors]
	 */
	function db_dr_extra_fields( array $lines, array $in ) {
		$out = array();
		$err = array();
		foreach ( $lines as $l ) {
			if ( '.ca' !== $l['tld'] || ! empty( $l['k'] ) ) {
				continue; // transfers keep the registrant data the registry already has
			}
			$type = isset( $in['ca_legal_type'] ) && is_string( $in['ca_legal_type'] ) ? $in['ca_legal_type'] : '';
			if ( ! isset( db_dr_ca_legal_types()[ $type ] ) ) {
				$err['ca_legal_type'] = 'Choose the legal type of the .ca registrant.';
			}
			if ( empty( $in['ca_agree'] ) ) {
				$err['ca_agree'] = 'Accept the CIRA registrant agreement to register a .ca name.';
			}
			if ( ! $err ) {
				$out[ $l['d'] ] = array(
					'Legal Type'     => $type,
					'CIRA Agreement' => 'on',
					'WHOIS Opt-out'  => empty( $in['ca_whois_optout'] ) ? '' : 'on',
				);
			}
		}
		return array( $out, $err );
	}

	/**
	 * WHMCS domainfields value: base64 of a serialized array (guide 9.2).
	 *
	 * @param array<string,string> $fields Field => value.
	 * @return string
	 */
	function db_dr_domainfields_value( array $fields ) {
		return base64_encode( serialize( $fields ) );
	}

	/**
	 * AddOrder parameters for new registrations (guide 9.2).
	 *
	 * @param int                              $client_id Client.
	 * @param array<int,array<string,mixed>>   $lines     Validated lines.
	 * @param array<string,mixed>              $s         Settings.
	 * @param string[]                         $ns        Name servers (2 to 5).
	 * @param array<string,array<string,string>> $extra   Extra fields by domain.
	 * @param string                           $ip        Customer IP.
	 * @return array<string,mixed>
	 */
	function db_dr_add_order_params( $client_id, array $lines, array $s, array $ns, array $extra, $ip, array $epp = array() ) {
		$p = array(
			'clientid'       => (int) $client_id,
			'paymentmethod'  => (string) $s['payment_method'],
			'clientip'       => (string) $ip,
			'noemail'        => 1,
			'noinvoiceemail' => 1,
		);
		foreach ( array_values( $lines ) as $j => $l ) {
			$i                          = $j;
			$p[ "domain[$i]" ]          = $l['d'];
			if ( isset( $l['k'] ) && 't' === $l['k'] ) {
				// Transfer in (guide 9.5): WHMCS starts it when the invoice is paid.
				$p[ "domaintype[$i]" ] = 'transfer';
				$p[ "regperiod[$i]" ]  = (int) $l['y'];
				$p[ "eppcode[$i]" ]    = (string) ( $epp[ $l['d'] ] ?? '' );
				$p[ "idprotection[$i]" ] = 0;
				continue;
			}
			$p[ "domaintype[$i]" ]      = 'register';
			$p[ "regperiod[$i]" ]       = (int) $l['y'];
			$p[ "idprotection[$i]" ]    = ! empty( $l['p'] ) ? 1 : 0;
			$p[ "dnsmanagement[$i]" ]   = 0;
			$p[ "emailforwarding[$i]" ] = 0;
			if ( isset( $extra[ $l['d'] ] ) ) {
				$p[ "domainfields[$i]" ] = db_dr_domainfields_value( $extra[ $l['d'] ] );
			}
		}
		foreach ( array_values( array_slice( $ns, 0, 5 ) ) as $i => $h ) {
			$p[ 'nameserver' . ( $i + 1 ) ] = $h;
		}
		return $p;
	}

	/**
	 * Find the order an unclear AddOrder may have created (guide 9.4 step 4):
	 * newest order for the client, created since $since, holding exactly these names.
	 *
	 * @param array<string,mixed> $data    GetOrders response.
	 * @param string[]            $domains Names in the checkout.
	 * @param int                 $since   Unix time the checkout started (minus a margin).
	 * @param string              $tz      WHMCS server time zone.
	 * @return array{order_id:int,invoice_id:int}|null
	 */
	function db_dr_match_order( array $data, array $domains, $since, $tz = 'UTC' ) {
		$list = isset( $data['orders']['order'] ) && is_array( $data['orders']['order'] ) ? $data['orders']['order'] : array();
		sort( $domains );
		foreach ( $list as $o ) {
			if ( ! is_array( $o ) || empty( $o['id'] ) ) {
				continue;
			}
			try {
				$when = ( new DateTime( (string) ( $o['date'] ?? '' ), new DateTimeZone( $tz ) ) )->getTimestamp();
			} catch ( Exception $e ) {
				continue;
			}
			if ( $when < (int) $since ) {
				continue;
			}
			$names = array();
			$items = isset( $o['lineitems']['lineitem'] ) && is_array( $o['lineitems']['lineitem'] ) ? $o['lineitems']['lineitem'] : array();
			foreach ( $items as $li ) {
				if ( is_array( $li ) && ! empty( $li['domain'] ) ) {
					$names[] = strtolower( (string) $li['domain'] );
				}
			}
			sort( $names );
			if ( $names && $names === $domains ) {
				return array( 'order_id' => (int) $o['id'], 'invoice_id' => (int) ( $o['invoiceid'] ?? 0 ) );
			}
		}
		return null;
	}

	/**
	 * The parts of a GetInvoice response we use.
	 *
	 * @param array<string,mixed> $data Response.
	 * @return array{id:int,userid:int,status:string,subtotal:float,tax:float,total:float,balance:float,items:array<int,array{description:string,amount:float}>}
	 */
	function db_dr_invoice( array $data ) {
		$items = array();
		$raw   = isset( $data['items']['item'] ) && is_array( $data['items']['item'] ) ? $data['items']['item'] : array();
		foreach ( $raw as $it ) {
			if ( is_array( $it ) ) {
				$items[] = array( 'description' => (string) ( $it['description'] ?? '' ), 'amount' => round( (float) ( $it['amount'] ?? 0 ), 2 ) );
			}
		}
		return array(
			'id'       => (int) ( $data['invoiceid'] ?? $data['id'] ?? 0 ),
			'userid'   => (int) ( $data['userid'] ?? 0 ),
			'status'   => (string) ( $data['status'] ?? '' ),
			'subtotal' => round( (float) ( $data['subtotal'] ?? 0 ), 2 ),
			'tax'      => round( (float) ( $data['tax'] ?? 0 ) + (float) ( $data['tax2'] ?? 0 ), 2 ),
			'total'    => round( (float) ( $data['total'] ?? 0 ), 2 ),
			'balance'  => round( (float) ( $data['balance'] ?? 0 ), 2 ),
			'items'    => $items,
		);
	}

	/**
	 * What an invoice line says, without WHMCS or registrar wording: WHMCS writes
	 * "Domain Registration - example.com - 1 Year/s (dd/mm/yyyy - dd/mm/yyyy)".
	 *
	 * @param string $desc Description.
	 * @return string
	 */
	function db_dr_invoice_line_label( $desc ) {
		$desc = (string) $desc;
		if ( preg_match( '/^\s*Domain (Registration|Renewal|Transfer)\s*-\s*([a-z0-9.\-]+)\s*-\s*(\d+)\s*Year/i', $desc, $m ) ) {
			$y = (int) $m[3];
			return ucfirst( strtolower( $m[1] ) ) . ': ' . strtolower( $m[2] ) . ', ' . $y . ' year' . ( 1 === $y ? '' : 's' );
		}
		if ( preg_match( '/id protection|privacy/i', $desc ) && preg_match( '/([a-z0-9\-]+\.[a-z0-9.\-]+)/i', $desc, $m ) ) {
			return 'Privacy protection: ' . strtolower( $m[1] );
		}
		return 'Domain service';
	}

	/* ------------------------------------------------ Stage 5: payments */

	/**
	 * Amount in cents for Stripe from a WHMCS balance.
	 *
	 * @param float $balance Balance in dollars.
	 * @return int
	 */
	function db_dr_cents( $balance ) {
		return (int) round( (float) $balance * 100 );
	}

	/**
	 * WHMCS date for AddInvoicePayment, in the WHMCS server's time zone.
	 *
	 * @param int    $ts Unix time.
	 * @param string $tz Time zone name.
	 * @return string Y-m-d H:i:s
	 */
	function db_dr_whmcs_date( $ts, $tz ) {
		try {
			$z = new DateTimeZone( (string) $tz );
		} catch ( Exception $e ) {
			$z = new DateTimeZone( 'UTC' );
		}
		return ( new DateTime( '@' . (int) $ts ) )->setTimezone( $z )->format( 'Y-m-d H:i:s' );
	}

	/**
	 * Next step when recording a Stripe payment in WHMCS (guide 10.3). Safe to
	 * repeat: an existing transaction with this payment ID means it is recorded.
	 *
	 * @param array<string,mixed> $row            Payment row (status, amount_cents).
	 * @param bool|null           $tx_exists      GetTransactions found transid (null = not checked yet).
	 * @param array<string,mixed>|null $invoice   db_dr_invoice() result (null = not read yet).
	 * @return string done | check_tx | mark_recorded | read_invoice | review_status | review_amount | add_payment
	 */
	function db_dr_payment_next_step( array $row, $tx_exists = null, $invoice = null ) {
		if ( 'recorded' === ( $row['status'] ?? '' ) ) {
			return 'done';
		}
		if ( null === $tx_exists ) {
			return 'check_tx';
		}
		if ( $tx_exists ) {
			return 'mark_recorded';
		}
		if ( null === $invoice ) {
			return 'read_invoice';
		}
		if ( 'Unpaid' !== $invoice['status'] ) {
			return 'review_status';
		}
		if ( db_dr_cents( $invoice['balance'] ) !== (int) ( $row['amount_cents'] ?? 0 ) ) {
			return 'review_amount';
		}
		return 'add_payment';
	}

	/**
	 * Whether a GetTransactions response holds this transaction ID.
	 *
	 * @param array<string,mixed> $data  Response.
	 * @param string              $transid Stripe PaymentIntent ID.
	 * @return bool
	 */
	function db_dr_has_transaction( array $data, $transid ) {
		$list = isset( $data['transactions']['transaction'] ) && is_array( $data['transactions']['transaction'] ) ? $data['transactions']['transaction'] : array();
		foreach ( $list as $t ) {
			if ( is_array( $t ) && isset( $t['transid'] ) && (string) $t['transid'] === (string) $transid ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether a Stripe PaymentIntent pays exactly this payment row.
	 *
	 * @param array<string,mixed> $pi  PaymentIntent.
	 * @param array<string,mixed> $row Payment row (pi_id, amount_cents, invoice_id).
	 * @return string Empty when it matches, otherwise why not.
	 */
	function db_dr_pi_matches( array $pi, array $row ) {
		if ( ( $pi['id'] ?? '' ) !== ( $row['pi_id'] ?? '-' ) ) {
			return 'different PaymentIntent';
		}
		if ( 'succeeded' !== ( $pi['status'] ?? '' ) ) {
			return 'not succeeded (' . ( $pi['status'] ?? '?' ) . ')';
		}
		if ( 'usd' !== strtolower( (string) ( $pi['currency'] ?? '' ) ) ) {
			return 'currency is not USD';
		}
		if ( (int) ( $pi['amount_received'] ?? 0 ) !== (int) ( $row['amount_cents'] ?? -1 ) ) {
			return 'amount differs';
		}
		if ( (string) ( $pi['metadata']['whmcs_invoice_id'] ?? '' ) !== (string) ( $row['invoice_id'] ?? '-' ) ) {
			return 'invoice differs';
		}
		return '';
	}

	/* ------------------------------------------------ Premium listings in search */

	/**
	 * Merge our premium listings into the registration results. A name we list is
	 * registered (WHOIS says taken) but is for sale here, so it shows as premium.
	 *
	 * @param array<int,array<string,mixed>>    $results Rows from db_dr_result_row().
	 * @param array<string,array<string,mixed>> $premium domain => listing (price, state, url, offer_url).
	 * @return array<int,array<string,mixed>>
	 */
	function db_dr_merge_premium( array $results, array $premium ) {
		foreach ( $results as $i => $row ) {
			$d = strtolower( (string) $row['domain'] );
			if ( isset( $premium[ $d ] ) ) {
				$results[ $i ] = array_merge( array( 'domain' => $d, 'status' => 'premium' ), $premium[ $d ] );
			}
		}
		return $results;
	}

	/**
	 * Order related premium listings for a search: names that start with the
	 * search first, then shorter names, then by name.
	 *
	 * @param array<int,array<string,mixed>> $items Listings (domain, ...).
	 * @param string                         $sld   Search without extension.
	 * @param string[]                       $skip  Names already shown.
	 * @param int                            $max   How many.
	 * @return array<int,array<string,mixed>>
	 */
	function db_dr_rank_premium( array $items, $sld, array $skip = array(), $max = 6 ) {
		$items = array_values( array_filter( $items, function ( $it ) use ( $skip ) { return ! in_array( strtolower( $it['domain'] ), $skip, true ); } ) );
		usort(
			$items,
			function ( $a, $b ) use ( $sld ) {
				$as = 0 === strpos( $a['domain'], $sld ) ? 0 : 1;
				$bs = 0 === strpos( $b['domain'], $sld ) ? 0 : 1;
				if ( $as !== $bs ) {
					return $as - $bs;
				}
				if ( strlen( $a['domain'] ) !== strlen( $b['domain'] ) ) {
					return strlen( $a['domain'] ) - strlen( $b['domain'] );
				}
				return strcmp( $a['domain'], $b['domain'] );
			}
		);
		return array_slice( $items, 0, max( 0, (int) $max ) );
	}

	/* ------------------------------------------------ Stage 6: my domains */

	/**
	 * Domains from a GetClientsDomains response.
	 *
	 * @param array<string,mixed> $data Response.
	 * @return array<int,array<string,mixed>>
	 */
	function db_dr_domains( array $data ) {
		$out  = array();
		$list = isset( $data['domains']['domain'] ) && is_array( $data['domains']['domain'] ) ? $data['domains']['domain'] : array();
		foreach ( $list as $d ) {
			if ( ! is_array( $d ) || empty( $d['id'] ) || empty( $d['domainname'] ) ) {
				continue;
			}
			$out[] = array(
				'id'          => (int) $d['id'],
				'userid'      => (int) ( $d['userid'] ?? 0 ),
				'domain'      => strtolower( (string) $d['domainname'] ),
				'status'      => (string) ( $d['status'] ?? '' ),
				'regdate'     => (string) ( $d['regdate'] ?? '' ),
				'expirydate'  => (string) ( $d['expirydate'] ?? '' ),
				'nextduedate' => (string) ( $d['nextduedate'] ?? '' ),
				'autorenew'   => empty( $d['donotrenew'] ),
				'idprotection' => ! empty( $d['idprotection'] ),
				'regperiod'   => (int) ( $d['regperiod'] ?? 1 ),
				'renewal'     => round( (float) ( $d['recurringamount'] ?? 0 ), 2 ),
			);
		}
		return $out;
	}

	/**
	 * Customer-facing status label.
	 *
	 * @param string $status WHMCS domain status.
	 * @return string
	 */
	function db_dr_domain_status_label( $status ) {
		$map = array(
			'Active'               => 'Active',
			'Pending'              => 'Being registered',
			'Pending Registration' => 'Being registered',
			'Pending Transfer'     => 'Transfer in progress',
			'Grace'                => 'Expired: renew now',
			'Redemption'           => 'Expired: contact us to recover',
			'Expired'              => 'Expired',
			'Transferred Away'     => 'Transferred away',
			'Cancelled'            => 'Cancelled',
			'Fraud'                => 'On hold: contact us',
		);
		return isset( $map[ $status ] ) ? $map[ $status ] : 'Contact us';
	}

	/**
	 * Why the transfer code cannot be given out now (guide 11.3), or ''.
	 *
	 * @param array<string,mixed> $d          Domain from db_dr_domains().
	 * @param int                 $now        Unix time.
	 * @param bool                $has_unpaid An unpaid invoice mentions this domain.
	 * @return string
	 */
	function db_dr_epp_block_reason( array $d, $now, $has_unpaid ) {
		if ( 'Active' !== $d['status'] ) {
			return 'Transfer codes are only available for active domains.';
		}
		$reg = strtotime( (string) $d['regdate'] . ' 00:00:00 UTC' );
		if ( ! $reg || $now - $reg < 60 * 86400 ) {
			return 'Registries do not allow a transfer in the first 60 days after registration or a transfer.';
		}
		if ( $has_unpaid ) {
			return 'Pay the open invoice for this domain first.';
		}
		return '';
	}

	/**
	 * Whether an invoice includes this domain (description match, whole name).
	 *
	 * @param array<string,mixed> $inv    db_dr_invoice() result.
	 * @param string              $domain Name.
	 * @return bool
	 */
	function db_dr_invoice_mentions( array $inv, $domain ) {
		$re = '/(^|[^a-z0-9.\-])' . preg_quote( strtolower( (string) $domain ), '/' ) . '($|[^a-z0-9\-])/';
		foreach ( $inv['items'] as $it ) {
			if ( preg_match( $re, strtolower( (string) $it['description'] ) ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Contact groups from DomainGetWhoisInfo, keeping the registrar's own keys.
	 *
	 * @param array<string,mixed> $data Response.
	 * @return array<string,array<string,string>>
	 */
	function db_dr_contact_groups( array $data ) {
		$out = array();
		foreach ( array( 'Registrant', 'Admin', 'Tech', 'Billing' ) as $g ) {
			if ( empty( $data[ $g ] ) || ! is_array( $data[ $g ] ) ) {
				continue;
			}
			foreach ( $data[ $g ] as $k => $v ) {
				if ( is_string( $k ) && is_scalar( $v ) && preg_match( '/^[A-Za-z][A-Za-z0-9 _\-]{0,40}$/', $k ) ) {
					$out[ $g ][ $k ] = (string) $v;
				}
			}
		}
		return $out;
	}

	/**
	 * DomainUpdateWhoisInfo XML (guide 11.2). Every field of each group is sent;
	 * element names are the registrar's keys with spaces as underscores.
	 *
	 * @param array<string,array<string,string>> $groups Group => key => value.
	 * @return string
	 */
	function db_dr_contacts_xml( array $groups ) {
		$x = '<contactdetails>';
		foreach ( $groups as $g => $fields ) {
			if ( ! in_array( $g, array( 'Registrant', 'Admin', 'Tech', 'Billing' ), true ) ) {
				continue;
			}
			$x .= '<' . $g . '>';
			foreach ( $fields as $k => $v ) {
				$el = str_replace( array( ' ', '-' ), '_', (string) $k );
				if ( ! preg_match( '/^[A-Za-z][A-Za-z0-9_]{0,40}$/', $el ) ) {
					continue;
				}
				$v  = preg_replace( '/[^\P{C}]+/u', '', (string) $v );
				$x .= '<' . $el . '>' . htmlspecialchars( mb_substr( trim( $v ), 0, 200 ), ENT_XML1 | ENT_QUOTES, 'UTF-8' ) . '</' . $el . '>';
			}
			$x .= '</' . $g . '>';
		}
		return $x . '</contactdetails>';
	}

	/**
	 * Whether a contact change touches the fields that can start a 60-day transfer
	 * lock for .com/.net (registrant name, organisation or e-mail).
	 *
	 * @param array<string,string> $before Registrant before.
	 * @param array<string,string> $after  Registrant after.
	 * @return bool
	 */
	function db_dr_contact_change_locks( array $before, array $after ) {
		foreach ( $after as $k => $v ) {
			if ( preg_match( '/name|organi[sz]ation|company|e-?mail/i', $k ) && trim( (string) ( $before[ $k ] ?? '' ) ) !== trim( (string) $v ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * A comma, space or line separated list of IP addresses (the WHMCS server that sends webhooks).
	 *
	 * @param mixed $raw Text.
	 * @return array{0:string[],1:string} [addresses, error]
	 */
	function db_dr_parse_ip_list( $raw ) {
		$out = array();
		foreach ( preg_split( '/[\s,;]+/', trim( (string) $raw ), -1, PREG_SPLIT_NO_EMPTY ) as $ip ) {
			if ( false === filter_var( $ip, FILTER_VALIDATE_IP ) ) {
				return array( array(), 'Webhook IP address "' . substr( preg_replace( '/[^0-9a-fA-F:.]/', '', $ip ), 0, 45 ) . '" is not a valid IP address.' );
			}
			$out[] = $ip;
		}
		return array( array_values( array_unique( $out ) ), '' );
	}

	/**
	 * Event types the WHMCS side may send (supplier architecture, section 17) and what each one
	 * makes us refresh. The body only ever carries identifiers: we always read the current state
	 * from WHMCS, so a late, repeated or forged event cannot change our data.
	 *
	 * @return array<string,string> event type => renewals | orders | client | ticket
	 */
	function db_dr_wh_event_types() {
		return array(
			'client.updated'             => 'client',
			'invoice.created'            => 'renewals',
			'invoice.paid'               => 'renewals',
			'invoice.cancelled'          => 'renewals',
			'invoice.unpaid'             => 'renewals',
			'invoice.refunded'           => 'renewals',
			'domain.registered'          => 'orders',
			'domain.registration_failed' => 'orders',
			'domain.renewed'             => 'renewals',
			'domain.renewal_failed'      => 'renewals',
			'domain.updated'             => 'orders',
			'ticket.created'             => 'ticket',
			'ticket.reply.admin'         => 'ticket',
			'ticket.status_changed'      => 'ticket',
		);
	}

	/**
	 * Signing secrets: the current one and, while a change is under way, the previous one.
	 * They live in wp-config.php constants only, never in the database.
	 *
	 * @return string[]
	 */
	function db_dr_wh_secrets() {
		$out = array();
		foreach ( array( 'DB_WHMCS_WEBHOOK_SECRET', 'DB_WHMCS_WEBHOOK_SECRET_PREV' ) as $c ) {
			if ( defined( $c ) && strlen( (string) constant( $c ) ) >= 16 ) {
				$out[] = (string) constant( $c );
			}
		}
		return $out;
	}

	/**
	 * Lower-case hex HMAC-SHA256 of "timestamp.body".
	 *
	 * @param string $secret Secret.
	 * @param string $ts     Header X-DB-Timestamp.
	 * @param string $body   Raw request body.
	 * @return string
	 */
	function db_dr_wh_signature( $secret, $ts, $body ) {
		return hash_hmac( 'sha256', (string) $ts . '.' . (string) $body, (string) $secret );
	}

	/**
	 * Check the timestamp and signature of a webhook request.
	 *
	 * @param string[] $secrets Accepted secrets (current, previous).
	 * @param string   $ts      X-DB-Timestamp (Unix seconds).
	 * @param string   $sig     X-DB-Signature.
	 * @param string   $body    Raw body.
	 * @param int      $now     Current Unix time.
	 * @param int      $window  Allowed clock difference in seconds.
	 * @return string '' when valid, otherwise no_secret | bad_timestamp | stale | bad_signature
	 */
	function db_dr_wh_verify( array $secrets, $ts, $sig, $body, $now, $window = 300 ) {
		if ( ! $secrets ) {
			return 'no_secret';
		}
		if ( ! is_string( $ts ) || ! ctype_digit( $ts ) || strlen( $ts ) > 12 ) {
			return 'bad_timestamp';
		}
		if ( abs( (int) $now - (int) $ts ) > (int) $window ) {
			return 'stale';
		}
		$sig = strtolower( trim( (string) $sig ) );
		foreach ( $secrets as $secret ) {
			if ( hash_equals( db_dr_wh_signature( $secret, $ts, $body ), $sig ) ) {
				return '';
			}
		}
		return 'bad_signature';
	}

	/**
	 * Whether a request comes from the WHMCS server. An empty list refuses everything.
	 *
	 * @param string $ip   Remote address.
	 * @param string $list Comma separated allowed addresses (settings).
	 * @return bool
	 */
	function db_dr_wh_ip_allowed( $ip, $list ) {
		list( $ips ) = db_dr_parse_ip_list( $list );
		if ( ! $ips || false === filter_var( (string) $ip, FILTER_VALIDATE_IP ) ) {
			return false;
		}
		$packed = inet_pton( (string) $ip );
		foreach ( $ips as $a ) {
			if ( inet_pton( $a ) === $packed ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Read a webhook body.
	 *
	 * @param string $body     Raw JSON.
	 * @param string $event_id Header X-DB-Event-Id (must equal the body).
	 * @return array{0:array<string,mixed>|null,1:string} [event, error]
	 */
	function db_dr_wh_parse( $body, $event_id ) {
		if ( strlen( (string) $body ) > 65536 ) {
			return array( null, 'too_large' );
		}
		$e = json_decode( (string) $body, true );
		if ( ! is_array( $e ) || empty( $e['event_id'] ) || ! is_string( $e['event_id'] ) || 1 !== preg_match( '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $e['event_id'] ) ) {
			return array( null, 'bad_event_id' );
		}
		if ( 0 !== strcasecmp( (string) $event_id, $e['event_id'] ) ) {
			return array( null, 'event_id_mismatch' );
		}
		if ( empty( $e['type'] ) || ! is_string( $e['type'] ) || ! isset( db_dr_wh_event_types()[ $e['type'] ] ) ) {
			return array( null, 'unknown_type' );
		}
		$w = isset( $e['whmcs'] ) && is_array( $e['whmcs'] ) ? $e['whmcs'] : array();
		return array(
			array(
				'event_id'   => strtolower( $e['event_id'] ),
				'type'       => $e['type'],
				'kind'       => db_dr_wh_event_types()[ $e['type'] ],
				'client_id'  => isset( $w['client_id'] ) ? max( 0, (int) $w['client_id'] ) : 0,
				'invoice_id' => isset( $w['invoice_id'] ) ? max( 0, (int) $w['invoice_id'] ) : 0,
				'domain_id'  => isset( $w['domain_id'] ) ? max( 0, (int) $w['domain_id'] ) : 0,
				'ticket_id'  => isset( $w['ticket_id'] ) ? max( 0, (int) $w['ticket_id'] ) : 0,
			),
			'',
		);
	}

	/**
	 * Circuit breaker for WHMCS calls (supplier architecture sections 19 and 20): after 5 timeouts in
	 * a row the calls pause for 60 seconds, so a slow WHMCS is not hammered and customers are not made
	 * to wait. Any answer from WHMCS resets the count.
	 *
	 * @param int  $count     Consecutive timeouts so far.
	 * @param bool $timed_out Whether the call that just ended got no answer.
	 * @param int  $limit     Timeouts that open the breaker.
	 * @return array{0:int,1:bool} [new count, open now]
	 */
	function db_dr_breaker_next( $count, $timed_out, $limit = 5 ) {
		if ( ! $timed_out ) {
			return array( 0, false );
		}
		$n = (int) $count + 1;
		return array( $n >= (int) $limit ? 0 : $n, $n >= (int) $limit );
	}

	/* ------------------------------------------------------------ Support tickets */

	/**
	 * Support departments from settings: one per line, "key: WHMCS department ID: label"
	 * (for example "domains: 3: Domains and DNS"). Only these are offered to customers.
	 *
	 * @param mixed $raw Settings text.
	 * @return array<string,array{id:int,label:string}>
	 */
	function db_dr_parse_depts( $raw ) {
		$out = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $raw ) as $line ) {
			$p = array_map( 'trim', explode( ':', $line, 3 ) );
			if ( count( $p ) < 2 || 1 !== preg_match( '/^[a-z][a-z0-9_]{1,19}$/', $p[0] ) || ! ctype_digit( $p[1] ) || (int) $p[1] < 1 || (int) $p[1] > 999999 ) {
				continue;
			}
			$label = isset( $p[2] ) && '' !== $p[2] ? preg_replace( '/[^\p{L}\p{N} ,&\/\'.-]/u', '', $p[2] ) : ucfirst( $p[0] );
			$out[ $p[0] ] = array( 'id' => (int) $p[1], 'label' => substr( trim( (string) $label ), 0, 60 ) );
		}
		return array_slice( $out, 0, 8, true );
	}

	/**
	 * Priority we show -> priority WHMCS stores. Normal is Medium; there is no fourth level.
	 *
	 * @param string $p Low | Normal | High.
	 * @return string Low | Medium | High
	 */
	function db_dr_ticket_priority( $p ) {
		$m = array( 'Low' => 'Low', 'Normal' => 'Medium', 'High' => 'High' );
		return isset( $m[ $p ] ) ? $m[ $p ] : 'Medium';
	}

	/**
	 * What the customer sees for a WHMCS ticket status.
	 *
	 * @param string $s WHMCS status.
	 * @return string
	 */
	function db_dr_ticket_status_label( $s ) {
		$m = array(
			'Open'           => 'Open',
			'Customer-Reply' => 'Awaiting support',
			'Answered'       => 'Answered: your reply is needed',
			'In Progress'    => 'In progress',
			'On Hold'        => 'On hold',
			'Closed'         => 'Closed',
		);
		return isset( $m[ $s ] ) ? $m[ $s ] : 'Open';
	}

	/**
	 * Our ticket reference: DBT-000123.
	 *
	 * @param int $n Counter.
	 * @return string
	 */
	function db_dr_ticket_ref( $n ) {
		return 'DBT-' . str_pad( (string) max( 1, (int) $n ), 6, '0', STR_PAD_LEFT );
	}

	/**
	 * Check a new-ticket form. Plain text only.
	 *
	 * @param array<string,mixed>                       $in    Form values.
	 * @param array<string,array{id:int,label:string}> $depts Offered departments.
	 * @return array{0:array<string,string>,1:string[]} [clean fields, errors]
	 */
	function db_dr_ticket_validate( array $in, array $depts ) {
		$err = array();
		$dep = isset( $in['dept'] ) && is_string( $in['dept'] ) ? $in['dept'] : '';
		if ( ! isset( $depts[ $dep ] ) ) {
			$err[] = 'Choose what your question is about.';
		}
		$subject = isset( $in['subject'] ) && is_string( $in['subject'] ) ? trim( preg_replace( '/\s+/', ' ', db_dr_plain_text( $in['subject'] ) ) ) : '';
		if ( strlen( $subject ) < 5 || strlen( $subject ) > 120 ) {
			$err[] = 'The subject must be 5 to 120 characters.';
		}
		$message = isset( $in['message'] ) && is_string( $in['message'] ) ? trim( str_replace( array( "\r\n", "\r" ), "\n", db_dr_plain_text( $in['message'] ) ) ) : '';
		if ( strlen( $message ) < 10 || strlen( $message ) > 10000 ) {
			$err[] = 'Your message must be 10 to 10,000 characters.';
		}
		$pr = isset( $in['priority'] ) && is_string( $in['priority'] ) && in_array( $in['priority'], array( 'Low', 'Normal', 'High' ), true ) ? $in['priority'] : 'Normal';
		return array( array( 'dept' => $dep, 'subject' => $subject, 'message' => $message, 'priority' => $pr ), $err );
	}

	/**
	 * Strip tags and control characters (works with and without WordPress loaded).
	 *
	 * @param string $t Text.
	 * @return string
	 */
	function db_dr_plain_text( $t ) {
		$t = strip_tags( (string) $t );
		return (string) preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $t );
	}

	/**
	 * OpenTicket parameters. Our reference goes on the last line of the first message so a lost
	 * answer can be found again; WHMCS sends no e-mail to the customer (we send ours).
	 *
	 * @param int                 $client_id Client.
	 * @param int                 $dept_id   WHMCS department.
	 * @param array<string,string> $f         Fields from db_dr_ticket_validate().
	 * @param string              $ref       DBT reference.
	 * @return array<string,mixed>
	 */
	function db_dr_ticket_open_params( $client_id, $dept_id, array $f, $ref ) {
		return array(
			'clientid'  => (int) $client_id,
			'deptid'    => (int) $dept_id,
			'subject'   => $f['subject'],
			'message'   => $f['message'] . "\n\nReference: " . $ref,
			'priority'  => db_dr_ticket_priority( $f['priority'] ),
			'noemail'   => 1,
		);
	}

	/**
	 * AddTicketReply parameters. noemail is NOT sent, so the support team is told by WHMCS.
	 *
	 * @param int    $ticket_id Ticket.
	 * @param int    $client_id Client.
	 * @param string $message   Plain text.
	 * @return array<string,mixed>
	 */
	function db_dr_ticket_reply_params( $ticket_id, $client_id, $message ) {
		return array( 'ticketid' => (int) $ticket_id, 'clientid' => (int) $client_id, 'message' => (string) $message );
	}

	/**
	 * UpdateTicket parameters for closing a ticket.
	 *
	 * @param int $ticket_id Ticket.
	 * @return array<string,mixed>
	 */
	function db_dr_ticket_close_params( $ticket_id ) {
		return array( 'ticketid' => (int) $ticket_id, 'status' => 'Closed' );
	}

	/**
	 * Tickets from a GetTickets response.
	 *
	 * @param array<string,mixed> $data Decoded response.
	 * @return array<int,array<string,mixed>>
	 */
	function db_dr_tickets( array $data ) {
		$out  = array();
		$list = isset( $data['tickets']['ticket'] ) && is_array( $data['tickets']['ticket'] ) ? $data['tickets']['ticket'] : array();
		foreach ( $list as $t ) {
			if ( ! is_array( $t ) || empty( $t['id'] ) ) {
				continue;
			}
			$out[] = array(
				'id'        => (int) $t['id'],
				'tid'       => isset( $t['tid'] ) ? (string) $t['tid'] : '',
				'userid'    => isset( $t['userid'] ) ? (int) $t['userid'] : 0,
				'deptid'    => isset( $t['deptid'] ) ? (int) $t['deptid'] : 0,
				'subject'   => isset( $t['subject'] ) ? (string) $t['subject'] : '',
				'status'    => isset( $t['status'] ) ? (string) $t['status'] : 'Open',
				'priority'  => isset( $t['priority'] ) ? (string) $t['priority'] : 'Medium',
				'date'      => isset( $t['date'] ) ? (string) $t['date'] : '',
				'lastreply' => isset( $t['lastreply'] ) ? (string) $t['lastreply'] : '',
			);
		}
		return $out;
	}

	/**
	 * One ticket with its replies from a GetTicket response. Internal notes are never read.
	 *
	 * @param array<string,mixed> $data Decoded response.
	 * @return array<string,mixed>|null
	 */
	function db_dr_ticket_detail( array $data ) {
		if ( empty( $data['ticketid'] ) && empty( $data['id'] ) ) {
			return null;
		}
		$replies = array();
		$list    = isset( $data['replies']['reply'] ) && is_array( $data['replies']['reply'] ) ? $data['replies']['reply'] : array();
		foreach ( $list as $r ) {
			if ( ! is_array( $r ) || ! isset( $r['message'] ) ) {
				continue;
			}
			$replies[] = array(
				'id'      => isset( $r['replyid'] ) ? (int) $r['replyid'] : 0,
				'staff'   => ! empty( $r['admin'] ),
				'name'    => ! empty( $r['admin'] ) ? 'Domain Brothers support' : ( isset( $r['name'] ) ? (string) $r['name'] : 'You' ),
				'date'    => isset( $r['date'] ) ? (string) $r['date'] : '',
				'message' => function_exists( 'db_dr_brand_scrub' ) ? db_dr_brand_scrub( (string) $r['message'] ) : (string) $r['message'],
			);
		}
		return array(
			'id'       => (int) ( $data['ticketid'] ?? $data['id'] ),
			'tid'      => isset( $data['tid'] ) ? (string) $data['tid'] : '',
			'userid'   => isset( $data['userid'] ) ? (int) $data['userid'] : 0,
			'deptid'   => isset( $data['deptid'] ) ? (int) $data['deptid'] : 0,
			'subject'  => isset( $data['subject'] ) ? (string) $data['subject'] : '',
			'status'   => isset( $data['status'] ) ? (string) $data['status'] : 'Open',
			'priority' => isset( $data['priority'] ) ? (string) $data['priority'] : 'Medium',
			'date'     => isset( $data['date'] ) ? (string) $data['date'] : '',
			'replies'  => $replies,
		);
	}

	/**
	 * The newest staff reply the customer has not been told about yet, or null. The reply ID is the
	 * dedupe key: a repeated event or a poll that sees the same reply finds nothing new.
	 *
	 * @param array<string,mixed> $detail   From db_dr_ticket_detail().
	 * @param int                 $notified Highest staff reply ID already e-mailed.
	 * @return array<string,mixed>|null
	 */
	function db_dr_ticket_new_staff_reply( array $detail, $notified ) {
		$best = null;
		foreach ( $detail['replies'] as $r ) {
			if ( $r['staff'] && $r['id'] > (int) $notified && ( null === $best || $r['id'] > $best['id'] ) ) {
				$best = $r;
			}
		}
		return $best;
	}

	/**
	 * AcceptOrder parameters (supplier architecture section 7, step 4): start the registration
	 * of an order whose invoice is already paid. No e-mail from WHMCS (we send our own).
	 *
	 * @param int $order_id WHMCS order ID.
	 * @return array<string,mixed>
	 */
	function db_dr_accept_order_params( $order_id ) {
		return array(
			'orderid'       => (int) $order_id,
			'sendregistrar' => 1,
			'autosetup'     => 1,
			'sendemail'     => 0,
		);
	}

	/**
	 * What an AcceptOrder answer means. WHMCS may already have accepted the order when the invoice
	 * was marked paid (registration on payment), and then reports the order as not pending:
	 * that is a success, not an error.
	 *
	 * @param array<string,mixed>|WP_Error $r Result of db_dr_call().
	 * @return string accepted | already | failed
	 */
	function db_dr_accept_order_outcome( $r ) {
		if ( ! is_wp_error( $r ) ) {
			return 'accepted';
		}
		$m = strtolower( $r->get_error_message() );
		if ( false !== strpos( $m, 'not pending' ) || false !== strpos( $m, 'already' ) || false !== strpos( $m, 'accepted' ) || false !== strpos( $m, 'active' ) ) {
			return 'already';
		}
		return 'failed';
	}

	/**
	 * Whether AcceptOrder should be sent for a checkout cart: only orders made of new
	 * registrations. Anything with a transfer in it is accepted by the supplier by hand
	 * (a payment does not start a transfer), so we leave the whole order alone.
	 *
	 * @param array<string,mixed>|null $cart Decoded cart.
	 * @param bool                     $on   The setting.
	 * @param int                      $order_id WHMCS order ID of the checkout.
	 * @return bool
	 */
	function db_dr_should_accept_order( $cart, $on, $order_id ) {
		if ( ! $on || (int) $order_id <= 0 || ! is_array( $cart ) || empty( $cart['lines'] ) || ! is_array( $cart['lines'] ) ) {
			return false;
		}
		$reg = 0;
		foreach ( $cart['lines'] as $l ) {
			if ( ! is_array( $l ) ) {
				continue;
			}
			if ( ! empty( $l['k'] ) ) {
				return false; // a transfer line (k = t); anything but a plain registration
			}
			++$reg;
		}
		return $reg > 0;
	}

	/**
	 * AddOrder parameters for renewing one domain (guide 9.3; VERIFY on a test domain).
	 *
	 * RETIRED on 9 Dec 2026: not called by the site any more. Renewals are paid against the
	 * invoice WHMCS creates before expiry (supplier architecture, owner answer 3). Kept for its tests.
	 *
	 * @param int    $client_id Client.
	 * @param string $domain    Name.
	 * @param int    $years     Years.
	 * @param string $method    Payment method system name.
	 * @param string $ip        Customer IP.
	 * @return array<string,mixed>
	 */
	function db_dr_renew_params( $client_id, $domain, $years, $method, $ip ) {
		return array(
			'clientid'                         => (int) $client_id,
			'paymentmethod'                    => (string) $method,
			'domainrenewals[' . $domain . ']' => max( 1, min( 10, (int) $years ) ),
			'clientip'                         => (string) $ip,
			'noemail'                          => 1,
			'noinvoiceemail'                   => 1,
		);
	}

	/* ------------------------------------------------ Stage 7: billing */

	/**
	 * Invoices from a GetInvoices response.
	 *
	 * @param array<string,mixed> $data Response.
	 * @return array<int,array<string,mixed>>
	 */
	function db_dr_invoices( array $data ) {
		$out  = array();
		$list = isset( $data['invoices']['invoice'] ) && is_array( $data['invoices']['invoice'] ) ? $data['invoices']['invoice'] : array();
		foreach ( $list as $i ) {
			if ( is_array( $i ) && ! empty( $i['id'] ) ) {
				$out[] = array(
					'id'       => (int) $i['id'],
					'userid'   => (int) ( $i['userid'] ?? 0 ),
					'date'     => (string) ( $i['date'] ?? '' ),
					'duedate'  => (string) ( $i['duedate'] ?? '' ),
					'datepaid' => (string) ( $i['datepaid'] ?? '' ),
					'total'    => round( (float) ( $i['total'] ?? 0 ), 2 ),
					'status'   => (string) ( $i['status'] ?? '' ),
				);
			}
		}
		return $out;
	}

	/* ------------------------------------------------ Growth: bundles, saved carts */

	/**
	 * Other extensions worth offering for the names already in the cart
	 * ("protect your brand"): promoted extensions first, never one already in the cart.
	 *
	 * @param array<int,array<string,mixed>> $lines    Validated cart lines (d, tld).
	 * @param string[]                       $sold     Extensions with a price.
	 * @param string[]                       $promoted Promoted extensions.
	 * @param int                            $max      Most suggestions per name.
	 * @return array<string,string[]> name without extension => full names to check
	 */
	function db_dr_bundle_candidates( array $lines, array $sold, array $promoted, $max = 4 ) {
		$in_cart = array();
		$slds    = array();
		foreach ( $lines as $l ) {
			$in_cart[]                                                 = $l['d'];
			$slds[ substr( $l['d'], 0, -strlen( (string) $l['tld'] ) ) ] = true;
		}
		$order = array_values( array_unique( array_merge( array_intersect( $promoted, $sold ), $sold ) ) );
		$out   = array();
		foreach ( array_keys( $slds ) as $sld ) {
			$list = array();
			foreach ( $order as $t ) {
				$d = $sld . $t;
				if ( ! in_array( $d, $in_cart, true ) && count( $list ) < max( 0, (int) $max ) ) {
					$list[] = $d;
				}
			}
			if ( $list ) {
				$out[ (string) $sld ] = $list;
			}
		}
		return $out;
	}

	/**
	 * "Get them all" offer on the search results' exact-match card: the exact name
	 * (when it can be registered) plus every other available extension of the same
	 * name in the results, minus names already in the cart. Premium listings are
	 * never included (they are bought on their own page).
	 *
	 * @param array<int,array<string,mixed>> $results Search rows (domain, status, price).
	 * @param string[]                       $in_cart Names already in the cart.
	 * @param int                            $max     Most names in the offer.
	 * @return array{names:string[],total:float} Empty names when fewer than 2 qualify.
	 */
	function db_dr_results_bundle( array $results, array $in_cart, $max = 6 ) {
		$out = array( 'names' => array(), 'total' => 0.0 );
		if ( ! $results || empty( $results[0]['domain'] ) ) {
			return $out;
		}
		$first = strtolower( (string) $results[0]['domain'] );
		$dot   = strpos( $first, '.' );
		if ( false === $dot || $dot < 1 ) {
			return $out;
		}
		$sld = substr( $first, 0, $dot + 1 );
		foreach ( $results as $r ) {
			$d = strtolower( (string) ( $r['domain'] ?? '' ) );
			if ( 0 !== strpos( $d, $sld ) || 'available' !== ( $r['status'] ?? '' ) || in_array( $d, $in_cart, true ) || in_array( $d, $out['names'], true ) || ! isset( $r['price'] ) ) {
				continue;
			}
			if ( count( $out['names'] ) >= max( 0, (int) $max ) ) {
				break;
			}
			$out['names'][] = $d;
			$out['total']  += (float) $r['price'];
		}
		if ( count( $out['names'] ) < 2 ) {
			return array( 'names' => array(), 'total' => 0.0 );
		}
		$out['total'] = round( $out['total'], 2 );
		return $out;
	}

	/**
	 * Which abandoned-cart reminder is due: 1 after an hour, 2 after a day,
	 * 3 after three days; nothing after a week or once three were sent.
	 *
	 * @param int $updated  When the cart last changed (Unix time).
	 * @param int $reminded Reminders already sent.
	 * @param int $now      Now.
	 * @return int 0 when none is due.
	 */
	function db_dr_abandon_stage( $updated, $reminded, $now ) {
		$age = (int) $now - (int) $updated;
		if ( $age > 7 * 86400 || (int) $reminded >= 3 ) {
			return 0;
		}
		$due = array( 1 => 3600, 2 => 86400, 3 => 3 * 86400 );
		$n   = (int) $reminded + 1;
		return $age >= $due[ $n ] ? $n : 0;
	}

	/**
	 * Signed token for the "return to your cart" link in a reminder.
	 *
	 * @param int    $id      Saved cart row.
	 * @param int    $updated Row's updated time (the link dies when the cart changes).
	 * @param string $key     Signing key.
	 * @return string
	 */
	function db_dr_restore_token( $id, $updated, $key ) {
		return (int) $id . '.' . substr( hash_hmac( 'sha256', (int) $id . '|' . (int) $updated, (string) $key ), 0, 32 );
	}

	/**
	 * Row ID from a restore token, if the signature matches.
	 *
	 * @param string $token   Token.
	 * @param int    $updated Row's updated time.
	 * @param string $key     Signing key.
	 * @return bool
	 */
	function db_dr_restore_token_ok( $token, $updated, $key ) {
		return (bool) preg_match( '/^(\d{1,12})\.[0-9a-f]{32}$/', (string) $token, $m ) && hash_equals( db_dr_restore_token( (int) $m[1], $updated, $key ), (string) $token );
	}

	/**
	 * Subject and opening line for each abandoned-cart reminder.
	 *
	 * @param int      $stage 1, 2 or 3.
	 * @param string[] $names Names in the cart.
	 * @return array{0:string,1:string}
	 */
	function db_dr_abandon_copy( $stage, array $names ) {
		$first = $names ? $names[0] : 'your domain';
		$more  = count( $names ) > 1 ? ' and ' . ( count( $names ) - 1 ) . ' more' : '';
		switch ( (int) $stage ) {
			case 1:
				return array( $first . ' is still in your cart', 'You left ' . $first . $more . ' in your cart. It is not registered yet, so anyone can still take it.' );
			case 2:
				return array( 'Still thinking about ' . $first . '?', 'Good names get registered every day. ' . $first . $more . ' was still available when we last checked.' );
			default:
				return array( 'Last reminder: ' . $first, 'This is our last note about ' . $first . $more . '. We will keep your cart for a few more days.' );
		}
	}

	/* ------------------------------------------------ Renewals: automatic payment, reminders */

	/**
	 * Whether an invoice is purely a renewal (the only kind charged automatically):
	 * at least one "Domain Renewal" line and no registration or transfer line.
	 *
	 * @param array<string,mixed> $inv db_dr_invoice() result.
	 * @return bool
	 */
	function db_dr_invoice_is_renewal( array $inv ) {
		if ( empty( $inv['items'] ) ) {
			return false;
		}
		foreach ( $inv['items'] as $it ) {
			// Every line must be a domain renewal: a late fee, an add-on or any other line
			// makes it an invoice a person has to look at.
			$d = (string) $it['description'];
			if ( ! preg_match( '/^\s*Domain Renewal\s*-\s*[a-z0-9.\-]+/i', $d ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Names renewed by an invoice.
	 *
	 * @param array<string,mixed> $inv db_dr_invoice() result.
	 * @return string[]
	 */
	function db_dr_invoice_renewal_names( array $inv ) {
		$out = array();
		foreach ( $inv['items'] as $it ) {
			if ( preg_match( '/^\s*Domain Renewal\s*-\s*([a-z0-9.\-]+)/i', (string) $it['description'], $m ) ) {
				$out[] = strtolower( $m[1] );
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * When a saved card may be charged for a renewal invoice: three days after the
	 * notice e-mail, or on the due date if that is sooner, but never less than a
	 * full day after the notice.
	 *
	 * @param int $noticed When the notice was sent.
	 * @param int $due     Invoice due date (0 when unknown).
	 * @return int Unix time.
	 */
	function db_dr_autopay_charge_time( $noticed, $due ) {
		$t = (int) $noticed + 3 * 86400;
		if ( (int) $due > 0 && (int) $due < $t ) {
			$t = max( (int) $noticed + 86400, (int) $due );
		}
		return $t;
	}

	/**
	 * How many reminder points have passed: each point is a number of days before
	 * the target date (negative = after it).
	 *
	 * @param int   $target Target date (due date, expiry date).
	 * @param int   $now    Now.
	 * @param int[] $days   Days before the target, largest first, e.g. 14, 3, 0, -3.
	 * @return int
	 */
	function db_dr_stages_passed( $target, $now, array $days ) {
		$n = 0;
		foreach ( $days as $d ) {
			if ( (int) $now >= (int) $target - (int) $d * 86400 ) {
				$n++;
			}
		}
		return $n;
	}

	/**
	 * A list of reminder days from settings ("30, 14, 7, 3, 1, 0"): whole numbers from -60 to 120,
	 * largest first, no repeats, at most 8. Anything else gives the default.
	 *
	 * @param mixed $raw     Text or array from the settings.
	 * @param int[] $default Default list.
	 * @return int[]
	 */
	function db_dr_parse_days( $raw, array $default ) {
		$parts = is_array( $raw ) ? $raw : preg_split( '/[\s,;]+/', trim( (string) $raw ), -1, PREG_SPLIT_NO_EMPTY );
		$out   = array();
		foreach ( (array) $parts as $p ) {
			if ( ! is_numeric( $p ) || (string) (int) $p !== (string) $p && (string) (int) $p !== trim( (string) $p ) ) {
				return $default;
			}
			$n = (int) $p;
			if ( $n < -60 || $n > 120 ) {
				return $default;
			}
			$out[ $n ] = $n;
		}
		if ( ! $out || count( $out ) > 8 ) {
			return $default;
		}
		rsort( $out );
		return array_values( $out );
	}

	/**
	 * Reminder points for an unpaid renewal invoice, in days before the due date (negative =
	 * after it). Supplier architecture section 10: overdue notes 1, 3 and 7 days after the due date.
	 * Editable in Tools > Domain registration.
	 *
	 * @return int[]
	 */
	function db_dr_invoice_reminder_days() {
		$default = array( 14, 3, 0, -1, -3, -7 );
		$s       = function_exists( 'db_dr_settings' ) ? db_dr_settings() : array();
		return isset( $s['reminder_invoice'] ) ? db_dr_parse_days( $s['reminder_invoice'], $default ) : $default;
	}

	/**
	 * Reminder points for a name that will not renew by itself, in days before expiry.
	 * Supplier architecture section 10: 30, 14, 7, 3, 1 and 0 days. A run that was missed sends only
	 * the most urgent point passed (see db_dr_stages_passed), never several e-mails at once.
	 *
	 * @return int[]
	 */
	function db_dr_expiry_reminder_days() {
		$default = array( 30, 14, 7, 3, 1, 0 );
		$s       = function_exists( 'db_dr_settings' ) ? db_dr_settings() : array();
		return isset( $s['reminder_expiry'] ) ? db_dr_parse_days( $s['reminder_expiry'], $default ) : $default;
	}

	/**
	 * Subject and first line for an unpaid-invoice reminder.
	 *
	 * @param int      $passed Reminder points passed (1 for the first).
	 * @param string[] $names  Names on the invoice.
	 * @param string   $due    Due date for display.
	 * @param int[]    $days   The reminder days in use (default: the invoice list).
	 * @return array{0:string,1:string}
	 */
	function db_dr_invoice_reminder_copy( $passed, array $names, $due, array $days = array() ) {
		$days   = $days ? array_values( $days ) : db_dr_invoice_reminder_days();
		$offset = isset( $days[ max( 0, (int) $passed - 1 ) ] ) ? (int) $days[ max( 0, (int) $passed - 1 ) ] : 0; // days before the due date
		$first  = $names ? $names[0] : 'your domain';
		$more   = count( $names ) > 1 ? ' and ' . ( count( $names ) - 1 ) . ' more' : '';
		if ( $offset <= -7 ) {
			return array( 'Last reminder: renew ' . $first . ' now', 'The renewal for ' . $first . $more . ' was due on ' . $due . ' and is still not paid. This is our last reminder before it expires and stops working.' );
		}
		if ( $offset < 0 ) {
			return array( 'Overdue: renew ' . $first . ' to keep it', 'The renewal for ' . $first . $more . ' was due on ' . $due . ' and is not paid. An unpaid name expires and stops working.' );
		}
		if ( 0 === $offset ) {
			return array( 'Due today: renewal for ' . $first, 'The renewal for ' . $first . $more . ' is due today (' . $due . ').' );
		}
		if ( $offset <= 7 ) {
			return array( 'Renewal due in ' . $offset . ' day' . ( 1 === $offset ? '' : 's' ) . ': ' . $first, 'The renewal for ' . $first . $more . ' is due on ' . $due . '.' );
		}
		return array( 'Your renewal invoice for ' . $first, 'It is time to renew ' . $first . $more . '. The renewal is due on ' . $due . '.' );
	}

	/**
	 * "Visa ending 4242" from a PaymentIntent expanded with latest_charge.
	 *
	 * @param array<string,mixed> $pi PaymentIntent.
	 * @return string
	 */
	function db_dr_card_label( array $pi ) {
		$c = isset( $pi['latest_charge']['payment_method_details']['card'] ) && is_array( $pi['latest_charge']['payment_method_details']['card'] ) ? $pi['latest_charge']['payment_method_details']['card'] : array();
		if ( empty( $c['last4'] ) || ! preg_match( '/^\d{4}$/', (string) $c['last4'] ) ) {
			return '';
		}
		$brand = preg_replace( '/[^a-z ]/', '', strtolower( str_replace( '_', ' ', (string) ( $c['brand'] ?? 'card' ) ) ) );
		return ucfirst( '' !== $brand ? $brand : 'card' ) . ' ending ' . $c['last4'];
	}

	/**
	 * "From" prices for the landing sections: promoted extensions first, then the
	 * rest of the sold list; only extensions that have a price.
	 *
	 * @param array<string,array> $pricing  From db_dr_pricing().
	 * @param string[]            $promoted Promoted extensions.
	 * @param string[]            $sold     Sold extensions.
	 * @param int                 $max      How many.
	 * @return array<int,array{tld:string,price:float,years:int,renew:float|null}>
	 */
	function db_dr_from_prices( array $pricing, array $promoted, array $sold, $max = 6 ) {
		$out = array();
		foreach ( array_values( array_unique( array_merge( $promoted, $sold ) ) ) as $t ) {
			if ( empty( $pricing[ $t ]['register'] ) || ! in_array( $t, $sold, true ) ) {
				continue;
			}
			$years = array_keys( $pricing[ $t ]['register'] );
			$out[] = array(
				'tld'   => (string) $t,
				'price' => (float) $pricing[ $t ]['register'][ $years[0] ],
				'years' => (int) $years[0],
				'renew' => isset( $pricing[ $t ]['renew'][1] ) ? (float) $pricing[ $t ]['renew'][1] : null,
			);
			if ( count( $out ) >= (int) $max ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * Unix time of a WHMCS date (Y-m-d) at the start of that day in the WHMCS
	 * server's time zone; 0 for an empty or zero date.
	 *
	 * @param string $ymd Date.
	 * @param string $tz  Time zone name.
	 * @return int
	 */
	function db_dr_whmcs_ts( $ymd, $tz ) {
		$ymd = trim( (string) $ymd );
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $ymd ) || '0000-00-00' === $ymd ) {
			return 0;
		}
		try {
			return ( new DateTime( $ymd . ' 00:00:00', new DateTimeZone( (string) $tz ) ) )->getTimestamp();
		} catch ( Exception $e ) {
			return (int) strtotime( $ymd . ' 00:00:00 UTC' );
		}
	}

	/**
	 * Whether a Stripe API error is a real card decline (the only failure that
	 * counts as "the card did not work"). Everything else is our side or Stripe's.
	 *
	 * @param array<string,mixed> $err Stripe error object.
	 * @return bool
	 */
	function db_dr_is_card_decline( array $err ) {
		return 'card_error' === ( $err['type'] ?? '' );
	}

	/**
	 * A PaymentIntent from a Stripe list that is this invoice's automatic charge
	 * and took (or is taking) money.
	 *
	 * @param array<string,mixed> $list    Response of GET /v1/payment_intents.
	 * @param int                 $invoice Invoice ID.
	 * @return array<string,mixed>|null
	 */
	function db_dr_find_auto_charge( array $list, $invoice ) {
		$data = isset( $list['data'] ) && is_array( $list['data'] ) ? $list['data'] : array();
		foreach ( $data as $pi ) {
			if ( is_array( $pi ) && (string) ( $pi['metadata']['whmcs_invoice_id'] ?? '' ) === (string) (int) $invoice && '1' === (string) ( $pi['metadata']['auto'] ?? '' ) && in_array( $pi['status'] ?? '', array( 'succeeded', 'processing' ), true ) ) {
				return $pi;
			}
		}
		return null;
	}

	/* ------------------------------------------------ Sync with WHMCS (guide section 14) */

	/**
	 * Where a paid order stands, from the customer's domains in WHMCS.
	 *
	 * @param string[]                       $names   Names in the order.
	 * @param array<int,array<string,mixed>> $domains From db_dr_domains().
	 * @return array{state:string,active:string[],waiting:string[],problem:string[]}
	 *   state: active (all registered) | waiting | problem (one was cancelled or flagged)
	 */
	function db_dr_order_watch( array $names, array $domains ) {
		$by = array();
		foreach ( $domains as $d ) {
			$by[ $d['domain'] ] = $d['status'];
		}
		$out = array( 'state' => 'waiting', 'active' => array(), 'waiting' => array(), 'problem' => array() );
		foreach ( $names as $n ) {
			$n  = strtolower( (string) $n );
			$st = isset( $by[ $n ] ) ? $by[ $n ] : '';
			if ( 'Active' === $st ) {
				$out['active'][] = $n;
			} elseif ( in_array( $st, array( 'Cancelled', 'Fraud', 'Expired', 'Transferred Away' ), true ) ) {
				$out['problem'][] = $n;
			} else {
				$out['waiting'][] = $n;
			}
		}
		if ( $out['problem'] ) {
			$out['state'] = 'problem';
		} elseif ( $names && ! $out['waiting'] ) {
			$out['state'] = 'active';
		}
		return $out;
	}

	/**
	 * What to do next for a paid order: registrations and transfers
	 * are followed until each is active or needs a person. Each customer e-mail is
	 * sent once (keys in $sent). WHMCS e-mails are off, so these are the only ones.
	 *
	 * @param string[]                       $reg      Names registered.
	 * @param string[]                       $xfer     Names transferred in.
	 * @param array<int,array<string,mixed>> $domains  Client's domains (domain, status).
	 * @param int                            $age      Seconds since payment.
	 * @param string[]                       $sent     E-mail keys already sent.
	 * @return array{send:array<string,string[]>,status:string,problem:string}
	 *   send keys: registered | reg_problem | reg_slow | transferred | xfer_failed | xfer_slow
	 *   status: paid (keep following) | active | paid_issue
	 */
	function db_dr_order_progress( array $reg, array $xfer, array $domains, $age, array $sent ) {
		$by = array();
		foreach ( $domains as $d ) {
			$by[ strtolower( (string) $d['domain'] ) ] = (string) $d['status'];
		}
		$bad    = array( 'Cancelled', 'Fraud', 'Expired', 'Transferred Away' );
		$send   = array();
		$open   = false;
		$issues = array();
		$group  = function ( array $names, $ok_key, $bad_key, $slow_key, $limit ) use ( $by, $bad, $age, $sent, &$send, &$open, &$issues ) {
			if ( ! $names ) {
				return;
			}
			$ok = array();
			$no = array();
			$wait = array();
			foreach ( $names as $n ) {
				$st = $by[ strtolower( $n ) ] ?? '';
				if ( 'Active' === $st ) {
					$ok[] = $n;
				} elseif ( in_array( $st, $bad, true ) ) {
					$no[] = $n;
				} else {
					$wait[] = $n;
				}
			}
			if ( $no ) {
				$issues[] = $bad_key . ': ' . implode( ', ', $no );
				if ( ! in_array( $bad_key, $sent, true ) ) {
					$send[ $bad_key ] = $no;
				}
			}
			if ( $wait ) {
				if ( (int) $age > $limit ) {
					$issues[] = $slow_key . ': ' . implode( ', ', $wait );
					if ( ! in_array( $slow_key, $sent, true ) ) {
						$send[ $slow_key ] = $wait;
					}
				} else {
					$open = true;
				}
			} elseif ( $ok && ! in_array( $ok_key, $sent, true ) ) {
				$send[ $ok_key ] = $ok;
			}
		};
		$group( $reg, 'registered', 'reg_problem', 'reg_slow', 2 * 86400 );
		$group( $xfer, 'transferred', 'xfer_failed', 'xfer_slow', 9 * 86400 );
		$status = $open ? 'paid' : ( $issues ? 'paid_issue' : 'active' );
		return array( 'send' => $send, 'status' => $status, 'problem' => implode( '; ', $issues ) );
	}

	/**
	 * Differences between two price lists from WHMCS, as readable lines
	 * (".com register 1 yr: $12.99 to $13.99"). WHMCS always wins; this is the log.
	 *
	 * @param array<string,array> $old Previous list.
	 * @param array<string,array> $new New list.
	 * @return string[]
	 */
	function db_dr_price_changes( array $old, array $new ) {
		$out = array();
		foreach ( array_unique( array_merge( array_keys( $old ), array_keys( $new ) ) ) as $t ) {
			if ( ! isset( $new[ $t ] ) ) {
				$out[] = $t . ' is no longer priced (cannot be sold)';
				continue;
			}
			if ( ! isset( $old[ $t ] ) ) {
				$out[] = $t . ' is now priced';
				continue;
			}
			foreach ( array( 'register', 'renew', 'transfer' ) as $k ) {
				$a = isset( $old[ $t ][ $k ] ) && is_array( $old[ $t ][ $k ] ) ? $old[ $t ][ $k ] : array();
				$b = isset( $new[ $t ][ $k ] ) && is_array( $new[ $t ][ $k ] ) ? $new[ $t ][ $k ] : array();
				foreach ( array_unique( array_merge( array_keys( $a ), array_keys( $b ) ) ) as $y ) {
					$x = isset( $a[ $y ] ) ? (float) $a[ $y ] : null;
					$z = isset( $b[ $y ] ) ? (float) $b[ $y ] : null;
					if ( $x !== $z ) {
						$out[] = $t . ' ' . $k . ' ' . (int) $y . ' yr: ' . ( null === $x ? 'none' : db_dr_money( $x ) ) . ' to ' . ( null === $z ? 'none' : db_dr_money( $z ) );
					}
				}
			}
		}
		return $out;
	}

	/**
	 * Whether a checkout has been paid (any of the paid states).
	 *
	 * @param string $status Checkout status.
	 * @return bool
	 */
	function db_dr_paid_status( $status ) {
		return in_array( (string) $status, array( 'paid', 'active', 'paid_issue' ), true );
	}

	/* ------------------------------------------------ SEO, schema, ecommerce tracking */

	/**
	 * Page title and description for each view of the registration page.
	 *
	 * @param string $view '' | cart | checkout | pay | done | domains | domain | invoices | invoice.
	 * @param string $q    Search text (search view).
	 * @return array{title:string,description:string,index:bool}
	 */
	function db_dr_seo_meta( $view, $q = '' ) {
		$brand = ' | Domain Brothers';
		$map   = array(
			'cart'      => 'Your cart',
			'customize' => 'Customize your domain',
			'checkout'  => 'Checkout',
			'pay'       => 'Payment',
			'done'      => 'Order confirmation',
			'domains'   => 'My domains',
			'domain'    => 'Manage domain',
			'invoices'  => 'Invoices',
			'invoice'   => 'Invoice',
			'account'   => 'Account details',
		);
		if ( isset( $map[ $view ] ) ) {
			return array( 'title' => $map[ $view ] . $brand, 'description' => '', 'index' => false );
		}
		$pages = array(
			'extensions' => array( 'Domain Extensions and Prices: .com, .ca, .io and More', 'Every domain extension we sell, with first-year, renewal and transfer prices in US dollars. Find your name on .com, .ca, .io, .co and more.' ),
			'bulk'       => array( 'Bulk Domain Search: Check Up to 50 Names at Once', 'Check up to 50 domain names at once. See which are free to register, which are premium, and add every available name to your cart in one click.' ),
			'namegen'    => array( 'Business Name Generator: Free .com Check', 'Business name generator: describe your business in a few words and get name ideas with free .com domains checked, plus premium names that match.' ),
		);
		if ( isset( $pages[ $view ] ) ) {
			return array( 'title' => $pages[ $view ][0] . $brand, 'description' => $pages[ $view ][1], 'index' => '' === trim( (string) $q ) );
		}
		if ( 'transfer' === $view ) {
			return array(
				'title'       => 'Transfer Your Domain to Us, Including from GoDaddy' . $brand,
				'description' => 'Move your domains to Domain Brothers in a few steps. We check each name first, a transfer adds a year, and your website and email keep working.',
				'index'       => true,
			);
		}
		if ( '' !== trim( (string) $q ) ) {
			// Search results are endless and thin: never indexed.
			return array( 'title' => 'Domain search results' . $brand, 'description' => '', 'index' => false );
		}
		return array(
			'title'       => 'Register a Domain: New and Premium Names' . $brand,
			'description' => 'Register a domain: search new names and premium domains in one place. Clear first-year and renewal prices, secure checkout, brokers if a name is taken.',
			'index'       => true,
		);
	}

	/**
	 * Service schema with the real price range (schema.org AggregateOffer).
	 * Returns null without prices: no offer is ever marked up without one.
	 *
	 * @param array<int,array{tld:string,price:float,years:int,renew:float|null}> $from From db_dr_from_prices().
	 * @param string                                                             $url  Page URL.
	 * @return array<string,mixed>|null
	 */
	function db_dr_service_schema( array $from, $url ) {
		$prices = array();
		foreach ( $from as $f ) {
			if ( 1 === (int) $f['years'] && (float) $f['price'] > 0 ) {
				$prices[] = (float) $f['price'];
			}
		}
		if ( ! $prices ) {
			return null;
		}
		return array(
			'@context'    => 'https://schema.org',
			'@type'       => 'Service',
			'name'        => 'Domain name registration',
			'serviceType' => 'Domain name registration',
			'url'         => (string) $url,
			'provider'    => array( '@type' => 'Organization', 'name' => 'Domain Brothers' ),
			'offers'      => array(
				'@type'         => 'AggregateOffer',
				'priceCurrency' => 'USD',
				'lowPrice'      => number_format( min( $prices ), 2, '.', '' ),
				'highPrice'     => number_format( max( $prices ), 2, '.', '' ),
				'offerCount'    => count( $prices ),
			),
		);
	}

	/**
	 * FAQPage schema from visible questions and answers.
	 *
	 * @param array<int,array{0:string,1:string}> $faq Pairs.
	 * @return array<string,mixed>
	 */
	function db_dr_faq_schema( array $faq ) {
		$items = array();
		foreach ( $faq as $f ) {
			$items[] = array( '@type' => 'Question', 'name' => (string) $f[0], 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => (string) $f[1] ) );
		}
		return array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $items );
	}

	/**
	 * GA4 ecommerce items from cart lines.
	 *
	 * @param array<int,array<string,mixed>> $lines Validated lines (d, y, price, tld).
	 * @return array<int,array<string,mixed>>
	 */
	function db_dr_ga_items( array $lines ) {
		$out = array();
		foreach ( array_values( $lines ) as $i => $l ) {
			$out[] = array(
				'item_id'       => (string) $l['d'],
				'item_name'     => (string) $l['d'],
				'item_category' => isset( $l['k'] ) && 't' === $l['k'] ? 'Domain transfer' : 'Domain registration',
				'item_variant'  => isset( $l['tld'] ) ? (string) $l['tld'] : '',
				'price'         => round( (float) ( $l['price'] ?? 0 ), 2 ),
				'quantity'      => 1,
				'index'         => $i,
			);
		}
		return $out;
	}

	/**
	 * A GA4 ecommerce event as a dataLayer push (the standard two-step form:
	 * clear the previous ecommerce object, then push the event).
	 *
	 * @param string              $event  GA4 event name.
	 * @param array<string,mixed> $ecom   Ecommerce object.
	 * @param string              $once   Key that lets the event fire once per browser ('' = every view).
	 * @return string Script body (no tags).
	 */
	function db_dr_ga_push( $event, array $ecom, $once = '' ) {
		$flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES;
		$push  = 'var L=window.dataLayer=window.dataLayer||[];L.push({ecommerce:null});L.push(' . json_encode( array( 'event' => (string) $event, 'ecommerce' => $ecom ), $flags ) . ');';
		if ( '' !== $once ) {
			$k    = json_encode( 'dbdr_ev_' . preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $once ), $flags );
			$push = 'try{if(localStorage.getItem(' . $k . ')){return;}localStorage.setItem(' . $k . ',"1");}catch(e){}' . $push;
		}
		return '(function(){' . $push . '})();';
	}

	/**
	 * Home page title and description for what is on sale (premium is always on).
	 *
	 * @param array{register:bool} $sc Scope.
	 * @return array{title:string,description:string}
	 */
	function db_dr_home_seo( array $sc ) {
		if ( ! empty( $sc['register'] ) ) {
			return array(
				'title'       => 'Domain Names and Premium Domains for Sale | Domain Brothers',
				'description' => 'Register a new domain name or buy a premium domain with a payment plan. One search for both, clear first-year and renewal prices, brokers when a name is taken.',
			);
		}
		return array( 'title' => '', 'description' => '' );
	}

	/* ------------------------------------------------ Sales e-mails: expired names, digest, search follow-up, sellers */

	/**
	 * Which "your name has expired" note is due (1, 2 or 3), or 0.
	 * Notes go out 1, 7 and 20 days after the expiry date and stop after 30 days.
	 *
	 * @param int $expired Expiry time.
	 * @param int $sent    Notes already sent for this expiry.
	 * @param int $now     Current time.
	 * @return int
	 */
	function db_dr_expired_stage( $expired, $sent, $now ) {
		$age = (int) $now - (int) $expired;
		if ( (int) $expired <= 0 || $age < 86400 || $age > 30 * 86400 ) {
			return 0;
		}
		$passed = 0;
		foreach ( array( 1, 7, 20 ) as $d ) {
			if ( $age >= $d * 86400 ) {
				$passed++;
			}
		}
		return $passed > (int) $sent ? $passed : 0;
	}

	/**
	 * Subject and text for an expired-name note. No promise about prices or
	 * deadlines: those differ per extension and are set by the registry.
	 *
	 * @param int    $stage  1 to 3.
	 * @param string $name   Domain.
	 * @param string $date   Expiry date for display.
	 * @param string $status WHMCS status ('Expired', 'Grace', 'Redemption').
	 * @return array{0:string,1:string}
	 */
	function db_dr_expired_copy( $stage, $name, $date, $status = 'Expired' ) {
		$name = (string) $name;
		if ( 'redemption' === strtolower( (string) $status ) ) {
			return array(
				$name . ' can still be restored',
				$name . ' expired on ' . $date . ' and is now in the registry\'s redemption period. It can still be restored, but the registry adds a restore fee on top of the renewal. Reply to this e-mail and we will tell you the exact cost before you decide.',
			);
		}
		$lead = $name . ' expired on ' . $date . ', so the website and e-mail on it have stopped working. You can still renew it and keep the name.';
		switch ( (int) $stage ) {
			case 1:
				return array( $name . ' has expired: renew it to bring it back', $lead );
			case 2:
				return array( $name . ' is still waiting for you', $lead . ' The sooner the better: after the renewal window the registry adds a restore fee, and later it releases the name to the public.' );
			default:
				return array( 'Last note about ' . $name, $lead . ' This is our last note about it. If the name is released, anyone can register it and we cannot get it back for you.' );
		}
	}

	/**
	 * Names that expire within the coming days, soonest first.
	 *
	 * @param array<int,array<string,mixed>> $rows Rows with domain, exp (time), autorenew, status.
	 * @param int                            $now  Current time.
	 * @param int                            $days Window.
	 * @return array<int,array{domain:string,exp:int,autorenew:bool}>
	 */
	function db_dr_expiring_soon( array $rows, $now, $days = 90 ) {
		$out = array();
		foreach ( $rows as $r ) {
			$exp = isset( $r['exp'] ) ? (int) $r['exp'] : 0;
			if ( ! is_array( $r ) || empty( $r['domain'] ) || 'Active' !== ( $r['status'] ?? '' ) || $exp < (int) $now || $exp > (int) $now + (int) $days * 86400 ) {
				continue;
			}
			$out[] = array( 'domain' => (string) $r['domain'], 'exp' => $exp, 'autorenew' => ! empty( $r['autorenew'] ) );
		}
		usort(
			$out,
			function ( $a, $b ) {
				return $a['exp'] === $b['exp'] ? strcmp( $a['domain'], $b['domain'] ) : $a['exp'] - $b['exp'];
			}
		);
		return $out;
	}

	/**
	 * Subject and text of the monthly "expiring soon" list. Empty for fewer than
	 * two names: one name already gets its own reminders.
	 *
	 * @param array<int,array{domain:string,exp:int,autorenew:bool}> $soon From db_dr_expiring_soon().
	 * @param string                                                  $url  My domains.
	 * @return array{0:string,1:string}
	 */
	function db_dr_expiring_digest( array $soon, $url ) {
		if ( count( $soon ) < 2 ) {
			return array( '', '' );
		}
		$manual = 0;
		$lines  = array();
		foreach ( array_slice( $soon, 0, 25 ) as $s ) {
			$manual += $s['autorenew'] ? 0 : 1;
			$lines[] = '- ' . $s['domain'] . ': ' . gmdate( 'j F Y', $s['exp'] ) . ( $s['autorenew'] ? ' (renews automatically)' : ' (auto-renew is off)' );
		}
		$more = count( $soon ) > 25 ? "\n- and " . ( count( $soon ) - 25 ) . ' more in My domains' : '';
		$body = count( $soon ) . " of your domain names expire in the next 90 days:\n\n" . implode( "\n", $lines ) . $more
			. "\n\n" . ( $manual ? $manual . ' of them will not renew by ' . ( 1 === $manual ? 'itself' : 'themselves' ) . '. Renew or turn auto-renew on:' : 'They all renew automatically. Check the details any time:' )
			. "\n" . $url;
		return array( count( $soon ) . ' of your domains expire in the next 90 days', $body );
	}

	/**
	 * Whether a remembered search is due for its one follow-up: a day after the
	 * search, not after three days, and at most one follow-up in 14 days.
	 *
	 * @param int $searched  Time of the search.
	 * @param int $last_sent Time of the last follow-up to this customer (0 for none).
	 * @param int $now       Current time.
	 * @return bool
	 */
	function db_dr_search_followup_due( $searched, $last_sent, $now ) {
		$age = (int) $now - (int) $searched;
		return (int) $searched > (int) $last_sent && $age >= 86400 && $age <= 3 * 86400 && ( ! $last_sent || (int) $now - (int) $last_sent >= 14 * 86400 );
	}

	/**
	 * First name in a search result that can be registered ('' for none).
	 *
	 * @param array<string,mixed> $result Search result (results rows with domain, status).
	 * @return string
	 */
	function db_dr_search_first_free( array $result ) {
		foreach ( (array) ( $result['results'] ?? array() ) as $r ) {
			if ( is_array( $r ) && 'available' === ( $r['status'] ?? '' ) && ! empty( $r['domain'] ) && empty( $r['premium'] ) ) {
				return strtolower( (string) $r['domain'] );
			}
		}
		return '';
	}

	/**
	 * Subject and text of the one-time note to sellers about holding their names with us.
	 *
	 * @param int    $count    Verified names the seller lists with us.
	 * @param string $transfer Transfer page.
	 * @param string $register Search page.
	 * @return array{0:string,1:string}
	 */
	function db_dr_seller_offer_copy( $count, $transfer, $register ) {
		$count = max( 1, (int) $count );
		return array(
			'Keep the names you sell with us in one place',
			'You list ' . $count . ' domain name' . ( 1 === $count ? '' : 's' ) . " for sale with Domain Brothers. You can now hold them here as well: register, renew and transfer names in the same account you sell from.\n\n"
				. "- One account for selling, renewals and DNS\n- Renewal reminders before a listed name expires\n- A faster handover to the buyer when a name sells, because the name is already here\n\n"
				. "Transfer names in (most transfers add a year to the name):\n" . $transfer . "\n\nRegister a new name:\n" . $register
				. "\n\nNothing changes for your listings if you leave your names where they are.",
		);
	}

	/* ------------------------------------------------ Search box: suggestions while typing */

	/**
	 * Names to suggest while a visitor types in a domain search box. These are
	 * things to search for, not claims that a name is free: nothing is checked
	 * with the registry per keystroke.
	 *
	 * "acme"      acme.com, acme.net ... in the order of the extensions given
	 * "acme.c"    extensions that start with ".c" first
	 * "acme shop" words are joined (acmeshop.com)
	 *
	 * @param string   $typed What is in the box.
	 * @param string[] $tlds  Extensions to offer, most wanted first (".com").
	 * @param int      $max   Most names to return.
	 * @return array{sld:string,names:string[]}
	 */
	function db_dr_typeahead( $typed, array $tlds, $max = 6 ) {
		$out = array( 'sld' => '', 'names' => array() );
		$raw = strtolower( trim( (string) $typed ) );
		$raw = preg_replace( '#^[a-z]+://#', '', $raw );
		$raw = preg_replace( '#^www\.#', '', (string) $raw );
		$raw = preg_replace( '#[/?\#].*$#', '', (string) $raw );
		$dot = strpos( (string) $raw, '.' );
		$ext = false === $dot ? '' : (string) preg_replace( '/[^a-z0-9.\-]/', '', substr( (string) $raw, $dot ) );
		$sld = false === $dot ? (string) $raw : substr( (string) $raw, 0, $dot );
		$sld = trim( (string) preg_replace( '/[^a-z0-9\-]/', '', (string) preg_replace( '/\s+/', '', $sld ) ), '-' );
		if ( strlen( $sld ) < 2 || strlen( $sld ) > 63 ) {
			return $out;
		}
		$out['sld'] = $sld;
		$clean      = array();
		foreach ( $tlds as $t ) {
			$t = '.' . ltrim( strtolower( trim( (string) $t ) ), '.' );
			if ( preg_match( '/^(\.[a-z0-9\-]{2,63}){1,2}$/', $t ) && ! in_array( $t, $clean, true ) ) {
				$clean[] = $t;
			}
		}
		$first = array();
		$rest  = array();
		foreach ( $clean as $t ) {
			if ( '' !== $ext && '.' !== $ext && 0 === strpos( $t, $ext ) ) {
				$first[] = $t;
			} else {
				$rest[] = $t;
			}
		}
		// A full extension we do not list is still what the visitor asked for.
		if ( preg_match( '/^(\.[a-z0-9\-]{2,63}){1,2}$/', $ext ) && ! in_array( $ext, $clean, true ) ) {
			array_unshift( $first, $ext );
		}
		foreach ( array_merge( $first, $rest ) as $t ) {
			$out['names'][] = $sld . $t;
		}
		$out['names'] = array_slice( $out['names'], 0, max( 1, (int) $max ) );
		return $out;
	}

	/* ------------------------------------------------ My domains: portfolio summary */

	/**
	 * Counts and per-name expiry facts for the My domains list.
	 *
	 * @param array<int,array<string,mixed>> $list Names from db_dr_domains().
	 * @param int                            $now  Current time.
	 * @return array{total:int,soon:int,off:int,expired:int,rows:array<int,array{days:int|null,soon:bool,off:bool}>}
	 */
	function db_dr_portfolio( array $list, $now ) {
		$out = array( 'total' => 0, 'soon' => 0, 'off' => 0, 'expired' => 0, 'rows' => array() );
		foreach ( $list as $i => $d ) {
			$exp  = isset( $d['expirydate'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $d['expirydate'] ) && '0000-00-00' !== $d['expirydate'] ? strtotime( $d['expirydate'] . ' 00:00:00 UTC' ) : false;
			$days = $exp ? (int) floor( ( $exp - (int) $now ) / 86400 ) : null;
			$st   = (string) ( $d['status'] ?? '' );
			$act  = 'Active' === $st;
			$soon = $act && null !== $days && $days >= 0 && $days <= 30;
			$off  = $act && empty( $d['autorenew'] );
			$out['total']++;
			$out['soon']    += $soon ? 1 : 0;
			$out['off']     += $off ? 1 : 0;
			$out['expired'] += in_array( $st, array( 'Expired', 'Grace', 'Redemption' ), true ) ? 1 : 0;
			$out['rows'][ $i ] = array( 'days' => $days, 'soon' => $soon, 'off' => $off );
		}
		return $out;
	}

	/**
	 * "in 23 days", "today", "3 days ago", or ''.
	 *
	 * @param int|null $days Days until expiry.
	 * @return string
	 */
	function db_dr_days_label( $days ) {
		if ( null === $days ) {
			return '';
		}
		if ( 0 === $days ) {
			return 'today';
		}
		$n = abs( (int) $days );
		return $days > 0 ? 'in ' . $n . ' day' . ( 1 === $n ? '' : 's' ) : $n . ' day' . ( 1 === $n ? '' : 's' ) . ' ago';
	}

	/* ------------------------------------------------ Page heading per view */

	/**
	 * The heading (H1) for a view of the registration page. '' keeps the page's own
	 * title ("Register a domain").
	 *
	 * @param string $view View key.
	 * @param string $q    Search, if any.
	 * @return string Plain text.
	 */
	function db_dr_view_heading( $view, $q = '' ) {
		$map = array(
			'cart'       => 'Your cart',
			'customize'  => 'Customize your domain',
			'checkout'   => 'Checkout',
			'pay'        => 'Payment',
			'done'       => 'Order complete',
			'domains'    => 'My domains',
			'domain'     => 'Manage domain',
			'invoices'   => 'Invoices',
			'invoice'    => 'Invoice',
			'account'    => 'Account details',
			'transfer'   => 'Transfer your domain',
			'extensions' => 'Domain extensions and prices',
			'bulk'       => 'Bulk domain search',
			'namegen'    => 'Business name generator',
		);
		if ( isset( $map[ $view ] ) ) {
			return $map[ $view ];
		}
		$q = trim( preg_replace( '/\s+/', ' ', (string) $q ) );
		if ( '' !== $q ) {
			return 'Results for ' . mb_substr( $q, 0, 60 );
		}
		return '';
	}
}
