<?php
/**
 * Action Center on the account dashboard: things the customer should do, from real data.
 *
 *   - an expired name (renew it)
 *   - a name that expires within 30 days (renew it)
 *   - auto-renew off on a name that expires within 90 days (turn it on)
 *   - new alerts (read them)
 *
 * Each item can be hidden for 7 days. The domain list comes from WHMCS once per five
 * minutes (cached) and also feeds the product counts on the dashboard.
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'db_acct_build_actions' ) ) {
	/**
	 * Pure: the action items for a customer, most urgent first.
	 *
	 * @param array<int,array<string,mixed>> $domains Rows from db_dr_domains().
	 * @param int                            $unread  Unread alerts.
	 * @param int                            $now     Current time.
	 * @param array<string,int>              $hidden  Item key => hidden until (Unix time).
	 * @param callable                       $url_of  Domain row => manage URL.
	 * @param string                         $alerts  Alerts URL.
	 * @return array<int,array{key:string,type:string,title:string,detail:string,url:string,cta:string,rank:int}>
	 */
	function db_acct_build_actions( array $domains, $unread, $now, array $hidden, callable $url_of, $alerts ) {
		$out   = array();
		$today = strtotime( gmdate( 'Y-m-d', (int) $now ) . ' 00:00:00 UTC' );
		foreach ( $domains as $d ) {
			$name = (string) $d['domain'];
			$st   = (string) ( $d['status'] ?? '' );
			$exp  = isset( $d['expirydate'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $d['expirydate'] ) && '0000-00-00' !== $d['expirydate'] ? strtotime( $d['expirydate'] . ' 00:00:00 UTC' ) : false;
			$days = $exp ? (int) round( ( $exp - $today ) / 86400 ) : null;
			$man  = (string) call_user_func( $url_of, $d );
			if ( in_array( $st, array( 'Expired', 'Grace', 'Redemption' ), true ) ) {
				$out[] = array( 'key' => 'exp:' . $name, 'type' => 'renew', 'title' => $name . ' has expired', 'detail' => 'Renew it to bring the website and e-mail back.', 'url' => $man . '#dbdr-ren', 'cta' => 'Renew', 'rank' => 1 );
			} elseif ( 'Active' === $st && null !== $days && $days >= 0 && $days <= 30 ) {
				$out[] = array( 'key' => 'soon:' . $name, 'type' => 'renew', 'title' => $name . ' expires ' . ( 0 === $days ? 'today' : ( 1 === $days ? 'tomorrow' : 'in ' . $days . ' days' ) ), 'detail' => empty( $d['autorenew'] ) ? 'Auto-renew is off, so it will not renew by itself.' : 'Auto-renew is on. You can also renew now.', 'url' => $man . '#dbdr-ren', 'cta' => 'Renew', 'rank' => 2 );
			} elseif ( 'Active' === $st && null !== $days && $days > 30 && $days <= 90 && empty( $d['autorenew'] ) ) {
				$out[] = array( 'key' => 'off:' . $name, 'type' => 'renew', 'title' => 'Auto-renew is off for ' . $name, 'detail' => 'It expires in ' . $days . ' days. Turn auto-renew on so it does not lapse.', 'url' => $man . '#dbdr-ren', 'cta' => 'Turn on', 'rank' => 3 );
			}
		}
		if ( (int) $unread > 0 ) {
			$out[] = array( 'key' => 'alerts', 'type' => 'alerts', 'title' => (int) $unread . ' new alert' . ( 1 === (int) $unread ? '' : 's' ), 'detail' => 'Changes to names you watch, offer replies and payment notices.', 'url' => (string) $alerts, 'cta' => 'View', 'rank' => 4 );
		}
		$out = array_values( array_filter( $out, function ( $i ) use ( $hidden, $now ) {
			return empty( $hidden[ $i['key'] ] ) || (int) $hidden[ $i['key'] ] <= (int) $now;
		} ) );
		usort( $out, function ( $a, $b ) {
			return $a['rank'] === $b['rank'] ? strcmp( $a['key'], $b['key'] ) : $a['rank'] - $b['rank'];
		} );
		return $out;
	}
}

