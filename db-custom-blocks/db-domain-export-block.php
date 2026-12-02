<?php
/**
 * Domains > Export to Excel: every domain in the admin, one row each, as an
 * .xlsx workbook.
 *
 * Columns are the fields the domain edit screen shows (Domain Name, Price,
 * Category, ... Domain Status). Each column is read from the field that is
 * actually configured for domains on this site:
 *   1. an ACF field on a domain field group whose label or name matches;
 *   2. otherwise a custom field (post meta) on domain posts whose key matches
 *      the column name, ignoring case, spaces and underscores;
 *   3. Domain Name falls back to the post title (the domain itself) and
 *      Category to the domain_category taxonomy.
 * A column with no configured field stays blank, and the "Field mapping"
 * sheet says so; nothing is guessed. Three extra columns at the end (Post ID,
 * WordPress status, Listing page) identify each row.
 *
 * Domains in every status except Trash and auto-drafts are included. The
 * "Summary" sheet gives the total and the count per status.
 *
 * Administrators only (manage_options), nonce-checked, read-only.
 *
 * @package DomainBrothers
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'db_dx_columns' ) ) {
	/**
	 * Export columns, in order: label => extra key names to try (besides the label itself).
	 *
	 * @return array<string, array<int,string>>
	 */
	function db_dx_columns() {
		return array(
			'Domain Name'               => array( 'domain_name' ),
			'Price'                     => array(),
			'Category'                  => array( 'domain_category' ),
			'Domain as Keywords'        => array( 'domain_keyword', 'domain_keywords', 'domain_as_keyword' ),
			'Domain Registration Date'  => array( 'domain_registration_date', 'registration_date' ),
			'Minimum Price'             => array( 'min_price', 'minimum_price', 'domain_min_price', 'domain_minimum_price' ),
			'Domain Price'              => array( 'domain_price' ),
			'Domain URL'                => array( 'domain_url' ),
			'Selling Options'           => array( 'selling_option', 'selling_options', 'domain_selling_options' ),
			'Booked Price'              => array( 'booked_price' ),
			'Booked By'                 => array( 'booked_by' ),
			'Booked From'               => array( 'booked_from' ),
			'Renew From'                => array( 'renew_from' ),
			'Booking Date'              => array( 'booking_date' ),
			'Last Renewal Price'        => array( 'last_renewal_price' ),
			'Total Renewal Price'       => array( 'total_renewal_price' ),
			'Renewal Date'              => array( 'renewal_date' ),
			'Booking Status'            => array( 'booking_status' ),
			'Parking Page'              => array( 'parking_page' ),
			'Nameserver'                => array( 'nameserver', 'nameservers', 'name_server', 'name_servers' ),
			'Domain Owner'              => array( 'domain_owner' ),
			'Domain Status'             => array( 'domain_status' ),
		);
	}
}

if ( ! function_exists( 'db_dx_norm' ) ) {
	/** "Domain_owner", "domain owner", "Domain Owner" => "domainowner". Pure. */
	function db_dx_norm( $s ) {
		return preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $s ) );
	}
}

