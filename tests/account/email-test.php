<?php
/** Offline tests for the sign-in e-mail change rules. Run: php tests/account/email-test.php */
define( 'ABSPATH', __DIR__ );
require dirname( __DIR__, 2 ) . '/db-custom-blocks/db-account-email-block.php';
$fails = 0;
function t( $ok, $l ) { global $fails; echo ( $ok ? 'ok   ' : 'FAIL ' ) . $l . "\n"; if ( ! $ok ) { $fails++; } }

t( db_ace_validate( 'a@x.com', 'b@x.com', true ) === '', 'a different valid address is accepted' );
t( db_ace_validate( 'a@x.com', 'A@X.com ', true ) !== '', 'same address in other case is refused' );
t( db_ace_validate( 'a@x.com', 'nope', false ) !== '', 'invalid format refused' );
t( db_ace_validate( 'a@x.com', '', true ) !== '', 'empty refused' );
t( db_ace_validate( 'a@x.com', str_repeat( 'a', 200 ) . '@x.com', true ) !== '', 'longer than the column refused' );
t( db_ace_mask( 'jay@example.com' ) === 'j***@example.com', 'mask hides the name' );

$salt = 'salt';
$h    = db_ace_hash( '123456', 'a@x.com', 'b@x.com', $salt );
t( $h === db_ace_hash( '123 456', 'A@x.com', 'B@x.com', $salt ), 'hash ignores spaces and case' );
t( $h !== db_ace_hash( '123456', 'a@x.com', 'c@x.com', $salt ), 'a code is bound to the new address' );
t( $h !== db_ace_hash( '123456', 'z@x.com', 'b@x.com', $salt ), 'a code is bound to the old address' );

$p = array( 'new' => 'b@x.com', 'hash' => $h, 'exp' => 2000, 'tries' => 0 );
t( db_ace_check( $p, '123456', 'a@x.com', 1000, $salt ) === 'ok', 'right code ok' );
t( db_ace_check( $p, '000000', 'a@x.com', 1000, $salt ) === 'wrong', 'wrong code refused' );
t( db_ace_check( $p, '123456', 'a@x.com', 3000, $salt ) === 'expired', 'expired code refused' );
t( db_ace_check( array_merge( $p, array( 'tries' => 5 ) ), '123456', 'a@x.com', 1000, $salt ) === 'locked', 'five wrong tries lock it, even for the right code' );
t( db_ace_check( false, '123456', 'a@x.com', 1000, $salt ) === 'none', 'no pending change' );
t( db_ace_check( $p, '123456', 'other@x.com', 1000, $salt ) === 'wrong', 'a different signed-in address cannot use the code' );

t( preg_match( '/^db_ace_[0-9a-f]{32}$/', db_ace_key( str_repeat( 'a', 64 ) ) ) === 1, 'key from a session token' );
t( db_ace_key( 'bad' ) === '', 'bad token gives no key' );

$map = db_ace_tables( 'wp_', 'wp_db_orders', 'wp_db_deals' );
t( 'email' === $map['wp_db_dr_clients'] && 'email' === $map['wp_db_wl_items'] && 'email' === $map['wp_db_accounts'], 'client link, wishlist and account rows move' );
t( 'buyer_email' === $map['wp_db_orders'] && 'buyer_email' === $map['wp_db_deals'], 'orders and offers move' );
t( ! isset( db_ace_tables( 'wp_' )['wp_db_orders'] ), 'orders skipped when not installed' );
echo $fails ? "\n$fails failed\n" : "\nall passed\n";
exit( $fails ? 1 : 0 );
