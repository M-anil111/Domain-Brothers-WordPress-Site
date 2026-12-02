<?php
/**
 * Domains > Import from Excel: adds and updates domains from a sheet laid out
 * like the export (Domains > Export to Excel), in .xlsx or .csv.
 *
 * Steps (administrators only, every step nonce-checked):
 *   1. Upload. The file is read once; the rows are kept in a private job file
 *      (uploads/db-import/<random>.php, which exits if requested directly).
 *   2. Preview. Each row is matched to a domain: by Post ID when the row has
 *      one, otherwise by Domain Name. It shows how many domains will be added,
 *      updated or skipped, which columns are written to which field, and every
 *      row problem, before anything is changed.
 *   3. Import, 100 rows per request (the page reloads itself until done), so a
 *      sheet of 18,000 domains does not hit the server's time limit.
 *
 * Columns are written to the same fields the export reads (db_dx_map(),
 * including choices saved on the export screen). "Shown to Visitors As" is
 * worked out by the site and is never imported; a column with no configured
 * field is reported and skipped. A blank cell leaves the field as it is,
 * unless "Blank cells clear the field" is ticked.
 *
 * Safe by design:
 *   - Only fields that differ are written; unchanged rows are not touched.
 *   - Title and status changes go through wp_update_post(); every other
 *     custom field that changes during that save (for example a theme box
 *     that saves its fields from the form) is put back.
 *   - Transfer stage changes are stored without the emails the edit screen
 *     sends; registry lookups are not run for each imported domain.
 *   - Rows under "Summary by status" (the export's footer) are ignored.
 *
 * @package DomainBrothers
 */

defined( 'ABSPATH' ) || exit;

/* ---- Reading files (pure apart from reading the file) ------------------- */

if ( ! function_exists( 'db_di_number' ) ) {
	/** A numeric cell from Excel as plain text: 2500.0 => 2500, 9.4999999999 => 9.5. Pure. */
	function db_di_number( $v ) {
		$v = trim( (string) $v );
		if ( ! is_numeric( $v ) ) {
			return $v;
		}
		if ( preg_match( '/^-?\d+$/', $v ) ) {
			return $v;
		}
		$out = rtrim( rtrim( sprintf( '%.10F', (float) $v ), '0' ), '.' );
		return '-0' === $out ? '0' : $out;
	}
}

if ( ! function_exists( 'db_di_col_index' ) ) {
	/** "A1" => 0, "AA7" => 26. Pure. */
	function db_di_col_index( $ref ) {
		$letters = preg_replace( '/[^A-Z]/', '', strtoupper( (string) $ref ) );
		$n       = 0;
		for ( $i = 0, $l = strlen( $letters ); $i < $l; $i++ ) {
			$n = $n * 26 + ( ord( $letters[ $i ] ) - 64 );
		}
		return $n - 1;
	}
}

if ( ! function_exists( 'db_di_read_xlsx' ) ) {
	/**
	 * Rows of the "Domains" sheet (or the first sheet) of an .xlsx file.
	 *
	 * @return array{rows: array<int, array<int,string>>, error: string}
	 */
	function db_di_read_xlsx( $file ) {
		if ( ! class_exists( 'ZipArchive' ) || ! class_exists( 'XMLReader' ) ) {
			return array( 'rows' => array(), 'error' => 'The server cannot read .xlsx files (PHP zip or XMLReader missing). Save the sheet as CSV and import that.' );
		}
		$zip = new ZipArchive();
		if ( true !== $zip->open( $file ) ) {
			return array( 'rows' => array(), 'error' => 'The file is not a valid .xlsx workbook.' );
		}
		$read = function ( $name ) use ( $zip ) {
			$s = $zip->getFromName( $name );
			return false === $s ? '' : $s;
		};
		$prev = libxml_use_internal_errors( true );

		// Which part holds the sheet.
		$target = 'xl/worksheets/sheet1.xml';
		$wb     = $read( 'xl/workbook.xml' );
		$rels   = $read( 'xl/_rels/workbook.xml.rels' );
		if ( '' !== $wb && '' !== $rels ) {
			$wbx = simplexml_load_string( $wb, 'SimpleXMLElement', LIBXML_NONET );
			$rx  = simplexml_load_string( $rels, 'SimpleXMLElement', LIBXML_NONET );
			if ( $wbx && $rx ) {
				$map = array();
				foreach ( $rx->Relationship as $r ) {
					$map[ (string) $r['Id'] ] = (string) $r['Target'];
				}
				$pick = '';
				foreach ( $wbx->sheets->sheet as $sh ) {
					$rid = (string) $sh->attributes( 'http://schemas.openxmlformats.org/officeDocument/2006/relationships' )->id;
					if ( '' === $pick || 0 === strcasecmp( (string) $sh['name'], 'Domains' ) ) {
						$pick = $map[ $rid ] ?? '';
						if ( 0 === strcasecmp( (string) $sh['name'], 'Domains' ) ) {
							break;
						}
					}
				}
				if ( '' !== $pick ) {
					$pick   = ltrim( $pick, '/' );
					$target = 0 === strpos( $pick, 'xl/' ) ? $pick : 'xl/' . $pick;
				}
			}
		}

		// Shared strings (Excel stores most text there once a file is saved).
		$shared = array();
		$ss     = $read( 'xl/sharedStrings.xml' );
		if ( '' !== $ss ) {
			$xr = new XMLReader();
			$xr->XML( $ss, 'UTF-8', LIBXML_NONET );
			$more = $xr->read();
			while ( $more ) {
				if ( XMLReader::ELEMENT === $xr->nodeType && 'si' === $xr->localName ) {
					$node = $xr->expand();
					$text = '';
					if ( $node ) {
						foreach ( $node->getElementsByTagName( 't' ) as $t ) {
							// Phonetic runs (rPh) are not part of the text.
							if ( 'rPh' !== $t->parentNode->localName ) {
								$text .= $t->textContent;
							}
						}
					}
					$shared[] = $text;
					$more = $xr->next(); // Already on the next <si>: do not read() past it.
					continue;
				}
				$more = $xr->read();
			}
			$xr->close();
		}

		$xml = $read( $target );
		$zip->close();
		if ( '' === $xml ) {
			libxml_use_internal_errors( $prev );
			return array( 'rows' => array(), 'error' => 'The workbook has no readable sheet.' );
		}
		$rows = array();
		$xr   = new XMLReader();
		$xr->XML( $xml, 'UTF-8', LIBXML_NONET | LIBXML_PARSEHUGE );
		$r = -1;
		while ( $xr->read() ) {
			if ( XMLReader::ELEMENT !== $xr->nodeType ) {
				continue;
			}
			if ( 'row' === $xr->localName ) {
				$num = (int) $xr->getAttribute( 'r' );
				$r   = $num > 0 ? $num - 1 : $r + 1;
				$rows[ $r ] = $rows[ $r ] ?? array();
				continue;
			}
			if ( 'c' !== $xr->localName ) {
				continue;
			}
			$ref  = (string) $xr->getAttribute( 'r' );
			$type = (string) $xr->getAttribute( 't' );
			$node = $xr->expand();
			if ( ! $node ) {
				continue;
			}
			$col = '' !== $ref ? db_di_col_index( $ref ) : count( $rows[ $r ] ?? array() );
			$v   = '';
			$vn  = $node->getElementsByTagName( 'v' );
			$raw = $vn->length ? $vn->item( 0 )->textContent : '';
			switch ( $type ) {
				case 's':
					$v = $shared[ (int) $raw ] ?? '';
					break;
				case 'inlineStr':
					foreach ( $node->getElementsByTagName( 't' ) as $t ) {
						$v .= $t->textContent;
					}
					break;
				case 'b':
					$v = '1' === $raw ? 'TRUE' : 'FALSE';
					break;
				case 'e':
					$v = '';
					break;
				case 'str':
					$v = $raw;
					break;
				default:
					$v = db_di_number( $raw );
			}
			if ( $r >= 0 ) {
				$rows[ $r ][ $col ] = $v;
			}
		}
		$xr->close();
		libxml_use_internal_errors( $prev );

		// Dense rows, in order, keeping blank rows so row numbers match Excel's.
		$out  = array();
		$last = $rows ? max( array_keys( $rows ) ) : -1;
		for ( $ri = 0; $ri <= $last; $ri++ ) {
			$row = $rows[ $ri ] ?? array();
			if ( ! $row ) {
				$out[] = array();
				continue;
			}
			$max  = max( array_keys( $row ) );
			$line = array();
			for ( $i = 0; $i <= $max; $i++ ) {
				$line[] = isset( $row[ $i ] ) ? (string) $row[ $i ] : '';
			}
			$out[] = $line;
		}
		return array( 'rows' => $out, 'error' => '' );
	}
}

