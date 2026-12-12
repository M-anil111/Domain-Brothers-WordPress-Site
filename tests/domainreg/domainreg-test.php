<?php
/**
 * Offline tests for the domain registration rules. Run: php tests/domainreg/domainreg-test.php
 */
define( 'DB_DR_TESTING', 1 );
require __DIR__ . '/../../db-custom-blocks/db-domainreg-lib.php';
$pass = 0; $fail = 0;
if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		private $c; private $m;
		public function __construct( $c = '', $m = '' ) { $this->c = $c; $this->m = $m; }
		public function get_error_message() { return $this->m; }
		public function get_error_code() { return $this->c; }
	}
}
if ( ! function_exists( 'is_wp_error' ) ) {
	function is_wp_error( $t ) { return $t instanceof WP_Error; }
}
function check( $n, $ok ) { global $pass, $fail; if ( $ok ) { $pass++; echo "PASS $n\n"; } else { $fail++; echo "FAIL $n\n"; } }

// Command lists from the build guide.
check( 'exactly 31 allowed commands (25 + six ticket commands)', 31 === count( db_dr_allowed_commands() ) && 31 === count( array_unique( db_dr_allowed_commands() ) ) );
check( 'never-retry commands are all allowed commands', ! array_diff( db_dr_never_retry_commands(), db_dr_allowed_commands() ) );
check( 'no forbidden command is allowed', ! array_intersect( db_dr_forbidden_commands(), db_dr_allowed_commands() ) );
check( 'payments and orders are never retried', ! db_dr_may_retry( 'AddInvoicePayment' ) && ! db_dr_may_retry( 'AddOrder' ) && ! db_dr_may_retry( 'AddClient' ) && ! db_dr_may_retry( 'DomainRequestEPP' ) );
check( 'reads may be retried', db_dr_may_retry( 'GetCurrencies' ) && db_dr_may_retry( 'DomainWhois' ) && db_dr_may_retry( 'GetInvoice' ) );

// Policy.
foreach ( array( 'DomainRegister', 'DomainRenew', 'DomainTransfer', 'CancelOrder', 'DeleteClient' ) as $c ) {
	check( "$c is refused even when on", '' !== db_dr_command_policy( $c, true ) );
}
check( 'unknown command is refused', '' !== db_dr_command_policy( 'ModuleCreate', true ) );
check( 'command names are case-sensitive', '' !== db_dr_command_policy( 'getcurrencies', true ) );
check( 'reads run while switched off', '' === db_dr_command_policy( 'GetCurrencies', false ) && '' === db_dr_command_policy( 'DomainWhois', false ) );
check( 'writes are refused while switched off', '' !== db_dr_command_policy( 'AddOrder', false ) && '' !== db_dr_command_policy( 'AddClient', false ) && '' !== db_dr_command_policy( 'DomainRequestEPP', false ) );
check( 'a payment already taken can still be recorded while off', '' === db_dr_command_policy( 'AddInvoicePayment', false ) );
check( 'one-time AddUser runs while switched off', '' === db_dr_command_policy( 'AddUser', false ) );
check( 'writes run when on', '' === db_dr_command_policy( 'AddOrder', true ) );

// Redaction.
$r = db_dr_redact( array( 'identifier' => 'ID123456', 'Secret' => 'S3cr3t!!', 'action' => 'AddClient', 'email' => 'a@b.co', 'contacts' => array( 'registrant' => array( 'Phonenumber' => '+1.555', 'country' => 'CA' ) ), 'eppcode' => '', 'domain' => 'x.com' ) );
check( 'credentials redacted', '[redacted]' === $r['identifier'] && '[redacted]' === $r['Secret'] );
check( 'personal data redacted, nested and any case', '[redacted]' === $r['email'] && '[redacted]' === $r['contacts']['registrant']['Phonenumber'] );
check( 'non-sensitive fields kept', 'AddClient' === $r['action'] && 'CA' === $r['contacts']['registrant']['country'] && 'x.com' === $r['domain'] );
check( 'empty sensitive field stays empty', '' === $r['eppcode'] );
$t = db_dr_scrub_text( 'Authentication Failed for ABCDEF123 user jay@example.com', array( 'ABCDEF123', 'abc' ) );
check( 'secrets and e-mails removed from messages', false === strpos( $t, 'ABCDEF123' ) && false === strpos( $t, 'example.com' ) && false !== strpos( $t, '[redacted]' ) );
check( 'short values are not used for scrubbing (avoid mangling text)', false !== strpos( db_dr_scrub_text( 'abc failed', array( 'abc' ) ), 'abc' ) );

// API address.
check( 'site root gets /includes/api.php', array( 'https://manage.example.com/includes/api.php', '' ) === db_dr_normalise_api_url( 'https://Manage.Example.com/' ) );
check( 'full api.php path kept', array( 'https://manage.example.com/includes/api.php', '' ) === db_dr_normalise_api_url( 'https://manage.example.com/includes/api.php' ) );
check( 'subfolder install', array( 'https://example.com/billing/includes/api.php', '' ) === db_dr_normalise_api_url( 'https://example.com/billing' ) );
check( 'http refused', '' !== db_dr_normalise_api_url( 'http://manage.example.com' )[1] );
check( 'credentials in URL refused', '' !== db_dr_normalise_api_url( 'https://u:p@manage.example.com' )[1] );
check( 'query string refused', '' !== db_dr_normalise_api_url( 'https://manage.example.com/includes/api.php?x=1' )[1] );
check( 'IP address refused', '' !== db_dr_normalise_api_url( 'https://10.0.0.1/' )[1] );
check( 'other php file refused', '' !== db_dr_normalise_api_url( 'https://manage.example.com/index.php' )[1] );
check( 'blank stays blank', array( '', '' ) === db_dr_normalise_api_url( '  ' ) );

// Name servers and extensions.
check( 'name servers parsed', array( array( 'ns1.example.com', 'ns2.example.com' ), '' ) === db_dr_parse_nameservers( "NS1.example.com.\nns2.example.com, ns1.example.com" ) );
check( 'one name server refused', '' !== db_dr_parse_nameservers( 'ns1.example.com' )[1] );
check( 'six name servers refused', '' !== db_dr_parse_nameservers( 'a.ex.com b.ex.com c.ex.com d.ex.com e.ex.com f.ex.com' )[1] );
check( 'bad name server refused', '' !== db_dr_parse_nameservers( 'ns1.example.com bad_host' )[1] );
check( 'empty list allowed', array( array(), '' ) === db_dr_parse_nameservers( '' ) );
check( 'extensions normalised', array( array( '.com', '.co.uk', '.ca' ), '' ) === db_dr_parse_tlds( 'COM, .co.uk ca .com' ) );
check( 'bad extension refused', '' !== db_dr_parse_tlds( '.com .c_m' )[1] );

// Settings.
$good = array(
	'env' => 'staging', 'staging_url' => 'https://staging.example.com', 'client_group_id' => '4', 'owner_user_id' => '12',
	'currency_id' => '2', 'payment_method' => 'mailin', 'notice_email' => 'notices@example.com',
	'nameservers' => "ns1.example.com\nns2.example.com", 'tlds' => 'com ca io', 'promoted_tlds' => 'com',
	'invoice_name' => 'Example Co', 'invoice_address' => "1 Main St\nToronto", 'enabled' => '1',
);
list( $s, $e ) = db_dr_validate_settings( $good, array() );
check( 'complete settings validate and switch on', ! $e && true === $s['enabled'] && 4 === $s['client_group_id'] && 'https://staging.example.com/includes/api.php' === $s['staging_url'] );
check( 'address keeps line breaks', "1 Main St\nToronto" === $s['invoice_address'] );
$bad = $good; $bad['currency_id'] = '';
list( $s, $e ) = db_dr_validate_settings( $bad, array() );
check( 'switch stays off when a launch item is missing', false === $s['enabled'] && 1 === count( $e ) && false !== strpos( $e[0], 'USD currency ID' ) );
$bad = $good; $bad['client_group_id'] = '4x'; $bad['enabled'] = '';
list( $s, $e ) = db_dr_validate_settings( $bad, array( 'client_group_id' => 7 ) );
check( 'bad number keeps the saved value', 7 === $s['client_group_id'] && 1 === count( $e ) );
$bad = $good; $bad['promoted_tlds'] = 'com ai'; $bad['enabled'] = '';
list( $s, $e ) = db_dr_validate_settings( $bad, array() );
check( 'promoted extension must be sold', array( '.com' ) === $s['promoted_tlds'] && 1 === count( $e ) );
list( $s, $e ) = db_dr_validate_settings( array( 'env' => 'production', 'payment_method' => 'Mail In' ), array() );
check( 'unknown environment falls back to staging', 'staging' === $s['env'] );
check( 'payment method must be a system name', 1 === count( $e ) && 'mailin' === $s['payment_method'] );
list( $s, ) = db_dr_validate_settings( array( 'invoice_name' => "Bad\x07Name   Inc" ), array() );
check( 'control characters stripped, spaces collapsed', 'BadName Inc' === $s['invoice_name'] );
check( 'missing list names the environment', in_array( 'Live API identifier and secret', db_dr_missing_for_launch( array( 'env' => 'live' ), false ), true ) );

// Requests and responses.
$b = db_dr_build_request( 'ID', 'SEC', 'GetClients', array( 'identifier' => 'evil', 'action' => 'DomainRegister', 'responsetype' => 'xml', 'search' => 'x' ) );
check( 'parameters cannot replace credentials or the command', 'ID' === $b['identifier'] && 'SEC' === $b['secret'] && 'GetClients' === $b['action'] && 'json' === $b['responsetype'] && 'x' === $b['search'] );
$p = db_dr_parse_response( 200, '{"result":"success","totalresults":1,"currencies":{"currency":[{"id":2,"code":"usd","prefix":"$"},{"id":1,"code":"INR","prefix":""}]}}' );
check( 'success parsed', $p['ok'] && array( 1 => 'INR', 2 => 'USD ($)' ) === db_dr_currencies( $p['data'] ) );
$p = db_dr_parse_response( 200, '{"result":"error","message":"Invalid IP 193.0.2.1"}' );
check( 'IP refusal recognised with a hint', ! $p['ok'] && 'ip' === $p['kind'] && false !== strpos( $p['error'], 'allow-list' ) );
$p = db_dr_parse_response( 200, '{"result":"error","message":"Authentication Failed"}' );
check( 'bad credentials recognised', 'auth' === $p['kind'] );
$p = db_dr_parse_response( 200, '{"result":"error","message":"Domain already exists"}' );
check( 'ordinary API error', 'api' === $p['kind'] && 'Domain already exists' === $p['error'] );
check( 'HTML page is a format error', 'format' === db_dr_parse_response( 200, '<html>' )['kind'] );
check( '5xx without JSON is an HTTP error', 'http' === db_dr_parse_response( 502, 'Bad gateway' )['kind'] );
check( '403 without JSON points at the allow-list', 'ip' === db_dr_parse_response( 403, 'Forbidden' )['kind'] );
check( 'currencies tolerate odd shapes', array() === db_dr_currencies( array( 'currencies' => 'none' ) ) );

// Duplicate-write lock.
check( 'lock key ignores parameter order', db_dr_write_lock_key( 'AddOrder', array( 'a' => 1, 'b' => 2 ) ) === db_dr_write_lock_key( 'AddOrder', array( 'b' => 2, 'a' => 1 ) ) );
check( 'lock key ignores generated passwords', db_dr_write_lock_key( 'AddUser', array( 'email' => 'x', 'password2' => 'r1' ) ) === db_dr_write_lock_key( 'AddUser', array( 'email' => 'x', 'password2' => 'r2' ) ) );
check( 'different details give different keys', db_dr_write_lock_key( 'AddOrder', array( 'domain' => 'a.com' ) ) !== db_dr_write_lock_key( 'AddOrder', array( 'domain' => 'b.com' ) ) );

