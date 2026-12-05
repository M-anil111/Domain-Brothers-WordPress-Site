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

echo "\n$pass passed, $fail failed\n";
exit( $fail ? 1 : 0 );