if ( ! function_exists( 'db_di_read_csv' ) ) {
	/**
	 * Rows of a CSV file (comma, semicolon or tab separated, UTF-8 with or without BOM).
	 *
	 * @return array{rows: array<int, array<int,string>>, error: string}
	 */
	function db_di_read_csv( $file ) {
		$fh = fopen( $file, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! $fh ) {
			return array( 'rows' => array(), 'error' => 'The file could not be read.' );
		}
		$first = (string) fgets( $fh );
		$first = preg_replace( '/^\xEF\xBB\xBF/', '', $first );
		$delim = ',';
		foreach ( array( ';', "\t" ) as $d ) {
			if ( substr_count( $first, $d ) > substr_count( $first, $delim ) ) {
				$delim = $d;
			}
		}
		rewind( $fh );
		$rows = array();
		$n    = 0;
		while ( false !== ( $line = fgetcsv( $fh, 0, $delim, '"', '' ) ) ) {
			if ( 0 === $n && isset( $line[0] ) ) {
				$line[0] = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $line[0] );
			}
			$row = array();
			foreach ( $line as $cell ) {
				$cell = (string) $cell;
				if ( ! preg_match( '//u', $cell ) ) {
					$cell = function_exists( 'mb_convert_encoding' ) ? mb_convert_encoding( $cell, 'UTF-8', 'Windows-1252' ) : $cell;
				}
				$row[] = $cell;
			}
			$rows[] = array( null ) === $line ? array() : $row;
			++$n;
		}
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		return array( 'rows' => $rows, 'error' => '' );
	}
}

/* ---- Planning (pure) ----------------------------------------------------- */

if ( ! function_exists( 'db_di_date_columns' ) ) {
	function db_di_date_columns() {
		return array( 'Domain Registration Date', 'Booking Date', 'Renewal Date', 'Sold On' );
	}
}

if ( ! function_exists( 'db_di_excel_date' ) ) {
	/** An Excel date serial (45962) as 2025-11-01; any other text unchanged. Pure. */
	function db_di_excel_date( $v ) {
		$v = trim( (string) $v );
		if ( preg_match( '/^\d{4,5}(\.\d+)?$/', $v ) && (float) $v >= 20000 && (float) $v <= 80000 ) {
			return gmdate( 'Y-m-d', (int) round( ( floor( (float) $v ) - 25569 ) * 86400 ) );
		}
		return $v;
	}
}

if ( ! function_exists( 'db_di_status_from_label' ) ) {
	/** "Published" => publish, ... ; '' when unknown. Pure. */
	function db_di_status_from_label( $label ) {
		$m = array(
			'published'      => 'publish',
			'publish'        => 'publish',
			'draft'          => 'draft',
			'pending review' => 'pending',
			'pending'        => 'pending',
			'private'        => 'private',
			'privately published' => 'private',
			'scheduled'      => 'future',
		);
		return $m[ strtolower( trim( (string) $label ) ) ] ?? '';
	}
}

if ( ! function_exists( 'db_di_valid_domain' ) ) {
	/** True for a name that looks like a domain (letters, digits, hyphens, dots, IDN). Pure. */
	function db_di_valid_domain( $name ) {
		$name = strtolower( trim( (string) $name ) );
		return strlen( $name ) <= 253 && (bool) preg_match( '/^(?=.{1,253}$)([\p{L}\p{N}](?:[\p{L}\p{N}-]{0,61}[\p{L}\p{N}])?\.)+[\p{L}]{2,63}$/u', $name );
	}
}

