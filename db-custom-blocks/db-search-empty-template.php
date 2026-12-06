<?php
/**
 * Template for a site search with no results (loaded through the template_include
 * filter in db-domainreg-search-block.php): the "no dead end" panel inside the
 * theme's normal header and footer, instead of the theme's "Nothing Found".
 *
 * @package DomainBrothers
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div id="primary" class="content-area col-lg-12 col-md-12 col-sm-12">
	<main id="main" class="site-main">
		<?php echo db_dr_search_empty_html( (string) get_search_query( false ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- built and escaped by db_dr_search_empty_html(). ?>
	</main>
</div>
<?php
get_footer();
