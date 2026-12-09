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
check( 'grabtickets splits', array( 'grab', 'tickets' ) === db_dr_tokens( 'grabtickets' ) );
$gt  = db_dr_idea_families( 'grabtickets', db_dr_related_terms( 'grabtickets' ), array( '.com', '.net' ) );
$gtn = array_map( function ( $p ) { return $p[0] . $p[1]; }, $gt );
check( 'verb swap gettickets', in_array( 'gettickets.com', $gtn, true ) );
check( 'noun swap grabseats', in_array( 'grabseats.com', $gtn, true ) );
check( 'every family has a label', 0 === count( array_filter( $gt, function ( $p ) { return empty( $p[2] ); } ) ) );
check( 'family caps exist for every label', 0 === count( array_diff( array_unique( array_column( $gt, 2 ) ), array_keys( db_dr_family_caps() ) ) ) );
$cs  = db_dr_idea_families( 'coffeeshop', db_dr_related_terms( 'coffeeshop' ), array( '.com' ) );
$csn = array_map( function ( $p ) { return $p[0] . $p[1]; }, $cs );
check( 'coffeeshop does not lead with clothing', ! in_array( 'coffeeshopclothing.com', array_slice( $csn, 0, 10 ), true ) );
check( 'coffeeshop is not swapped to purchase', ! in_array( 'coffeepurchase.com', $csn, true ) );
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
check( 'neutral compounds follow', in_array( 'extensiononline.com', $names, true ) && in_array( 'extension-hub.com', $names, true ) );
check( 'sports words do not lead for a neutral word', ! in_array( 'extensionfootball.com', array_slice( $names, 0, 12 ), true ) );
check( 'prefixes are present', in_array( 'getextension.com', $names, true ) && in_array( 'goextension.com', $names, true ) );
check( 'names are unique', count( $names ) === count( array_unique( $names ) ) );

$ff    = db_dr_idea_families( 'finalfantasy', db_dr_related_terms( 'finalfantasy' ), $sold );
$ffn   = array_map( function ( $p ) { return $p[0] . $p[1]; }, $ff );
check( 'gaming compounds lead for a fantasy name', in_array( 'finalfantasygaming.com', array_slice( $ffn, 0, 10 ), true ) );
check( 'synonym swap lastfantasy', in_array( 'lastfantasy.com', $ffn, true ) );
check( 'synonym swap finaldream', in_array( 'finaldream.com', $ffn, true ) );
check( 'word order fantasyfinal', in_array( 'fantasyfinal.com', $ffn, true ) );
check( 'initials ff', in_array( 'ff.com', $ffn, true ) );
foreach ( $ff as $p ) {
	check( 'valid label ' . $p[0], 1 === preg_match( '/^[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?$/', $p[0] ) );
}

// ---- 2026-12-07 review of 20 test names (docs/SEARCH_RECOMMENDATIONS.md)
$nm = function ( $sld, $sold = array( '.com', '.net' ) ) {
	return array_map( function ( $p ) { return $p[0] . $p[1]; }, db_dr_idea_families( $sld, db_dr_related_terms( $sld ), $sold ) );
};
foreach ( array( 'nikestore', 'google', 'gogle', 'amazom', 'googlecloudhelp', 'Apple' ) as $b ) {
	check( "protected brand: $b", db_dr_protected_brand( $b ) );
	check( "no invented variations for $b", 0 === count( array_filter( db_dr_idea_families( $b, array(), array( '.com', '.net' ) ), function ( $p ) { return 'tld' !== $p[2]; } ) ) );
}
foreach ( array( 'coffeeshop', 'zorvia', 'grabtickets', 'bluebird', 'pineappl' ) as $ok ) {
	check( "ordinary name is not a brand: $ok", ! db_dr_protected_brand( $ok ) );
}
$h = $nm( 'best-pizza' );
check( 'hyphenated name gets no glued suffix', 0 === count( array_filter( $h, function ( $d ) { return (bool) preg_match( '/^(get|go|my|try|the|join)best-pizza|best-pizza(online|pro|hq|group)/', $d ); } ) ) );
$l = $nm( 'thebestpizzaplaceinnewyorkcity' );
check( 'very long name gets no prefix or suffix variants', 0 === count( array_filter( $l, function ( $d ) { return strlen( $d ) > 36; } ) ) );

// ---- 2026-12-09 pass: adult and drug marks, repeated words, repeated synonyms
foreach ( array( 'pornhub', 'viagra24', 'onlyfans' ) as $b ) {
	check( "protected mark: $b", db_dr_protected_brand( $b ) );
	check( "no invented variations for $b", 0 === count( array_filter( db_dr_idea_families( $b, array(), array( '.com', '.net' ) ), function ( $p ) { return 'tld' !== $p[2]; } ) ) );
}
foreach ( array( 'casinoking', 'vapestore', 'loanshark', 'lawfirm' ) as $ok ) {
	check( "ordinary name is not a mark: $ok", ! db_dr_protected_brand( $ok ) );
}
$vs = $nm( 'vapestore' );
check( 'no store or shop on vapestore', ! in_array( 'vapestorestore.com', $vs, true ) && ! in_array( 'vapestoreshop.com', $vs, true ) );
check( 'other suffixes still offered for vapestore', in_array( 'vapestorepro.com', $vs, true ) );
$cs = $nm( 'mycoffeeshop' );
check( 'no shop on mycoffeeshop', ! in_array( 'mycoffeeshopshop.com', $cs, true ) && ! in_array( 'mycoffeeshopstore.com', $cs, true ) );
$bc = $nm( 'babyclothes' );
check( 'no clothing words on babyclothes', 0 === count( array_filter( $bc, function ( $d ) { return (bool) preg_match( '/^babyclothes(clothing|apparel|wear|merch)\.com$/', $d ); } ) ) );
$sk = $nm( 'bluesky' );
check( 'no repeated word skysky or blueblue', ! in_array( 'skysky.com', $sk, true ) && ! in_array( 'blueblue.com', $sk, true ) );
check( 'real synonym swap kept for bluesky', in_array( 'azuresky.com', $sk, true ) );
check( 'finalfantasy still gets gaming', in_array( 'finalfantasygaming.com', $nm( 'finalfantasy' ), true ) );

echo "$pass passed, $fail failed\n";
exit( $fail ? 1 : 0 );
