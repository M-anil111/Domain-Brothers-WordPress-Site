<?php
/**
 * Domains > Import from Excel (db-domain-import-block.php), offline.
 * Exports stub domains with the real export, reads the workbook back with the
 * importer, plans the rows and applies them to in-memory stubs.
 * Run: php tests/domain/domain-import-test.php
 */

define( 'ABSPATH', '/' );
function add_action() {}
class WP_Post { public $ID; public $post_title; public $post_status; public $post_type = 'domain'; public function __construct( $a ) { foreach ( $a as $k => $v ) { $this->$k = $v; } } }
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
function update_post_meta( $id, $k, $v ) { $GLOBALS['writes'][] = array( $id, $k, $v ); $GLOBALS['meta'][ $id ][ $k ] = array( is_array( $v ) ? serialize( $v ) : (string) $v ); return true; }
function add_post_meta( $id, $k, $v ) { $GLOBALS['meta'][ $id ][ $k ][] = (string) $v; return true; }
function delete_post_meta( $id, $k ) { $GLOBALS['writes'][] = array( $id, $k, null ); unset( $GLOBALS['meta'][ $id ][ $k ] ); return true; }
function wp_slash( $v ) { return $v; }
function update_field( $n, $v, $id ) { $GLOBALS['writes'][] = array( $id, 'acf:' . $n, $v ); $GLOBALS['acf'][ $n ][ $id ] = $v; return true; }
function is_wp_error( $v ) { return false; }
function taxonomy_exists( $t ) { return true; }
$GLOBALS['terms'] = array( 11 => array( 'domain_category' => array( 'Short', 'Brandable' ), 'domain_tag' => array( 'premium' ) ) );
function wp_get_object_terms( $id, $t, $a = array() ) { return $GLOBALS['terms'][ $id ][ $t ] ?? array(); }
function wp_set_object_terms( $id, $v, $t, $append ) { $GLOBALS['writes'][] = array( $id, 'tax:' . $t, $v ); $GLOBALS['terms'][ $id ][ $t ] = $v; return array(); }
function wp_insert_post( $a, $e = false ) { $id = max( array_keys( $GLOBALS['posts'] ) ) + 1; $GLOBALS['posts'][ $id ] = new WP_Post( array( 'ID' => $id, 'post_title' => $a['post_title'], 'post_status' => $a['post_status'], 'post_type' => 'domain' ) ); return $id; }
function wp_update_post( $a, $e = false ) { $p = $GLOBALS['posts'][ $a['ID'] ]; foreach ( $a as $k => $v ) { $p->$k = $v; } /* a theme box wiping its field on save */ $GLOBALS['meta'][ $a['ID'] ]['Domain_owner'] = array( '' ); $GLOBALS['meta'][ $a['ID'] ]['junk_from_form'] = array( 'x' ); return $a['ID']; }
function get_post_meta( $id, $k = '', $single = false ) { if ( '' === $k ) { return $GLOBALS['meta'][ $id ] ?? array(); } $v = $GLOBALS['meta'][ $id ][ $k ] ?? array(); return $single ? ( $v[0] ?? '' ) : $v; }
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
require __DIR__ . '/../../db-custom-blocks/db-domain-import-block.php';

$pass = 0;
$fail = 0;
function check( $name, $ok ) { global $pass, $fail; if ( $ok ) { $pass++; echo "PASS $name\n"; } else { $fail++; echo "FAIL $name\n"; } }

