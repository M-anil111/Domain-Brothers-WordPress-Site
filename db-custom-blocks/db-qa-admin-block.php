<?php
/**
 * Tools > Questions: answer the questions sent from /request/question/ and publish the
 * answer as a Help Center article.
 *
 * - Questions are the Form entries saved by the request form engine (subject "Question for the
 *   Help Center"). Nothing from the sender (name, e-mail) is copied into the public article.
 * - Published answers live in the option db_kb_user and are merged into the knowledge base by
 *   db_kb_categories() (db-kb-block.php), so search, the chat widget, the help sitemap and page
 *   FAQ blocks pick them up.
 * - Publishing purges the page cache.
 *
 * @package DB_Custom_Blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'db_qa_questions' ) ) {
	/**
	 * Recent question entries, newest first.
	 *
	 * @return array<int,array{id:int,topic:string,question:string,when:string,done:bool}>
	 */
	function db_qa_questions( $limit = 100 ) {
		global $wpdb;
		if ( ! function_exists( 'db_form_entries_table' ) ) {
			return array();
		}
		$t    = db_form_entries_table();
		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare( "SELECT id, data, created_at FROM {$t} WHERE form_title = %s ORDER BY id DESC LIMIT %d", 'Question for the Help Center', (int) $limit ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
		$done = get_option( 'db_qa_done', array() );
		$done = is_array( $done ) ? $done : array();
		$out  = array();
		foreach ( (array) $rows as $r ) {
			$d = json_decode( (string) $r->data, true );
			if ( ! is_array( $d ) ) {
				continue;
			}
			$q = '';
			foreach ( array( 'notes', 'Your question', 'question' ) as $k ) {
				if ( ! empty( $d[ $k ] ) ) {
					$q = (string) $d[ $k ];
					break;
				}
			}
			if ( '' === $q ) {
				continue;
			}
			$topic = '';
			foreach ( array( 'topic', 'What is it about?' ) as $k ) {
				if ( ! empty( $d[ $k ] ) ) {
					$topic = (string) $d[ $k ];
					break;
				}
			}
			$out[] = array(
				'id'       => (int) $r->id,
				'topic'    => $topic,
				'question' => $q,
				'when'     => (string) $r->created_at,
				'done'     => in_array( (int) $r->id, array_map( 'intval', $done ), true ),
			);
		}
		return $out;
	}
}

if ( ! function_exists( 'db_qa_publish' ) ) {
	/**
	 * Save one answer as a KB article. Returns the article slug or a WP_Error.
	 *
	 * @param string $q    Question as it will be shown (reworded, no personal data).
	 * @param string $a    Answer, limited HTML.
	 * @param string $cat  Category slug.
	 */
	function db_qa_publish( $q, $a, $cat ) {
		$q = trim( wp_strip_all_tags( $q ) );
		$a = trim( wp_kses_post( $a ) );
		if ( mb_strlen( $q ) < 10 || mb_strlen( $a ) < 40 ) {
			return new WP_Error( 'short', 'Write the question in full and an answer of at least a sentence or two.' );
		}
		if ( ! function_exists( 'db_kb_categories' ) || ! isset( db_kb_categories()[ $cat ] ) ) {
			return new WP_Error( 'cat', 'Choose a category.' );
		}
		if ( function_exists( 'db_dr_brand_leak' ) && db_dr_brand_leak( $a . ' ' . $q ) ) {
			return new WP_Error( 'brand', 'The text names our supplier. Remove it before publishing.' );
		}
		$slug  = sanitize_title( mb_substr( $q, 0, 80 ) );
		$taken = array();
		foreach ( db_kb_categories()[ $cat ]['items'] as $it ) {
			$taken[ $it['slug'] ] = true;
		}
		$user = get_option( 'db_kb_user', array() );
		$user = is_array( $user ) ? $user : array();
		foreach ( $user as $u ) {
			if ( is_array( $u ) && isset( $u['slug'] ) ) {
				$taken[ $u['slug'] ] = true; // db_kb_categories() is cached per request.
			}
		}
		$base = $slug;
		for ( $i = 2; isset( $taken[ $slug ] ); $i++ ) {
			$slug = $base . '-' . $i;
		}
		$user[] = array(
			'slug'    => $slug,
			'q'       => $q,
			'a'       => $a,
			'cat'     => $cat,
			'tags'    => array(),
			'updated' => gmdate( 'Y-m-d' ),
		);
		update_option( 'db_kb_user', $user, false );
		if ( function_exists( 'db_pc_purge_all' ) ) {
			db_pc_purge_all();
		}
		return $slug;
	}
}

add_action(
	'admin_menu',
	function () {
		add_management_page( 'Questions', 'Questions', 'manage_options', 'db-questions', 'db_qa_admin_page' );
	}
);

