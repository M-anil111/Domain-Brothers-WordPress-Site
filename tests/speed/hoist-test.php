<?php
/** Offline test: body <style> blocks move to the head; svg, noscript, script and template styles stay. */
function add_action() {}
function add_filter() {}
$src = file_get_contents( dirname( __DIR__, 2 ) . '/db-custom-blocks/db-delay-block.php' );
preg_match( "/if \( ! function_exists\( 'db_hoist_body_styles' \) \) \{.*?\n\}\n/s", $src, $m );
eval( $m[0] );
preg_match( "/if \( ! function_exists\( 'db_fix_head_body' \) \) \{.*?\n\}\n/s", $src, $m2 );
eval( $m2[0] );
$fails = 0;
function t( $ok, $l ) { global $fails; echo ( $ok ? 'ok   ' : 'FAIL ' ) . $l . "\n"; if ( ! $ok ) { $fails++; } }
$html = '<html><head><style>a{}</style></head><body><p>x</p><style>.f{color:red}</style><svg><style>.s{}</style></svg><noscript><style>.n{}</style></noscript><div><style media="print">.p{}</style></div></body></html>';
$out  = db_hoist_body_styles( $html );
t( strpos( $out, '.f{color:red}' ) < strpos( $out, '</head>' ), 'body style moved into head' );
t( strpos( $out, '.p{}' ) < strpos( $out, '</head>' ) && strpos( $out, 'media="print"' ) !== false, 'nested style with media moved, attribute kept' );
t( strpos( $out, '.s{}' ) > strpos( $out, '<body' ), 'svg style stays' );
t( strpos( $out, '.n{}' ) > strpos( $out, '<body' ), 'noscript style stays' );
t( substr_count( $out, '<style' ) === substr_count( $html, '<style' ), 'no style lost or duplicated' );
t( db_hoist_body_styles( '<p>fragment</p>' ) === '<p>fragment</p>', 'fragment untouched' );
$pad = '<html><head><title>' . str_repeat( 'x', 1200 ) . '</title><meta charset="UTF-8"></head><body id="" class="a"></body></html>';
$fx  = db_fix_head_body( $pad );
t( strpos( $fx, '<meta charset="UTF-8">' ) < 40, 'charset meta moved to the top of the head' );
t( strpos( $fx, 'id=""' ) === false && strpos( $fx, 'class="a"' ) !== false, 'empty body id removed, class kept' );
t( substr_count( $fx, 'charset' ) === 1, 'charset meta not duplicated' );
echo $fails ? "$fails failed\n" : "all passed\n";
exit( $fails ? 1 : 0 );
