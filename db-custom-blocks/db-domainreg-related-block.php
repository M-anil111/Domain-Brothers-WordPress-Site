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
			array( 'final', 'last', 'closing', 'finishing', 'ultimate', 'end' ),
			array( 'grab', 'get', 'take', 'snatch', 'seize', 'catch', 'clutch', 'grasp', 'claim', 'secure' ),
			array( 'ticket', 'tickets', 'pass', 'passes', 'seat', 'seats', 'entry', 'admission', 'tix' ),
			array( 'buy', 'purchase', 'acquire', 'procure' ),
			array( 'sell', 'trade', 'offer', 'market', 'list' ),
			array( 'find', 'search', 'seek', 'locate', 'discover', 'hunt', 'spot', 'explore' ),
			array( 'make', 'create', 'build', 'craft', 'forge', 'design', 'form', 'shape' ),
			array( 'best', 'top', 'prime', 'elite', 'finest', 'ace', 'choice', 'select' ),
			array( 'new', 'fresh', 'modern', 'next', 'novel', 'latest' ),
			array( 'now', 'today', 'instant', 'direct', 'express', 'quick' ),
			array( 'easy', 'simple', 'smooth', 'effortless', 'plain' ),
			array( 'cheap', 'budget', 'value', 'save', 'deal', 'discount', 'bargain', 'affordable' ),
			array( 'free', 'open', 'gratis', 'bonus' ),
			array( 'golden', 'gold', 'royal', 'crown', 'prime' ),
			array( 'blue', 'azure', 'navy', 'sky', 'cobalt' ),
			array( 'red', 'scarlet', 'crimson', 'ruby' ),
			array( 'black', 'dark', 'night', 'shadow', 'noir' ),
			array( 'white', 'snow', 'pearl', 'ivory', 'pure' ),
			array( 'sun', 'solar', 'sunny', 'sunrise', 'dawn' ),
			array( 'moon', 'lunar', 'star', 'stellar', 'cosmic', 'galaxy', 'orbit' ),
			array( 'fire', 'flame', 'blaze', 'spark', 'ignite', 'burn' ),
			array( 'water', 'aqua', 'ocean', 'sea', 'wave', 'blue' ),
			array( 'mountain', 'peak', 'summit', 'alpine', 'ridge', 'hill' ),
			array( 'river', 'stream', 'creek', 'brook', 'flow' ),
			array( 'forest', 'wood', 'woods', 'grove', 'timber', 'tree' ),
			array( 'garden', 'bloom', 'flower', 'blossom', 'petal', 'plant' ),
			array( 'animal', 'wild', 'beast', 'creature' ),
			array( 'dog', 'pup', 'canine', 'hound' ),
			array( 'cat', 'kitty', 'feline' ),
			array( 'horse', 'pony', 'stallion', 'mustang' ),
			array( 'bird', 'wing', 'nest', 'flock', 'eagle', 'hawk' ),
			array( 'fish', 'angler', 'reef', 'catch' ),
			array( 'bike', 'cycle', 'cycling', 'pedal', 'ride' ),
			array( 'run', 'runner', 'sprint', 'jog', 'race', 'dash' ),
			array( 'move', 'shift', 'relocate', 'transfer', 'carry', 'haul' ),
			array( 'ship', 'shipping', 'freight', 'cargo', 'deliver', 'delivery' ),
			array( 'box', 'crate', 'pack', 'parcel', 'package' ),
			array( 'clean', 'wash', 'scrub', 'tidy', 'spotless', 'sparkle' ),
			array( 'repair', 'fix', 'mend', 'restore', 'service', 'handyman' ),
			array( 'paint', 'color', 'colour', 'hue', 'tint', 'brush' ),
			array( 'light', 'lamp', 'bright', 'glow', 'beam', 'lumen' ),
			array( 'power', 'energy', 'electric', 'volt', 'charge', 'solar' ),
			array( 'water', 'plumbing', 'pipe', 'drain', 'flow' ),
			array( 'roof', 'roofing', 'shingle', 'gutter' ),
			array( 'lawn', 'grass', 'turf', 'yard', 'landscape', 'landscaping' ),
			array( 'hair', 'salon', 'barber', 'stylist', 'cut', 'trim' ),
			array( 'nail', 'nails', 'manicure', 'polish' ),
			array( 'spa', 'relax', 'retreat', 'massage', 'calm', 'zen' ),
			array( 'yoga', 'pilates', 'stretch', 'mindful', 'breathe' ),
			array( 'gym', 'workout', 'train', 'trainer', 'muscle', 'lift' ),
			array( 'diet', 'nutrition', 'meal', 'eat', 'healthy', 'vitamin' ),
			array( 'doctor', 'dr', 'physician', 'clinic', 'medic', 'health' ),
			array( 'dental', 'dentist', 'teeth', 'smile', 'tooth', 'orthodontic' ),
			array( 'vet', 'pet', 'paws', 'paw', 'animal' ),
			array( 'baby', 'infant', 'newborn', 'toddler', 'kid', 'kids' ),
			array( 'wedding', 'bride', 'groom', 'marry', 'engage', 'bridal' ),
			array( 'party', 'event', 'events', 'celebrate', 'festival', 'fest' ),
			array( 'music', 'band', 'tune', 'beat', 'rhythm', 'groove' ),
			array( 'film', 'movie', 'cinema', 'video', 'reel', 'screen' ),
			array( 'photo', 'picture', 'image', 'snap', 'shot', 'lens' ),
			array( 'book', 'read', 'reader', 'page', 'chapter', 'story' ),
			array( 'write', 'writer', 'author', 'pen', 'script', 'scribe' ),
			array( 'news', 'press', 'media', 'daily', 'report', 'wire' ),
			array( 'talk', 'chat', 'speak', 'voice', 'say', 'call' ),
			array( 'connect', 'link', 'join', 'network', 'bridge', 'tie' ),
			array( 'share', 'give', 'donate', 'gift', 'contribute' ),
			array( 'help', 'assist', 'aid', 'support', 'guide', 'serve' ),
			array( 'team', 'crew', 'squad', 'group', 'club', 'tribe' ),
			array( 'lead', 'leader', 'chief', 'head', 'boss', 'captain' ),
			array( 'trust', 'honest', 'true', 'loyal', 'faith', 'sure' ),
			array( 'safe', 'secure', 'guard', 'shield', 'protect', 'defend' ),
			array( 'smart', 'intelligent', 'brain', 'mind', 'think', 'wise', 'ai' ),
			array( 'data', 'info', 'stats', 'metrics', 'analytics', 'insight' ),
			array( 'code', 'dev', 'developer', 'program', 'coder', 'hack' ),
			array( 'app', 'apps', 'software', 'tool', 'tools', 'kit' ),
			array( 'cloud', 'host', 'hosting', 'server', 'stack', 'platform' ),
			array( 'web', 'site', 'online', 'net', 'internet', 'digital' ),
			array( 'pixel', 'byte', 'bit', 'chip', 'circuit' ),
			array( 'robot', 'bot', 'auto', 'machine', 'mech', 'droid' ),
			array( 'space', 'galaxy', 'cosmos', 'universe', 'rocket', 'nova' ),
			array( 'time', 'clock', 'hour', 'minute', 'moment', 'tempo' ),
			array( 'home', 'house', 'nest', 'haven', 'abode', 'place' ),
			array( 'city', 'urban', 'metro', 'town', 'downtown', 'capital' ),
			array( 'local', 'near', 'nearby', 'neighborhood', 'community', 'hood' ),
			array( 'travel', 'tour', 'trip', 'journey', 'voyage', 'trek', 'explore' ),
			array( 'hotel', 'inn', 'lodge', 'stay', 'resort', 'suites' ),
			array( 'flight', 'fly', 'jet', 'air', 'plane', 'wings' ),
			array( 'car', 'auto', 'drive', 'motor', 'wheel', 'ride' ),
			array( 'truck', 'haul', 'trucking', 'fleet', 'cargo' ),
			array( 'rent', 'lease', 'hire', 'rental', 'let' ),
			array( 'loan', 'lend', 'credit', 'borrow', 'finance', 'mortgage' ),
			array( 'invest', 'investor', 'fund', 'capital', 'equity', 'stock' ),
			array( 'tax', 'taxes', 'accountant', 'accounting', 'books', 'ledger' ),
			array( 'insure', 'insurance', 'cover', 'policy', 'protect' ),
			array( 'legal', 'law', 'lawyer', 'attorney', 'counsel', 'justice' ),
			array( 'coach', 'mentor', 'teach', 'teacher', 'tutor', 'guide' ),
			array( 'learn', 'school', 'academy', 'class', 'course', 'study', 'skill' ),
			array( 'kitchen', 'chef', 'cook', 'cooking', 'bake', 'baker', 'recipe' ),
			array( 'pizza', 'pie', 'slice', 'oven' ),
			array( 'burger', 'grill', 'bbq', 'smoke', 'barbecue' ),
			array( 'coffee', 'cafe', 'brew', 'roast', 'bean', 'espresso' ),
			array( 'tea', 'chai', 'leaf', 'steep' ),
			array( 'wine', 'vino', 'vine', 'cellar', 'grape' ),
			array( 'beer', 'brew', 'ale', 'hops', 'pub', 'tap' ),
			array( 'sweet', 'sugar', 'candy', 'honey', 'dessert', 'treat' ),
			array( 'farm', 'ranch', 'harvest', 'field', 'crop', 'grow' ),
			array( 'green', 'eco', 'organic', 'natural', 'earth', 'clean' ),
			array( 'craft', 'handmade', 'artisan', 'maker', 'workshop' ),
			array( 'style', 'fashion', 'chic', 'trend', 'look', 'vogue' ),
			array( 'jewel', 'jewelry', 'gem', 'diamond', 'gold', 'ring' ),
			array( 'watch', 'timepiece', 'clock', 'chrono' ),
			array( 'bag', 'tote', 'purse', 'pack', 'carry' ),
			array( 'shoe', 'shoes', 'sneaker', 'boot', 'kicks', 'sole' ),
			array( 'toy', 'toys', 'play', 'plaything', 'fun', 'games' ),
			array( 'luck', 'lucky', 'fortune', 'charm', 'fate', 'chance' ),
			array( 'bold', 'brave', 'daring', 'fearless', 'fierce', 'courage' ),
			array( 'wild', 'free', 'untamed', 'rogue', 'maverick' ),
			array( 'happy', 'joy', 'cheer', 'glad', 'smile', 'bliss' ),
			array( 'love', 'heart', 'adore', 'cherish', 'dear', 'sweet' ),
			array( 'dream', 'wish', 'hope', 'aspire', 'vision', 'imagine' ),
			array( 'magic', 'wizard', 'spell', 'charm', 'mystic', 'wonder' ),
			array( 'legend', 'epic', 'myth', 'saga', 'hero', 'titan' ),
			array( 'king', 'queen', 'prince', 'royal', 'majesty', 'crown' ),
			array( 'north', 'south', 'east', 'west', 'polar', 'compass' ),
			array( 'one', 'first', 'prime', 'single', 'solo', 'unity', 'alpha' ),
			array( 'all', 'every', 'total', 'whole', 'omni', 'global' ),
			array( 'plus', 'more', 'extra', 'max', 'maximum', 'ultra', 'super' ),
			array( 'mini', 'little', 'small', 'tiny', 'micro', 'pocket' ),
			array( 'rapid', 'fast', 'swift', 'speed', 'turbo', 'hyper' ),
			array( 'fantasy', 'dream', 'imagination', 'vision', 'daydream', 'realm', 'realms', 'rpg', 'awakening' ),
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