if ( ! function_exists( 'db_acct_domains_cached' ) ) {
	/**
	 * The customer's domains from WHMCS, cached five minutes. Null when selling is off,
	 * the customer has no WHMCS account yet, or WHMCS does not answer.
	 *
	 * @param string $email Signed-in e-mail.
	 * @return array<int,array<string,mixed>>|null
	 */
	function db_acct_domains_cached( $email ) {
		static $memo = array();
		if ( isset( $memo[ $email ] ) ) {
			return $memo[ $email ];
		}
		if ( ! function_exists( 'db_dr_scope' ) || empty( db_dr_scope()['register'] ) || ! function_exists( 'db_dr_client_row' ) || ! function_exists( 'db_dr_call' ) || ! function_exists( 'db_dr_domains' ) ) {
			return $memo[ $email ] = null;
		}
		$row = db_dr_client_row( $email );
		$cid = is_array( $row ) ? (int) ( $row['client_id'] ?? 0 ) : 0;
		if ( $cid <= 0 ) {
			return $memo[ $email ] = null;
		}
		$key = 'db_ac_dom_' . $cid;
		$hit = get_transient( $key );
		if ( is_array( $hit ) ) {
			return $memo[ $email ] = $hit;
		}
		$r = db_dr_call( 'GetClientsDomains', array( 'clientid' => $cid, 'limitstart' => 0, 'limitnum' => 50 ) );
		if ( is_wp_error( $r ) ) {
			return $memo[ $email ] = null;
		}
		$list = array_values( array_filter( db_dr_domains( $r ), function ( $d ) use ( $cid ) { return $d['userid'] === $cid; } ) );
		set_transient( $key, $list, 5 * MINUTE_IN_SECONDS );
		return $memo[ $email ] = $list;
	}
}

if ( ! function_exists( 'db_acct_hidden_actions' ) ) {
	/**
	 * Items hidden for 7 days: key => until. Expired entries are dropped.
	 *
	 * @param string $email Signed-in e-mail.
	 * @return array<string,int>
	 */
	function db_acct_hidden_actions( $email ) {
		$all = get_transient( 'db_ac_hide_' . md5( strtolower( $email ) ) );
		$now = time();
		return is_array( $all ) ? array_filter( $all, function ( $t ) use ( $now ) { return (int) $t > $now; } ) : array();
	}
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'db/v1',
			'/account/hide-action',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => function ( WP_REST_Request $req ) {
					$email = function_exists( 'db_wl_email' ) ? (string) db_wl_email() : '';
					if ( '' === $email || ! function_exists( 'db_wl_same_origin' ) || ! db_wl_same_origin() ) {
						return new WP_REST_Response( array( 'ok' => false ), 403 );
					}
					if ( function_exists( 'db_wl_allow' ) && ! db_wl_allow( 'achide:' . md5( $email ), 60, 3600 ) ) {
						return new WP_REST_Response( array( 'ok' => false ), 429 );
					}
					$body = json_decode( (string) $req->get_body(), true );
					$key  = is_array( $body ) && isset( $body['key'] ) ? (string) $body['key'] : '';
					if ( ! preg_match( '/^[a-z0-9:._-]{1,100}$/', $key ) ) {
						return new WP_REST_Response( array( 'ok' => false ), 400 );
					}
					$hidden         = db_acct_hidden_actions( $email );
					$hidden[ $key ] = time() + 7 * DAY_IN_SECONDS;
					set_transient( 'db_ac_hide_' . md5( strtolower( $email ) ), array_slice( $hidden, -60, 60, true ), 8 * DAY_IN_SECONDS );
					$res = new WP_REST_Response( array( 'ok' => true ), 200 );
					$res->header( 'Cache-Control', 'no-store' );
					return $res;
				},
			)
		);
	}
);