// Pure helpers.
check( 'numbers from Excel', '2500' === db_di_number( '2500' ) && '9.5' === db_di_number( '9.4999999999999' ) && '2500' === db_di_number( '2500.0' ) && 'abc' === db_di_number( 'abc' ) );
check( 'column letters to index', 0 === db_di_col_index( 'A1' ) && 25 === db_di_col_index( 'Z9' ) && 26 === db_di_col_index( 'AA2' ) && 35 === db_di_col_index( 'AJ1' ) );
check( 'Excel date serial', '2025-11-01' === db_di_excel_date( '45962' ) && '2026-11-01' === db_di_excel_date( '2026-11-01' ) && '12' === db_di_excel_date( '12' ) );
check( 'status labels', 'publish' === db_di_status_from_label( 'Published' ) && 'pending' === db_di_status_from_label( 'Pending review' ) && 'private' === db_di_status_from_label( 'private' ) && 'future' === db_di_status_from_label( 'Scheduled' ) && '' === db_di_status_from_label( 'Archived' ) );
check( 'domain names', db_di_valid_domain( 'mild.ca' ) && db_di_valid_domain( 'my-brand.co.uk' ) && db_di_valid_domain( 'café.com' ) && ! db_di_valid_domain( 'no space.com' ) && ! db_di_valid_domain( 'nodot' ) && ! db_di_valid_domain( '-bad.com' ) );
$s = array( 'kind' => 'state', 'ref' => 'db_listing_state' );
check( 'listing status labels', '' === db_di_convert( 'L', $s, 'Automatic' )['value'] && 'not_for_sale' === db_di_convert( 'L', $s, 'Not for sale' )['value'] && 'sold' === db_di_convert( 'L', $s, 'SOLD' )['value'] && ! db_di_convert( 'L', $s, 'maybe' )['ok'] );
$s = array( 'kind' => 'stage', 'ref' => 'db_transfer_stage' );
check( 'transfer stage labels', '' === db_di_convert( 'T', $s, 'Not started' )['value'] && 'epp_sent' === db_di_convert( 'T', $s, 'Transfer code sent' )['value'] && ! db_di_convert( 'T', $s, 'shipped' )['ok'] );
check( 'sold on / sold for / email checked', 1767268800 === db_di_convert( 'Sold On', array( 'kind' => 'date_ts', 'ref' => 'x' ), '2026-01-01' )['value'] && 2100.0 === db_di_convert( 'Sold For (USD)', array( 'kind' => 'meta', 'ref' => 'x' ), '$2,100' )['value'] && ! db_di_convert( 'Buyer Email', array( 'kind' => 'meta', 'ref' => 'x' ), 'not-an-email' )['ok'] );
check( 'terms split on commas', array( 'Short', 'Brandable' ) === db_di_convert( 'Category', array( 'kind' => 'tax', 'ref' => 'domain_category' ), 'Short, Brandable,' )['value'] );

// CSV with a BOM and semicolons.
$csv = tempnam( sys_get_temp_dir(), 'di' );
file_put_contents( $csv, "\xEF\xBB\xBFDomain Name;Domain Price;Domain Owner\nnew-one.com;\"1,500\";Jay\n" );
$c = db_di_read_csv( $csv );
unlink( $csv );
check( 'CSV: BOM removed, semicolons, quotes', array( 'Domain Name', 'Domain Price', 'Domain Owner' ) === $c['rows'][0] && array( 'new-one.com', '1,500', 'Jay' ) === $c['rows'][1] );

// A workbook as Excel saves it: shared strings, number and date cells, a second sheet first.
$wbf = tempnam( sys_get_temp_dir(), 'di' ) . '.xlsx';
$z   = new ZipArchive();
$z->open( $wbf, ZipArchive::CREATE );
$z->addFromString( 'xl/workbook.xml', '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Notes" sheetId="1" r:id="rId1"/><sheet name="Domains" sheetId="2" r:id="rId2"/></sheets></workbook>' );
$z->addFromString( 'xl/_rels/workbook.xml.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Target="/xl/worksheets/sheet2.xml"/></Relationships>' );
$z->addFromString( 'xl/sharedStrings.xml', '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><si><t>Domain Name</t></si><si><t>Domain Price</t></si><si><r><t>Booking </t></r><r><t>Date</t></r></si><si><t>a.com</t><rPh><t>x</t></rPh></si><si><t>b.net</t></si></sst>' );
$z->addFromString( 'xl/worksheets/sheet1.xml', '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData><row r="1"><c r="A1" t="inlineStr"><is><t>wrong sheet</t></is></c></row></sheetData></worksheet>' );
$z->addFromString( 'xl/worksheets/sheet2.xml', '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData><row r="1"><c r="A1" t="s"><v>0</v></c><c r="B1" t="s"><v>1</v></c><c r="C1" t="s"><v>2</v></c></row><row r="2"><c r="A2" t="s"><v>3</v></c><c r="B2"><v>2500.0</v></c><c r="C2"><v>45962</v></c></row><row r="4"><c r="A4" t="s"><v>4</v></c><c r="C4" t="str"><f>X</f><v>2026-01-02</v></c><c r="D4" t="e"><v>#N/A</v></c></row></sheetData></worksheet>' );
$z->close();
$xs = db_di_read_xlsx( $wbf );
unlink( $wbf );
check( 'xlsx: Domains sheet, shared strings in order, rich text, gaps', '' === $xs['error'] && array( 'Domain Name', 'Domain Price', 'Booking Date' ) === $xs['rows'][0] && array( 'a.com', '2500', '45962' ) === $xs['rows'][1] && array() === $xs['rows'][2] && array( 'b.net', '', '2026-01-02', '' ) === $xs['rows'][3] );
$px = db_di_plan( $xs['rows'], array_keys( db_dx_columns() ), array(), array() );
check( 'xlsx: date serial becomes a date in a date column', '2025-11-01' === $px['rows'][0]['cells']['Booking Date'] && 2 === $px['counts']['add'] );

