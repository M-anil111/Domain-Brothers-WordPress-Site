<?php
/**
 * Offline test for the Deals admin cleaner. Run: php tests/account/notify-test.php
 */
define( 'ABSPATH', '/x/' );
function add_action() {}
function wp_strip_all_tags( $s ) { return strip_tags( (string) $s ); }
require __DIR__ . '/../../db-custom-blocks/db-notify-admin-block.php';
$pass = 0; $fail = 0;
function check( $n, $ok ) { global $pass, $fail; if ( $ok ) { ++$pass; } else { ++$fail; echo "FAIL: $n\n"; } }
$ok = array( 'title' => 'Sale', 'text' => 'Ten names', 'url' => 'https://example.com/x', 'link' => 'Go' );
check( 'complete item kept', 1 === count( db_notify_clean_items( array( $ok ) ) ) );
check( 'missing title dropped', 0 === count( db_notify_clean_items( array( array_merge( $ok, array( 'title' => '' ) ) ) ) ) );
check( 'javascript url dropped', 0 === count( db_notify_clean_items( array( array_merge( $ok, array( 'url' => 'javascript:alert(1)' ) ) ) ) ) );
check( 'html stripped', 'Sale' === db_notify_clean_items( array( array_merge( $ok, array( 'title' => '<b>Sale</b>' ) ) ) )[0]['title'] );
check( 'empty label defaulted', 'Learn more' === db_notify_clean_items( array( array_merge( $ok, array( 'link' => '' ) ) ) )[0]['link'] );
check( 'at most six', 6 === count( db_notify_clean_items( array_fill( 0, 9, $ok ) ) ) );
check( 'non-array input is empty', array() === db_notify_clean_items( 'x' ) );
echo "$pass passed, $fail failed\n";
exit( $fail ? 1 : 0 );
