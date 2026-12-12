<?php
/**
 * No two files may define the same function unless every definition is guarded by
 * function_exists(). A clash is not a syntax error, so `php -l` passes, but it is a fatal
 * "Cannot redeclare" the moment the second file loads (beta went down on 10 Dec 2026 this way).
 *
 * Run: php tests/hygiene/function-clash-test.php
 */

$root  = dirname( __DIR__, 2 ) . '/db-custom-blocks';
$files = array_merge( glob( $root . '/*.php' ), glob( $root . '/pagecache/*.php' ), glob( $root . '/kb/*.php' ) );
$defs  = array();
foreach ( $files as $f ) {
	$lines = file( $f, FILE_IGNORE_NEW_LINES );
	foreach ( $lines as $i => $l ) {
		// PHP functions of this plugin all have an underscore (db_xx_yy, wp_xxx); plain words such as post or
		// say are JavaScript inside PHP strings and cannot clash.
		if ( preg_match( '/^\s*function\s+&?([A-Za-z]+_[A-Za-z0-9_]*)\s*\(/', $l, $m ) ) {
			// Guarded when function_exists( 'name' ) appears above it (25 lines allows for a docblock).
			$guarded = false;
			for ( $k = max( 0, $i - 25 ); $k <= $i; $k++ ) {
				if ( false !== stripos( $lines[ $k ], "function_exists( '" . $m[1] . "' )" ) || false !== stripos( $lines[ $k ], 'function_exists("' . $m[1] . '")' ) ) {
					$guarded = true;
				}
			}
			$defs[ strtolower( $m[1] ) ][] = array( basename( $f ) . ':' . ( $i + 1 ), $guarded );
		}
	}
}

$pass = 0;
$fail = 0;
foreach ( $defs as $name => $list ) {
	if ( count( $list ) < 2 ) {
		continue;
	}
	$unguarded = array_filter( $list, function ( $d ) { return ! $d[1]; } );
	// One unguarded definition plus guarded copies is safe only if the unguarded file loads first;
	// we cannot know that here, so any unguarded definition that has a twin is a failure.
	if ( $unguarded ) {
		++$fail;
		echo "FAIL $name is defined in " . count( $list ) . ' places, not all guarded: ' . implode( ', ', array_map( function ( $d ) { return $d[0] . ( $d[1] ? ' (guarded)' : ' (UNGUARDED)' ); }, $list ) ) . "\n";
	} else {
		++$pass;
	}
}
echo ( $fail ? '' : 'PASS no unguarded duplicate function definitions' . "\n" ) . count( $defs ) . " function names checked, $pass shared and guarded, $fail clashes\n";
exit( $fail ? 1 : 0 );
