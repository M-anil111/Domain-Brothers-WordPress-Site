<?php
/**
 * Help chat: a small widget on public pages that answers from the Help Center only.
 *
 * - No third party and no outside AI call: the question goes to our own REST route
 *   /wp-json/db/v1/kb-search (db-kb-block.php), the answer comes from the knowledge base and keeps
 *   its links. Nothing a visitor types is stored; only anonymous helpful / not helpful counts per
 *   article are kept (option db_kb_votes) through /wp-json/db/v1/kb-vote.
 * - "Talk to a person" opens the request form that matches the question (db-request-forms-block.php).
 * - On when option db_chat_on is 1, or on staging when it is unset; switch it off with 0.
 * - Hidden on cart, checkout, offer and payment pages and for signed-in admin screens.
 * - The launcher script is tiny and marked data-no-delay so the first click always works; the
 *   panel is built on that click and nothing is fetched until the visitor sends a question.
 *
 * @package DB_Custom_Blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'db_chat_on' ) ) {
	function db_chat_on() {
		$o = get_option( 'db_chat_on', '' );
		if ( '' === $o || false === $o ) {
			return function_exists( 'db_is_staging_host' ) && db_is_staging_host();
		}
		return '1' === (string) $o;
	}
}

if ( ! function_exists( 'db_chat_hidden_here' ) ) {
	/** True on pages where a chat bubble would get in the way of paying. */
	function db_chat_hidden_here( $uri ) {
		$path = (string) wp_parse_url( (string) $uri, PHP_URL_PATH );
		$qs   = (string) wp_parse_url( (string) $uri, PHP_URL_QUERY );
		if ( preg_match( '#^/(checkout|cart|buy-now|make-an-offer|payment-plan-setup|thank-you|connect-store)(/|$)#', $path ) ) {
			return true;
		}
		return (bool) preg_match( '/(^|&)view=(cart|checkout)(&|$)/', $qs );
	}
}

if ( ! function_exists( 'db_chat_form_map' ) ) {
	/** Keyword => request form, first match wins. */
	function db_chat_form_map() {
		return array(
			array( 'privacy|personal data|gdpr|delete my data', 'privacy-request' ),
			array( 'trademark|copyright|infring', 'trademark-notice' ),
			array( 'abuse|phish|scam|spam', 'abuse-report' ),
			array( 'refund|invoice|bill|charge|receipt|payment plan|instalment|installment', 'billing-help' ),
			array( 'sign in|log in|login|password|account|code', 'account-help' ),
			array( 'sell|list my|payout|commission', 'seller-help' ),
			array( 'hosting|vps|server|ssl|e-mail|email|workspace|microsoft', 'hosting-advice' ),
			array( 'build|website|logo|app', 'build-this-domain' ),
			array( 'move|migrate', 'website-migration' ),
			array( 'bulk|many domains|portfolio', 'domain-bulk-quote' ),
		);
	}
}

if ( ! function_exists( 'db_chat_forms_for_js' ) ) {
	function db_chat_forms_for_js() {
		$out = array( 'rules' => array(), 'default' => function_exists( 'db_rf_link' ) ? db_rf_link( 'question' ) : home_url( '/contact-us/' ), 'hub' => function_exists( 'db_rf_url' ) ? db_rf_url() : home_url( '/contact-us/' ) );
		foreach ( db_chat_form_map() as $r ) {
			$out['rules'][] = array( $r[0], function_exists( 'db_rf_link' ) ? db_rf_link( $r[1] ) : home_url( '/contact-us/' ) );
		}
		return $out;
	}
}

