<?php
/**
 * Domains > Export to Excel (db-domain-export-block.php), offline.
 * Builds a real workbook from stub domains and, when Python with openpyxl is
 * installed, opens it to check the sheets and cells.
 * Run: php tests/domain/domain-export-test.php
 */

define( 'ABSPATH', '/' );
function add_action() {}
class WP_Post { public $ID; public $post_title; public $post_status; public function __construct( $a ) { foreach ( $a as $k => $v ) { $this->$k = $v; } } }
$GLOBALS['posts'] = array(
	11 => new WP_Post( array( 'ID' => 11, 'post_title' => 'mild.ca', 'post_status' => 'publish' ) ),
	12 => new WP_Post( array( 'ID' => 12, 'post_title' => 'Zeta &amp; Co.com', 'post_status' => 'draft' ) ),
	13 => new WP_Post( array( 'ID' => 13, 'post_title' => 'alpha.io', 'post_status' => 'publish' ) ),
);
$GLOBALS['meta'] = array(
	11 => array( 'domain_price' => array( '2500' ), 'min_price' => array( '1800' ), 'Domain_owner' => array( 'Owner A' ), 'domain_status' => array( 'available' ), 'booking_status' => array( 'Booked' ), 'nameservers' => array( serialize( array( 'ns1.example.net', 'ns2.example.net' ) ) ), 'domain_keyword' => array( 'mild' ), 'reg_on' => array( '2019-04-01' ), 'booking_price' => array( '10' ), 'renewal_from' => array( 'Hostinger' ), 'last_renew_price' => array( '0' ), 'sell_option' => array( 'Show make offer form & buy now button' ), 'db_listing_state' => array( 'sold' ), 'db_sold_price' => array( '2100' ), 'db_sold_at' => array( '1767225600' ), 'db_transfer_stage' => array( 'epp_sent' ), 'db_offer_guidance' => array( 'Offers above 2000 considered' ), 'discount' => array( '10%' ) ),
	12 => array( 'domain_price' => array( '$1,200' ), 'domain_status' => array( 'sold' ), 'total_renewal_cost' => array( '5' ), 'renew_total' => array( '6' ) ),
	13 => array( 'domain_price' => array( '0099' ) ),
);
$GLOBALS['acf'] = array( 'renewal_date' => array( 11 => '12/31/2027' ), 'booked_by' => array( 11 => array( 'display_name' => 'Buyer B', 'ID' => 5 ) ) );
function acf_get_field_groups( $a ) { return array( array( 'key' => 'g1' ) ); }
function acf_get_fields( $g ) { return array(
	array( 'name' => 'renewal_date', 'label' => 'Renewal Date', 'key' => 'f1', 'type' => 'date_picker' ),
	array( 'name' => 'booked_by', 'label' => 'Booked By', 'key' => 'f2', 'type' => 'user' ),
	array( 'name' => 'domain_cat', 'label' => 'Category', 'key' => 'f3', 'type' => 'taxonomy', 'taxonomy' => 'domain_category' ),
	array( 'name' => 'tab1', 'label' => 'Booking', 'key' => 'f4', 'type' => 'tab' ),
); }
function get_field( $n, $id, $f = true ) { return $GLOBALS['acf'][ $n ][ $id ] ?? null; }
function get_post_meta( $id, $k, $single = false ) { $v = $GLOBALS['meta'][ $id ][ $k ] ?? array(); return $single ? ( $v[0] ?? '' ) : $v; }
function maybe_unserialize( $v ) { $u = @unserialize( $v ); return false === $u && 'b:0;' !== $v ? $v : $u; }
function get_posts( $a ) { if ( $a['paged'] > 1 ) { return array(); } $p = $GLOBALS['posts']; uasort( $p, function ( $x, $y ) { return strcasecmp( $x->post_title, $y->post_title ); } ); return array_keys( $p ); }
function get_post( $id ) { return $GLOBALS['posts'][ $id ] ?? null; }
function update_meta_cache() {}
function update_object_term_cache() {}
function get_the_title( $p ) { return $p->post_title; }
function wp_strip_all_tags( $s ) { return strip_tags( $s ); }
function db_listing_states() { return array( 'standard' => 'For sale: fixed price', 'offer' => 'For sale: custom offers', 'not_for_sale' => 'Not for sale', 'sold' => 'Sold' ); }
function db_transfer_stages() { return array( 'epp_sent' => 'Transfer code sent' ); }
function get_the_terms( $p, $t ) { if ( 'domain_tag' === $t ) { return 11 === $p->ID ? array( (object) array( 'name' => 'premium' ) ) : false; } return 11 === $p->ID ? array( (object) array( 'name' => 'Short' ), (object) array( 'name' => 'Brandable' ) ) : false; }
function wp_list_pluck( $l, $f ) { return array_map( function ( $o ) use ( $f ) { return is_object( $o ) ? $o->$f : $o[ $f ]; }, $l ); }
function get_permalink( $p ) { return 'https://example.test/domain/' . $p->ID . '/'; }
function wp_count_posts( $t ) { return (object) array( 'publish' => 2, 'draft' => 1, 'pending' => 0, 'private' => 0, 'future' => 0, 'trash' => 4 ); }
function home_url( $p = '' ) { return 'https://example.test' . $p; }
function wp_tempnam( $n ) { $t = tempnam( sys_get_temp_dir(), 'dx' ); unlink( $t ); return $t . '.tmp'; }
class Fake_WPDB { public $postmeta = 'pm'; public $posts = 'p'; public function get_col( $sql ) { $k = array(); foreach ( $GLOBALS['meta'] as $m ) { $k = array_merge( $k, array_keys( $m ) ); } return array_values( array_unique( $k ) ); }
	public $options = 'o';
	public function get_results( $sql, $o = null ) { if ( false !== strpos( $sql, 'option_name' ) ) { return array(); } $c = array(); foreach ( $GLOBALS['meta'] as $m ) { foreach ( $m as $k => $v ) { if ( '' !== ( $v[0] ?? '' ) ) { $c[ $k ] = ( $c[ $k ] ?? 0 ) + 1; } } } ksort( $c ); $r = array(); foreach ( $c as $k => $n ) { $r[] = array( 'k' => $k, 'n' => $n ); } return $r; } }