if ( ! function_exists( 'db_dr_category_words' ) ) {
	/**
	 * Words added to a name to say what it is for, most useful first. Neutral business words
	 * come first; sports and gaming words lead only for names about games, play or sport
	 * (finalfantasy -> finalfantasygaming), and clothing words for names about shops and fashion.
	 *
	 * @param string $sld Name without extension ('' for the neutral list).
	 * @return string[]
	 */
	function db_dr_category_words( $sld = '' ) {
		$neutral = array( 'online', 'pro', 'hq', 'group', 'solutions', 'services', 'shop', 'store', 'co', 'usa', 'media', 'studio', 'web', 'app', 'hub', 'team', 'club', 'world', 'life', 'official', 'now', 'news', 'blog', 'fan', 'fans' );
		$play    = array( 'games', 'gaming', 'league', 'sports', 'sport', 'football', 'golf', 'baseball', 'hockey', 'basketball', 'soccer', 'cricket', 'athletics' );
		$wear    = array( 'clothing', 'apparel', 'wear', 'merch' );
		$sld     = strtolower( (string) $sld );
		$lead    = array();
		foreach ( array( 'game', 'play', 'fantasy', 'sport', 'league', 'arcade' ) as $w ) {
			if ( '' !== $sld && false !== strpos( $sld, $w ) ) {
				$lead = array_merge( $lead, $play );
				break;
			}
		}
		foreach ( array( 'fashion', 'wear', 'cloth', 'boutique', 'apparel' ) as $w ) {
			if ( '' !== $sld && false !== strpos( $sld, $w ) ) {
				$lead = array_merge( $lead, $wear );
				break;
			}
		}
		return array_values( array_unique( array_merge( $lead, $neutral, $play, $wear ) ) );
	}
}