if ( ! function_exists( 'db_dx_resolve' ) ) {
	/**
	 * Decides where each column comes from. Pure: tested offline.
	 *
	 * @param array<string, array<int,string>> $columns   db_dx_columns().
	 * @param array<int, array{name:string,label:string,key:string,type:string,taxonomy?:string}> $acf ACF fields on domain field groups.
	 * @param array<int,string>                $meta_keys Meta keys present on domain posts.
	 * @return array<string, array{kind:string, ref:string, note:string}> kind: acf | meta | title | tax | none
	 */
	function db_dx_resolve( array $columns, array $acf, array $meta_keys ) {
		$out = array();
		foreach ( $columns as $label => $alts ) {
			$want = array_unique( array_map( 'db_dx_norm', array_merge( array( $label ), $alts ) ) );
			$hit  = null;
			// ACF: the label exactly as shown on the edit screen wins, then the field name.
			foreach ( array( 'label', 'name' ) as $prop ) {
				foreach ( $want as $w ) {
					foreach ( $acf as $f ) {
						if ( db_dx_norm( $f[ $prop ] ) === $w ) {
							$hit = array( 'kind' => 'acf', 'ref' => $f['name'], 'note' => 'ACF field "' . $f['label'] . '" (' . $f['name'] . ', ' . $f['type'] . ')' );
							// A taxonomy field is read as term names, whatever its return format.
							if ( 'taxonomy' === $f['type'] && ! empty( $f['taxonomy'] ) ) {
								$hit['kind'] = 'tax';
								$hit['ref']  = $f['taxonomy'];
							}
							break 3;
						}
					}
				}
			}
			if ( ! $hit ) {
				foreach ( $want as $w ) {
					foreach ( $meta_keys as $k ) {
						if ( '_' !== substr( $k, 0, 1 ) && db_dx_norm( $k ) === $w ) {
							$hit = array( 'kind' => 'meta', 'ref' => $k, 'note' => 'Custom field ' . $k );
							break 2;
						}
					}
				}
			}
			if ( ! $hit && 'Domain Name' === $label ) {
				$hit = array( 'kind' => 'title', 'ref' => '', 'note' => 'Post title (the domain as entered in the admin)' );
			}
			if ( ! $hit && 'Category' === $label ) {
				$hit = array( 'kind' => 'tax', 'ref' => 'domain_category', 'note' => 'Domain categories (taxonomy domain_category)' );
			}
			$out[ $label ] = $hit ? $hit : array( 'kind' => 'none', 'ref' => '', 'note' => 'Not configured on this site: left blank' );
		}
		return $out;
	}
}

if ( ! function_exists( 'db_dx_apply_overrides' ) ) {
	/**
	 * Applies the choices made on the export screen. Pure: tested offline.
	 *
	 * @param array<string, array{kind:string, ref:string, note:string}> $map       From db_dx_resolve().
	 * @param array<string,string>                                        $overrides Column => meta key, or '__none'.
	 * @param array<int,string>                                           $meta_keys Meta keys present on domain posts.
	 */
	function db_dx_apply_overrides( array $map, array $overrides, array $meta_keys ) {
		foreach ( $overrides as $label => $key ) {
			$key = (string) $key;
			if ( ! isset( $map[ $label ] ) || '' === $key ) {
				continue;
			}
			if ( '__none' === $key ) {
				$map[ $label ] = array( 'kind' => 'none', 'ref' => '', 'note' => 'Left blank (chosen on the export screen)' );
			} elseif ( in_array( $key, $meta_keys, true ) ) {
				$map[ $label ] = array( 'kind' => 'meta', 'ref' => $key, 'note' => 'Custom field ' . $key . ' (chosen on the export screen)' );
			}
		}
		return $map;
	}
}

if ( ! function_exists( 'db_dx_flatten' ) ) {
	/** Any stored or formatted value as plain text. Pure. */
	function db_dx_flatten( $v ) {
		if ( null === $v || false === $v ) {
			return '';
		}
		if ( is_bool( $v ) ) {
			return $v ? 'Yes' : 'No';
		}
		if ( is_scalar( $v ) ) {
			return trim( (string) $v );
		}
		if ( is_object( $v ) ) {
			foreach ( array( 'name', 'post_title', 'display_name', 'user_email', 'label' ) as $p ) {
				if ( isset( $v->$p ) && '' !== (string) $v->$p ) {
					return trim( (string) $v->$p );
				}
			}
			return '';
		}
		if ( is_array( $v ) ) {
			// ACF link / choice arrays.
			foreach ( array( 'url', 'label', 'title', 'display_name', 'name' ) as $p ) {
				if ( isset( $v[ $p ] ) && is_scalar( $v[ $p ] ) && ! isset( $v[0] ) ) {
					return trim( (string) $v[ $p ] );
				}
			}
			$parts = array();
			foreach ( $v as $x ) {
				$t = db_dx_flatten( $x );
				if ( '' !== $t ) {
					$parts[] = $t;
				}
			}
			return implode( ', ', $parts );
		}
		return '';
	}
}

