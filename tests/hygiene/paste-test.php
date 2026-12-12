<?php
/** Offline check: the paste-blocking removal. Run: php tests/hygiene/paste-test.php */
define( 'ABSPATH', __DIR__ );
function add_action() {}
function add_filter() {}
$src = file_get_contents( dirname( __DIR__, 2 ) . '/db-custom-blocks/db-onpage-seo-block.php' );
preg_match( "/if \( ! function_exists\( 'db_onpage_unblock_paste' \) \) \{.*?\n\}\n/s", $src, $m );
eval( $m[0] ); // phpcs:ignore
$pass = 0;
$fail = 0;
function check( $n, $ok ) {
	global $pass, $fail;
	$ok ? $pass++ : $fail++;
	echo ( $ok ? 'PASS ' : 'FAIL ' ) . $n . "\n";
}
$h = '<input onpaste="return false;" id="a"><script>jQuery(\'#phone\').bind("cut copy paste", function(e){e.preventDefault();});jQuery("#x").bind(\'cut copy paste\', f);</script>';
$o = db_onpage_unblock_paste( $h );
check( 'inline handler removed', false === strpos( $o, 'onpaste' ) );
check( 'double-quoted event list renamed', false === strpos( $o, 'bind("cut copy paste"' ) );
check( 'single-quoted event list renamed', false === strpos( $o, "bind('cut copy paste'" ) );
check( 'other markup untouched', false !== strpos( $o, 'id="a"' ) );
check( 'html without paste is returned as is', '<p>x</p>' === db_onpage_unblock_paste( '<p>x</p>' ) );
echo "\n$pass passed, $fail failed\n";
exit( $fail ? 1 : 0 );