if ( ! function_exists( 'db_dr_tokens' ) ) {
	/**
	 * Splits a name into known words ("finalfantasy" -> final, fantasy) using the word groups
	 * and category words. Returns an empty array when the name cannot be split fully.
	 *
	 * @param string $sld Name without extension.
	 * @return string[]
	 */
	function db_dr_tokens( $sld ) {
		$vocab = array();
		foreach ( db_dr_concept_groups() as $g ) {
			foreach ( $g as $w ) {
				$vocab[ $w ] = true;
			}
		}
		foreach ( db_dr_category_words() as $w ) {
			$vocab[ $w ] = true;
		}
		$memo = array();
		$split = function ( $str ) use ( &$split, &$memo, $vocab ) {
			if ( '' === $str ) {
				return array();
			}
			if ( isset( $memo[ $str ] ) ) {
				return $memo[ $str ];
			}
			$res = null;
			for ( $n = min( 12, strlen( $str ) ); $n >= 2 && null === $res; $n-- ) {
				$w = substr( $str, 0, $n );
				if ( isset( $vocab[ $w ] ) ) {
					$rest = $split( (string) substr( $str, $n ) );
					if ( null !== $rest ) {
						$res = array_merge( array( $w ), $rest );
					}
				}
			}
			return $memo[ $str ] = $res;
		};
		$out = $split( strtolower( (string) $sld ) );
		return is_array( $out ) && count( $out ) >= 2 ? $out : array();
	}
}

