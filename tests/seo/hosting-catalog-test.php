<?php
/**
 * Offline checks for the hosting and SSL catalog pages: focus keyword at least five times in the
 * visible text, meta description length, no banned words, related links resolve.
 * Run: php tests/seo/hosting-catalog-test.php
 */
define( 'ABSPATH', __DIR__ );
$GLOBALS['fails'] = 0;
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $s ) { return esc_html( $s ); }
function esc_url( $s ) { return (string) $s; }
function home_url( $p = '/' ) { return 'https://example.test' . $p; }
function apply_filters( $t, $v ) { return $v; }
function add_action() {}
function add_filter() {}
function wp_json_encode( $v, $f = 0 ) { return json_encode( $v, $f ); }
require dirname( __DIR__, 2 ) . '/db-custom-blocks/db-hosting-catalog-block.php';

function check( $ok, $label ) {
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $label . "\n";
	if ( ! $ok ) {
		$GLOBALS['fails']++;
	}
}

$pages = db_hc_pages();
$seo   = db_hc_seo();
check( count( $pages ) === count( $seo ), 'every page has SEO data' );
foreach ( $pages as $slug => $p ) {
	$kw   = $seo[ $slug ]['kw'];
	$text = html_entity_decode( strip_tags( db_hc_body( $slug ) ) );
	$n    = substr_count( strtolower( $text ), strtolower( $kw ) );
	check( $n >= 5, "$slug: focus keyword '$kw' appears $n times in the body (need 5)" );
	check( stripos( $p['title'] . $seo[ $slug ]['meta'], $kw ) !== false || stripos( $seo[ $slug ]['meta'], explode( ' ', $kw )[0] ) !== false, "$slug: keyword in title or meta" );
	check( strlen( $seo[ $slug ]['meta'] ) <= 160 && strlen( $seo[ $slug ]['meta'] ) >= 70, "$slug: meta description length " . strlen( $seo[ $slug ]['meta'] ) );
	check( ! preg_match( '/india|host it smart|whmcs|resellerclub/i', $text . $seo[ $slug ]['meta'] ), "$slug: no banned words" );
	foreach ( $seo[ $slug ]['related'] ?? array() as $r ) {
		check( isset( $pages[ $r ] ), "$slug: related page $r exists" );
	}
	check( substr_count( db_hc_body( $slug ), '<h1' ) === 1, "$slug: body has exactly one h1 (its own header)" );
}
echo $GLOBALS['fails'] ? "\n{$GLOBALS['fails']} failed\n" : "\nall passed\n";
exit( $GLOBALS['fails'] ? 1 : 0 );
