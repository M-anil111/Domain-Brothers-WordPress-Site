<?php
/**
 * Offline check: Help Center title tags stay within 60 characters.
 * Run: php tests/hygiene/kb-title-test.php
 */
define( 'ABSPATH', __DIR__ );
function add_action() {}
function add_filter() {}
function get_option( $k, $d = false ) { return $d; }
// Only the pure helper is needed; load it by extracting it from the block.
$src = file_get_contents( dirname( __DIR__, 2 ) . '/db-custom-blocks/db-kb-block.php' );
preg_match( "/if \( ! function_exists\( 'db_kb_fit_title' \) \) \{.*?\n\}\n/s", $src, $m );
eval( $m[0] ); // phpcs:ignore
$pass = 0;
$fail = 0;
function check( $name, $ok ) {
	global $pass, $fail;
	$ok ? $pass++ : $fail++;
	echo ( $ok ? 'PASS ' : 'FAIL ' ) . $name . "\n";
}
check( 'short question keeps the brand suffix', 'What is DNS? | Domain Brothers' === db_kb_fit_title( 'What is DNS?' ) );
$long = 'How do I move my domain from another registrar without losing my e-mail or website for a week?';
$t    = db_kb_fit_title( $long );
check( 'long question fits 60 characters', mb_strlen( $t ) <= 60 );
check( 'long question is cut at a word boundary', false !== strpos( $long, $t ) );
check( 'medium question drops the suffix rather than the words', 'Which DNS records do I need for business e-mail setup now' === db_kb_fit_title( 'Which DNS records do I need for business e-mail setup now' ) );
foreach ( array( 'Buying and payment plans: Questions and Answers', 'Domain tools and SEO: Questions and Answers', 'Selling your domains: Questions and Answers' ) as $c ) {
	check( "category title fits: $c", mb_strlen( db_kb_fit_title( $c ) ) <= 60 );
}
echo "\n$pass passed, $fail failed\n";
exit( $fail ? 1 : 0 );