if ( ! function_exists( 'db_dr_family_caps' ) ) {
	/**
	 * Most names one family may contribute to the recommendations, so one kind of idea
	 * (all the sports words, say) cannot fill the list.
	 *
	 * @return array<string,int>
	 */
	function db_dr_family_caps() {
		return array( 'tld' => 6, 'cat' => 4, 'syn' => 4, 'ord' => 2, 'pre' => 3, 'term' => 3 );
	}
}

if ( ! function_exists( 'db_dr_protected_brand' ) ) {
	/**
	 * True when a typed name is, starts with, contains (long marks) or is one typo away from a very well-known
	 * brand. We do not invent get-, my- or -pro variations of someone else's mark.
	 *
	 * @param string $sld Typed name without extension.
	 */
	function db_dr_protected_brand( $sld ) {
		static $brands = array( 'google', 'amazon', 'apple', 'microsoft', 'facebook', 'instagram', 'whatsapp', 'tiktok', 'youtube', 'netflix', 'nike', 'adidas', 'puma', 'tesla', 'toyota', 'samsung', 'sony', 'cocacola', 'pepsi', 'mcdonalds', 'starbucks', 'walmart', 'paypal', 'stripe', 'mastercard', 'disney', 'spotify', 'airbnb', 'twitter', 'linkedin', 'ebay', 'intel', 'nvidia', 'openai', 'chatgpt', 'anthropic', 'honda', 'mercedes', 'ikea', 'gucci', 'prada', 'rolex', 'lego', 'nintendo', 'playstation', 'xbox', 'godaddy', 'namecheap', 'shopify', 'adobe', 'oracle', 'cisco', 'dell', 'visa', 'uber', 'zoom', 'slack', 'snapchat', 'pinterest', 'reddit', 'tinder', 'costco', 'target', 'ferrari', 'porsche', 'lamborghini', 'chanel', 'hermes', 'louisvuitton', 'cartier', 'pornhub', 'xvideos', 'xhamster', 'onlyfans', 'brazzers', 'playboy', 'viagra', 'cialis' );
		$n = strtolower( preg_replace( '/[^a-z0-9]/i', '', (string) $sld ) );
		if ( strlen( $n ) < 3 ) {
			return false;
		}
		foreach ( $brands as $b ) {
			$lb = strlen( $b );
			if ( $n === $b || ( $lb >= 4 && 0 === strpos( $n, $b ) ) || ( $lb >= 6 && false !== strpos( $n, $b ) ) ) {
				return true;
			}
			if ( $lb >= 5 && abs( strlen( $n ) - $lb ) <= 1 && levenshtein( $n, $b ) <= 1 ) {
				return true;
			}
		}
		return false;
	}
}