// ---- Stage 2: customer accounts.
check( 'phone formatted for WHMCS', '+1.4165550100' === db_dr_format_phone( '+1', '(416) 555-0100' ) && '+44.2071234567' === db_dr_format_phone( '44', '20 7123 4567' ) );
check( 'bad phone refused', '' === db_dr_format_phone( '0', '4165550100' ) && '' === db_dr_format_phone( '1', '12' ) && '' === db_dr_format_phone( '1234', '5550100' ) );
$in = array( 'firstname' => ' Ada ', 'lastname' => 'Lovelace', 'email' => 'Ada@Example.COM', 'address1' => '1 Main  St', 'city' => 'Toronto', 'state' => 'ON', 'postcode' => 'm5v 2t6', 'country' => 'ca', 'phone_cc' => '1', 'phone' => '416 555 0100', 'status' => 'Closed', 'groupid' => 9, 'credit' => 500 );
list( $f, $e ) = db_dr_client_fields( $in );
check( 'contact details cleaned', ! $e && 'Ada' === $f['firstname'] && 'ada@example.com' === $f['email'] && 'M5V 2T6' === $f['postcode'] && 'CA' === $f['country'] && '1 Main St' === $f['address1'] && '+1.4165550100' === $f['phonenumber'] );
check( 'status, group and credit never come from input', ! isset( $f['status'] ) && ! isset( $f['groupid'] ) && ! isset( $f['credit'] ) );
list( , $e ) = db_dr_client_fields( array( 'email' => 'x' ) );
check( 'missing fields listed by field', isset( $e['firstname'], $e['email'], $e['country'], $e['phone'], $e['city'] ) );
list( , $e ) = db_dr_client_fields( array_merge( $in, array( 'city' => '<script>' ) ) );
check( 'angle brackets refused', isset( $e['form'] ) );
check( 'notice address uses plus-addressing', 'whmcs-notices+1042@example.com' === db_dr_notice_address( 'whmcs-notices@example.com', 1042 ) && 'n+7@example.com' === db_dr_notice_address( 'n+old@example.com', 7 ) );
$st = array( 'owner_user_id' => 12, 'client_group_id' => 4, 'currency_id' => 2 );
$ac = db_dr_add_client_params( $f, $st, '203.0.113.9' );
check( 'AddClient: owned by our user, in our group, USD, no welcome e-mail', 12 === $ac['owner_user_id'] && 4 === $ac['groupid'] && 2 === $ac['currency'] && 1 === $ac['noemail'] && '203.0.113.9' === $ac['clientip'] );
check( 'AddClient: empty tax ID not sent', ! isset( $ac['tax_id'] ) );
$ct = db_dr_notice_contact_params( 1042, 'whmcs-notices@example.com' );
check( 'notice contact gets domain e-mails only', 1 === $ct['email_preferences[domain]'] && 0 === $ct['email_preferences[invoice]'] && 0 === $ct['email_preferences[general]'] && 'whmcs-notices+1042@example.com' === $ct['email'] );
$off = db_dr_emails_off_params( 1042 );
check( 'every customer e-mail switched off', 7 === count( $off ) && 0 === array_sum( array_slice( $off, 1 ) ) );
check( 'steps: lookup first', 'lookup' === db_dr_client_next_step( null ) && 'lookup' === db_dr_client_next_step( array( 'client_id' => 0, 'looked_up' => 0 ) ) );
check( 'steps: add only after a lookup', 'add' === db_dr_client_next_step( array( 'client_id' => 0, 'looked_up' => 1 ) ) );
check( 'steps: contact before e-mails off', 'contact' === db_dr_client_next_step( array( 'client_id' => 5, 'contact_id' => 0 ) ) && 'emails_off' === db_dr_client_next_step( array( 'client_id' => 5, 'contact_id' => 6, 'emails_off' => 0 ) ) );
check( 'steps: done and clash', 'done' === db_dr_client_next_step( array( 'client_id' => 5, 'contact_id' => 6, 'emails_off' => 1 ) ) && 'clash' === db_dr_client_next_step( array( 'status' => 'clash', 'client_id' => 0 ) ) );
$gc = array( 'clients' => array( 'client' => array( array( 'id' => '9', 'email' => 'ada@example.com.au', 'groupid' => '4' ), array( 'id' => '10', 'email' => 'ADA@example.com', 'groupid' => '4' ) ) ) );
check( 'lookup matches the exact e-mail in our group', array( 'ours', 10 ) === db_dr_match_client( $gc, 'ada@example.com', 4 ) );
check( 'same e-mail outside our group is a clash', array( 'clash', 10 ) === db_dr_match_client( $gc, 'ada@example.com', 7 ) );
check( 'partial matches ignored', array( 'none', 0 ) === db_dr_match_client( $gc, 'da@example.com', 4 ) && array( 'none', 0 ) === db_dr_match_client( array(), 'a@b.co', 4 ) );
check( 'credential errors shown as our own text', 'WHMCS_AUTH' === db_dr_customer_error( 'ip', 'Invalid IP 1.2.3.4' )[0] && false === stripos( db_dr_customer_error( 'auth', 'x' )[1], 'whmcs' ) );
check( 'timeouts are "busy"', 'WHMCS_UNAVAILABLE' === db_dr_customer_error( 'network', 'cURL error 28' )[0] );
check( 'phone error mapped to a field message', false !== strpos( db_dr_customer_error( 'api', 'Invalid phone number' )[1], 'phone' ) );
check( 'other domain errors are registrar errors', 'REGISTRAR_ERROR' === db_dr_customer_error( 'api', 'Hostitsmart module said no', true )[0] );
check( 'customer text never echoes the raw message', false === strpos( db_dr_customer_error( 'api', 'Hostitsmart module said no', true )[1], 'Hostitsmart' ) );

// ---- Stage 3: search and pricing.
$sold = array( '.com', '.net', '.io', '.ca', '.co.uk' ); $prom = array( '.com', '.ca' );
$p = db_dr_parse_search( 'https://www.MyBrand.io/path?x', $sold, $prom );
check( 'search normalised, typed extension first', 'mybrand' === $p['sld'] && array( '.io', '.com', '.ca', '.net', '.co.uk' ) === $p['tlds'] && '.io' === $p['typed'] && '' === $p['error'] );
$p = db_dr_parse_search( 'my brand', $sold, $prom );
check( 'no extension: promoted first, spaces removed', 'mybrand' === $p['sld'] && array( '.com', '.ca', '.net', '.io', '.co.uk' ) === $p['tlds'] );
$p = db_dr_parse_search( 'shop.co.uk', $sold, $prom );
check( 'two-part extension recognised', 'shop' === $p['sld'] && '.co.uk' === $p['tlds'][0] );
$p = db_dr_parse_search( 'brand.xyz', $sold, $prom );
check( 'unsold extension: notice plus alternatives', 'brand' === $p['sld'] && '' !== $p['error'] && '.com' === $p['tlds'][0] );
check( 'bad names refused', '' === db_dr_parse_search( '-bad', $sold, $prom )['sld'] && '' === db_dr_parse_search( 'a_b', $sold, $prom )['sld'] && '' === db_dr_parse_search( '', $sold, $prom )['sld'] );
check( 'hyphens in places 3-4 refused unless punycode', '' === db_dr_parse_search( 'ab--cd', $sold, $prom )['sld'] && 'xn--bcher-kva' === db_dr_parse_search( 'xn--bcher-kva', $sold, $prom )['sld'] );
check( 'non-Latin input explained', '' !== db_dr_parse_search( 'bücher', $sold, $prom )['error'] );
check( 'at most 8 extensions', 8 === count( db_dr_parse_search( 'x', array( '.a1', '.a2', '.a3', '.a4', '.a5', '.a6', '.a7', '.a8', '.a9', '.b1' ), array() )['tlds'] ) );
$pr = db_dr_pricing( array( 'pricing' => array( 'com' => array( 'register' => array( '1' => '12.99', '2' => '25.98', '3' => '-1.00' ), 'renew' => array( '1' => '14.99' ), 'transfer' => array( '1' => '12.99' ), 'addons' => array( 'dns' => true, 'idprotect' => false ) ), 'xyz' => array( 'register' => array( '1' => '-1' ) ), 'bad tld' => array() ) ) );
check( 'pricing parsed, unpriced years dropped', array( 1 => 12.99, 2 => 25.98 ) === $pr['.com']['register'] && 14.99 === $pr['.com']['renew'][1] );
check( 'extension with no register price is not sellable', ! isset( $pr['.xyz'] ) && ! isset( $pr['.bad tld'] ) );
check( 'addons read', true === $pr['.com']['addons']['dns'] && false === $pr['.com']['addons']['idprotect'] );
check( 'whois statuses', 'available' === db_dr_whois_status( array( 'status' => 'available' ) ) && 'unavailable' === db_dr_whois_status( array( 'status' => 'unavailable' ) ) && 'unknown' === db_dr_whois_status( array( 'result' => 'error' ) ) );
$row = db_dr_result_row( 'mybrand.com', 'available', $pr['.com'] );
check( 'result row: price, years, renewal; no WHOIS text', 12.99 === $row['price'] && array( 1, 2 ) === $row['years'] && 14.99 === $row['renew'] && ! isset( $row['whois'] ) );
check( 'available without a price is not offered', 'unknown' === db_dr_result_row( 'x.com', 'available', array() )['status'] );
check( 'suggestions', array( 'getacme', 'acmehq', 'tryacme', 'acmeapp' ) === db_dr_suggestions( 'acme' ) );
check( 'money format', '$1,299.00' === db_dr_money( 1299 ) );

// ---- Stage 4: cart and checkout.
$k = 'test-key';
$c = db_dr_cart_encode( array( array( 'd' => 'acme.com', 'y' => 2, 'p' => 1 ) ), $k );
check( 'cart round-trips', array( array( 'd' => 'acme.com', 'y' => 2, 'p' => 1 ) ) === db_dr_cart_decode( $c, $k ) );
check( 'tampered cart is empty', array() === db_dr_cart_decode( substr( $c, 0, -1 ) . ( 'a' === substr( $c, -1 ) ? 'b' : 'a' ), $k ) && array() === db_dr_cart_decode( $c, 'other-key' ) );
check( 'garbage cart is empty', array() === db_dr_cart_decode( 'x.y', $k ) && array() === db_dr_cart_decode( str_repeat( 'a', 5000 ), $k ) );
$evil = db_dr_cart_encode( array( array( 'd' => '<script>.com', 'y' => 99 ), array( 'd' => 'ok.io', 'y' => 99 ) ), $k );
check( 'bad names dropped, years clamped', array( array( 'd' => 'ok.io', 'y' => 10, 'p' => 0 ) ) === db_dr_cart_decode( $evil, $k ) );
list( $l, $e ) = db_dr_cart_add( array(), 'Acme.com' ); list( $l, $e2 ) = db_dr_cart_add( $l, 'acme.com' );
check( 'add is case-insensitive and never duplicates', 1 === count( $l ) && '' === $e2 && 'acme.com' === $l[0]['d'] );
$full = array(); for ( $i = 0; $i < 20; $i++ ) { $full[] = array( 'd' => "n$i.com", 'y' => 1, 'p' => 0 ); }
list( $l, $e ) = db_dr_cart_add( $full, 'more.com' );
check( 'cart capped at 20', 20 === count( $l ) && '' !== $e );
check( 'extension of a name', '.co.uk' === db_dr_tld_of( 'shop.co.uk', array( '.uk', '.co.uk' ) ) && '.com' === db_dr_tld_of( 'a.com', array( '.com' ) ) && '' === db_dr_tld_of( 'a.b.com', array( '.com' ) ) && '' === db_dr_tld_of( 'a.xyz', array( '.com' ) ) );
$pricing = array(
	'.com' => array( 'register' => array( 1 => 12.99, 2 => 25.98 ), 'renew' => array( 1 => 14.99 ), 'transfer' => array(), 'addons' => array( 'idprotect' => true ) ),
	'.ca'  => array( 'register' => array( 1 => 9.99 ), 'renew' => array(), 'transfer' => array(), 'addons' => array( 'idprotect' => false ) ),
);
list( $v, $n ) = db_dr_cart_validate( array( array( 'd' => 'a.com', 'y' => 2, 'p' => 1 ), array( 'd' => 'b.ca', 'y' => 5, 'p' => 1 ), array( 'd' => 'c.xyz', 'y' => 1, 'p' => 0 ) ), $pricing );
check( 'validate: prices by term', 2 === count( $v ) && 25.98 === $v[0]['price'] && 14.99 === $v[0]['renew'] && 1 === $v[0]['p'] );
check( 'validate: term not offered falls back, privacy only where supported', 1 === $v[1]['y'] && 9.99 === $v[1]['price'] && 0 === $v[1]['p'] && false === $v[1]['privacy_ok'] );
check( 'validate: unsold extension removed with a note', 2 === count( $n ) );
check( 'subtotal', 35.97 === db_dr_cart_subtotal( $v ) );
list( $x, $xe ) = db_dr_extra_fields( $v, array() );
check( '.ca needs legal type and agreement', isset( $xe['ca_legal_type'], $xe['ca_agree'] ) && ! $x );
list( $x, $xe ) = db_dr_extra_fields( $v, array( 'ca_legal_type' => 'Corporation', 'ca_agree' => '1' ) );
check( '.ca fields built', ! $xe && 'Corporation' === $x['b.ca']['Legal Type'] && 'on' === $x['b.ca']['CIRA Agreement'] && ! isset( $x['a.com'] ) );
check( 'unknown legal type refused', isset( db_dr_extra_fields( $v, array( 'ca_legal_type' => 'Robot', 'ca_agree' => 1 ) )[1]['ca_legal_type'] ) );
check( 'domainfields encoding', array( 'A' => 'b' ) === unserialize( base64_decode( db_dr_domainfields_value( array( 'A' => 'b' ) ) ) ) );
$o = db_dr_add_order_params( 1042, $v, array( 'payment_method' => 'mailin' ), array( 'ns1.x.com', 'ns2.x.com' ), $x, '203.0.113.9' );
check( 'AddOrder: client, method, no e-mails', 1042 === $o['clientid'] && 'mailin' === $o['paymentmethod'] && 1 === $o['noemail'] && 1 === $o['noinvoiceemail'] );
check( 'AddOrder: lines indexed', 'a.com' === $o['domain[0]'] && 'register' === $o['domaintype[0]'] && 2 === $o['regperiod[0]'] && 1 === $o['idprotection[0]'] && 'b.ca' === $o['domain[1]'] && isset( $o['domainfields[1]'] ) && ! isset( $o['domainfields[0]'] ) );
check( 'AddOrder: name servers', 'ns1.x.com' === $o['nameserver1'] && 'ns2.x.com' === $o['nameserver2'] && ! isset( $o['nameserver3'] ) );
check( 'AddOrder: never registers directly', ! isset( $o['action'] ) && '' === db_dr_command_policy( 'AddOrder', true ) );
$orders = array( 'orders' => array( 'order' => array(
	array( 'id' => '7', 'date' => '2026-12-05 10:00:00', 'invoiceid' => '70', 'lineitems' => array( 'lineitem' => array( array( 'domain' => 'a.com' ) ) ) ),
	array( 'id' => '8', 'date' => '2026-12-05 10:31:00', 'invoiceid' => '80', 'lineitems' => array( 'lineitem' => array( array( 'domain' => 'B.ca' ), array( 'domain' => 'a.com' ) ) ) ),
) ) );
$since = ( new DateTime( '2026-12-05 10:30:00', new DateTimeZone( 'Asia/Kolkata' ) ) )->getTimestamp();
check( 'unclear AddOrder: matching order found by names and time', array( 'order_id' => 8, 'invoice_id' => 80 ) === db_dr_match_order( $orders, array( 'a.com', 'b.ca' ), $since, 'Asia/Kolkata' ) );
check( 'older or different orders not matched', null === db_dr_match_order( $orders, array( 'a.com' ), $since, 'Asia/Kolkata' ) );
$inv = db_dr_invoice( array( 'invoiceid' => '80', 'userid' => '1042', 'status' => 'Unpaid', 'subtotal' => '35.97', 'tax' => '4.68', 'tax2' => '0.00', 'total' => '40.65', 'balance' => '40.65', 'items' => array( 'item' => array( array( 'description' => 'Domain Registration - a.com - 2 Year/s (05/12/2026 - 04/12/2028)', 'amount' => '25.98' ) ) ) ) );
check( 'invoice read', 80 === $inv['id'] && 1042 === $inv['userid'] && 4.68 === $inv['tax'] && 40.65 === $inv['balance'] && 1 === count( $inv['items'] ) );
check( 'invoice line label hides WHMCS wording', 'Registration: a.com, 2 years' === db_dr_invoice_line_label( $inv['items'][0]['description'] ) && 'Domain service' === db_dr_invoice_line_label( 'Hostitsmart setup fee' ) );
check( 'privacy line label', 'Privacy protection: a.com' === db_dr_invoice_line_label( 'ID Protection - a.com' ) );