if ( ! function_exists( 'db_dx_xml' ) ) {
	/** Text safe for an XML text node (drops control characters Excel rejects). Pure. */
	function db_dx_xml( $s ) {
		$s = (string) $s;
		if ( function_exists( 'mb_convert_encoding' ) ) {
			$s = mb_convert_encoding( $s, 'UTF-8', 'UTF-8' );
		}
		$s = preg_replace( '/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $s );
		return htmlspecialchars( (string) $s, ENT_QUOTES | ENT_XML1, 'UTF-8' );
	}
}

if ( ! function_exists( 'db_dx_col' ) ) {
	/** 0 => A, 25 => Z, 26 => AA. Pure. */
	function db_dx_col( $i ) {
		$s = '';
		for ( $i = (int) $i + 1; $i > 0; $i = intdiv( $i - 1, 26 ) ) {
			$s = chr( 65 + ( $i - 1 ) % 26 ) . $s;
		}
		return $s;
	}
}

if ( ! function_exists( 'db_dx_sheet_xml' ) ) {
	/**
	 * One worksheet. Row 1 is bold and frozen; plain numbers are stored as numbers,
	 * everything else as text (so leading zeros and long digit strings survive). Pure.
	 *
	 * @param array<int, array<int,string>> $rows
	 * @param array<int,int>                $widths Column widths in characters.
	 */
	function db_dx_sheet_xml( array $rows, array $widths = array() ) {
		$x  = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
		$x .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
		$x .= '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>';
		if ( $widths ) {
			$x .= '<cols>';
			foreach ( array_values( $widths ) as $i => $w ) {
				$x .= '<col min="' . ( $i + 1 ) . '" max="' . ( $i + 1 ) . '" width="' . max( 6, min( 80, (int) $w ) ) . '" customWidth="1"/>';
			}
			$x .= '</cols>';
		}
		$x .= '<sheetData>';
		foreach ( array_values( $rows ) as $r => $row ) {
			$x .= '<row r="' . ( $r + 1 ) . '">';
			foreach ( array_values( $row ) as $c => $val ) {
				$val = (string) $val;
				if ( '' === $val ) {
					continue;
				}
				$ref   = db_dx_col( $c ) . ( $r + 1 );
				$style = 0 === $r ? ' s="1"' : '';
				if ( $r > 0 && preg_match( '/^-?(0|[1-9][0-9]{0,14})(\.[0-9]{1,6})?$/', $val ) ) {
					$x .= '<c r="' . $ref . '"' . $style . '><v>' . $val . '</v></c>';
				} else {
					$x .= '<c r="' . $ref . '" t="inlineStr"' . $style . '><is><t xml:space="preserve">' . db_dx_xml( $val ) . '</t></is></c>';
				}
			}
			$x .= '</row>';
		}
		$x .= '</sheetData>';
		if ( count( $rows ) > 1 && ! empty( $rows[0] ) ) {
			$x .= '<autoFilter ref="A1:' . db_dx_col( count( $rows[0] ) - 1 ) . count( $rows ) . '"/>';
		}
		$x .= '</worksheet>';
		return $x;
	}
}

if ( ! function_exists( 'db_dx_write_xlsx' ) ) {
	/**
	 * Writes an .xlsx file. Pure apart from the file it writes.
	 *
	 * @param string                                                  $file   Target path.
	 * @param array<string, array{rows:array, widths?:array<int,int>}> $sheets Sheet name => rows.
	 * @return bool
	 */
	function db_dx_write_xlsx( $file, array $sheets ) {
		if ( ! class_exists( 'ZipArchive' ) ) {
			return false;
		}
		$zip = new ZipArchive();
		if ( true !== $zip->open( $file, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) {
			return false;
		}
		$names = array_keys( $sheets );
		$ct    = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
		$wb    = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>';
		$rels  = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
		foreach ( $names as $i => $name ) {
			$n     = $i + 1;
			$ct   .= '<Override PartName="/xl/worksheets/sheet' . $n . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
			$safe  = substr( preg_replace( '#[\\\\/?*\[\]:]#', ' ', (string) $name ), 0, 31 );
			$wb   .= '<sheet name="' . db_dx_xml( $safe ) . '" sheetId="' . $n . '" r:id="rId' . $n . '"/>';
			$rels .= '<Relationship Id="rId' . $n . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $n . '.xml"/>';
			$zip->addFromString( 'xl/worksheets/sheet' . $n . '.xml', db_dx_sheet_xml( $sheets[ $name ]['rows'], $sheets[ $name ]['widths'] ?? array() ) );
		}
		$n     = count( $names ) + 1;
		$rels .= '<Relationship Id="rId' . $n . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
		$ct   .= '</Types>';
		$wb   .= '</sheets></workbook>';
		$zip->addFromString( '[Content_Types].xml', $ct );
		$zip->addFromString( '_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>' );
		$zip->addFromString( 'xl/workbook.xml', $wb );
		$zip->addFromString( 'xl/_rels/workbook.xml.rels', $rels );
		$zip->addFromString( 'xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>' );
		return $zip->close();
	}
}

/* ---- WordPress side ------------------------------------------------------ */

if ( ! function_exists( 'db_dx_statuses' ) ) {
	/** Post statuses counted as "added to the admin" (everything but Trash and auto-drafts). */
	function db_dx_statuses() {
		return array( 'publish', 'draft', 'pending', 'private', 'future' );
	}
}

if ( ! function_exists( 'db_dx_acf_fields' ) ) {
	/** ACF fields on field groups shown for domains, flattened (group subfields included). */
	function db_dx_acf_fields() {
		if ( ! function_exists( 'acf_get_field_groups' ) || ! function_exists( 'acf_get_fields' ) ) {
			return array();
		}
		$out  = array();
		$walk = function ( $fields ) use ( &$walk, &$out ) {
			foreach ( (array) $fields as $f ) {
				if ( ! is_array( $f ) || empty( $f['name'] ) ) {
					continue;
				}
				if ( in_array( $f['type'] ?? '', array( 'tab', 'message', 'accordion' ), true ) ) {
					continue;
				}
				$out[] = array( 'name' => (string) $f['name'], 'label' => (string) ( $f['label'] ?? '' ), 'key' => (string) ( $f['key'] ?? '' ), 'type' => (string) ( $f['type'] ?? '' ), 'taxonomy' => is_string( $f['taxonomy'] ?? null ) ? $f['taxonomy'] : '' );
			}
		};
		foreach ( (array) acf_get_field_groups( array( 'post_type' => 'domain' ) ) as $g ) {
			$walk( acf_get_fields( $g ) );
		}
		return $out;
	}
}

if ( ! function_exists( 'db_dx_meta_keys' ) ) {
	/** Meta keys used on domain posts. */
	function db_dx_meta_keys() {
		global $wpdb;
		return array_map( 'strval', (array) $wpdb->get_col( "SELECT DISTINCT pm.meta_key FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE p.post_type = 'domain' AND pm.meta_key NOT LIKE '\\_%' LIMIT 2000" ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
}

if ( ! function_exists( 'db_dx_key_counts' ) ) {
	/**
	 * Every custom field on domains (not Trash) with the number of domains that
	 * have a value in it. Names and counts only, never values. Cached 15 minutes.
	 *
	 * @return array<string,int>
	 */
	function db_dx_key_counts( $fresh = false ) {
		$cached = $fresh ? false : get_transient( 'db_dx_key_counts' );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		global $wpdb;
		$st   = "'" . implode( "','", array_map( 'esc_sql', db_dx_statuses() ) ) . "'";
		$rows = (array) $wpdb->get_results( "SELECT pm.meta_key AS k, COUNT(DISTINCT pm.post_id) AS n FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE p.post_type = 'domain' AND p.post_status IN ({$st}) AND pm.meta_key NOT LIKE '\\_%' AND pm.meta_value <> '' GROUP BY pm.meta_key ORDER BY pm.meta_key LIMIT 2000", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
		$out  = array();
		foreach ( $rows as $r ) {
			$out[ (string) $r['k'] ] = (int) $r['n'];
		}
		set_transient( 'db_dx_key_counts', $out, 15 * MINUTE_IN_SECONDS );
		return $out;
	}
}

if ( ! function_exists( 'db_dx_overrides' ) ) {
	/** Column => meta key chosen on the export screen ('__none' = leave blank). */
	function db_dx_overrides() {
		$o = get_option( 'db_dx_overrides', array() );
		return is_array( $o ) ? array_map( 'strval', $o ) : array();
	}
}

if ( ! function_exists( 'db_dx_map' ) ) {
	/** Where each column comes from on this site: automatic match, then the screen's choices. */
	function db_dx_map() {
		$keys = db_dx_meta_keys();
		return db_dx_apply_overrides( db_dx_resolve( db_dx_columns(), db_dx_acf_fields(), $keys ), db_dx_overrides(), $keys );
	}
}

if ( ! function_exists( 'db_dx_counts' ) ) {
	/** Domain count per status (statuses from db_dx_statuses()), plus 'total'. */
	function db_dx_counts() {
		$c     = wp_count_posts( 'domain' );
		$out   = array();
		$total = 0;
		foreach ( db_dx_statuses() as $s ) {
			$n          = isset( $c->$s ) ? (int) $c->$s : 0;
			$out[ $s ]  = $n;
			$total     += $n;
		}
		$out['total'] = $total;
		$out['trash'] = isset( $c->trash ) ? (int) $c->trash : 0;
		return $out;
	}
}

if ( ! function_exists( 'db_dx_value' ) ) {
	/** One cell. */
	function db_dx_value( WP_Post $p, array $src ) {
		switch ( $src['kind'] ) {
			case 'acf':
				return db_dx_flatten( function_exists( 'get_field' ) ? get_field( $src['ref'], $p->ID, true ) : get_post_meta( $p->ID, $src['ref'], true ) );
			case 'meta':
				$vals = get_post_meta( $p->ID, $src['ref'], false );
				return db_dx_flatten( 1 === count( $vals ) ? maybe_unserialize( $vals[0] ) : array_map( 'maybe_unserialize', $vals ) );
			case 'title':
				return trim( wp_strip_all_tags( html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ) ) );
			case 'tax':
				$t = get_the_terms( $p, $src['ref'] );
				return is_array( $t ) ? implode( ', ', wp_list_pluck( $t, 'name' ) ) : '';
		}
		return '';
	}
}

if ( ! function_exists( 'db_dx_build' ) ) {
	/** Builds the workbook in a temporary file and returns its path, or ''. */
	function db_dx_build() {
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		$cols   = db_dx_columns();
		$map    = db_dx_map();
		$head   = array_merge( array_keys( $cols ), array( 'Post ID', 'WordPress status', 'Listing page' ) );
		$rows   = array( $head );
		$labels = array( 'publish' => 'Published', 'draft' => 'Draft', 'pending' => 'Pending review', 'private' => 'Private', 'future' => 'Scheduled' );
		$page   = 1;
		do {
			$ids = get_posts( array(
				'post_type'        => 'domain',
				'post_status'      => db_dx_statuses(),
				'posts_per_page'   => 500,
				'paged'            => $page,
				'orderby'          => 'title',
				'order'            => 'ASC',
				'fields'           => 'ids',
				'suppress_filters' => true,
				'no_found_rows'    => true,
			) );
			if ( ! $ids ) {
				break;
			}
			update_meta_cache( 'post', $ids );
			update_object_term_cache( $ids, 'domain' );
			foreach ( $ids as $id ) {
				$p = get_post( $id );
				if ( ! $p instanceof WP_Post ) {
					continue;
				}
				$row = array();
				foreach ( $map as $src ) {
					$row[] = db_dx_value( $p, $src );
				}
				$row[]  = (string) $p->ID;
				$row[]  = $labels[ $p->post_status ] ?? $p->post_status;
				$row[]  = 'publish' === $p->post_status ? (string) get_permalink( $p ) : '';
				$rows[] = $row;
			}
			if ( function_exists( 'wp_cache_flush_runtime' ) ) {
				wp_cache_flush_runtime();
			}
			++$page;
		} while ( count( $ids ) === 500 );

		$counts  = db_dx_counts();
		$summary = array(
			array( 'Item', 'Value' ),
			array( 'Site', home_url( '/' ) ),
			array( 'Exported (UTC)', gmdate( 'Y-m-d H:i:s' ) ),
			array( 'Total domains (all statuses except Trash)', (string) ( count( $rows ) - 1 ) ),
		);
		foreach ( db_dx_statuses() as $s ) {
			$summary[] = array( 'Domains: ' . $labels[ $s ], (string) $counts[ $s ] );
		}
		$summary[] = array( 'In Trash (not exported)', (string) $counts['trash'] );
		$mapping   = array( array( 'Column', 'Read from', 'Rows with a value' ) );
		$i         = 0;
		foreach ( $map as $label => $src ) {
			$filled = 0;
			for ( $r = 1, $n = count( $rows ); $r < $n; $r++ ) {
				if ( '' !== $rows[ $r ][ $i ] ) {
					++$filled;
				}
			}
			$mapping[] = array( $label, $src['note'], (string) $filled );
			++$i;
		}

		$used = array();
		foreach ( $map as $label => $src ) {
			if ( in_array( $src['kind'], array( 'meta', 'acf' ), true ) ) {
				$used[ $src['ref'] ][] = $label;
			}
		}
		$fields = array( array( 'Custom field on domains', 'Domains with a value', 'Used for column' ) );
		foreach ( db_dx_key_counts() as $k => $n ) {
			$fields[] = array( $k, (string) $n, implode( ', ', $used[ $k ] ?? array() ) );
		}

		$file = wp_tempnam( 'domains-export.xlsx' );
		$ok   = db_dx_write_xlsx( $file, array(
			'Domains'       => array( 'rows' => $rows, 'widths' => array_merge( array( 32 ), array_fill( 0, count( $head ) - 2, 18 ), array( 50 ) ) ),
			'Summary'       => array( 'rows' => $summary, 'widths' => array( 44, 50 ) ),
			'Field mapping' => array( 'rows' => $mapping, 'widths' => array( 28, 70, 18 ) ),
			'All custom fields' => array( 'rows' => $fields, 'widths' => array( 36, 20, 40 ) ),
		) );
		return $ok ? $file : '';
	}
}

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=domain', 'Export domains to Excel', 'Export to Excel', 'manage_options', 'db-domain-export', function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$c   = db_dx_counts();
		$map  = db_dx_map();
		$auto = db_dx_resolve( db_dx_columns(), db_dx_acf_fields(), db_dx_meta_keys() );
		$ov   = db_dx_overrides();
		$kc   = db_dx_key_counts( isset( $_GET['refresh'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		echo '<div class="wrap"><h1>Export domains to Excel</h1>';
		if ( isset( $_GET['saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo '<div class="notice notice-success"><p>Column choices saved. The next download uses them.</p></div>';
		}
		if ( isset( $_GET['failed'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo '<div class="notice notice-error"><p>The workbook could not be created (the server needs the PHP zip extension and a writable temporary folder).</p></div>';
		}
		echo '<p style="font-size:15px"><strong>' . esc_html( number_format_i18n( $c['total'] ) ) . ' domains</strong> are added: ';
		$parts = array();
		foreach ( array( 'publish' => 'published', 'draft' => 'draft', 'pending' => 'pending review', 'private' => 'private', 'future' => 'scheduled' ) as $s => $l ) {
			if ( $c[ $s ] ) {
				$parts[] = number_format_i18n( $c[ $s ] ) . ' ' . $l;
			}
		}
		echo esc_html( $parts ? implode( ', ', $parts ) : 'none' ) . '. ' . esc_html( number_format_i18n( $c['trash'] ) ) . ' in Trash (not exported).</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'db_domain_export' );
		echo '<input type="hidden" name="action" value="db_domain_export"><p><button class="button button-primary button-hero">Download Excel (.xlsx)</button></p></form>';
		echo '<h2>Where each column comes from</h2>';
		echo '<p style="max-width:980px">Each column is matched automatically to the field with the same name. If a column shows &ldquo;Not configured&rdquo; but the data is kept under another name, pick that field in the list and save. Numbers in brackets are how many domains have a value in that field.</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'db_domain_export_map' );
		echo '<input type="hidden" name="action" value="db_domain_export_map"><table class="widefat striped" style="max-width:1100px"><thead><tr><th style="width:200px">Column</th><th>Read from now</th><th style="width:340px">Choose another field</th></tr></thead><tbody>';
		foreach ( $map as $label => $src ) {
			$cur = $ov[ $label ] ?? '';
			echo '<tr><td>' . esc_html( $label ) . '</td><td' . ( 'none' === $src['kind'] ? ' style="color:#b32d2e"' : '' ) . '>' . esc_html( $src['note'] ) . '</td><td>';
			if ( in_array( $src['kind'], array( 'title', 'tax' ), true ) && '' === $cur ) {
				echo '<select name="map[' . esc_attr( $label ) . ']" style="max-width:320px"><option value="">Automatic</option>';
			} else {
				echo '<select name="map[' . esc_attr( $label ) . ']" style="max-width:320px"><option value="">Automatic: ' . esc_html( $auto[ $label ]['note'] ) . '</option>';
			}
			echo '<option value="__none"' . selected( $cur, '__none', false ) . '>Leave blank</option>';
			foreach ( $kc as $k => $n ) {
				echo '<option value="' . esc_attr( $k ) . '"' . selected( $cur, $k, false ) . '>' . esc_html( $k . ' (' . number_format_i18n( $n ) . ')' ) . '</option>';
			}
			echo '</select></td></tr>';
		}
		echo '</tbody></table><p><button class="button">Save column choices</button></p></form>';

		$used = array();
		foreach ( $map as $label => $src ) {
			if ( in_array( $src['kind'], array( 'meta', 'acf' ), true ) ) {
				$used[ $src['ref'] ][] = $label;
			}
		}
		echo '<h2>All custom fields on domains</h2><p>Field names and how many domains have a value (values are not shown). <a href="' . esc_url( admin_url( 'edit.php?post_type=domain&page=db-domain-export&refresh=1' ) ) . '">Recount</a></p>';
		echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th>Field</th><th style="width:160px">Domains with a value</th><th>Used for column</th></tr></thead><tbody>';
		foreach ( $kc as $k => $n ) {
			echo '<tr><td><code>' . esc_html( $k ) . '</code></td><td>' . esc_html( number_format_i18n( $n ) ) . '</td><td>' . esc_html( implode( ', ', $used[ $k ] ?? array() ) ) . '</td></tr>';
		}
		echo '</tbody></table><p>The workbook has these sheets: Domains, Summary (totals per status), Field mapping and All custom fields.</p></div>';
	} );
} );

add_action( 'admin_post_db_domain_export_map', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	check_admin_referer( 'db_domain_export_map' );
	$in   = isset( $_POST['map'] ) && is_array( $_POST['map'] ) ? wp_unslash( $_POST['map'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$keys = db_dx_meta_keys();
	$save = array();
	foreach ( array_keys( db_dx_columns() ) as $label ) {
		$v = isset( $in[ $label ] ) ? (string) $in[ $label ] : '';
		if ( '__none' === $v || in_array( $v, $keys, true ) ) {
			$save[ $label ] = $v;
		}
	}
	update_option( 'db_dx_overrides', $save, false );
	wp_safe_redirect( admin_url( 'edit.php?post_type=domain&page=db-domain-export&saved=1' ) );
	exit;
} );

add_action( 'admin_post_db_domain_export', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	check_admin_referer( 'db_domain_export' );
	$file = db_dx_build();
	if ( '' === $file || ! is_readable( $file ) ) {
		wp_safe_redirect( admin_url( 'edit.php?post_type=domain&page=db-domain-export&failed=1' ) );
		exit;
	}
	nocache_headers();
	header( 'Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' );
	header( 'Content-Disposition: attachment; filename="domains-' . gmdate( 'Y-m-d' ) . '.xlsx"' );
	header( 'Content-Length: ' . filesize( $file ) );
	readfile( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	@unlink( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	exit;
} );
