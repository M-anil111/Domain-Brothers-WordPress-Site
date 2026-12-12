<?php
/**
 * Checks the knowledge base files. Run: php tools/kb-check.php
 * Every article: unique slug, question, answer, tags, pages; at least 2 internal links that exist
 * (tools/kb-urls.txt plus /help/ pages), no banned words, no competitor domains, tokens that resolve.
 */
define( 'ABSPATH', __DIR__ );
function get_option( $k, $d = false ) { return $d; }
function home_url( $p = '/' ) { return 'https://example.test' . $p; }
function untrailingslashit( $s ) { return rtrim( $s, '/' ); }
function wp_strip_all_tags( $s ) { return strip_tags( $s ); }
function add_action() {} function add_filter() {} function is_admin() { return false; } function register_rest_route() {}
function esc_url( $s ) { return $s; } function esc_html( $s ) { return htmlspecialchars( $s ); } function wp_kses_post( $s ) { return $s; }
function wp_json_encode( $v, $f = 0 ) { return json_encode( $v, $f ); }
require dirname( __DIR__ ) . '/db-custom-blocks/db-kb-block.php';

$urls = array_filter( array_map( 'trim', file( __DIR__ . '/kb-urls.txt' ) ) );
$cats = db_kb_categories();
foreach ( $cats as $c => $d ) {
	$urls[] = '/help/' . $c . '/';
	foreach ( $d['items'] as $it ) {
		$urls[] = '/help/' . $c . '/' . $it['slug'] . '/';
	}
}
$urls  = array_flip( $urls );
$fails = 0;
$slugs = array();
$total = 0;
$fail  = function ( $m ) use ( &$fails ) { echo "FAIL $m\n"; $fails++; };
$ok_hosts = array( 'icann.org', 'iana.org', 'rfc-editor.org', 'datatracker.ietf.org', 'developers.google.com', 'support.google.com', 'web.dev', 'wordpress.org', 'woocommerce.com', 'learn.microsoft.com', 'support.microsoft.com', 'dotnet.microsoft.com', 'letsencrypt.org', 'dmarc.org', 'cloudflare.com', 'w3.org', 'owasp.org', 'developer.mozilla.org', 'en.wikipedia.org', 'workspace.google.com', 'linux-kvm.org', 'kernel.org', 'wipo.int', 'cira.ca', 'verisign.com', 'nist.gov', 'ftc.gov', 'canada.ca', 'uspto.gov', 'ic.gc.ca', 'schema.org', 'oecd.org', 'pcisecuritystandards.org', 'stripe.com' );
$banned   = '/india|host\s*it\s*smart|hostitsmart|whmcs|resellerclub|supplier|wholesale partner/i';
$compet   = '/godaddy|namecheap|hostinger|bluehost|squarespace|ionos|1and1|hover\.com|porkbun|wix\.com|dynadot|name\.com|gandi|network\s*solutions|sedo|afternic|dan\.com|hostgator|siteground|dreamhost|enom/i';
foreach ( $cats as $cslug => $c ) {
	foreach ( array( 'slug', 'title', 'intro', 'icon', 'keyword' ) as $k ) {
		if ( empty( $c['meta'][ $k ] ) ) { $fail( "$cslug: meta $k missing" ); }
	}
	foreach ( $c['items'] as $it ) {
		$total++;
		$id = $cslug . '/' . ( $it['slug'] ?? '?' );
		foreach ( array( 'slug', 'q', 'a', 'tags', 'pages' ) as $k ) {
			if ( empty( $it[ $k ] ) ) { $fail( "$id: $k missing" ); }
		}
		if ( isset( $slugs[ $it['slug'] ] ) ) { $fail( "$id: duplicate slug (also in {$slugs[$it['slug']]})" ); }
		$slugs[ $it['slug'] ] = $cslug;
		if ( ! preg_match( '/^[a-z0-9]+(-[a-z0-9]+)*$/', $it['slug'] ) ) { $fail( "$id: slug format" ); }
		if ( substr( rtrim( $it['q'] ), -1 ) !== '?' && ! preg_match( '/^(How|What|Why|When|Where|Which|Who|Can|Do|Does|Is|Are|Will|Should)\b/', $it['q'] ) ) { $fail( "$id: q is not a question" ); }
		$text = db_kb_text( $it['a'] );
		$wc   = str_word_count( $text );
		if ( $wc < 60 ) { $fail( "$id: answer too short ($wc words)" ); }
		if ( $wc > 600 ) { $fail( "$id: answer too long ($wc words)" ); }
		if ( preg_match( $banned, $it['q'] . ' ' . $it['a'] ) ) { $fail( "$id: banned word" ); }
		preg_match_all( '/href="([^"]+)"/', $it['a'], $m );
		$internal = 0;
		foreach ( $m[1] as $h ) {
			if ( 0 === strpos( $h, '{{site}}' ) ) {
				$internal++;
				$path = substr( $h, 8 );
				$path = strtok( $path, '#?' );
				if ( ! isset( $urls[ $path ] ) ) { $fail( "$id: internal link not in the URL list: $path" ); }
			} elseif ( preg_match( '#^https://([^/]+)#', $h, $mm ) ) {
				$host = preg_replace( '/^www\./', '', $mm[1] );
				$good = false;
				foreach ( $ok_hosts as $o ) { if ( $host === $o || substr( $host, -strlen( $o ) - 1 ) === '.' . $o ) { $good = true; } }
				if ( ! $good ) { $fail( "$id: outside host not allowed: $host" ); }
			} else {
				$fail( "$id: link must start with {{site}} or https://: $h" );
			}
			if ( preg_match( $compet, $h ) ) { $fail( "$id: competitor link $h" ); }
		}
		if ( $internal < 2 ) { $fail( "$id: needs at least 2 internal links (has $internal)" ); }
		foreach ( (array) ( $it['src'] ?? array() ) as $s ) {
			$host = preg_replace( '/^www\./', '', (string) parse_url( $s[1], PHP_URL_HOST ) );
			$good = false;
			foreach ( $ok_hosts as $o ) { if ( $host === $o || substr( $host, -strlen( $o ) - 1 ) === '.' . $o ) { $good = true; } }
			if ( ! $good || preg_match( $compet, $s[1] ) ) { $fail( "$id: src host not allowed: $host" ); }
		}
		if ( preg_match( '/\{\{(?!site\}\}|from:|price:|rate:|terms\}\})/', $it['a'] ) ) { $fail( "$id: unknown token" ); }
		if ( preg_match( '/\$\d/', $text ) && ! preg_match( '/\{\{(from|price)/', $it['a'] ) && ! preg_match( '/\$\d/', '' ) ) {
			// A hard-coded dollar amount is allowed only when it is not a plan price; flag for review.
			echo "note $id: hard-coded dollar amount: " . ( preg_match( '/\$[\d,.]+/', $text, $d ) ? $d[0] : '' ) . "\n";
		}
		foreach ( (array) ( $it['related'] ?? array() ) as $r ) {
			if ( ! isset( $slugs[ $r ] ) ) { $pending_rel[ $id ][] = $r; }
		}
	}
}
// Related slugs must exist somewhere.
foreach ( (array) ( $pending_rel ?? array() ) as $id => $list ) {
	foreach ( $list as $r ) { if ( ! isset( $slugs[ $r ] ) ) { $fail( "$id: related slug does not exist: $r" ); } }
}
echo "$total articles in " . count( $cats ) . " categories, $fails problems\n";
exit( $fails ? 1 : 0 );
