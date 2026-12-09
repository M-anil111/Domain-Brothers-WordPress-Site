<?php
/**
 * WebP images for the media library.
 *
 * 199 of 426 images on 120 pages were JPEG or PNG. This block adds a WebP copy next to each upload and
 * serves it where it exists:
 *
 * - New uploads: a .webp sibling is written for the original and every generated size
 *   (wp_generate_attachment_metadata). Originals are never changed or deleted.
 * - Existing uploads: Tools > WebP images converts a batch of 25 per click, so a shared host is not
 *   overloaded. It reports how many are done and how many are left.
 * - Front end: URLs under /wp-content/uploads/ ending .jpg, .jpeg or .png are swapped for the .webp
 *   copy in post content, thumbnails, attachment sources and srcset, only when that file exists.
 * - Needs an image editor that can write WebP (GD or Imagick). Without one nothing is converted and
 *   nothing is swapped; the admin screen says so.
 * - Off switch: option db_webp_on = 0.
 *
 * @package DB_Custom_Blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'db_webp_sibling' ) ) {
	/** Path of the WebP copy for an image path, or '' when the file is not a JPEG or PNG. */
	function db_webp_sibling( $path ) {
		return preg_match( '/\.(jpe?g|png)$/i', (string) $path ) ? preg_replace( '/\.(jpe?g|png)$/i', '.webp', (string) $path ) : '';
	}
}

if ( ! function_exists( 'db_webp_swap_url' ) ) {
	/**
	 * The WebP URL for an upload URL when its copy exists, else the URL unchanged. Pure: tested offline.
	 *
	 * @param string   $url         Image URL.
	 * @param string   $uploads_url Base URL of the uploads folder, no trailing slash.
	 * @param string   $uploads_dir Base path of the uploads folder, no trailing slash.
	 * @param callable $exists      fn( string $path ): bool.
	 */
	function db_webp_swap_url( $url, $uploads_url, $uploads_dir, $exists ) {
		$url = (string) $url;
		if ( '' === $uploads_url || 0 !== strpos( $url, $uploads_url . '/' ) || ! preg_match( '/\.(jpe?g|png)(\?.*)?$/i', $url ) ) {
			return $url;
		}
		$rel = substr( $url, strlen( $uploads_url ) );
		$qs  = '';
		if ( false !== ( $q = strpos( $rel, '?' ) ) ) {
			$qs  = substr( $rel, $q );
			$rel = substr( $rel, 0, $q );
		}
		if ( false !== strpos( $rel, '..' ) ) {
			return $url;
		}
		$web = db_webp_sibling( $uploads_dir . $rel );
		return ( '' !== $web && call_user_func( $exists, $web ) ) ? $uploads_url . db_webp_sibling( $rel ) . $qs : $url;
	}
}

if ( ! function_exists( 'db_webp_swap_html' ) ) {
	/** Swaps every upload URL in src, srcset and data-src attributes. Pure: tested offline. */
	function db_webp_swap_html( $html, $uploads_url, $uploads_dir, $exists ) {
		$html = (string) $html;
		if ( '' === $uploads_url || false === strpos( $html, $uploads_url ) ) {
			return $html;
		}
		return preg_replace_callback(
			'#\b(src|data-src|srcset)=("|\')(.*?)\2#is',
			static function ( $m ) use ( $uploads_url, $uploads_dir, $exists ) {
				$parts = preg_split( '/(,\s+)/', $m[3], -1, PREG_SPLIT_DELIM_CAPTURE );
				foreach ( $parts as $i => $p ) {
					if ( ',' === substr( ltrim( $p ), 0, 1 ) && '' === trim( $p, ", \t\n" ) ) {
						continue;
					}
					$bits = preg_split( '/\s+/', trim( $p ), 2 );
					$new  = db_webp_swap_url( $bits[0], $uploads_url, $uploads_dir, $exists );
					$parts[ $i ] = $new . ( isset( $bits[1] ) ? ' ' . $bits[1] : '' );
				}
				return $m[1] . '=' . $m[2] . implode( '', $parts ) . $m[2];
			},
			$html
		);
	}
}

if ( ! function_exists( 'db_webp_on' ) ) {
	function db_webp_on() {
		return '0' !== (string) get_option( 'db_webp_on', '1' );
	}
}

if ( ! function_exists( 'db_webp_can_write' ) ) {
	function db_webp_can_write() {
		return function_exists( 'wp_image_editor_supports' ) && wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) );
	}
}

