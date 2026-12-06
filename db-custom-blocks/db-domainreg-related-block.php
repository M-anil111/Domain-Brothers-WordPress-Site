<?php
/**
 * Names with a close meaning, and name variants, for the domain search.
 *
 * A search for "extraordinary" should also offer our premium "excellent" names, and
 * an unavailable "extension.com" should offer "getextension.com", "extensionnow.com"
 * and the same word on other extensions. The meaning comes from the curated groups
 * below (words that mean the same or close), not from a full thesaurus, so the list
 * grows by adding a line to db_dr_concept_groups().
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'db_dr_concept_groups' ) ) {
	/**
	 * Groups of words with the same or a close meaning. Lower case, no spaces.
	 *
	 * @return array<int,string[]>
	 */
	function db_dr_concept_groups() {
		return array(
			array( 'extraordinary', 'excellent', 'exceptional', 'remarkable', 'outstanding', 'superb', 'stellar', 'wonderful', 'amazing', 'fantastic', 'incredible', 'superior', 'premier', 'supreme' ),
			array( 'fast', 'quick', 'rapid', 'swift', 'speedy', 'express' ),
			array( 'smart', 'clever', 'bright', 'wise', 'genius' ),
			array( 'big', 'large', 'huge', 'giant', 'mega', 'grand', 'major' ),
			array( 'small', 'little', 'tiny', 'mini', 'micro', 'compact' ),
			array( 'home', 'house', 'residence', 'abode', 'dwelling' ),
			array( 'car', 'auto', 'vehicle', 'motor', 'drive' ),
			array( 'shop', 'store', 'boutique', 'market', 'mart', 'retail' ),
			array( 'money', 'cash', 'funds', 'capital', 'wealth', 'finance', 'fortune' ),
			array( 'health', 'wellness', 'fitness', 'care', 'medical', 'clinic' ),
			array( 'travel', 'trip', 'journey', 'voyage', 'tour', 'holiday' ),
			array( 'food', 'eats', 'cuisine', 'kitchen', 'dish', 'recipe', 'meal' ),
			array( 'pet', 'pets', 'animal', 'puppy', 'kitten' ),
			array( 'cloud', 'sky', 'heaven' ),
			array( 'green', 'eco', 'organic', 'natural', 'earth', 'nature' ),
			array( 'learn', 'study', 'school', 'academy', 'course', 'tutor', 'education' ),
			array( 'music', 'tunes', 'sound', 'audio', 'melody', 'song' ),
			array( 'photo', 'pics', 'photography', 'picture', 'camera', 'snap' ),
			array( 'legal', 'law', 'attorney', 'lawyer', 'counsel' ),
			array( 'tech', 'technology', 'digital', 'cyber', 'code', 'software' ),
			array( 'pro', 'expert', 'master', 'ace', 'specialist' ),
			array( 'love', 'romance', 'heart', 'darling' ),
			array( 'game', 'play', 'gaming', 'arcade', 'fun' ),
			array( 'book', 'books', 'read', 'library', 'novel', 'story' ),
			array( 'news', 'daily', 'herald', 'times', 'report', 'journal' ),
			array( 'pay', 'payment', 'checkout', 'billing', 'invoice' ),
			array( 'real', 'estate', 'property', 'land', 'realty' ),
			array( 'job', 'jobs', 'work', 'career', 'hire', 'hiring', 'talent' ),
			array( 'support', 'help', 'assist', 'aid', 'care' ),
			array( 'fly', 'flight', 'air', 'aero', 'wings' ),
			array( 'sport', 'sports', 'athletic', 'games', 'fitness' ),
			array( 'clean', 'pure', 'fresh', 'crisp', 'spotless' ),
			array( 'strong', 'power', 'mighty', 'robust', 'tough', 'iron' ),
			array( 'beauty', 'beautiful', 'glow', 'lovely', 'elegant', 'chic' ),
			array( 'art', 'artist', 'studio', 'design', 'creative', 'craft' ),
			array( 'world', 'global', 'international', 'earth', 'planet' ),
			array( 'child', 'kids', 'kid', 'baby', 'family', 'toddler' ),
			array( 'wine', 'vine', 'vineyard', 'cellar', 'winery' ),
			array( 'coffee', 'cafe', 'espresso', 'brew', 'roast' ),
			array( 'bank', 'banking', 'lender', 'loan', 'credit' ),
			array( 'insurance', 'cover', 'protect', 'shield', 'safe', 'secure' ),
			array( 'marketing', 'promo', 'advertise', 'brand', 'branding' ),
			array( 'agency', 'firm', 'consult', 'consulting', 'partners' ),
		);
	}
}

if ( ! function_exists( 'db_dr_related_terms' ) ) {
	/**
	 * Words with a close meaning to the typed name (without the name itself).
	 *
	 * @param string $sld Name without extension, lower case.
	 * @return string[]
	 */
	function db_dr_related_terms( $sld ) {
		$sld  = strtolower( (string) $sld );
		$bare = preg_replace( '/s$/', '', $sld );
		$out  = array();
		foreach ( db_dr_concept_groups() as $group ) {
			if ( in_array( $sld, $group, true ) || ( strlen( $bare ) >= 3 && in_array( $bare, $group, true ) ) ) {
				foreach ( $group as $w ) {
					if ( $w !== $sld && $w !== $bare && strlen( $w ) >= 3 && strlen( $w ) <= 63 ) {
						$out[] = $w;
					}
				}
			}
		}
		return array_slice( array_values( array_unique( $out ) ), 0, 10 );
	}
}

