<?php
/**
 * Offline test for the step-up key. Run: php tests/account/security-test.php
 */
define( 'ABSPATH', '/x/' );
function add_action() {}
require __DIR__ . '/../../db-custom-blocks/db-account-security-block.php';

$pass = 0;
$fail = 0;
function check( $name, $ok ) {
	global $pass, $fail;
	if ( $ok ) {
		++$pass;
	} else {
		++$fail;
		echo "FAIL: $name\n";
	}
}

$t1 = str_repeat( 'a', 64 );
$t2 = str_repeat( 'b', 64 );
check( 'valid token gives a key', 0 === strpos( db_acct_stepup_key( $t1 ), 'db_stepup_' ) );
check( 'key is stable', db_acct_stepup_key( $t1 ) === db_acct_stepup_key( $t1 ) );
check( 'keys differ per token', db_acct_stepup_key( $t1 ) !== db_acct_stepup_key( $t2 ) );
check( 'key does not contain the token', false === strpos( db_acct_stepup_key( $t1 ), $t1 ) );
check( 'empty token gives no key', '' === db_acct_stepup_key( '' ) );
check( 'short token gives no key', '' === db_acct_stepup_key( 'abc' ) );
check( 'non-hex token gives no key', '' === db_acct_stepup_key( str_repeat( 'z', 64 ) ) );
check( 'key fits a transient name', strlen( db_acct_stepup_key( $t1 ) ) <= 45 );
echo "$pass passed, $fail failed\n";
exit( $fail ? 1 : 0 );