// ---- Stage 5: payments.
check( 'cents from balance', 4065 === db_dr_cents( '40.65' ) && 1999 === db_dr_cents( 19.99 ) && 0 === db_dr_cents( 0 ) );
check( 'WHMCS date in its time zone', '2026-12-05 15:30:00' === db_dr_whmcs_date( strtotime( '2026-12-05 10:00:00 UTC' ), 'Asia/Kolkata' ) && '2026-12-05 10:00:00' === db_dr_whmcs_date( strtotime( '2026-12-05 10:00:00 UTC' ), 'Bad/Zone' ) );
$row = array( 'status' => 'captured', 'amount_cents' => 4065 );
check( 'record: transaction check comes first', 'check_tx' === db_dr_payment_next_step( $row ) );
check( 'record: existing transaction means already recorded', 'mark_recorded' === db_dr_payment_next_step( $row, true ) );
check( 'record: then read the invoice', 'read_invoice' === db_dr_payment_next_step( $row, false ) );
check( 'record: paid or cancelled invoice goes to review', 'review_status' === db_dr_payment_next_step( $row, false, array_merge( $inv, array( 'status' => 'Paid' ) ) ) && 'review_status' === db_dr_payment_next_step( $row, false, array_merge( $inv, array( 'status' => 'Cancelled' ) ) ) );
check( 'record: changed balance goes to review', 'review_amount' === db_dr_payment_next_step( $row, false, array_merge( $inv, array( 'balance' => 41.0 ) ) ) );
check( 'record: add payment only when it all matches', 'add_payment' === db_dr_payment_next_step( $row, false, $inv ) );
check( 'record: recorded stays done', 'done' === db_dr_payment_next_step( array( 'status' => 'recorded' ) ) );
check( 'transaction lookup exact', db_dr_has_transaction( array( 'transactions' => array( 'transaction' => array( array( 'transid' => 'pi_123' ) ) ) ), 'pi_123' ) && ! db_dr_has_transaction( array( 'transactions' => array( 'transaction' => array( array( 'transid' => 'pi_1234' ) ) ) ), 'pi_123' ) && ! db_dr_has_transaction( array(), 'pi_1' ) );
$prow = array( 'pi_id' => 'pi_1', 'amount_cents' => 4065, 'invoice_id' => '80' );
$pi   = array( 'id' => 'pi_1', 'status' => 'succeeded', 'currency' => 'usd', 'amount_received' => 4065, 'metadata' => array( 'whmcs_invoice_id' => '80' ) );
check( 'PaymentIntent matches its row', '' === db_dr_pi_matches( $pi, $prow ) );
check( 'PaymentIntent mismatches caught', '' !== db_dr_pi_matches( array_merge( $pi, array( 'amount_received' => 100 ) ), $prow ) && '' !== db_dr_pi_matches( array_merge( $pi, array( 'status' => 'processing' ) ), $prow ) && '' !== db_dr_pi_matches( array_merge( $pi, array( 'currency' => 'cad' ) ), $prow ) && '' !== db_dr_pi_matches( array_merge( $pi, array( 'metadata' => array( 'whmcs_invoice_id' => '81' ) ) ), $prow ) && '' !== db_dr_pi_matches( array_merge( $pi, array( 'id' => 'pi_2' ) ), $prow ) );
list( $st, $e ) = db_dr_validate_settings( array( 'whmcs_tz' => 'Mars/Base' ), array() );
check( 'time zone validated', 'Asia/Kolkata' === $st['whmcs_tz'] && 1 === count( $e ) );

// ---- Premium listings in search.
$res = array( array( 'domain' => 'acme.com', 'status' => 'unavailable' ), array( 'domain' => 'acme.io', 'status' => 'available', 'price' => 39.99 ) );
$m = db_dr_merge_premium( $res, array( 'acme.com' => array( 'price' => 25000.0, 'state' => 'standard', 'url' => 'u', 'offer_url' => 'o' ) ) );
check( 'listed name shows as premium, not taken', 'premium' === $m[0]['status'] && 25000.0 === $m[0]['price'] && 'available' === $m[1]['status'] );
check( 'nothing listed: results unchanged', $res === db_dr_merge_premium( $res, array() ) );
$rk = db_dr_rank_premium( array( array( 'domain' => 'superacme.com' ), array( 'domain' => 'acmehq.com' ), array( 'domain' => 'acme.co' ), array( 'domain' => 'acme.com' ) ), 'acme', array( 'acme.com' ), 6 );
check( 'related: starts-with first, then shorter, shown names skipped', array( 'acme.co', 'acmehq.com', 'superacme.com' ) === array_column( $rk, 'domain' ) );
check( 'related capped', 1 === count( db_dr_rank_premium( array( array( 'domain' => 'a1.com' ), array( 'domain' => 'a2.com' ) ), 'a', array(), 1 ) ) );
check( 'typed extension kept for premium lookup even if not sold', '.xyz' === db_dr_parse_search( 'acme.xyz', array( '.com' ), array() )['typed_raw'] );

check( 'payment date does not defeat the duplicate-payment lock', db_dr_write_lock_key( 'AddInvoicePayment', array( 'invoiceid' => 80, 'transid' => 'pi_1', 'date' => '2026-12-05 10:00:00' ) ) === db_dr_write_lock_key( 'AddInvoicePayment', array( 'invoiceid' => 80, 'transid' => 'pi_1', 'date' => '2026-12-05 10:00:07' ) ) );

// ---- Stage 6: my domains.
$gd = array( 'domains' => array( 'domain' => array(
	array( 'id' => '2210', 'userid' => '1042', 'domainname' => 'Acme.com', 'status' => 'Active', 'regdate' => '2026-01-10', 'expirydate' => '2027-01-10', 'donotrenew' => 0, 'idprotection' => 1, 'regperiod' => '1', 'recurringamount' => '14.99' ),
	array( 'id' => '2211', 'userid' => '1042', 'domainname' => 'acme.ca', 'status' => 'Pending Registration', 'regdate' => '2026-12-01', 'donotrenew' => '1' ),
	array( 'userid' => '1042' ),
) ) );
$dl = db_dr_domains( $gd );
check( 'domains read, malformed rows dropped', 2 === count( $dl ) && 2210 === $dl[0]['id'] && 'acme.com' === $dl[0]['domain'] && 1042 === $dl[0]['userid'] && 14.99 === $dl[0]['renewal'] );
check( 'auto-renew is the opposite of donotrenew', true === $dl[0]['autorenew'] && false === $dl[1]['autorenew'] );
check( 'status labels are ours', 'Being registered' === db_dr_domain_status_label( 'Pending Registration' ) && 'Expired: renew now' === db_dr_domain_status_label( 'Grace' ) && 'Contact us' === db_dr_domain_status_label( 'Weird' ) );
$now = strtotime( '2026-12-05 00:00:00 UTC' );
check( 'transfer code: active and older than 60 days', '' === db_dr_epp_block_reason( $dl[0], $now, false ) );
check( 'transfer code: refused inside 60 days', '' !== db_dr_epp_block_reason( array_merge( $dl[0], array( 'regdate' => '2026-11-01' ) ), $now, false ) );
check( 'transfer code: refused when not active or with an open invoice', '' !== db_dr_epp_block_reason( $dl[1], $now, false ) && '' !== db_dr_epp_block_reason( $dl[0], $now, true ) );
$iv = array( 'items' => array( array( 'description' => 'Domain Renewal - acme.com - 1 Year/s', 'amount' => 14.99 ) ) );
check( 'invoice mentions the exact name only', db_dr_invoice_mentions( $iv, 'acme.com' ) && ! db_dr_invoice_mentions( $iv, 'me.com' ) && ! db_dr_invoice_mentions( $iv, 'acme.co' ) );
$cg = db_dr_contact_groups( array( 'result' => 'success', 'Registrant' => array( 'Full Name' => 'Ada L', 'Email' => 'a@b.co', '<bad>' => 'x', 'Nested' => array( 1 ) ), 'Admin' => array( 'Full Name' => 'Ada L' ), 'Other' => array( 'x' => 'y' ) ) );
check( 'contact groups: known groups, safe keys, scalar values', array( 'Registrant', 'Admin' ) === array_keys( $cg ) && array( 'Full Name', 'Email' ) === array_keys( $cg['Registrant'] ) );
$xml = db_dr_contacts_xml( array( 'Registrant' => array( 'Full Name' => 'A & B <Co>', 'Email' => 'a@b.co', 'bad key!' => 'x' ), 'Hacker' => array( 'x' => 'y' ) ) );
check( 'contacts XML: escaped, spaces to underscores, unknown groups and bad keys dropped', '<contactdetails><Registrant><Full_Name>A &amp; B &lt;Co&gt;</Full_Name><Email>a@b.co</Email></Registrant></contactdetails>' === $xml );
check( 'contacts XML parses', false !== simplexml_load_string( $xml ) );
check( 'registrant name or e-mail change can lock', db_dr_contact_change_locks( array( 'Full Name' => 'A', 'City' => 'X' ), array( 'Full Name' => 'B', 'City' => 'X' ) ) && db_dr_contact_change_locks( array( 'Email' => 'a@b.co' ), array( 'Email' => 'c@d.co' ) ) );
check( 'address change does not lock', ! db_dr_contact_change_locks( array( 'Full Name' => 'A', 'City' => 'X' ), array( 'Full Name' => 'A', 'City' => 'Y' ) ) );
$rp = db_dr_renew_params( 1042, 'acme.com', 3, 'mailin', '203.0.113.9' );
check( 'renewal order: keyed by name, no new-domain lines, no e-mails', 3 === $rp['domainrenewals[acme.com]'] && ! isset( $rp['domain[0]'] ) && 1 === $rp['noemail'] && 1 === $rp['noinvoiceemail'] );
check( 'renewal years clamped', 10 === db_dr_renew_params( 1, 'a.com', 99, 'm', '' )['domainrenewals[a.com]'] && 1 === db_dr_renew_params( 1, 'a.com', 0, 'm', '' )['domainrenewals[a.com]'] );

// ---- Stage 7: billing.
$il = db_dr_invoices( array( 'invoices' => array( 'invoice' => array( array( 'id' => '80', 'userid' => '1042', 'date' => '2026-12-05', 'duedate' => '2026-12-05', 'total' => '40.65', 'status' => 'Unpaid' ), array( 'userid' => '1' ) ) ) ) );
check( 'invoices read', 1 === count( $il ) && 80 === $il[0]['id'] && 1042 === $il[0]['userid'] && 40.65 === $il[0]['total'] && 'Unpaid' === $il[0]['status'] );

