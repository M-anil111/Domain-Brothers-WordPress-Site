<?php
/**
 * Offline test for close-meaning words and recommendation families. Run: php tests/domainreg/related-test.php
 */
define( 'ABSPATH', '/x/' );
require __DIR__ . '/../../db-custom-blocks/db-domainreg-related-block.php';

$pass = 0;
$fail = 0;
function check( $name, $ok ) {
	global $pass, $fail;
	if ( $ok ) {
		++$pass;
	} else {
		++$fail;
		echo "FAIL: $name\n";
	}
}

check( 'splits two known words', array( 'final', 'fantasy' ) === db_dr_tokens( 'finalfantasy' ) );
check( 'unknown name is not split', array() === db_dr_tokens( 'zorblax' ) );
check( 'one word is not split', array() === db_dr_tokens( 'fantasy' ) );
check( 'extraordinary gives excellent', in_array( 'excellent', db_dr_related_terms( 'extraordinary' ), true ) );
check( 'plural finds the word', in_array( 'quick', db_dr_related_terms( 'fasts' ), true ) && in_array( 'quick', db_dr_related_terms( 'fast' ), true ) );
check( 'unknown word has no synonyms', array() === db_dr_related_terms( 'zorblax' ) );

$sold = array( '.com', '.net', '.io', '.co' );
$f    = db_dr_idea_families( 'extension', db_dr_related_terms( 'extension' ), $sold );
$names = array_map( function ( $p ) { return $p[0] . $p[1]; }, $f );
check( 'other extensions come first', array( 'extension.net', 'extension.io', 'extension.co' ) === array_slice( $names, 0, 3 ) );
check( 'typed name on .com is not recommended', ! in_array( 'extension.com', $names, true ) );
check( 'compounds follow', in_array( 'extensiongaming.com', $names, true ) && in_array( 'extension-store.com', $names, true ) );
check( 'prefixes are present', in_array( 'getextension.com', $names, true ) && in_array( 'goextension.com', $names, true ) );
check( 'names are unique', count( $names ) === count( array_unique( $names ) ) );

$ff    = db_dr_idea_families( 'finalfantasy', db_dr_related_terms( 'finalfantasy' ), $sold );
$ffn   = array_map( function ( $p ) { return $p[0] . $p[1]; }, $ff );
check( 'synonym swap lastfantasy', in_array( 'lastfantasy.com', $ffn, true ) );
check( 'synonym swap finaldream', in_array( 'finaldream.com', $ffn, true ) );
check( 'word order fantasyfinal', in_array( 'fantasyfinal.com', $ffn, true ) );
check( 'initials ff', in_array( 'ff.com', $ffn, true ) );
foreach ( $ff as $p ) {
	check( 'valid label ' . $p[0], 1 === preg_match( '/^[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?$/', $p[0] ) );
}
echo "$pass passed, $fail failed\n";
exit( $fail ? 1 : 0 );
