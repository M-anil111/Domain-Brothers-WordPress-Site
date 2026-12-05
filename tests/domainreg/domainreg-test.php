<?php
/**
 * Offline tests for the domain registration rules. Run: php tests/domainreg/domainreg-test.php
 */
define( 'DB_DR_TESTING', 1 );
require __DIR__ . '/../../db-custom-blocks/db-domainreg-lib.php';
$pass = 0; $fail = 0;
function check( $n, $ok ) { global $pass, $fail; if ( $ok ) { $pass++; echo "PASS $n\n"; } else { $fail++; echo "FAIL $n\n"; } }

// Command lists from the build guide.
check( 'exactly 24 allowed commands', 24 === count( db_dr_allowed_commands() ) && 24 === count( array_unique( db_dr_allowed_commands() ) ) );
check( 'never-retry commands are all allowed commands', ! array_diff( db_dr_never_retry_commands(), db_dr_allowed_commands() ) );
check( 'no forbidden command is allowed', ! array_intersect( db_dr_forbidden_commands(), db_dr_allowed_commands() ) );
check( 'payments and orders are never retried', ! db_dr_may_retry( 'AddInvoicePayment' ) && ! db_dr_may_retry( 'AddOrder' ) && ! db_dr_may_retry( 'AddClient' ) && ! db_dr_may_retry( 'DomainRequestEPP' ) );
check( 'reads may be retried', db_dr_may_retry( 'GetCurrencies' ) && db_dr_may_retry( 'DomainWhois' ) && db_dr_may_retry( 'GetInvoice' ) );

// Policy.
foreach ( array( 'DomainRegister', 'DomainRenew', 'DomainTransfer', 'AcceptOrder', 'CancelOrder', 'DeleteClient' ) as $c ) {
	check( "$c is refused even when on", '' !== db_dr_command_policy( $c, true ) );
}
check( 'unknown command is refused', '' !== db_dr_command_policy( 'ModuleCreate', true ) );
check( 'command names are case-sensitive', '' !== db_dr_command_policy( 'getcurrencies', true ) );
check( 'reads run while switched off', '' === db_dr_command_policy( 'GetCurrencies', false ) && '' === db_dr_command_policy( 'DomainWhois', false ) );
check( 'writes are refused while switched off', '' !== db_dr_command_policy( 'AddOrder', false ) && '' !== db_dr_command_policy( 'AddInvoicePayment', false ) );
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

echo "\n$pass passed, $fail failed\n";
exit( $fail ? 1 : 0 );