// ---- Growth: bundles and abandoned carts.
$bl = array( array( 'd' => 'acme.com', 'tld' => '.com' ), array( 'd' => 'zeta.io', 'tld' => '.io' ) );
$bc = db_dr_bundle_candidates( $bl, array( '.com', '.net', '.io', '.ca', '.org' ), array( '.ca', '.com' ), 3 );
check( 'bundle: promoted first, cart names skipped, capped', array( 'acme.ca', 'acme.net', 'acme.io' ) === $bc['acme'] && array( 'zeta.ca', 'zeta.com', 'zeta.net' ) === $bc['zeta'] );
check( 'bundle: nothing left to offer', array() === db_dr_bundle_candidates( array( array( 'd' => 'a.com', 'tld' => '.com' ) ), array( '.com' ), array(), 4 ) );
$t0 = 1000000;
check( 'reminder 1 after an hour, not before', 0 === db_dr_abandon_stage( $t0, 0, $t0 + 3000 ) && 1 === db_dr_abandon_stage( $t0, 0, $t0 + 3700 ) );
check( 'reminder 2 after a day, 3 after three days', 0 === db_dr_abandon_stage( $t0, 1, $t0 + 7200 ) && 2 === db_dr_abandon_stage( $t0, 1, $t0 + 90000 ) && 3 === db_dr_abandon_stage( $t0, 2, $t0 + 3 * 86400 + 1 ) );
check( 'no more than three, nothing after a week', 0 === db_dr_abandon_stage( $t0, 3, $t0 + 4 * 86400 ) && 0 === db_dr_abandon_stage( $t0, 0, $t0 + 8 * 86400 ) );
$tk = db_dr_restore_token( 12, $t0, 'k' );
check( 'restore link verifies', db_dr_restore_token_ok( $tk, $t0, 'k' ) );
check( 'restore link dies when the cart changes or is forged', ! db_dr_restore_token_ok( $tk, $t0 + 1, 'k' ) && ! db_dr_restore_token_ok( $tk, $t0, 'other' ) && ! db_dr_restore_token_ok( '13.' . substr( $tk, 3 ), $t0, 'k' ) && ! db_dr_restore_token_ok( 'junk', $t0, 'k' ) );
list( $sj, $ld ) = db_dr_abandon_copy( 1, array( 'acme.com', 'acme.ca' ) );
check( 'reminder copy names the domain and makes no false claim', false !== strpos( $sj, 'acme.com' ) && false !== strpos( $ld, 'and 1 more' ) && false === stripos( $ld, 'discount' ) && false === stripos( $ld, 'reserved' ) );

// ---- Renewals: automatic payment and reminders.
$ren = array( 'items' => array( array( 'description' => 'Domain Renewal - acme.com - 1 Year/s (10/01/2027 - 09/01/2028)', 'amount' => 14.99 ), array( 'description' => 'Domain Renewal - Acme.ca - 1 Year/s', 'amount' => 13.99 ) ) );
$mix = array( 'items' => array( array( 'description' => 'Domain Renewal - acme.com - 1 Year/s', 'amount' => 14.99 ), array( 'description' => 'Domain Registration - new.com - 1 Year/s', 'amount' => 12.99 ) ) );
check( 'pure renewal invoice recognised', db_dr_invoice_is_renewal( $ren ) );
check( 'an invoice with a new registration is never charged automatically', ! db_dr_invoice_is_renewal( $mix ) && ! db_dr_invoice_is_renewal( array( 'items' => array( array( 'description' => 'Domain Registration - a.com - 1 Year/s', 'amount' => 1 ) ) ) ) && ! db_dr_invoice_is_renewal( array( 'items' => array() ) ) );
check( 'renewal names read', array( 'acme.com', 'acme.ca' ) === db_dr_invoice_renewal_names( $ren ) );
$n0 = 2000000;
check( 'charge three days after the notice', $n0 + 3 * 86400 === db_dr_autopay_charge_time( $n0, 0 ) && $n0 + 3 * 86400 === db_dr_autopay_charge_time( $n0, $n0 + 20 * 86400 ) );
check( 'charge on the due date when it is sooner', $n0 + 2 * 86400 === db_dr_autopay_charge_time( $n0, $n0 + 2 * 86400 ) );
check( 'never less than a day after the notice', $n0 + 86400 === db_dr_autopay_charge_time( $n0, $n0 + 3600 ) && $n0 + 86400 === db_dr_autopay_charge_time( $n0, $n0 - 5 * 86400 ) );
$due = 5000000; $dd = db_dr_invoice_reminder_days();
check( 'invoice reminder points: 14 and 3 days before, due day, then 1, 3 and 7 days overdue', array( 14, 3, 0, -1, -3, -7 ) === $dd && 0 === db_dr_stages_passed( $due, $due - 20 * 86400, $dd ) && 1 === db_dr_stages_passed( $due, $due - 14 * 86400, $dd ) && 2 === db_dr_stages_passed( $due, $due - 2 * 86400, $dd ) && 3 === db_dr_stages_passed( $due, $due, $dd ) && 4 === db_dr_stages_passed( $due, $due + 86400, $dd ) && 5 === db_dr_stages_passed( $due, $due + 4 * 86400, $dd ) && 6 === db_dr_stages_passed( $due, $due + 8 * 86400, $dd ) );
$ed = db_dr_expiry_reminder_days();
check( 'expiry reminder points: 30, 14, 7, 3, 1 and 0 days', array( 30, 14, 7, 3, 1, 0 ) === $ed && 0 === db_dr_stages_passed( $due, $due - 31 * 86400, $ed ) && 1 === db_dr_stages_passed( $due, $due - 30 * 86400, $ed ) && 2 === db_dr_stages_passed( $due, $due - 14 * 86400, $ed ) && 2 === db_dr_stages_passed( $due, $due - 8 * 86400, $ed ) && 3 === db_dr_stages_passed( $due, $due - 7 * 86400, $ed ) && 4 === db_dr_stages_passed( $due, $due - 3 * 86400, $ed ) && 5 === db_dr_stages_passed( $due, $due - 86400, $ed ) && 6 === db_dr_stages_passed( $due, $due + 60, $ed ) );
check( 'a missed run counts the points passed, so only one e-mail (the latest) is sent', 4 === db_dr_stages_passed( $due, $due - 2 * 86400, $ed ) );
check( 'reminder days from settings: parsed, sorted, de-duplicated', array( 30, 7, 0, -3 ) === db_dr_parse_days( '0, 30; 7 30 -3', array( 1 ) ) );
check( 'reminder days: junk, empty, out of range or too many give the default', array( 9 ) === db_dr_parse_days( 'a, 3', array( 9 ) ) && array( 9 ) === db_dr_parse_days( '', array( 9 ) ) && array( 9 ) === db_dr_parse_days( '500', array( 9 ) ) && array( 9 ) === db_dr_parse_days( '1,2,3,4,5,6,7,8,9', array( 9 ) ) && array( 9 ) === db_dr_parse_days( '1.5', array( 9 ) ) );
list( $sv2 ) = db_dr_validate_settings( array( 'reminder_expiry' => '45, 10, 0', 'reminder_invoice' => '7, 0, -2' ), db_dr_default_settings() );
list( $sv3, $sve3 ) = db_dr_validate_settings( array( 'reminder_expiry' => 'soon' ), db_dr_default_settings() );
check( 'settings: reminder days saved, a bad list is an error and keeps the old one', '45, 10, 0' === $sv2['reminder_expiry'] && '7, 0, -2' === $sv2['reminder_invoice'] && $sve3 && '30, 14, 7, 3, 1, 0' === $sv3['reminder_expiry'] );
list( $rs, $rl ) = db_dr_invoice_reminder_copy( 4, array( 'acme.com', 'acme.ca' ), '10 January 2027' );
list( $rs7, ) = db_dr_invoice_reminder_copy( 6, array( 'acme.com' ), '10 January 2027' );
list( $rs0, ) = db_dr_invoice_reminder_copy( 3, array( 'acme.com' ), '10 January 2027' );
list( $rs3, ) = db_dr_invoice_reminder_copy( 2, array( 'acme.com' ), '10 January 2027' );
check( 'reminder wording follows the day: last reminder at 7 days overdue, due today, due in 3 days', false !== strpos( $rs7, 'Last reminder' ) && false !== strpos( $rs0, 'Due today' ) && false !== strpos( $rs3, 'due in 3 days' ) );
check( 'overdue reminder says so and names the date', false !== strpos( $rs, 'Overdue' ) && false !== strpos( $rl, '10 January 2027' ) && false !== strpos( $rl, 'and 1 more' ) );
check( 'first reminder is not alarming', false === stripos( db_dr_invoice_reminder_copy( 1, array( 'a.com' ), 'x' )[0], 'overdue' ) );
check( 'card label', 'Visa ending 4242' === db_dr_card_label( array( 'latest_charge' => array( 'payment_method_details' => array( 'card' => array( 'brand' => 'visa', 'last4' => '4242' ) ) ) ) ) && 'American express ending 0005' === db_dr_card_label( array( 'latest_charge' => array( 'payment_method_details' => array( 'card' => array( 'brand' => 'american_express', 'last4' => '0005' ) ) ) ) ) );
check( 'card label empty without a card or with a bad last4', '' === db_dr_card_label( array() ) && '' === db_dr_card_label( array( 'latest_charge' => array( 'payment_method_details' => array( 'card' => array( 'brand' => 'visa', 'last4' => '<b>' ) ) ) ) ) );

// ---- Landing sections.
$fp = db_dr_from_prices( $pricing, array( '.ca', '.xyz' ), array( '.com', '.ca', '.net' ), 6 );
check( 'from prices: promoted first, only priced and sold extensions', array( '.ca', '.com' ) === array_column( $fp, 'tld' ) && 9.99 === $fp[0]['price'] && 1 === $fp[0]['years'] && null === $fp[0]['renew'] && 14.99 === $fp[1]['renew'] );
check( 'from prices: empty without a price list, capped', array() === db_dr_from_prices( array(), array( '.com' ), array( '.com' ) ) && 1 === count( db_dr_from_prices( $pricing, array(), array( '.com', '.ca' ), 1 ) ) );

// ---- Renewal charging: fixes from review.
check( 'a renewal invoice with any other line is not charged automatically', ! db_dr_invoice_is_renewal( array( 'items' => array( array( 'description' => 'Domain Renewal - acme.com - 1 Year/s', 'amount' => 14.99 ), array( 'description' => 'Late Fee (Added 01/02/2027)', 'amount' => 5 ) ) ) ) && ! db_dr_invoice_is_renewal( array( 'items' => array( array( 'description' => 'Domain Renewal - acme.com - 1 Year/s', 'amount' => 1 ), array( 'description' => 'Hosting - Starter', 'amount' => 9 ) ) ) ) );
check( 'WHMCS dates use its time zone', strtotime( '2027-01-09 18:30:00 UTC' ) === db_dr_whmcs_ts( '2027-01-10', 'Asia/Kolkata' ) && strtotime( '2027-01-10 00:00:00 UTC' ) === db_dr_whmcs_ts( '2027-01-10', 'UTC' ) );
check( 'empty or zero dates are 0, not today', 0 === db_dr_whmcs_ts( '', 'UTC' ) && 0 === db_dr_whmcs_ts( '0000-00-00', 'UTC' ) && 0 === db_dr_whmcs_ts( 'soon', 'UTC' ) );
check( 'only a card error is a decline', db_dr_is_card_decline( array( 'type' => 'card_error', 'decline_code' => 'insufficient_funds' ) ) && ! db_dr_is_card_decline( array( 'type' => 'api_error' ) ) && ! db_dr_is_card_decline( array( 'type' => 'invalid_request_error' ) ) && ! db_dr_is_card_decline( array( 'type' => 'idempotency_error' ) ) && ! db_dr_is_card_decline( array() ) );
$pl = array( 'data' => array(
	array( 'id' => 'pi_a', 'status' => 'succeeded', 'metadata' => array( 'whmcs_invoice_id' => '81', 'auto' => '1' ) ),
	array( 'id' => 'pi_b', 'status' => 'canceled', 'metadata' => array( 'whmcs_invoice_id' => '80', 'auto' => '1' ) ),
	array( 'id' => 'pi_c', 'status' => 'succeeded', 'metadata' => array( 'whmcs_invoice_id' => '80' ) ),
	array( 'id' => 'pi_d', 'status' => 'succeeded', 'metadata' => array( 'whmcs_invoice_id' => '80', 'auto' => '1' ) ),
) );
check( 'interrupted charge is found by invoice, automatic flag and outcome', 'pi_d' === db_dr_find_auto_charge( $pl, 80 )['id'] && null === db_dr_find_auto_charge( $pl, 82 ) && null === db_dr_find_auto_charge( array(), 80 ) );