define( 'MINUTE_IN_SECONDS', 60 );
define( 'ARRAY_A', 'ARRAY_A' );
$GLOBALS['opts'] = array();
function get_option( $k, $d = false ) { return $GLOBALS['opts'][ $k ] ?? $d; }
function get_transient( $k ) { return false; }
function set_transient( $k, $v, $t ) {}
function esc_sql( $s ) { return addslashes( $s ); }
$GLOBALS['wpdb'] = new Fake_WPDB();
require __DIR__ . '/../../db-custom-blocks/db-domain-export-block.php';

$pass = 0;
$fail = 0;
function check( $name, $ok ) { global $pass, $fail; if ( $ok ) { $pass++; echo "PASS $name\n"; } else { $fail++; echo "FAIL $name\n"; } }

$cn = array_keys( db_dx_columns() );
check( '22 requested columns first, in order, then 11 from the right-hand boxes', 33 === count( $cn ) && 'Domain Name' === $cn[0] && 'Domain Status' === $cn[21] && 'Domain Tags' === $cn[22] && 'Offer Guidance' === $cn[32] );
$map = db_dx_resolve( db_dx_columns(), db_dx_acf_fields(), $GLOBALS['wpdb']->get_col( '' ), db_dx_fixed() );
check( 'tokens: same words written differently', db_dx_tokens( 'Booked Price' ) === db_dx_tokens( 'booking_price' ) && db_dx_tokens( 'Domain Registration Date' ) === db_dx_tokens( 'reg_date' ) && db_dx_tokens( 'Nameserver' ) === db_dx_tokens( 'Nameserever' ) && db_dx_tokens( 'Renew From' ) === db_dx_tokens( 'renewal_from' ) && db_dx_tokens( 'Selling Options' ) === db_dx_tokens( 'sell_option' ) );
check( 'tokens: different fields stay different', db_dx_tokens( 'Booked Price' ) !== db_dx_tokens( 'Booked By' ) && db_dx_tokens( 'Price' ) !== db_dx_tokens( 'Original Price' ) && db_dx_tokens( 'Last Renewal Price' ) !== db_dx_tokens( 'Total Renewal Price' ) );
check( 'fuzzy: Booked Price <- booking_price', 'booking_price' === $map['Booked Price']['ref'] );
check( 'fuzzy: Renew From, Last Renewal Price, Selling Options', 'renewal_from' === $map['Renew From']['ref'] && 'last_renew_price' === $map['Last Renewal Price']['ref'] && 'sell_option' === $map['Selling Options']['ref'] );
check( 'fuzzy: two candidates is no match (Total Renewal Price)', 'none' === $map['Total Renewal Price']['kind'] );
check( 'right-hand boxes use their known fields', 'domain_tag' === $map['Domain Tags']['ref'] && 'db_sold_price' === $map['Sold For (USD)']['ref'] && 'stage' === $map['Transfer Stage']['kind'] && 'discount' === $map['Discount']['ref'] && 'none' === $map['Original Price']['kind'] );
check( 'ACF label match', 'acf' === $map['Renewal Date']['kind'] && 'renewal_date' === $map['Renewal Date']['ref'] );
check( 'ACF taxonomy field read as terms', 'tax' === $map['Category']['kind'] && 'domain_category' === $map['Category']['ref'] );
check( 'meta key match ignores case/underscores', 'meta' === $map['Domain Owner']['kind'] && 'Domain_owner' === $map['Domain Owner']['ref'] );
check( 'alternate key (min_price)', 'min_price' === $map['Minimum Price']['ref'] );
check( 'Domain Name falls back to the title', 'title' === $map['Domain Name']['kind'] );
check( '"Price" is not guessed from domain_price', 'none' === $map['Price']['kind'] && 'domain_price' === $map['Domain Price']['ref'] );
check( 'unconfigured field stays blank', 'none' === $map['Parking Page']['kind'] && 'none' === $map['Booked From']['kind'] );
check( 'tab fields ignored', ! in_array( 'tab1', wp_list_pluck( db_dx_acf_fields(), 'name' ), true ) );
check( 'flatten', 'a, b' === db_dx_flatten( array( 'a', '', 'b' ) ) && 'Yes' === db_dx_flatten( true ) && 'https://x.test' === db_dx_flatten( array( 'url' => 'https://x.test', 'title' => 'X' ) ) && '' === db_dx_flatten( null ) );
check( 'column letters', 'A' === db_dx_col( 0 ) && 'Z' === db_dx_col( 25 ) && 'AA' === db_dx_col( 26 ) && 'AY' === db_dx_col( 50 ) );
check( 'xml-safe text', 'a&amp;b&lt;c' === db_dx_xml( "a&b\x01<c" ) );