if ( ! function_exists( 'db_dr_drop_repeated_cats' ) ) {
	/**
	 * Category words that would repeat what the name already says: vapestorestore, mycoffeeshopshop,
	 * babyclothesclothing. A word is dropped when the name contains it, or contains any word of
	 * the same family (shop and store, clothing and apparel, games and gaming, sports and athletics).
	 *
	 * @param string   $sld  Typed name.
	 * @param string[] $cats Category words.
	 * @return string[]
	 */
	function db_dr_drop_repeated_cats( $sld, array $cats ) {
		$sld  = strtolower( (string) $sld );
		$sets = array(
			array( 'shop', 'store' ),
			array( 'clothing', 'apparel', 'wear', 'merch', 'cloth', 'fashion' ),
			array( 'games', 'gaming', 'game', 'play' ),
			array( 'sports', 'sport', 'athletics', 'athlet' ),
		);
		$out = array();
		foreach ( $cats as $c ) {
			if ( strlen( $c ) >= 3 && false !== strpos( $sld, $c ) ) {
				continue;
			}
			foreach ( $sets as $set ) {
				if ( in_array( $c, $set, true ) ) {
					foreach ( $set as $w ) {
						if ( false !== strpos( $sld, $w ) ) {
							continue 3;
						}
					}
				}
			}
			$out[] = $c;
		}
		return $out;
	}
}

