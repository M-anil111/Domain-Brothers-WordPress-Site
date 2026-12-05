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
	 * The 24 WHMCS API commands the API role allows. Anything else is refused
	 * before a request is made, so a coding mistake can never reach WHMCS.
	 *
	 * @return string[]
	 */
	function db_dr_allowed_commands() {
		return array(
			'GetCurrencies', 'GetTLDPricing', 'DomainWhois',
			'AddClient', 'AddContact', 'GetClients', 'GetClientsDetails', 'UpdateClient',
			'AddOrder', 'GetOrders', 'GetClientsDomains',
			'DomainGetNameservers', 'DomainUpdateNameservers',
			'DomainGetWhoisInfo', 'DomainUpdateWhoisInfo',
			'DomainGetLockingStatus', 'DomainUpdateLockingStatus',
			'DomainRequestEPP', 'UpdateClientDomain',
			'GetInvoices', 'GetInvoice', 'GetTransactions', 'AddInvoicePayment',
			'AddUser',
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
			'AddClient', 'AddOrder', 'AddInvoicePayment', 'UpdateClient', 'UpdateClientDomain',
			'DomainUpdateNameservers', 'DomainUpdateWhoisInfo', 'DomainUpdateLockingStatus',
			'DomainRequestEPP', 'AddContact', 'AddUser',
		);
	}

	/**
	 * Commands the guide forbids. Registration happens inside WHMCS when an
	 * invoice is marked paid; we never register, renew, transfer or cancel directly.
	 *
	 * @return string[]
	 */
	function db_dr_forbidden_commands() {
		return array( 'AcceptOrder', 'DomainRegister', 'DomainRenew', 'DomainTransfer', 'CancelOrder', 'DeleteClient' );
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
			return $action . ' is never sent: WHMCS registers, renews and transfers by itself when an invoice is paid.';
		}
		if ( ! in_array( $action, db_dr_allowed_commands(), true ) ) {
			return $action . ' is not one of the 24 commands the API role allows.';
		}
		// While selling is off, only reads and the one-time owner user set-up may run.
		if ( ! $enabled && 'AddUser' !== $action && in_array( $action, db_dr_never_retry_commands(), true ) ) {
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
		unset( $params['password2'], $params['password'] );
		ksort( $params );
		return 'db_dr_w_' . substr( hash( 'sha256', $action . '|' . json_encode( $params ) ), 0, 32 );
	}
}