if ( ! function_exists( 'db_di_plan' ) ) {
	/**
	 * Reads the sheet's header, matches each row to a domain and decides what
	 * happens to it. Pure: tested offline.
	 *
	 * @param array<int, array<int,string>> $rows        Sheet rows, header first.
	 * @param array<int,string>             $labels      Export column labels (db_dx_columns() keys).
	 * @param array<string, array<int,int>> $title_index lower-case domain name => post IDs.
	 * @param array<int,bool>               $domain_ids  ID => true for every existing domain.
	 * @param string                        $mode        add_update | add | update
	 * @return array{error:string, columns:array<int,string>, unknown:array<int,string>, rows:array<int,array>, counts:array<string,int>}
	 */
	function db_di_plan( array $rows, array $labels, array $title_index, array $domain_ids, $mode = 'add_update' ) {
		$res = array( 'error' => '', 'columns' => array(), 'unknown' => array(), 'rows' => array(), 'counts' => array( 'add' => 0, 'update' => 0, 'skip' => 0, 'error' => 0 ) );
		// The header is the first row that names "Domain Name" or "Post ID".
		$want = array();
		foreach ( array_merge( $labels, array( 'Post ID', 'WordPress status', 'Listing page' ) ) as $l ) {
			$want[ db_dx_norm( $l ) ] = $l;
		}
		$hi = -1;
		foreach ( $rows as $i => $row ) {
			$norm = array_map( 'db_dx_norm', $row );
			if ( in_array( 'domainname', $norm, true ) || in_array( 'postid', $norm, true ) ) {
				$hi = $i;
				break;
			}
			if ( $i > 20 ) {
				break;
			}
		}
		if ( $hi < 0 ) {
			$res['error'] = 'No header row found. The first row must name the columns, including "Domain Name" (or "Post ID"), as in the export.';
			return $res;
		}
		foreach ( $rows[ $hi ] as $c => $h ) {
			$n = db_dx_norm( $h );
			if ( '' === $n ) {
				continue;
			}
			if ( isset( $want[ $n ] ) ) {
				if ( ! in_array( $want[ $n ], $res['columns'], true ) ) {
					$res['columns'][ $c ] = $want[ $n ];
				}
			} else {
				$res['unknown'][] = (string) $h;
			}
		}
		if ( ! in_array( 'Domain Name', $res['columns'], true ) && ! in_array( 'Post ID', $res['columns'], true ) ) {
			$res['error'] = 'The sheet needs a "Domain Name" or a "Post ID" column.';
			return $res;
		}
		$seen  = array();
		$count = count( $rows );
		for ( $i = $hi + 1; $i < $count; $i++ ) {
			$row = $rows[ $i ];
			if ( isset( $row[0] ) && db_dx_norm( $row[0] ) === db_dx_norm( db_dx_summary_marker() ) ) {
				break; // The export's status summary.
			}
			$cells = array();
			foreach ( $res['columns'] as $c => $label ) {
				$v = isset( $row[ $c ] ) ? trim( (string) $row[ $c ] ) : '';
				if ( in_array( $label, db_di_date_columns(), true ) ) {
					$v = db_di_excel_date( $v );
				}
				$cells[ $label ] = $v;
			}
			if ( '' === implode( '', $cells ) ) {
				continue; // Empty line.
			}
			$line = array( 'line' => $i + 1, 'id' => 0, 'action' => 'skip', 'name' => '', 'cells' => $cells, 'note' => '' );
			$name = strtolower( trim( (string) ( $cells['Domain Name'] ?? '' ) ) );
			$pid  = (int) preg_replace( '/\D/', '', (string) ( $cells['Post ID'] ?? '' ) );
			$line['name'] = $name;
			if ( $pid > 0 ) {
				if ( ! isset( $domain_ids[ $pid ] ) ) {
					$line['action'] = 'error';
					$line['note']   = 'Post ID ' . $pid . ' is not a domain on this site.';
				} else {
					$line['id'] = $pid;
				}
			} elseif ( '' === $name ) {
				$line['action'] = 'error';
				$line['note']   = 'No Domain Name and no Post ID.';
			} elseif ( ! db_di_valid_domain( $name ) ) {
				$line['action'] = 'error';
				$line['note']   = '"' . $cells['Domain Name'] . '" is not a domain name.';
			} elseif ( isset( $title_index[ $name ] ) && count( $title_index[ $name ] ) > 1 ) {
				$line['action'] = 'error';
				$line['note']   = count( $title_index[ $name ] ) . ' domains are called ' . $name . ' (IDs ' . implode( ', ', $title_index[ $name ] ) . '); add the Post ID column to say which one.';
			} elseif ( isset( $title_index[ $name ] ) ) {
				$line['id'] = (int) $title_index[ $name ][0];
			}
			if ( 'error' !== $line['action'] ) {
				$key = $line['id'] ? 'id:' . $line['id'] : 'name:' . $name;
				if ( isset( $seen[ $key ] ) ) {
					$line['action'] = 'error';
					$line['note']   = 'Same domain as row ' . $seen[ $key ] . '; only the first is imported.';
				} else {
					$seen[ $key ] = $line['line'];
					if ( $line['id'] ) {
						$line['action'] = 'add' === $mode ? 'skip' : 'update';
						$line['note']   = 'add' === $mode ? 'Already exists (mode: add new only).' : '';
					} else {
						$line['action'] = 'update' === $mode ? 'skip' : 'add';
						$line['note']   = 'update' === $mode ? 'Not on the site (mode: update existing only).' : '';
					}
				}
			}
			++$res['counts'][ $line['action'] ];
			$res['rows'][] = $line;
		}
		return $res;
	}
}

if ( ! function_exists( 'db_di_convert' ) ) {
	/**
	 * A cell as the value to store for its column's source, or a problem. Pure.
	 *
	 * @return array{ok:bool, value:mixed, problem:string}
	 */
	function db_di_convert( $label, array $src, $v ) {
		$v = trim( (string) $v );
		switch ( $src['kind'] ) {
			case 'state':
				$m = array( 'automatic' => '', 'auto' => '', '' => '', 'not for sale' => 'not_for_sale', 'not_for_sale' => 'not_for_sale', 'sold' => 'sold' );
				$k = strtolower( $v );
				return isset( $m[ $k ] ) ? array( 'ok' => true, 'value' => $m[ $k ], 'problem' => '' ) : array( 'ok' => false, 'value' => null, 'problem' => $label . ': "' . $v . '" is not Automatic, Not for sale or Sold' );
			case 'stage':
				if ( '' === $v || 0 === strcasecmp( $v, 'Not started' ) ) {
					return array( 'ok' => true, 'value' => '', 'problem' => '' );
				}
				$stages = function_exists( 'db_transfer_stages' ) ? db_transfer_stages() : array();
				foreach ( $stages as $k => $l ) {
					if ( 0 === strcasecmp( $v, $l ) || 0 === strcasecmp( $v, $k ) ) {
						return array( 'ok' => true, 'value' => $k, 'problem' => '' );
					}
				}
				return array( 'ok' => false, 'value' => null, 'problem' => $label . ': "' . $v . '" is not a transfer stage' );
			case 'date_ts':
				if ( '' === $v ) {
					return array( 'ok' => true, 'value' => '', 'problem' => '' );
				}
				$ts = strtotime( $v . ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? ' 12:00:00 UTC' : '' ) );
				return $ts ? array( 'ok' => true, 'value' => $ts, 'problem' => '' ) : array( 'ok' => false, 'value' => null, 'problem' => $label . ': "' . $v . '" is not a date' );
			case 'tax':
				$terms = array_values( array_filter( array_map( 'trim', explode( ',', $v ) ), 'strlen' ) );
				return array( 'ok' => true, 'value' => $terms, 'problem' => '' );
		}
		if ( 'Sold For (USD)' === $label && '' !== $v ) {
			$n = preg_replace( '/[^0-9.]/', '', $v );
			return is_numeric( $n ) ? array( 'ok' => true, 'value' => round( (float) $n, 2 ), 'problem' => '' ) : array( 'ok' => false, 'value' => null, 'problem' => $label . ': "' . $v . '" is not an amount' );
		}
		if ( 'Buyer Email' === $label && '' !== $v && ! filter_var( $v, FILTER_VALIDATE_EMAIL ) ) {
			return array( 'ok' => false, 'value' => null, 'problem' => $label . ': "' . $v . '" is not an email address' );
		}
		return array( 'ok' => true, 'value' => $v, 'problem' => '' );
	}
}