$o = db_dx_apply_overrides( $map, array( 'Domain Registration Date' => 'reg_on', 'Nameserver' => '__none', 'Price' => 'not_a_key', 'Nope' => 'reg_on' ), $GLOBALS['wpdb']->get_col( '' ) );
check( 'override: chosen field used', 'meta' === $o['Domain Registration Date']['kind'] && 'reg_on' === $o['Domain Registration Date']['ref'] );
check( 'override: leave blank', 'none' === $o['Nameserver']['kind'] );
check( 'override: unknown key or column ignored', 'none' === $o['Price']['kind'] && ! isset( $o['Nope'] ) && 33 === count( $o ) );
$GLOBALS['opts']['db_dx_overrides'] = array( 'Domain Registration Date' => 'reg_on' );
$kc = db_dx_key_counts();
check( 'key counts', 3 === $kc['domain_price'] && 2 === $kc['domain_status'] && 1 === $kc['reg_on'] && 1 === $kc['booking_price'] );

$file = db_dx_build();
check( 'workbook built', '' !== $file && filesize( $file ) > 0 );
$py = trim( (string) shell_exec( 'command -v python3 2>/dev/null' ) );
if ( '' !== $file && '' !== $py && '' === trim( (string) shell_exec( 'python3 -c "import openpyxl" 2>&1' ) ) ) {
	$script = 'import json,sys,openpyxl
wb=openpyxl.load_workbook(sys.argv[1])
out={"sheets":wb.sheetnames}
for n in wb.sheetnames:
    out[n]=[[c if c is not None else "" for c in r] for r in wb[n].iter_rows(values_only=True)]
print(json.dumps(out))';
	$tmp = tempnam( sys_get_temp_dir(), 'dxpy' );
	file_put_contents( $tmp, $script );
	$x = $file . ".xlsx";
	copy( $file, $x );
	$raw = (string) shell_exec( 'python3 -I ' . escapeshellarg( $tmp ) . ' ' . escapeshellarg( $x ) . ' 2>/dev/null' );
	$j = json_decode( $raw, true );
	if ( ! is_array( $j ) ) { echo "  python said: " . substr( $raw, 0, 400 ) . "\n"; }
	unlink( $tmp );
	unlink( $x );
	check( 'opens in openpyxl with four sheets', is_array( $j ) && array( 'Domains', 'Summary', 'Field mapping', 'All custom fields' ) === $j['sheets'] );
	$d = $j['Domains'];
	$h = array_flip( $d[0] );
	check( 'header: 33 columns + 3 identifiers', 36 === count( $d[0] ) && 'Domain Name' === $d[0][0] && 'Listing page' === $d[0][35] );
	check( 'one row per domain, sorted by name', array( 'alpha.io', 'mild.ca', 'Zeta & Co.com' ) === array( $d[1][0], $d[2][0], $d[3][0] ) && '' === implode( '', $d[4] ) );
	$tail = array_slice( $d, 5 );
	check( 'status summary at the end of the Domains sheet', 'Summary by status' === $tail[0][0] && array( 'Published', 2 ) === array_slice( $tail[1], 0, 2 ) && array( 'Draft', 1 ) === array_slice( $tail[2], 0, 2 ) && array( 'Pending review', 0 ) === array_slice( $tail[3], 0, 2 ) && array( 'Private', 0 ) === array_slice( $tail[4], 0, 2 ) && array( 'Scheduled', 0 ) === array_slice( $tail[5], 0, 2 ) && array( 'Total', 3 ) === array_slice( $tail[6], 0, 2 ) );
	$m = $d[2];
	check( 'values for mild.ca', 2500 === $m[ $h['Domain Price'] ] && 1800 === $m[ $h['Minimum Price'] ] && 'Short, Brandable' === $m[ $h['Category'] ] && 'Owner A' === $m[ $h['Domain Owner'] ] && 'ns1.example.net, ns2.example.net' === $m[ $h['Nameserver'] ] && 'Buyer B' === $m[ $h['Booked By'] ] && '12/31/2027' === $m[ $h['Renewal Date'] ] && 'Booked' === $m[ $h['Booking Status'] ] && 'mild' === $m[ $h['Domain as Keywords'] ] );
	check( 'fuzzy-matched values', 10 === $m[ $h['Booked Price'] ] && 'Hostinger' === $m[ $h['Renew From'] ] && 0 === $m[ $h['Last Renewal Price'] ] && 'Show make offer form & buy now button' === $m[ $h['Selling Options'] ] );
	check( 'right-hand box values', 'premium' === $m[ $h['Domain Tags'] ] && '10%' === $m[ $h['Discount'] ] && 'Sold' === $m[ $h['Listing Status (setting)'] ] && 'Sold' === $m[ $h['Shown to Visitors As'] ] && 2100 === $m[ $h['Sold For (USD)'] ] && '2026-01-01' === $m[ $h['Sold On'] ] && 'Transfer code sent' === $m[ $h['Transfer Stage'] ] && 'Offers above 2000 considered' === $m[ $h['Offer Guidance'] ] );
	check( 'shown-to-visitors for others', 'For sale: fixed price' === $d[1][ $h['Shown to Visitors As'] ] && 'Sold' === $d[3][ $h['Shown to Visitors As'] ] && '' === $d[1][ $h['Listing Status (setting)'] ] && '' === $d[1][ $h['Transfer Stage'] ] );
	check( 'missing fields blank, not guessed', '' === $m[ $h['Price'] ] && '' === $m[ $h['Parking Page'] ] && '' === $d[1][ $h['Domain Owner'] ] );
	check( 'text kept as text (leading zero, $ price)', '0099' === $d[1][ $h['Domain Price'] ] && '$1,200' === $d[3][ $h['Domain Price'] ] );
	check( 'draft listed, no listing page link', 'Draft' === $d[3][ $h['WordPress status'] ] && '' === $d[3][ $h['Listing page'] ] && 'https://example.test/domain/11/' === $m[ $h['Listing page'] ] );
	$sum = array();
	foreach ( $j['Summary'] as $r ) { $sum[ $r[0] ] = $r[1]; }
	check( 'summary total and trash', 3 === $sum['Total domains (all statuses except Trash)'] && 4 === $sum['In Trash (not exported)'] && 2 === $sum['Domains: Published'] );
	$fm = array();
	foreach ( $j['Field mapping'] as $r ) { $fm[ $r[0] ] = $r; }
	check( 'saved choice used in the export', '2019-04-01' === $m[ $h['Domain Registration Date'] ] && false !== strpos( $j['Field mapping'][5][1], 'chosen on the export screen' ) );
	$af = array();
	foreach ( $j['All custom fields'] as $r ) { $af[ $r[0] ] = $r; }
	check( 'all-fields sheet: names, counts, columns (no values)', 3 === $af['domain_price'][1] && 'Domain Price' === $af['domain_price'][2] && 'Domain Registration Date' === $af['reg_on'][2] && 'Nameserver' === $af['nameservers'][2] );
	check( 'mapping sheet explains blanks and counts', 0 === strpos( $fm['Parking Page'][1], 'Not configured' ) && 3 === $fm['Domain Price'][2] && 1 === $fm['Domain Owner'][2] );
} else {
	echo "SKIP workbook contents (python3 with openpyxl not installed)\n";
}
if ( $file ) { @unlink( $file ); }

echo "\n$pass passed, $fail failed\n";
exit( $fail ? 1 : 0 );