if ( ! function_exists( 'db_dr_idea_families' ) ) {
	/**
	 * Recommendation candidates for a taken name, in the order they are checked. Shaped by
	 * the results a registrar shows for extension.com and finalfantasy.com:
	 *  1. the same word on other extensions we sell (extension.nyc, finalfantasy.io)
	 *  2. the word with a category word added on .com (finalfantasygaming, extension-media)
	 *  3. word-level close meanings in place of one word (lastfantasy, finaldream)
	 *  4. the words in another order, and initials (fantasyfinal, ff)
	 *  5. the word with get, go, my, try, the or join in front (getextension)
	 *  6. close-meaning single words on .com (excellent.com for extraordinary)
	 * Triples of [name, extension, family] (family: tld, cat, syn, ord, pre, term), unique, valid labels only.
	 *
	 * @param string   $sld   Typed name without extension.
	 * @param string[] $terms Close-meaning words for the whole name.
	 * @param string[] $sold  Extensions with a USD price.
	 * @return array<int,array{0:string,1:string,2:string}>
	 */
	function db_dr_idea_families( $sld, array $terms, array $sold ) {
		$com   = '.com';
		$other = array_values( array_filter( $sold, function ( $t ) use ( $com ) { return $t !== $com; } ) );
		$cats  = db_dr_category_words( $sld );
		$pre   = array( 'get', 'go', 'my', 'try', 'the', 'join' );
		$tok   = db_dr_tokens( $sld );
		$pairs = array();
		foreach ( array_slice( $other, 0, 8 ) as $t ) {
			$pairs[] = array( $sld, $t, 'tld' );
		}
		// Someone else's well-known mark: only the same name on other extensions, no invented variations.
		if ( db_dr_protected_brand( $sld ) ) {
			return db_dr_idea_clean( $pairs, $sld );
		}
		$hyphen = false !== strpos( $sld, '-' );
		$long   = strlen( $sld ) > 20; // get- or -pro on top would make an unusable name
		if ( $hyphen ) {
			$cats = array();   // best-pizzaonline is not a name; joining with another hyphen is no better
			$pre  = array();
		}
		if ( $long ) {
			$cats = array();
			$pre  = array();
		}
		$cats = db_dr_drop_repeated_cats( $sld, $cats );
		foreach ( array_slice( $cats, 0, 14 ) as $c ) {
			$pairs[] = array( $sld . $c, $com, 'cat' );
		}
		foreach ( array_slice( $cats, 14, 6 ) as $c ) {
			$pairs[] = array( $sld . '-' . $c, $com, 'cat' );
		}
		if ( $tok ) {
			// Each word swapped for a close meaning, one at a time.
			foreach ( $tok as $i => $w ) {
				foreach ( db_dr_synonyms_of( $w ) as $alt ) {
					if ( in_array( $alt, $tok, true ) ) {
						continue;
					}
					$words       = $tok;
					$words[ $i ] = $alt;
					$pairs[]     = array( implode( '', $words ), $com, 'syn' );
				}
			}
			$pairs[] = array( implode( '', array_reverse( $tok ) ), $com, 'ord' );
			$pairs[] = array( implode( '', array_map( function ( $w ) { return substr( $w, 0, 1 ); }, $tok ) ), $com, 'ord' );
		}
		foreach ( $pre as $p ) {
			$pairs[] = array( $p . $sld, $com, 'pre' );
		}
		foreach ( array_slice( $terms, 0, 4 ) as $t ) {
			$pairs[] = array( $t, $com, 'term' );
		}
		return db_dr_idea_clean( $pairs, $sld );
	}
}

