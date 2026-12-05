<?php
/**
 * Suggestions while typing in a domain search box. Loaded by db-domainreg-block.php.
 *
 *   GET /wp-json/db/v1/dr-suggest?q=acme
 *       names     the name with each extension we offer (things to search, not
 *                 availability claims: the registry is not asked per keystroke)
 *       premium   up to three of our own listings that match, with price or "Make an offer"
 *
 * The list opens under the box (a listbox, not a popup): arrow keys move, Enter
 * chooses, Escape closes. Choosing a name fills the box and sends the form it is in,
 * so each box keeps its own results page. Answers are cached for ten minutes and
 * the endpoint is rate-limited per visitor.
 *
 * Boxes ask for it with db_dr_typeahead_want( 'input-id' ).
 *
 * @package db-custom-blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'db_dr_typeahead_want' ) ) {
	/**
	 * Ask for suggestions on a search box (call while rendering it), or read the list.
	 *
	 * @param string $id Input id ('' to read).
	 * @return string[] Input ids on this page.
	 */
	function db_dr_typeahead_want( $id = '' ) {
		static $ids = array();
		$id = preg_replace( '/[^a-zA-Z0-9_\-]/', '', (string) $id );
		if ( '' !== $id && ! in_array( $id, $ids, true ) ) {
			$ids[] = $id;
		}
		return $ids;
	}

	/**
	 * Extensions to suggest: the promoted ones we sell, or common ones before prices exist.
	 *
	 * @return string[]
	 */
	function db_dr_typeahead_tlds() {
		$s    = function_exists( 'db_dr_settings' ) ? db_dr_settings() : array();
		$tlds = array_merge( (array) ( $s['promoted_tlds'] ?? array() ), (array) ( $s['tlds'] ?? array() ) );
		$tlds = array_values( array_unique( array_filter( array_map( 'strval', $tlds ) ) ) );
		return array_slice( $tlds ? $tlds : array( '.com', '.net', '.org', '.co', '.ca', '.io' ), 0, 6 );
	}

	/**
	 * The answer for one typed text.
	 *
	 * @param string $typed Text in the box.
	 * @return array{names:string[],premium:array<int,array{domain:string,label:string,url:string}>}
	 */
	function db_dr_typeahead_answer( $typed ) {
		$t   = db_dr_typeahead( $typed, db_dr_typeahead_tlds(), 5 );
		$out = array( 'names' => $t['names'], 'premium' => array() );
		if ( '' === $t['sld'] ) {
			return $out;
		}
		$key = 'db_dr_ta_' . md5( implode( '|', $t['names'] ) );
		$hit = get_transient( $key );
		if ( is_array( $hit ) ) {
			return $hit;
		}
		if ( function_exists( 'db_dr_premium_lookup' ) ) {
			$prem = db_dr_premium_lookup( $t['names'], $t['sld'] );
			foreach ( array_slice( array_merge( array_values( $prem['exact'] ), $prem['related'] ), 0, 3 ) as $p ) {
				$out['premium'][] = array(
					'domain' => (string) $p['domain'],
					'label'  => $p['price'] > 0 ? '$' . number_format( (float) $p['price'], 0 ) : 'Make an offer',
					'url'    => (string) $p['url'],
				);
			}
			// A name we sell as premium is not offered as a plain search as well.
			$own          = array_column( $out['premium'], 'domain' );
			$out['names'] = array_values( array_diff( $out['names'], $own ) );
		}
		set_transient( $key, $out, 10 * MINUTE_IN_SECONDS );
		return $out;
	}
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'db/v1',
			'/dr-suggest',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'permission_callback' => '__return_true',
				'args'                => array(
					'q' => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => function ( $v ) {
							return mb_substr( sanitize_text_field( (string) $v ), 0, 80 );
						},
					),
				),
				'callback'            => function ( WP_REST_Request $req ) {
					$empty = array( 'names' => array(), 'premium' => array() );
					// Typing sends a request every few letters: 90 a minute is generous for a person.
					if ( function_exists( 'db_wl_allow' ) && function_exists( 'db_wl_ip' ) && ! db_wl_allow( 'drsug:' . db_wl_ip(), 90, 60 ) ) {
						$res = new WP_REST_Response( $empty, 429 );
						$res->header( 'Cache-Control', 'no-store' );
						return $res;
					}
					$res = new WP_REST_Response( db_dr_typeahead_answer( (string) $req->get_param( 'q' ) ), 200 );
					$res->header( 'Cache-Control', 'public, max-age=300' );
					return $res;
				},
			)
		);
	}
);