if ( ! function_exists( 'db_dr_idea_families' ) ) {
	/**
	 * Recommendation candidates for a taken name, in the order they are checked:
	 *  1. the same word on other extensions we sell (extension.nyc, extension.space)
	 *  2. hyphen and joined compounds on .com (extension-media, extensionandmore, extensiontraining)
	 *  3. the word with get, go, my, try, the or join in front (getextension)
	 *  4. close-meaning words on .com (excellent.com for extraordinary)
	 * Based on how a registrar's results list look for a common word (checked against
	 * public result pages, see docs). Pairs of [name, extension], unique, valid labels only.
	 *
	 * @param string   $sld   Typed name without extension.
	 * @param string[] $terms Close-meaning words.
	 * @param string[] $sold  Extensions with a USD price.
	 * @return array<int,array{0:string,1:string}>
	 */
	function db_dr_idea_families( $sld, array $terms, array $sold ) {
		$com   = '.com';
		$other = array_values( array_filter( $sold, function ( $t ) use ( $com ) { return $t !== $com; } ) );
		$mods  = array( 'store', 'shop', 'media', 'group', 'online', 'co', 'pro', 'usa', 'tech', 'hq', 'studio', 'solutions', 'services', 'web', 'now', 'app' );
		$joins = array( 'andmore', 'andco', 'training', 'expert', 'academy', 'world', 'zone' );
		$pre   = array( 'get', 'go', 'my', 'try', 'the', 'join' );
		$pairs = array();
		foreach ( array_slice( $other, 0, 8 ) as $t ) {
			$pairs[] = array( $sld, $t );
		}
		foreach ( $mods as $m ) {
			$pairs[] = array( $sld . '-' . $m, $com );
		}
		foreach ( $joins as $j ) {
			$pairs[] = array( $sld . $j, $com );
		}
		foreach ( $pre as $p ) {
			$pairs[] = array( $p . $sld, $com );
		}
		foreach ( array_slice( $terms, 0, 4 ) as $t ) {
			$pairs[] = array( $t, $com );
		}
		$out  = array();
		$seen = array();
		foreach ( $pairs as $pair ) {
			$d = $pair[0] . $pair[1];
			if ( isset( $seen[ $d ] ) || $d === $sld . $com || strlen( $d ) > 253 ) {
				continue;
			}
			if ( ! preg_match( '/^[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?$/', $pair[0] ) ) {
				continue;
			}
			$seen[ $d ] = true;
			$out[]      = $pair;
		}
		return $out;
	}
}

if ( ! function_exists( 'db_dr_idea_rows' ) ) {
	/**
	 * Recommended names that are free to book, in family order. Registry checks are cached
	 * and run in parallel; at most 24 names are checked per search and 12 are shown.
	 *
	 * @param string                            $sld    Typed name without extension.
	 * @param string[]                          $terms  Close-meaning words.
	 * @param string[]                          $sold   Extensions with a USD price.
	 * @param array<string,array<string,mixed>> $pr     Pricing by extension.
	 * @param array<string,array<string,mixed>> $skip   Premium exact names (not repeated here).
	 * @return array<int,array<string,mixed>> Result rows (status available).
	 */
	function db_dr_idea_rows( $sld, array $terms, array $sold, array $pr, array $skip ) {
		$cands = array();
		foreach ( db_dr_idea_families( $sld, $terms, $sold ) as $pair ) {
			$d = $pair[0] . $pair[1];
			if ( isset( $skip[ $d ] ) || ! isset( $pr[ $pair[1] ] ) ) {
				continue;
			}
			$cands[ $d ] = $pair[1];
			if ( count( $cands ) >= 24 ) {
				break;
			}
		}
		$status = array();
		$todo   = array();
		foreach ( $cands as $d => $t ) {
			$c = get_transient( 'db_dr_whois_' . md5( $d ) );
			if ( is_string( $c ) ) {
				$status[ $d ] = $c;
			} else {
				$todo[ $d ] = array( 'domain' => $d );
			}
		}
		if ( $todo ) {
			foreach ( db_dr_call_parallel( 'DomainWhois', $todo ) as $d => $r ) {
				$st           = is_wp_error( $r ) ? 'unknown' : db_dr_whois_status( $r );
				$status[ $d ] = $st;
				if ( 'unknown' !== $st ) {
					set_transient( 'db_dr_whois_' . md5( $d ), $st, 2 * MINUTE_IN_SECONDS );
				}
			}
		}
		$rows = array();
		foreach ( $cands as $d => $t ) {
			if ( 'available' === ( $status[ $d ] ?? '' ) ) {
				$rows[] = db_dr_result_row( $d, 'available', $pr[ $t ] );
				if ( count( $rows ) >= 12 ) {
					break;
				}
			}
		}
		return $rows;
	}
}