if ( ! function_exists( 'db_dr_idea_clean' ) ) {
	/** Unique candidates with valid labels, never the typed name itself on .com. */
	function db_dr_idea_clean( array $pairs, $sld ) {
		$out  = array();
		$seen = array();
		foreach ( $pairs as $pair ) {
			$d = $pair[0] . $pair[1];
			if ( isset( $seen[ $d ] ) || $d === $sld . '.com' || strlen( $d ) > 253 ) {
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

if ( ! function_exists( 'db_dr_synonyms_of' ) ) {
	/**
	 * Close-meaning words for one word (from the word groups), without the word itself.
	 *
	 * @param string $w Word.
	 * @return string[]
	 */
	function db_dr_synonyms_of( $w ) {
		$out = array();
		foreach ( db_dr_concept_groups() as $g ) {
			if ( in_array( $w, $g, true ) ) {
				foreach ( $g as $x ) {
					if ( $x !== $w && strlen( $x ) >= 3 ) {
						$out[] = $x;
					}
				}
			}
		}
		return array_slice( array_values( array_unique( $out ) ), 0, 6 );
	}
}

if ( ! function_exists( 'db_dr_idea_rows' ) ) {
	/**
	 * Recommended names that are free to book, in family order. Registry checks are cached
	 * and run in parallel; at most 30 names are checked per search and 12 are shown.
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
		$per   = array();
		$caps  = db_dr_family_caps();
		foreach ( db_dr_idea_families( $sld, $terms, $sold ) as $pair ) {
			$d = $pair[0] . $pair[1];
			if ( isset( $skip[ $d ] ) || ! isset( $pr[ $pair[1] ] ) ) {
				continue;
			}
			// Each family is checked up to twice its share, so there are free names to choose from.
			$per[ $pair[2] ] = ( $per[ $pair[2] ] ?? 0 ) + 1;
			if ( $per[ $pair[2] ] > 2 * (int) ( $caps[ $pair[2] ] ?? 3 ) ) {
				continue;
			}
			$cands[ $d ] = $pair[1];
			if ( count( $cands ) >= 30 ) {
				break;
			}
		}
		return db_dr_available_rows( $cands, $pr, 12 );
	}
}

if ( ! function_exists( 'db_dr_available_rows' ) ) {
	/**
	 * Result rows for the names that are free to register, in the order given. Registry checks
	 * are cached for two minutes and run in parallel.
	 *
	 * @param array<string,string>              $cands Domain => extension.
	 * @param array<string,array<string,mixed>> $pr    Pricing by extension.
	 * @param int                               $max   Most rows.
	 * @return array<int,array<string,mixed>>
	 */
	function db_dr_available_rows( array $cands, array $pr, $max ) {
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
			if ( 'available' === ( $status[ $d ] ?? '' ) && isset( $pr[ $t ] ) ) {
				$rows[] = db_dr_result_row( $d, 'available', $pr[ $t ] );
				if ( count( $rows ) >= (int) $max ) {
					break;
				}
			}
		}
		return $rows;
	}
}

if ( ! function_exists( 'db_dr_other_extension_rows' ) ) {
	/**
	 * The same name on the other extensions we sell that are free today (for the "book the
	 * other extensions too" choice). Promoted extensions first; names already in the cart are left out.
	 *
	 * @param string   $sld     Name without extension.
	 * @param string[] $in_cart Domains in the cart.
	 * @param int      $max     Most rows.
	 * @return array<int,array<string,mixed>>
	 */
	function db_dr_other_extension_rows( $sld, array $in_cart, $max = 6 ) {
		if ( ! function_exists( 'db_dr_settings' ) || ! function_exists( 'db_dr_get_pricing' ) ) {
			return array();
		}
		$pr = db_dr_get_pricing();
		if ( is_wp_error( $pr ) || ! is_array( $pr ) ) {
			return array();
		}
		$s     = db_dr_settings();
		$order = array_values( array_unique( array_merge( (array) $s['promoted_tlds'], (array) $s['tlds'] ) ) );
		$cands = array();
		foreach ( $order as $t ) {
			$d = $sld . $t;
			if ( isset( $pr[ $t ] ) && ! in_array( $d, $in_cart, true ) ) {
				$cands[ $d ] = $t;
			}
		}
		return db_dr_available_rows( array_slice( $cands, 0, 10, true ), $pr, $max );
	}
}

if ( ! function_exists( 'db_dr_premium_matches' ) ) {
	/**
	 * Our premium names for a search: the exact names, names containing the word, names containing
	 * a close-meaning word (extraordinary -> excellent), and names that use every word of a
	 * two-word search in any order. Only names that match something are returned.
	 *
	 * @param string[] $exact Exact names to look up.
	 * @param string   $sld   Search without extension.
	 * @param int      $max   Most related names.
	 * @return array{exact:array<string,array<string,mixed>>,related:array<int,array<string,mixed>>}
	 */
	function db_dr_premium_matches( array $exact, $sld, $max = 6 ) {
		$prem = db_dr_premium_lookup( $exact, $sld );
		foreach ( array_slice( db_dr_related_terms( $sld ), 0, 4 ) as $t ) {
			foreach ( db_dr_premium_lookup( array(), $t )['related'] as $it ) {
				$it['match']       = $t;
				$prem['related'][] = $it;
			}
		}
		$tok = db_dr_tokens( $sld );
		if ( count( $tok ) >= 2 ) {
			$long = $tok;
			usort( $long, function ( $a, $b ) { return strlen( $b ) - strlen( $a ); } );
			foreach ( db_dr_premium_lookup( array(), $long[0] )['related'] as $it ) {
				foreach ( $tok as $w ) {
					if ( false === strpos( $it['domain'], $w ) ) {
						continue 2;
					}
				}
				$it['match']       = implode( ' ', $tok );
				$prem['related'][] = $it;
			}
		}
		$seen = array();
		$uniq = array();
		foreach ( $prem['related'] as $it ) {
			if ( ! isset( $seen[ $it['domain'] ] ) ) {
				$seen[ $it['domain'] ] = true;
				$uniq[]                = $it;
			}
		}
		$prem['related'] = db_dr_rank_premium( $uniq, $sld, array_keys( $prem['exact'] ), (int) $max );
		return $prem;
	}
}