// ---- Sync with WHMCS.
$doms = array( array( 'domain' => 'a.com', 'status' => 'Active' ), array( 'domain' => 'b.ca', 'status' => 'Pending Registration' ), array( 'domain' => 'c.io', 'status' => 'Cancelled' ) );
check( 'order watch: all active', 'active' === db_dr_order_watch( array( 'A.com' ), $doms )['state'] );
check( 'order watch: still waiting (pending or not listed yet)', 'waiting' === db_dr_order_watch( array( 'a.com', 'b.ca' ), $doms )['state'] && 'waiting' === db_dr_order_watch( array( 'new.com' ), $doms )['state'] && array( 'b.ca' ) === db_dr_order_watch( array( 'a.com', 'b.ca' ), $doms )['waiting'] );
check( 'order watch: a cancelled name is a problem', 'problem' === db_dr_order_watch( array( 'a.com', 'c.io' ), $doms )['state'] && array( 'c.io' ) === db_dr_order_watch( array( 'a.com', 'c.io' ), $doms )['problem'] );
check( 'order watch: no names is never "active"', 'waiting' === db_dr_order_watch( array(), $doms )['state'] );
$po = array( '.com' => array( 'register' => array( 1 => 12.99 ), 'renew' => array( 1 => 14.99 ), 'transfer' => array() ), '.io' => array( 'register' => array( 1 => 39.99 ), 'renew' => array(), 'transfer' => array() ) );
$pn = array( '.com' => array( 'register' => array( 1 => 13.99, 2 => 27.98 ), 'renew' => array( 1 => 14.99 ), 'transfer' => array() ), '.ca' => array( 'register' => array( 1 => 11.99 ), 'renew' => array(), 'transfer' => array() ) );
$pc = db_dr_price_changes( $po, $pn );
check( 'price changes listed', in_array( '.com register 1 yr: $12.99 to $13.99', $pc, true ) && in_array( '.com register 2 yr: none to $27.98', $pc, true ) && in_array( '.io is no longer priced (cannot be sold)', $pc, true ) && in_array( '.ca is now priced', $pc, true ) && 4 === count( $pc ) );
check( 'identical lists have no changes', array() === db_dr_price_changes( $po, $po ) );
check( 'paid states', db_dr_paid_status( 'paid' ) && db_dr_paid_status( 'active' ) && db_dr_paid_status( 'paid_issue' ) && ! db_dr_paid_status( 'awaiting_payment' ) && ! db_dr_paid_status( 'expired' ) );

// ---- SEO, schema, ecommerce tracking.
check( 'landing is indexable with a full title and description', db_dr_seo_meta( '' )['index'] && false !== strpos( db_dr_seo_meta( '' )['title'], 'Register a Domain' ) && strlen( db_dr_seo_meta( '' )['description'] ) > 80 && strlen( db_dr_seo_meta( '' )['description'] ) <= 170 );
check( 'search results, cart, checkout, payment and account views are noindex', ! db_dr_seo_meta( '', 'acme' )['index'] && ! db_dr_seo_meta( 'cart' )['index'] && ! db_dr_seo_meta( 'checkout' )['index'] && ! db_dr_seo_meta( 'pay' )['index'] && ! db_dr_seo_meta( 'done' )['index'] && ! db_dr_seo_meta( 'domains' )['index'] && ! db_dr_seo_meta( 'invoice' )['index'] );
check( 'each step has its own title', 'Your cart | Domain Brothers' === db_dr_seo_meta( 'cart' )['title'] && 'My domains | Domain Brothers' === db_dr_seo_meta( 'domains' )['title'] );
$sv = db_dr_service_schema( array( array( 'tld' => '.com', 'price' => 12.99, 'years' => 1, 'renew' => 14.99 ), array( 'tld' => '.io', 'price' => 39.99, 'years' => 1, 'renew' => null ), array( 'tld' => '.ai', 'price' => 159.98, 'years' => 2, 'renew' => null ) ), 'https://example.com/register-a-domain/' );
check( 'service schema: real one-year price range in USD', 'AggregateOffer' === $sv['offers']['@type'] && '12.99' === $sv['offers']['lowPrice'] && '39.99' === $sv['offers']['highPrice'] && 2 === $sv['offers']['offerCount'] && 'USD' === $sv['offers']['priceCurrency'] );
check( 'no prices, no offer markup', null === db_dr_service_schema( array(), 'u' ) && null === db_dr_service_schema( array( array( 'tld' => '.ai', 'price' => 159.98, 'years' => 2, 'renew' => null ) ), 'u' ) );
check( 'service schema has no rating or review', ! isset( $sv['aggregateRating'] ) && ! isset( $sv['review'] ) );
$fq = db_dr_faq_schema( array( array( 'Q1?', 'A1.' ), array( 'Q2?', 'A2.' ) ) );
check( 'FAQ schema mirrors the visible pairs', 'FAQPage' === $fq['@type'] && 2 === count( $fq['mainEntity'] ) && 'Q2?' === $fq['mainEntity'][1]['name'] && 'A2.' === $fq['mainEntity'][1]['acceptedAnswer']['text'] );
$gi = db_dr_ga_items( array( array( 'd' => 'acme.com', 'y' => 2, 'price' => 25.98, 'tld' => '.com' ) ) );
check( 'GA4 item', 'acme.com' === $gi[0]['item_id'] && 25.98 === $gi[0]['price'] && 'Domain registration' === $gi[0]['item_category'] && 1 === $gi[0]['quantity'] && ! isset( $gi[0]['email'] ) );
$gp = db_dr_ga_push( 'purchase', array( 'transaction_id' => 'abc', 'value' => 40.65, 'items' => $gi ), 'abc-123' );
check( 'purchase push clears ecommerce first and fires once', false !== strpos( $gp, 'L.push({ecommerce:null})' ) && false !== strpos( $gp, '"event":"purchase"' ) && false !== strpos( $gp, 'dbdr_ev_abc-123' ) && false !== strpos( $gp, 'localStorage' ) );
check( 'push is safe inside a script tag', false === strpos( db_dr_ga_push( 'view_cart', array( 'x' => '</script><b>&\'"' ) ), '</script>' ) && false === strpos( db_dr_ga_push( 'x', array(), 'k";alert(1)//' ), 'alert(1)//"' ) );

// ---- Domain-only cart lines.
list( $vl, ) = db_dr_cart_validate( array( array( 'k' => 'h', 'pid' => 11, 'c' => 'annually', 'd' => 'acme.com' ), array( 'd' => 'acme.com', 'y' => 1, 'p' => 0 ) ), $pricing );
check( 'domain validation drops an unknown line kind', 1 === count( $vl ) && 'acme.com' === $vl[0]['d'] );
check( 'a stored cart never keeps a line of an unknown kind', 1 === count( db_dr_cart_decode( db_dr_cart_encode( array( array( 'k' => 'h', 'pid' => 11, 'c' => 'annually', 'd' => 'acme.com' ), array( 'd' => 'acme.com', 'y' => 1 ) ), 'k' ), 'k' ) ) );
$hg = db_dr_ga_items( array( array( 'd' => 'acme.com', 'price' => 14.99 ), array( 'k' => 't', 'd' => 'b.com', 'price' => 9.99 ) ) );
check( 'GA4 item categories', 'Domain registration' === $hg[0]['item_category'] && 'Domain transfer' === $hg[1]['item_category'] );

// ---- Site-wide wording follows what is on sale.
$h0 = db_dr_home_seo( array( 'register' => false ) );
$h1 = db_dr_home_seo( array( 'register' => true ) );
check( 'premium only: home title left to the existing setup', '' === $h0['title'] && '' === $h0['description'] );
check( 'registration on: title names new and premium domains, not hosting', false !== stripos( $h1['title'], 'Domain Names' ) && false !== stripos( $h1['title'], 'Premium' ) && false === stripos( $h1['title'] . $h1['description'], 'hosting' ) );
check( 'home titles fit search results (60-70 chars) and descriptions (<= 160)', strlen( $h1['title'] ) <= 70 && strlen( $h1['description'] ) <= 160 );

// ---- "Get them all" on the exact-match card.
$rr = array(
	array( 'domain' => 'acme.com', 'status' => 'available', 'price' => 12.99 ),
	array( 'domain' => 'acme.net', 'status' => 'available', 'price' => 14.5 ),
	array( 'domain' => 'acme.io', 'status' => 'unavailable', 'price' => 40 ),
	array( 'domain' => 'acme.org', 'status' => 'premium', 'price' => 900 ),
	array( 'domain' => 'acme.ca', 'status' => 'available', 'price' => 11 ),
	array( 'domain' => 'acmehq.com', 'status' => 'available', 'price' => 12.99 ),
);
$rb = db_dr_results_bundle( $rr, array() );
check( 'bundle: exact plus other available extensions, no taken, premium or other names', array( 'acme.com', 'acme.net', 'acme.ca' ) === $rb['names'] && 38.49 === $rb['total'] );
check( 'bundle: names in the cart are left out', array( 'acme.net', 'acme.ca' ) === db_dr_results_bundle( $rr, array( 'acme.com' ) )['names'] );
check( 'bundle: cap respected', 2 === count( db_dr_results_bundle( $rr, array(), 2 )['names'] ) );
check( 'bundle: one name is not a bundle', array() === db_dr_results_bundle( $rr, array( 'acme.com', 'acme.net' ) )['names'] && array() === db_dr_results_bundle( array(), array() )['names'] );
$rp = $rr;
$rp[0]['status'] = 'premium';
check( 'bundle: premium exact match offers the other extensions only', array( 'acme.net', 'acme.ca' ) === db_dr_results_bundle( $rp, array() )['names'] );

// ---- Transfers in.
$pl = db_dr_parse_name_list( "https://www.Acme.com/about\nacme.net, acme.net bad_name.com  acme.co.uk. \n\n", 20 );
check( 'name list: web addresses reduced, duplicates and bad names dropped', array( 'acme.com', 'acme.net', 'acme.co.uk' ) === $pl['names'] && array( 'bad_name.com' ) === $pl['invalid'] && ! $pl['more'] );
check( 'name list: cap reported', db_dr_parse_name_list( 'a.com b.com c.com', 2 )['more'] && 2 === count( db_dr_parse_name_list( 'a.com b.com c.com', 2 )['names'] ) );
check( 'authorisation code format', db_dr_epp_valid( 'aB3$k9!Lq' ) && ! db_dr_epp_valid( 'ab c' ) && ! db_dr_epp_valid( 'abc' ) && ! db_dr_epp_valid( str_repeat( 'x', 65 ) ) && ! db_dr_epp_valid( "ab\ncd" ) );
$now = strtotime( '2026-12-05T00:00:00Z' );
$rd  = function ( $status, $reg = '2020-01-01T00:00:00Z', $xfer = null ) {
	$ev = array( array( 'eventAction' => 'registration', 'eventDate' => $reg ), array( 'eventAction' => 'expiration', 'eventDate' => '2027-01-01T00:00:00Z' ) );
	if ( $xfer ) {
		$ev[] = array( 'eventAction' => 'transfer', 'eventDate' => $xfer );
	}
	return array( 'status' => $status, 'events' => $ev );
};
check( 'transfer check: unlocked old name is ready', db_dr_transfer_check( $rd( array( 'active' ) ), $now )['ok'] && strtotime( '2027-01-01T00:00:00Z' ) === db_dr_transfer_check( $rd( array( 'active' ) ), $now )['expires'] );
check( 'transfer check: lock at the registrar', false !== strpos( db_dr_transfer_check( $rd( array( 'client transfer prohibited' ) ), $now )['reason'], 'transfer lock' ) );
check( 'transfer check: lock written as an EPP code is also read', ! db_dr_transfer_check( $rd( array( 'clientTransferProhibited' ) ), $now )['ok'] );
$young = db_dr_transfer_check( $rd( array( 'active' ), '2026-11-01T00:00:00Z' ), $now );
check( 'transfer check: registered under 60 days, with the first allowed date', ! $young['ok'] && strtotime( '2026-12-31T00:00:00Z' ) === $young['from'] && false !== strpos( $young['reason'], '31 Dec 2026' ) );
check( 'transfer check: transferred under 60 days', ! db_dr_transfer_check( $rd( array( 'active' ), '2020-01-01T00:00:00Z', '2026-11-20T00:00:00Z' ), $now )['ok'] );
check( 'transfer check: pending delete, pending transfer, registry lock', ! db_dr_transfer_check( $rd( array( 'redemption period' ) ), $now )['ok'] && ! db_dr_transfer_check( $rd( array( 'pending transfer' ) ), $now )['ok'] && ! db_dr_transfer_check( $rd( array( 'server transfer prohibited' ) ), $now )['ok'] );
list( $tl, ) = db_dr_cart_add_transfer( array(), 'Acme.com' );
list( $tl, ) = db_dr_cart_add_transfer( $tl, 'acme.com' );
check( 'transfer cart line: name only, no duplicates', array( array( 'k' => 't', 'd' => 'acme.com' ) ) === $tl );
$key = 'k3y';
check( 'transfer line survives the signed cookie, without any code', array( array( 'k' => 't', 'd' => 'acme.com' ) ) === db_dr_cart_decode( db_dr_cart_encode( array( array( 'k' => 't', 'd' => 'acme.com', 'epp' => 'secret' ) ), $key ), $key ) );
$tpr = array( '.com' => array( 'register' => array( 1 => 12.99 ), 'renew' => array( 1 => 14.99 ), 'transfer' => array( 1 => 11.5 ), 'addons' => array() ), '.io' => array( 'register' => array( 1 => 40 ), 'renew' => array(), 'transfer' => array(), 'addons' => array() ) );
list( $tv, $tn ) = db_dr_cart_validate( array( array( 'k' => 't', 'd' => 'acme.com' ), array( 'k' => 't', 'd' => 'acme.io' ), array( 'd' => 'new.com', 'y' => 1, 'p' => 0 ) ), $tpr );
check( 'transfer priced from the transfer list, extension without transfers removed', 2 === count( $tv ) && 't' === $tv[0]['k'] && 11.5 === $tv[0]['price'] && 1 === $tv[0]['y'] && 1 === count( $tn ) && false !== strpos( $tn[0], 'acme.io' ) );
$top = db_dr_add_order_params( 7, $tv, array( 'payment_method' => 'stripe' ), array( 'ns1.x.com', 'ns2.x.com' ), array(), '1.2.3.4', array( 'acme.com' => 'C0de!' ) );
check( 'AddOrder: transfer with its code, registration unchanged', 'transfer' === $top['domaintype[0]'] && 'C0de!' === $top['eppcode[0]'] && 1 === $top['regperiod[0]'] && 'register' === $top['domaintype[1]'] && ! isset( $top['eppcode[1]'] ) );
check( 'transfer page indexable with its own title', db_dr_seo_meta( 'transfer' )['index'] && false !== stripos( db_dr_seo_meta( 'transfer' )['title'], 'Transfer' ) && strlen( db_dr_seo_meta( 'transfer' )['title'] ) <= 70 && strlen( db_dr_seo_meta( 'transfer' )['description'] ) <= 160 );
check( 'GA4 item category for a transfer', 'Domain transfer' === db_dr_ga_items( array( $tv[0] ) )[0]['item_category'] );
check( 'transfer verdict: extension we do not transfer', 'unsupported' === db_dr_transfer_verdict( 'a.zz', null, 200, $rd( array( 'active' ) ), $now )['state'] );
check( 'transfer verdict: free name on a reliable registry', 'unregistered' === db_dr_transfer_verdict( 'a.com', 11.5, 404, null, $now )['state'] && 'unknown' === db_dr_transfer_verdict( 'a.store', 11.5, 404, null, $now )['state'] );
check( 'transfer verdict: ready, blocked, unknown', 'ready' === db_dr_transfer_verdict( 'a.com', 11.5, 200, $rd( array( 'active' ) ), $now )['state'] && 'blocked' === db_dr_transfer_verdict( 'a.com', 11.5, 200, $rd( array( 'client transfer prohibited' ) ), $now )['state'] && 'unknown' === db_dr_transfer_verdict( 'a.com', 11.5, null, null, $now )['state'] );