if ( ! function_exists( 'db_webp_exists' ) ) {
	/** file_exists with a per-request cache, so a page with 30 images stats each file once. */
	function db_webp_exists( $path ) {
		static $seen = array();
		if ( ! isset( $seen[ $path ] ) ) {
			$seen[ $path ] = is_file( $path );
		}
		return $seen[ $path ];
	}
}

if ( ! function_exists( 'db_webp_convert_file' ) ) {
	/** Writes the .webp copy of one image file. True when the copy exists afterwards. */
	function db_webp_convert_file( $path ) {
		$web = db_webp_sibling( $path );
		if ( '' === $web || ! is_file( $path ) ) {
			return false;
		}
		if ( is_file( $web ) && filemtime( $web ) >= filemtime( $path ) ) {
			return true;
		}
		$ed = wp_get_image_editor( $path );
		if ( is_wp_error( $ed ) ) {
			return false;
		}
		$ed->set_quality( 82 );
		$r = $ed->save( $web, 'image/webp' );
		return ! is_wp_error( $r ) && is_file( $web );
	}
}

if ( ! function_exists( 'db_webp_convert_attachment' ) ) {
	/** Original and every size of one attachment. Returns the number of copies that exist. */
	function db_webp_convert_attachment( $id, $meta = null ) {
		$file = get_attached_file( $id );
		if ( ! $file || ! preg_match( '/\.(jpe?g|png)$/i', $file ) ) {
			return 0;
		}
		$meta = is_array( $meta ) ? $meta : wp_get_attachment_metadata( $id );
		$n    = db_webp_convert_file( $file ) ? 1 : 0;
		$dir  = dirname( $file );
		foreach ( (array) ( $meta['sizes'] ?? array() ) as $s ) {
			if ( ! empty( $s['file'] ) && db_webp_convert_file( $dir . '/' . $s['file'] ) ) {
				++$n;
			}
		}
		update_post_meta( $id, '_db_webp', $n );
		return $n;
	}
}

add_filter(
	'wp_generate_attachment_metadata',
	function ( $meta, $id ) {
		if ( db_webp_on() && db_webp_can_write() ) {
			db_webp_convert_attachment( (int) $id, $meta );
		}
		return $meta;
	},
	20,
	2
);

if ( ! function_exists( 'db_webp_bases' ) ) {
	function db_webp_bases() {
		$u = wp_get_upload_dir();
		return array( rtrim( (string) $u['baseurl'], '/' ), rtrim( (string) $u['basedir'], '/' ) );
	}
}

add_filter(
	'the_content',
	function ( $html ) {
		if ( ! db_webp_on() || is_admin() ) {
			return $html;
		}
		list( $url, $dir ) = db_webp_bases();
		return db_webp_swap_html( $html, $url, $dir, 'db_webp_exists' );
	},
	99
);

add_filter(
	'post_thumbnail_html',
	function ( $html ) {
		if ( ! db_webp_on() || is_admin() ) {
			return $html;
		}
		list( $url, $dir ) = db_webp_bases();
		return db_webp_swap_html( $html, $url, $dir, 'db_webp_exists' );
	},
	99
);

add_filter(
	'wp_get_attachment_image_src',
	function ( $img ) {
		if ( ! db_webp_on() || is_admin() || ! is_array( $img ) || empty( $img[0] ) ) {
			return $img;
		}
		list( $url, $dir ) = db_webp_bases();
		$img[0]            = db_webp_swap_url( $img[0], $url, $dir, 'db_webp_exists' );
		return $img;
	},
	99
);

add_filter(
	'wp_calculate_image_srcset',
	function ( $sources ) {
		if ( ! db_webp_on() || is_admin() || ! is_array( $sources ) ) {
			return $sources;
		}
		list( $url, $dir ) = db_webp_bases();
		foreach ( $sources as $k => $s ) {
			$sources[ $k ]['url'] = db_webp_swap_url( $s['url'], $url, $dir, 'db_webp_exists' );
		}
		return $sources;
	},
	99
);

add_action(
	'admin_menu',
	function () {
		add_management_page( 'WebP images', 'WebP images', 'manage_options', 'db-webp', 'db_webp_admin_page' );
	}
);