/* ---- Writing (WordPress) ------------------------------------------------- */

if ( ! function_exists( 'db_di_same' ) ) {
	/** True when a cell equals the exported value (ignoring case, spacing and 2500 vs 2500.00). Pure. */
	function db_di_same( $cell, $current ) {
		$a = strtolower( trim( preg_replace( '/\s+/u', ' ', (string) $cell ) ) );
		$b = strtolower( trim( preg_replace( '/\s+/u', ' ', (string) $current ) ) );
		if ( $a === $b ) {
			return true;
		}
		return is_numeric( $a ) && is_numeric( $b ) && (float) $a === (float) $b;
	}
}

if ( ! function_exists( 'db_di_acf_types' ) ) {
	/** ACF field name => type, for the domain field groups. */
	function db_di_acf_types() {
		static $types = null;
		if ( null === $types ) {
			$types = array();
			foreach ( db_dx_acf_fields() as $f ) {
				$types[ $f['name'] ] = $f['type'];
			}
		}
		return $types;
	}
}

if ( ! function_exists( 'db_di_title_index' ) ) {
	/** lower-case title => IDs, and ID => true, for every domain (not Trash). */
	function db_di_title_index() {
		global $wpdb;
		$index = array();
		$ids   = array();
		foreach ( (array) $wpdb->get_results( "SELECT ID, post_title FROM {$wpdb->posts} WHERE post_type = 'domain' AND post_status NOT IN ('trash','auto-draft','inherit')", ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$t                = strtolower( trim( wp_strip_all_tags( html_entity_decode( (string) $r['post_title'], ENT_QUOTES, 'UTF-8' ) ) ) );
			$index[ $t ][]    = (int) $r['ID'];
			$ids[ (int) $r['ID'] ] = true;
		}
		return array( $index, $ids );
	}
}

if ( ! function_exists( 'db_di_apply_row' ) ) {
	/**
	 * Adds or updates one domain.
	 *
	 * @param array $line    A planned row.
	 * @param array $map     db_dx_map().
	 * @param array $opts    clear_blank (bool), new_status (string).
	 * @return array{result:string, id:int, problems:array<int,string>} result: added | updated | unchanged | failed
	 */
	function db_di_apply_row( array $line, array $map, array $opts ) {
		$problems = array();
		$cells    = $line['cells'];
		$clear    = ! empty( $opts['clear_blank'] );
		$id       = (int) $line['id'];
		$changed  = false;

		$status = '';
		if ( isset( $cells['WordPress status'] ) && '' !== $cells['WordPress status'] ) {
			$status = db_di_status_from_label( $cells['WordPress status'] );
			if ( '' === $status ) {
				$problems[] = 'WordPress status: "' . $cells['WordPress status'] . '" not recognised; left as it is';
			} elseif ( 'future' === $status ) {
				$problems[] = 'WordPress status: Scheduled needs a date; left as it is';
				$status     = '';
			}
		}
		$name = trim( (string) ( $cells['Domain Name'] ?? '' ) );

		if ( 'add' === $line['action'] ) {
			$id = wp_insert_post( array(
				'post_type'   => 'domain',
				'post_title'  => $name,
				'post_status' => '' !== $status ? $status : ( $opts['new_status'] ?? 'draft' ),
			), true );
			if ( is_wp_error( $id ) || ! $id ) {
				return array( 'result' => 'failed', 'id' => 0, 'problems' => array( 'Could not create the domain: ' . ( is_wp_error( $id ) ? $id->get_error_message() : 'unknown error' ) ) );
			}
			$changed = true;
		} else {
			$post = get_post( $id );
			if ( ! $post || 'domain' !== $post->post_type ) {
				return array( 'result' => 'failed', 'id' => $id, 'problems' => array( 'The domain no longer exists.' ) );
			}
			$upd = array();
			if ( '' !== $name && 'title' === ( $map['Domain Name']['kind'] ?? '' ) && $name !== db_dx_value( $post, array( 'kind' => 'title', 'ref' => '' ) ) ) {
				$upd['post_title'] = $name;
			}
			if ( '' !== $status && $status !== $post->post_status ) {
				$upd['post_status'] = $status;
			}
			if ( $upd ) {
				// A theme box may save its (empty) form fields on save_post: keep every other field as it was.
				$before            = get_post_meta( $id );
				$upd['ID']         = $id;
				$r                 = wp_update_post( wp_slash( $upd ), true );
				if ( is_wp_error( $r ) ) {
					$problems[] = 'Title/status not changed: ' . $r->get_error_message();
				} else {
					$changed = true;
					$after   = get_post_meta( $id );
					foreach ( $before as $k => $vals ) {
						if ( ( $after[ $k ] ?? null ) !== $vals && '_edit_lock' !== $k && '_edit_last' !== $k ) {
							delete_post_meta( $id, $k );
							foreach ( $vals as $v ) {
								add_post_meta( $id, $k, wp_slash( maybe_unserialize( $v ) ) );
							}
						}
					}
					foreach ( array_diff_key( $after, $before ) as $k => $vals ) {
						if ( '_' !== substr( $k, 0, 1 ) ) {
							delete_post_meta( $id, $k );
						}
					}
				}
			}
		}

		$acf_types = db_di_acf_types();
		$post      = get_post( $id );
		foreach ( $map as $label => $src ) {
			if ( ! array_key_exists( $label, $cells ) || in_array( $src['kind'], array( 'none', 'shown', 'title' ), true ) ) {
				continue;
			}
			$raw = $cells[ $label ];
			if ( '' === $raw && ! $clear ) {
				continue;
			}
			// The cell as the export shows it now: nothing to write (an unchanged export re-imports as a no-op).
			if ( 'add' !== $line['action'] && $post && db_di_same( $raw, db_dx_value( $post, $src ) ) ) {
				continue;
			}
			if ( 'acf' === $src['kind'] ) {
				$type = $acf_types[ $src['ref'] ] ?? 'text';
				if ( in_array( $type, array( 'user', 'post_object', 'relationship', 'page_link', 'file', 'image', 'gallery', 'link', 'repeater', 'group', 'flexible_content', 'clone' ), true ) ) {
					$problems[] = $label . ': the ACF ' . $type . ' field is not imported; edit it on the domain';
					continue;
				}
			}
			$c = db_di_convert( $label, $src, $raw );
			if ( ! $c['ok'] ) {
				$problems[] = $c['problem'];
				continue;
			}
			$val = $c['value'];
			switch ( $src['kind'] ) {
				case 'tax':
					if ( ! taxonomy_exists( $src['ref'] ) ) {
						$problems[] = $label . ': taxonomy ' . $src['ref'] . ' is not registered';
						break;
					}
					$now = wp_get_object_terms( $id, $src['ref'], array( 'fields' => 'names' ) );
					$now = is_array( $now ) ? $now : array();
					$a   = array_map( 'strtolower', $now );
					$b   = array_map( 'strtolower', $val );
					sort( $a );
					sort( $b );
					if ( $a !== $b ) {
						$r = wp_set_object_terms( $id, $val, $src['ref'], false );
						if ( is_wp_error( $r ) ) {
							$problems[] = $label . ': ' . $r->get_error_message();
						} else {
							$changed = true;
						}
					}
					break;
				case 'acf':
				case 'meta':
				case 'state':
				case 'stage':
				case 'date_ts':
					$cur = get_post_meta( $id, $src['ref'], true );
					if ( '' === $val || null === $val ) {
						if ( '' !== (string) $cur && ( $clear || in_array( $src['kind'], array( 'state', 'stage' ), true ) ) ) {
							delete_post_meta( $id, $src['ref'] );
							$changed = true;
						}
						break;
					}
					if ( (string) $cur === (string) $val ) {
						break;
					}
					if ( 'acf' === $src['kind'] && function_exists( 'update_field' ) ) {
						$type = $acf_types[ $src['ref'] ] ?? 'text';
						$ts   = strtotime( (string) $val );
						if ( 'date_picker' === $type ) {
							if ( ! $ts ) {
								$problems[] = $label . ': "' . $val . '" is not a date';
								break;
							}
							$val = gmdate( 'Ymd', $ts );
						} elseif ( 'date_time_picker' === $type && $ts ) {
							$val = gmdate( 'Y-m-d H:i:s', $ts );
						} elseif ( 'true_false' === $type ) {
							$val = in_array( strtolower( (string) $val ), array( '1', 'yes', 'true', 'on' ), true ) ? 1 : 0;
						} elseif ( in_array( $type, array( 'checkbox', 'taxonomy' ), true ) || ( 'select' === $type && false !== strpos( (string) $val, ',' ) ) ) {
							$val = array_values( array_filter( array_map( 'trim', explode( ',', (string) $val ) ), 'strlen' ) );
						}
						update_field( $src['ref'], $val, $id );
					} else {
						// A field stored as a list (for example several nameservers) stays a list.
						$was = maybe_unserialize( $cur );
						if ( is_array( $was ) && 'meta' === $src['kind'] ) {
							$val = array_values( array_filter( array_map( 'trim', explode( ',', (string) $val ) ), 'strlen' ) );
						}
						update_post_meta( $id, $src['ref'], is_array( $val ) ? $val : wp_slash( $val ) );
					}
					$changed = true;
					break;
			}
		}
		if ( 'add' === $line['action'] ) {
			return array( 'result' => 'added', 'id' => (int) $id, 'problems' => $problems );
		}
		return array( 'result' => $changed ? 'updated' : 'unchanged', 'id' => (int) $id, 'problems' => $problems );
	}
}

/* ---- Job files ------------------------------------------------------------ */

if ( ! function_exists( 'db_di_dir' ) ) {
	/** Private folder for import jobs; files older than a day are removed. */
	function db_di_dir() {
		$up = wp_upload_dir( null, false );
		if ( ! empty( $up['error'] ) ) {
			return '';
		}
		$dir = trailingslashit( $up['basedir'] ) . 'db-import';
		if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
			return '';
		}
		foreach ( array( 'index.php' => "<?php\n// Silence.\n", '.htaccess' => "Require all denied\nDeny from all\n" ) as $f => $body ) {
			if ( ! file_exists( $dir . '/' . $f ) ) {
				@file_put_contents( $dir . '/' . $f, $body ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
			}
		}
		foreach ( (array) glob( $dir . '/job-*.php' ) as $old ) {
			if ( filemtime( $old ) < time() - DAY_IN_SECONDS ) {
				@unlink( $old ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			}
		}
		return $dir;
	}
}

if ( ! function_exists( 'db_di_job_path' ) ) {
	function db_di_job_path( $token ) {
		$token = preg_replace( '/[^a-f0-9]/', '', (string) $token );
		$dir   = db_di_dir();
		return ( 32 === strlen( $token ) && '' !== $dir ) ? $dir . '/job-' . $token . '.php' : '';
	}
}

if ( ! function_exists( 'db_di_job_save' ) ) {
	/** Saves a job. The file starts with an exit, so it shows nothing if requested directly. */
	function db_di_job_save( $token, array $job ) {
		$path = db_di_job_path( $token );
		if ( '' === $path ) {
			return false;
		}
		$tmp = $path . '.' . wp_generate_password( 6, false ) . '.tmp';
		$ok  = false !== @file_put_contents( $tmp, "<?php exit; ?>\n" . wp_json_encode( $job ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
		return $ok && @rename( $tmp, $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
}

if ( ! function_exists( 'db_di_job_load' ) ) {
	function db_di_job_load( $token ) {
		$path = db_di_job_path( $token );
		if ( '' === $path || ! is_readable( $path ) ) {
			return null;
		}
		$raw = (string) file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$job = json_decode( substr( $raw, strpos( $raw, "\n" ) + 1 ), true );
		return is_array( $job ) && (int) ( $job['user'] ?? 0 ) === get_current_user_id() ? $job : null;
	}
}

if ( ! function_exists( 'db_di_job_delete' ) ) {
	function db_di_job_delete( $token ) {
		$path = db_di_job_path( $token );
		if ( '' !== $path && file_exists( $path ) ) {
			@unlink( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
	}
}

/* ---- Screens ------------------------------------------------------------- */

if ( ! function_exists( 'db_di_url' ) ) {
	function db_di_url( array $args = array() ) {
		return add_query_arg( $args, admin_url( 'edit.php?post_type=domain&page=db-domain-import' ) );
	}
}

if ( ! function_exists( 'db_di_step_url' ) ) {
	/** Next batch, as a plain URL (wp_nonce_url() escapes "&", which breaks a redirect). */
	function db_di_step_url( $token ) {
		return add_query_arg( array( 'action' => 'db_di_step', 'job' => $token, '_wpnonce' => wp_create_nonce( 'db_di_step_' . $token ) ), admin_url( 'admin-post.php' ) );
	}
}

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=domain', 'Import domains from Excel', 'Import from Excel', 'manage_options', 'db-domain-import', 'db_di_page' );
} );

if ( ! function_exists( 'db_di_page' ) ) {
	function db_di_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$token = isset( $_GET['job'] ) ? sanitize_key( wp_unslash( $_GET['job'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$job   = '' !== $token ? db_di_job_load( $token ) : null;
		echo '<div class="wrap"><h1>Import domains from Excel</h1>';
		if ( isset( $_GET['err'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo '<div class="notice notice-error"><p>' . esc_html( (string) get_transient( 'db_di_err_' . get_current_user_id() ) ) . '</p></div>';
		}

		if ( $job && 'done' === $job['state'] ) {
			db_di_render_done( $token, $job );
		} elseif ( $job && 'running' === $job['state'] ) {
			db_di_render_progress( $token, $job );
		} elseif ( $job ) {
			db_di_render_preview( $token, $job );
		} else {
			db_di_render_upload();
		}
		echo '</div>';
	}
}

if ( ! function_exists( 'db_di_render_upload' ) ) {
	function db_di_render_upload() {
		$max = min( wp_max_upload_size(), 50 * MB_IN_BYTES );
		echo '<p style="max-width:900px">Use a sheet laid out like <a href="' . esc_url( admin_url( 'edit.php?post_type=domain&page=db-domain-export' ) ) . '">Domains &gt; Export to Excel</a>: the first row names the columns (Domain Name, Price, Category, &hellip; Offer Guidance, Post ID, WordPress status). Any columns may be left out; the order does not matter. Each row is matched to a domain by <strong>Post ID</strong> when it has one, otherwise by <strong>Domain Name</strong>. You see what will change before anything is saved.</p>';
		echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'db_di_upload' );
		echo '<input type="hidden" name="action" value="db_di_upload"><table class="form-table" role="presentation">';
		echo '<tr><th scope="row"><label for="db-di-file">File (.xlsx or .csv)</label></th><td><input type="file" id="db-di-file" name="file" accept=".xlsx,.csv" required> <span class="description">Up to ' . esc_html( size_format( $max ) ) . '.</span></td></tr>';
		echo '<tr><th scope="row">Rows</th><td><label><input type="radio" name="mode" value="add_update" checked> Add new domains and update existing ones</label><br><label><input type="radio" name="mode" value="add"> Only add new domains</label><br><label><input type="radio" name="mode" value="update"> Only update existing domains</label></td></tr>';
		echo '<tr><th scope="row">Blank cells</th><td><label><input type="checkbox" name="clear_blank" value="1"> Blank cells clear the field</label><p class="description">Off: a blank cell leaves the domain&rsquo;s current value unchanged.</p></td></tr>';
		echo '<tr><th scope="row"><label for="db-di-status">New domains without a WordPress status</label></th><td><select id="db-di-status" name="new_status"><option value="draft">Draft</option><option value="publish">Published</option><option value="pending">Pending review</option><option value="private">Private</option></select></td></tr>';
		echo '</table><p><button class="button button-primary">Upload and check</button></p></form>';
	}
}

if ( ! function_exists( 'db_di_render_preview' ) ) {
	function db_di_render_preview( $token, array $job ) {
		$c   = $job['counts'];
		$map = db_dx_map();
		echo '<p style="font-size:15px">File <strong>' . esc_html( $job['file'] ) . '</strong>: ' . esc_html( number_format_i18n( count( $job['rows'] ) ) ) . ' rows.</p>';
		echo '<ul style="font-size:15px;list-style:disc;padding-left:22px">';
		echo '<li><strong>' . esc_html( number_format_i18n( $c['add'] ) ) . '</strong> new domains will be added</li>';
		echo '<li><strong>' . esc_html( number_format_i18n( $c['update'] ) ) . '</strong> existing domains will be updated (only fields that differ are written)</li>';
		echo '<li><strong>' . esc_html( number_format_i18n( $c['skip'] ) ) . '</strong> rows skipped by the chosen mode</li>';
		echo '<li' . ( $c['error'] ? ' style="color:#b32d2e"' : '' ) . '><strong>' . esc_html( number_format_i18n( $c['error'] ) ) . '</strong> rows with a problem (not imported; listed below)</li></ul>';

		echo '<h2>Columns</h2><table class="widefat striped" style="max-width:1000px"><thead><tr><th>Column in the file</th><th>Written to</th></tr></thead><tbody>';
		foreach ( $job['columns'] as $label ) {
			if ( 'Post ID' === $label ) {
				$to = 'Used to find the domain';
			} elseif ( 'WordPress status' === $label ) {
				$to = 'Post status (Published, Draft, Pending review, Private)';
			} elseif ( 'Listing page' === $label ) {
				$to = 'Not imported (worked out by WordPress)';
			} elseif ( 'Domain Name' === $label ) {
				$to = 'Post title; also used to find the domain';
			} elseif ( 'shown' === ( $map[ $label ]['kind'] ?? '' ) ) {
				$to = 'Not imported (worked out by the site from the listing status, price and Domain Status)';
			} elseif ( 'none' === ( $map[ $label ]['kind'] ?? 'none' ) ) {
				$to = 'Not imported: no field is configured for this column (choose one on the export screen)';
			} else {
				$to = $map[ $label ]['note'];
			}
			echo '<tr><td>' . esc_html( $label ) . '</td><td' . ( 0 === strpos( $to, 'Not imported: no field' ) ? ' style="color:#b32d2e"' : '' ) . '>' . esc_html( $to ) . '</td></tr>';
		}
		echo '</tbody></table>';
		if ( ! empty( $job['unknown'] ) ) {
			echo '<p><strong>Ignored columns</strong> (not export columns): ' . esc_html( implode( ', ', $job['unknown'] ) ) . '</p>';
		}
		db_di_render_problem_rows( $job['rows'] );
		$sample = array_slice( array_values( array_filter( $job['rows'], function ( $r ) {
			return in_array( $r['action'], array( 'add', 'update' ), true );
		} ) ), 0, 10 );
		if ( $sample ) {
			echo '<h2>First rows</h2><table class="widefat striped" style="max-width:1000px"><thead><tr><th>Row</th><th>Domain</th><th>Action</th></tr></thead><tbody>';
			foreach ( $sample as $r ) {
				echo '<tr><td>' . (int) $r['line'] . '</td><td>' . esc_html( '' !== $r['name'] ? $r['name'] : '#' . $r['id'] ) . '</td><td>' . esc_html( 'add' === $r['action'] ? 'Add' : 'Update #' . $r['id'] ) . '</td></tr>';
			}
			echo '</tbody></table>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:18px;display:inline-block">';
		wp_nonce_field( 'db_di_start_' . $token );
		echo '<input type="hidden" name="action" value="db_di_start"><input type="hidden" name="job" value="' . esc_attr( $token ) . '">';
		$n = $c['add'] + $c['update'];
		echo '<button class="button button-primary"' . ( $n ? '' : ' disabled' ) . ' onclick="return confirm(\'Import ' . esc_attr( number_format_i18n( $n ) ) . ' rows now?\')">Import ' . esc_html( number_format_i18n( $n ) ) . ' rows</button></form> ';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin-left:8px">';
		wp_nonce_field( 'db_di_cancel_' . $token );
		echo '<input type="hidden" name="action" value="db_di_cancel"><input type="hidden" name="job" value="' . esc_attr( $token ) . '"><button class="button">Cancel</button></form>';
		echo '<p class="description">Tip: export first, so you have a copy of every domain as it is now.</p>';
	}
}

if ( ! function_exists( 'db_di_render_problem_rows' ) ) {
	function db_di_render_problem_rows( array $rows ) {
		$bad = array_values( array_filter( $rows, function ( $r ) {
			return 'error' === $r['action'] || ! empty( $r['problems'] );
		} ) );
		if ( ! $bad ) {
			return;
		}
		echo '<h2>Rows with problems (' . esc_html( number_format_i18n( count( $bad ) ) ) . ')</h2><table class="widefat striped" style="max-width:1000px"><thead><tr><th style="width:70px">Row</th><th style="width:220px">Domain</th><th>Problem</th></tr></thead><tbody>';
		foreach ( array_slice( $bad, 0, 200 ) as $r ) {
			$msg = 'error' === $r['action'] ? $r['note'] : implode( '; ', (array) $r['problems'] );
			echo '<tr><td>' . (int) $r['line'] . '</td><td>' . esc_html( '' !== $r['name'] ? $r['name'] : ( $r['id'] ? '#' . $r['id'] : '' ) ) . '</td><td>' . esc_html( $msg ) . '</td></tr>';
		}
		echo '</tbody></table>';
		if ( count( $bad ) > 200 ) {
			echo '<p>Showing the first 200.</p>';
		}
	}
}

if ( ! function_exists( 'db_di_render_progress' ) ) {
	function db_di_render_progress( $token, array $job ) {
		$total = (int) $job['todo'];
		$done  = (int) $job['done_count'];
		$pct   = $total ? (int) floor( 100 * $done / $total ) : 100;
		$next  = db_di_step_url( $token );
		echo '<p style="font-size:15px">Importing&hellip; <strong>' . esc_html( number_format_i18n( $done ) ) . '</strong> of ' . esc_html( number_format_i18n( $total ) ) . ' rows (' . (int) $pct . '%). Keep this page open.</p>';
		echo '<div style="max-width:600px;height:14px;background:#e5e7eb;border-radius:7px;overflow:hidden"><div style="height:14px;width:' . (int) $pct . '%;background:#2271b1"></div></div>';
		echo '<p><a class="button" href="' . esc_url( $next ) . '">Continue</a> <span class="description">(continues by itself)</span></p>';
		echo '<meta http-equiv="refresh" content="1;url=' . esc_url( $next ) . '">';
	}
}

if ( ! function_exists( 'db_di_render_done' ) ) {
	function db_di_render_done( $token, array $job ) {
		$r = $job['results'];
		echo '<div class="notice notice-success"><p>Import finished.</p></div><ul style="font-size:15px;list-style:disc;padding-left:22px">';
		foreach ( array( 'added' => 'domains added', 'updated' => 'domains updated', 'unchanged' => 'rows already matched the site (nothing written)', 'failed' => 'rows failed' ) as $k => $l ) {
			echo '<li><strong>' . esc_html( number_format_i18n( (int) ( $r[ $k ] ?? 0 ) ) ) . '</strong> ' . esc_html( $l ) . '</li>';
		}
		echo '</ul>';
		db_di_render_problem_rows( $job['rows'] );
		echo '<p><a class="button button-primary" href="' . esc_url( admin_url( 'edit.php?post_type=domain' ) ) . '">View domains</a> ';
		echo '<a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=db_di_cancel&job=' . $token ), 'db_di_cancel_' . $token ) ) . '">Start another import</a></p>';
	}
}

/* ---- Handlers ------------------------------------------------------------ */

if ( ! function_exists( 'db_di_fail' ) ) {
	function db_di_fail( $msg ) {
		set_transient( 'db_di_err_' . get_current_user_id(), $msg, 300 );
		wp_safe_redirect( db_di_url( array( 'err' => 1 ) ) );
		exit;
	}
}

add_action( 'admin_post_db_di_upload', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	check_admin_referer( 'db_di_upload' );
	if ( empty( $_FILES['file']['tmp_name'] ) || ! is_uploaded_file( $_FILES['file']['tmp_name'] ) || ! empty( $_FILES['file']['error'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		db_di_fail( 'No file was received. Choose an .xlsx or .csv file.' );
	}
	$name = sanitize_file_name( wp_unslash( $_FILES['file']['name'] ?? 'file' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$ext  = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
	$tmp  = $_FILES['file']['tmp_name']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( (int) $_FILES['file']['size'] > 50 * MB_IN_BYTES ) {
		db_di_fail( 'The file is larger than 50 MB.' );
	}
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
	if ( 'xlsx' === $ext ) {
		$read = db_di_read_xlsx( $tmp );
	} elseif ( 'csv' === $ext ) {
		$read = db_di_read_csv( $tmp );
	} else {
		db_di_fail( 'Only .xlsx and .csv files can be imported. In Excel use File > Save As > Excel Workbook (.xlsx).' );
	}
	if ( '' !== $read['error'] ) {
		db_di_fail( $read['error'] );
	}
	$mode = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'add_update';
	$mode = in_array( $mode, array( 'add_update', 'add', 'update' ), true ) ? $mode : 'add_update';
	list( $index, $ids ) = db_di_title_index();
	$plan = db_di_plan( $read['rows'], array_keys( db_dx_columns() ), $index, $ids, $mode );
	if ( '' !== $plan['error'] ) {
		db_di_fail( $plan['error'] );
	}
	if ( ! $plan['rows'] ) {
		db_di_fail( 'The file has a header but no domain rows.' );
	}
	$status = isset( $_POST['new_status'] ) ? sanitize_key( wp_unslash( $_POST['new_status'] ) ) : 'draft';
	$token  = bin2hex( random_bytes( 16 ) );
	$job    = array(
		'user'        => get_current_user_id(),
		'file'        => $name,
		'state'       => 'preview',
		'mode'        => $mode,
		'clear_blank' => ! empty( $_POST['clear_blank'] ),
		'new_status'  => in_array( $status, array( 'draft', 'publish', 'pending', 'private' ), true ) ? $status : 'draft',
		'columns'     => array_values( $plan['columns'] ),
		'unknown'     => $plan['unknown'],
		'counts'      => $plan['counts'],
		'rows'        => $plan['rows'],
		'pos'         => 0,
		'todo'        => $plan['counts']['add'] + $plan['counts']['update'],
		'done_count'  => 0,
		'results'     => array( 'added' => 0, 'updated' => 0, 'unchanged' => 0, 'failed' => 0 ),
	);
	if ( ! db_di_job_save( $token, $job ) ) {
		db_di_fail( 'The import could not be prepared: the uploads folder is not writable.' );
	}
	wp_safe_redirect( db_di_url( array( 'job' => $token ) ) );
	exit;
} );

add_action( 'admin_post_db_di_start', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	$token = isset( $_POST['job'] ) ? sanitize_key( wp_unslash( $_POST['job'] ) ) : '';
	check_admin_referer( 'db_di_start_' . $token );
	$job = db_di_job_load( $token );
	if ( ! $job || 'preview' !== $job['state'] ) {
		db_di_fail( 'This import was already started or has expired. Upload the file again.' );
	}
	$job['state'] = 'running';
	db_di_job_save( $token, $job );
	wp_safe_redirect( db_di_step_url( $token ) );
	exit;
} );

add_action( 'admin_post_db_di_step', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	$token = isset( $_GET['job'] ) ? sanitize_key( wp_unslash( $_GET['job'] ) ) : '';
	check_admin_referer( 'db_di_step_' . $token );
	$job = db_di_job_load( $token );
	if ( ! $job ) {
		db_di_fail( 'This import has expired. Upload the file again.' );
	}
	if ( 'running' !== $job['state'] ) {
		wp_safe_redirect( db_di_url( array( 'job' => $token ) ) );
		exit;
	}
	// One batch at a time; a second tab waits instead of importing rows twice.
	if ( get_transient( 'db_di_lock_' . $token ) ) {
		wp_safe_redirect( db_di_url( array( 'job' => $token ) ) );
		exit;
	}
	set_transient( 'db_di_lock_' . $token, 1, 120 );
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
	$GLOBALS['db_di_importing'] = true;
	wp_defer_term_counting( true );
	$map   = db_dx_map();
	$opts  = array( 'clear_blank' => ! empty( $job['clear_blank'] ), 'new_status' => $job['new_status'] );
	$batch = 100;
	$n     = count( $job['rows'] );
	$did   = 0;
	$start = microtime( true );
	while ( $job['pos'] < $n && $did < $batch && microtime( true ) - $start < 40 ) {
		$i    = $job['pos'];
		$line = $job['rows'][ $i ];
		++$job['pos'];
		if ( ! in_array( $line['action'], array( 'add', 'update' ), true ) ) {
			continue;
		}
		$r = db_di_apply_row( $line, $map, $opts );
		++$job['results'][ $r['result'] ];
		++$job['done_count'];
		$job['rows'][ $i ]['result'] = $r['result'];
		if ( $r['id'] ) {
			$job['rows'][ $i ]['id'] = $r['id'];
		}
		if ( $r['problems'] ) {
			$job['rows'][ $i ]['problems'] = $r['problems'];
		}
		++$did;
	}
	wp_defer_term_counting( false );
	if ( $job['pos'] >= $n ) {
		$job['state'] = 'done';
		// Keep only what the report shows; the cell values (buyer emails and so on) are not kept.
		foreach ( $job['rows'] as $k => $row ) {
			unset( $job['rows'][ $k ]['cells'] );
		}
		if ( function_exists( 'db_pc_purge_all' ) ) {
			db_pc_purge_all();
		}
		if ( defined( 'DB_DOMAIN_INDEX_KEY' ) ) {
			delete_transient( DB_DOMAIN_INDEX_KEY );
		}
		delete_transient( 'db_dx_key_counts' );
		error_log( 'DB domain import: ' . wp_json_encode( $job['results'] ) . ' from ' . $job['file'] . ' by user ' . get_current_user_id() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
	}
	db_di_job_save( $token, $job );
	delete_transient( 'db_di_lock_' . $token );
	wp_safe_redirect( db_di_url( array( 'job' => $token ) ) );
	exit;
} );

$db_di_cancel = function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	$token = isset( $_REQUEST['job'] ) ? sanitize_key( wp_unslash( $_REQUEST['job'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	check_admin_referer( 'db_di_cancel_' . $token );
	$job = db_di_job_load( $token );
	if ( $job && 'running' !== $job['state'] ) {
		db_di_job_delete( $token );
	}
	wp_safe_redirect( db_di_url() );
	exit;
};
add_action( 'admin_post_db_di_cancel', $db_di_cancel );
unset( $db_di_cancel );
