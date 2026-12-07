<?php
/** Offline tests for db-chat-block.php helpers. Run: php tests/hygiene/chat-test.php */
define( 'ABSPATH', '/' );
function add_action() {}
function wp_parse_url( $u, $c = -1 ) { return parse_url( $u, $c ); }
function home_url( $p = '' ) { return 'https://example.test' . $p; }
$GLOBALS['opts'] = array();
function get_option( $k, $d = false ) { return $GLOBALS['opts'][ $k ] ?? $d; }
function db_is_staging_host() { return $GLOBALS['stg']; }
require __DIR__ . '/../../db-custom-blocks/db-chat-block.php';
$pass = 0; $fail = 0;
function check( $n, $ok ) { global $pass, $fail; if ( $ok ) { $pass++; echo "PASS $n\n"; } else { $fail++; echo "FAIL $n\n"; } }
$GLOBALS['stg'] = true;  check( 'on by default on staging', db_chat_on() );
$GLOBALS['stg'] = false; check( 'off by default on production', ! db_chat_on() );
$GLOBALS['opts']['db_chat_on'] = '1'; check( 'switch 1 turns it on anywhere', db_chat_on() );
$GLOBALS['opts']['db_chat_on'] = '0'; $GLOBALS['stg'] = true; check( 'switch 0 turns it off on staging', ! db_chat_on() );
foreach ( array( '/checkout/', '/cart', '/make-an-offer/?domain=x.com', '/register-a-domain/?view=cart', '/register-a-domain/?a=1&view=checkout' ) as $u ) {
	check( "hidden on $u", db_chat_hidden_here( $u ) );
}
foreach ( array( '/', '/help/', '/register-a-domain/?q=abc', '/hosting/shared/', '/checkout-tips/' ) as $u ) {
	check( "shown on $u", ! db_chat_hidden_here( $u ) );
}
$slugs = array_column( db_chat_form_map(), 1 );
check( 'every mapped form is unique to one rule or valid slug', count( $slugs ) === count( array_unique( $slugs ) ) );
echo "\n$pass passed, $fail failed\n";
exit( $fail ? 1 : 0 );
