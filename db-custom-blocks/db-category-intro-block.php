<?php
/**
 * Intro for domain category pages (/domain-category/<name>/).
 *
 * The category pages were a bare list (17 to 225 words around the listing). A short, honest intro
 * gives each one the page copy a searcher for "<name> domains for sale" expects: the focus phrase in
 * the opening, what the buyer gets, how to pay, links to the neighbouring categories and to the
 * Help Center. Page 1 of a category that lists names only; empty categories are noindex
 * (db-index-policy-block.php) and get no intro.
 *
 * @package DB_Custom_Blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'db_catintro_html' ) ) {
	/**
	 * Intro markup. Pure apart from the links: tested offline.
	 *
	 * @param string   $name    Category name, for example "Business".
	 * @param int      $count   Names listed.
	 * @param string[] $related Other category names mapped to their URL.
	 * @param string   $help    Help Center URL for payment plans.
	 */
	function db_catintro_html( $name, $count, array $related, $help ) {
		$n   = esc_html( $name );
		$low = esc_html( strtolower( $name ) );
		$h   = '<section class="db-catintro" aria-labelledby="db-catintro-h"><h2 id="db-catintro-h">' . $n . ' domains for sale</h2>';
		$h  .= '<p>Browse ' . (int) $count . ' ' . $low . ' domains for sale at Domain Brothers. Each name shows its price up front, and every one of these ' . $low . ' domains can be bought in full or paid over 3 to 12 months.</p>';
		$h  .= '<p>Looking for ' . $low . ' domains for sale that fit your brand? Make an offer on any name and a broker answers within one business day, or <a href="' . esc_url( home_url( '/request/build-this-domain/' ) ) . '">tell us what you need</a> and we search for matching ' . $low . ' names. Once payment clears we move the name to your account and stay with you until the transfer finishes. <a href="' . esc_url( $help ) . '">See how payment plans work</a>.</p>';
		if ( $related ) {
			$h .= '<p class="db-catintro-rel">More categories: ';
			$bits = array();
			foreach ( array_slice( $related, 0, 6, true ) as $rn => $ru ) {
				$bits[] = '<a href="' . esc_url( $ru ) . '">' . esc_html( $rn ) . ' domains</a>';
			}
			$h .= implode( ', ', $bits ) . '.</p>';
		}
		return $h . '</section>';
	}
}

if ( ! function_exists( 'db_catintro_fix_h1' ) ) {
	/**
	 * The theme prints "Business Names - 76 Domains" as the H1 of a category. Say "Business Domains for Sale" instead,
	 * the phrase the page's title and intro use. Pure: tested offline. Anything that does not look like the theme's H1 is left alone.
	 */
	function db_catintro_fix_h1( $html ) {
		$html = preg_replace( '#(<h1 class="page-title"[^>]*>)\s*([^<]*?) Names &mdash; #u', '$1$2 Domains for Sale &mdash; ', (string) $html, 1 );
		return db_catintro_empty_fix( (string) $html );
	}
}

if ( ! function_exists( 'db_catintro_empty_fix' ) ) {
	/**
	 * An empty category used to show the theme's "Nothing Found". It now names the category and says
	 * what to do next. Only the empty state changes; listed categories are untouched.
	 *
	 * @param string $html Page HTML.
	 * @return string
	 */
	function db_catintro_empty_fix( $html ) {
		if ( false === strpos( $html, 'Nothing Found' ) ) {
			return $html;
		}
		$term = get_queried_object();
		// The theme prints "Nothing Found" only when the page has no listings, so the page itself decides.
		if ( ! $term instanceof WP_Term ) {
			return $html;
		}
		$name = esc_html( $term->name );
		$html = str_replace( '>Nothing Found</h1>', '>' . $name . ' domains</h1>', $html );
		$html = preg_replace(
			'#<p>\s*It seems we can[^<]*</p>#u',
			'<p>No names are listed in ' . $name . ' right now. Browse every name for sale, or search for the word you want.</p>'
			. '<p><a href="' . esc_url( home_url( '/all-domains/' ) ) . '">Browse all domains</a> &middot; <a href="' . esc_url( home_url( '/register-a-domain/' ) ) . '">Search new names</a></p>',
			$html,
			1
		);
		return $html;
	}
}

add_action(
	'template_redirect',
	function () {
		if ( is_admin() || ! is_tax( 'domain_category' ) ) {
			return;
		}
		ob_start( 'db_catintro_fix_h1' );
	},
	-500 // early: a hook that draws the page and exits before priority 50 would never be buffered
);

add_action(
	'loop_start',
	function ( $query ) {
		static $done = false;
		if ( $done || is_admin() || ! $query->is_main_query() || ! is_tax( 'domain_category' ) || (int) get_query_var( 'paged' ) > 1 ) {
			return;
		}
		$term = get_queried_object();
		if ( ! $term instanceof WP_Term || (int) $term->count < 1 ) {
			return;
		}
		$done    = true;
		$related = array();
		$terms   = get_terms( array( 'taxonomy' => 'domain_category', 'hide_empty' => true, 'number' => 12, 'orderby' => 'count', 'order' => 'DESC', 'exclude' => array( $term->term_id ) ) );
		if ( is_array( $terms ) ) {
			foreach ( $terms as $t ) {
				if ( in_array( $t->slug, array( 'featured', 'latest', 'others' ), true ) ) {
					continue;
				}
				$link = get_term_link( $t );
				if ( ! is_wp_error( $link ) ) {
					$related[ $t->name ] = $link;
				}
			}
		}
		$help = function_exists( 'db_kb_url' ) ? db_kb_url( 'buying-and-payment-plans' ) : home_url( '/help/' );
		echo '<style>.db-catintro{max-width:1100px;margin:0 auto 28px;padding:0 16px;line-height:1.65}.db-catintro h2{margin:0 0 10px}.db-catintro p{margin:0 0 12px}.db-catintro a{text-decoration:underline}</style>' . db_catintro_html( $term->name, (int) $term->count, $related, $help ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
);
