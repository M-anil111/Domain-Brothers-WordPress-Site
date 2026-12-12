<?php
/** Offline tests for db-category-intro-block.php. Run: php tests/hygiene/catintro-test.php */
define( 'ABSPATH', '/' );
function add_action() {}
function home_url( $p = '' ) { return 'https://example.test' . $p; }
function esc_html( $s ) { return htmlspecialchars( $s, ENT_QUOTES ); }
function esc_url( $s ) { return htmlspecialchars( $s, ENT_QUOTES ); }
require __DIR__ . '/../../db-custom-blocks/db-category-intro-block.php';
$pass = 0; $fail = 0;
function check( $n, $ok ) { global $pass, $fail; if ( $ok ) { $pass++; echo "PASS $n\n"; } else { $fail++; echo "FAIL $n\n"; } }
$h = db_catintro_html( 'Food & Drinks', 12, array( 'Business' => 'https://example.test/domain-category/business/', 'Travel' => 'https://example.test/domain-category/travel/' ), 'https://example.test/help/buying-and-payment-plans/' );
check( 'phrase used at least 4 times', substr_count( strtolower( $h ), 'food &amp; drinks domains for sale' ) + substr_count( strtolower( $h ), 'food &amp; drinks domains' ) >= 4 );
check( 'name is escaped', false === strpos( $h, 'Food & Drinks' ) );
check( 'links to related categories', false !== strpos( $h, '/domain-category/business/' ) && false !== strpos( $h, '/domain-category/travel/' ) );
check( 'links to payment plan help and request form', false !== strpos( $h, '/help/buying-and-payment-plans/' ) && false !== strpos( $h, '/request/build-this-domain/' ) );
$words = str_word_count( strip_tags( $h ) );
check( "between 100 and 220 words ($words)", $words >= 100 && $words <= 220 );
$in = '<header><h1 class="page-title" style="margin-left: 100px;">Business Names &mdash; <span>76 Domains</span></h1></header>';
check( 'theme H1 rewritten', false !== strpos( db_catintro_fix_h1( $in ), '>Business Domains for Sale &mdash; <span>76 Domains</span>' ) );
check( 'other H1 untouched', '<h1>Our Names &mdash; x</h1>' === db_catintro_fix_h1( '<h1>Our Names &mdash; x</h1>' ) );
echo "\n$pass passed, $fail failed\n";
exit( $fail ? 1 : 0 );
