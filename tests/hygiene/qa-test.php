<?php
/** Offline tests for published questions (db-qa-admin-block.php + db-kb-block.php). Run: php tests/hygiene/qa-test.php */

define( 'ABSPATH', '/' );
class WP_Error { public $c; public $m; function __construct( $c, $m ) { $this->c = $c; $this->m = $m; } function get_error_message() { return $this->m; } }
function is_wp_error( $x ) { return $x instanceof WP_Error; }
function add_action() {}
function add_filter() {}
function wp_strip_all_tags( $s ) { return strip_tags( $s ); }
function wp_kses_post( $s ) { return strip_tags( $s, '<p><a><ul><li><strong><em><br>' ); }
function sanitize_title( $s ) { return trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( $s ) ), '-' ); }
function home_url( $p = '' ) { return 'https://example.test' . $p; }
function gmdate_stub() {}
$GLOBALS['opts'] = array();
function get_option( $k, $d = false ) { return $GLOBALS['opts'][ $k ] ?? $d; }
function update_option( $k, $v, $a = null ) { $GLOBALS['opts'][ $k ] = $v; return true; }
require __DIR__ . '/../../db-custom-blocks/db-kb-block.php';
require __DIR__ . '/../../db-custom-blocks/db-qa-admin-block.php';

$pass = 0; $fail = 0;
function check( $name, $ok ) { global $pass, $fail; if ( $ok ) { $pass++; echo "PASS $name\n"; } else { $fail++; echo "FAIL $name\n"; } }

check( 'too short an answer is refused', is_wp_error( db_qa_publish( 'How do I pause my plan?', 'No.', 'ssl-certificates' ) ) );
check( 'unknown category is refused', is_wp_error( db_qa_publish( 'How do I pause my plan?', str_repeat( 'Answer text. ', 6 ), 'nope' ) ) );
$slug = db_qa_publish( 'How do I pause my payment plan?', '<p>Write to us before the due date and a broker will move the next payment. <script>x()</script></p>', 'buying-and-payment-plans' );
check( 'publish returns a slug', is_string( $slug ) && '' !== $slug );
$u = $GLOBALS['opts']['db_kb_user'];
check( 'script tag removed from the answer', 1 === count( $u ) && false === strpos( $u[0]['a'], '<script' ) );
check( 'stored record has no personal fields', ! isset( $u[0]['email'], $u[0]['name'] ) );
$slug2 = db_qa_publish( 'How do I pause my payment plan?', '<p>Second answer for the same question, long enough to pass.</p>', 'buying-and-payment-plans' );
check( 'same question gets a different slug', $slug2 !== $slug );
echo "\n$pass passed, $fail failed\n";
exit( $fail ? 1 : 0 );