add_action(
	'wp_footer',
	function () {
		if ( is_admin() || ! db_chat_on() || ! function_exists( 'db_kb_search' ) ) {
			return;
		}
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( db_chat_hidden_here( $uri ) ) {
			return;
		}
		$path  = trim( (string) wp_parse_url( $uri, PHP_URL_PATH ), '/' );
		$chips = array();
		foreach ( db_kb_for_page( $path, 3 ) as $it ) {
			$chips[] = $it['q'];
		}
		if ( count( $chips ) < 3 ) {
			foreach ( array( 'How do payment plans work?', 'How do I transfer a domain to you?', 'How do I get my EPP code?' ) as $q ) {
				if ( count( $chips ) < 3 && ! in_array( $q, $chips, true ) ) {
					$chips[] = $q;
				}
			}
		}
		$cfg = array(
			'api'   => esc_url_raw( rest_url( 'db/v1/' ) ),
			'chips' => $chips,
			'forms' => db_chat_forms_for_js(),
			'help'  => home_url( '/help/' ),
		);
		?>
<style id="db-chat-css">
#db-chat-btn{position:fixed;right:16px;bottom:16px;z-index:99990;display:flex;align-items:center;gap:8px;min-height:48px;padding:0 18px;border:0;border-radius:999px;background:#0b1f3a;color:#fff;font:600 15px/1 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Arial,sans-serif;box-shadow:0 6px 22px rgba(7,20,40,.3);cursor:pointer}
#db-chat-btn:hover{background:#12305c}#db-chat-btn:focus-visible,#db-chat-p button:focus-visible,#db-chat-p input:focus-visible,#db-chat-p a:focus-visible{outline:3px solid #f5a524;outline-offset:2px}
#db-chat-btn svg{width:20px;height:20px}
#db-chat-p{position:fixed;right:16px;bottom:16px;z-index:99991;width:min(380px,calc(100vw - 24px));max-height:min(620px,calc(100dvh - 24px));display:none;flex-direction:column;background:#fff;color:#14233b;border-radius:16px;box-shadow:0 18px 60px rgba(7,20,40,.35);overflow:hidden;font:15px/1.5 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Arial,sans-serif}
#db-chat-p.is-open{display:flex}
#db-chat-p header{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:14px 16px;background:#0b1f3a;color:#fff}
#db-chat-p header strong{font-size:16px}#db-chat-p header small{display:block;font-size:12px;opacity:.8}
#db-chat-x{background:transparent;border:0;color:#fff;font-size:26px;line-height:1;width:44px;height:44px;cursor:pointer;margin:-8px -8px -8px 0}
#db-chat-log{flex:1;overflow:auto;padding:14px 16px;display:flex;flex-direction:column;gap:10px;background:#f4f7fb}
#db-chat-log .m{max-width:92%;padding:10px 12px;border-radius:12px;background:#fff;border:1px solid #dbe4f0;overflow-wrap:anywhere}
#db-chat-log .m.u{align-self:flex-end;background:#0b1f3a;color:#fff;border-color:#0b1f3a}
#db-chat-log .m p{margin:0 0 8px}#db-chat-log .m p:last-child{margin:0}#db-chat-log .m a{color:#0a58b6;text-decoration:underline}
#db-chat-log .m.u a{color:#fff}
#db-chat-log .rel{margin:8px 0 0;padding:0 0 0 18px;font-size:14px}
#db-chat-log .acts{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}
#db-chat-log .chip,#db-chat-log .acts button,#db-chat-log .acts a{min-height:44px;display:inline-flex;align-items:center;padding:0 12px;border:1px solid #b9c8dd;border-radius:999px;background:#fff;color:#0b1f3a;font-weight:600;font-size:14px;line-height:1.2;font-family:inherit;cursor:pointer;text-decoration:none}
#db-chat-log .chip:hover,#db-chat-log .acts button:hover,#db-chat-log .acts a:hover{background:#eaf1fb}
#db-chat-log .acts .pri{background:#0a58b6;border-color:#0a58b6;color:#fff}
#db-chat-f{display:flex;gap:8px;padding:10px 12px;border-top:1px solid #dbe4f0;background:#fff}
#db-chat-f input{flex:1;min-width:0;min-height:44px;padding:0 12px;border:1px solid #b9c8dd;border-radius:10px;font-size:16px;line-height:1.2;font-family:inherit}
#db-chat-f button{min-height:44px;padding:0 16px;border:0;border-radius:10px;background:#0a58b6;color:#fff;font-weight:600;font-size:15px;line-height:1;font-family:inherit;cursor:pointer}
@media (max-width:520px){#db-chat-p{right:8px;bottom:8px;width:calc(100vw - 16px);max-height:calc(100dvh - 16px)}}
@media (prefers-reduced-motion:no-preference){#db-chat-p.is-open{animation:dbchat .18s ease-out}@keyframes dbchat{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:none}}}
</style>
<button type="button" id="db-chat-btn" aria-haspopup="dialog" aria-controls="db-chat-p" aria-expanded="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/></svg><span>Help</span></button>
<script data-no-delay>
(function(){
var C=<?php echo wp_json_encode( $cfg ); ?>;
var btn=document.getElementById('db-chat-btn'),p=null,log,inp,last='';
function place(){var c=document.getElementById('db-consent');var b=16;if(c){b=c.offsetHeight+12;}btn.style.bottom=b+'px';if(p){p.style.bottom=(window.innerWidth<=520?8:b)+'px';}}
place();window.addEventListener('resize',place);document.addEventListener('click',function(){setTimeout(place,350);});
function el(t,c,h){var e=document.createElement(t);if(c)e.className=c;if(h!==undefined)e.innerHTML=h;return e;}
function esc(s){var d=document.createElement('div');d.textContent=s;return d.innerHTML;}
function say(node){log.appendChild(node);log.scrollTop=log.scrollHeight;return node;}
function bot(html){return say(el('div','m',html));}
function formFor(q){var l=q.toLowerCase();for(var i=0;i<C.forms.rules.length;i++){if(new RegExp(C.forms.rules[i][0]).test(l)){return C.forms.rules[i][1];}}return C.forms.default;}
function person(q){var a=el('div','acts');var l=el('a','pri','Talk to a person');l.href=formFor(q||last||'');a.appendChild(l);var h=el('a','', 'Browse the Help Center');h.href=C.help;a.appendChild(h);return a;}
function build(){
p=el('div');p.id='db-chat-p';p.setAttribute('role','dialog');p.setAttribute('aria-modal','false');p.setAttribute('aria-label','Help chat');
p.innerHTML='<header><div><strong>Domain Brothers Help</strong><small>Answers from our Help Center</small></div><button type="button" id="db-chat-x" aria-label="Close help chat">&times;</button></header><div id="db-chat-log" role="log" aria-live="polite"></div><form id="db-chat-f" autocomplete="off"><input type="text" id="db-chat-q" maxlength="200" placeholder="Type your question" aria-label="Your question"><button type="submit">Ask</button></form>';
document.body.appendChild(p);log=p.querySelector('#db-chat-log');inp=p.querySelector('#db-chat-q');
p.querySelector('#db-chat-x').addEventListener('click',close);
p.addEventListener('keydown',function(e){if(e.key==='Escape'){close();}});
p.querySelector('#db-chat-f').addEventListener('submit',function(e){e.preventDefault();ask(inp.value);inp.value='';});
bot('<p>Hi, ask me about domains, payment plans, transfers, hosting or your account. I answer from our Help Center and show you where to read more.</p>');
var a=el('div','acts');C.chips.forEach(function(q){var b=el('button','chip');b.type='button';b.textContent=q;b.addEventListener('click',function(){ask(q);});a.appendChild(b);});
var t=el('button','chip');t.type='button';t.textContent='Talk to a person';t.addEventListener('click',function(){say(el('div','m','<p>We will point you to the right form. A person replies within one business day.</p>')).appendChild(person(''));});a.appendChild(t);
log.lastChild.appendChild(a);place();}
function vote(id,v,box){fetch(C.api+'kb-vote',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({id:id,v:v})}).catch(function(){});box.innerHTML=v==='y'?'Thanks, glad it helped.':'';if(v!=='y'){box.appendChild(el('span','', 'Sorry about that. '));box.appendChild(person(last));}}
function ask(q){q=(q||'').trim();if(q.length<2){return;}last=q;say(el('div','m u','<p>'+esc(q)+'</p>'));var w=bot('<p>Looking that up&hellip;</p>');
fetch(C.api+'kb-search?q='+encodeURIComponent(q)).then(function(r){return r.json();}).then(function(d){
var r=(d&&d.results)||[];if(!r.length){w.innerHTML='<p>I could not find an answer to that in the Help Center. A person can help.</p>';w.appendChild(person(q));return;}
var top=r[0];w.innerHTML='<p><strong>'+esc(top.q)+'</strong></p>'+top.a+'<p><a href="'+top.url+'">Read the full answer</a></p>';
if(r.length>1){var ul=el('ul','rel');r.slice(1).forEach(function(x){var li=el('li');var a=el('a');a.href=x.url;a.textContent=x.q;li.appendChild(a);ul.appendChild(li);});w.appendChild(el('p','', 'Related:'));w.appendChild(ul);}
var v=el('div','acts');v.appendChild(el('span','', 'Did this help? '));['y','n'].forEach(function(k){var b=el('button');b.type='button';b.textContent=k==='y'?'Yes':'No';b.addEventListener('click',function(){vote(top.id||'',k,v);});v.appendChild(b);});w.appendChild(v);
}).catch(function(){w.innerHTML='<p>Something went wrong. Please try again, or ask a person.</p>';w.appendChild(person(q));});}
function open(){if(!p){build();}p.classList.add('is-open');btn.style.display='none';btn.setAttribute('aria-expanded','true');inp.focus();}
function close(){p.classList.remove('is-open');btn.style.display='';btn.setAttribute('aria-expanded','false');btn.focus();}
btn.addEventListener('click',open);
})();
</script>
		<?php
	},
	50
);

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'db/v1',
			'/kb-vote',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => function ( WP_REST_Request $req ) {
					if ( function_exists( 'db_wl_allow' ) && function_exists( 'db_wl_ip' ) && ! db_wl_allow( 'kb_v_' . md5( db_wl_ip() ), 20, HOUR_IN_SECONDS ) ) {
						return new WP_REST_Response( array( 'ok' => false ), 429 );
					}
					$id = preg_replace( '/[^a-z0-9\/-]/', '', strtolower( (string) $req->get_param( 'id' ) ) );
					$v  = 'y' === $req->get_param( 'v' ) ? 'y' : 'n';
					$ok = false;
					foreach ( db_kb_all() as $it ) {
						if ( $it['cat'] . '/' . $it['slug'] === $id ) {
							$ok = true;
							break;
						}
					}
					if ( ! $ok ) {
						return new WP_REST_Response( array( 'ok' => false ), 400 );
					}
					$votes = get_option( 'db_kb_votes', array() );
					$votes = is_array( $votes ) ? $votes : array();
					if ( ! isset( $votes[ $id ] ) ) {
						$votes[ $id ] = array( 'y' => 0, 'n' => 0 );
					}
					$votes[ $id ][ $v ]++;
					update_option( 'db_kb_votes', $votes, false );
					return rest_ensure_response( array( 'ok' => true ) );
				},
			)
		);
	}
);