// ---- Premium buyer offers.
$po = db_dr_premium_offers( 'Acme.com', 'https://x.test/register-a-domain/?view=transfer', 'https://x.test/register-a-domain/', 'https://x.test/register-a-domain/?view=domains' );
check( 'premium offers: bundle, keep, renew in that order', array( 'bundle', 'keep', 'renew' ) === array_column( $po, 'key' ) );
check( 'premium offers: links carry the name', 'https://x.test/register-a-domain/?q=acme' === $po[0]['url'] && 'https://x.test/register-a-domain/?view=transfer&tnames=acme.com' === $po[1]['url'] );
check( 'premium offers: nothing for a bad name', array() === db_dr_premium_offers( 'not a name', 'a', 'b', 'c' ) );

// ---- Site search never ends at "Nothing found".
check( 'search intent: a domain name', array( 'kind' => 'domain', 'sld' => 'triviamins', 'name' => 'triviamins.com', 'tld' => '.com' ) === db_dr_search_intent( ' https://www.TriviaMins.com/ ' ) );
check( 'search intent: two-level extension', '.co.uk' === db_dr_search_intent( 'acme.co.uk' )['tld'] );
check( 'search intent: words joined into a name', array( 'kind' => 'word', 'sld' => 'triviamins', 'name' => '', 'tld' => '' ) === db_dr_search_intent( 'trivia mins' ) );
check( 'search intent: a question stays text', 'text' === db_dr_search_intent( 'how do i transfer my domain from godaddy' )['kind'] && 'text' === db_dr_search_intent( '???' )['kind'] );

// ---- White label: the supplier is never shown to customers.
check( 'brand guard finds the supplier in addresses and text', 'hostitsmart' === db_dr_brand_leak( 'ns1.HostItSmart.com' ) && 'host it smart' === db_dr_brand_leak( 'Host IT Smart Starter' ) && '' === db_dr_brand_leak( 'ns1.domainbrothers.com' ) );
check( 'brand scrub replaces the supplier name', 'Domain Brothers Starter' === db_dr_brand_scrub( 'Host IT Smart Starter' ) && 'Free SSL' === db_dr_brand_scrub( 'Free SSL' ) );
check( 'supplier name servers refused, ours accepted', 1 === count( db_dr_validate_settings( array( 'nameservers' => "ns1.hostitsmart.com\nns2.hostitsmart.com" ), array() )[1] ) && array( 'ns1.domainbrothers.com', 'ns2.domainbrothers.com' ) === db_dr_validate_settings( array( 'nameservers' => "ns1.domainbrothers.com\nns2.domainbrothers.com" ), array() )[0]['nameservers'] );

// ---- Following a paid order: our own e-mails, each once.
$dm = array( array( 'domain' => 'new.com', 'status' => 'Active' ), array( 'domain' => 'moved.com', 'status' => 'Pending Transfer' ) );
$op = db_dr_order_progress( array( 'new.com' ), array( 'moved.com' ), $dm, 3600, array() );
check( 'order: registration done while the transfer runs', array( 'registered' => array( 'new.com' ) ) === $op['send'] && 'paid' === $op['status'] );
$op = db_dr_order_progress( array( 'new.com' ), array( 'moved.com' ), $dm, 3 * 86400, array( 'registered' ) );
check( 'order: a transfer is not late after 3 days, and nothing is sent twice', array() === $op['send'] && 'paid' === $op['status'] );
$dm[1]['status'] = 'Active';
$op = db_dr_order_progress( array( 'new.com' ), array( 'moved.com' ), $dm, 5 * 86400, array( 'registered' ) );
check( 'order: transfer completed closes the order', array( 'transferred' => array( 'moved.com' ) ) === $op['send'] && 'active' === $op['status'] );
$dm[1]['status'] = 'Cancelled';
$op = db_dr_order_progress( array(), array( 'moved.com' ), $dm, 4 * 86400, array() );
check( 'order: failed transfer e-mailed and flagged', array( 'xfer_failed' => array( 'moved.com' ) ) === $op['send'] && 'paid_issue' === $op['status'] && false !== strpos( $op['problem'], 'moved.com' ) );
$op = db_dr_order_progress( array( 'slow.com' ), array(), array(), 3 * 86400, array() );
check( 'order: registration still waiting after 48 hours', isset( $op['send']['reg_slow'] ) && 'paid_issue' === $op['status'] );

// ---- Client status gate (on hold when Inactive or Closed).
check( 'status gate: Active', 'active' === db_dr_client_status_gate( 'Active' ) );
check( 'status gate: Inactive and Closed hold', 'hold' === db_dr_client_status_gate( 'inactive' ) && 'hold' === db_dr_client_status_gate( ' Closed ' ) );
check( 'status gate: empty or new wording fails open', 'unknown' === db_dr_client_status_gate( '' ) && 'unknown' === db_dr_client_status_gate( 'Pending' ) );
check( 'status gate: hold text has no supplier name', ! preg_match( '/whmcs|host it smart|resellerclub/i', db_dr_client_hold_text() ) );

// ---- Account details.
$cv = db_dr_client_form_values( array( 'client' => array( 'firstname' => 'Ana', 'lastname' => 'Lee', 'email' => 'ana@example.test', 'countrycode' => 'ca', 'phonenumberformatted' => '+1.4165550100', 'tax_id' => '' ) ) );
check( 'account details: phone split, country upper-case', '+1' === $cv['phone_cc'] && '4165550100' === $cv['phone'] && 'CA' === $cv['country'] && 'Ana' === $cv['firstname'] );
$cv2 = db_dr_client_form_values( array( 'firstname' => 'B', 'phonenumber' => '2025550100', 'phonecc' => '1', 'country' => 'US' ) );
check( 'account details: older answer shape', '+1' === $cv2['phone_cc'] && '2025550100' === $cv2['phone'] && 'US' === $cv2['country'] );
$up = db_dr_update_client_params( 9, array( 'firstname' => 'Ana', 'email' => 'new@example.test', 'phonenumber' => '+1.4165550100', 'country' => 'CA' ) );
check( 'account details: never changes the sign-in e-mail', 9 === $up['clientid'] && ! isset( $up['email'] ) && 'Ana' === $up['firstname'] && '+1.4165550100' === $up['phonenumber'] );

// ---- DNS copy before a transfer.
$dz = db_dr_dns_copy_text( 'Acme.com.', array(
	array( 'host' => 'acme.com', 'type' => 'A', 'ip' => '192.0.2.10', 'ttl' => 600 ),
	array( 'host' => 'acme.com', 'type' => 'MX', 'pri' => 10, 'target' => 'mx1.example.net', 'ttl' => 3600 ),
	array( 'host' => 'acme.com', 'type' => 'TXT', 'entries' => array( 'v=spf1 include:_spf.example.net ', '~all' ), 'ttl' => 3600 ),
	array( 'host' => 'www.acme.com', 'type' => 'CNAME', 'target' => 'acme.com', 'ttl' => 3600 ),
	array( 'host' => 'acme.com', 'type' => 'NS', 'target' => 'ns1.example.org', 'ttl' => 86400 ),
	array( 'host' => 'other.org', 'type' => 'A', 'ip' => '198.51.100.1', 'ttl' => 60 ),
	array( 'host' => 'acme.com', 'type' => 'SOA', 'mname' => 'x', 'ttl' => 60 ),
), strtotime( '2026-12-05T10:00:00Z' ) );
check( 'DNS copy: zone-style lines for this name only', false !== strpos( $dz, '$ORIGIN acme.com.' ) && 1 === preg_match( '/^@\s+600 IN A\s+192\.0\.2\.10$/m', $dz ) && 1 === preg_match( '/^@\s+3600 IN MX\s+10 mx1\.example\.net\.$/m', $dz ) && 1 === preg_match( '/^www\s+3600 IN CNAME acme\.com\.$/m', $dz ) && false === strpos( $dz, 'other.org' ) && false === strpos( $dz, 'SOA' ) );
check( 'DNS copy: TXT parts joined and quoted', false !== strpos( $dz, '"v=spf1 include:_spf.example.net ~all"' ) );
check( 'DNS copy: empty answer says so', false !== strpos( db_dr_dns_copy_text( 'none.com', array(), 0 ), 'No public records' ) );

// ---- Domain extensions page.
$ep = array(
	'.xyz'   => array( 'register' => array( 1 => 2.99 ), 'renew' => array( 1 => 14.99 ), 'transfer' => array() ),
	'.com'   => array( 'register' => array( 1 => 12.99 ), 'renew' => array( 1 => 14.99 ), 'transfer' => array( 1 => 11.99 ) ),
	'.ca'    => array( 'register' => array( 1 => 13.5 ), 'renew' => array( 1 => 13.5 ), 'transfer' => array( 1 => 13.5 ) ),
	'.co.uk' => array( 'register' => array( 1 => 9.0 ), 'renew' => array(), 'transfer' => array() ),
	'.io'    => array( 'register' => array( 1 => 45.0 ), 'renew' => array( 1 => 45.0 ), 'transfer' => array() ),
	'.dead'  => array( 'register' => array(), 'renew' => array( 1 => 9.0 ), 'transfer' => array() ),
);
$er = db_dr_extension_rows( $ep, array( '.com', '.ca' ) );
check( 'extensions: popular first in their order, then generic, then country (.io is a country code)', array( '.com', '.ca', '.xyz', '.co.uk', '.io' ) === array_column( $er, 'tld' ) && 'country' === $er[3]['group'] && 'generic' === $er[2]['group'] );
check( 'extensions: no register price, no row; missing prices are null', 5 === count( $er ) && null === $er[3]['renew'] && null === $er[2]['transfer'] && 11.99 === $er[0]['transfer'] );

// ---- Bulk search and name generator.
$bn = db_dr_bulk_names( "acme\nacme.ca, https://www.Zeta.io/x  bad_name  acme", '.com', 50 );
check( 'bulk: words get .com, addresses reduced, duplicates and bad names dropped', array( 'acme.com', 'acme.ca', 'zeta.io' ) === $bn['names'] && array( 'bad_name.com' ) === $bn['invalid'] );
check( 'bulk: cap', 2 === count( db_dr_bulk_names( 'a1 b2 c3', '.com', 2 )['names'] ) && db_dr_bulk_names( 'a1 b2 c3', '.com', 2 )['more'] );
$ni = db_dr_name_ideas( 'Green Coffee for the city', 48 );
check( 'name ideas: joined words first, stop words left out, 3 to 20 letters, no repeats', 'greencoffeecity' === $ni[0] && in_array( 'coffeegreen', $ni, true ) && in_array( 'greenhq', $ni, true ) && in_array( 'trygreen', $ni, true ) && count( $ni ) === count( array_unique( $ni ) ) && count( $ni ) <= 48 && ! array_filter( $ni, function ( $n ) { return strlen( $n ) < 3 || strlen( $n ) > 20 || false !== strpos( $n, 'the' . 'for' ); } ) );
check( 'name ideas: nothing for nothing, same input same ideas', array() === db_dr_name_ideas( '?? !!' ) && db_dr_name_ideas( 'bakery' ) === db_dr_name_ideas( 'bakery' ) && in_array( 'bakery', db_dr_name_ideas( 'bakery' ), true ) );