if ( ! function_exists( 'db_acct_actions_html' ) ) {
	/**
	 * The Action Center section, or '' when there is nothing to do and nothing to show.
	 *
	 * @param string $email  Signed-in e-mail.
	 * @param int    $unread Unread alerts.
	 * @return string
	 */
	function db_acct_actions_html( $email, $unread ) {
		$domains = db_acct_domains_cached( $email );
		$on = function_exists( 'db_dr_scope' ) && ! empty( db_dr_scope()['register'] );
		if ( null === $domains && ! $unread && ! $on ) {
			return '';
		}
		$items = db_acct_build_actions(
			(array) $domains,
			(int) $unread,
			time(),
			db_acct_hidden_actions( $email ),
			function ( $d ) {
				return function_exists( 'db_dr_url' ) ? db_dr_url( 'domain', array( 'id' => $d['id'] ) ) : home_url( '/' );
			},
			add_query_arg( 'tab', 'alerts', home_url( '/my-wishlist/' ) )
		);
		$h = '<section class="db-ac-act" aria-labelledby="db-ac-act-h"><style>.db-ac-act{margin:28px 0}.db-ac-act h2{font-size:24px;font-weight:800;margin:0 0 12px}'
			. '.db-ac-act-bar{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 12px}.db-ac-act-bar button{min-height:40px;padding:0 16px;border:1.5px solid #c9ced6;border-radius:999px;background:#fff;color:#0b1f3a;font-weight:700;cursor:pointer}'
			. '.db-ac-act-bar button[aria-pressed=true]{background:#0b1f3a;color:#fff;border-color:#0b1f3a}'
			. '.db-ac-act ul{list-style:none;margin:0;padding:0;border:1px solid #d9dee7;border-radius:16px;background:#fff}'
			. '.db-ac-act li{display:flex;flex-wrap:wrap;gap:10px 16px;align-items:center;justify-content:space-between;padding:16px 18px;border-bottom:1px solid #eef1f5}.db-ac-act li:last-child{border-bottom:0}.db-ac-act li[hidden]{display:none}'
			. '.db-ac-act li strong{display:block;font-size:17px}.db-ac-act li span{color:#4b5563;font-size:15px}'
			. '.db-ac-act-b{display:flex;flex-wrap:wrap;gap:8px;align-items:center}.db-ac-act a.db-ac-act-go{display:inline-flex;align-items:center;min-height:44px;padding:0 18px;border:2px solid #0b1f3a;border-radius:10px;font-weight:700;color:#0b1f3a!important;text-decoration:none!important}'
			. '.db-ac-act .db-ac-act-hide{min-height:44px;padding:0 6px;border:0;background:none;color:#0b1f3a;text-decoration:underline;cursor:pointer;font-size:15px}.db-ac-act-empty{padding:18px;color:#4b5563}'
			. '</style><h2 id="db-ac-act-h">Action Center</h2>';
		if ( ! $items ) {
			return $h . '<ul><li class="db-ac-act-empty">Nothing needs your attention right now.</li></ul></section>';
		}
		$h .= '<div class="db-ac-act-bar" role="group" aria-label="Show"><button type="button" aria-pressed="true" data-f="all">All</button><button type="button" aria-pressed="false" data-f="renew">Renewals</button><button type="button" aria-pressed="false" data-f="alerts">Alerts</button></div><ul data-hide="' . esc_url( rest_url( 'db/v1/account/hide-action' ) ) . '">';
		foreach ( $items as $i ) {
			$h .= '<li data-type="' . esc_attr( $i['type'] ) . '" data-key="' . esc_attr( $i['key'] ) . '"><div><strong>' . esc_html( $i['title'] ) . '</strong><span>' . esc_html( $i['detail'] ) . '</span></div>'
				. '<div class="db-ac-act-b"><button type="button" class="db-ac-act-hide">Hide for 7 days<span class="screen-reader-text">: ' . esc_html( $i['title'] ) . '</span></button><a class="db-ac-act-go" href="' . esc_url( $i['url'] ) . '">' . esc_html( $i['cta'] ) . '</a></div></li>';
		}
		$h .= '</ul><script>(function(){var s=document.currentScript.parentNode,ul=s.querySelector("ul[data-hide]");if(!ul){return;}'
			. 'var bar=s.querySelector(".db-ac-act-bar");bar.addEventListener("click",function(e){var b=e.target.closest("button");if(!b){return;}[].forEach.call(bar.querySelectorAll("button"),function(x){x.setAttribute("aria-pressed",x===b?"true":"false");});'
			. 'var f=b.getAttribute("data-f");[].forEach.call(ul.children,function(li){li.hidden=!(f==="all"||li.getAttribute("data-type")===f);});});'
			. 'ul.addEventListener("click",function(e){var b=e.target.closest(".db-ac-act-hide");if(!b){return;}var li=b.closest("li");b.disabled=true;'
			. 'fetch(ul.getAttribute("data-hide"),{method:"POST",credentials:"same-origin",headers:{"Content-Type":"text/plain"},body:JSON.stringify({key:li.getAttribute("data-key")})})'
			. '.then(function(r){if(!r.ok){throw new Error("x");}li.remove();if(!ul.children.length){ul.innerHTML="<li class=\"db-ac-act-empty\">Nothing needs your attention right now.</li>";}}).catch(function(){b.disabled=false;});});})();</script></section>';
		return $h;
	}
}