add_action(
	'wp_footer',
	function () {
		$ids = db_dr_typeahead_want();
		if ( ! $ids || is_admin() ) {
			return;
		}
		?>
<style>
.dbta{position:absolute;z-index:60;left:0;right:0;top:calc(100% + 6px);margin:0;padding:6px;list-style:none;background:#fff;border:1px solid #d9dee7;border-radius:14px;box-shadow:0 18px 40px rgba(13,27,54,.16);text-align:left;max-height:min(60vh,420px);overflow:auto}
.dbta[hidden]{display:none}
.dbta li{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:0;padding:11px 12px;border-radius:9px;font-size:16px;line-height:1.3;color:#0d1b36;cursor:pointer;min-height:44px;box-sizing:border-box}
.dbta li[aria-selected="true"],.dbta li:hover{background:#eef6d8}
.dbta .dbta-n{font-weight:700;overflow-wrap:anywhere}
.dbta .dbta-k{flex:none;font-size:13px;font-weight:600;color:#4b5563}
.dbta .dbta-p .dbta-k{color:#0d1b36;background:#fdf3d0;border-radius:999px;padding:3px 10px}
.dbta .dbta-h{cursor:default;min-height:0;padding:8px 12px 4px;font-size:12px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#4b5563}
.dbta .dbta-h:hover{background:none}
.dbta-wrap{position:relative}
</style>
<script>
(function () {
	var ids = <?php echo wp_json_encode( array_values( $ids ) ); ?>, api = <?php echo wp_json_encode( esc_url_raw( rest_url( 'db/v1/dr-suggest' ) ) ); ?>;
	ids.forEach(function (id, n) {
		var box = document.getElementById(id);
		if (!box || !box.form || box.getAttribute('role') === 'combobox') { return; }
		var wrap = box.form, list = document.createElement('ul'), opts = [], at = -1, timer = 0, seq = 0, last = '';
		wrap.classList.add('dbta-wrap');
		list.className = 'dbta'; list.id = 'dbta-' + n; list.hidden = true;
		list.setAttribute('role', 'listbox'); list.setAttribute('aria-label', 'Suggestions');
		wrap.appendChild(list);
		box.setAttribute('role', 'combobox'); box.setAttribute('aria-autocomplete', 'list');
		box.setAttribute('aria-expanded', 'false'); box.setAttribute('aria-controls', list.id);
		function close() { list.hidden = true; at = -1; box.setAttribute('aria-expanded', 'false'); box.removeAttribute('aria-activedescendant'); }
		function mark(i) {
			at = i;
			opts.forEach(function (o, k) { o.setAttribute('aria-selected', k === i ? 'true' : 'false'); });
			if (i >= 0) { box.setAttribute('aria-activedescendant', opts[i].id); opts[i].scrollIntoView({ block: 'nearest' }); } else { box.removeAttribute('aria-activedescendant'); }
		}
		function choose(o) {
			if (o.dataset.url) { window.location.href = o.dataset.url; return; }
			box.value = o.dataset.name; close();
			if (box.form.requestSubmit) { box.form.requestSubmit(); } else { box.form.submit(); }
		}
		function row(cls, name, kind, data) {
			var li = document.createElement('li'), a = document.createElement('span'), b = document.createElement('span');
			li.className = cls; li.id = list.id + '-' + opts.length; li.setAttribute('role', 'option'); li.setAttribute('aria-selected', 'false');
			a.className = 'dbta-n'; a.textContent = name; b.className = 'dbta-k'; b.textContent = kind;
			li.appendChild(a); li.appendChild(b);
			Object.keys(data).forEach(function (k) { li.dataset[k] = data[k]; });
			li.addEventListener('mousedown', function (e) { e.preventDefault(); choose(li); });
			opts.push(li); list.appendChild(li);
		}
		function head(text) {
			var li = document.createElement('li');
			li.className = 'dbta-h'; li.setAttribute('role', 'presentation'); li.textContent = text; list.appendChild(li);
		}
		function show(d) {
			list.textContent = ''; opts = [];
			(d.names || []).forEach(function (nm) { row('dbta-s', nm, 'Search', { name: nm }); });
			if ((d.premium || []).length) {
				head('Premium names for sale');
				d.premium.forEach(function (p) { if (/^https:\/\//.test(p.url)) { row('dbta-p', p.domain, p.label, { url: p.url }); } });
			}
			if (!opts.length) { close(); return; }
			list.hidden = false; box.setAttribute('aria-expanded', 'true'); mark(-1);
		}
		function ask() {
			var v = box.value.trim();
			if (v.length < 2) { last = ''; close(); return; }
			if (v === last) { return; }
			last = v;
			var mine = ++seq;
			fetch(api + (api.indexOf('?') < 0 ? '?' : '&') + 'q=' + encodeURIComponent(v), { credentials: 'omit' })
				.then(function (r) { return r.ok ? r.json() : null; })
				.then(function (d) { if (d && mine === seq && document.activeElement === box) { show(d); } })
				.catch(function () {});
		}
		box.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(ask, 160); });
		box.addEventListener('focus', function () { if (opts.length && box.value.trim().length >= 2) { list.hidden = false; box.setAttribute('aria-expanded', 'true'); } });
		box.addEventListener('blur', function () { setTimeout(close, 120); });
		box.addEventListener('keydown', function (e) {
			if (e.key === 'Escape') { if (!list.hidden) { e.preventDefault(); close(); } return; }
			if (list.hidden || !opts.length) { return; }
			if (e.key === 'ArrowDown') { e.preventDefault(); mark(at + 1 >= opts.length ? 0 : at + 1); }
			else if (e.key === 'ArrowUp') { e.preventDefault(); mark(at <= 0 ? opts.length - 1 : at - 1); }
			else if (e.key === 'Enter' && at >= 0) { e.preventDefault(); choose(opts[at]); }
		});
	});
})();
</script>
		<?php
	},
	30
);