// ---- Branded e-mails from plain text.
$th = db_dr_text_to_html( "Good news: a.com is <registered>.\n\nIn your cart:\n- a.com\n- b.ca\n\nFinish your order:\nhttps://x.test/register-a-domain/?view=cart&restore=5.\n\n- one\n- two" );
check( 'e-mail html: paragraphs, escaped text, lists, line breaks', false !== strpos( $th, '<p>Good news: a.com is &lt;registered&gt;.</p>' ) && false !== strpos( $th, '<p>In your cart:</p><ul><li>a.com</li><li>b.ca</li></ul>' ) && false !== strpos( $th, '<ul><li>one</li><li>two</li></ul>' ) && false !== strpos( $th, 'Finish your order:<br>' ) );
check( 'e-mail html: https links clickable without the closing full stop', false !== strpos( $th, '<a href="https://x.test/register-a-domain/?view=cart&amp;restore=5">https://x.test/register-a-domain/?view=cart&amp;restore=5</a>.' ) );
check( 'e-mail html: no link for http or script-looking text', false === strpos( db_dr_text_to_html( 'http://x.test javascript:alert(1)' ), '<a ' ) );


// ---- Sales e-mails: expired names, monthly list, search follow-up, sellers.
$D = 86400;
check( 'expired: nothing on the day, then notes after 1, 7 and 20 days', 0 === db_dr_expired_stage( 1000000, 0, 1000000 + 3600 ) && 1 === db_dr_expired_stage( 1000000, 0, 1000000 + $D ) && 2 === db_dr_expired_stage( 1000000, 1, 1000000 + 8 * $D ) && 3 === db_dr_expired_stage( 1000000, 0, 1000000 + 21 * $D ) );
check( 'expired: a note is not repeated, none after 30 days or without a date', 0 === db_dr_expired_stage( 1000000, 1, 1000000 + 3 * $D ) && 0 === db_dr_expired_stage( 1000000, 0, 1000000 + 31 * $D ) && 0 === db_dr_expired_stage( 0, 0, 1000000 ) );
$xc = db_dr_expired_copy( 1, 'acme.com', '3 May 2027' );
$xr = db_dr_expired_copy( 2, 'acme.com', '3 May 2027', 'Redemption' );
check( 'expired copy: names the domain and date, no prices or day counts promised', false !== strpos( $xc[0], 'acme.com' ) && false !== strpos( $xc[1], '3 May 2027' ) && ! preg_match( '/\$|\d+ days/', $xc[1] . db_dr_expired_copy( 3, 'a.com', 'x' )[1] ) );
check( 'expired copy: redemption says a restore fee applies and asks to reply', false !== strpos( $xr[1], 'restore fee' ) && false !== strpos( $xr[1], 'Reply' ) );
$soon = db_dr_expiring_soon(
	array(
		array( 'domain' => 'late.com', 'exp' => 5000000 + 80 * $D, 'autorenew' => true, 'status' => 'Active' ),
		array( 'domain' => 'soon.com', 'exp' => 5000000 + 10 * $D, 'autorenew' => false, 'status' => 'Active' ),
		array( 'domain' => 'far.com', 'exp' => 5000000 + 100 * $D, 'autorenew' => true, 'status' => 'Active' ),
		array( 'domain' => 'gone.com', 'exp' => 5000000 - $D, 'autorenew' => true, 'status' => 'Active' ),
		array( 'domain' => 'pending.com', 'exp' => 5000000 + 5 * $D, 'autorenew' => true, 'status' => 'Pending' ),
	),
	5000000
);
check( 'expiring soon: active names inside 90 days, soonest first', array( 'soon.com', 'late.com' ) === array_column( $soon, 'domain' ) );
$dg = db_dr_expiring_digest( $soon, 'https://x.test/my' );
check( 'monthly list: counts, auto-renew state per name, link', 0 === strpos( $dg[0], '2 of your domains' ) && false !== strpos( $dg[1], 'soon.com' ) && false !== strpos( $dg[1], '(auto-renew is off)' ) && false !== strpos( $dg[1], '(renews automatically)' ) && false !== strpos( $dg[1], '1 of them will not renew by itself' ) && false !== strpos( $dg[1], 'https://x.test/my' ) );
check( 'monthly list: not for a single name', array( '', '' ) === db_dr_expiring_digest( array_slice( $soon, 0, 1 ), 'u' ) );
check( 'search follow-up: a day after the search, within three days', ! db_dr_search_followup_due( 1000, 0, 1000 + 3600 ) && db_dr_search_followup_due( 1000, 0, 1000 + $D ) && ! db_dr_search_followup_due( 1000, 0, 1000 + 4 * $D ) );
check( 'search follow-up: once per search, at most one in 14 days', ! db_dr_search_followup_due( 1000, 1000 + $D, 1000 + 2 * $D ) && ! db_dr_search_followup_due( 1000 + 5 * $D, 1000 + $D, 1000 + 6 * $D ) && db_dr_search_followup_due( 1000 + 20 * $D, 1000 + $D, 1000 + 21 * $D ) );
check( 'search follow-up: first free name, never a premium or taken one', 'acme.ca' === db_dr_search_first_free( array( 'results' => array( array( 'domain' => 'acme.com', 'status' => 'premium' ), array( 'domain' => 'acme.net', 'status' => 'taken' ), array( 'domain' => 'Acme.ca', 'status' => 'available' ) ) ) ) && '' === db_dr_search_first_free( array() ) );
$so = db_dr_seller_offer_copy( 1, 'https://x.test/t', 'https://x.test/r' );
check( 'seller note: singular count, both links, no supplier name', false !== strpos( $so[1], 'You list 1 domain name for sale' ) && false !== strpos( $so[1], 'https://x.test/t' ) && false !== strpos( $so[1], 'https://x.test/r' ) && '' === db_dr_brand_leak( $so[1] ) );

// ---- Search box suggestions while typing.
$ta = db_dr_typeahead( 'Acme', array( '.com', '.net', 'ca', '.co' ) );
check( 'typeahead: a word gets the extensions in order', 'acme' === $ta['sld'] && array( 'acme.com', 'acme.net', 'acme.ca', 'acme.co' ) === $ta['names'] );
check( 'typeahead: a started extension comes first', array( 'acme.com', 'acme.ca', 'acme.co', 'acme.net' ) === db_dr_typeahead( 'acme.c', array( '.com', '.net', '.ca', '.co' ) )['names'] );
check( 'typeahead: a full extension we do not list is kept first', 'acme.io' === db_dr_typeahead( 'https://www.acme.io/page', array( '.com' ) )['names'][0] );
check( 'typeahead: words are joined, odd characters dropped, cap applied', array( 'acmeshop.com', 'acmeshop.net' ) === db_dr_typeahead( ' acme  shop! ', array( '.com', '.net', '.org' ), 2 )['names'] );
check( 'typeahead: nothing for one letter or no letters', array() === db_dr_typeahead( 'a', array( '.com' ) )['names'] && array() === db_dr_typeahead( '?? !!', array( '.com' ) )['names'] );
check( 'typeahead: markup never survives', ! preg_match( '/[<>"\']/', implode( '', db_dr_typeahead( '<b>x"y\'z</b>', array( '.com' ) )['names'] ) ) );

// ---- My domains portfolio.
$now = strtotime( '2027-01-01 00:00:00 UTC' );
$pf  = db_dr_portfolio(
	array(
		array( 'domain' => 'a.com', 'status' => 'Active', 'expirydate' => '2027-01-11', 'autorenew' => true ),
		array( 'domain' => 'b.com', 'status' => 'Active', 'expirydate' => '2027-06-01', 'autorenew' => false ),
		array( 'domain' => 'c.com', 'status' => 'Expired', 'expirydate' => '2026-12-20', 'autorenew' => false ),
		array( 'domain' => 'd.com', 'status' => 'Pending', 'expirydate' => '0000-00-00', 'autorenew' => true ),
	),
	$now
);
check( 'portfolio: totals, expiring in 30 days, auto-renew off (active only), expired', 4 === $pf['total'] && 1 === $pf['soon'] && 1 === $pf['off'] && 1 === $pf['expired'] );
check( 'portfolio: days per name, none without a date', 10 === $pf['rows'][0]['days'] && -12 === $pf['rows'][2]['days'] && null === $pf['rows'][3]['days'] && $pf['rows'][0]['soon'] && ! $pf['rows'][2]['soon'] );
check( 'days label', 'in 10 days' === db_dr_days_label( 10 ) && 'today' === db_dr_days_label( 0 ) && '1 day ago' === db_dr_days_label( -1 ) && '' === db_dr_days_label( null ) );

// ---- Page heading per view.
check( 'heading: each view names itself, the plain page keeps its title', 'Your cart' === db_dr_view_heading( 'cart' ) && 'My domains' === db_dr_view_heading( 'domains' ) && '' === db_dr_view_heading( '' ) && '' === db_dr_view_heading( 'bogus' ) );
check( 'heading: search results name the search, trimmed and capped', 'Results for bright coffee' === db_dr_view_heading( '', "  bright \n coffee " ) && 72 === mb_strlen( db_dr_view_heading( '', str_repeat( 'a', 90 ) ) ) );

// ---- 9 Dec 2026: supplier architecture, section 7 step 4 (AcceptOrder after the payment is recorded)
check( 'AcceptOrder is allowed and never retried', '' === db_dr_command_policy( 'AcceptOrder', true ) && ! db_dr_may_retry( 'AcceptOrder' ) );
check( 'AcceptOrder is refused while selling is off', '' !== db_dr_command_policy( 'AcceptOrder', false ) );
$ap = db_dr_accept_order_params( '4410' );
check( 'AcceptOrder params: order, registrar, setup, no WHMCS e-mail', 4410 === $ap['orderid'] && 1 === $ap['sendregistrar'] && 1 === $ap['autosetup'] && 0 === $ap['sendemail'] );
check( 'AcceptOrder success is accepted', 'accepted' === db_dr_accept_order_outcome( array( 'result' => 'success' ) ) );
check( 'AcceptOrder on an order WHMCS already accepted is a success', 'already' === db_dr_accept_order_outcome( new WP_Error( 'db_dr_whmcs_error', 'Order Status is not Pending' ) ) && 'already' === db_dr_accept_order_outcome( new WP_Error( 'x', 'Order already accepted' ) ) );
check( 'AcceptOrder other errors are failures', 'failed' === db_dr_accept_order_outcome( new WP_Error( 'x', 'Order ID Not Found' ) ) );
$reg  = array( 'lines' => array( array( 'd' => 'acme.com', 'y' => 1, 'p' => 0 ), array( 'd' => 'acme.ca', 'y' => 2, 'p' => 1 ) ) );
$mix  = array( 'lines' => array( array( 'd' => 'acme.com', 'y' => 1, 'p' => 0 ), array( 'k' => 't', 'd' => 'old.com' ) ) );
check( 'AcceptOrder is sent for a registration-only order', db_dr_should_accept_order( $reg, true, 4410 ) );
check( 'AcceptOrder is never sent when a transfer is in the order', ! db_dr_should_accept_order( $mix, true, 4410 ) && ! db_dr_should_accept_order( array( 'lines' => array( array( 'k' => 't', 'd' => 'old.com' ) ) ), true, 4410 ) );
check( 'AcceptOrder is not sent when switched off, without an order ID, or for an empty cart', ! db_dr_should_accept_order( $reg, false, 4410 ) && ! db_dr_should_accept_order( $reg, true, 0 ) && ! db_dr_should_accept_order( array( 'lines' => array() ), true, 4410 ) && ! db_dr_should_accept_order( null, true, 4410 ) );
check( 'AcceptOrder setting defaults on', true === db_dr_default_settings()['accept_order'] );
list( $ips, $ipe ) = db_dr_parse_ip_list( "203.0.113.9, 2001:db8::1\n203.0.113.9" );
check( 'webhook IP list: valid, de-duplicated', array( '203.0.113.9', '2001:db8::1' ) === $ips && '' === $ipe );
list( $ips2, $ipe2 ) = db_dr_parse_ip_list( '203.0.113.9, not-an-ip' );
check( 'webhook IP list: a bad address is refused', array() === $ips2 && '' !== $ipe2 );
list( $sv ) = db_dr_validate_settings( array( 'accept_order_f' => '1', 'webhook_ips' => '198.51.100.7' ), db_dr_default_settings() );
check( 'settings: unchecked AcceptOrder box turns it off, IP saved', false === $sv['accept_order'] && '198.51.100.7' === $sv['webhook_ips'] );