// Round trip: the export's own workbook reads back as the same rows.
$GLOBALS['opts']['db_dx_overrides'] = array( 'Domain Registration Date' => 'reg_on' );
$file = db_dx_build();
$x    = db_di_read_xlsx( $file );
@unlink( $file );
check( 'export workbook reads back', '' === $x['error'] && 'Domain Name' === $x['rows'][0][0] && 'Listing page' === $x['rows'][0][35] && 'mild.ca' === $x['rows'][2][0] );
$h = array_flip( $x['rows'][0] );
check( 'cells read back as text/numbers', '2500' === $x['rows'][2][ $h['Domain Price'] ] && '0099' === $x['rows'][1][ $h['Domain Price'] ] && 'Zeta & Co.com' === $x['rows'][3][0] );

$labels = array_keys( db_dx_columns() );
$index  = array( 'mild.ca' => array( 11 ), 'zeta & co.com' => array( 12 ), 'alpha.io' => array( 13 ) );
$ids    = array( 11 => true, 12 => true, 13 => true );
$p = db_di_plan( $x['rows'], $labels, $index, $ids );
check( 'plan: summary rows under the data are not imported; odd title fine with a Post ID', '' === $p['error'] && 3 === count( $p['rows'] ) && 3 === $p['counts']['update'] && 0 === $p['counts']['add'] );
check( 'plan: Post ID used to match', 13 === $p['rows'][0]['id'] && 11 === $p['rows'][1]['id'] );
check( 'plan: all 36 columns recognised', 36 === count( $p['columns'] ) && array() === $p['unknown'] );

// Applying an unchanged export writes nothing.
$GLOBALS['writes'] = array();
$map = db_dx_map();
$res = array();
foreach ( $p['rows'] as $row ) { $res[] = db_di_apply_row( $row, $map, array( 'clear_blank' => false ) ); }
check( 'unchanged export re-imported: nothing written', array( 'unchanged', 'unchanged', 'unchanged' ) === array_column( $res, 'result' ) && array() === $GLOBALS['writes'] && array() === array_merge( ...array_column( $res, 'problems' ) ) );
check( 'same values, different form', db_di_same( '2500.00', '2500' ) && db_di_same( ' Owner  A ', 'owner a' ) && ! db_di_same( '2500', '2550' ) );
$row = array( 'line' => 9, 'id' => 11, 'action' => 'update', 'name' => 'mild.ca', 'cells' => array( 'Nameserver' => 'ns1.example.org, ns2.example.org', 'Booked By' => 'Someone Else', 'Renewal Date' => '2028-01-15' ) );
$r   = db_di_apply_row( $row, $map, array() );
check( 'list field stays a list; ACF user field not imported; ACF date as Ymd', array( 'ns1.example.org', 'ns2.example.org' ) === unserialize( $GLOBALS['meta'][11]['nameservers'][0] ) && 1 === count( $r['problems'] ) && false !== strpos( $r['problems'][0], 'Booked By' ) && '20280115' === $GLOBALS['acf']['renewal_date'][11] );

