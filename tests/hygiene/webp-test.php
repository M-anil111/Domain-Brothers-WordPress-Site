<?php
/** Offline tests for db-webp-block.php helpers. Run: php tests/hygiene/webp-test.php */
define( 'ABSPATH', '/' );
function add_action() {}
function add_filter() {}
require __DIR__ . '/../../db-custom-blocks/db-webp-block.php';
$pass = 0; $fail = 0;
function check( $n, $ok ) { global $pass, $fail; if ( $ok ) { $pass++; echo "PASS $n\n"; } else { $fail++; echo "FAIL $n\n"; } }
$U = 'https://example.test/wp-content/uploads'; $D = '/var/www/wp-content/uploads';
$have = array( $D . '/2024/04/a.webp' => true, $D . '/2024/04/a-300x200.webp' => true, $D . '/2024/04/b.webp' => true );
$ex   = function ( $p ) use ( $have ) { return isset( $have[ $p ] ); };
check( 'jpg with a copy becomes webp', $U . '/2024/04/a.webp' === db_webp_swap_url( $U . '/2024/04/a.jpg', $U, $D, $ex ) );
check( 'png with a copy becomes webp', $U . '/2024/04/b.webp' === db_webp_swap_url( $U . '/2024/04/b.png', $U, $D, $ex ) );
check( 'no copy: unchanged', $U . '/2024/04/c.jpg' === db_webp_swap_url( $U . '/2024/04/c.jpg', $U, $D, $ex ) );
check( 'other host: unchanged', 'https://cdn.test/a.jpg' === db_webp_swap_url( 'https://cdn.test/a.jpg', $U, $D, $ex ) );
check( 'gif and svg unchanged', $U . '/x.gif' === db_webp_swap_url( $U . '/x.gif', $U, $D, $ex ) );
check( 'query string kept', $U . '/2024/04/a.webp?v=2' === db_webp_swap_url( $U . '/2024/04/a.jpg?v=2', $U, $D, $ex ) );
check( 'path tricks refused', $U . '/../a.jpg' === db_webp_swap_url( $U . '/../a.jpg', $U, $D, $ex ) );
$h = '<img src="' . $U . '/2024/04/a.jpg" srcset="' . $U . '/2024/04/a-300x200.jpg 300w, ' . $U . '/2024/04/a.jpg 600w, ' . $U . '/2024/04/zz.jpg 900w" alt="x">';
$o = db_webp_swap_html( $h, $U, $D, $ex );
check( 'src swapped', false !== strpos( $o, 'src="' . $U . '/2024/04/a.webp"' ) );
check( 'srcset: both copies swapped, width kept', false !== strpos( $o, 'a-300x200.webp 300w' ) && false !== strpos( $o, 'a.webp 600w' ) );
check( 'srcset: entry without a copy stays', false !== strpos( $o, 'zz.jpg 900w' ) );
check( 'html without uploads is untouched', '<p>hi</p>' === db_webp_swap_html( '<p>hi</p>', $U, $D, $ex ) );
check( 'sibling name', '/a/b.webp' === db_webp_sibling( '/a/b.JPEG' ) && '' === db_webp_sibling( '/a/b.gif' ) );
$T = 'https://example.test/wp-content/themes/DomainFolio/assets/images'; $C = 'https://example.test/wp-content/plugins/db-custom-blocks/assets/theme-webp';
$o = db_webp_swap_theme_html( '<img src="' . $T . '/service1.png"><img src="' . $T . '/other.png"><img src="' . $T . '/unused_domain.jpg">', $T, $C, array( 'service1', 'unused_domain' ) );
check( 'theme png swapped for the bundled copy', false !== strpos( $o, $C . '/service1.webp' ) );
check( 'theme jpg swapped for the bundled copy', false !== strpos( $o, $C . '/unused_domain.webp' ) );
check( 'theme image without a copy stays', false !== strpos( $o, $T . '/other.png' ) );
check( 'page without theme images untouched', '<p>x</p>' === db_webp_swap_theme_html( '<p>x</p>', $T, $C, array( 'service1' ) ) );
echo "\n$pass passed, $fail failed\n";
exit( $fail ? 1 : 0 );