// ---- 9 Dec 2026: signed WHMCS events (supplier architecture, section 17)
$sec  = 'test-secret-0123456789abcdef-current';
$old  = 'test-secret-0123456789abcdef-previous';
$now  = 1796800000;
$body = '{"event_id":"7f3c2b9e-0b1d-4e1a-9a52-1c2f6d0f8e11","type":"invoice.created","occurred_at":"2026-12-09T06:00:12Z","attempt":1,"whmcs":{"client_id":2201,"invoice_id":9871}}';
$sig  = hash_hmac( 'sha256', $now . '.' . $body, $sec );
check( 'webhook: signature is HMAC-SHA256 of timestamp.body in lower-case hex', $sig === db_dr_wh_signature( $sec, (string) $now, $body ) && 64 === strlen( $sig ) && $sig === strtolower( $sig ) );
check( 'webhook: a valid request passes', '' === db_dr_wh_verify( array( $sec ), (string) $now, $sig, $body, $now ) );
check( 'webhook: upper-case hex is accepted', '' === db_dr_wh_verify( array( $sec ), (string) $now, strtoupper( $sig ), $body, $now ) );
check( 'webhook: the previous secret is accepted during rotation', '' === db_dr_wh_verify( array( $sec, $old ), (string) $now, hash_hmac( 'sha256', $now . '.' . $body, $old ), $body, $now ) );
check( 'webhook: a wrong secret is refused', 'bad_signature' === db_dr_wh_verify( array( $sec ), (string) $now, hash_hmac( 'sha256', $now . '.' . $body, 'another-secret-0123456789' ), $body, $now ) );
check( 'webhook: a changed body is refused', 'bad_signature' === db_dr_wh_verify( array( $sec ), (string) $now, $sig, str_replace( '9871', '9872', $body ), $now ) );
check( 'webhook: a changed timestamp is refused', 'bad_signature' === db_dr_wh_verify( array( $sec ), (string) ( $now + 1 ), $sig, $body, $now + 1 ) );
check( 'webhook: 5 minutes old is fine, 301 seconds is stale (replay)', '' === db_dr_wh_verify( array( $sec ), (string) $now, $sig, $body, $now + 300 ) && 'stale' === db_dr_wh_verify( array( $sec ), (string) $now, $sig, $body, $now + 301 ) && 'stale' === db_dr_wh_verify( array( $sec ), (string) $now, $sig, $body, $now - 301 ) );
check( 'webhook: no secret configured refuses everything', 'no_secret' === db_dr_wh_verify( array(), (string) $now, $sig, $body, $now ) );
check( 'webhook: a bad timestamp is refused', 'bad_timestamp' === db_dr_wh_verify( array( $sec ), 'abc', $sig, $body, $now ) && 'bad_timestamp' === db_dr_wh_verify( array( $sec ), '', $sig, $body, $now ) && 'bad_timestamp' === db_dr_wh_verify( array( $sec ), '-5', $sig, $body, $now ) );
check( 'webhook: an empty or garbage signature is refused', 'bad_signature' === db_dr_wh_verify( array( $sec ), (string) $now, '', $body, $now ) && 'bad_signature' === db_dr_wh_verify( array( $sec ), (string) $now, 'zz', $body, $now ) );
check( 'webhook: only the allowed server address passes', db_dr_wh_ip_allowed( '203.0.113.9', '203.0.113.9, 198.51.100.7' ) && db_dr_wh_ip_allowed( '198.51.100.7', '203.0.113.9, 198.51.100.7' ) && ! db_dr_wh_ip_allowed( '203.0.113.10', '203.0.113.9' ) && db_dr_wh_ip_allowed( '2001:db8:0:0:0:0:0:1', '2001:db8::1' ) );
check( 'webhook: an empty allow-list or a bad address refuses', ! db_dr_wh_ip_allowed( '203.0.113.9', '' ) && ! db_dr_wh_ip_allowed( 'not-an-ip', '203.0.113.9' ) && ! db_dr_wh_ip_allowed( '', '203.0.113.9' ) );
$eid = '7f3c2b9e-0b1d-4e1a-9a52-1c2f6d0f8e11';
list( $ev, $pe ) = db_dr_wh_parse( $body, $eid );
check( 'webhook: a good body is read', is_array( $ev ) && '' === $pe && 'invoice.created' === $ev['type'] && 'renewals' === $ev['kind'] && 2201 === $ev['client_id'] && 9871 === $ev['invoice_id'] && $eid === $ev['event_id'] );
check( 'webhook: the event ID header must match the body', null === db_dr_wh_parse( $body, '00000000-0000-4000-8000-000000000000' )[0] && 'event_id_mismatch' === db_dr_wh_parse( $body, '00000000-0000-4000-8000-000000000000' )[1] );
check( 'webhook: an unknown type, missing ID, bad JSON and an oversize body are refused', 'unknown_type' === db_dr_wh_parse( str_replace( 'invoice.created', 'client.deleted', $body ), $eid )[1] && 'bad_event_id' === db_dr_wh_parse( '{"type":"invoice.created"}', $eid )[1] && 'bad_event_id' === db_dr_wh_parse( 'not json', $eid )[1] && 'bad_event_id' === db_dr_wh_parse( str_replace( $eid, 'not-a-uuid', $body ), 'not-a-uuid' )[1] && 'too_large' === db_dr_wh_parse( str_repeat( 'a', 70000 ), $eid )[1] );
check( 'webhook: ids are whole non-negative numbers, never text', is_int( db_dr_wh_parse( str_replace( '2201', '"1; DROP TABLE x"', $body ), $eid )[0]['client_id'] ) && 0 === db_dr_wh_parse( str_replace( '2201', '"-7"', $body ), $eid )[0]['client_id'] );
check( 'webhook: every type of the contract is known and routed', 14 === count( db_dr_wh_event_types() ) && 'orders' === db_dr_wh_event_types()['domain.registered'] && 'ticket' === db_dr_wh_event_types()['ticket.reply.admin'] && 'client' === db_dr_wh_event_types()['client.updated'] );

// ---- 9 Dec 2026: tax exempt client, circuit breaker (supplier architecture sections 4, 19, 20)
check( 'new WHMCS clients are created tax exempt', 1 === $ac['taxexempt'] );
check( 'breaker: counts timeouts in a row, opens on the fifth, restarts at zero', array( 1, false ) === db_dr_breaker_next( 0, true ) && array( 4, false ) === db_dr_breaker_next( 3, true ) && array( 0, true ) === db_dr_breaker_next( 4, true ) );
check( 'breaker: any answer from WHMCS resets the count', array( 0, false ) === db_dr_breaker_next( 4, false ) );

// ---- 9 Dec 2026: support tickets (supplier architecture, section 13)
check( 'ticket commands: writes are sent once and never repeated, reads may repeat', ! db_dr_may_retry( 'OpenTicket' ) && ! db_dr_may_retry( 'AddTicketReply' ) && ! db_dr_may_retry( 'UpdateTicket' ) && db_dr_may_retry( 'GetTicket' ) && db_dr_may_retry( 'GetTickets' ) && db_dr_may_retry( 'GetSupportDepartments' ) );
$dp = db_dr_parse_depts( "domains: 3: Domains and DNS\nbilling:4\nBad Key: 5\nzero: 0\nletters: abc\n  general : 1 : General <b>questions</b>" );
check( 'departments: key, WHMCS id and label are read; bad lines are dropped', array( 'domains', 'billing', 'general' ) === array_keys( $dp ) && 3 === $dp['domains']['id'] && 'Domains and DNS' === $dp['domains']['label'] && 'Billing' === $dp['billing']['label'] && false === strpos( $dp['general']['label'], '<' ) );
check( 'departments: an empty setting offers none', array() === db_dr_parse_depts( '' ) );
check( 'priority: Normal is Medium, others keep their name, anything else is Medium', 'Medium' === db_dr_ticket_priority( 'Normal' ) && 'Low' === db_dr_ticket_priority( 'Low' ) && 'High' === db_dr_ticket_priority( 'High' ) && 'Medium' === db_dr_ticket_priority( 'Urgent' ) );
check( 'status labels', 'Awaiting support' === db_dr_ticket_status_label( 'Customer-Reply' ) && 'Closed' === db_dr_ticket_status_label( 'Closed' ) && 'In progress' === db_dr_ticket_status_label( 'In Progress' ) && 'Open' === db_dr_ticket_status_label( 'Some custom status' ) );
check( 'reference', 'DBT-000123' === db_dr_ticket_ref( 123 ) && 'DBT-000001' === db_dr_ticket_ref( 0 ) );
list( $tf, $te ) = db_dr_ticket_validate( array( 'dept' => 'domains', 'subject' => "  Name <b>server</b>\n change ", 'message' => "Please help me\r\nchange my name servers.\x01", 'priority' => 'High' ), $dp );
check( 'ticket form: tags and control characters removed, lines kept', ! $te && 'Name server change' === $tf['subject'] && "Please help me\nchange my name servers." === $tf['message'] && 'High' === $tf['priority'] );
list( , $te2 ) = db_dr_ticket_validate( array( 'dept' => 'secret', 'subject' => 'Hi', 'message' => 'short' ), $dp );
check( 'ticket form: unknown department, short subject and short message are refused', 3 === count( $te2 ) );
list( $tf3 ) = db_dr_ticket_validate( array( 'dept' => 'billing', 'subject' => 'A subject here', 'message' => 'A long enough message', 'priority' => 'Urgent' ), $dp );
check( 'ticket form: an unknown priority becomes Normal', 'Normal' === $tf3['priority'] );
$op = db_dr_ticket_open_params( 2201, 3, $tf, 'DBT-000123' );
check( 'OpenTicket: client, department, Medium/High priority, no WHMCS e-mail, reference on the last line', 2201 === $op['clientid'] && 3 === $op['deptid'] && 'High' === $op['priority'] && 1 === $op['noemail'] && "\n\nReference: DBT-000123" === substr( $op["message"], -23 ) );
$rp = db_dr_ticket_reply_params( '77', '2201', 'Thanks' );
check( 'AddTicketReply: ids and message, and NO noemail (support must be told)', 77 === $rp['ticketid'] && 2201 === $rp['clientid'] && ! array_key_exists( 'noemail', $rp ) );
check( 'UpdateTicket close', array( 'ticketid' => 9, 'status' => 'Closed' ) === db_dr_ticket_close_params( 9 ) );
$lst = db_dr_tickets( array( 'tickets' => array( 'ticket' => array( array( 'id' => '41', 'tid' => 'ABC-123', 'userid' => '2201', 'deptid' => '3', 'subject' => 'Name servers', 'status' => 'Answered', 'priority' => 'High', 'date' => '2026-12-09 10:00:00', 'lastreply' => '2026-12-09 12:00:00' ), array( 'noid' => 1 ), 'junk' ) ) ) );
check( 'GetTickets is read into clean rows', 1 === count( $lst ) && 41 === $lst[0]['id'] && 2201 === $lst[0]['userid'] && 'Answered' === $lst[0]['status'] );
$det = db_dr_ticket_detail( array( 'ticketid' => '41', 'userid' => '2201', 'subject' => 'Name servers', 'status' => 'Answered', 'replies' => array( 'reply' => array(
	array( 'replyid' => '0', 'name' => 'Jane', 'message' => 'First message', 'admin' => '', 'date' => '2026-12-09 10:00:00' ),
	array( 'replyid' => '90', 'name' => 'Agent Name', 'message' => 'Host IT Smart set it up in WHMCS.', 'admin' => 'Agent Name', 'date' => '2026-12-09 11:00:00' ),
	array( 'replyid' => '91', 'name' => 'Agent Name', 'message' => 'Anything else?', 'admin' => 'Agent Name', 'date' => '2026-12-09 12:00:00' ),
) ), 'notes' => array( 'note' => array( array( 'message' => 'INTERNAL NOTE' ) ) ) ) );
check( 'GetTicket: replies read, staff shown by our name, supplier name scrubbed, internal notes never read', 3 === count( $det['replies'] ) && 'Domain Brothers support' === $det['replies'][1]['name'] && false === strpos( $det['replies'][1]['message'], 'Host IT Smart' ) && false !== strpos( $det['replies'][1]['message'], 'Domain Brothers' ) && false === strpos( json_encode( $det ), 'INTERNAL NOTE' ) );
check( 'GetTicket: nothing to read gives null', null === db_dr_ticket_detail( array( 'result' => 'success' ) ) );
check( 'new staff reply: the newest one above the last e-mailed ID, once', 91 === db_dr_ticket_new_staff_reply( $det, 0 )['id'] && 91 === db_dr_ticket_new_staff_reply( $det, 90 )['id'] && null === db_dr_ticket_new_staff_reply( $det, 91 ) && null === db_dr_ticket_new_staff_reply( $det, 500 ) );

list( $sd ) = db_dr_validate_settings( array( 'ticket_depts' => "domains:3:Domains and DNS\nbad line\nbilling : 4" ), db_dr_default_settings() );
check( 'settings: support departments are saved in one clean form', "domains: 3: Domains and DNS\nbilling: 4: Billing" === $sd['ticket_depts'] && '' === db_dr_default_settings()['ticket_depts'] );

echo "\n$pass passed, $fail failed\n";
exit( $fail ? 1 : 0 );