if ( ! function_exists( 'db_qa_admin_page' ) ) {
	function db_qa_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$msg = '';
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified below with check_admin_referer.
		if ( isset( $_POST['db_qa_action'] ) ) {
			check_admin_referer( 'db_qa' );
			$act = sanitize_key( wp_unslash( $_POST['db_qa_action'] ) );
			if ( 'publish' === $act ) {
				$r = db_qa_publish(
					isset( $_POST['q'] ) ? sanitize_text_field( wp_unslash( $_POST['q'] ) ) : '',
					isset( $_POST['a'] ) ? wp_unslash( $_POST['a'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- wp_kses_post in db_qa_publish
					isset( $_POST['cat'] ) ? sanitize_key( wp_unslash( $_POST['cat'] ) ) : ''
				);
				if ( is_wp_error( $r ) ) {
					$msg = '<div class="notice notice-error"><p>' . esc_html( $r->get_error_message() ) . '</p></div>';
				} else {
					$id   = isset( $_POST['entry'] ) ? (int) $_POST['entry'] : 0;
					$done = get_option( 'db_qa_done', array() );
					$done = is_array( $done ) ? $done : array();
					if ( $id ) {
						$done[] = $id;
						update_option( 'db_qa_done', array_values( array_unique( array_map( 'intval', $done ) ) ), false );
					}
					$msg = '<div class="notice notice-success"><p>Published. <a href="' . esc_url( home_url( '/help/' ) ) . '">Open the Help Center</a></p></div>';
				}
			} elseif ( 'skip' === $act ) {
				$id   = isset( $_POST['entry'] ) ? (int) $_POST['entry'] : 0;
				$done = get_option( 'db_qa_done', array() );
				$done = is_array( $done ) ? $done : array();
				$done[] = $id;
				update_option( 'db_qa_done', array_values( array_unique( array_map( 'intval', $done ) ) ), false );
			} elseif ( 'unpublish' === $act ) {
				$slug = isset( $_POST['slug'] ) ? sanitize_title( wp_unslash( $_POST['slug'] ) ) : '';
				$user = get_option( 'db_kb_user', array() );
				$user = is_array( $user ) ? $user : array();
				$user = array_values(
					array_filter(
						$user,
						static function ( $u ) use ( $slug ) {
							return is_array( $u ) && ( $u['slug'] ?? '' ) !== $slug;
						}
					)
				);
				update_option( 'db_kb_user', $user, false );
				if ( function_exists( 'db_pc_purge_all' ) ) {
					db_pc_purge_all();
				}
				$msg = '<div class="notice notice-success"><p>Removed from the Help Center.</p></div>';
			}
		}
		// phpcs:enable
		$cats = function_exists( 'db_kb_categories' ) ? db_kb_categories() : array();
		echo '<div class="wrap"><h1>Questions</h1>' . $msg;
		echo '<p>Questions sent from <a href="' . esc_url( home_url( '/request/question/' ) ) . '">the question form</a>. Reply to the sender by e-mail from Tools &gt; Form entries, then publish a reworded question and answer here. The sender&rsquo;s name and e-mail are never shown on the site.</p>';
		$rows = db_qa_questions();
		$open = array_filter(
			$rows,
			static function ( $r ) {
				return ! $r['done'];
			}
		);
		echo '<h2>Waiting (' . count( $open ) . ')</h2>';
		if ( ! $open ) {
			echo '<p>No open questions.</p>';
		}
		foreach ( $open as $r ) {
			echo '<form method="post" style="background:#fff;border:1px solid #dcdcde;padding:12px 16px;margin:0 0 12px;max-width:900px">';
			wp_nonce_field( 'db_qa' );
			echo '<input type="hidden" name="entry" value="' . (int) $r['id'] . '">';
			echo '<p><strong>' . esc_html( $r['topic'] ) . '</strong> · ' . esc_html( $r['when'] ) . '</p>';
			echo '<p style="white-space:pre-wrap">' . esc_html( $r['question'] ) . '</p>';
			echo '<p><label>Question as shown<br><input type="text" name="q" class="large-text" value="' . esc_attr( $r['question'] ) . '"></label></p>';
			echo '<p><label>Answer (basic HTML, links allowed; use {{site}} for the site address)<br><textarea name="a" rows="5" class="large-text"></textarea></label></p>';
			echo '<p><label>Category <select name="cat">';
			foreach ( $cats as $slug => $c ) {
				echo '<option value="' . esc_attr( $slug ) . '">' . esc_html( $c['meta']['title'] ?? $slug ) . '</option>';
			}
			echo '</select></label> ';
			echo '<button class="button button-primary" name="db_qa_action" value="publish">Publish answer</button> ';
			echo '<button class="button" name="db_qa_action" value="skip">Not for the Help Center</button></p></form>';
		}
		$user = get_option( 'db_kb_user', array() );
		echo '<h2>Published from questions (' . ( is_array( $user ) ? count( $user ) : 0 ) . ')</h2>';
		if ( is_array( $user ) && $user ) {
			echo '<table class="widefat striped" style="max-width:900px"><tbody>';
			foreach ( $user as $u ) {
				if ( ! is_array( $u ) ) {
					continue;
				}
				echo '<tr><td><a href="' . esc_url( db_kb_url( (string) $u['cat'], (string) $u['slug'] ) ) . '">' . esc_html( (string) $u['q'] ) . '</a></td><td>';
				echo '<form method="post">';
				wp_nonce_field( 'db_qa' );
				echo '<input type="hidden" name="slug" value="' . esc_attr( (string) $u['slug'] ) . '"><button class="button" name="db_qa_action" value="unpublish">Remove</button></form></td></tr>';
			}
			echo '</tbody></table>';
		}
		echo '</div>';
	}
}