// A hand-made sheet: header in another order, extra column, problems.
$rows = array(
	array( 'Domain Name', 'Domain Price', 'Category', 'Domain Tags', 'Listing Status (setting)', 'Transfer Stage', 'Sold On', 'Domain Owner', 'WordPress status', 'Colour', 'Shown to Visitors As', 'Price' ),
	array( 'MILD.CA', '2750', 'Short, Premium', '', 'Not for sale', 'Not started', '', 'Owner A', 'Draft', 'red', 'Sold', '99' ),
	array( 'brand-new.io', '45962', 'Brandable', 'new', 'Automatic', '', '45962', 'Jay', '', '', '', '' ),
	array( 'bad name.com', '1', '', '', '', '', '', '', '', '', '', '' ),
	array( 'brand-new.io', '2', '', '', '', '', '', '', '', '', '', '' ),
	array( 'alpha.io', '', '', '', 'maybe', '', '', '', 'Archived', '', '', '' ),
	array(),
	array( 'Summary by status', 'Domains' ),
	array( 'Published', '2' ),
);
$p = db_di_plan( $rows, $labels, $index, $ids );
check( 'plan: unknown column reported', array( 'Colour' ) === $p['unknown'] );
check( 'plan: counts', 1 === $p['counts']['add'] && 2 === $p['counts']['update'] && 2 === $p['counts']['error'] );
check( 'plan: match by name ignores case', 11 === $p['rows'][0]['id'] && 'update' === $p['rows'][0]['action'] );
check( 'plan: bad name and repeated row rejected', 'error' === $p['rows'][2]['action'] && false !== strpos( $p['rows'][3]['note'], 'Same domain as row 3' ) );
check( 'plan: date serials only in date columns', '2025-11-01' === $p['rows'][1]['cells']['Sold On'] && '45962' === $p['rows'][1]['cells']['Domain Price'] );
$p2 = db_di_plan( $rows, $labels, $index, $ids, 'update' );
$p3 = db_di_plan( $rows, $labels, $index, $ids, 'add' );
check( 'modes: update-only skips new, add-only skips existing', 1 === $p2['counts']['skip'] && 0 === $p2['counts']['add'] && 2 === $p3['counts']['skip'] && 1 === $p3['counts']['add'] );
$dup = db_di_plan( array( array( 'Domain Name' ), array( 'twin.com' ) ), $labels, array( 'twin.com' => array( 5, 6 ) ), array( 5 => true, 6 => true ) );
check( 'plan: two domains with one name need a Post ID', 'error' === $dup['rows'][0]['action'] && false !== strpos( $dup['rows'][0]['note'], 'IDs 5, 6' ) );
check( 'plan: no header', '' !== db_di_plan( array( array( 'a', 'b' ) ), $labels, array(), array() )['error'] );

$GLOBALS['writes'] = array();
$r = db_di_apply_row( $p['rows'][0], $map, array( 'clear_blank' => false ) );
$m = $GLOBALS['meta'][11];
check( 'update: changed fields written', 'updated' === $r['result'] && '2750' === $m['domain_price'][0] && 'not_for_sale' === $m['db_listing_state'][0] && array( 'Short', 'Premium' ) === $GLOBALS['terms'][11]['domain_category'] );
check( 'update: title and status', 'MILD.CA' === $GLOBALS['posts'][11]->post_title && 'draft' === $GLOBALS['posts'][11]->post_status );
check( 'update: fields a theme box wiped on save are put back', 'Owner A' === $m['Domain_owner'][0] && ! isset( $m['junk_from_form'] ) && '1800' === $m['min_price'][0] );
check( 'update: blank cell keeps the value', array( 'premium' ) === $GLOBALS['terms'][11]['domain_tag'] && '2100' === $m['db_sold_price'][0] );
check( 'update: "Not started" clears the stage; Price and Shown-to-visitors not written', ! isset( $m['db_transfer_stage'] ) && ! in_array( 'Price', array_column( $GLOBALS['writes'], 1 ), true ) );

$r = db_di_apply_row( $p['rows'][1], $map, array( 'clear_blank' => false, 'new_status' => 'draft' ) );
$n = $r['id'];
check( 'add: new domain created as draft', 'added' === $r['result'] && $n > 13 && 'brand-new.io' === $GLOBALS['posts'][ $n ]->post_title && 'draft' === $GLOBALS['posts'][ $n ]->post_status );
check( 'add: fields and terms', 'Jay' === $GLOBALS['meta'][ $n ]['Domain_owner'][0] && array( 'new' ) === $GLOBALS['terms'][ $n ]['domain_tag'] && 1761998400 === (int) $GLOBALS['meta'][ $n ]['db_sold_at'][0] && ! isset( $GLOBALS['meta'][ $n ]['db_listing_state'] ) );

$r = db_di_apply_row( $p['rows'][4], $map, array( 'clear_blank' => false ) );
check( 'bad values reported, row otherwise kept', 2 === count( $r['problems'] ) && false !== strpos( implode( ' ', $r['problems'] ), 'Archived' ) && 'publish' === $GLOBALS['posts'][13]->post_status );

$row = array( 'line' => 2, 'id' => 11, 'action' => 'update', 'name' => 'mild.ca', 'cells' => array( 'Domain Name' => 'mild.ca', 'Domain Owner' => '', 'Domain Tags' => '' ) );
$r   = db_di_apply_row( $row, $map, array( 'clear_blank' => true ) );
check( 'clear blanks: field and terms cleared when asked', ! isset( $GLOBALS['meta'][11]['Domain_owner'] ) && array() === $GLOBALS['terms'][11]['domain_tag'] );

echo "\n$pass passed, $fail failed\n";
exit( $fail ? 1 : 0 );
