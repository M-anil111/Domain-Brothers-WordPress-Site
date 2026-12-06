<?php
/**
 * Offline test for the Action Center list (db_acct_build_actions). Run: php tests/account/actions-test.php
 */
define( 'ABSPATH', '/x/' );
function add_action() {}
require __DIR__ . '/../../db-custom-blocks/db-account-actions-block.php';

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

$now = strtotime( '2026-12-06 12:00:00 UTC' );
$day = function ( $n ) use ( $now ) { return gmdate( 'Y-m-d', $now + $n * 86400 ); };
$url = function ( $d ) { return 'https://x.test/domain/' . $d['id']; };
$domains = array(
	array( 'id' => 1, 'domain' => 'late.com', 'status' => 'Expired', 'expirydate' => $day( -5 ), 'autorenew' => true ),
	array( 'id' => 2, 'domain' => 'soon.com', 'status' => 'Active', 'expirydate' => $day( 10 ), 'autorenew' => false ),
	array( 'id' => 3, 'domain' => 'off.com', 'status' => 'Active', 'expirydate' => $day( 60 ), 'autorenew' => false ),
	array( 'id' => 4, 'domain' => 'fine.com', 'status' => 'Active', 'expirydate' => $day( 60 ), 'autorenew' => true ),
	array( 'id' => 5, 'domain' => 'far.com', 'status' => 'Active', 'expirydate' => $day( 200 ), 'autorenew' => false ),
);
$a = db_acct_build_actions( $domains, 2, $now, array(), $url, 'https://x.test/alerts' );
$keys = array_column( $a, 'key' );
check( 'order: expired, soon, off, alerts', $keys === array( 'exp:late.com', 'soon:soon.com', 'off:off.com', 'alerts' ) );
check( 'fine and far names give nothing', ! in_array( 'off:far.com', $keys, true ) && ! in_array( 'soon:fine.com', $keys, true ) );
check( 'renew link goes to the renew card', substr( $a[0]['url'], -9 ) === '#dbdr-ren' );
check( 'alerts count wording', '2 new alerts' === $a[3]['title'] );
$b = db_acct_build_actions( $domains, 1, $now, array( 'exp:late.com' => $now + 3600, 'alerts' => $now - 1 ), $url, 'u' );
$bk = array_column( $b, 'key' );
check( 'hidden item is removed', ! in_array( 'exp:late.com', $bk, true ) );
check( 'expired hide shows again', in_array( 'alerts', $bk, true ) );
check( 'singular alert', '1 new alert' === $b[ count( $b ) - 1 ]['title'] );
check( 'nothing to do gives empty list', array() === db_acct_build_actions( array(), 0, $now, array(), $url, 'u' ) );
$c = db_acct_build_actions( array( array( 'id' => 9, 'domain' => 'today.com', 'status' => 'Active', 'expirydate' => $day( 0 ), 'autorenew' => true ) ), 0, $now, array(), $url, 'u' );
check( 'expires today wording', 'today.com expires today' === $c[0]['title'] );
echo "$pass passed, $fail failed\n";
exit( $fail ? 1 : 0 );