if ( ! function_exists( 'db_webp_admin_page' ) ) {
	function db_webp_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		global $wpdb;
		$msg = '';
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified below.
		if ( isset( $_POST['db_webp_run'] ) && db_webp_can_write() ) {
			check_admin_referer( 'db_webp' );
			$ids = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				"SELECT p.ID FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_db_webp' WHERE p.post_type = 'attachment' AND p.post_mime_type IN ('image/jpeg','image/png') AND m.meta_id IS NULL ORDER BY p.ID DESC LIMIT 25" // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			);
			$made = 0;
			foreach ( $ids as $id ) {
				$made += db_webp_convert_attachment( (int) $id );
			}
			$msg = '<div class="notice notice-success"><p>Checked ' . count( $ids ) . ' images, ' . (int) $made . ' WebP files exist for them.</p></div>';
		}
		if ( isset( $_POST['db_webp_toggle'] ) ) {
			check_admin_referer( 'db_webp' );
			update_option( 'db_webp_on', db_webp_on() ? '0' : '1' );
		}
		// phpcs:enable
		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type IN ('image/jpeg','image/png')" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$done  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = '_db_webp' AND p.post_type = 'attachment'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		echo '<div class="wrap"><h1>WebP images</h1>' . $msg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		if ( ! db_webp_can_write() ) {
			echo '<div class="notice notice-warning"><p>This server cannot write WebP (no GD or Imagick support). Nothing is converted and nothing is swapped.</p></div>';
		}
		echo '<p>Serving WebP: <strong>' . ( db_webp_on() ? 'on' : 'off' ) . '</strong>. JPEG and PNG originals are kept. Converted: <strong>' . (int) $done . '</strong> of <strong>' . (int) $total . '</strong> images.</p>';
		echo '<form method="post">';
		wp_nonce_field( 'db_webp' );
		echo '<p><button class="button button-primary" name="db_webp_run" value="1"' . ( db_webp_can_write() ? '' : ' disabled' ) . '>Convert the next 25 images</button> ';
		echo '<button class="button" name="db_webp_toggle" value="1">' . ( db_webp_on() ? 'Turn serving off' : 'Turn serving on' ) . '</button></p></form></div>';
	}
}

/*
 * Templates that print upload URLs themselves (the team page, the logo, theme parts) never pass the
 * content filters above, so their JPEG and PNG files were served although a WebP copy exists (gap
 * analysis, 9 Dec 2026). One output buffer swaps every upload URL in the finished page, only when the
 * copy exists. Started early, like the other page rewrites, so the page cache stores the result.
 */
if ( ! function_exists( 'db_webp_swap_theme_html' ) ) {
	/**
	 * Swaps theme image URLs (the theme's assets/images folder) for the WebP copies bundled in this
	 * plugin (assets/theme-webp), only for names in $have. The theme is never edited. Pure: tested offline.
	 *
	 * @param string   $html       Page HTML.
	 * @param string   $theme_base Theme images URL, no trailing slash.
	 * @param string   $copy_base  URL of assets/theme-webp, no trailing slash.
	 * @param string[] $have       File names without extension that have a copy.
	 */
	function db_webp_swap_theme_html( $html, $theme_base, $copy_base, array $have ) {
		$html = (string) $html;
		if ( '' === $theme_base || false === strpos( $html, $theme_base . '/' ) ) {
			return $html;
		}
		return (string) preg_replace_callback(
			'#' . preg_quote( $theme_base, '#' ) . '/([A-Za-z0-9_-]+)\.(?:png|jpe?g)#',
			static function ( $m ) use ( $copy_base, $have ) {
				return in_array( $m[1], $have, true ) ? $copy_base . '/' . $m[1] . '.webp' : $m[0];
			},
			$html
		);
	}
}

add_action(
	'template_redirect',
	static function () {
		if ( is_admin() || is_feed() || is_embed() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! db_webp_on() ) {
			return;
		}
		list( $url, $dir ) = db_webp_bases();
		if ( '' === $url ) {
			return;
		}
		ob_start(
			static function ( $html ) use ( $url, $dir ) {
				if ( ! is_string( $html ) || false === strpos( $html, '<img' ) ) {
					return $html;
				}
				$html  = db_webp_swap_html( $html, $url, $dir, 'db_webp_exists' );
				$have  = array_map(
					static function ( $f ) {
						return basename( $f, '.webp' );
					},
					(array) glob( __DIR__ . '/assets/theme-webp/*.webp' )
				);
				return db_webp_swap_theme_html( $html, get_template_directory_uri() . '/assets/images', plugins_url( 'assets/theme-webp', __FILE__ ), $have );
			}
		);
	},
	-499
);
