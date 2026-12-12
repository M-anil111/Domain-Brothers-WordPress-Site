<?php
/**
 * Plugin Name: Domain Brothers Custom Blocks
 * Plugin URI:  https://www.domainbrothers.com
 * Description: All Domain Brothers custom functionality — Stripe checkout & webhooks, CRM lead management, branded email system, thank-you flows, SMTP routing, offer flow, payment plans, modern UI, AEO/SEO, performance hardening, honeypot anti-spam, dynamic meta, and service pages.
 * Version:     3.153.32
 * Author:      Domain Brothers
 * License:     Proprietary
 * Text Domain: db-blocks
 * Requires at least: 6.2
 * Tested up to: 7.1
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * DOUBLE-LOAD GUARD
 * If the old blocks are still pasted inside functions.php, this constant
 * prevents duplicate function definitions and double-registered hooks.
 * Safe to leave in functions.php indefinitely — this constant wins because
 * plugins load before the active theme.
 */
if ( defined( 'DB_BLOCKS_LOADED' ) ) {
	return;
}

/*
 * The designer's "DB All Domains Redesign" now ships inside this plugin
 * (designer/). If the standalone copy is still active it has already loaded
 * (plugins load alphabetically) and defined DBR_ADR_VERSION, so this is skipped.
 */
if ( ! defined( 'DBR_ADR_VERSION' ) && is_readable( __DIR__ . '/designer/db-all-domains-redesign.php' ) ) {
	require_once __DIR__ . '/designer/db-all-domains-redesign.php';
}
define( 'DB_BLOCKS_LOADED', '3.153.32' );
$GLOBALS['db_t_plugin_start'] = microtime( true ); // Page timing (db-platform-block.php).

/*
 * Query parameters this plugin reads are all single values. Sent as arrays (?d[]=x) several of
 * them reached string functions and threw a TypeError: an HTTP 500 on any URL, on demand, which
 * also filled the fatal log and sent alert emails (bug register batch 2, SC-8). They are dropped
 * here, before any hook runs. Tests: tests/security/query-arrays-test.php.
 */
if ( ! function_exists( 'db_scalar_query_keys' ) ) {
	function db_scalar_query_keys() {
		return array( '_wpnonce', 'dbdr_clients', 'added', 'sent', 'alerts', 'amt', 'auth', 'author', 'bad', 'bnames', 'broker', 'bulk_done', 'c', 'cancelled', 'checkout', 'cleared', 'commit', 'connect', 'd', 'db_ads_preview', 'db_clear', 'db_create_webhook', 'db_crm_export', 'db_db_maint', 'db_db_report', 'db_domain_inventory', 'db_epp', 'db_exit_test', 'db_fix_post_images', 'db_fix_services_page', 'db_fullcss', 'db_home_preview', 'db_mailtest', 'db_make_service_pages', 'db_manifest', 'db_news_refresh', 'db_nodelay', 'db_ops_stop', 'db_perf', 'db_purge_cache', 'db_seo_setup', 'db_signout', 'db_stripe_log', 'db_stripe_wh', 'db_sw', 'db_timing', 'db_update_card', 'deal', 'deleted', 'dom', 'domain', 'done', 'e', 'edit', 'err', 'f', 'form', 'from', 'go', 'handle', 'id', 'imported', 'inq', 'k', 'kind', 'kw', 'lead', 'lead_deleted', 'lead_id', 'lead_saved', 'lis', 'mode', 'months', 'msg', 'newsletter', 'offer', 'order', 'orderby', 'p', 'paged', 'payment_intent', 'plan_months', 'platform', 'q', 'ref', 'reset', 'restore', 's', 'saved', 'session_id', 'sig', 'since', 'smtp_saved', 'statement', 'status', 'step', 't', 'dnscopy', 'tab', 'template', 'tnames', 'to', 'topic', 'tpl', 'type', 'view' );
	}
}
if ( ! function_exists( 'db_drop_array_query_values' ) ) {
	/** Pure: removes array values for the given keys. */
	function db_drop_array_query_values( array $q, array $keys ) {
		foreach ( $keys as $k ) {
			if ( isset( $q[ $k ] ) && ! is_scalar( $q[ $k ] ) ) {
				unset( $q[ $k ] );
			}
		}
		return $q;
	}
}
if ( ! function_exists( 'db_theme_scalar_query_keys' ) ) {
	/**
	 * Keys the DomainFolio theme reads from $_GET/$_REQUEST as strings (footer.php, header.php,
	 * page templates; listed from the theme on 2026-11-24). The theme passes several straight to
	 * base64_decode(), so ?m[]=1 or ?rn[]=1 was an HTTP 500 on any page. The theme is not edited,
	 * so they are guarded here too. Payment-form POST fields are not listed: no form posts arrays.
	 */
	function db_theme_scalar_query_keys() {
		return array( 'agree_terms', 'alertmoth', 'bids', 'cd', 'char', 'character', 'charlen', 'checkout_type', 'clear', 'cm', 'comm', 'custom', 'dmb', 'dt', 'email', 'epp', 'hd', 'hd_domain', 'hd_price', 'i', 'installment', 'item_name', 'm', 'max_Value', 'method', 'min_Value', 'o', 'pp', 'price', 'r', 'request_order', 'rn', 'search_domain', 'sellerprice', 'st', 'tld', 'total', 'tx', 'txn_id' );
	}
}
$_GET     = db_drop_array_query_values( $_GET, array_merge( db_scalar_query_keys(), db_theme_scalar_query_keys() ) ); // phpcs:ignore WordPress.Security.NonceVerification
$_REQUEST = db_drop_array_query_values( $_REQUEST, array_merge( db_scalar_query_keys(), db_theme_scalar_query_keys() ) ); // phpcs:ignore WordPress.Security.NonceVerification

/*
 * Who writes the SEO tags in <head>. When Rank Math is active and the site is
 * switched to it (option db_rankmath_owns_head = 1, set from the bridge in
 * db-rankmath-block.php), Rank Math emits title, description, robots,
 * canonical, Open Graph and schema, and this plugin supplies its built-in copy
 * as the fallback for URLs with no Rank Math fields. Otherwise this plugin
 * emits the tags itself. Read from the options here because Rank Math loads
 * after this file.
 */
if ( ! defined( 'DB_RANKMATH_OWNS_HEAD' ) ) {
	define( 'DB_RANKMATH_OWNS_HEAD', in_array( 'seo-by-rank-math/rank-math.php', (array) get_option( 'active_plugins', array() ), true ) && '1' === (string) get_option( 'db_rankmath_owns_head', '0' ) );
}

if ( ! function_exists( 'db_brand_logo_url' ) ) {
	/**
	 * The Domain Brothers logo URL, resolved once for the hero, the nav
	 * drawer.
	 *
	 * The three of them each hardcoded the same uploads path built from
	 * home_url(), which is the wrong base for an uploads file — it breaks
	 * whenever WP_CONTENT_URL or UPLOADS is customized, WordPress lives in a
	 * subdirectory, or uploads are offloaded — and it meant a single media
	 * re-upload would silently break two of the three. Prefers the theme's
	 * configured custom logo, then the known uploads file via the real
	 * uploads base URL.
	 */
	function db_brand_logo_url() {
		$id = get_theme_mod( 'custom_logo' );
		if ( $id ) {
			$src = wp_get_attachment_image_url( $id, 'full' );
			if ( $src ) {
				return $src;
			}
		}
		$upload = wp_upload_dir();
		if ( empty( $upload['error'] ) && ! empty( $upload['baseurl'] ) ) {
			return $upload['baseurl'] . '/2017/03/Domain-Brothers.png';
		}
		return home_url( '/wp-content/uploads/2017/03/Domain-Brothers.png' );
	}
}

if ( ! function_exists( 'db_seo_other_plugin' ) ) {
	/**
	 * True when a dedicated SEO plugin owns <head> meta output. Our AEO,
	 * dynamic-meta and canonical blocks defer to it to avoid duplicate
	 * title/description/OG/canonical tags. Covers RankMath AND Yoast — the
	 * site currently runs Yoast, and the blocks previously only checked
	 * RankMath, so they were double-emitting meta alongside Yoast.
	 */
	function db_seo_other_plugin() {
		// Rank Math runs here as an editor-side analysis tool only (see
		// db-rankmath-block.php): its front-end output is switched off and this
		// plugin keeps emitting the tags, unless DB_RANKMATH_OWNS_HEAD is true.
		return ( defined( 'DB_RANKMATH_OWNS_HEAD' ) && DB_RANKMATH_OWNS_HEAD )
			|| defined( 'WPSEO_VERSION' )
			|| class_exists( 'WPSEO_Options' );
	}
}

/*
 * Keep the homepage HTML out of the LiteSpeed / Hostinger page cache.
 * The front page's domain-card layout is built by inline enhancer JS that
 * ships inside the HTML and changes with each release; a cached page made
 * visitors run stale scripts (old "Make an offer" cards, etc.). The
 * external CSS/JS assets are content-hashed and still cache normally —
 * only the small HTML document is kept fresh.
 */
add_action( 'send_headers', function () {
	if ( is_admin() || ! is_front_page() ) {
		return;
	}
	if ( headers_sent() ) {
		return;
	}
	header( 'Cache-Control: no-cache, must-revalidate, max-age=0' );
	header( 'X-LiteSpeed-Cache-Control: no-cache' ); // LiteSpeed/Hostinger opt-out
} );


/* ============================================================
   BLOCK 1 — DB SMTP routing (SendGrid)
   ============================================================ */

if ( ! defined( 'DB_SG_HOST' ) )       define( 'DB_SG_HOST',       'smtp.sendgrid.net' );
if ( ! defined( 'DB_SG_PORT' ) )       define( 'DB_SG_PORT',       587 );
if ( ! defined( 'DB_SG_USER' ) )       define( 'DB_SG_USER',       'apikey' );
if ( ! defined( 'DB_SG_ENCRYPTION' ) ) define( 'DB_SG_ENCRYPTION', 'tls' );
if ( ! defined( 'DB_SG_FROM' ) )       define( 'DB_SG_FROM',       'sales@domainbrothers.com' );
if ( ! defined( 'DB_SG_NAME' ) )       define( 'DB_SG_NAME',       'Domain Brothers' );

if ( ! function_exists( 'db_sg_api_key' ) ) {
	function db_sg_api_key() {
		return (string) get_option( 'db_sg_api_key', '' );
	}
}

/* ── General SMTP (SMTP2GO or any provider). Takes priority over the SendGrid key when saved. ── */

if ( ! function_exists( 'db_smtp_crypt_key' ) ) {
	function db_smtp_crypt_key() {
		return substr( hash( 'sha256', 'db-smtp|' . wp_salt( 'auth' ), true ), 0, SODIUM_CRYPTO_SECRETBOX_KEYBYTES );
	}
}
if ( ! function_exists( 'db_smtp_encrypt' ) ) {
	/** The SMTP password is stored encrypted with a key derived from this site's secret salts. */
	function db_smtp_encrypt( $plain ) {
		$nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		return base64_encode( $nonce . sodium_crypto_secretbox( (string) $plain, $nonce, db_smtp_crypt_key() ) );
	}
}
if ( ! function_exists( 'db_smtp_decrypt' ) ) {
	function db_smtp_decrypt( $blob ) {
		$raw = base64_decode( (string) $blob, true );
		if ( false === $raw || strlen( $raw ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) {
			return '';
		}
		$plain = sodium_crypto_secretbox_open( substr( $raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), substr( $raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), db_smtp_crypt_key() );
		return false === $plain ? '' : $plain;
	}
}
if ( ! function_exists( 'db_smtp_config' ) ) {
	/** @return array{host:string,port:int,secure:string,user:string,pass:string,from:string,name:string}|null null = not set up */
	function db_smtp_config() {
		$o = get_option( 'db_smtp', array() );
		$o = is_array( $o ) ? $o : array();
		$pass = defined( 'DB_SMTP_PASS' ) ? (string) DB_SMTP_PASS : db_smtp_decrypt( $o['pass'] ?? '' );
		$c = array(
			'host'   => defined( 'DB_SMTP_HOST' ) ? (string) DB_SMTP_HOST : (string) ( $o['host'] ?? '' ),
			'port'   => (int) ( defined( 'DB_SMTP_PORT' ) ? DB_SMTP_PORT : ( $o['port'] ?? 587 ) ),
			'secure' => (string) ( $o['secure'] ?? 'tls' ),
			'user'   => defined( 'DB_SMTP_USER' ) ? (string) DB_SMTP_USER : (string) ( $o['user'] ?? '' ),
			'pass'   => $pass,
			'from'   => (string) ( $o['from'] ?? DB_SG_FROM ),
			'name'   => (string) ( $o['name'] ?? DB_SG_NAME ),
		);
		return ( '' !== $c['host'] && '' !== $c['user'] && '' !== $c['pass'] ) ? $c : null;
	}
}

add_action( 'phpmailer_init', function ( $phpmailer ) {
	$smtp = db_smtp_config();
	if ( $smtp ) {
		$phpmailer->isSMTP();
		$phpmailer->SMTPAuth    = true;
		$phpmailer->SMTPSecure  = in_array( $smtp['secure'], array( 'tls', 'ssl' ), true ) ? $smtp['secure'] : '';
		$phpmailer->SMTPAutoTLS = in_array( $smtp['secure'], array( 'tls', 'ssl' ), true );
		$phpmailer->Host        = $smtp['host'];
		$phpmailer->Port        = $smtp['port'];
		$phpmailer->Username    = $smtp['user'];
		$phpmailer->Password    = $smtp['pass'];
		$phpmailer->From        = is_email( $smtp['from'] ) ? $smtp['from'] : DB_SG_FROM;
		$phpmailer->FromName    = $smtp['name'];
		$phpmailer->SMTPOptions = array( 'ssl' => array( 'verify_peer' => true, 'verify_peer_name' => true, 'allow_self_signed' => false ) );
		return;
	}
	$key = db_sg_api_key();
	if ( ! $key ) {
		return;
	}
	$phpmailer->isSMTP();
	$phpmailer->SMTPAuth   = true;
	$phpmailer->SMTPSecure = DB_SG_ENCRYPTION;
	$phpmailer->Host       = DB_SG_HOST;
	$phpmailer->Port       = DB_SG_PORT;
	$phpmailer->Username   = DB_SG_USER;
	$phpmailer->Password   = $key;
	$phpmailer->From       = DB_SG_FROM;
	$phpmailer->FromName   = DB_SG_NAME;
	$phpmailer->SMTPOptions = array(
		'ssl' => array(
			'verify_peer'       => true,
			'verify_peer_name'  => true,
			'allow_self_signed' => false,
		),
	);
} );

add_filter( 'wp_mail_from',      function ( $email ) { $c = db_smtp_config(); return $c && is_email( $c['from'] ) ? $c['from'] : ( db_sg_api_key() ? DB_SG_FROM : $email ); } );
add_filter( 'wp_mail_from_name', function ( $name )  { $c = db_smtp_config(); return $c ? $c['name'] : ( db_sg_api_key() ? DB_SG_NAME : $name ); } );

add_action( 'admin_post_db_smtp_save', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'db_smtp_save' ) ) {
		wp_die( 'Not allowed.' );
	}
	$old = get_option( 'db_smtp', array() );
	$old = is_array( $old ) ? $old : array();
	$pw  = isset( $_POST['pass'] ) ? (string) wp_unslash( $_POST['pass'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- a password is stored as typed, encrypted.
	$new = array(
		'host'   => preg_replace( '/[^a-z0-9.\-]/i', '', (string) ( $_POST['host'] ?? '' ) ),
		'port'   => max( 1, min( 65535, (int) ( $_POST['port'] ?? 587 ) ) ),
		'secure' => in_array( $_POST['secure'] ?? '', array( 'tls', 'ssl', '' ), true ) ? (string) $_POST['secure'] : 'tls',
		'user'   => sanitize_text_field( wp_unslash( $_POST['user'] ?? '' ) ),
		'pass'   => '' !== $pw ? db_smtp_encrypt( $pw ) : (string) ( $old['pass'] ?? '' ), // blank = keep the saved password
		'from'   => sanitize_email( wp_unslash( $_POST['from'] ?? '' ) ),
		'name'   => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
	);
	update_option( 'db_smtp', $new, false );
	wp_safe_redirect( admin_url( 'options-general.php?page=db-smtp-sendgrid&smtp_saved=1' ) );
	exit;
} );

add_action( 'admin_menu', function () {
	add_options_page(
		'DB Email delivery (SMTP)',
		'DB Email delivery (SMTP)',
		'manage_options',
		'db-smtp-sendgrid',
		'db_sg_settings_page'
	);
} );

add_action( 'admin_init', function () {
	register_setting( 'db_sg_settings', 'db_sg_api_key', array(
		'type'              => 'string',
		// The field is rendered empty (the key is never echoed back), so an
		// empty submission means "keep the saved key".
		'sanitize_callback' => function ( $value ) {
			$value = sanitize_text_field( (string) $value );
			return '' === $value ? (string) get_option( 'db_sg_api_key', '' ) : $value;
		},
		'default'           => '',
	) );
} );

if ( ! function_exists( 'db_sg_settings_page' ) ) {
	function db_sg_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$key_saved = '' !== db_sg_api_key();
		$test_url  = esc_url( wp_nonce_url( add_query_arg( 'db_mailtest', get_option( 'admin_email' ), home_url( '/' ) ), 'db_mailtest' ) );
		?>
		<div class="wrap">
			<h1>DB SMTP — SendGrid</h1>
			<p>All WordPress emails (<code>wp_mail()</code>) are routed through SendGrid.
			   Enter your SendGrid API key below, save, then send a test.</p>

			<table class="form-table widefat striped" style="max-width:620px;margin-bottom:24px">
				<tr><th>SMTP Server</th> <td><code><?php echo esc_html( DB_SG_HOST ); ?></code></td></tr>
				<tr><th>Port</th>        <td><code><?php echo esc_html( DB_SG_PORT ); ?></code> — STARTTLS</td></tr>
				<tr><th>Username</th>    <td><code><?php echo esc_html( DB_SG_USER ); ?></code></td></tr>
				<tr><th>From</th>        <td><code><?php echo esc_html( DB_SG_FROM ); ?></code> / <?php echo esc_html( DB_SG_NAME ); ?></td></tr>
				<tr>
					<th>Status</th>
					<td><?php if ( $key_saved ) : ?>
						<span style="color:#1a7f37;font-weight:600">&#10003; API key saved — SendGrid routing is active.</span>
					<?php else : ?>
						<span style="color:#d63638;font-weight:600">&#9888; API key not set. Emails are NOT delivering until you save a key below.</span>
					<?php endif; ?></td>
				</tr>
			</table>

			<?php $smtp = db_smtp_config(); $sv = get_option( 'db_smtp', array() ); $sv = is_array( $sv ) ? $sv : array(); ?>
			<h2>Email delivery (SMTP): used for every email</h2>
			<?php if ( isset( $_GET['smtp_saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
				<div class="notice notice-success"><p>Saved.</p></div>
			<?php endif; ?>
			<p><?php echo $smtp ? '<span style="color:#1a7f37;font-weight:600">&#10003; Active: ' . esc_html( $smtp['host'] . ':' . $smtp['port'] ) . ' as ' . esc_html( $smtp['user'] ) . '. SendGrid below is not used.</span>' : '<span style="color:#d63638;font-weight:600">&#9888; Not set. The SendGrid key below is used if saved.</span>'; ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="db_smtp_save">
				<?php wp_nonce_field( 'db_smtp_save' ); ?>
				<table class="form-table" role="presentation">
					<tr><th><label for="db_smtp_host">Server</label></th><td><input id="db_smtp_host" name="host" class="regular-text" value="<?php echo esc_attr( $sv['host'] ?? '' ); ?>" placeholder="mail.smtp2go.com"></td></tr>
					<tr><th><label for="db_smtp_port">Port</label></th><td><input id="db_smtp_port" name="port" type="number" value="<?php echo esc_attr( (string) ( $sv['port'] ?? 2525 ) ); ?>"> <select name="secure"><?php foreach ( array( 'tls' => 'STARTTLS', 'ssl' => 'SSL/TLS', '' => 'None' ) as $k => $l ) { echo '<option value="' . esc_attr( $k ) . '"' . selected( $sv['secure'] ?? 'tls', $k, false ) . '>' . esc_html( $l ) . '</option>'; } ?></select></td></tr>
					<tr><th><label for="db_smtp_user">Username</label></th><td><input id="db_smtp_user" name="user" class="regular-text" autocomplete="off" value="<?php echo esc_attr( $sv['user'] ?? '' ); ?>"></td></tr>
					<tr><th><label for="db_smtp_pass">Password</label></th><td><input id="db_smtp_pass" name="pass" type="password" class="regular-text" autocomplete="new-password" value="" placeholder="<?php echo esc_attr( $smtp ? 'Saved: leave blank to keep' : '' ); ?>"><p class="description">Stored encrypted. Never shown again.</p></td></tr>
					<tr><th><label for="db_smtp_from">From address</label></th><td><input id="db_smtp_from" name="from" type="email" class="regular-text" value="<?php echo esc_attr( $sv['from'] ?? DB_SG_FROM ); ?>"><p class="description">Must be a sender or domain verified with your SMTP provider.</p></td></tr>
					<tr><th><label for="db_smtp_name">From name</label></th><td><input id="db_smtp_name" name="name" class="regular-text" value="<?php echo esc_attr( $sv['name'] ?? DB_SG_NAME ); ?>"></td></tr>
				</table>
				<?php submit_button( 'Save email delivery settings' ); ?>
			</form>
			<hr>
			<h2>SendGrid (only used when the SMTP settings above are empty)</h2>
			<form method="post" action="options.php">
				<?php settings_fields( 'db_sg_settings' ); ?>
				<table class="form-table">
					<tr>
						<th scope="row"><label for="db_sg_api_key">SendGrid API Key</label></th>
						<td>
							<?php // Never echo the saved key back into the page; empty = keep it. ?>
							<input type="password" id="db_sg_api_key" name="db_sg_api_key"
								value=""
								placeholder="<?php echo esc_attr( $key_saved ? 'Saved (ends ' . substr( db_sg_api_key(), -4 ) . ') — leave blank to keep' : 'SG.…' ); ?>"
								class="regular-text" autocomplete="new-password" style="width:440px">
							<p class="description">
								Starts with <code>SG.</code> — create one at
								<strong>SendGrid → Settings → API Keys → Create API Key</strong>
								(Mail Send → Full Access).
							</p>
						</td>
					</tr>
				</table>
				<?php submit_button( 'Save API Key' ); ?>
			</form>

			<hr>
			<h2>Domain Authentication (important)</h2>
			<p>Without domain authentication, emails may land in spam. Set it up once:</p>
			<ol>
				<li>In SendGrid: <strong>Settings → Sender Authentication → Authenticate a Domain</strong></li>
				<li>Enter <code>domainbrothers.com</code> and follow the steps.</li>
				<li>SendGrid gives you 2–3 DNS records (CNAME). Add them in <strong>Hostinger hPanel → DNS Zone</strong>.</li>
				<li>Click Verify in SendGrid. Done — inbox rates improve immediately.</li>
			</ol>

			<hr>
			<h2>Test</h2>
			<p>After saving the API key, confirm delivery works:</p>
			<p>
				<a class="button button-secondary" href="<?php echo $test_url; ?>">
					Send test to <?php echo esc_html( get_option( 'admin_email' ) ); ?>
				</a>
			</p>

			<hr>
			<h2>Rotate the key</h2>
			<p>Go to SendGrid → API Keys, revoke the old key, create a new one, paste it above, Save.
			   No PHP changes needed.</p>
		</div>
		<?php
	}
}

add_action( 'init', function () {
	if ( empty( $_GET['db_mailtest'] ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( empty( $_GET['_wpnonce'] ) || ! wp_verify_nonce( $_GET['_wpnonce'], 'db_mailtest' ) ) {
		$confirm = wp_nonce_url( add_query_arg( 'db_mailtest', sanitize_email( wp_unslash( $_GET['db_mailtest'] ) ), home_url( '/' ) ), 'db_mailtest' );
		wp_die( 'Send a test email? <a href="' . esc_url( $confirm ) . '">Confirm</a>', 'DB Mail Test', array( 'response' => 200 ) );
	}
	$to = sanitize_email( wp_unslash( $_GET['db_mailtest'] ) );
	if ( ! is_email( $to ) ) {
		wp_die( 'Invalid email address.', 'DB Mail Test', array( 'response' => 400 ) );
	}
	if ( ! db_sg_api_key() && ! db_smtp_config() ) {
		wp_die( '<strong style="color:#d63638">API key not set.</strong><br>Go to Settings → DB Email delivery (SMTP) and enter the key first.', 'DB Mail Test', array( 'response' => 200 ) );
	}
	$mail_error = '';
	add_action( 'wp_mail_failed', function ( $wp_error ) use ( &$mail_error ) {
		$mail_error = $wp_error->get_error_message();
	} );
	$sent = wp_mail( $to, 'Domain Brothers — SMTP test',
		'<p>Test email from <strong>Domain Brothers</strong> via SMTP.</p><p>If you received this, SMTP is working.</p>',
		array( 'Content-Type: text/html; charset=UTF-8' )
	);
	if ( $sent ) {
		wp_die( '<strong style="color:#1a7f37">&#10003; Email sent to ' . esc_html( $to ) . '</strong><br><br><a href="' . esc_url( admin_url( 'options-general.php?page=db-smtp-sendgrid' ) ) . '">&larr; Back to SMTP settings</a>', 'DB Mail Test', array( 'response' => 200 ) );
	} else {
		wp_die( '<strong style="color:#d63638">&#10007; Send failed.</strong><br><br>' . ( $mail_error ? 'Error: <code>' . esc_html( $mail_error ) . '</code><br>' : '' ) . 'Check the API key has Mail Send → Full Access permission.', 'DB Mail Test — Failed', array( 'response' => 200 ) );
	}
} );


/* ============================================================
   BLOCK 2 — DB homepage redesign
   ============================================================ */

if ( ! defined( 'DB_HERO_BROWSE_URL' ) )    define( 'DB_HERO_BROWSE_URL',    '' );
if ( ! defined( 'DB_HERO_OFFER_URL' ) )     define( 'DB_HERO_OFFER_URL',     '/contact/' );
if ( ! defined( 'DB_HERO_HIDE_EXISTING' ) ) define( 'DB_HERO_HIDE_EXISTING', false );
if ( ! defined( 'DB_HERO_LOGO_URL' ) )      define( 'DB_HERO_LOGO_URL',      '' );
// 'buffer' by default: DomainFolio's homepage uses a custom frontpage.php
// template that runs neither the_content nor wp_body_open, so the hero is
// spliced in via front-page output buffering (see the dispatch below).
// Override to 'the_content' or 'wp_body_open' for themes that support them.
if ( ! defined( 'DB_HERO_USE_HOOK' ) )      define( 'DB_HERO_USE_HOOK',      'buffer' );

if ( ! function_exists( 'db_hp_hero_html' ) ) {
	function db_hp_hero_html() {
		// Registration on (or the staging showcase): the search banner and the two ways to get a name come first.
		if ( function_exists( 'db_dr_home_banner_html' ) ) {
			$banner = db_dr_home_banner_html();
			if ( '' !== $banner ) {
				return $banner;
			}
		}
		$browse_href = DB_HERO_BROWSE_URL ? esc_url( DB_HERO_BROWSE_URL ) : '#db-below-hero';
		$offer_href  = esc_url( home_url( DB_HERO_OFFER_URL ) );
		// Trust points, shown as a slow scrolling row of pills. Each has a small icon.
		$icons = array(
			'shield'   => '<path d="M12 3l7 3v5c0 4.4-2.9 8.3-7 10-4.1-1.7-7-5.6-7-10V6l7-3z"/><path d="M9 12l2 2 4-4"/>',
			'card'     => '<rect x="3" y="6" width="18" height="12" rx="2"/><path d="M3 10h18M7 15h3"/>',
			'award'    => '<circle cx="12" cy="9" r="5"/><path d="M9 13.5L8 21l4-2 4 2-1-7.5"/>',
			'globe'    => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/>',
			'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
			'lock'     => '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 018 0v3"/>',
			'calendar' => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M8 3v4M16 3v4"/>',
			'check'    => '<circle cx="12" cy="12" r="9"/><path d="M8 12.5l3 3 5-6"/>',
		);
		$trust_items = array(
			array( 'shield', 'Step-by-Step Transfers' ),
			array( 'card', 'Flexible Payment Plans' ),
			array( 'award', '27+ Years Combined Experience' ),
			array( 'globe', '5,000+ Domains Sold' ),
			array( 'clock', 'Domains Transferred in Under 2 Hours' ),
			array( 'lock', 'Secure Stripe Checkout' ),
			array( 'calendar', 'Pay Over 3 to 12 Months' ),
			array( 'check', 'Name Held for You During Your Plan' ),
		);
		$pill = static function ( $item, $hidden ) use ( $icons ) {
			return '<li class="db-hp-titem"' . ( $hidden ? ' aria-hidden="true"' : '' ) . '><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $icons[ $item[0] ] . '</svg><span>' . esc_html( $item[1] ) . '</span></li>';
		};
		$trust_html = '<ul class="db-hp-track">';
		foreach ( $trust_items as $item ) {
			$trust_html .= $pill( $item, false );
		}
		// A second copy makes the loop seamless; screen readers skip it.
		foreach ( $trust_items as $item ) {
			$trust_html .= $pill( $item, true );
		}
		$trust_html .= '</ul>';
		$logo_url = DB_HERO_LOGO_URL ? DB_HERO_LOGO_URL : db_brand_logo_url();

		// Burger menu links (no WP nav menu is registered on this theme).
		$menu = array(
			'Browse Domains' => $browse_href,
			'Payment Terms'  => esc_url( home_url( '/payment-terms/' ) ),
			'Services'       => esc_url( home_url( '/website-design-development/' ) ),
			'News'           => esc_url( home_url( '/news/' ) ),
			'Contact'        => $offer_href,
		);
		$menu_html = '';
		foreach ( $menu as $label => $href ) {
			$menu_html .= '<a href="' . $href . '">' . esc_html( $label ) . '</a>';
		}

		// The site-wide mobile-nav block (db-mobilenav-block.php) provides the
		// hamburger on all pages, so the hero shows its own burger only if
		// that block isn't handling it.
		$show_burger = ! ( defined( 'DB_HERO_HIDE_BURGER' ) && DB_HERO_HIDE_BURGER );

		$html  = '<section class="db-hp-hero" aria-label="Domain Brothers">';
		// Brand bar at the top of the hero: logo left, burger right.
		$html .= '<div class="db-hp-nav">';
		$html .= '<a class="db-hp-logo" href="' . esc_url( home_url( '/' ) ) . '" aria-label="Domain Brothers home">';
		$html .= '<img src="' . esc_url( $logo_url ) . '" alt="Domain Brothers" width="200" height="54" decoding="async">';
		$html .= '</a>';
		if ( $show_burger ) {
			$html .= '<button type="button" class="db-hp-burger" aria-label="Open menu" aria-expanded="false" aria-controls="db-hp-menu">';
			$html .= '<span></span><span></span><span></span></button>';
		}
		$html .= '</div>';
		// Slide-down menu panel (only when the hero owns the burger).
		if ( $show_burger ) {
			$html .= '<nav id="db-hp-menu" class="db-hp-menu" aria-label="Primary" hidden>' . $menu_html . '</nav>';
		}
		$html .= '<div class="db-hp-inner">';
		$html .= '<p class="db-hp-eyebrow">Premium Domain Marketplace</p>';
		$html .= '<h1 class="db-hp-h1">The right domain<br>changes <span class="db-hp-mark">everything</span>.</h1>';
		$html .= '<p class="db-hp-sub">Own the domain that defines your brand. With 27+ years of combined experience, every purchase includes a step-by-step transfer and is eligible for flexible payment plans.</p>';
		// A search-first hero: one big search box, then the extensions people actually browse.
		$html .= '<form role="search" method="get" class="db-hp-search" action="' . esc_url( home_url( '/all-domains/' ) ) . '">';
		$html .= '<label class="screen-reader-text" for="db-hp-q">Search for a domain, keyword or brand</label>';
		$html .= '<input id="db-hp-q" type="search" name="q" placeholder="Search a domain or keyword" autocomplete="off" required>';
		$html .= '<button type="submit">Search</button></form>';
		$chips = '';
		if ( function_exists( 'db_domain_index' ) ) {
			$tlds = array();
			foreach ( (array) db_domain_index() as $row ) {
				$dot = strpos( (string) $row['n'], '.' ); // first dot, as the All Domains filter uses (.co.uk, not .uk; LS-18)
				if ( false !== $dot ) {
					$t          = substr( $row['n'], $dot );
					$tlds[ $t ] = ( $tlds[ $t ] ?? 0 ) + 1;
				}
			}
			arsort( $tlds );
			foreach ( array_slice( array_keys( $tlds ), 0, 6 ) as $t ) {
				$chips .= '<a href="' . esc_url( add_query_arg( 'tld', $t, home_url( '/all-domains/' ) ) ) . '">' . esc_html( $t ) . '</a>';
			}
		}
		$html .= '<div class="db-hp-ctas">' . ( '' !== $chips ? '<span class="db-hp-chips-label">Popular:</span>' . $chips : '' ) . '<a href="' . $browse_href . '" class="db-hp-btn-primary db-hp-browse-btn">Browse all premium domains</a></div>';
		$html .= (string) apply_filters( 'db_hp_hero_showcase', '' ); // Real listings under the search box (db-hero-showcase-block.php).
		$html .= '<div class="db-hp-trust db-hp-marquee" role="group" aria-label="Why buyers choose Domain Brothers"><div class="db-hp-viewport">' . $trust_html . '</div><button type="button" class="db-hp-pause" aria-pressed="false" aria-label="Pause scrolling"><span aria-hidden="true">&#10074;&#10074;</span></button></div>';
		$html .= '<script>(function(){var b=document.querySelector(".db-hp-pause");if(!b){return;}b.addEventListener("click",function(){var m=b.closest(".db-hp-marquee"),p=m.classList.toggle("is-paused");b.setAttribute("aria-pressed",p?"true":"false");b.setAttribute("aria-label",p?"Resume scrolling":"Pause scrolling");b.firstChild.innerHTML=p?"&#9654;":"&#10074;&#10074;";});})();</script>';
		$html .= '</div></section>';
		$html .= '<span id="db-below-hero" aria-hidden="true"></span>';
		return $html;
	}
}

if ( ! isset( $GLOBALS['db_hero_rendered'] ) ) {
	$GLOBALS['db_hero_rendered'] = false;
}

if ( 'the_content' === DB_HERO_USE_HOOK ) {
	add_filter( 'the_content', function ( $content ) {
		static $done = false;
		if ( $done || $GLOBALS['db_hero_rendered'] || ! is_front_page() || is_admin() || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$done = true;
		$GLOBALS['db_hero_rendered'] = true;
		return db_hp_hero_html() . $content;
	} );
} elseif ( 'buffer' === DB_HERO_USE_HOOK ) {
	// DomainFolio's custom frontpage.php calls neither the_content nor
	// wp_body_open, so the only reliable injection point is to buffer the
	// whole front-page response and splice the hero in right after the
	// opening <body> tag. Scoped to the front page only; if no <body> is
	// found the original output is returned untouched.
	add_action( 'template_redirect', function () {
		if ( is_admin() || ! is_front_page() || is_feed() || is_robots() ) {
			return;
		}
		// Built here, not inside the buffer handler.
		$sections = (string) apply_filters( 'db_hp_sections', '' );
		ob_start( function ( $html ) use ( $sections ) {
			if ( $GLOBALS['db_hero_rendered'] || false === stripos( $html, '<body' ) ) {
				return $html;
			}
			$GLOBALS['db_hero_rendered'] = true;
			if ( '' !== $sections ) {
				// Who it is for and how it works: just before the "easy steps" band.
				$html = preg_replace_callback( '/<div[^>]*class="[^"]*middle-blue-bg/i', function ( $m ) use ( $sections ) {
					return $sections . $m[0];
				}, $html, 1 );
			}
			// Callback, not '$1' . $html: any "$<digit>" in the hero (a price)
			// would be expanded as a backreference.
			// The theme's hidden "brothers of the web" block still carried an old phone number, an
			// "over 10 years" claim and a Facebook iframe; crawlers read hidden text (SE-19).
			$html = db_strip_div_by_class( $html, 'brothers-content' );
			$html = db_hp_main_wraps_content( $html );
			$html = db_hp_premium_intro( $html );
			$hero = db_hp_hero_html();
			return preg_replace_callback( '/<body[^>]*>/i', function ( $m ) use ( $hero ) {
				return $m[0] . $hero;
			}, $html, 1 );
		} );
	}, 1 );
} else {
	add_action( 'wp_body_open', function () {
		if ( ! is_front_page() || is_admin() || $GLOBALS['db_hero_rendered'] ) {
			return;
		}
		$GLOBALS['db_hero_rendered'] = true;
		echo db_hp_hero_html();
	} );
}

if ( ! function_exists( 'db_strip_div_by_class' ) ) {
	/** Removes the first <div> carrying $class, with everything inside it (nested divs counted). Pure. */
	function db_strip_div_by_class( $html, $class ) {
		if ( ! preg_match( '/<div\b[^>]*class="[^"]*\b' . preg_quote( $class, '/' ) . '\b[^"]*"[^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE ) ) {
			return $html;
		}
		$start = $m[0][1];
		$pos   = $start + strlen( $m[0][0] );
		$depth = 1;
		while ( $depth > 0 && preg_match( '#<(/?)div\b[^>]*>#i', $html, $t, PREG_OFFSET_CAPTURE, $pos ) ) {
			$depth += '' === $t[1][0] ? 1 : -1;
			$pos    = $t[0][1] + strlen( $t[0][0] );
		}
		return $depth > 0 ? $html : substr( $html, 0, $start ) . substr( $html, $pos );
	}
}

if ( ! function_exists( 'db_hp_main_wraps_content' ) ) {
	/**
	 * DomainFolio's front page closes <main> (and #primary) straight after the first section, so the
	 * market pulse, who-it-is-for, how-it-works, welcome and why-us blocks sat outside every landmark
	 * (AX-17). Moves "</main></div>" to just before #content closes. Script and style bodies are
	 * masked while counting divs. Returns the input unchanged when the shape is not the expected one. Pure.
	 */
	/**
	 * Introduces the premium list on the home page (the theme's "Featured Top Domains"
	 * tables) and offers both ways to get a name: a new one, or a premium one for sale.
	 *
	 * @param string $html Page HTML.
	 * @return string
	 */
	function db_hp_premium_intro( $html ) {
		$open = '<main id="main" class="site-main homepage-listing">';
		if ( false === strpos( $html, $open ) ) {
			return $html;
		}
		$new = function_exists( 'db_dr_url' ) ? db_dr_url() : home_url( '/register-a-domain/' );
		$intro = '<section class="db-prem" aria-labelledby="db-prem-h">'
			. '<style>.db-prem{max-width:1200px;margin:0 auto;padding:clamp(28px,4vw,44px) 16px 8px}.db-prem-in{display:flex;flex-wrap:wrap;gap:20px;align-items:flex-end;justify-content:space-between}'
			. '.db-prem-k{margin:0 0 6px;font-size:12px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:#5b3fd6}'
			. 'html body .db-prem h2{margin:0 0 10px;font-size:clamp(26px,3.4vw,36px);font-weight:800;color:#0b1f3a;line-height:1.1}'
			. '.db-prem p{margin:0;color:#374151;max-width:62ch;line-height:1.55}.db-prem-ctas{display:flex;flex-wrap:wrap;gap:10px}'
			. 'html body .db-prem a.db-prem-b,html body .db-prem a.db-prem-g{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:0 20px;border-radius:10px;font-weight:700;text-decoration:none!important}'
			. 'html body .db-prem a.db-prem-b{background:#0b1f3a;color:#fff!important}html body .db-prem a.db-prem-g{border:2px solid #0b1f3a;color:#0b1f3a!important}'
			. '.db-prem-note{margin-top:14px;font-size:15px}@media(max-width:560px){.db-prem-ctas{width:100%}.db-prem-ctas a{flex:1 1 100%}}</style>'
			. '<div class="db-prem-in"><div><p class="db-prem-k">Premium domains</p><h2 id="db-prem-h">Premium domains for sale</h2>'
			. '<p>Established names we sell at a fixed price, on a payment plan, or by offer. Each one is checked and transferred to your account after payment.</p></div>'
			. '<div class="db-prem-ctas"><a class="db-prem-b" href="' . esc_url( home_url( '/all-domains/' ) ) . '">Browse premium domains</a>'
			. '<a class="db-prem-g" href="' . esc_url( $new ) . '">Search new domains</a></div></div>'
			. '<p class="db-prem-note">Standard names are new domains you register at the price shown before you buy. The list below shows premium names.</p></section>';
		return str_replace( $open, $intro . $open, $html );
	}

	function db_hp_main_wraps_content( $html ) {
		if ( ! preg_match( '/<div\b[^>]*\bid="content"[^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE ) ) {
			return $html;
		}
		$mask = preg_replace_callback( '#<(script|style)\b[^>]*>.*?</\1>#is', function ( $x ) { return str_repeat( ' ', strlen( $x[0] ) ); }, $html );
		$mask = preg_replace_callback( '#<!--.*?-->#s', function ( $x ) { return str_repeat( ' ', strlen( $x[0] ) ); }, $mask );
		$pos   = $m[0][1] + strlen( $m[0][0] );
		$depth = 1;
		$end   = -1;
		while ( preg_match( '#<(/?)div\b[^>]*>#i', $mask, $t, PREG_OFFSET_CAPTURE, $pos ) ) {
			$depth += '' === $t[1][0] ? 1 : -1;
			if ( 0 === $depth ) {
				$end = $t[0][1];
				break;
			}
			$pos = $t[0][1] + strlen( $t[0][0] );
		}
		if ( $end < 0 || ! preg_match( '#</main>\s*</div>#i', $mask, $c, PREG_OFFSET_CAPTURE, $m[0][1] ) || $c[0][1] > $end ) {
			return $html;
		}
		$at  = $c[0][1];
		$len = strlen( $c[0][0] );
		if ( '' === trim( substr( $mask, $at + $len, $end - $at - $len ) ) ) {
			return $html;
		}
		return substr( $html, 0, $at ) . substr( $html, $at + $len, $end - $at - $len ) . substr( $html, $at, $len ) . substr( $html, $end );
	}
}

if ( ! function_exists( 'db_hp_css' ) ) {
	function db_hp_css() : string {
		ob_start();
		?>
	body {
		font-family: -apple-system, BlinkMacSystemFont, 'SF Pro Text', 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
		-webkit-font-smoothing: antialiased;
		-moz-osx-font-smoothing: grayscale;
		text-rendering: optimizeLegibility;
	}
	h1, h2, h3, h4 { letter-spacing: -0.02em; }
	:focus-visible { outline: 2px solid #2563eb; outline-offset: 3px; border-radius: 4px; }
	.wp-block-button__link,
	.btn, .button:not(.db-plan-cta):not(.db-hp-btn-primary):not(.db-hp-btn-ghost),
	input[type="submit"], button[type="submit"] {
		border-radius: 12px !important;
		transition: transform 0.18s ease, box-shadow 0.18s ease !important;
	}
	.wp-block-button__link:hover, .btn:hover,
	input[type="submit"]:hover, button[type="submit"]:hover {
		transform: translateY(-1px);
		box-shadow: 0 1px 2px rgba(8,23,58,.10), 0 8px 24px rgba(8,23,58,.16);
	}
	.db-hp-hero {
		position: relative; width: 100vw; left: 50%; right: 50%;
		margin-left: -50vw; margin-right: -50vw; margin-top: 0; margin-bottom: 0;
		background: linear-gradient(150deg, #0a1628 0%, #08173a 42%, #132b52 100%);
		overflow: hidden;
		padding: 0 24px clamp(64px, 10vw, 124px);
		color: #f5f7fb; box-sizing: border-box;
	}
	.db-hp-nav {
		position: relative; z-index: 3; max-width: 1140px; margin: 0 auto;
		display: flex; align-items: center; justify-content: space-between;
		padding: 20px 0 clamp(40px, 8vw, 92px);
	}
	.db-hp-logo { display: inline-flex; align-items: center; text-decoration: none; }
	.db-hp-logo img {
		height: clamp(40px, 8vw, 52px); width: auto; max-width: 220px;
		display: block;
	}
	/* Burger */
	.db-hp-burger {
		display: inline-flex; flex-direction: column; justify-content: center; gap: 5px;
		width: 46px; height: 46px; padding: 0 11px; cursor: pointer;
		background: rgba(255,255,255,0.06); border: 1px solid rgba(157,199,251,0.28);
		border-radius: 12px; transition: background 0.18s ease, border-color 0.18s ease;
	}
	.db-hp-burger:hover { background: rgba(79,156,249,0.14); border-color: rgba(157,199,251,0.5); }
	.db-hp-burger span {
		display: block; height: 2px; width: 100%; background: #f5f7fb; border-radius: 2px;
		transition: transform 0.22s ease, opacity 0.22s ease;
	}
	.db-hp-burger[aria-expanded="true"] span:nth-child(1) { transform: translateY(7px) rotate(45deg); }
	.db-hp-burger[aria-expanded="true"] span:nth-child(2) { opacity: 0; }
	.db-hp-burger[aria-expanded="true"] span:nth-child(3) { transform: translateY(-7px) rotate(-45deg); }
	/* Slide-down menu */
	.db-hp-menu {
		position: relative; z-index: 3; max-width: 1140px; margin: -28px auto 0;
		display: flex; flex-direction: column; gap: 2px;
		background: rgba(8,23,58,0.72); border: 1px solid rgba(157,199,251,0.2);
		border-radius: 14px; padding: 10px; overflow: hidden;
		backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px);
	}
	.db-hp-menu[hidden] { display: none; }
	.db-hp-menu a {
		color: #e9f0fb !important; text-decoration: none; font-size: 16px; font-weight: 600;
		padding: 13px 16px; border-radius: 9px; transition: background 0.16s ease, color 0.16s ease;
	}
	.db-hp-menu a:hover { background: rgba(79,156,249,0.16); color: #ffffff !important; }
	.db-hp-sell {
		margin: 26px 0 0; font-size: 13.5px;
		animation: db-fade-up 0.6s 0.5s ease both;
	}
	.db-hp-sell a {
		color: rgba(245,247,251,0.60) !important; text-decoration: none;
		border-bottom: 1px solid rgba(245,247,251,0.22); padding-bottom: 1px;
		transition: color 0.18s ease, border-color 0.18s ease;
	}
	.db-hp-sell a:hover { color: rgba(245,247,251,0.92) !important; border-color: rgba(245,247,251,0.5); }
	.db-hp-hero::before {
		content: ''; position: absolute; top: -14%; left: 50%;
		width: 92vw; height: 92vw; max-width: 1040px; max-height: 1040px;
		transform: translateX(-50%);
		background:
			radial-gradient(ellipse at 50% 38%, rgba(79,156,249,0.26) 0%, rgba(37,99,235,0.12) 42%, transparent 70%);
		filter: blur(2px);
		pointer-events: none;
	}
	.db-hp-hero::after {
		content: ''; position: absolute; inset: 0;
		background-image: radial-gradient(rgba(255,255,255,.05) 1px, transparent 1px);
		background-size: 32px 32px;
		-webkit-mask-image: radial-gradient(ellipse at 50% 30%, #000 30%, transparent 78%);
		mask-image: radial-gradient(ellipse at 50% 30%, #000 30%, transparent 78%);
		pointer-events: none;
	}
	.db-hp-inner { position: relative; z-index: 1; max-width: 860px; margin: 0 auto; text-align: center; }
	.db-hp-eyebrow {
		display: inline-block; font-size: 11px; font-weight: 700; letter-spacing: 0.16em;
		text-transform: uppercase; color: #9dc7fb !important; margin: 0 0 28px; padding: 7px 18px;
		border: 1px solid rgba(79,156,249,0.38); border-radius: 999px;
		background: rgba(79,156,249,0.08);
		animation: db-fade-up 0.6s ease both;
	}
	.db-hp-h1 {
		font-size: clamp(40px, 7vw, 80px); font-weight: 700; line-height: 1.04;
		letter-spacing: -0.04em; color: #f5f7fb !important; margin: 0 0 24px;
		text-wrap: balance;
		/* Slides in without fading: an element that starts at opacity 0 is not "painted" for LCP until
		   it shows, which put home's LCP at 1.6-1.9 s although the page drew at 0.5 s. */
		animation: db-rise 0.7s cubic-bezier(.2,.7,.2,1) both;
	}
	.db-hp-sub {
		font-size: clamp(16px, 2vw, 20px); line-height: 1.65; color: rgba(245,247,251,0.86) !important;
		max-width: 660px; margin: 0 auto 44px; font-weight: 400;
		animation: db-fade-up 0.6s 0.20s ease both;
	}
	.db-hp-ctas {
		display: flex; flex-wrap: wrap; gap: 14px; justify-content: center;
		margin-bottom: 56px; animation: db-fade-up 0.6s 0.30s ease both;
	}
	.db-hp-btn-primary {
		display: inline-block; padding: 16px 36px; background: #f5f7fb; color: #0a1628 !important;
		font-size: 16px; font-weight: 600; text-decoration: none !important; border-radius: 999px;
		box-shadow: 0 1px 2px rgba(0,0,0,.18), 0 8px 24px rgba(0,0,0,.24);
		transition: background 0.18s ease, transform 0.18s ease, box-shadow 0.18s ease;
	}
	.db-hp-btn-primary:hover { background: #ffffff; color: #0a1628 !important; transform: translateY(-2px); box-shadow: 0 2px 4px rgba(0,0,0,.20), 0 14px 36px rgba(0,0,0,.34); }
	.db-hp-btn-ghost {
		display: inline-block; padding: 16px 36px; background: transparent; color: #f5f7fb !important;
		font-size: 16px; font-weight: 600; text-decoration: none !important;
		border: 1.5px solid rgba(157,199,251,0.45); border-radius: 999px;
		transition: border-color 0.18s ease, background 0.18s ease, transform 0.18s ease;
	}
	.db-hp-btn-ghost:hover { border-color: rgba(157,199,251,0.90); background: rgba(79,156,249,.12); color: #ffffff !important; transform: translateY(-2px); }
	.db-hp-trust {
		display: flex; flex-wrap: wrap; align-items: center; justify-content: center;
		font-size: 13px; font-weight: 500; color: rgba(245,247,251,0.72) !important; letter-spacing: 0.025em;
		animation: db-fade-up 0.6s 0.42s ease both;
	}
	.db-hp-titem { padding: 4px 14px; white-space: nowrap; }
	.db-hp-tdot { display: inline-block; width: 3px; height: 3px; border-radius: 50%; background: rgba(79,156,249,0.55); vertical-align: middle; }
	@keyframes db-fade-up { from { opacity: 0; transform: translateY(22px); } to { opacity: 1; transform: translateY(0); } }
	@keyframes db-rise { from { transform: translateY(18px); } to { transform: translateY(0); } }
	@media (prefers-reduced-motion: reduce) {
		.db-hp-eyebrow, .db-hp-h1, .db-hp-sub, .db-hp-ctas, .db-hp-trust, .db-hp-sell { animation: none; }
		.db-hp-btn-primary:hover, .db-hp-btn-ghost:hover { transform: none; }
	}
	@media (max-width: 580px) {
		.db-hp-ctas { flex-direction: column; align-items: center; gap: 12px; margin-bottom: 44px; }
		.db-hp-btn-primary, .db-hp-btn-ghost { width: 100%; max-width: 340px; text-align: center; }
		.db-hp-tdot { display: none; }
		.db-hp-trust { display: grid; grid-template-columns: repeat(2, auto); justify-content: center; column-gap: 8px; row-gap: 6px; }
		.db-hp-titem { padding: 2px 6px; font-size: 12px; }
	}
		<?php
		return (string) ob_get_clean();
	}
}

add_action( 'wp_enqueue_scripts', function () {
	// Hero CSS only exists to style front-page markup — shipping it on
	// every other page was dead weight on 95%+ of views.
	if ( ! is_front_page() ) {
		return;
	}
	if ( ! db_external_style( 'hero', db_hp_css() ) ) {
		add_action( 'wp_head', function () {
			echo '<style id="db-hp-styles">' . db_hp_css() . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}, 5 );
	}
} );

add_action( 'wp_footer', function () {
	if ( ! is_front_page() ) { return; }
	?>
	<script>
	(function(){
		var btn = document.querySelector('.db-hp-browse-btn');
		if(!btn || btn.getAttribute('href') !== '#db-below-hero') return;
		btn.addEventListener('click', function(e){
			e.preventDefault();
			var t = document.getElementById('db-below-hero');
			if(!t) return;
			window.scrollTo({ top: t.getBoundingClientRect().top + window.pageYOffset - 20, behavior: 'smooth' });
		});
	})();
	</script>
	<?php
}, 99 );


/* ============================================================
   BLOCK 5 — DB payment-plan term selection (v3)
   ============================================================ */

if ( ! defined( 'DB_PLAN_PAGE_SLUG' ) )        define( 'DB_PLAN_PAGE_SLUG',        'payment-plan-setup' );
if ( ! defined( 'DB_PLAN_CURRENCY' ) )         define( 'DB_PLAN_CURRENCY',         '$' );
if ( ! defined( 'DB_PLAN_HIDE_THEME_WIDGET' ) ) define( 'DB_PLAN_HIDE_THEME_WIDGET', false );

if ( ! function_exists( 'db_plan_terms' ) ) {
	function db_plan_terms() {
		return array( 3, 6, 9, 12 );
	}
}

if ( ! function_exists( 'db_plan_rate_legacy' ) ) {
	/**
	 * The schedule in force before 2026-11-20: 3 and 6 months interest-free, 9 months 5%, 12 months 10%.
	 * A plan record without a stored rate_pct was started under it, so it keeps these rates.
	 */
	function db_plan_rate_legacy( $months ) {
		$rates = array( 3 => 0, 6 => 0, 9 => 5, 12 => 10 );
		return isset( $rates[ (int) $months ] ) ? (float) $rates[ (int) $months ] : 0.0;
	}
}

if ( ! function_exists( 'db_plan_rate' ) ) {
	/**
	 * Interest rate (percent) a NEW plan pays for its term: 3 months interest-free, 6 months 5%,
	 * 9 months 8%, 12 months 10%. Single source of truth for the plan chooser (JS), the first
	 * Stripe charge (PHP) and every piece of copy that quotes a rate. A plan keeps the rate it
	 * started with (see db_plan_rate_of()), so changing this never reprices a plan in progress.
	 */
	function db_plan_rate( $months ) {
		$rates = array( 3 => 0, 6 => 5, 9 => 8, 12 => 10 );
		return isset( $rates[ (int) $months ] ) ? (float) $rates[ (int) $months ] : 0.0;
	}
}

if ( ! function_exists( 'db_plan_add_months' ) ) {
	/**
	 * The date $n months after $ts, in the site's time zone, keeping the time of day. A day the
	 * month does not have becomes the month's last day (Jan 31 + 1 = Feb 28/29), as in the plan
	 * chooser's script. One rule for the chooser, the checkout, emails and the charges (batch 2).
	 */
	function db_plan_add_months( $ts, $n ) {
		$tz = function_exists( 'wp_timezone' ) ? wp_timezone() : new DateTimeZone( 'UTC' );
		$d  = ( new DateTimeImmutable( '@' . (int) $ts ) )->setTimezone( $tz );
		$y  = (int) $d->format( 'Y' );
		$m  = (int) $d->format( 'n' ) + (int) $n;
		$y += intdiv( $m - 1, 12 );
		$m  = ( ( $m - 1 ) % 12 ) + 1;
		$last = (int) ( new DateTimeImmutable( sprintf( '%04d-%02d-01', $y, $m ), $tz ) )->format( 't' );
		$day  = min( (int) $d->format( 'j' ), $last );
		return ( new DateTimeImmutable( sprintf( '%04d-%02d-%02d %s', $y, $m, $day, $d->format( 'H:i:s' ) ), $tz ) )->getTimestamp();
	}
}

if ( ! function_exists( 'db_plan_is_due' ) ) {
	/** True once the due date has arrived in the site's time zone (charged on the date shown, not a day late). */
	function db_plan_is_due( $due_ts, $now ) {
		if ( (int) $due_ts <= 0 ) {
			return false;
		}
		$f = function_exists( 'wp_date' ) ? 'wp_date' : 'gmdate';
		return $f( 'Y-m-d', (int) $due_ts ) <= $f( 'Y-m-d', (int) $now );
	}
}

if ( ! function_exists( 'db_plan_rate_of' ) ) {
	/** The rate a stored plan was started with: its rate_pct, or the legacy schedule for plans that predate it. */
	function db_plan_rate_of( array $plan ) {
		if ( isset( $plan['rate_pct'] ) && is_numeric( $plan['rate_pct'] ) ) {
			return (float) $plan['rate_pct'];
		}
		return db_plan_rate_legacy( (int) ( $plan['total_months'] ?? 0 ) );
	}
}

if ( ! function_exists( 'db_plan_total_cents' ) ) {
	/** Total owed in cents for a plan: listing price plus interest. $rate defaults to a new plan's rate for the term. */
	function db_plan_total_cents( $price_usd, $months, $rate = null ) {
		$rate = null === $rate ? db_plan_rate( $months ) : (float) $rate;
		return (int) round( (float) $price_usd * ( 100 + $rate ) );
	}
}

if ( ! function_exists( 'db_is_plan_page' ) ) {
	function db_is_plan_page() {
		return is_page( DB_PLAN_PAGE_SLUG );
	}
}

if ( ! function_exists( 'db_plan_b64' ) ) {
	function db_plan_b64( $key ) {
		if ( empty( $_GET[ $key ] ) ) { return ''; }
		$raw = base64_decode( wp_unslash( $_GET[ $key ] ), true );
		return ( false === $raw ) ? '' : $raw;
	}
}

if ( ! function_exists( 'db_usd' ) ) {
	/**
	 * A USD amount as shown to buyers: "$1,500" for whole dollars, "$1,500.75" when there are cents.
	 * One formatter for listings, the plan chooser, checkout and confirmation (QA report DB-17).
	 */
	function db_usd( $amount ) {
		$a = round( (float) $amount, 2 );
		return '$' . number_format( $a, floor( $a ) == $a ? 0 : 2 );
	}
}

if ( ! function_exists( 'db_domain_display' ) ) {
	/**
	 * A domain name as shown to visitors: the name keeps its stored casing (OttawaBroker, fatality)
	 * and the extension is lower case (.ky, not .Ky), so a card reads the same filtered or not
	 * (LS-16). Pure.
	 */
	function db_domain_display( $title ) {
		$title = trim( wp_strip_all_tags( (string) $title ) );
		$dot   = strpos( $title, '.' );
		if ( false === $dot || preg_match( '/\s/', $title ) ) {
			return $title;
		}
		$label = substr( $title, 0, $dot );
		return $label . strtolower( substr( $title, $dot ) );
	}
}
// Domain listing titles use the same display form everywhere the theme prints them (LS-16).
add_filter( 'the_title', function ( $title, $id = 0 ) {
	if ( $id && ! is_admin() && 'domain' === get_post_type( $id ) ) {
		return db_domain_display( $title );
	}
	return $title;
}, 10, 2 );

if ( ! function_exists( 'db_strip_webfont_css' ) ) {
	/**
	 * Page content built with its own <style> loaded Figtree from Google Fonts (About, FAQs, Our
	 * Team, Contact). The site uses one system font stack: the @import is removed and the family
	 * dropped from font stacks, so the browser falls through to the system face. Pure.
	 */
	function db_strip_webfont_css( $html ) {
		if ( false === strpos( (string) $html, 'Figtree' ) ) {
			return $html;
		}
		$html = preg_replace( '#@import\s+url\(\s*[\'"]?https://fonts\.googleapis\.com/[^)]*\)\s*;?#i', '', (string) $html );
		return preg_replace( '#([\'"])Figtree\1\s*,\s*#', '', $html );
	}
}
add_filter( 'the_content', 'db_strip_webfont_css', 99 );

if ( ! function_exists( 'db_newtab_hint' ) ) {
	/**
	 * Adds a hidden " (opens in a new tab)" to every link with target="_blank" that does not
	 * already say so, so screen-reader users are warned before a new tab opens (AX-22). Pure.
	 */
	function db_newtab_hint( $html ) {
		if ( false === stripos( (string) $html, '_blank' ) ) {
			return $html;
		}
		return preg_replace_callback( '#(<a\b[^>]*\btarget=["\']_blank["\'][^>]*>)(.*?)(</a>)#is', static function ( $m ) {
			if ( false !== stripos( $m[2], 'new tab' ) || false !== stripos( $m[1], 'new tab' ) ) {
				return $m[0];
			}
			return $m[1] . $m[2] . '<span class="screen-reader-text"> (opens in a new tab)</span>' . $m[3];
		}, (string) $html );
	}
}
add_filter( 'the_content', 'db_newtab_hint', 99 );

if ( ! function_exists( 'db_plan_offered' ) ) {
	/**
	 * Whether a price can be paid monthly. The FAQ and listing cards promise plans from
	 * DB_DEAL_MIN_PLAN_AMOUNT ($600); every chooser, link and charge path uses this (CK-15).
	 */
	function db_plan_offered( $price ) {
		return (float) $price >= ( defined( 'DB_DEAL_MIN_PLAN_AMOUNT' ) ? (float) DB_DEAL_MIN_PLAN_AMOUNT : 600.0 );
	}
}

/**
 * Plan-chooser widget markup (or '' when ?d=/?p= don't carry a valid price).
 * Split out of the_content so the plan page can also render it when the
 * theme's page template never calls the_content() — see db_plan_takeover().
 */
function db_plan_widget_html() {
	$domain    = sanitize_text_field( db_plan_b64( 'd' ) );
	$price_raw = db_plan_b64( 'p' );
	$price     = 0.0;
	if ( preg_match( '/[0-9]+(?:\.[0-9]+)?/', preg_replace( '/[^0-9.]/', '', $price_raw ), $m ) ) {
		$price = (float) $m[0];
	}
	// The URL's price is client-supplied. /buy-now/ always charges the
	// listing's own domain_price (db_stripe_lookup_domain_price), so if the
	// two differ — a stale link after a price change, or an edited ?p= — the
	// chooser would advertise one monthly amount and Stripe would bill
	// another. Show the same authoritative figure the charge will use.
	// Only for real listings: otherwise ?d=/?p= put any text and any price
	// into "Choose your payment plan for …" on this domain.
	if ( function_exists( 'db_stripe_lookup_domain_price' ) ) {
		$listed = $domain ? db_stripe_lookup_domain_price( $domain ) : null;
		if ( null === $listed ) { return ''; }
		$price = $listed;
	}
	if ( $price <= 0 || ! db_plan_offered( $price ) ) { return ''; } // under the plan floor: the listing offers Buy now

	$terms = db_plan_terms();
	$cur   = DB_PLAN_CURRENCY;
	$d_b64 = isset( $_GET['d'] ) ? sanitize_text_field( wp_unslash( $_GET['d'] ) ) : '';
	$p_b64 = isset( $_GET['p'] ) ? sanitize_text_field( wp_unslash( $_GET['p'] ) ) : '';

	$pa_bar = '';
	$proof  = '';
	if ( function_exists( 'db_pa_html' ) ) {
		$dp_post = get_page_by_title( $domain, OBJECT, 'domain' );
		$dp_url  = $dp_post ? get_permalink( $dp_post ) : home_url( '/' );
		$pa_bar  = db_pa_html( array( 'back_url' => $dp_url, 'back_label' => 'Back to ' . $domain, 'share_url' => $dp_url, 'share_title' => $domain . ' is for sale at Domain Brothers' ) );
		if ( function_exists( 'db_proof_html' ) ) {
			$proof = db_proof_html( $dp_post ? $dp_post->ID : 0, $domain );
		}
	}

	ob_start();
	echo '<div class="db-plan-bar">' . $pa_bar . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	?>
	<div class="db-plan" id="db-plan"
		data-price="<?php echo esc_attr( $price ); ?>"
		data-terms="<?php echo esc_attr( implode( ',', $terms ) ); ?>"
		data-domain="<?php echo esc_attr( $domain ); ?>"
		data-d="<?php echo esc_attr( $d_b64 ); ?>"
		data-p="<?php echo esc_attr( $p_b64 ); ?>"
		data-cur="<?php echo esc_attr( $cur ); ?>"
		data-rates="<?php echo esc_attr( wp_json_encode( array_combine( array_map( 'strval', $terms ), array_map( 'db_plan_rate', $terms ) ) ) ); ?>"
		data-today="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>"
		data-buynow="<?php echo esc_attr( home_url( '/buy-now/' ) ); ?>">

		<div class="db-plan-head">
			<h1 class="db-plan-h1">Choose your payment plan<?php echo $domain ? ' for <span class="db-plan-domain">' . esc_html( $domain ) . '</span>' : ''; ?></h1>
			<p class="db-plan-total">Domain price: <strong><?php echo esc_html( '$' === $cur ? db_usd( $price ) : $cur . number_format( $price, 2 ) ); ?></strong> &middot; <span class="db-plan-zero" id="db-plan-rate-badge">0% interest</span></p>
		</div>
		<?php echo $proof ? '<div class="db-plan-proof">' . $proof . '</div>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<div class="db-plan-terms" role="group" aria-label="Payment terms"></div><?php // toggle buttons, not half-built tabs (AX-11) ?>
		<div class="db-plan-summary">
			<div class="db-plan-monthly">
				<span class="db-plan-monthly-label">Monthly payment</span>
				<span class="db-plan-monthly-amount" id="db-plan-monthly">&mdash;</span>
				<span class="db-plan-monthly-sub" id="db-plan-monthly-sub"></span>
			</div>
			<a href="#" class="db-plan-cta" id="db-plan-cta">Continue to secure checkout &rarr;</a>
		</div>
		<div class="db-plan-schedule-wrap">
			<h3>Payment schedule</h3>
			<table class="db-plan-schedule">
				<thead><tr><th>#</th><th>Date</th><th>Amount</th></tr></thead>
				<tbody id="db-plan-schedule-body"></tbody>
			</table>
		</div>
		<div class="db-plan-notes">
			<p class="db-plan-terms" style="background:#fff8e6;border:1px solid #f0d58a;border-radius:10px;padding:12px 14px;"><?php echo wp_kses( db_plan_terms_html(), array( 'strong' => array(), 'em' => array() ) ); ?></p>
			<p><strong>When do I get the domain?</strong> Ownership transfers to you once the <em>final</em> payment clears. Until then the domain stays with Domain Brothers on your behalf.</p>
			<p><strong>Can I use it in the meantime?</strong> Yes &mdash; during the plan we can point the domain to your hosting (A record / IP) and email (MX records) so you can start using it right away, while ownership transfers at the end.</p>
		</div>
	</div>
	<style>
		.db-plan{max-width:760px;margin:32px auto;padding:0 4px;font-family:inherit;color:#1a1a1a;}
		.db-plan-head h1,.db-plan-head h2{font-size:clamp(20px,4vw,28px);line-height:1.25;margin:0 0 8px;font-weight:700;}
		.db-plan-domain{background:linear-gradient(90deg,#0b7a4b,#1d5fb8);-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;color:#0b6b36;}.db-plan-bar{max-width:760px;margin:24px auto 0;padding:0 4px}.db-plan-bar .db-pa{margin-bottom:0}.db-plan-proof{margin:0 0 18px;padding:14px 16px;background:#f3f8f5;border:1px solid #dbe8e0;border-radius:14px}
		.db-plan-total{font-size:15px;color:#444;margin:0 0 20px;}
		.db-plan-zero{display:inline-block;background:#e7f6ec;color:#137a3e;font-weight:600;padding:2px 10px;border-radius:999px;font-size:13px;}
		.db-plan-terms{display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:12px;margin:0 0 24px;}
		.db-plan-term{cursor:pointer;border:1.5px solid #e2e2e2;border-radius:12px;padding:16px 12px;text-align:center;background:#fff;transition:border-color .15s,box-shadow .15s;}
		.db-plan-term:hover{border-color:#9cc6f0;}
		.db-plan-term.is-active{border-color:#0a6ed1;box-shadow:0 0 0 3px rgba(10,110,209,.12);}
		.db-plan-term .t-months{display:block;font-size:18px;font-weight:700;}
		.db-plan-term .t-per{display:block;font-size:13px;color:#666;margin-top:4px;}
		.db-plan-summary{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:16px;background:#f7f9fc;border:1px solid #e6ecf5;border-radius:14px;padding:20px 22px;margin:0 0 28px;}
		.db-plan-monthly{display:flex;flex-direction:column;}
		.db-plan-monthly-label{font-size:13px;color:#666;text-transform:uppercase;letter-spacing:.04em;}
		.db-plan-monthly-amount{font-size:clamp(26px,6vw,34px);font-weight:800;line-height:1.1;}
		.db-plan-monthly-sub{font-size:13px;color:#666;margin-top:2px;}
		.db-plan-cta{display:inline-block;background:#0a6ed1;color:#fff;font-weight:600;text-decoration:none;padding:14px 22px;border-radius:10px;white-space:nowrap;transition:background .15s;}
		.db-plan-cta:hover{background:#085bb0;color:#fff !important;}
		/* Theme link/p rules were winning: blue-on-blue 10px CTA text, and the
		   terms <p> inheriting display:grid (each phrase became a column). */
		.db-plan-cta{color:#fff !important;font-size:16px !important;line-height:1.2;}
		.db-plan .db-plan-terms{display:block !important;}
		.db-plan{width:100%;box-sizing:border-box;}
		.db-plan-term .t-per{font-size:13px !important;}
		.db-plan-schedule-wrap h3{font-size:17px;margin:0 0 10px;}
		.db-plan-schedule{width:100%;border-collapse:collapse;font-size:14px;}
		.db-plan-schedule th,.db-plan-schedule td{text-align:left;padding:10px 12px;border-bottom:1px solid #eee;}
		.db-plan-schedule th{font-size:12px;text-transform:uppercase;letter-spacing:.04em;color:#888;}
		.db-plan-schedule td:last-child,.db-plan-schedule th:last-child{text-align:right;}
		.db-plan-notes{margin-top:24px;font-size:14px;color:#444;line-height:1.55;}
		.db-plan-notes p{margin:0 0 10px;}
		@media(max-width:560px){.db-plan-summary{flex-direction:column;align-items:stretch;}.db-plan-cta{text-align:center;}}
	</style>
	<script>
	(function(){
		var root = document.getElementById('db-plan');
		if(!root) return;
		var price  = parseFloat(root.getAttribute('data-price')) || 0;
		var terms  = (root.getAttribute('data-terms')||'').split(',').map(function(n){return parseInt(n,10);}).filter(Boolean);
		var cur    = root.getAttribute('data-cur') || '$';
		var d      = root.getAttribute('data-d') || '';
		var p      = root.getAttribute('data-p') || '';
		var buynow = root.getAttribute('data-buynow') || '/buy-now/';
		var active = terms[0];
		function money(n){ return cur+n.toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2}); }
		var rates = {};
		try { rates = JSON.parse(root.getAttribute('data-rates')||'{}'); } catch(e) {}
		function rateOf(m){ return parseFloat(rates[m])||0; }
		/* Cents, mirroring db_plan_total_cents()/db_stripe_installment_cents() in PHP exactly:
		   total = price + term interest; every payment is round(total/months), the last absorbs the remainder. */
		function installments(total,months){
			var totalC=Math.round(total*(100+rateOf(months))),monthlyC=Math.round(totalC/months),arr=[];
			for(var i=0;i<months;i++){ arr.push((i===months-1?totalC-monthlyC*(months-1):monthlyC)/100); }
			return arr;
		}
		function addMonths(date,m){
			var dt=new Date(date.getFullYear(),date.getMonth()+m,1);
			var last=new Date(dt.getFullYear(),dt.getMonth()+1,0).getDate();
			dt.setDate(Math.min(date.getDate(),last));
			return dt;
		}
		function fmtDate(dt){ return dt.toLocaleDateString(undefined,{year:'numeric',month:'short',day:'numeric'}); }
		function renderTerms(){
			var wrap=root.querySelector('.db-plan-terms');
			wrap.innerHTML='';
			terms.forEach(function(m){
				var per=installments(price,m)[0];
				var b=document.createElement('button');
				b.type='button';
				b.className='db-plan-term'+(m===active?' is-active':'');
				b.setAttribute('aria-pressed',m===active?'true':'false');
				b.innerHTML='<span class="t-months">'+m+' months</span><span class="t-per">'+money(per)+'/mo</span><span class="t-per">'+(rateOf(m)?rateOf(m)+'% interest':'0% interest')+'</span>';
				b.setAttribute('data-m',m);
				// Update the existing buttons instead of rebuilding them, so keyboard focus stays on
				// the chosen term (QA report DB-18); arrow keys move between terms.
				b.addEventListener('click',function(){active=m;markTerms();renderSummary();});
				b.addEventListener('keydown',function(e){
					var k=e.key,all=[].slice.call(wrap.querySelectorAll('.db-plan-term')),i=all.indexOf(b),j=-1;
					if(k==='ArrowRight'||k==='ArrowDown'){j=(i+1)%all.length;}else if(k==='ArrowLeft'||k==='ArrowUp'){j=(i-1+all.length)%all.length;}else if(k==='Home'){j=0;}else if(k==='End'){j=all.length-1;}
					if(j>-1){e.preventDefault();all[j].focus();}
				});
				wrap.appendChild(b);
			});
		}
		function markTerms(){
			[].forEach.call(root.querySelectorAll('.db-plan-term'),function(b){
				var on=+b.getAttribute('data-m')===active;
				b.classList.toggle('is-active',on);
				b.setAttribute('aria-pressed',on?'true':'false');
			});
		}
		function renderSummary(){
			var arr=installments(price,active);
			document.getElementById('db-plan-monthly').textContent=money(arr[0]);
			var rt=rateOf(active),tot=arr.reduce(function(a,b){return a+b;},0);
			document.getElementById('db-plan-monthly-sub').textContent=active+' payments, '+(rt?rt+'% interest \u00b7 total '+money(tot):'0% interest');
			var badge=document.getElementById('db-plan-rate-badge');
			if(badge){ badge.textContent=rt?rt+'% interest':'0% interest'; }
			var body=document.getElementById('db-plan-schedule-body');
			body.innerHTML='';
			/* The site's date, the same one checkout uses (CO-5): never the visitor's clock. */
			var tp=(root.getAttribute('data-today')||'').split('-'),today=tp.length===3?new Date(+tp[0],+tp[1]-1,+tp[2]):new Date();
			arr.forEach(function(amt,i){
				var tr=document.createElement('tr');
				var dt=i===0?today:addMonths(today,i);
				tr.innerHTML='<td>'+(i+1)+'</td><td>'+fmtDate(dt)+(i===0?' (today)':'')+'</td><td>'+money(amt)+'</td>';
				body.appendChild(tr);
			});
			var cta=document.getElementById('db-plan-cta');
			/* 'months', not 'm' — m is a reserved WP query var (date archive)
			   and makes the buy-now page 404. */
			var url=buynow+'?t=plan&months='+encodeURIComponent(active);
			if(d) url+='&d='+encodeURIComponent(d);
			if(p) url+='&p='+encodeURIComponent(p);
			cta.setAttribute('href',url);
		}
		renderTerms();
		renderSummary();
	})();
	</script>
	<?php
	return ob_get_clean();
}

add_filter( 'the_content', function ( $content ) {
	static $done = false;
	if ( $done || is_admin() || ! in_the_loop() || ! is_main_query() || ! db_is_plan_page() ) {
		return $content;
	}
	$widget = db_plan_widget_html();
	if ( '' === $widget ) { return $content; }
	$done = true;
	return $content . $widget;
} );

/**
 * Live finding: the theme's payment-plan-setup template never calls
 * the_content(), so the widget above never rendered. Visitors got the
 * theme's legacy order-summary instead ("Monthly: ( Payments)", "$ per
 * month for Months" with empty values, 5%/10% interest rows that contradict
 * the site's 0%-interest promise) whose form posts to the legacy /checkout/
 * (raw card fields, broken PayPal shortcode) — never reaching the Stripe
 * /buy-now/ flow. With a valid ?d=&p= pair, swap the page's <main> body for
 * the plan widget, whose CTA goes to /buy-now/?t=plan&months=N.
 */
function db_plan_takeover( $html ) {
	// The widget is built BEFORE this callback runs (see template_redirect
	// below): db_plan_widget_html() uses ob_start(), which is a fatal inside
	// an output-buffer handler and would blank the whole page.
	$widget = isset( $GLOBALS['db_plan_widget_prebuilt'] ) ? (string) $GLOBALS['db_plan_widget_prebuilt'] : '';
	if ( ! is_string( $html ) ) { return $html; }
	// The theme template hard-codes a phone-input library that is not in the theme (two 404s on
	// every plan page) and that this page does not use (QA report DB-03, CK-21).
	$html = preg_replace( '#<link[^>]+intlTelInput\.css[^>]*>\s*|<script[^>]+intlTelInput\.js[^>]*>\s*</script>\s*#i', '', $html );
	if ( '' === $widget || false !== strpos( $html, 'id="db-plan"' ) ) { return $html; }
	$open = stripos( $html, '<main' );
	$oend = false === $open ? false : strpos( $html, '>', $open );
	$close = strripos( $html, '</main>' );
	if ( false === $oend || false === $close || $close < $oend ) { return $html; }
	return substr( $html, 0, $oend + 1 ) . $widget . substr( $html, $close );
}

add_action( 'template_redirect', function () {
	if ( is_admin() || ! db_is_plan_page() ) { return; }
	$domain = strtolower( trim( db_plan_b64( 'd' ) ) );
	$post   = '' !== $domain ? get_page_by_title( $domain, OBJECT, 'domain' ) : null;
	$state  = ( $post && function_exists( 'db_listing_state' ) ) ? db_listing_state( $post ) : '';
	$GLOBALS['db_plan_widget_prebuilt'] = in_array( $state, array( 'sold', 'not_for_sale' ), true ) ? '' : db_plan_widget_html();
	if ( '' === $GLOBALS['db_plan_widget_prebuilt'] ) {
		// No plan for this link (offer-only, sold or unlisted name, or an edited price): send the
		// visitor to the listing instead of the theme's legacy template, which priced the plan from
		// the URL and promised terms that do not exist (bug register batch 2, CK-2).
		$to = ( $post && 'publish' === $post->post_status ) ? get_permalink( $post ) : home_url( '/all-domains/' );
		wp_safe_redirect( $to, 302 );
		exit;
	}
	ob_start( 'db_plan_takeover' );
}, 27 );

add_action( 'wp_head', function () {
	if ( DB_PLAN_HIDE_THEME_WIDGET && db_is_plan_page() ) {
		echo "<style>.theme-payment-plan,.payment-plan-default{display:none!important;}</style>\n";
	}
} );

/*
 * The theme's own page-templates/payment-plan-setup.php computes its
 * per-term price with:
 *     $DomainPrice = explode( "$", base64_decode( $_REQUEST['p'] ) );
 *     ... $DomainPrice[1] ...
 * — which only produces a second array element if the decoded price
 * string actually contains a literal "$". It never does: every link that
 * reaches this page encodes a bare number (confirmed against the live
 * request), so $DomainPrice[1] is always undefined. Two real, separate
 * breakages follow from that one undefined index, both confirmed against
 * live-fetched output rather than assumed from source alone:
 *
 *   1. The 3/6/9/12-month price table is rendered directly by PHP from
 *      $DomainPrice[1] and always shows $0.00 for every term, and $0.00
 *      (5%) / $0.00 (10%) for the 9- and 12-month interest columns,
 *      regardless of the real price.
 *   2. Both inline <script> blocks that are supposed to compute and
 *      display the monthly amount echo $DomainPrice[1] bare into a JS
 *      statement — "var price = <?php echo $DomainPrice[1]; ?>;" — which
 *      with nothing there renders as the literal, invalid
 *      "var price = ;". That's a JavaScript syntax error, and it silently
 *      kills every other line in that same <script> tag: not just the
 *      displayed "Monthly: ( Payments)Now" text, but the term-selector
 *      clicks, the pay-in-full/pay-monthly toggle, and the final
 *      "Buy Domain With The Payment Plan" submit button all stop working
 *      too. Confirmed with a real browser (jQuery loaded fine; the fields
 *      stayed empty because of the syntax error, not a missing library).
 *
 * NOT fixed by rewriting $_REQUEST['p'] before the template runs: that
 * same value is forwarded as-is into the checkout URL a step later
 * (?p=... on /buy-now/), and db-stripe-block.php's own parser does
 * (float) $price_raw — which requires the bare-number format and would
 * itself return 0.0 if a "$" were prepended here. The two pages disagree
 * about the format, so the input can't be "fixed" for one without
 * breaking the other; this rewrites the rendered OUTPUT of this one
 * template instead, using the same bare-number parse buy-now already
 * relies on (db_plan_b64() above), leaving the shared input alone.
 */
add_action( 'template_redirect', function () {
	if ( is_admin() || ! db_is_plan_page() ) {
		return;
	}
	ob_start( function ( $html ) {
		if ( false === strpos( $html, 'var price = ;' ) && false === strpos( $html, 'termList3' ) ) {
			return $html;
		}
		$price_raw = db_plan_b64( 'p' );
		$price     = 0.0;
		if ( preg_match( '/[0-9]+(?:\.[0-9]+)?/', preg_replace( '/[^0-9.]/', '', $price_raw ), $m ) ) {
			$price = (float) $m[0];
		}
		if ( $price <= 0 ) {
			return $html;
		}

		$html = str_replace( 'var price = ;', 'var price = ' . $price . ';', $html );

		$html = preg_replace_callback(
			'/(<tr id="termList(\d+)"[^>]*>)(.*?)(<\/tr>)/s',
			function ( $m ) use ( $price ) {
				$months = (int) $m[2];
				if ( $months <= 0 ) {
					return $m[0];
				}
				$row = $m[3];
				// preg_replace_callback, not preg_replace: the replacement
				// string here contains "$" immediately followed by digits
				// (a dollar amount), and preg_replace's REPLACEMENT syntax
				// treats "$" + digits as a backreference regardless of
				// intent — "$833.33" silently became "3.33" in testing
				// (interpreted as an out-of-range backreference eating the
				// leading digits). A callback's return value is inserted
				// literally, with no backreference parsing.
				if ( 9 === $months ) {
					$row = preg_replace_callback(
						'/\$0\.00 \(5%\)/',
						function () use ( $price ) {
							return '$' . number_format( $price * 0.05, 2 ) . ' (5%)';
						},
						$row,
						1
					);
				} elseif ( 12 === $months ) {
					$row = preg_replace_callback(
						'/\$0\.00 \(10%\)/',
						function () use ( $price ) {
							return '$' . number_format( $price * 0.10, 2 ) . ' (10%)';
						},
						$row,
						1
					);
				}
				$row = preg_replace_callback(
					'/\$0\.00(\s*)<\/td>/',
					function ( $rm ) use ( $price, $months ) {
						return '$' . number_format( round( $price / $months, 2 ), 2 ) . $rm[1] . '</td>';
					},
					$row,
					1
				);
				return $m[1] . $row . $m[4];
			},
			$html
		);

		return $html;
	} );
}, 25 );


/* ============================================================
   BLOCK 6 — DB make-an-offer flow
   ============================================================ */

if ( ! defined( 'DB_OFFER_FORM_ID' ) ) {
	// Hardcoded to the real "Make an Offer" form (the one embedded on every
	// /domains/{slug}/ page, field set: your-name/your-email/your-phone/
	// your-offer). Auto-detection by title (db_offer_resolved_form_id()
	// below) picked post 16992 instead — a different wpcf7_contact_form post
	// whose title also happens to contain "offer" — so the offer-confirmation
	// email and the post-submit thank-you redirect silently fired for the
	// wrong form. Confirmed 1878 is correct via the live page markup:
	// <div class="wpcf7" id="wpcf7-f1878-o1" data-wpcf7-id="1878">.
	define( 'DB_OFFER_FORM_ID', 1878 );
}

if ( ! function_exists( 'db_offer_field_map' ) ) {
	/**
	 * The live site actually runs two differently-named CF7 "offer" forms:
	 * "Offer Form" (your-name/your-email/your-phone/your-offer) and "Offer
	 * Contact" — the one actually embedded on /offer/ — whose fields are
	 * offer-name/offer-email/offer-doamin-name/offer-price/offer-phone/
	 * offer-msg (note the "doamin" typo — that is the real, live field
	 * name, not a mistake here). Before offer-doamin-name/offer-price/
	 * offer-phone/offer-msg were added below, every real submission through
	 * that form silently lost the domain, the offer amount, the phone
	 * number and the message — only name and email happened to already
	 * match. The confirmation email, the CRM lead, and the client-side
	 * thank-you-page redirect all read through this one map, so fixing it
	 * here fixes all three at once.
	 */
	function db_offer_field_map() {
		return array(
			'email'   => array( 'your-email', 'email', 'offer-email', 'customer-email' ),
			'name'    => array( 'your-name', 'name', 'offer-name', 'customer-name' ),
			// 'hide_domainname' is the hidden field the live Offer Form (CF7 #1878) actually carries the domain in.
			'domain'  => array( 'your-domain', 'domain', 'hide_domainname', 'offer-domain', 'domain-name', 'offer-doamin-name', 'offer-domain-name' ),
			'amount'  => array( 'your-offer', 'offer', 'amount', 'offer-amount', 'price', 'offer-price' ),
			'phone'   => array( 'your-phone', 'phone', 'tel', 'customer-phone', 'offer-phone' ),
			'message' => array( 'your-message', 'message', 'comments', 'offer-msg', 'offer-message' ),
		);
	}
}

if ( ! function_exists( 'db_offer_value' ) ) {
	function db_offer_value( $data, $logical ) {
		$map = db_offer_field_map();
		if ( empty( $map[ $logical ] ) ) { return ''; }
		foreach ( $map[ $logical ] as $name ) {
			if ( isset( $data[ $name ] ) ) {
				$val = is_array( $data[ $name ] ) ? reset( $data[ $name ] ) : $data[ $name ];
				$val = trim( (string) $val );
				if ( '' !== $val ) { return $val; }
			}
		}
		return '';
	}
}

if ( ! function_exists( 'db_is_offer_form' ) ) {
	function db_is_offer_form( $contact_form ) {
		if ( ! is_object( $contact_form ) ) { return false; }
		if ( DB_OFFER_FORM_ID > 0 && method_exists( $contact_form, 'id' ) ) {
			return (int) $contact_form->id() === (int) DB_OFFER_FORM_ID;
		}
		$title = method_exists( $contact_form, 'title' ) ? $contact_form->title() : '';
		return ( false !== stripos( $title, 'offer' ) );
	}
}

if ( ! function_exists( 'db_offer_resolved_form_id' ) ) {
	function db_offer_resolved_form_id() {
		if ( DB_OFFER_FORM_ID > 0 ) { return (int) DB_OFFER_FORM_ID; }
		$cached = get_transient( 'db_offer_form_id' );
		if ( false !== $cached ) { return (int) $cached; }
		$form_id = 0;
		if ( class_exists( 'WPCF7_ContactForm' ) ) {
			$forms = get_posts( array( 'post_type' => 'wpcf7_contact_form', 'posts_per_page' => 50 ) );
			foreach ( $forms as $form_post ) {
				if ( false !== stripos( $form_post->post_title, 'offer' ) ) {
					$form_id = (int) $form_post->ID;
					break;
				}
			}
		}
		set_transient( 'db_offer_form_id', $form_id, DAY_IN_SECONDS );
		return $form_id;
	}
}

// The buyer's acknowledgement (with their private offer page link) goes out whether or not the
// team email succeeded: CF7 fires wpcf7_mail_sent only on success, so a mail failure left the buyer
// with nothing although the lead was saved (bug register batch 2, AD-4). Once per submission.
$db_offer_ack = function ( $contact_form ) {
	static $done = false;
	if ( $done || ! db_is_offer_form( $contact_form ) ) { return; }
	$done = true;
	$submission = class_exists( 'WPCF7_Submission' ) ? WPCF7_Submission::get_instance() : null;
	if ( ! $submission ) { return; }
	$data = $submission->get_posted_data();

	$mail = db_offer_confirmation_email(
		db_offer_value( $data, 'email' ),
		db_offer_value( $data, 'name' ),
		db_offer_value( $data, 'domain' ),
		db_offer_value( $data, 'amount' ),
		isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : ''
	);
	if ( $mail ) {
		// The buyer's private offer page (created by the CRM hook, which runs at priority 10).
		$link = (string) apply_filters( 'db_offer_confirmation_link', '', $mail['to'], db_offer_value( $data, 'domain' ) );
		$sent = null;
		if ( function_exists( 'db_mail_send' ) ) {
			$sent = db_mail_send( 'offer_received', $mail['to'], array(
				'domain'       => '' !== (string) ( $mail['domain'] ?? '' ) ? $mail['domain'] : 'your domain',
				'offer_amount' => (string) ( $mail['amount'] ?? '' ),
				'offer_url'    => db_mail_local_url( $link ),
				'email'        => $mail['to'],
			), 'sales@domainbrothers.com' );
		}
		if ( null === $sent ) {
			$mail = db_offer_email_with_link( $mail, $link );
			wp_mail( $mail['to'], $mail['subject'], $mail['body'], array( 'Content-Type: text/html; charset=UTF-8' ) );
		}
	}
};
add_action( 'wpcf7_mail_sent', $db_offer_ack, 20, 1 ); // after the CRM lead (and its offer page) exists
add_action( 'wpcf7_mail_failed', $db_offer_ack, 20, 1 );

add_action( 'wp_footer', function () {
	$form_id  = db_offer_resolved_form_id();
	$thankyou = esc_url( home_url( '/thank-you/' ) );
	$map      = db_offer_field_map();
	?>
	<script>
	(function(){
		var DB_OFFER_FORM_ID = <?php echo (int) $form_id; ?>;
		var DB_THANKYOU = <?php echo wp_json_encode( $thankyou ); ?>;
		var DOMAIN_FIELDS = <?php echo wp_json_encode( array_values( $map['domain'] ) ); ?>;
		document.addEventListener('wpcf7mailsent', function(event){
			var formId = event.detail ? parseInt(event.detail.contactFormId,10) : 0;
			if(!DB_OFFER_FORM_ID || !formId || formId !== DB_OFFER_FORM_ID){ return; }
			var domain = '';
			try {
				var inputs = (event.detail && event.detail.inputs) || [];
				for(var i=0;i<inputs.length;i++){
					if(DOMAIN_FIELDS.indexOf(inputs[i].name) !== -1 && inputs[i].value){ domain = inputs[i].value; break; }
				}
			} catch(e) {}
			var url = DB_THANKYOU + '?type=offer';
			/* 'd', not 'domain' — the domain CPT's public query var hijacks
			   ?domain= and the thank-you page never renders. */
			if(domain) url += '&d=' + encodeURIComponent(domain);
			window.location = url;
		}, false);
	})();
	</script>
	<?php
}, 99 );


/* ============================================================
   BLOCK 7 — DB SEO & sitemap
   ============================================================ */

add_filter( 'rank_math/frontend/robots', function ( $robots ) {
	$noindex_slugs = array( 'buy-now', 'thank-you', 'payment-plan-setup' );
	if ( is_page( $noindex_slugs ) ) {
		$robots['index']  = 'noindex';
		$robots['follow'] = 'nofollow';
	}
	return $robots;
} );

add_action( 'wp_head', function () {
	if ( is_admin() || db_seo_other_plugin() ) { return; }
	$noindex_slugs = array( 'buy-now', 'thank-you', 'payment-plan-setup' );
	if ( is_page( $noindex_slugs ) ) {
		echo '<meta name="robots" content="noindex, nofollow">' . "\n";
	}
}, 1 );

add_shortcode( 'db_sitemap', function ( $atts ) {
	$atts = shortcode_atts(
		array( 'exclude_slugs' => 'buy-now,thank-you,payment-plan-setup,sitemap' ),
		$atts,
		'db_sitemap'
	);
	$always_excluded = array( 'buy-now', 'thank-you', 'payment-plan-setup' );
	$excluded = array_unique( array_merge( $always_excluded, array_map( 'trim', explode( ',', $atts['exclude_slugs'] ) ) ) );

	ob_start();
	?>
	<div class="db-sitemap">
	<?php
	$pages = get_pages( array( 'post_status' => 'publish', 'sort_column' => 'menu_order', 'sort_order' => 'ASC', 'hierarchical' => false ) );
	if ( $pages ) {
		echo '<h2 class="db-sitemap-h2">Pages</h2><ul class="db-sitemap-list">';
		foreach ( $pages as $page ) {
			if ( in_array( $page->post_name, $excluded, true ) ) { continue; }
			echo '<li><a href="' . esc_url( get_permalink( $page ) ) . '">' . esc_html( get_the_title( $page ) ) . '</a></li>';
		}
		echo '</ul>';
	}
	$domains = new WP_Query( array( 'post_type' => 'domain', 'post_status' => 'publish', 'posts_per_page' => 300, 'orderby' => 'title', 'order' => 'ASC', 'no_found_rows' => true ) );
	if ( $domains->have_posts() ) {
		echo '<h2 class="db-sitemap-h2">Domain Listings</h2><ul class="db-sitemap-list db-sitemap-domains">';
		while ( $domains->have_posts() ) {
			$domains->the_post();
			echo '<li><a href="' . esc_url( get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a></li>';
		}
		wp_reset_postdata();
		echo '</ul>';
	}
	$posts = new WP_Query( array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 50, 'orderby' => 'date', 'order' => 'DESC', 'no_found_rows' => true ) );
	if ( $posts->have_posts() ) {
		echo '<h2 class="db-sitemap-h2">News &amp; Articles</h2><ul class="db-sitemap-list">';
		while ( $posts->have_posts() ) {
			$posts->the_post();
			echo '<li><a href="' . esc_url( get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a><span class="db-sitemap-date">' . esc_html( get_the_date() ) . '</span></li>';
		}
		wp_reset_postdata();
		echo '</ul>';
	}
	?>
	<style>.db-sitemap{max-width:820px;margin:0 auto;}.db-sitemap-h2{font-size:20px;font-weight:700;margin:36px 0 12px;border-bottom:2px solid #e6e6e6;padding-bottom:8px;}.db-sitemap-list{list-style:none;padding:0;margin:0;display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:6px 24px;}.db-sitemap-list li{padding:4px 0;}.db-sitemap-list a{color:#0b3d91;text-decoration:none;font-size:15px;}.db-sitemap-list a:hover{text-decoration:underline;}.db-sitemap-date{font-size:12px;color:#5b6472;margin-left:8px;}</style>
	</div>
	<?php
	return ob_get_clean();
} );

add_filter( 'rank_math/sitemap/entry/query_vars', function ( $vars, $post_type ) {
	if ( 'domain' === $post_type ) {
		$vars['post_type']   = 'domain';
		$vars['post_status'] = 'publish';
	}
	return $vars;
}, 10, 2 );

add_filter( 'rank_math/sitemap/exclude_empty_terms', '__return_true' );

add_filter( 'rank_math/sitemap/entry', function ( $xml, $url ) {
	$blocked = array( '/buy-now/', '/thank-you/', '/payment-plan-setup/' );
	$loc = is_array( $url ) ? ( $url['loc'] ?? '' ) : ( is_string( $url ) ? $url : '' );
	foreach ( $blocked as $slug ) {
		if ( '' !== $loc && false !== strpos( $loc, $slug ) ) { return ''; }
	}
	return $xml;
}, 10, 2 );

add_action( 'init', function () {
	if ( empty( $_GET['db_seo_setup'] ) || ! current_user_can( 'manage_options' ) ) { return; }
	if ( empty( $_GET['_wpnonce'] ) || ! wp_verify_nonce( $_GET['_wpnonce'], 'db_seo_setup' ) ) {
		$confirm = wp_nonce_url( add_query_arg( 'db_seo_setup', '1', home_url( '/' ) ), 'db_seo_setup' );
		wp_die( 'Apply recommended RankMath SEO settings? <a href="' . esc_url( $confirm ) . '">Confirm</a>', 'DB SEO Setup', array( 'response' => 200 ) );
	}
	$log     = array();
	$modules = get_option( 'rank_math_modules', array() );
	if ( is_array( $modules ) ) {
		if ( ! in_array( 'sitemap', $modules, true ) ) { $modules[] = 'sitemap'; update_option( 'rank_math_modules', array_values( $modules ) ); $log[] = '✓ Sitemap module: ENABLED.'; }
		else { $log[] = '✓ Sitemap module: already enabled.'; }
	}
	$sitemap_opts = get_option( 'rank_math_sitemap_options', array() );
	if ( ! is_array( $sitemap_opts ) ) { $sitemap_opts = array(); }
	$sitemap_opts = array_merge( $sitemap_opts, array( 'pt_domain_sitemap' => 'on', 'pt_post_sitemap' => 'on', 'pt_page_sitemap' => 'on', 'include_images' => '1', 'ping_search_engines' => '1' ) );
	update_option( 'rank_math_sitemap_options', $sitemap_opts );
	$log[] = '✓ Sitemap options: domain CPT included, images on, ping on.';
	if ( class_exists( '\\RankMath\\Sitemap\\Cache' ) ) { \RankMath\Sitemap\Cache::invalidate_storage(); $log[] = '✓ Cache cleared.'; }
	elseif ( function_exists( 'rank_math_invalidate_sitemap' ) ) { rank_math_invalidate_sitemap(); $log[] = '✓ Cache cleared.'; }
	$body = '<h2>DB SEO Setup — Done</h2><ul>';
	foreach ( $log as $line ) { $body .= '<li>' . esc_html( $line ) . '</li>'; }
	$body .= '</ul><p><a href="' . esc_url( home_url( '/sitemap_index.xml' ) ) . '">View XML Sitemap</a></p><p><a href="' . esc_url( home_url( '/' ) ) . '">← Back to site</a></p>';
	wp_die( $body, 'DB SEO Setup', array( 'response' => 200 ) );
} );


/* ============================================================
   BLOCK 8 — DB performance & security hardening
   ============================================================ */

if ( ! defined( 'DB_PERF_DISABLE_JQUERY_MIGRATE' ) ) { define( 'DB_PERF_DISABLE_JQUERY_MIGRATE', false ); }
if ( ! defined( 'DB_PERF_DEFER_SCRIPTS' ) )           { define( 'DB_PERF_DEFER_SCRIPTS', '' ); }

add_action( 'init', function () {
	remove_action( 'wp_head',             'print_emoji_detection_script', 7 );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'wp_print_styles',     'print_emoji_styles' );
	remove_action( 'admin_print_styles',  'print_emoji_styles' );
	remove_filter( 'the_content_feed',    'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss',    'wp_staticize_emoji' );
	remove_filter( 'wp_mail',             'wp_staticize_emoji_for_email' );
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wlwmanifest_link' );
	remove_action( 'wp_head', 'wp_generator' );
	remove_action( 'wp_head', 'wp_shortlink_wp_head' );
	remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
	remove_action( 'template_redirect', 'rest_output_link_header', 11 );
	remove_action( 'wp_head', 'feed_links',       2 );
	remove_action( 'wp_head', 'feed_links_extra',  3 );
} );

if ( DB_PERF_DISABLE_JQUERY_MIGRATE ) {
	add_action( 'wp_default_scripts', function ( $scripts ) {
		if ( ! is_admin() && isset( $scripts->registered['jquery'] ) ) {
			$scripts->registered['jquery']->deps = array_diff( $scripts->registered['jquery']->deps, array( 'jquery-migrate' ) );
		}
	} );
}

add_action( 'wp_head', function () {
	if ( is_page( array( 'buy-now', 'payment-plan-setup' ) ) ) {
		echo '<link rel="preconnect" href="https://js.stripe.com">' . "\n";
		echo '<link rel="preconnect" href="https://api.stripe.com">' . "\n";
		echo '<link rel="dns-prefetch" href="//js.stripe.com">' . "\n";
	}
	// No Google Fonts preconnect: the site uses the system font stack (design audit 2026-11-24).
}, 0 );

add_action( 'send_headers', function () {
	if ( is_admin() ) { return; }
	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Frame-Options: SAMEORIGIN' );
	header( 'X-XSS-Protection: 1; mode=block' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	// Isolate our window from pages we open, but keep payment and sign-in popups working (S-2).
	header( 'Cross-Origin-Opener-Policy: same-origin-allow-popups' );
	// Only our own sites may embed what WordPress serves here (no-cors loads from other sites are refused).
	header( 'Cross-Origin-Resource-Policy: same-site' );
	// payment: Stripe's iframe needs it for Apple Pay / Google Pay / Link; nobody else gets it.
	header( 'Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(self "https://js.stripe.com" "https://m.stripe.network" "https://js.stripe.network")' );
} );

add_filter( 'style_loader_src', function ( $src ) {
	if ( strpos( $src, 'fonts.googleapis.com' ) !== false && strpos( $src, 'display=' ) === false ) {
		return add_query_arg( 'display', 'swap', $src );
	}
	return $src;
}, 20 );

add_filter( 'wp_get_attachment_image_attributes', function ( $attr, $attachment, $size ) {
	if ( ! isset( $attr['loading'] ) ) {
		static $count = 0;
		$count++;
		$attr['loading'] = ( $count === 1 ) ? 'eager' : 'lazy';
		if ( $count === 1 ) { $attr['fetchpriority'] = 'high'; }
	}
	return $attr;
}, 10, 3 );

add_filter( 'script_loader_tag', function ( $tag, $handle ) {
	if ( is_admin() ) { return $tag; }
	$defer_handles = array_filter( array_merge(
		array( 'comment-reply', 'wp-embed' ),
		array_map( 'trim', explode( ',', DB_PERF_DEFER_SCRIPTS ) )
	) );
	if ( in_array( $handle, $defer_handles, true ) && strpos( $tag, ' defer' ) === false ) {
		$tag = str_replace( ' src=', ' defer src=', $tag );
	}
	return $tag;
}, 10, 2 );

add_filter( 'xmlrpc_enabled', '__return_false' );
add_action( 'xmlrpc_call', function () { status_header( 403 ); die( 'XML-RPC is disabled.' ); } );

add_action( 'template_redirect', function () {
	if ( ! is_admin() && isset( $_GET['author'] ) ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
} );

add_filter( 'rest_endpoints', function ( $endpoints ) {
	if ( ! is_user_logged_in() ) {
		unset( $endpoints['/wp/v2/users'] );
		unset( $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
	}
	return $endpoints;
} );

add_action( 'init', function () {
	if ( function_exists( 'header_remove' ) ) { header_remove( 'X-Powered-By' ); }
} );


/* ============================================================
   BLOCK 9 — DB AEO & structured data
   ============================================================ */

if ( ! defined( 'DB_AEO_ORG_NAME' ) )       define( 'DB_AEO_ORG_NAME',       'Domain Brothers' );
if ( ! defined( 'DB_AEO_CONTACT_EMAIL' ) )   define( 'DB_AEO_CONTACT_EMAIL',  'sales@domainbrothers.com' );
if ( ! defined( 'DB_AEO_TWITTER_HANDLE' ) )  define( 'DB_AEO_TWITTER_HANDLE', '' );
if ( ! defined( 'DB_AEO_PRICE_META' ) )      define( 'DB_AEO_PRICE_META',     'domain_price' );
if ( ! function_exists( 'db_aeo_og_image' ) ) {
	/**
	 * Site-icon lookup, done lazily on first actual use instead of at plugin
	 * parse time — the old top-level define() ran get_site_icon_url() (an
	 * attachment/meta lookup) on every single request, admin-ajax and
	 * Stripe webhook POSTs included, even when no OG tag would ever print.
	 */
	function db_aeo_og_image() {
		static $image = null;
		if ( null === $image ) {
			$image = get_site_icon_url( 512 ) ?: '';
		}
		return $image;
	}
}

if ( ! function_exists( 'db_aeo_emit' ) ) {
	function db_aeo_emit( $graph_node ) {
		// When Rank Math writes the <head> it already describes the organisation,
		// the website, the page, the article and the breadcrumb trail; emitting
		// them here too would give search engines each entity twice.
		if ( defined( 'DB_RANKMATH_OWNS_HEAD' ) && DB_RANKMATH_OWNS_HEAD && isset( $graph_node['@type'] )
			&& in_array( $graph_node['@type'], (array) apply_filters( 'db_aeo_rankmath_types', array( 'Organization', 'WebSite', 'WebPage', 'Article', 'BlogPosting', 'NewsArticle', 'BreadcrumbList', 'Service' ) ), true ) ) {
			return;
		}
		$json = wp_json_encode( array_merge( array( '@context' => 'https://schema.org' ), $graph_node ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT );
		echo '<script type="application/ld+json">' . "\n" . $json . "\n" . '</script>' . "\n";
	}
}

if ( ! function_exists( 'db_aeo_canonical' ) ) {
	function db_aeo_canonical() {
		global $wp;
		// Imported news duplicates: "/the-good-the-bad-and-the-ugly-enom-2/" is a
		// second copy of "/…-enom/" with the same title and text (11 pairs
		// found by the full-site crawl). Point the copy's canonical at the
		// original so the two don't compete as duplicate content.
		if ( is_singular( 'post' ) ) {
			$post = get_queried_object();
			if ( $post instanceof WP_Post && preg_match( '/^(.+)-\d+$/', $post->post_name, $m ) ) {
				$orig = get_page_by_path( $m[1], OBJECT, 'post' );
				// Same title AND same text: a recurring series ("Weekly Sales
				// Report", "…-report-2") has distinct posts that share a title.
				$norm = function ( $c ) {
					return md5( preg_replace( '/\s+/', ' ', trim( wp_strip_all_tags( (string) $c ) ) ) );
				};
				if ( $orig && 'publish' === $orig->post_status && $orig->ID !== $post->ID
					&& 0 === strcasecmp( trim( $orig->post_title ), trim( $post->post_title ) )
					&& $norm( $orig->post_content ) === $norm( $post->post_content ) ) {
					return esc_url( get_permalink( $orig ) );
				}
			}
		}
		// $wp->request has no trailing slash, but every permalink on this site
		// ends in one (/news/ -> /news is a 301). A canonical that points at a
		// redirect tells search engines the real URL is a different page —
		// caught by tests/qa (SEO-*-canonical) on archives and the posts index.
		$path = (string) $wp->request;
		if ( '' !== $path && false === strpos( basename( $path ), '.' ) ) {
			$path = user_trailingslashit( $path );
		}
		return esc_url( home_url( '' === $path ? '/' : '/' . ltrim( $path, '/' ) ) );
	}
}

// Core prints its own rel=canonical earlier in <head>, and the head deduper
// keeps the first one, so core's URL must agree with db_aeo_canonical().
add_filter( 'get_canonical_url', function ( $url ) {
	return is_singular( 'post' ) ? db_aeo_canonical() : $url;
} );

add_action( 'wp_head', function () {
	if ( is_admin() ) { return; }
	$site_url  = esc_url( home_url( '/' ) );
	$site_name = DB_AEO_ORG_NAME;
	$logo_url  = db_aeo_og_image();

	$org = array( '@type' => 'Organization', 'name' => $site_name, 'url' => $site_url,
		'description' => 'Premium domain name brokerage offering expert acquisition, flexible payment plans, and transfer support.',
		'contactPoint' => array( '@type' => 'ContactPoint', 'contactType' => 'sales', 'email' => DB_AEO_CONTACT_EMAIL, 'availableLanguage' => 'English' ) );
	if ( $logo_url ) { $org['logo'] = array( '@type' => 'ImageObject', 'url' => $logo_url ); }
	db_aeo_emit( $org );

	db_aeo_emit( array( '@type' => 'WebSite', 'name' => $site_name, 'url' => $site_url,
		'potentialAction' => array( '@type' => 'SearchAction', 'target' => array( '@type' => 'EntryPoint', 'urlTemplate' => $site_url . '?s={search_term_string}' ), 'query-input' => 'required name=search_term_string' ) ) );

	// Home no longer emits FAQPage: its seven questions were never shown on the page,
	// which Google's structured-data rules don't allow.
	// FAQPage on the FAQs page, built from the exact questions it shows
	// (db_faq_topics() in db-faq-block.php). The old check was for the slug
	// 'faq', so on /faqs/ it never fired.
	if ( function_exists( 'db_faq_is_page' ) && db_faq_is_page() && function_exists( 'db_faq_schema' ) ) {
		db_aeo_emit( db_faq_schema() );
	}

	if ( is_singular( 'post' ) ) {
		global $post;
		$author = get_the_author_meta( 'display_name', $post->post_author );
		$img    = get_the_post_thumbnail_url( $post, 'large' );
		$art    = array( '@type' => 'Article', 'headline' => wp_strip_all_tags( get_the_title( $post ) ), 'mainEntityOfPage' => esc_url( get_permalink( $post ) ),
			'datePublished' => get_post_time( 'c', true, $post ), 'dateModified' => get_post_modified_time( 'c', true, $post ),
			'author' => $author ? array( '@type' => 'Person', 'name' => $author ) : array( '@type' => 'Organization', 'name' => $site_name ),
			'publisher' => array( '@type' => 'Organization', 'name' => $site_name, 'url' => $site_url ) );
		if ( $logo_url ) { $art['publisher']['logo'] = array( '@type' => 'ImageObject', 'url' => $logo_url ); }
		if ( $img ) { $art['image'] = $img; }
		db_aeo_emit( $art );
	}

	if ( is_tax( 'domain_category' ) ) {
		global $wp_query;
		$list = array(); $pos = 0;
		foreach ( (array) $wp_query->posts as $dp ) {
			$list[] = array( '@type' => 'ListItem', 'position' => ++$pos, 'url' => esc_url( get_permalink( $dp ) ), 'name' => get_the_title( $dp ) );
		}
		$qo = get_queried_object();
		db_aeo_emit( array( '@type' => 'CollectionPage', 'name' => $qo instanceof WP_Term ? $qo->name . ' domains for sale' : 'Domains for sale', 'url' => db_aeo_canonical(),
			'mainEntity' => array( '@type' => 'ItemList', 'numberOfItems' => count( $list ), 'itemListElement' => $list ) ) );
	}

	if ( is_singular( 'domain' ) ) {
		global $post;
		$domain_name  = get_the_title( $post );
		$domain_price = get_post_meta( $post->ID, DB_AEO_PRICE_META, true );
		$domain_url   = get_permalink( $post );
		$list_state   = function_exists( 'db_listing_state' ) ? db_listing_state( $post ) : 'standard';
		$product      = array( '@type' => 'Product', 'name' => $domain_name,
			'description' => ( 'sold' === $list_state ? 'Domain name ' . esc_html( $domain_name ) . ' has been sold.' : ( 'not_for_sale' === $list_state ? 'Domain name ' . esc_html( $domain_name ) . ' is not for sale.' : 'Premium domain name ' . esc_html( $domain_name ) . ' available for purchase or via flexible monthly payment plan.' ) ),
			'url' => esc_url( $domain_url ) ); // no brand: a domain is not a Domain Brothers brand; we are the seller (SE-23)
		// Product rich results need an Offer with a price and an image (RS-11). Names that are
		// offer-only, sold or not for sale have no price to state, so they get no Product markup.
		$price = $domain_price && is_numeric( preg_replace( '/[^0-9.]/', '', $domain_price ) ) ? (float) preg_replace( '/[^0-9.]/', '', $domain_price ) : 0.0;
		if ( in_array( $list_state, array( 'standard', 'offer' ), true ) && $price > 0 ) {
			$product['offers'] = array( '@type' => 'Offer', 'price' => number_format( $price, 2, '.', '' ), 'priceCurrency' => 'USD', 'availability' => 'https://schema.org/InStock', 'url' => esc_url( $domain_url ), 'seller' => array( '@type' => 'Organization', 'name' => $site_name ) );
			$image = get_the_post_thumbnail_url( $post, 'large' );
			if ( ! $image ) {
				$att   = (int) get_option( 'db_og_default_attachment' );
				$image = $att ? wp_get_attachment_url( $att ) : '';
			}
			if ( ! $image && $logo_url ) {
				$image = $logo_url;
			}
			if ( $image ) {
				$product['image'] = esc_url( $image );
			}
			db_aeo_emit( apply_filters( 'db_aeo_product', $product ) );
		}
	}

	$service_slugs = array( 'website-design-development' => 'Website Design & Development', 'digital-marketing' => 'Digital Marketing', 'software-development' => 'Software Development', 'mobile-app-development' => 'Mobile App Development', 'other-services' => 'Other Services' );
	if ( is_page( array_keys( $service_slugs ) ) ) {
		global $post;
		$slug         = $post->post_name;
		$service_name = isset( $service_slugs[ $slug ] ) ? $service_slugs[ $slug ] : get_the_title();
		db_aeo_emit( array( '@type' => 'Service', 'name' => $service_name, 'provider' => array( '@type' => 'Organization', 'name' => $site_name, 'url' => $site_url ), 'url' => esc_url( get_permalink() ), 'areaServed' => 'Worldwide', 'description' => get_the_excerpt() ) );
	}

	if ( ! is_front_page() && ( is_page() || is_singular() || is_category() || is_home() || is_tax( 'domain_category' ) ) ) {
		$items = array( array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $site_url ) );
		if ( is_home() ) {
			// /news/ is the posts index (is_home), which none of the other
			// conditions matched — no BreadcrumbList despite a visible one.
			$items[] = array( '@type' => 'ListItem', 'position' => 2, 'name' => 'News', 'item' => esc_url( home_url( '/news/' ) ) );
		} elseif ( is_tax( 'domain_category' ) ) {
			// Same gap as the /news/ single-post one above: domain_category
			// archives (/domain-category/{slug}/) aren't is_page(),
			// is_singular(), or is_category() (that's the *native* WP
			// taxonomy only), so this outer condition never even matched —
			// zero BreadcrumbList on every domain category archive. Mirrors
			// db_breadcrumbs_trail()'s Home > All Domains > Category.
			$term    = get_queried_object();
			$items[] = array( '@type' => 'ListItem', 'position' => 2, 'name' => 'All Domains', 'item' => esc_url( home_url( '/all-domains/' ) ) );
			if ( $term instanceof WP_Term ) {
				$items[] = array( '@type' => 'ListItem', 'position' => 3, 'name' => $term->name, 'item' => esc_url( get_term_link( $term ) ) );
			}
		} elseif ( is_singular( 'domain' ) ) {
			$items[] = array( '@type' => 'ListItem', 'position' => 2, 'name' => 'All Domains', 'item' => esc_url( home_url( '/all-domains/' ) ) );
			$items[] = array( '@type' => 'ListItem', 'position' => 3, 'name' => get_the_title(), 'item' => esc_url( get_permalink() ) );
		} elseif ( is_singular( 'post' ) ) {
			// Blog posts under /news/ fell through both branches below (not
			// a 'domain' CPT, not is_page()) and silently got no
			// BreadcrumbList at all — caught via QA: /news/ single posts
			// had zero structured data despite showing a visible breadcrumb
			// (db-breadcrumbs-block.php's db_breadcrumbs_trail() already
			// handles this same Home > News > Post pattern correctly).
			$items[] = array( '@type' => 'ListItem', 'position' => 2, 'name' => 'News', 'item' => esc_url( home_url( '/news/' ) ) );
			$items[] = array( '@type' => 'ListItem', 'position' => 3, 'name' => get_the_title(), 'item' => esc_url( get_permalink() ) );
		} elseif ( is_page() ) {
			global $post;
			if ( $post->post_parent ) {
				$parent  = get_post( $post->post_parent );
				$items[] = array( '@type' => 'ListItem', 'position' => 2, 'name' => get_the_title( $parent ), 'item' => esc_url( get_permalink( $parent ) ) );
				$items[] = array( '@type' => 'ListItem', 'position' => 3, 'name' => get_the_title(), 'item' => esc_url( get_permalink() ) );
			} else {
				$items[] = array( '@type' => 'ListItem', 'position' => 2, 'name' => get_the_title(), 'item' => esc_url( get_permalink() ) );
			}
		}
		if ( count( $items ) > 1 ) {
			db_aeo_emit( array( '@type' => 'BreadcrumbList', 'itemListElement' => $items ) );
		}
	}
}, 5 );

add_action( 'wp_head', function () {
	if ( is_admin() || db_seo_other_plugin() ) { return; }
	$title       = wp_get_document_title();
	$description = get_bloginfo( 'description' );
	$url         = db_aeo_canonical();
	$image       = db_aeo_og_image();
	$type        = 'website';
	$site_name   = DB_AEO_ORG_NAME;
	if ( is_singular() ) {
		$type = is_singular( 'domain' ) ? 'product' : 'article';
		if ( has_post_thumbnail() ) { $img = wp_get_attachment_image_src( get_post_thumbnail_id(), 'large' ); $image = $img ? $img[0] : $image; }
		$description = has_excerpt() ? get_the_excerpt() : $description;
		$url         = esc_url( get_permalink() );
	}
	// Lets Block 12 (dynamic meta) supply a richer, price-inclusive
	// description for domain listing pages instead of duplicating this
	// whole OG/Twitter block a second time.
	$description = apply_filters( 'db_aeo_description', $description );
	echo '<meta property="og:type"        content="' . esc_attr( $type )        . '">' . "\n";
	echo '<meta property="og:site_name"   content="' . esc_attr( $site_name )   . '">' . "\n";
	echo '<meta property="og:title"       content="' . esc_attr( $title )       . '">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $description ) . '">' . "\n";
	echo '<meta property="og:url"         content="' . esc_url( $url )          . '">' . "\n";
	if ( $image ) { echo '<meta property="og:image" content="' . esc_url( $image ) . '">' . "\n"; }
	echo '<meta name="twitter:card"        content="summary_large_image">' . "\n";
	echo '<meta name="twitter:title"       content="' . esc_attr( $title )       . '">' . "\n";
	echo '<meta name="twitter:description" content="' . esc_attr( $description ) . '">' . "\n";
	if ( $image ) { echo '<meta name="twitter:image" content="' . esc_url( $image ) . '">' . "\n"; }
	if ( DB_AEO_TWITTER_HANDLE ) { echo '<meta name="twitter:site" content="@' . esc_attr( DB_AEO_TWITTER_HANDLE ) . '">' . "\n"; }
	echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
}, 5 );


/* ============================================================
   BLOCK 10 — DB modern UI overhaul
   ============================================================ */

add_filter( 'body_class', function ( $classes ) {
	$classes[] = 'db-ui-active';
	return $classes;
} );

if ( ! function_exists( 'db_external_style' ) ) {
	/**
	 * Serves a CSS payload as a browser-cacheable static file instead of
	 * inline <style> in every HTML response. Content-addressed filename
	 * (md5 of the CSS) means updates bust caches automatically and repeat
	 * visitors transfer the CSS once instead of on every page view —
	 * this is the single biggest PageSpeed lever in the plugin (~50 KB of
	 * inline CSS otherwise rides along with every page).
	 *
	 * @return bool False if the uploads dir is unwritable (caller should
	 *              fall back to inline output).
	 */
	function db_external_style( string $handle, string $css ) : bool {
		$upload = wp_upload_dir();
		if ( ! empty( $upload['error'] ) ) {
			return false;
		}
		$dir  = $upload['basedir'] . '/db-blocks';
		$ver  = substr( md5( $css ), 0, 10 );
		$file = $dir . '/' . $handle . '-' . $ver . '.css';

		if ( ! file_exists( $file ) ) {
			if ( ! wp_mkdir_p( $dir ) || false === file_put_contents( $file, $css ) ) {
				return false;
			}
			foreach ( (array) glob( $dir . '/' . $handle . '-*.css' ) as $old ) {
				if ( $old !== $file ) {
					@unlink( $old ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
				}
			}
		}

		wp_enqueue_style(
			'db-' . $handle,
			$upload['baseurl'] . '/db-blocks/' . basename( $file ),
			array(),
			null // version is in the filename
		);
		return true;
	}
}

if ( ! function_exists( 'db_external_script' ) ) {
	/**
	 * Prints a script block as a cached file (uploads/db-blocks/<handle>-<hash>.js) instead of
	 * inline, so the browser downloads it once rather than with every page (bug P-2/P-3/P-6).
	 * Runs at the same place and in the same order as the inline version (a plain, blocking
	 * <script src>). Falls back to inline output when uploads is not writable.
	 *
	 * @param string $handle Short name, used for the file and the element id.
	 * @param string $html   The full <script>…</script> block.
	 */
	function db_external_script( string $handle, string $html ) : void {
		if ( ! preg_match( '#^\s*<script\b[^>]*>(.*)</script>\s*$#is', $html, $m ) ) {
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- built by the caller.
			return;
		}
		$url = db_external_file( $handle, trim( $m[1] ), 'js' );
		echo '' === $url ? $html : '<script id="db-' . esc_attr( $handle ) . '" src="' . esc_url( $url ) . '"></script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- built by the caller or escaped here.
	}
}

if ( ! function_exists( 'db_external_style_tag' ) ) {
	/**
	 * Same as db_external_script() for a <style> block: printed as a cached stylesheet link so
	 * repeat visits do not download it inside every page (bug P-6). Falls back to inline.
	 */
	function db_external_style_tag( string $handle, string $html ) : void {
		if ( ! preg_match( '#^\s*<style\b[^>]*>(.*)</style>\s*$#is', $html, $m ) ) {
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- built by the caller.
			return;
		}
		$url = db_external_file( $handle, trim( $m[1] ), 'css' );
		echo '' === $url ? $html : '<link rel="stylesheet" id="db-' . esc_attr( $handle ) . '-css" href="' . esc_url( $url ) . '" media="all">' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- built by the caller or escaped here.
	}
}

if ( ! function_exists( 'db_external_file' ) ) {
	/**
	 * Writes $body to uploads/db-blocks/<handle>-<hash>.<ext> once and returns its URL, or ''
	 * when uploads cannot be written. Older versions of the same handle are removed.
	 */
	function db_external_file( string $handle, string $body, string $ext ) : string {
		$upload = wp_upload_dir();
		if ( ! empty( $upload['error'] ) || '' === $body ) {
			return '';
		}
		$dir  = $upload['basedir'] . '/db-blocks';
		$file = $dir . '/' . $handle . '-' . substr( md5( $body ), 0, 10 ) . '.' . $ext;
		if ( ! file_exists( $file ) ) {
			if ( ! wp_mkdir_p( $dir ) || false === file_put_contents( $file, $body ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
				return '';
			}
			foreach ( (array) glob( $dir . '/' . $handle . '-*.' . $ext ) as $old ) {
				if ( $old !== $file ) {
					@unlink( $old ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
				}
			}
		}
		return $upload['baseurl'] . '/db-blocks/' . basename( $file );
	}
}

if ( ! function_exists( 'db_ui_css' ) ) {
	function db_ui_css() : string {
		ob_start();
		?>

/* ==========================================================================
   0. DESIGN TOKENS
   ========================================================================== */
:root {
	--db-navy:      #0a1628;
	--db-navy-2:    #08173a;
	--db-navy-3:    #132b52;
	--db-blue:      #2563eb;
	--db-accent:    #4f9cf9;
	--db-blue-dk:   #1d4fd7;
	--db-blue-lt:   #e8f0fd;
	--db-green:     #137a3e;
	--db-red:       #c0392b;

	--db-gray-50:   #f8fafc;
	--db-gray-100:  #f1f5f9;
	--db-gray-200:  #e2e8f0;
	--db-gray-300:  #cbd5e1;
	--db-gray-500:  #64748b;
	--db-gray-700:  #334155;
	--db-gray-900:  #0f172a;

	--db-surface:      #ffffff;
	--db-header-bg:    rgba(255,255,255,.82);
	--db-focus-ring:   rgba(37,99,235,.22);

	--db-font:      -apple-system, BlinkMacSystemFont, 'SF Pro Text', 'Inter', 'Segoe UI', Roboto, sans-serif;

	--db-fs-h1:   clamp(2rem, 5vw, 3.2rem);
	--db-fs-h2:   clamp(1.5rem, 3.5vw, 2.25rem);
	--db-fs-h3:   clamp(1.2rem, 2.4vw, 1.55rem);
	/* px, not rem: the theme's Bootstrap 3 sets html { font-size: 10px },
	   so 1rem was 10px and body copy rendered at 10px on mobile
	   (Lighthouse: 49% of homepage text below legible size). */
	--db-fs-body: 16px;
	--db-fs-sm:   14px;

	--db-sp-1:  4px;  --db-sp-2:  8px;  --db-sp-3:  12px; --db-sp-4:  16px;
	--db-sp-5:  20px; --db-sp-6:  24px; --db-sp-8:  32px; --db-sp-12: 48px; --db-sp-16: 64px;

	--db-r-sm:   8px;
	--db-r-md:   12px;
	--db-r-lg:   16px;
	--db-r-pill: 999px;

	--db-shadow-sm: 0 1px 2px rgba(8,23,58,.06), 0 2px 6px rgba(8,23,58,.05);
	--db-shadow-md: 0 1px 2px rgba(8,23,58,.08), 0 8px 24px rgba(8,23,58,.10);
	--db-shadow-lg: 0 2px 4px rgba(8,23,58,.08), 0 16px 40px rgba(8,23,58,.16);

	--db-ease:      ease;
	--db-dur-fast:  120ms;
	--db-dur-base:  180ms;
	--db-dur-slow:  320ms;

	--db-grad-navy: linear-gradient(180deg, #0a1628 0%, #132b52 100%);

	--db-max-content: 1200px;
	--db-max-prose:    700px;
}
@media (prefers-color-scheme: dark) {
	:root {
		--db-gray-50:  #0e1524;
		--db-gray-100: #16203a;
		--db-gray-200: #22304f;
		--db-gray-300: #33456b;
		--db-gray-500: #8fa0bd;
		--db-gray-700: #c7d2e4;
		--db-gray-900: #eef2f9;
		--db-blue:     #4f9cf9;
		--db-accent:   #7ab6fb;
		--db-blue-dk:  #6faaf9;
		--db-blue-lt:  #10254a;
		--db-surface:  #101b33;
		--db-header-bg: rgba(10,22,40,.82);
		--db-focus-ring: rgba(79,156,249,.28);
		--db-shadow-sm: 0 1px 2px rgba(0,0,0,.35), 0 2px 6px rgba(0,0,0,.28);
		--db-shadow-md: 0 1px 2px rgba(0,0,0,.40), 0 8px 24px rgba(0,0,0,.38);
		--db-shadow-lg: 0 2px 4px rgba(0,0,0,.42), 0 16px 40px rgba(0,0,0,.50);
		--db-grad-navy: linear-gradient(180deg, #132b52 0%, #1c3a6b 100%);
	}
}
@media (prefers-reduced-motion: reduce) {
	*, *::before, *::after { transition-duration: .01ms !important; animation-duration: .01ms !important; scroll-behavior: auto !important; }
}

/* ==========================================================================
   1. GLOBAL RESET + BASE
   ========================================================================== */
.db-ui-active {
	font-family: var(--db-font);
	font-size: var(--db-fs-body);
	color: var(--db-gray-900);
	line-height: 1.65;
	-webkit-font-smoothing: antialiased;
	-moz-osx-font-smoothing: grayscale;
	text-rendering: optimizeLegibility;
}
.db-ui-active *, .db-ui-active *::before, .db-ui-active *::after { box-sizing: border-box; }
.db-ui-active img { max-width: 100%; height: auto; display: block; }
.db-ui-active a { color: var(--db-blue); transition: color var(--db-dur-base) var(--db-ease); }
.db-ui-active a:hover { color: var(--db-blue-dk); }
:focus-visible { outline: 2px solid var(--db-blue); outline-offset: 3px; border-radius: var(--db-r-sm); }
.db-ui-active ::selection { background: var(--db-blue-lt); color: var(--db-gray-900); }

/* ==========================================================================
   2. TYPOGRAPHY
   ========================================================================== */
.db-ui-active h1, .db-ui-active h2, .db-ui-active h3,
.db-ui-active h4, .db-ui-active h5, .db-ui-active h6 {
	font-family: var(--db-font);
	font-weight: 700;
	line-height: 1.18;
	letter-spacing: -0.028em;
	color: var(--db-gray-900);
	margin: 0 0 var(--db-sp-4);
	text-wrap: balance;
}
.db-ui-active h1 { font-size: var(--db-fs-h1); }
.db-ui-active h2 { font-size: var(--db-fs-h2); letter-spacing: -0.024em; }
.db-ui-active h3 { font-size: var(--db-fs-h3); letter-spacing: -0.018em; line-height: 1.3; }
.db-ui-active p  { margin: 0 0 var(--db-sp-4); color: var(--db-gray-700); line-height: 1.65; }
.db-ui-active .entry-content > p,
.db-ui-active .entry-content > ul,
.db-ui-active .entry-content > ol { max-width: var(--db-max-prose); }
.db-ui-active li { margin-bottom: var(--db-sp-2); color: var(--db-gray-700); }

/* ==========================================================================
   3. BUTTONS
   ========================================================================== */
.db-ui-active .btn-primary,
.db-ui-active .button:not(.db-hp-btn-primary):not(.db-hp-btn-ghost),
.db-ui-active input[type="submit"],
.db-ui-active button[type="submit"] {
	display: inline-flex; align-items: center; justify-content: center;
	gap: var(--db-sp-2);
	padding: 12px 26px;
	background: var(--db-grad-navy);
	color: #fff !important;
	font-family: var(--db-font); font-size: 15px; font-weight: 600;
	letter-spacing: 0.01em;
	text-decoration: none !important;
	border: none; border-radius: var(--db-r-md); cursor: pointer;
	box-shadow: var(--db-shadow-sm), inset 0 1px 0 rgba(255,255,255,.08);
	transition: background var(--db-dur-base) var(--db-ease),
	            transform var(--db-dur-base) var(--db-ease),
	            box-shadow var(--db-dur-base) var(--db-ease);
}
.db-ui-active .btn-primary:hover,
.db-ui-active .button:not(.db-hp-btn-primary):not(.db-hp-btn-ghost):hover,
.db-ui-active input[type="submit"]:hover,
.db-ui-active button[type="submit"]:hover {
	background: var(--db-blue); transform: translateY(-1px); box-shadow: var(--db-shadow-md);
}
.db-ui-active .btn-primary:active,
.db-ui-active input[type="submit"]:active,
.db-ui-active button[type="submit"]:active {
	transform: translateY(0); box-shadow: var(--db-shadow-sm);
}
.db-ui-active .btn-secondary {
	display: inline-flex; align-items: center; justify-content: center;
	gap: var(--db-sp-2);
	padding: 11px 26px;
	background: transparent;
	color: var(--db-navy) !important;
	font-family: var(--db-font); font-size: 15px; font-weight: 600;
	text-decoration: none !important;
	border: 1.5px solid var(--db-gray-300); border-radius: var(--db-r-pill); cursor: pointer;
	transition: border-color var(--db-dur-base) var(--db-ease),
	            background var(--db-dur-base) var(--db-ease),
	            color var(--db-dur-base) var(--db-ease);
}
.db-ui-active .btn-secondary:hover {
	border-color: var(--db-blue); background: var(--db-blue-lt); color: var(--db-blue) !important;
}
@media (prefers-color-scheme: dark) {
	.db-ui-active .btn-secondary { color: var(--db-gray-700) !important; }
	.db-ui-active .btn-secondary:hover { color: var(--db-accent) !important; }
}

/* ==========================================================================
   4. DOMAIN CARDS
   ========================================================================== */
.db-ui-active .domain-listing,
.db-ui-active .domain-card,
.db-ui-active .listing-item {
	background: var(--db-surface);
	border: 1px solid var(--db-gray-200);
	border-radius: var(--db-r-lg);
	box-shadow: var(--db-shadow-sm);
	overflow: hidden;
	transition: transform var(--db-dur-base) var(--db-ease),
	            box-shadow var(--db-dur-base) var(--db-ease),
	            border-color var(--db-dur-base) var(--db-ease);
}
.db-ui-active .domain-listing:hover,
.db-ui-active .domain-card:hover,
.db-ui-active .listing-item:hover {
	transform: translateY(-3px);
	box-shadow: var(--db-shadow-lg);
	border-color: rgba(37,99,235,.35);
}
@media (prefers-reduced-motion: reduce) {
	.db-ui-active .domain-listing:hover,
	.db-ui-active .domain-card:hover,
	.db-ui-active .listing-item:hover { transform: none; }
}

/* Domain name — the hero of every card */
.db-ui-active .domain-listing h2, .db-ui-active .domain-listing h3,
.db-ui-active .domain-card h2,    .db-ui-active .domain-card h3,
.db-ui-active .listing-item h2,   .db-ui-active .listing-item h3,
.db-ui-active .domain-name,
.db-ui-active .domain-title {
	font-size: clamp(1.15rem, 2vw, 1.4rem);
	font-weight: 700;
	letter-spacing: -0.02em;
	color: var(--db-gray-900);
	margin-bottom: var(--db-sp-2);
	word-break: break-word;
}

/* Price — bold navy badge with blue accent */
.db-ui-active .domain-price,
.db-ui-active .price,
.db-ui-active .listing-price {
	display: inline-flex; align-items: center; gap: 6px;
	padding: 5px 14px;
	background: var(--db-grad-navy);
	color: #fff;
	font-size: 1em; font-weight: 700;
	letter-spacing: -0.01em;
	border-radius: var(--db-r-pill);
	box-shadow: inset 0 0 0 1px rgba(79,156,249,.40), var(--db-shadow-sm);
}
.db-ui-active .domain-price::before,
.db-ui-active .price::before,
.db-ui-active .listing-price::before {
	content: ''; width: 6px; height: 6px; border-radius: 50%;
	background: var(--db-accent); flex: none;
}

/* Buy / Offer buttons on listing cards */
.db-ui-active .buy-btn,
.db-ui-active .btn-buy,
.db-ui-active .add-to-cart {
	background: var(--db-grad-navy); color: #fff !important;
	border: none; border-radius: var(--db-r-md);
	padding: 10px 20px; font-size: 14px; font-weight: 600;
	text-decoration: none !important; cursor: pointer;
	box-shadow: var(--db-shadow-sm);
	transition: background var(--db-dur-base) var(--db-ease),
	            box-shadow var(--db-dur-base) var(--db-ease);
}
.db-ui-active .buy-btn:hover,
.db-ui-active .btn-buy:hover,
.db-ui-active .add-to-cart:hover { background: var(--db-blue); box-shadow: var(--db-shadow-md); }

.db-ui-active .offer-btn {
	background: transparent; color: var(--db-blue) !important;
	border: 1.5px solid var(--db-blue); border-radius: var(--db-r-pill);
	padding: 9px 20px; font-size: 14px; font-weight: 600;
	text-decoration: none !important; cursor: pointer;
	transition: background var(--db-dur-base) var(--db-ease), color var(--db-dur-base) var(--db-ease);
}
.db-ui-active .offer-btn:hover { background: var(--db-blue-lt); }

/* ==========================================================================
   5. NAVIGATION
   ========================================================================== */
/* NOT sticky: DomainFolio's header stacks logo + toggles + search into a
   ~250px-tall block. Pinning that to the top overlaid every section
   heading on scroll (with the blur showing content bleeding through).
   A normal-flow header that scrolls away is the correct behavior for
   this theme. */
.db-ui-active .site-header,
.db-ui-active #masthead {
	position: static;
	background: var(--db-surface);
	border-bottom: 1px solid var(--db-gray-200);
}
.db-ui-active .main-navigation a,
.db-ui-active .nav-menu a,
.db-ui-active header nav a {
	font-size: 14px; font-weight: 500;
	color: var(--db-gray-700) !important;
	text-decoration: none;
	padding: 6px 12px;
	border-radius: var(--db-r-sm);
	transition: background var(--db-dur-base) var(--db-ease), color var(--db-dur-base) var(--db-ease);
}
.db-ui-active .main-navigation a:hover,
.db-ui-active .nav-menu a:hover,
.db-ui-active header nav a:hover {
	background: var(--db-blue-lt);
	color: var(--db-blue) !important;
}

/* ==========================================================================
   6. CF7 FORMS
   ========================================================================== */
.db-ui-active .wpcf7-form input[type="text"],
.db-ui-active .wpcf7-form input[type="email"],
.db-ui-active .wpcf7-form input[type="tel"],
.db-ui-active .wpcf7-form input[type="number"],
.db-ui-active .wpcf7-form input[type="url"],
.db-ui-active .wpcf7-form textarea,
.db-ui-active .wpcf7-form select {
	width: 100%;
	padding: 13px 16px;
	font-family: var(--db-font); font-size: 15px;
	color: var(--db-gray-900);
	background: var(--db-surface);
	border: 1.5px solid var(--db-gray-300);
	border-radius: 12px;
	outline: none;
	box-shadow: var(--db-shadow-sm);
	transition: border-color var(--db-dur-base) var(--db-ease), box-shadow var(--db-dur-base) var(--db-ease);
}
.db-ui-active .wpcf7-form ::placeholder { color: var(--db-gray-500); opacity: 1; }
.db-ui-active .wpcf7-form input:focus,
.db-ui-active .wpcf7-form textarea:focus,
.db-ui-active .wpcf7-form select:focus {
	border-color: var(--db-blue);
	box-shadow: 0 0 0 4px var(--db-focus-ring), var(--db-shadow-sm);
}
.db-ui-active .wpcf7-form label {
	font-size: var(--db-fs-sm); font-weight: 600; color: var(--db-gray-700);
}
.db-ui-active .wpcf7-form input[type="submit"] {
	background: var(--db-grad-navy); color: #fff; border: none;
	padding: 14px 30px; font-size: 15px; font-weight: 600;
	border-radius: 12px; cursor: pointer;
	box-shadow: var(--db-shadow-sm), inset 0 1px 0 rgba(255,255,255,.08);
	transition: background var(--db-dur-base) var(--db-ease), transform var(--db-dur-base) var(--db-ease), box-shadow var(--db-dur-base) var(--db-ease);
}
.db-ui-active .wpcf7-form input[type="submit"]:hover { background: var(--db-blue); transform: translateY(-1px); box-shadow: var(--db-shadow-md); }
.db-ui-active .wpcf7-not-valid-tip { color: var(--db-red); font-size: 13px; margin-top: 4px; }
.db-ui-active .wpcf7-response-output { border-radius: 12px; padding: 12px 16px; margin-top: 16px; border-width: 1px !important; }

/* ==========================================================================
   7. FOOTER
   ========================================================================== */
.db-ui-active footer,
.db-ui-active .site-footer,
.db-ui-active #colophon {
	background: #0a1628;
	color: rgba(233,240,251,.78);
	border-top: 1px solid rgba(79,156,249,.18);
}
.db-ui-active footer a,
.db-ui-active .site-footer a,
.db-ui-active #colophon a {
	color: rgba(233,240,251,.85);
	text-decoration: none;
	text-underline-offset: 3px;
	transition: color var(--db-dur-base) var(--db-ease);
}
.db-ui-active footer a:hover,
.db-ui-active .site-footer a:hover,
.db-ui-active #colophon a:hover { color: #7ab6fb; text-decoration: underline; }
.db-ui-active footer h2, .db-ui-active footer h3, .db-ui-active footer h4,
.db-ui-active .site-footer h2, .db-ui-active .site-footer h3, .db-ui-active .site-footer h4 {
	color: #ffffff;
}
/* The rest of the footer (logo row, social icons, copyright + link list)
   had no layout styling at all beyond color — Bootstrap's own .col-md-*
   stacks it correctly on mobile, but the <ul> link list was still a plain
   bulleted list with no spacing, and the logo/social row had no alignment.
   Turned into a clean wrapped row of links (no bullets) and a proper
   spaced-out social icon row, matching the rest of the site's design
   system instead of falling back to browser defaults. */
.db-ui-active .site-footer .footer-top,
.db-ui-active #colophon .footer-top {
	padding: var(--db-sp-8) 0 var(--db-sp-6); border-bottom: 1px solid rgba(79,156,249,.14);
}
/* .footer-payment is a plain div wrapping Bootstrap's floated col-md-6/
   col-xs-12 columns — not a .row, so it has none of Bootstrap's own
   clearfix and collapses to 0px tall, letting both floated columns escape
   its box entirely. That in turn breaks the very next sibling, .site-info:
   a block box starting beside an unresolved float that spans the full
   row width computes to 0 width instead of wrapping below it (confirmed
   live: .site-info measured 0px wide, its two link columns pushed off
   the right edge of the viewport). flow-root establishes a new block
   formatting context that contains the floats without touching their
   layout, fixing both the collapse and the sibling regression at once. */
.db-ui-active .footer-payment { display: flow-root; }
.db-ui-active .footer-logo img { max-width: 180px; width: auto; height: auto; }
.db-ui-active .footer-sociallinks ul,
.db-ui-active .footer-links ul {
	list-style: none; margin: var(--db-sp-3) 0 0; padding: 0;
	display: flex; flex-wrap: wrap; gap: var(--db-sp-2) var(--db-sp-5);
}
.db-ui-active .footer-sociallinks ul { gap: var(--db-sp-3); }
.db-ui-active .footer-sociallinks ul li a {
	display: flex; align-items: center; justify-content: center;
	width: 38px; height: 38px; border-radius: 50%;
	background: rgba(255,255,255,.08); transition: background var(--db-dur-base) var(--db-ease);
}
.db-ui-active .footer-sociallinks ul li a:hover { background: rgba(79,156,249,.28); }
.db-ui-active .footer-sociallinks .db-icon-badge {
	width: 20px; height: 20px; background: none !important; margin-bottom: 0;
}
.db-ui-active .footer-sociallinks .db-icon-badge svg { width: 18px; height: 18px; }
.db-ui-active .site-info {
	clear: both; padding: var(--db-sp-6) 0 var(--db-sp-8); display: flex; flex-wrap: wrap;
	gap: var(--db-sp-4) var(--db-sp-6); align-items: flex-start;
}
.db-ui-active .site-info > div:first-child { font-size: 13px; color: rgba(233,240,251,.6); }
.db-ui-active .footer-links ul { margin-top: 0; font-size: 14px; }

/* ==========================================================================
   8. LAYOUT
   ========================================================================== */
.db-ui-active .site-content,
.db-ui-active .entry-content,
.db-ui-active .page-content {
	max-width: var(--db-max-content);
	margin-left: auto;
	margin-right: auto;
	padding-left: var(--db-sp-6);
	padding-right: var(--db-sp-6);
}

/* The homepage's Google AdSense slot (theme markup, between the sidebar's
   trust badges and "Welcome to Domain Brothers") reported a large blank
   gap even after capping .google_adsense's height — confirmed why: the
   real adsbygoogle.js (reachable from a real visitor's browser, not from
   this sandbox) sets its own inline sizing on the <ins> element once it
   runs, which can exceed a max-height set on that element's PARENT only
   if the parent itself is still visible for the <ins> to lay out inside.
   Hiding the parent outright removes that possibility instead of trying
   to out-cap whatever the ad script does next: display:none on an
   ancestor always wins regardless of what inline styles a script sets on
   the descendant, since a non-rendered ancestor never lays out its
   children at all. There is no approved AdSense account on this beta
   subdomain for an ad to ever fill here anyway. */
.db-ui-active .google_adsense { display: none !important; }

/* Theme stylesheet references two images that don't exist (404 on every
   page that loads it): a decorative ::after on the services CTA box, and the
   checked-state tick for every theme-styled checkbox/radio (domain transfer
   "Unlock the domain?", terms consent). The second is a real bug: a ticked
   box showed nothing. Draw the tick in CSS instead. */
.db-ui-active .cta_box::after { background-image: none !important; }
#page .auth-chk input:checked ~ .wpcf7-list-item-label::before,
.db-ui-active .terms_conditions_radio input:checked ~ .item_label::before,
.db-ui-active .checkbox_full input:checked ~ .wpcf7-list-item-label::before,
.db-ui-active .item_label_cnt:before {
	background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Crect width='24' height='24' rx='5' fill='%2367BD3C'/%3E%3Cpath d='M6 12.5l4 4 8-9' fill='none' stroke='%23fff' stroke-width='2.6' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") !important;
	background-size: 100% 100% !important; background-repeat: no-repeat !important;
}

/* ==========================================================================
   9. TABLES + PAGINATION
   ========================================================================== */
.db-ui-active table {
	width: 100%; border-collapse: separate; border-spacing: 0; font-size: 14px;
	border: 1px solid var(--db-gray-200); border-radius: var(--db-r-md);
	overflow: hidden;
	box-shadow: var(--db-shadow-sm);
	background: var(--db-surface);
}
.db-ui-active th, .db-ui-active td {
	text-align: left; padding: 12px 16px; border-bottom: 1px solid var(--db-gray-200);
}
.db-ui-active th {
	font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .06em;
	color: var(--db-gray-500); background: var(--db-gray-50);
}
.db-ui-active tr:last-child td { border-bottom: none; }
.db-ui-active tbody tr { transition: background var(--db-dur-base) var(--db-ease); }
.db-ui-active tr:hover td { background: var(--db-gray-50); }

.db-ui-active .pagination,
.db-ui-active .nav-links,
.db-ui-active .page-numbers-wrap {
	display: flex; flex-wrap: wrap; align-items: center; justify-content: center;
	gap: var(--db-sp-2); margin: var(--db-sp-8) 0;
}
.db-ui-active a.page-numbers,
.db-ui-active span.page-numbers,
.db-ui-active .pagination a,
.db-ui-active .pagination span {
	display: inline-flex; align-items: center; justify-content: center;
	min-width: 38px; height: 38px; padding: 0 12px;
	font-size: 14px; font-weight: 600;
	color: var(--db-gray-700);
	background: var(--db-surface);
	border: 1px solid var(--db-gray-200);
	border-radius: var(--db-r-md);
	text-decoration: none;
	transition: border-color var(--db-dur-base) var(--db-ease),
	            color var(--db-dur-base) var(--db-ease),
	            background var(--db-dur-base) var(--db-ease);
}
.db-ui-active a.page-numbers:hover,
.db-ui-active .pagination a:hover {
	border-color: var(--db-blue); color: var(--db-blue); background: var(--db-blue-lt);
}
.db-ui-active span.page-numbers.current,
.db-ui-active .pagination .current {
	background: var(--db-grad-navy); border-color: transparent; color: #fff;
	box-shadow: var(--db-shadow-sm);
}

/* ==========================================================================
   10. THEME POLISH — DomainFolio markup quirks
   (logo size, header search, price-table links, heading/View-All spacing)
   ========================================================================== */

/* Header logo: theme ships it unconstrained and it fills the viewport on
   mobile. Constrain any image inside the site header/branding area. */
.db-ui-active .site-header img,
.db-ui-active header img,
.db-ui-active .site-branding img,
.db-ui-active .custom-logo {
	max-height: 52px; width: auto; height: auto;
}

/* Header search — was effectively unusable on every page except the
   homepage: the theme hides .domain-search outright below 991px
   (display:none in two separate media queries) and only reveals it via a
   button wired to Bootstrap's data-toggle="collapse", which isn't loaded
   anywhere on the site. Worse, that button's data-target=".find-box"
   doesn't even match the actual wrapper's class (.domain-search), so the
   toggle was broken twice over even before the missing-JS problem. Net
   effect: search was reachable only from the homepage. Forced permanently
   visible here instead of trying to repair a toggle nothing should have
   depended on, then restyled as a single pill-shaped bar with a search
   icon.
   position: sticky here does NOT survive scrolling (verified): .domain-search
   sits inside #masthead > .row > .site-branding, and none of those ancestors
   span the full page height, so the moment .site-branding itself scrolls out
   of view the "stuck" child leaves with it — sticky only holds an element
   inside the bounds of its own parent box, not the whole document. That's
   the actual "search isn't sticky" bug. position: fixed sidesteps the whole
   containing-block problem: it always pins to the viewport regardless of
   how tall (or short) the element it's nested in happens to be. */
.db-ui-active .domain-search,
.db-ui-active .find-box {
	display: block !important; float: none !important;
	position: static !important; top: auto !important; width: 100% !important;
	max-width: var(--db-max-content); margin: 0 auto; padding: var(--db-sp-3) var(--db-sp-4);
}
.db-ui-active .site-header .domain-search {
	/* top/left/right need !important too: the shared rule just above sets
	   "top: auto !important" for the static/in-flow case, and an !important
	   declaration always wins over a non-important one regardless of which
	   selector is more specific or comes later — confirmed live, this exact
	   fixed-position rule silently did nothing without it. */
	position: fixed !important; top: 0 !important; left: 0 !important; right: 0 !important;
	z-index: 400;
	background: var(--db-header-bg); -webkit-backdrop-filter: blur(10px); backdrop-filter: blur(10px);
	box-shadow: var(--db-shadow-sm);
	/* The hamburger toggle (db-mobilenav-block.php) is ALSO fixed, top:12px
	   right:12px, 46px square, on every page — reserve that corner so the
	   search field's own submit button doesn't render underneath it. */
	padding-right: 78px;
	/* Pinned to a fixed height instead of letting the search widget's own
	   content set it: the widget's default WordPress/theme spacing made
	   this render at 92px on non-home pages, not the ~70px this bar was
	   built around — body's own padding-top compensation below (also
	   70px) is what reserves room for it in normal flow, so any mismatch
	   between the two isn't just a wrong number, it's this translucent,
	   blurred bar overlapping and partly washing out the real header
	   directly underneath it for however many px they disagree by
	   (confirmed live: the masthead's logo showing faded through the
	   blur). Centering the form inside a fixed-height box keeps the
	   two numbers structurally equal instead of two guesses that can
	   drift apart again the next time the widget's markup changes. */
	height: 70px; box-sizing: border-box;
	display: flex !important; align-items: center; overflow: hidden;
}
.db-ui-active .site-header .domain-search .widget { margin: 0; width: 100%; }
.admin-bar .db-ui-active .site-header .domain-search { top: 46px !important; }
@media screen and (min-width: 783px) {
	.admin-bar .db-ui-active .site-header .domain-search { top: 32px !important; }
}
/* Fixed removes .domain-search from normal flow, so nothing pushes the
   content below it down anymore — every page needs that ~70px (the pill's
   own 46px input plus its var(--db-sp-3) padding top/bottom) reserved up
   top instead, or the fixed bar sits on top of the logo / hero.
   !important: a separate, pre-existing inline stylesheet (the CF7
   multi-step module's own <style> block, confirmed live) sets
   "body, html { padding: 0px !important }" — without matching it here this
   rule is silently discarded the same way the sticky-search fix above was. */
body.db-ui-active { padding-top: 70px !important; }
.admin-bar body.db-ui-active { padding-top: 116px !important; }
@media screen and (min-width: 783px) {
	.admin-bar body.db-ui-active { padding-top: 102px !important; }
}
/* The toggle buttons this replaces are dead weight now that search is
   always visible — one opened this now-permanently-open bar, the other
   (.filters_ic) points at a #secondary sidebar id that doesn't exist on
   this theme's listing templates. */
.db-ui-active .find-toggle { display: none !important; }
/* .find-box (search_id_mobile) is a second, identical search widget kept
   only for that same broken collapse toggle — with .domain-search forced
   permanently visible everywhere, showing this too means two search bars
   stacked on every single page. The site-wide enhancer script below
   already hides the second <form> it finds by content, but that only fires
   after JS runs and only touches the <form>, leaving this wrapper's own
   padding behind as an empty box. Hiding the whole wrapper outright removes
   both problems immediately, no JS required. */
.db-ui-active .find-box { display: none !important; }

/* Theme markup ("Have an unused Domain? Would you like to sell it?" +
   a stock photo, linking to Contact Us) — the owner does not buy domains
   from the public at this time, so this call-to-action doesn't apply and
   shouldn't be inviting submissions the business won't act on. Hidden
   outright wherever the theme places it, sitewide, rather than removed
   page-by-page. */
.db-ui-active .unusedDomain { display: none !important; }

/* Bootstrap's grid (.row / .col-md-*), which #masthead's markup depends on
   for its two-column layout, is not enqueued on ANY template on this site
   except the single-domain page (see db-domain-page-block.php) — confirmed
   by fetching the live homepage and an inner page: neither request loads
   bootstrap.min.css or the theme's style.css. Without it .row/.col-md-7/
   .col-md-5 are plain unstyled <div>s. Now that .domain-search floats free
   as a fixed bar and .find-box is hidden, #masthead's only remaining
   content is the logo — a flex row keeps that centered instead of relying
   on Bootstrap column math that was never actually there. */
.db-ui-active #masthead.site-header .row {
	display: flex; flex-wrap: wrap; align-items: center; margin: 0;
}
/* Front page only: the hero above #masthead already carries the brand
   (logo + nav), so the logo here would be a second one a few pixels below
   it. With the logo hidden and search/find-box/toggles already handled
   above, #masthead has no visible content left on the homepage — collapse
   it to nothing instead of leaving an empty bordered bar between the hero
   and the page content. */
.home.db-ui-active #masthead.site-header {
	background: transparent; border-bottom: none; padding: 0; min-height: 0;
}

/* ── Desktop header: logo + menu + search together, no hamburger ────────────
   Below 992px the fixed bar stays search-only and the hamburger drawer
   (db-mobilenav-block.php) is the real navigation, unchanged. At 992px+,
   db-ui-enhancer.js moves the theme's own logo and the #db-desktop-nav
   links (rendered server-side in db-mobilenav-block.php) into this same
   fixed bar, and the hamburger is hidden — a logo-only, menu-less header
   with just a search field read as broken on desktop, not minimal. */
.db-ui-active .site-header .domain-search {
	justify-content: center; gap: var(--db-sp-5);
}
.db-ui-active .site-header .domain-search .custom-logo-link {
	display: none; flex: 0 0 auto; align-items: center; line-height: 0;
}
.db-ui-active .site-header .domain-search .widget { flex: 1 1 auto; max-width: 420px; }
.db-ui-active .db-desktop-nav { display: none; }
@media (min-width: 992px) {
	.db-ui-active .site-header .domain-search { padding-right: var(--db-sp-5); justify-content: flex-start; }
	.db-ui-active .site-header .domain-search .custom-logo-link { display: flex; }
	.db-ui-active .site-header .domain-search .custom-logo-link img { height: auto; max-height: 38px; width: auto; }
	.db-ui-active .site-header .domain-search .widget { flex: 0 1 320px; max-width: 320px; margin-left: auto; }
	.db-ui-active .db-desktop-nav {
		display: flex; flex: 1 1 auto; justify-content: center;
	}
	.db-ui-active .db-desktop-nav ul {
		display: flex; align-items: center; gap: var(--db-sp-5);
		list-style: none; margin: 0; padding: 0;
	}
	.db-ui-active .db-desktop-nav a {
		color: var(--db-gray-700) !important; font-weight: 600; font-size: 14.5px;
		text-decoration: none !important; white-space: nowrap;
	}
	.db-ui-active .db-desktop-nav a:hover { color: var(--db-blue) !important; }
	/* The hamburger is redundant once the menu above is visible inline. */
	.db-ui-active .db-mnav-toggle { display: none !important; }
}

/* A domain's own sale page has one job — get the visitor to buy or make an
   offer on THIS domain — and the header search bar is the one exit path
   that competes with it, inviting a visitor mid-decision to go browse
   something else instead. Hidden on that template only; every other page
   (where search is the actual point) keeps it. The drawer/desktop-nav
   above is untouched, so Home / Browse Domains / etc. are still reachable. */
body.single-domain.db-ui-active .site-header .domain-search { display: none !important; }
body.single-domain.db-ui-active { padding-top: 0 !important; }
@media (min-width: 992px) {
	/* The logo (and, on desktop, the nav) still need to render somewhere
	   now that the bar they were moved into is hidden — db-ui-enhancer.js
	   detects body.single-domain and skips the move for this one template
	   instead, leaving the logo in its original spot in #masthead and the
	   nav appended there beside it. */
	body.single-domain.db-ui-active #masthead .db-desktop-nav { display: flex; margin-left: var(--db-sp-6); }
}

/* Homepage "Featured Top Domains" / "Newly Added" / "Latest Additions"
   section headings all carry a hardcoded style="float: left" (confirmed in
   the live markup, all three) with no clearing element after them — the
   theme's own "View All" link that would have sat to its right, floated,
   is commented out of the template on every one of them. Bootstrap's own
   CSS isn't loaded on this site (see above) so nothing ever clears the
   float either. Net effect: the domain-listing grid that immediately
   follows renders BESIDE the floated heading instead of below it, wrapping
   tight against its right edge and overflowing the viewport on mobile —
   the "heading crammed to the left with cards cut off on the right" bug.
   The float serves no purpose left in this markup, so it's neutralized
   outright rather than added to a clearfix everything else has to remember
   to use. */
.db-ui-active .page-title { float: none !important; clear: both; }

/* Checkout: payment-plan-setup ships its own header block
   (.header_billing > .inner_billing_logo) with a second copy of the exact
   same logo #masthead already renders above it on every page — two
   identical "Domain Brothers" logos stacked back-to-back, confirmed in the
   live markup. Same root cause as the #masthead fix above: it's built as
   a Bootstrap .row > .col-md-6/.col-md-6 (logo | "Questions? We're here to
   help" text) meant to sit side-by-side, but with no Bootstrap loaded to
   give those columns a width/float, they just stack — logo, full width,
   directly above the text. Hiding the redundant logo here (not
   #masthead's — that one is the only header on every other page too)
   removes the duplicate without touching the text column next to it. */
.db-ui-active .header_billing .inner_billing_logo { display: none !important; }
/* Now that real Bootstrap CSS is loaded (see below), this heading's plain
   browser-default size is replaced by Bootstrap's own fixed h1 size (36px)
   — confirmed live: at that size "Sales@DomainBrothers.com" (one unbroken
   word, an email link) runs a few px past the edge of a narrow phone
   viewport and is silently clipped by the site-wide overflow-x:hidden
   fix (db-mobilenav-block.php) rather than wrapping, with no scrollbar to
   hint at it. Sized down and given somewhere to break as a word if a
   narrower device ever repeats this. */
.db-ui-active .header_billing .ques_title h1 {
	font-size: clamp(18px, 5vw, 28px);
	overflow-wrap: break-word; word-break: break-word;
}

.db-ui-active header form,
.db-ui-active form.search-form,
.db-ui-active .widget_search form {
	display: flex; align-items: center; gap: var(--db-sp-2);
	max-width: 480px; margin: 0 auto;
}
.db-ui-active header form label,
.db-ui-active form.search-form label {
	flex: 1 1 auto; position: relative; display: block;
}
.db-ui-active header form input[type="text"],
.db-ui-active header form input[type="search"],
.db-ui-active form.search-form input[type="text"],
.db-ui-active form.search-form input[type="search"] {
	width: 100%; height: 46px; padding: 0 18px 0 42px;
	border: 1px solid var(--db-gray-200); border-radius: var(--db-r-pill);
	font-size: 15px; background: #fff;
	background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2' stroke-linecap='round'%3E%3Ccircle cx='11' cy='11' r='7'/%3E%3Cpath d='M21 21l-4.3-4.3'/%3E%3C/svg%3E");
	background-repeat: no-repeat; background-position: 16px center; background-size: 17px;
	transition: border-color var(--db-dur-fast) var(--db-ease), box-shadow var(--db-dur-fast) var(--db-ease);
}
.db-ui-active header form input[type="text"]:focus,
.db-ui-active header form input[type="search"]:focus,
.db-ui-active form.search-form input[type="text"]:focus,
.db-ui-active form.search-form input[type="search"]:focus {
	outline: none; border-color: var(--db-accent); box-shadow: 0 0 0 4px var(--db-focus-ring);
}
.db-ui-active header form input[type="submit"],
.db-ui-active header form button[type="submit"],
.db-ui-active form.search-form input[type="submit"] {
	flex: 0 0 auto; height: 46px; padding: 0 24px;
	background: var(--db-grad-navy); color: #fff;
	border: none; border-radius: var(--db-r-pill);
	font-size: 15px; font-weight: 600; cursor: pointer; white-space: nowrap;
}
@media (max-width: 480px) {
	.db-ui-active header form input[type="submit"],
	.db-ui-active header form button[type="submit"],
	.db-ui-active form.search-form input[type="submit"] {
		padding: 0 18px;
	}
}

/* "Featured Domains" + inline "View All": give the crammed inline link
   breathing room and a quieter treatment than the heading. */
.db-ui-active .entry-content h1 > a,
.db-ui-active .entry-content h2 > a,
.db-ui-active .entry-content h3 > a,
.db-ui-active h2 + a,
.db-ui-active a.db-view-all {
	margin-left: 14px; font-size: 14px; font-weight: 600;
	color: var(--db-blue) !important; text-decoration: none; white-space: nowrap;
	vertical-align: middle;
}

/* Replaces the mismatched trust-badge / service raster icons (a photo
   illustration, an emoji-style graphic and plain line art all side by
   side) — tagged by the enhancer JS below into one consistent circular
   badge, regardless of how large or oddly-shaped the original image was. */
.db-icon-badge {
	display: inline-flex; align-items: center; justify-content: center;
	width: 76px; height: 76px; border-radius: 50%; flex: 0 0 auto;
	background: linear-gradient(160deg, #0a1628 0%, #16305a 100%);
	box-shadow: 0 6px 16px rgba(10,22,40,.18);
	margin-bottom: 16px;
}
.db-icon-badge svg { width: 34px; height: 34px; color: #ffffff; }
/* Contact page's phone/email/social icons are small inline utility icons
   next to a text link, not a headline trust badge — the default size reads
   as oversized there. */
.cd-email-telephone-img .db-icon-badge,
.social-media .db-icon-badge {
	width: 38px; height: 38px; margin-bottom: 0;
}
.cd-email-telephone-img .db-icon-badge svg,
.social-media .db-icon-badge svg {
	width: 18px; height: 18px;
}

/* Homepage founder photos (built by the enhancer script above) */
.db-ui-active .db-founders-row {
	display: flex; justify-content: center; gap: var(--db-sp-8);
	margin: var(--db-sp-6) 0 var(--db-sp-8);
}
.db-ui-active .db-founder {
	display: flex; flex-direction: column; align-items: center; gap: var(--db-sp-2);
}
.db-ui-active .db-founder img {
	width: 84px; height: 84px; border-radius: 50%; object-fit: cover;
	box-shadow: var(--db-shadow-md); border: 3px solid #fff;
}
.db-ui-active .db-founder span {
	font-size: 14px; font-weight: 600; color: var(--db-navy);
}

/* Homepage "Welcome to Domain Brothers" — wrapped by the enhancer script
   (item 10) into its own .db-welcome-section so it reads as a distinct
   block instead of blending into the same canvas as "Why Users Choose" /
   "Our Services" right below it. A plain white panel, generous padding and
   a size jump on both the heading and the intro paragraph (17px read as
   noticeably small at the width this sits at) — the "look like Apple"
   ask translates concretely to: more air, bigger and bolder type, one
   clear focal statement instead of a paragraph competing with the founder
   photos for attention. */
/* The homepage listing column (.content-area) is float:left; the section
   container after it never cleared, so the whole Welcome panel and everything
   below rendered ON TOP of the Featured / Newly Added cards (a ~4,000px
   white block hiding the domain inventory). Found with a real-browser
   screenshot pass; clear the float. */
.db-ui-active .pageNewContent { clear: both; }
.db-ui-active .db-welcome-section {
	background: #fff; border-radius: 28px; box-shadow: var(--db-shadow-lg);
	padding: clamp(40px, 7vw, 72px) clamp(24px, 6vw, 64px);
	margin: var(--db-sp-8) 0 var(--db-sp-8); text-align: center;
}
.db-ui-active .db-welcome-section h2.wp-block-heading {
	font-size: clamp(32px, 5.5vw, 48px) !important;
	font-weight: 800 !important; letter-spacing: -0.03em !important;
	color: var(--db-navy) !important; margin: 0 0 var(--db-sp-5) !important;
}
.db-ui-active .db-welcome-section > p.has-text-align-center {
	font-size: clamp(18px, 2.2vw, 21px); line-height: 1.65; color: var(--db-gray-700);
	max-width: 680px; margin: 0 auto; font-weight: 400;
}
.db-ui-active .db-welcome-section .db-founders-row { margin: var(--db-sp-8) 0 0; }
.db-ui-active .db-welcome-section .db-founder img { width: 100px; height: 100px; }
.db-ui-active .db-welcome-section .db-founder span { font-size: 16px; }
@media (max-width: 600px) {
	.db-ui-active .db-welcome-section { border-radius: 20px; }
}
/* The heading immediately after this section ("Why Users Choose...") no
   longer needs to compete with the white panel above it for size — kept
   at the sitewide h2 scale, just given room to breathe. */
.db-ui-active .pageNewContent h2.wp-block-heading {
	font-size: clamp(28px, 7vw, 40px) !important;
}

/* /offer/ page trust steps (built by the enhancer script above) */
.db-ui-active .db-offer-steps {
	display: grid; grid-template-columns: 1fr; gap: var(--db-sp-5);
	margin: 0 0 var(--db-sp-8);
}
@media (min-width: 700px) {
	.db-ui-active .db-offer-steps { grid-template-columns: repeat(3, 1fr); }
}
.db-ui-active .db-offer-step {
	background: #fff; border: 1px solid var(--db-gray-100); border-radius: var(--db-r-lg);
	padding: var(--db-sp-5); box-shadow: var(--db-shadow-sm);
}
.db-ui-active .db-offer-step h4 { margin: 0 0 var(--db-sp-2); font-size: 17px; color: var(--db-navy); }
.db-ui-active .db-offer-step p { margin: 0; color: var(--db-gray-700); font-size: 14px; line-height: 1.55; }

/* "Why Users Choose Domain Brothers" — same stacked-list problem as Our
   Services below, same card-grid fix. Below the 3-up grid breakpoint this
   becomes a horizontal scroll-snap carousel (a peek of the next card, one
   swipe per card) instead of a tall single-column stack — the "use scroll
   or tabs wherever u can" request. */
.db-ui-active .icon_section {
	display: flex; flex-wrap: nowrap; gap: var(--db-sp-4);
	margin: var(--db-sp-8) calc(-1 * var(--db-sp-4)) var(--db-sp-8);
	padding: 4px var(--db-sp-4) 14px;
	overflow-x: auto; scroll-snap-type: x mandatory; -webkit-overflow-scrolling: touch;
	scrollbar-width: none;
}
.db-ui-active .icon_section::-webkit-scrollbar { display: none; }
.db-ui-active .iconBox { flex: 0 0 82%; scroll-snap-align: start; }
@media (min-width: 780px) {
	.db-ui-active .icon_section {
		display: grid; grid-template-columns: repeat(3, 1fr); gap: var(--db-sp-6);
		margin: var(--db-sp-8) 0; padding: 0; overflow: visible;
	}
	.db-ui-active .iconBox { flex: initial; }
}
.db-ui-active .iconBox {
	background: #fff; border-radius: var(--db-r-lg); padding: var(--db-sp-6);
	box-shadow: var(--db-shadow-sm); border: 1px solid var(--db-gray-100);
	transition: transform var(--db-dur-base) var(--db-ease), box-shadow var(--db-dur-base) var(--db-ease);
}
.db-ui-active .iconBox:hover { transform: translateY(-3px); box-shadow: var(--db-shadow-md); }
.db-ui-active .iconBox h4, .db-ui-active .iconBox h3 { margin: var(--db-sp-2) 0 var(--db-sp-2); font-size: 18px; }
.db-ui-active .iconBox p { color: var(--db-gray-700); margin: 0; }
.db-ui-active .iconBox:nth-child(1) .db-icon-badge { background: linear-gradient(160deg, #b45309 0%, #d97706 100%); }
.db-ui-active .iconBox:nth-child(2) .db-icon-badge { background: linear-gradient(160deg, #1d4fd7 0%, #2563eb 100%); }
.db-ui-active .iconBox:nth-child(3) .db-icon-badge { background: linear-gradient(160deg, #137a3e 0%, #1e9c54 100%); }

/* "Our Services": was six identical rows stacked one below the other, all
   the way down the homepage — a long scroll of near-duplicate blocks with
   no visual distinction between them. Turned into a proper card grid with
   a distinct accent color per card (drawn from the existing palette plus
   two complementary tones, not six random colors) so each service reads
   as its own thing at a glance instead of one undifferentiated list. */
.db-ui-active .service_section {
	display: flex; flex-wrap: nowrap; gap: var(--db-sp-4);
	margin: var(--db-sp-8) calc(-1 * var(--db-sp-4)) var(--db-sp-8);
	padding: 4px var(--db-sp-4) 14px;
	overflow-x: auto; scroll-snap-type: x mandatory; -webkit-overflow-scrolling: touch;
	scrollbar-width: none;
}
.db-ui-active .service_section::-webkit-scrollbar { display: none; }
.db-ui-active .serviceBox { flex: 0 0 82%; scroll-snap-align: start; }
/* flex-wrap + justify-content:center rather than a fixed-track grid: the
   card count here isn't always a clean multiple of the column count (one
   card was removed sitewide elsewhere in this file, leaving 5 — an odd
   number against 3 columns), and a grid's unfilled tracks on a partial
   last row stay put on the left, reading as a lopsided 3-then-2 layout.
   Flex-wrap simply runs out of row and starts a new one, and centering
   that new row costs nothing when it happens to be full anyway. */
@media (min-width: 640px) {
	.db-ui-active .service_section {
		display: flex; flex-wrap: wrap; justify-content: center; gap: var(--db-sp-6);
		margin: var(--db-sp-8) 0; padding: 0; overflow: visible;
	}
	.db-ui-active .serviceBox { flex: 0 1 calc(50% - var(--db-sp-6) / 2); }
}
@media (min-width: 980px) {
	.db-ui-active .serviceBox { flex-basis: calc(33.333% - var(--db-sp-6) * 2 / 3); }
}
.db-ui-active .serviceBox {
	background: #fff; border-radius: var(--db-r-lg); padding: var(--db-sp-6);
	box-shadow: var(--db-shadow-sm); border: 1px solid var(--db-gray-100);
	transition: transform var(--db-dur-base) var(--db-ease), box-shadow var(--db-dur-base) var(--db-ease);
}
.db-ui-active .serviceBox:hover { transform: translateY(-3px); box-shadow: var(--db-shadow-md); }
.db-ui-active .serviceBox h4, .db-ui-active .serviceBox h3 { margin: var(--db-sp-2) 0 var(--db-sp-2); font-size: 18px; }
.db-ui-active .serviceBox p { color: var(--db-gray-700); margin: 0; }
.db-ui-active .serviceBox .db-service-learnmore {
	display: inline-block; margin-top: var(--db-sp-4); font-size: 14px; font-weight: 600;
	color: var(--db-blue) !important; text-decoration: none !important;
}
.db-ui-active .serviceBox .db-service-learnmore:hover { text-decoration: underline !important; }
.db-ui-active .serviceBox:nth-child(1) .db-icon-badge { background: linear-gradient(160deg, #0a1628 0%, #16305a 100%); }
.db-ui-active .serviceBox:nth-child(2) .db-icon-badge { background: linear-gradient(160deg, #137a3e 0%, #1e9c54 100%); }
.db-ui-active .serviceBox:nth-child(3) .db-icon-badge { background: linear-gradient(160deg, #1d4fd7 0%, #2563eb 100%); }
.db-ui-active .serviceBox:nth-child(4) .db-icon-badge { background: linear-gradient(160deg, #0e6f78 0%, #14939f 100%); }
.db-ui-active .serviceBox:nth-child(5) .db-icon-badge { background: linear-gradient(160deg, #4338ca 0%, #6d28d9 100%); }
.db-ui-active .serviceBox:nth-child(6) .db-icon-badge { background: linear-gradient(160deg, #b45309 0%, #d97706 100%); }

/* Domain price-table actions: tagged by the enhancer JS below. Flat,
   solid-fill pills (no lift-on-hover shadow trick) — a plain color/opacity
   change on hover and press reads calmer and more deliberate than a
   shadow+translate hover, closer to how a system-native pill button
   behaves. The theme's own markup wraps the button text in a nested
   <span class="badge-offer badge ad-cart">/<span class="badge-offer badge">
   (a leftover Bootstrap "badge" class) — now that bootstrap.min.css loads
   site-wide, its default .badge{background:#333} skin was painting a
   second, smaller gray pill inside this one on every page that doesn't
   also load the theme's own style.css to override it (confirmed live:
   only the single-domain template and /our-services/ load that file).
   Neutralized below so only the one pill this CSS draws is ever visible. */
.db-ui-active a.db-act-buy {
	display: inline-flex; align-items: center; justify-content: center;
	padding: 10px 20px; margin-left: 10px;
	background: var(--db-navy); color: #fff !important;
	border-radius: 980px; font-size: 14px; font-weight: 600;
	text-decoration: none !important; white-space: nowrap;
	transition: background var(--db-dur-fast) var(--db-ease), opacity var(--db-dur-fast) var(--db-ease);
}
.db-ui-active a.db-act-buy:hover { background: #16305a; }
.db-ui-active a.db-act-buy:active { opacity: 0.7; }
.db-ui-active a.db-act-offer {
	display: inline-flex; align-items: center; justify-content: center;
	padding: 9px 19px; margin-left: 10px;
	background: var(--db-gray-100); color: var(--db-navy) !important;
	border: none; border-radius: 980px; font-size: 14px; font-weight: 600;
	text-decoration: none !important; white-space: nowrap;
	transition: background var(--db-dur-fast) var(--db-ease), opacity var(--db-dur-fast) var(--db-ease);
}
.db-ui-active a.db-act-offer:hover { background: var(--db-gray-200); }
.db-ui-active a.db-act-offer:active { opacity: 0.7; }
.db-ui-active a.db-act-buy .badge,
.db-ui-active a.db-act-offer .badge,
.db-ui-active a.db-act-buy .badge-offer,
.db-ui-active a.db-act-offer .badge-offer {
	background: transparent !important; color: inherit !important;
	padding: 0 !important; margin: 0 !important; border-radius: 0 !important;
	font: inherit !important; display: inline !important; float: none !important;
	min-width: 0 !important;
}
.db-ui-active td .db-price-strong { font-weight: 800; color: var(--db-navy); font-variant-numeric: tabular-nums; }

/* Front page only: hide the theme's duplicate logo (the hero already
   carries the brand). Keep the header search usable. */
.home.db-ui-active .custom-logo-link,
.home.db-ui-active .site-header .custom-logo { display: none !important; }

/* Domain listing page hero: #main (id + class, so it normally beats the
   soft-canvas rule on specificity alone — but that rule targets it by ID
   too, and rules of equal specificity for the same property fall back to
   source order) sits INSIDE the dark hero banner (#primary.banner_bg,
   fixed above), yet it still matched the sitewide "soft blue canvas on
   every page" rule above and painted a light background over nearly the
   entire hero — confirmed live: "Present your best offer" and the
   "get this domain" trust icons are styled by the theme as white text for
   a dark backdrop, and with #main's own light canvas painted on top of
   #primary between them, that white text was reading as barely-visible
   pale-on-pale. Scoped strictly to when #main is actually inside
   .banner_bg, so every other page's #main keeps the soft canvas exactly as
   it already had it. */
.db-ui-active .banner_bg #main,
.db-ui-active .banner_bg .site-main { background: transparent; }

/* Domain listing page footer: style.css (enqueued only on this template)
   defines .footer-top with a bright brand-green background — presumably
   meant to be a payment-icons accent strip, but on its own, next to
   nothing else on the page in that color, it reads as a jarring, out-of-
   place green bar. Every other page's footer stays navy (matching
   the rest of the design) since style.css isn't loaded there and this
   class isn't present; kept the same navy here for consistency instead of
   carrying over a leftover brand color from before the redesign.
   .ft_contant is a second, EMPTY, position:absolute div using the exact
   same green (confirmed live: fixing .footer-top alone left it fully
   intact, since it's a separate box painted on top, not a background of
   .footer-top itself) — same leftover color, same fix. */
.db-ui-active .footer-top,
.db-ui-active .ft_contant { background: #0a1628 !important; }

/* ==========================================================================
   10b. BELOW-HERO — section rhythm + domain listing cards + decor
   ========================================================================== */

/* Soft blue canvas on EVERY front-end page (home, About, Contact, all CMS
   pages, search, domain listing/single, buy, offer). This is purely a
   background-color change — no layout/structure is touched elsewhere.
   Also set on <body> itself, one shade deeper: #primary/.site-main etc.
   only ever span their own content height, so on a short page (or one
   where a child's margin collapses oddly) the canvas ran out before the
   viewport did, leaving a plain white strip below/beside it — reported
   live as "part of the page is blue, part is white". Body's copy is the
   permanent floor colour under everything; nothing can show through past
   it because it has no parent to run out of. */
body.db-ui-active {
	background: linear-gradient(180deg, #e9f0fb 0%, #dfe9fa 100%);
}
.db-ui-active #primary,
.db-ui-active .site-content,
.db-ui-active .content-area,
.db-ui-active #main,
.db-ui-active .site-main {
	background: linear-gradient(180deg, #f0f5fc 0%, #e6eefb 100%);
}
/* Section headings */
.db-ui-active h2 {
	color: var(--db-navy); letter-spacing: -0.02em;
}

/* ── CMS / content pages: centered white "sheet" on the blue canvas ──────────
   Applies to regular pages (About, Contact, service pages, FAQs, Our Team,
   policies) — NOT the homepage (own design) and NOT functional pages
   (search / domain / buy / offer) which the owner asked to keep as color-only. */
body.page:not(.home) .db-ui-active #main.site-main,
body.page:not(.home).db-ui-active #main.site-main {
	max-width: 900px;
	margin: clamp(28px, 5vw, 56px) auto;
	background: #ffffff;
	border: 1px solid #e4ecf7;
	border-radius: 18px;
	padding: clamp(26px, 5vw, 60px);
	box-shadow: 0 1px 2px rgba(8,23,58,.05), 0 14px 44px rgba(8,23,58,.07);
}
/* On mobile that centered "sheet" reads as a narrow column floating
   inside a wider, mostly-empty blue frame — the sheet's own side margins
   stack on top of #primary/#main's Bootstrap gutters (the same
   compounding-padding issue fixed on the homepage), leaving very little
   actual width for the card once every layer's margin/padding/border is
   added up. Below the breakpoint where that stacking starts costing real
   room, the "sheet" drops its own border/shadow/rounding/margin and
   spans the full width instead, keeping only a single comfortable inner
   padding — content still gets a clean paper background, it just isn't
   trying to also look like a card floating on a canvas when there's no
   room to read as one. */
@media (max-width: 768px) {
	body.page:not(.home) .db-ui-active #main.site-main,
	body.page:not(.home).db-ui-active #main.site-main {
		max-width: 100%;
		margin: 0;
		border-left: none; border-right: none; border-radius: 0;
		box-shadow: none;
		padding: 28px var(--db-sp-6);
	}
	/* Same compounding-gutter fix as the homepage (#page/#content/#primary
	   each still carry their own unconditional Bootstrap gutter now that
	   bootstrap.min.css loads site-wide), applied everywhere the sheet
	   above doesn't already absorb it. Mobile-only: some templates put an
	   actual sidebar next to #primary on desktop, and removing its half
	   of that gutter there would narrow the visible gap between the two
	   columns — not a concern once they've already stacked full-width on
	   mobile, which is the only place this was reported. */
	.db-ui-active #page.container,
	.db-ui-active #primary.content-area {
		padding-left: 0; padding-right: 0;
	}
	.db-ui-active #content.site-content.row {
		margin-left: 0; margin-right: 0; padding-left: 0; padding-right: 0;
	}
}
body.page:not(.home) .entry-title {
	margin-top: 0; margin-bottom: 18px;
	font-size: clamp(28px, 4.5vw, 44px); color: var(--db-navy);
	letter-spacing: -0.03em; text-wrap: balance;
}
/* Comfortable prose inside the sheet */
body.page:not(.home) .entry-content { max-width: 100%; font-size: 16px; }
body.page:not(.home) .entry-content > h2 { margin: 38px 0 14px; padding-top: 6px; }
body.page:not(.home) .entry-content > h3 { margin: 26px 0 8px; color: var(--db-navy); }
body.page:not(.home) .entry-content p { margin: 0 0 16px; line-height: 1.7; color: #334155; }
body.page:not(.home) .entry-content ul li,
body.page:not(.home) .entry-content ol li { margin: 6px 0; line-height: 1.65; color: #334155; }
body.page:not(.home) .entry-content a { color: var(--db-blue); }
body.page:not(.home) .entry-content img { border-radius: 12px; }
/* Numbered "How We Work" style steps read as a subtle divided list */
body.page:not(.home) .entry-content > h3 + p { margin-bottom: 20px; }

/* .cta_box (style.css, the theme's own dark closing-CTA panel used on
   Services/About/etc.) sets its own white text on a dark navy-teal
   background — but the generic ".entry-content p{color:#334155}" /
   ".entry-content a{color:var(--db-blue)}" rules just above it happen to
   win that fight: same class-count (3 each), and CSS specificity breaks a
   class-count tie by comparing type-selector count next, where "body p"/
   "body a" (2 types) beats the theme's own class-only selector (0 types)
   — regardless of which rule was written more narrowly for the job.
   Confirmed live: near-black text on a near-black box, and the "Contact
   Us Now" button rendered in the same blue every other body link uses
   instead of the white the button's own green background needs. */
.db-ui-active .cta_box .cta_heading,
.db-ui-active .cta_box .cta_para { color: #fff !important; }
.db-ui-active .cta_box .cta_cstm_btn { color: #fff !important; text-decoration: none !important; }

/* Domain listing card grid (built from the theme's tables by the enhancer) */
.db-domain-grid {
	display: grid; grid-template-columns: repeat(auto-fill, minmax(max(280px, calc((100% - 32px) / 3)), 1fr));
	gap: 16px; margin: 22px 0 8px;
}
.db-domain-card {
	position: relative; display: flex; flex-direction: column; gap: 14px;
	background: #ffffff; border: 1px solid #e4ecf7; border-radius: 16px;
	padding: 20px 20px 18px;
	box-shadow: 0 1px 2px rgba(8,23,58,.05), 0 10px 30px rgba(8,23,58,.06);
	transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
	overflow: hidden;
}
.db-domain-card::before {
	content: ""; position: absolute; inset: 0 0 auto 0; height: 4px;
	background: linear-gradient(90deg, #2563eb, #4f9cf9);
	opacity: 0; transition: opacity 0.18s ease;
}
.db-domain-card:hover { transform: translateY(-4px); box-shadow: 0 6px 14px rgba(8,23,58,.10), 0 20px 44px rgba(8,23,58,.14); border-color: #cfe0f7; }
.db-domain-card:hover::before { opacity: 1; }
.db-domain-card__mono {
	display: flex; align-items: center; justify-content: center;
	width: 42px; height: 42px; border-radius: 12px; flex: 0 0 auto;
	color: #fff; font-weight: 700; font-size: 17px; font-family: var(--db-font);
}
.db-domain-card__name {
	font-size: 19px; font-weight: 700; color: var(--db-navy); word-break: break-word;
	text-decoration: none; line-height: 1.25;
}
.db-domain-card__name:hover { color: var(--db-blue); }
.db-domain-card__row { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-top: auto; }
.db-domain-card__price {
	font-size: 20px; font-weight: 800; color: var(--db-navy); font-variant-numeric: tabular-nums;
}
.db-domain-card__price--offer { font-size: 14px; font-weight: 600; color: #64748b; }
.db-domain-card__pricewrap { display: flex; flex-direction: column; gap: 2px; }
.db-domain-card__mo { font-size: 12px; font-weight: 600; color: #137a3e; }
/* Homepage: three columns of 21 cards made a ~4,000px page. Show 8 per column;
   the rest are one click away on /all-domains/. */
.home .db-domain-grid .db-domain-card:nth-child(n+9) { display: none; }
.db-view-all { display: inline-block; margin: 12px 0 4px; font-weight: 700; color: var(--db-blue, #1857e0); text-decoration: none; }
.db-domain-card .db-act-buy,
.db-domain-card .db-act-offer { margin-left: 0; }

/* Decorative floating domain/web motifs (subtle, blue on the light canvas) */
.db-decor { position: absolute; inset: 0; overflow: hidden; pointer-events: none; z-index: 0; }
.db-decor span {
	position: absolute; font-weight: 800; color: #2563eb; opacity: 0.06;
	font-family: var(--db-font); user-select: none; will-change: transform;
}
.home.db-ui-active #primary,
.home.db-ui-active .site-content,
.home.db-ui-active .content-area { position: relative; }
.home.db-ui-active .site-content > * { position: relative; z-index: 1; }
@media (prefers-reduced-motion: reduce) {
	.db-domain-card { transition: none; }
	.db-decor span { transition: none !important; }
}

/* ==========================================================================
   11. MOBILE
   ========================================================================== */
@media (max-width: 768px) {
	.db-ui-active .site-content,
	.db-ui-active .entry-content { padding-left: var(--db-sp-4); padding-right: var(--db-sp-4); }
	.db-ui-active h1 { font-size: clamp(24px, 7vw, 36px); }
	.db-ui-active h2 { font-size: clamp(20px, 5vw, 28px); }
	.db-ui-active .site-header img, .db-ui-active header img { max-height: 44px; }
	.db-ui-active th, .db-ui-active td { padding: 10px 10px; }
	.db-ui-active a.db-act-buy, .db-ui-active a.db-act-offer { padding: 7px 13px; font-size: 13px; margin-left: 6px; }
}
@media (max-width: 480px) {
	.db-ui-active .site-content,
	.db-ui-active .entry-content { padding-left: var(--db-sp-3); padding-right: var(--db-sp-3); }

	/* Domain listing cards: 2 per row instead of one wide column filling
	   the whole screen — reads as a shopping grid rather than a single-file
	   list. Price and the Buy Now/Make an Offer button no longer fit side
	   by side at this width, so they stack, with the button spanning the
	   card's full width as one clear tap target instead of shrinking down
	   to squeeze in next to the price. */
	.db-ui-active .db-domain-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; }
	.db-ui-active .db-domain-card { padding: 14px 12px 12px; gap: 8px; }
	.db-ui-active .db-domain-card__mono { width: 34px; height: 34px; font-size: 14px; border-radius: 10px; }
	.db-ui-active .db-domain-card__name { font-size: 15px; }
	.db-ui-active .db-domain-card__row { flex-direction: column; align-items: stretch; gap: 8px; }
	.db-ui-active .db-domain-card__price,
	.db-ui-active .db-domain-card__price--offer { font-size: 15px; }
	.db-ui-active .db-domain-card .db-act-buy,
	.db-ui-active .db-domain-card .db-act-offer {
		width: 100%; justify-content: center; padding: 9px 12px; font-size: 13.5px;
	}
}

/* ==========================================================================
   12. BROWSE-BY TABS — sidebar "By TLD / By Characters / By Numeric"
   (built by the enhancer script above from three stacked tables)
   ========================================================================== */
.db-ui-active .db-browse-tabs {
	background: #fff; border: 1px solid var(--db-gray-100); border-radius: var(--db-r-lg);
	box-shadow: var(--db-shadow-sm); padding: var(--db-sp-4); margin: var(--db-sp-6) 0;
}
.db-ui-active .db-browse-tabbar {
	display: flex; gap: var(--db-sp-2); margin-bottom: var(--db-sp-4);
	overflow-x: auto; scrollbar-width: none;
}
.db-ui-active .db-browse-tabbar::-webkit-scrollbar { display: none; }
.db-ui-active .db-browse-tab {
	flex: 0 0 auto; padding: 8px 16px; font-size: 13px; font-weight: 600;
	color: var(--db-gray-700); background: var(--db-gray-50); border: 1px solid var(--db-gray-200);
	border-radius: var(--db-r-pill); cursor: pointer; white-space: nowrap;
	transition: background var(--db-dur-base) var(--db-ease), color var(--db-dur-base) var(--db-ease),
	            border-color var(--db-dur-base) var(--db-ease);
}
.db-ui-active .db-browse-tab:hover { border-color: var(--db-blue); color: var(--db-blue); }
.db-ui-active .db-browse-tab.is-active { background: var(--db-grad-navy); border-color: transparent; color: #fff; }
.db-ui-active .db-browse-panel { display: none; }
.db-ui-active .db-browse-panel.is-active { display: block; }
/* The heading span ("By TLD ") is now redundant — its text became the tab
   label above. */
.db-ui-active .db-browse-panel > span { display: none; }
/* Browse tiles: a clean two-column grid whatever the table markup, links always readable. */
.db-ui-active .db-browse-panel table, .db-ui-active .db-browse-panel tbody { display: block; width: 100%; }
.db-ui-active .db-browse-panel tbody { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
.db-ui-active .db-browse-panel tr { display: contents; }
.db-ui-active .db-browse-panel td { display: block; width: auto !important; }
.db-ui-active .db-browse-panel td:empty { display: none; }
.db-ui-active .db-browse-panel td[colspan="12"] { grid-column: 1 / -1; }
.db-ui-active .db-browse-panel td a { color: #0f172a !important; }
.db-ui-active .db-browse-panel table { margin: 0; }

/* ==========================================================================
   13. HOME LISTING TABS — "Featured Top Domains" / "Newly Added"
   (built by the enhancer script above from two stacked homepage columns)
   ========================================================================== */
/* #page (Bootstrap .container), #content (.row), and #primary (Bootstrap
   .col-lg-9/.col-md-8/.col-sm-12) each carry their own unconditional
   15px left/right gutter now that bootstrap.min.css loads site-wide —
   Bootstrap 3's grid applies that gutter padding to every col-* class at
   every viewport, only the width/float rules are breakpoint-gated. Three
   of those gutters stacked (plus .row's own negative margins fighting
   them unevenly) left roughly 30-40px of dead space down each side of
   this tab section below the hero, on top of a visible seam where
   #page's own (unstyled) white background showed between the hero and
   the blue canvas beneath it. Neutralized on the homepage specifically —
   every other page still needs Bootstrap's grid math for its own layout
   (the header row, the checkout columns, etc.) — and replaced with one
   single, consistent gutter on #main itself, matching the same 24px the
   hero above already uses, so the two sections read as one continuous
   layout instead of a narrower box floating inside a wider one. */
.home.db-ui-active #page.container,
.home.db-ui-active #primary.content-area {
	padding-left: 0; padding-right: 0;
}
.home.db-ui-active #content.site-content.row {
	margin-left: 0; margin-right: 0; padding-left: 0; padding-right: 0;
}
.home.db-ui-active #main.homepage-listing > .row {
	margin-left: 0; margin-right: 0;
}
.home.db-ui-active #main.site-main {
	padding-left: var(--db-sp-6); padding-right: var(--db-sp-6);
}
/* This row originally held three equal Bootstrap col-lg-4 columns
   (Featured, Newly Added, the trust-badge/browse-by-TLD sidebar) that
   sat side by side on desktop. Merging the first two into one full-width
   .db-home-tabs block (above) left the third — still col-lg-4, since it
   isn't a domain listing and the enhancer script never touches it — as
   an orphaned 33%-wide box on its own line below, with nothing beside
   it: on a wide screen that reads as a small floating card next to a
   large dead patch of empty canvas. Turning the row into a flex
   container puts .db-home-tabs and that remaining sidebar column back
   side by side, same as the original 3-column intent, just with the two
   domain lists now sharing one wider slot instead of two narrower ones. */
@media (min-width: 992px) {
	.home.db-ui-active #main.homepage-listing > .row {
		display: flex; align-items: flex-start; gap: var(--db-sp-8);
	}
	.home.db-ui-active #main.homepage-listing > .row > .db-home-tabs {
		flex: 1 1 auto; min-width: 0;
	}
	.home.db-ui-active #main.homepage-listing > .row > .col-lg-4 {
		flex: 0 0 320px; width: 320px; float: none;
	}
}
.db-ui-active .db-home-tabs { width: 100%; margin: var(--db-sp-8) 0 var(--db-sp-6); }
.db-ui-active .db-home-tabbar {
	display: flex; gap: var(--db-sp-3); margin-bottom: var(--db-sp-5);
	overflow-x: auto; scrollbar-width: none;
}
.db-ui-active .db-home-tabbar::-webkit-scrollbar { display: none; }
.db-ui-active .db-home-tab {
	flex: 0 0 auto; padding: 11px 22px; font-size: 15px; font-weight: 600;
	color: var(--db-gray-700); background: var(--db-gray-50); border: 1px solid var(--db-gray-200);
	border-radius: 980px; cursor: pointer; white-space: nowrap;
	transition: background var(--db-dur-base) var(--db-ease), color var(--db-dur-base) var(--db-ease),
	            border-color var(--db-dur-base) var(--db-ease);
}
.db-ui-active .db-home-tab:hover { border-color: var(--db-blue); color: var(--db-blue); }
.db-ui-active .db-home-tab.is-active { background: var(--db-navy); border-color: transparent; color: #fff; }
.db-ui-active .db-home-panel { display: none; width: 100%; }
.db-ui-active .db-home-panel.is-active { display: block; }
/* Header row: tabs left; View all and the List/Grid switch right (2026-11). */
.db-ui-active .db-home-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px 24px; margin: 0 0 22px; padding: 0 0 18px; border-bottom: 1px solid #e4e7ec; }
.db-ui-active .db-home-head .db-home-tabbar { margin: 0; }
.db-ui-active .db-home-tools { display: flex; align-items: center; gap: 18px; margin-left: auto; }
html body.db-ui-active .db-home-tools .db-viewbar { margin: 0; }
html body.db-ui-active a.db-home-viewall { display: inline-flex; align-items: center; gap: 6px; min-height: 44px; padding: 0 4px; color: #0f1b2d !important; font-size: 15px; font-weight: 700; text-decoration: underline !important; text-decoration-color: #b5e61d !important; text-decoration-thickness: 3px !important; text-underline-offset: 6px; white-space: nowrap; }
html body.db-ui-active a.db-home-viewall:hover { text-decoration-color: #0f1b2d !important; }
.db-ui-active .db-home-panel .View-all { display: none; }
@media (max-width: 640px) { .db-ui-active .db-home-tools { width: 100%; justify-content: space-between; margin-left: 0; } }
.home.db-ui-active .db-home-tabs { margin-top: 0; }
@media (min-width: 992px) { html body.home.db-ui-active #main.homepage-listing > .row > .col-lg-4 { margin-top: 0 !important; padding-top: 0 !important; } }

/* ==========================================================================
   14. LIVE NEWS FEED — /news/ (db-news-block.php)
   ========================================================================== */
.db-ui-active .db-news-live {
	margin: 0 0 var(--db-sp-8); padding-bottom: var(--db-sp-6);
	border-bottom: 1px solid var(--db-gray-200);
}
.db-ui-active .db-news-live-heading {
	font-size: clamp(20px, 3vw, 26px); margin: 0 0 var(--db-sp-5); color: var(--db-navy);
}
.db-ui-active .db-news-grid {
	display: grid; grid-template-columns: repeat(auto-fill, minmax(max(280px, calc((100% - 48px) / 3)), 1fr));
	gap: var(--db-sp-5);
}
/* Each card is a single <button> (see db_render_news()) so the whole card —
   image, title, excerpt — is one click target that opens the on-site
   preview in db-ui-enhancer.js rather than navigating off-site. The one
   real external link lives inside that preview, not here. */
.db-ui-active .db-news-card__trigger {
	display: flex; flex-direction: column; width: 100%; text-align: left;
	background: var(--db-surface); border: 1px solid var(--db-gray-200); border-radius: var(--db-r-lg);
	padding: var(--db-sp-5); box-shadow: var(--db-shadow-sm); cursor: pointer;
	font-family: inherit; color: inherit;
	transition: transform var(--db-dur-base) var(--db-ease), box-shadow var(--db-dur-base) var(--db-ease);
}
.db-ui-active .db-news-card__trigger:hover {
	transform: translateY(-2px); box-shadow: var(--db-shadow-lg);
}
.db-ui-active .db-news-thumb {
	display: block; margin: calc(var(--db-sp-5) * -1) calc(var(--db-sp-5) * -1) var(--db-sp-4);
	aspect-ratio: 16 / 9; overflow: hidden; border-radius: var(--db-r-lg) var(--db-r-lg) 0 0;
	background: var(--db-gray-100);
}
.db-ui-active .db-news-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
.db-ui-active .db-news-title {
	display: block; font-size: 16px; font-weight: 700; line-height: 1.35; color: var(--db-navy);
}
.db-ui-active .db-news-card__trigger:hover .db-news-title { color: var(--db-blue); }
.db-ui-active .db-news-meta {
	display: flex; gap: var(--db-sp-3); flex-wrap: wrap; font-size: 12px;
	color: var(--db-gray-500); margin: var(--db-sp-2) 0 var(--db-sp-3);
}
.db-ui-active .db-news-source { font-weight: 600; }
.db-ui-active .db-news-excerpt { display: block; font-size: 14px; color: var(--db-gray-700); line-height: 1.55; flex: 1; margin: 0 0 var(--db-sp-4); }
.db-ui-active .db-news-readmore { font-size: 14px; font-weight: 600; color: var(--db-blue); }
.db-ui-active .db-news-card__trigger:hover .db-news-readmore { text-decoration: underline; }

/* On-site preview modal that a card click opens (built once by
   db-ui-enhancer.js, reused for every card). */
.db-ui-active .db-news-modal-scrim {
	position: fixed; inset: 0; z-index: 10000; background: rgba(8,16,32,.6);
	display: flex; align-items: center; justify-content: center; padding: var(--db-sp-5);
	opacity: 0; visibility: hidden; transition: opacity .2s ease;
}
.db-ui-active .db-news-modal-scrim.is-open { opacity: 1; visibility: visible; }
.db-ui-active .db-news-modal {
	background: var(--db-surface); border-radius: var(--db-r-lg); max-width: 620px; width: 100%;
	max-height: 88vh; overflow-y: auto; box-shadow: 0 20px 60px rgba(8,16,32,.35);
	transform: translateY(12px); transition: transform .2s ease;
}
.db-ui-active .db-news-modal-scrim.is-open .db-news-modal { transform: translateY(0); }
.db-ui-active .db-news-modal-close {
	position: absolute; top: var(--db-sp-4); right: var(--db-sp-4); width: 34px; height: 34px;
	border-radius: 50%; border: none; background: rgba(0,0,0,.45); color: #fff; font-size: 18px;
	line-height: 1; cursor: pointer; z-index: 1;
}
.db-ui-active .db-news-modal-img { width: 100%; aspect-ratio: 16/9; object-fit: cover; display: block;
	border-radius: var(--db-r-lg) var(--db-r-lg) 0 0; background: var(--db-gray-100); }
.db-ui-active .db-news-modal-body { padding: var(--db-sp-6); position: relative; }
.db-ui-active .db-news-modal-title { font-size: clamp(20px, 3vw, 24px); font-weight: 700; color: var(--db-navy); margin: 0 0 var(--db-sp-3); line-height: 1.3; }
.db-ui-active .db-news-modal-excerpt { font-size: 15px; line-height: 1.65; color: var(--db-gray-700); margin: 0 0 var(--db-sp-5); }
.db-ui-active .db-news-modal-link {
	display: inline-flex; align-items: center; gap: 6px; font-weight: 700; font-size: 14px;
	color: #fff !important; background: var(--db-navy); padding: 10px 18px; border-radius: var(--db-r-pill);
	text-decoration: none !important;
}
.db-ui-active .db-news-modal-link:hover { background: var(--db-blue); }
.db-ui-active .db-news-modal-note { font-size: 12px; color: var(--db-gray-500); margin-top: var(--db-sp-3); }

/* ==========================================================================
   14b. BREADCRUMBS (db-breadcrumbs-block.php)
   ========================================================================== */
.db-ui-active .db-breadcrumbs { margin: 0 0 var(--db-sp-5); }
.db-ui-active .db-breadcrumbs ol {
	display: flex; flex-wrap: wrap; align-items: center; gap: var(--db-sp-2);
	list-style: none; margin: 0; padding: 0; font-size: 13px;
}
.db-ui-active .db-breadcrumbs li { display: flex; align-items: center; gap: var(--db-sp-2); }
.db-ui-active .db-breadcrumbs li:not(:first-child)::before {
	content: ''; width: 5px; height: 5px; border-top: 1.5px solid var(--db-gray-300);
	border-right: 1.5px solid var(--db-gray-300); transform: rotate(45deg);
}
.db-ui-active .db-breadcrumbs a { color: var(--db-gray-500); text-decoration: none; }
.db-ui-active .db-breadcrumbs a:hover { color: var(--db-blue); text-decoration: underline; }
.db-ui-active .db-breadcrumbs span[aria-current] { color: var(--db-gray-700); font-weight: 600; }
/* On the CMS "sheet" pages the sheet's own padding already sits the
   breadcrumb comfortably inside it; on everything else (domain, category,
   news, all-domains) #main renders full-width, so the trail needs its own
   inline gutter to line up with the H1/content below rather than pinning
   to the very edge. */
body.page:not(.home) .db-ui-active .db-breadcrumbs { margin-bottom: var(--db-sp-6); }
body:not(.page):not(.home) .db-ui-active .db-breadcrumbs,
.single-domain.db-ui-active .db-breadcrumbs {
	padding: var(--db-sp-4) var(--db-sp-6) 0;
}
@media (max-width: 768px) {
	body:not(.page):not(.home) .db-ui-active .db-breadcrumbs,
	.single-domain.db-ui-active .db-breadcrumbs { padding: var(--db-sp-3) var(--db-sp-4) 0; }
	.db-ui-active .db-breadcrumbs ol { font-size: 12px; }
}

/* ==========================================================================
   14c. DOMAIN ARCHIVES (/all-domains/, /domain-category/*) — page header +
   sidebar polish. The theme's own .page-title is a 20px line with no
   breathing room, and the "By TLD" / "By Characters" / "By Numeric" /
   payment-icons sidebar sections are plain unstyled boxes — both read as
   an unfinished page even though the domain cards themselves (styled
   above) don't.
   ========================================================================== */
.db-ui-active .page-header {
	padding: var(--db-sp-6) 0; margin-bottom: var(--db-sp-6) !important;
	border-bottom: 1px solid var(--db-gray-200);
}
.db-ui-active .page-header .page-title {
	font-size: clamp(26px, 4vw, 36px) !important; font-family: inherit !important;
	color: var(--db-navy) !important; font-weight: 800 !important; letter-spacing: -0.02em;
	margin: 0 !important; padding: 0 !important; float: none !important;
}
/* The em-dash before this <span> is a literal text node in the theme's
   markup ("Technology Names &mdash; <span>8 Domains</span>") — kept
   inline rather than wrapped to its own line, or the dash would dangle
   at the end of the title with nothing visually following it. */
.db-ui-active .page-header .page-title span {
	display: inline-block; font-size: 14px; font-weight: 700; color: var(--db-blue) !important;
	letter-spacing: 0; vertical-align: middle;
}
.db-ui-active #secondary.sidebar section {
	background: var(--db-surface); border: 1px solid var(--db-gray-200); border-radius: var(--db-r-lg);
	padding: var(--db-sp-5); margin-bottom: var(--db-sp-5); box-shadow: var(--db-shadow-sm);
}
.db-ui-active #secondary.sidebar section > span:first-child {
	display: block; font-size: 13px; font-weight: 700; text-transform: uppercase;
	letter-spacing: .04em; color: var(--db-gray-500); margin-bottom: var(--db-sp-4);
}
.db-ui-active #secondary.sidebar .sidebar-table,
.db-ui-active #secondary.sidebar .sidebar-table tbody,
.db-ui-active #secondary.sidebar .sidebar-table tr {
	display: block; border: none;
}
.db-ui-active #secondary.sidebar .sidebar-table {
	display: grid; grid-template-columns: repeat(2, 1fr); gap: var(--db-sp-3);
}
.db-ui-active #secondary.sidebar .sidebar-table td {
	display: block; border: none; padding: 0;
}
.db-ui-active #secondary.sidebar .sidebar-table a {
	display: block; text-align: center; padding: 10px 8px; border-radius: var(--db-r-md);
	background: var(--db-gray-100); font-weight: 600; font-size: 14px; color: var(--db-navy) !important;
	text-decoration: none !important; transition: background var(--db-dur-base) var(--db-ease);
}
.db-ui-active #secondary.sidebar .sidebar-table a:hover { background: var(--db-blue-lt); color: var(--db-blue) !important; }

/* ==========================================================================
   14. SINGLE-DOMAIN PAGE — downgraded H1s keep their original look as H2
   ========================================================================== */
/* db-domain-page-block.php downgrades every <h1> after the page's first one
   to <h2> — the theme's own style.css only ever styled those two headings
   by element selector ("The domain name X is for sale!" via ".text_normal
   h1", "About X" via ".about_cnt h1"; ".domain-detail h1 span.domain_name"
   also applies to the first via its ancestor .domain-detail wrapper).
   Without this the retagged headings fall back to the theme's generic h2
   reset (1.4em, no color) instead of keeping their original look. These
   mirror style.css's rules verbatim, just retargeted at h2. !important
   guards against style.css's own ".entry-content h2"/generic "h2" resets
   winning a same-specificity cascade tie by loading later in <head> than
   this stylesheet does. Not scoped to .db-ui-active — the class swap needs
   to look right even if that toggle is ever off. */
.text_normal h2 {
	display: inline-block !important; font-size: 36px !important; font-weight: 100 !important;
	text-align: left !important; color: #FFF !important; font-family: 'latoregular' !important;
	letter-spacing: 1px !important; margin-bottom: 26px !important;
	text-shadow: 0 0 2px #0C5378 !important;
}
.domain-detail h2 span.domain_name {
	display: block; font-family: 'latobold'; font-size: 48px; margin: 10px 0;
	color: #6BE130; text-shadow: none;
}
.about_cnt h2 {
	font-size: 32px !important; line-height: 40px !important; padding: 30px 0 !important;
	margin: 0 !important; font-weight: normal !important; color: #67bd3c !important;
	text-align: left !important; font-family: latobold !important;
}

		<?php
		return (string) ob_get_clean();
	}
}

add_action( 'wp_enqueue_scripts', function () {
	if ( ! db_external_style( 'ui', db_ui_css() ) ) {
		// Uploads not writable — fall back to the old inline behavior.
		add_action( 'wp_head', function () {
			echo '<style id="db-modern-ui">' . db_ui_css() . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput
		} );
	}
} );

/*
 * Theme-markup enhancer. DomainFolio renders things CSS alone can't fix:
 * two stacked header search forms (desktop + mobile variant both visible),
 * and Buy Now / Make an Offer as bare text links CSS cannot select by text.
 * This tags them with classes the design system styles (see section 10).
 */
add_action( 'wp_footer', function () {
	ob_start();
	?>
	<script id="db-ui-enhancer">
	(function () {
		'use strict';
		// This site's own uploads folder (beta on beta, the live site on the
		// live site), so images never load from a hard-coded hostname.
		var DB_UPLOADS = <?php echo wp_json_encode( trailingslashit( (string) wp_upload_dir( null, false )['baseurl'] ) ); ?>;
		try {
			// Icon replacements (several steps below, plus the footer social
			// links fix) all draw from this one SVG set — declared up front
			// so every step can use it regardless of execution order, rather
			// than each one only being safe to run after whichever step
			// used to declare it first (a `var` declared partway through the
			// script is hoisted, but stays undefined until that line
			// actually runs, so any earlier step reading it throws).
			var ICON_SVGS = {
				'ProvenExpertise.png': '<path d="M12 2l2.4 4.9 5.4.8-3.9 3.8.9 5.4L12 14.4 7.2 16.9l.9-5.4L4.2 7.7l5.4-.8z"/>',
				'TailoredServices.png': '<path d="M4 6h10M4 12h16M4 18h10"/><circle cx="17" cy="6" r="2"/><circle cx="9" cy="18" r="2"/>',
				'All-in-OneSolutions.png': '<path d="M12 3l8 4.5-8 4.5-8-4.5z"/><path d="M4 12l8 4.5 8-4.5"/><path d="M4 16.5l8 4.5 8-4.5"/>',
				'service1.png': '<circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17M12 3.5c2.5 2.3 3.8 5.3 3.8 8.5s-1.3 6.2-3.8 8.5c-2.5-2.3-3.8-5.3-3.8-8.5S9.5 5.8 12 3.5z"/>',
				'service2.png': '<path d="M3 12l8-8h9v9l-8 8z"/><circle cx="14.5" cy="9.5" r="1.6"/>',
				'service3.png': '<path d="M8 8l-5 4 5 4M16 8l5 4-5 4M13.5 5.5l-3 13"/>',
				'service4.png': '<path d="M3 10v4h4l6 4V6l-6 4z"/><path d="M18 9.5a4 4 0 0 1 0 5M20.5 7a7.5 7.5 0 0 1 0 10"/>',
				'service5.png': '<rect x="7" y="2.5" width="10" height="19" rx="2"/><path d="M11 19h2"/>',
				'service6.png': '<rect x="3.5" y="3.5" width="7" height="7" rx="1.2"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.2"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.2"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.2"/>',
				'db-gear.png': '<circle cx="12" cy="12" r="3.2"/><path d="M12 2v3M12 19v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M2 12h3M19 12h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/>',
				// Contact page: an official-brand-colored square logo for
				// each social network sat next to plain black phone/email
				// glyphs — same fix, same consistent badge treatment.
				'db-email.png': '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
				'db-telephone.png': '<path d="M6.6 10.8c1.4 2.8 3.8 5.2 6.6 6.6l2.1-2.1c.3-.3.7-.4 1.1-.2 1.1.4 2.3.6 3.5.6.6 0 1.1.5 1.1 1.1v3.3c0 .6-.5 1.1-1.1 1.1C10.8 21.2 2.8 13.2 2.8 3.6c0-.6.5-1.1 1.1-1.1H7.2c.6 0 1.1.5 1.1 1.1 0 1.2.2 2.4.6 3.5.1.4 0 .8-.2 1.1z"/>',
				'db-facebook.png': '<circle cx="12" cy="12" r="9"/><path d="M14 8.7h1.6V5.6H14c-2 0-3.3 1.4-3.3 3.4v1.6H9v3h1.7v6.9h3v-6.9h2l.4-3h-2.4V9.3c0-.4.2-.6.7-.6z" fill="currentColor" stroke="none"/>',
				'db-twitterx.png': '<path d="M5 5l14 14M19 5L5 19"/>',
				'db-instagram.png': '<rect x="4" y="4" width="16" height="16" rx="4.5"/><circle cx="12" cy="12" r="3.6"/><circle cx="16.3" cy="7.7" r="1" fill="currentColor" stroke="none"/>',
			};

			/* 1. Hide duplicate search forms — keep the first visible one. */
			var seen = 0, dupForms = [];
			document.querySelectorAll('form').forEach(function (f) {
				var inp = f.querySelector('input[type="text"], input[type="search"]');
				if (!inp || f.hasAttribute('data-db-keep')) { return; }
				var ph = (inp.getAttribute('placeholder') || '').toLowerCase();
				if (ph.indexOf('search') === -1) { return; }
				seen++;
				if (seen > 1) { dupForms.push(f); }
			});
			// Read every visibility first, then hide: reading offsetParent after a style write
			// forced a fresh layout for each form (long task on phones).
			dupForms.filter(function (f) { return f.offsetParent !== null; }).forEach(function (f) { f.style.display = 'none'; });

			/* 2. Tag action links + "View All" by their visible text. */
			document.querySelectorAll('a').forEach(function (a) {
				var t = (a.textContent || '').trim().toLowerCase();
				if (t === 'buy now') { a.classList.add('db-act-buy'); }
				else if (t === 'make an offer') { a.classList.add('db-act-offer'); }
				else if (t === 'view all') { a.classList.add('db-view-all'); }
			});

			/* 3. Bold the price text that precedes a Buy Now link, and
			   normalize it to comma-grouped format (the two homepage tables
			   disagree: "$10,000" vs "$10000"). */
			document.querySelectorAll('a.db-act-buy').forEach(function (a) {
				var n = a.previousSibling;
				while (n && n.nodeType === 3 && !n.textContent.trim()) { n = n.previousSibling; }
				if (n && n.nodeType === 3 && /\$[\d,]/.test(n.textContent)) {
					var num = n.textContent.replace(/[^\d]/g, '');
					var pretty = num ? '$' + Number(num).toLocaleString('en-US') : n.textContent.trim();
					var span = document.createElement('span');
					span.className = 'db-price-strong';
					span.textContent = pretty;
					n.parentNode.replaceChild(span, n);
				}
			});

			/* 3.5. Footer social links (Facebook/Twitter/Instagram) use Font
			   Awesome icon classes (<i class="fa fa-facebook">), but
			   font-awesome.min.css is never enqueued anywhere on the site —
			   confirmed live, zero references to it in the page head. Every
			   one of those icons paints nothing, which step 4 below would
			   otherwise detect and hide as an empty link with no visible
			   glyph — so this MUST run before step 4, replacing the icon
			   with a real, correctly-sized SVG before that check ever looks
			   at it. Uses the same SVG icon set the contact page already
			   uses for these exact three networks. */
			var FA_ICON_MAP = { 'fa-facebook': 'db-facebook.png', 'fa-twitter': 'db-twitterx.png', 'fa-instagram': 'db-instagram.png' };
			document.querySelectorAll('.footer-sociallinks a').forEach(function (a) {
				var i = a.querySelector('i.fa');
				if (!i) { return; }
				var key = Object.keys(FA_ICON_MAP).filter(function (k) { return i.classList.contains(k); })[0];
				if (!key) { return; }
				var span = document.createElement('span');
				span.className = 'db-icon-badge';
				span.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + ICON_SVGS[FA_ICON_MAP[key]] + '</svg>';
				i.parentNode.replaceChild(span, i);
			});

			/* 4. Hide elements that render as empty stray bullets/pills: the
			   blank header nav-toggle and any icon that still fails to
			   render after step 3.5 above. We test ACTUAL rendered size of
			   any icon child rather than just its presence. */
			var emptyEls = [];
			var iconRenders = function (el) {
				var ic = el.querySelector('img, svg, i, [class*="icon"], .dashicons');
				if (!ic) {
					var bg = window.getComputedStyle(el).backgroundImage;
					return bg && bg !== 'none';
				}
				var r = ic.getBoundingClientRect();
				return (r.width > 3 && r.height > 3); // a real, painted glyph/image
			};
			document.querySelectorAll(
				'header a, header button, header label, header div, header span,' +
				'footer li, footer a, .site-footer li, .site-footer a, #colophon li, #colophon a'
			).forEach(function (el) {
				if ((el.textContent || '').trim().length > 0) { return; }
				if (iconRenders(el)) { return; }
				if (el.getBoundingClientRect().height > 80) { return; } // never a big wrapper
				emptyEls.push(el);
			});
			// Writes after all the reads above (one layout instead of one per element).
			emptyEls.forEach(function (el) { el.style.display = 'none'; });

			/* 5. Hero burger menu toggle. */
			var burger = document.querySelector('.db-hp-burger');
			var menu = document.getElementById('db-hp-menu');
			if (burger && menu) {
				burger.addEventListener('click', function () {
					var open = burger.getAttribute('aria-expanded') === 'true';
					burger.setAttribute('aria-expanded', open ? 'false' : 'true');
					burger.setAttribute('aria-label', open ? 'Open menu' : 'Close menu');
					if (open) { menu.setAttribute('hidden', ''); } else { menu.removeAttribute('hidden'); }
				});
			}

			/* 5.5. Desktop header: move the theme's real logo link and the
			   server-rendered #db-desktop-nav into the fixed search bar so
			   logo + menu + search render together in one row — moved, not
			   cloned, so the logo keeps working as the same single element
			   (no duplicate #masthead logo left behind) and the nav stays
			   the same real links the drawer uses, just relocated. CSS
			   hides #db-desktop-nav and the logo below 992px, where the
			   drawer stays the only navigation. */
			/* The nav is printed by another wp_footer hook (db-mobilenav-block.php)
			   AFTER this script has run, so looking it up right here found
			   nothing and the menu stayed stranded below the footer on every
			   desktop page. Move it once the document has finished parsing. */
			function placeDesktopNav() {
				var fixedBar = document.querySelector('.site-header .domain-search');
				var logoLink = document.querySelector('.site-branding .custom-logo-link');
				var desktopNav = document.getElementById('db-desktop-nav');
				if (!desktopNav || desktopNav.getAttribute('data-placed')) { return; }
				if (document.body.classList.contains('single-domain')) {
					// The fixed bar is hidden on this template (search doesn't
					// belong on a single domain's own sale page) — the logo
					// stays where it already is; just bring the nav to sit
					// beside it instead of leaving it orphaned in the footer.
					var branding = document.querySelector('.site-branding');
					if (branding) { branding.appendChild(desktopNav); }
				} else if (fixedBar) {
					fixedBar.insertBefore(desktopNav, fixedBar.firstChild);
					if (logoLink) { fixedBar.insertBefore(logoLink, fixedBar.firstChild); }
				} else {
					return;
				}
				desktopNav.setAttribute('data-placed', '1');
			}
			if (document.readyState === 'loading') {
				document.addEventListener('DOMContentLoaded', placeDesktopNav);
			} else {
				placeDesktopNav();
			}

			/* 6. Turn the theme's plain domain tables into a card grid.
			   A domain table is any <table> containing a Buy Now / Make an
			   Offer action (tagged in step 2). */
			document.querySelectorAll('table').forEach(function (table) {
				if (!table.querySelector('.db-act-buy, .db-act-offer')) { return; }
				var grid = document.createElement('div');
				grid.className = 'db-domain-grid';
				table.querySelectorAll('tr').forEach(function (tr) {
					var action = tr.querySelector('.db-act-buy, .db-act-offer');
					if (!action) { return; }
					// Prefer a link to the domain's own page specifically —
					// a row can also contain an icon-only "visit the live
					// site" link (href to the domain itself, e.g.
					// http://example.com, no text, just an <i> glyph) that
					// "a:not(.db-act-buy):not(.db-act-offer)" matched first
					// on some rows, leaving domainText empty and the card
					// showing a bare "?" with no name (confirmed live).
					var nameLink = tr.querySelector('a[href*="/domains/"]:not(.db-act-buy):not(.db-act-offer)')
						|| tr.querySelector('a:not(.db-act-buy):not(.db-act-offer)');
					if (!nameLink || !(nameLink.textContent || '').trim()) { return; }

					// Extract the price by scanning the price cell's text and
					// removing the button's own label — robust whether the
					// price is a raw text node or wrapped in a span/p.
					var cell = action.closest('td') || action.parentNode;
					var cellText = (cell ? cell.textContent : '').replace(action.textContent || '', '');
					var pm = cellText.match(/\$\s?[\d.,]+/);
					var priceText = '';
					if (pm) {
						var digits = pm[0].replace(/[^\d]/g, '');
						if (digits) { priceText = '$' + Number(digits).toLocaleString('en-US'); }
					}

					var card = document.createElement('div');
					card.className = 'db-domain-card';
					var domainText = (nameLink.textContent || '').trim();
					// A small colored monogram per card — not a real per-domain
					// logo (these are plain listings, not branded assets like
					// BrandBucket's), but enough of a distinct visual anchor
					// that a page of cards doesn't read as one undifferentiated
					// list of blue text links. Color is derived from the
					// domain name itself so the same domain always gets the
					// same color rather than a random one on every reload.
					var mono = document.createElement('span');
					mono.className = 'db-domain-card__mono';
					mono.setAttribute('aria-hidden', 'true');
					var letter = (domainText.replace(/[^a-zA-Z0-9]/, '')[0] || '?').toUpperCase();
					var hash = 0;
					for (var ci = 0; ci < domainText.length; ci++) { hash = (hash * 31 + domainText.charCodeAt(ci)) % 360; }
					mono.style.background = 'linear-gradient(160deg, hsl(' + hash + ',58%,42%), hsl(' + ((hash + 40) % 360) + ',58%,32%))';
					mono.textContent = letter;
					var name = document.createElement('a');
					name.className = 'db-domain-card__name';
					name.href = nameLink.getAttribute('href') || '#';
					name.textContent = domainText;
					var row = document.createElement('div');
					row.className = 'db-domain-card__row';
					var price = document.createElement('span');
					var priceWrap = document.createElement('div');
					priceWrap.className = 'db-domain-card__pricewrap';
					if (priceText) {
						price.className = 'db-domain-card__price';
						price.textContent = priceText;
					} else {
						price.className = 'db-domain-card__price--offer';
						price.textContent = 'Open to offers';
					}
					priceWrap.appendChild(price);
					// "From $X/mo": the 12-month plan (10% interest) is the lowest
					// monthly payment — same maths as the plan chooser. Only on
					// names where a plan makes sense.
					var priceNum = priceText ? Number(priceText.replace(/[^\d]/g, '')) : 0;
					if (priceNum >= 600) {
						var mo = document.createElement('span');
						mo.className = 'db-domain-card__mo';
						mo.textContent = 'or from $' + Math.round(priceNum * 1.10 / 12).toLocaleString('en-US') + '/mo';
						priceWrap.appendChild(mo);
					}
					row.appendChild(priceWrap);
					row.appendChild(action);
					card.appendChild(mono);
					card.appendChild(name);
					card.appendChild(row);
					grid.appendChild(card);
				});
				if (grid.children.length) {
					table.parentNode.replaceChild(grid, table);
					if (document.body.classList.contains('home') && grid.children.length > 8) {
						var va = document.createElement('a');
						va.className = 'db-view-all';
						va.href = '/all-domains/';
						va.textContent = 'View all domains \u2192';
						grid.parentNode.insertBefore(va, grid.nextSibling);
					}
				}
			});

			/* 7. Subtle floating domain/web motifs on the below-hero canvas,
			   with a light parallax drift on scroll (front page, motion-safe). */
			var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
			var canvas = document.querySelector('.home.db-ui-active .site-content, .home.db-ui-active #primary, .home.db-ui-active .content-area');
			if (canvas && !reduce && document.body.classList.contains('home')) {
				var decor = document.createElement('div');
				decor.className = 'db-decor';
				decor.setAttribute('aria-hidden', 'true');
				var motifs = ['.com', '@', '</>', '.io', 'www', '.ai', '#', '.co'];
				var sizes = [42, 68, 30, 54, 38, 60, 34, 48];
				for (var i = 0; i < motifs.length; i++) {
					var sp = document.createElement('span');
					sp.textContent = motifs[i];
					sp.style.fontSize = sizes[i] + 'px';
					sp.style.left = ((i * 12 + 6) % 92) + '%';
					sp.style.top = ((i * 127) % 90 + 4) + '%';
					sp.setAttribute('data-depth', (0.15 + (i % 4) * 0.12).toFixed(2));
					decor.appendChild(sp);
				}
				canvas.appendChild(decor);
				var spans = decor.querySelectorAll('span');
				var ticking = false;
				window.addEventListener('scroll', function () {
					if (ticking) { return; }
					ticking = true;
					window.requestAnimationFrame(function () {
						var y = window.pageYOffset || 0;
						for (var k = 0; k < spans.length; k++) {
							var d = parseFloat(spans[k].getAttribute('data-depth')) || 0.2;
							spans[k].style.transform = 'translateY(' + (-(y * d)).toFixed(1) + 'px)';
						}
						ticking = false;
					});
				}, { passive: true });
			}
			// The homepage "Why Users Choose" trust badges and "Our Services"
			// icons are theme-supplied raster images in wildly mismatched
			// styles side by side — a full-color photographic illustration,
			// an emoji-style graphic, and plain black-and-white line art all
			// next to each other. Swapped for one consistent, minimal icon
			// set (matching the circular navy-badge treatment already used
			// on the domain listing page) instead of leaving clip-art-level
			// inconsistency on the page a buyer sees first. (ICON_SVGS itself
			// is declared up front, above item 1.)
			var iconSelector = Object.keys(ICON_SVGS).map(function (k) { return 'img[src*="' + k + '"]'; }).join(', ');
			var iconImgs = document.querySelectorAll(iconSelector);
			iconImgs.forEach(function (img) {
				var key = Object.keys(ICON_SVGS).filter(function (k) { return img.src.indexOf(k) !== -1; })[0];
				if (!key) { return; }
				var span = document.createElement('span');
				span.className = 'db-icon-badge';
				span.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + ICON_SVGS[key] + '</svg>';
				img.parentNode.replaceChild(span, img);
			});

			/* 8. "By TLD" / "By Characters" / "By Numeric" — three separate
			   stacked tables in the sidebar (sharing the same, invalid,
			   duplicate id "browse_by_domain"), one under the other. Turned
			   into a single tabbed widget: one table visible at a time,
			   switched by tab, instead of a long stack of near-identical
			   little tables. */
			/* Empty groups (no numeric names) are hidden; the cells of the others are rebuilt gap-free so a missing link never leaves a hole or a lone tile. */
			Array.prototype.forEach.call(document.querySelectorAll('.custom-sidebar [id^="browse_by_domain"]'), function (s) {
				if (!s.querySelector('a')) { s.style.display = 'none'; return; }
				var cells = Array.prototype.filter.call(s.querySelectorAll('td'), function (td) { return td.querySelector('a'); }), tb = s.querySelector('tbody');
				if (tb && cells.length) { while (tb.firstChild) { tb.removeChild(tb.firstChild); } cells.forEach(function (td) { var tr = document.createElement('tr'); tr.appendChild(td); tb.appendChild(tr); }); }
			});
			var browseSections = Array.prototype.filter.call(document.querySelectorAll('.custom-sidebar [id^="browse_by_domain"]'), function (s) { return s.querySelector('a'); });
			if (browseSections.length > 1) {
				var bWrap = document.createElement('div');
				bWrap.className = 'db-browse-tabs';
				var bBar = document.createElement('div');
				bBar.className = 'db-browse-tabbar';
				bBar.setAttribute('role', 'group'); // toggle buttons, not tabs without panels (AX-11)
				bWrap.appendChild(bBar);
				browseSections[0].parentNode.insertBefore(bWrap, browseSections[0]);
				browseSections.forEach(function (sec, i) {
					var label = sec.querySelector('span');
					var text = label ? label.textContent.trim() : ('Tab ' + (i + 1));
					var btn = document.createElement('button');
					btn.type = 'button';
					btn.className = 'db-browse-tab' + (i === 0 ? ' is-active' : '');
					btn.textContent = text;
										btn.setAttribute('aria-pressed', i === 0 ? 'true' : 'false');
					btn.addEventListener('click', function () {
						bBar.querySelectorAll('.db-browse-tab').forEach(function (b) {
							b.classList.remove('is-active'); b.setAttribute('aria-pressed', 'false');
						});
						browseSections.forEach(function (s) { s.classList.remove('is-active'); });
						btn.classList.add('is-active'); btn.setAttribute('aria-pressed', 'true');
						sec.classList.add('is-active');
					});
					bBar.appendChild(btn);
					sec.classList.add('db-browse-panel');
					if (i === 0) { sec.classList.add('is-active'); }
					bWrap.appendChild(sec);
				});
			}

			/* 8.5. Homepage "Featured Top Domains" / "Newly Added": two
			   separate Bootstrap col-lg-4 columns (each its own heading +
			   table, already turned into a card grid by step 6 above) meant
			   to sit in a 3-across row with the trust-badge sidebar on
			   desktop — but col-lg-4 only takes effect at 1200px+, so below
			   that (every phone and most tablets) they simply stack as two
			   full-width sections one after another: a heading, a grid, a
			   second heading, a second grid. Merged into one tabbed
			   component instead — switch between "Featured Top Domains" and
			   "Newly Added" rather than scrolling through both stacked in
			   full — and dropped the col-lg-4 width class so the visible
			   panel always uses the full row width, not one third of it.
			   A third column with the same markup ("Latest Addition for
			   Technology") is deliberately style="display:none" in the
			   theme's own markup — the site owner's own call to keep that
			   category off the homepage, not a bug to fix — so it's
			   excluded rather than forced into the tab set. */
			var homeListingCols = document.querySelectorAll('#main.homepage-listing .col-lg-4');
			var homeDomainCols = Array.prototype.filter.call(homeListingCols, function (col) {
				return col.style.display !== 'none'
					&& col.querySelector('h2.page-title')
					&& col.querySelector('.db-domain-grid, table');
			});
			if (homeDomainCols.length > 1) {
				var hWrap = document.createElement('div');
				hWrap.className = 'db-home-tabs';
				var hBar = document.createElement('div');
				hBar.className = 'db-home-tabbar';
				hBar.setAttribute('role', 'group'); // toggle buttons, not tabs without panels (AX-11)
				hBar.setAttribute('aria-label', 'Domain lists');
				// One header row: tabs on the left; View all and the List/Grid switch on the right.
				var hHead = document.createElement('div');
				hHead.className = 'db-home-head';
				var hTools = document.createElement('div');
				hTools.className = 'db-home-tools';
				var hAll = document.createElement('a');
				hAll.className = 'db-home-viewall';
				hAll.href = '/all-domains/';
				hAll.innerHTML = 'View all <span aria-hidden="true">&rarr;</span>';
				hTools.appendChild(hAll);
				hHead.appendChild(hBar);
				hHead.appendChild(hTools);
				hWrap.appendChild(hHead);
				var syncAll = function (col) { var l = col.querySelector('.View-all a'); if (l && l.href) { hAll.href = l.href; } };
				homeDomainCols[0].parentNode.insertBefore(hWrap, homeDomainCols[0]);
				homeDomainCols.forEach(function (col, i) {
					var heading = col.querySelector('h2.page-title');
					var label = heading ? heading.textContent.trim() : ('Tab ' + (i + 1));
					var btn = document.createElement('button');
					btn.type = 'button';
					btn.className = 'db-home-tab' + (i === 0 ? ' is-active' : '');
					btn.textContent = label;
										btn.setAttribute('aria-pressed', i === 0 ? 'true' : 'false');
					btn.addEventListener('click', function () {
						hBar.querySelectorAll('.db-home-tab').forEach(function (b) {
							b.classList.remove('is-active'); b.setAttribute('aria-pressed', 'false');
						});
						homeDomainCols.forEach(function (c) { c.classList.remove('is-active'); });
						btn.classList.add('is-active'); btn.setAttribute('aria-pressed', 'true');
						col.classList.add('is-active');
						syncAll(col);
					});
					hBar.appendChild(btn);
					col.classList.add('db-home-panel');
					col.classList.remove('col-lg-4', 'pe-0');
					if (i === 0) { col.classList.add('is-active'); syncAll(col); }
					if (heading) { heading.style.display = 'none'; }
					hWrap.appendChild(col);
				});
			}

			/* 8.6. The business does not accept domain submissions from the
			   public at this time, so every "Sell Domains" / "sell your
			   domain" promotion is stale — several separate places
			   advertise it, each in different theme/page markup with no
			   shared class to target in one shot:
			     - Homepage "Our Services": a .serviceBox card.
			     - /our-services/: a .shadowBox card (hide its whole
			       .wp-block-column too, or the paired "Buy Domains" card
			       would leave an empty half in that row).
			     - /about-us/: one <li> in the "specialize in" list, linking
			       to the now-orphaned /sell-your-domain/ (a dead link —
			       that page 404s).
			     - /site-map/: the auto-generated page list still links the
			       one dedicated page this points to, /sell-domains-service/
			       (left live and reachable by direct URL rather than
			       unpublished — a CMS content decision, not a display fix
			       this plugin should make on its own — just no longer
			       promoted anywhere a visitor would actually browse into
			       it).
			   Matched by heading text / link target rather than any class,
			   since none of these share one. */
			document.querySelectorAll('.serviceBox, .shadowBox').forEach(function (card) {
				var h = card.querySelector('h3.wp-block-heading, h4.wp-block-heading, h5.wp-block-heading');
				if (h && /^sell domains$/i.test((h.textContent || '').trim())) {
					var col = card.closest('.wp-block-column') || card;
					col.style.display = 'none';
				}
			});
			document.querySelectorAll('.entry-content li').forEach(function (li) {
				if (li.querySelector('a[href*="/sell-your-domain/"], a[href*="/sell-domains-service/"]')) {
					li.style.display = 'none';
				}
			});

			/* 9. /our-services/ page: each .shadowBox card (Buy Domains,
			   Sell Domains, Website Design & Development) is plain text —
			   heading, two paragraphs, a button, no icon at all, unlike the
			   homepage's own "Our Services" section covering the same three
			   services with a colored icon badge apiece. Reuses the exact
			   same icon per service name so the two pages read as the same
			   design system rather than two different treatments of
			   identical content. */
			var SERVICE_ICONS = {
				'buy domains': { svg: ICON_SVGS['service1.png'], bg: 'linear-gradient(160deg, #0a1628 0%, #16305a 100%)' },
				'sell domains': { svg: ICON_SVGS['service2.png'], bg: 'linear-gradient(160deg, #137a3e 0%, #1e9c54 100%)' },
				'website design & development': { svg: ICON_SVGS['service3.png'], bg: 'linear-gradient(160deg, #1d4fd7 0%, #2563eb 100%)' },
				'digital marketing': { svg: ICON_SVGS['service4.png'], bg: 'linear-gradient(160deg, #0e6f78 0%, #14939f 100%)' },
				'software development': { svg: ICON_SVGS['db-gear.png'], bg: 'linear-gradient(160deg, #4338ca 0%, #6d28d9 100%)' },
				'mobile app development': { svg: ICON_SVGS['service5.png'], bg: 'linear-gradient(160deg, #b45309 0%, #d97706 100%)' },
				'other services': { svg: ICON_SVGS['service6.png'], bg: 'linear-gradient(160deg, #9d174d 0%, #db2777 100%)' },
			};
			document.querySelectorAll('.shadowBox > h5.wp-block-heading').forEach(function (h) {
				var key = (h.textContent || '').trim().toLowerCase();
				var icon = SERVICE_ICONS[key];
				if (!icon) { return; }
				var span = document.createElement('span');
				span.className = 'db-icon-badge';
				span.style.background = icon.bg;
				span.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + icon.svg + '</svg>';
				h.parentNode.insertBefore(span, h);
			});

			/* 9.5. Homepage "Our Services" cards (.serviceBox) — unlike the
			   .shadowBox cards above, these never had a "Learn More" link
			   to their dedicated page at all, on any of the services that
			   have one. Same lookup by heading text, added only where a
			   matching dedicated page actually exists. */
			var SERVICE_PAGE_LINKS = {
				'web development & design': 'website-design-development',
				'digital marketing': 'digital-marketing',
				'software & app development': 'software-development',
				'additional services': 'other-services',
			};
			document.querySelectorAll('.serviceBox').forEach(function (box) {
				var h = box.querySelector('h3.wp-block-heading, h4.wp-block-heading');
				if (!h || box.querySelector('.db-service-learnmore')) { return; }
				var slug = SERVICE_PAGE_LINKS[(h.textContent || '').trim().toLowerCase()];
				if (!slug) { return; }
				var a = document.createElement('a');
				a.className = 'db-service-learnmore';
				a.href = '/' + slug + '/';
				a.textContent = 'Learn More';
				// Four identical "Learn More" links tell screen-reader and
				// search users nothing (Lighthouse link-text); name the service.
				var sr = document.createElement('span');
				sr.className = 'screen-reader-text';
				sr.textContent = ' about ' + (h.textContent || '').trim();
				a.appendChild(sr);
				box.appendChild(a);
			});

			/* 10. Homepage "Welcome to Domain Brothers" intro names the two
			   founders by name but has never shown their faces — the only
			   photography anywhere on the homepage is decorative background
			   glyphs. Their real photos already exist on the server (Our
			   Team page uses them), so this reuses those instead of any
			   stock or placeholder image. */
			var founderPara = Array.prototype.find.call(
				document.querySelectorAll('.pageNewContent p'),
				function (p) { return /founded by the accomplished Kartik and Jay Mehta/i.test(p.textContent || ''); }
			);
			if (founderPara && !document.querySelector('.db-founders-row')) {
				var uploads = DB_UPLOADS + '2024/04/';
				var founders = [
					{ file: 'kartikmehta.jpg', name: 'Kartik Mehta' },
					{ file: 'jaymehta.jpg', name: 'Jay Mehta' }
				];
				var row = document.createElement('div');
				row.className = 'db-founders-row';
				founders.forEach(function (f) {
					var item = document.createElement('div');
					item.className = 'db-founder';
					var img = document.createElement('img');
					img.src = uploads + f.file;
					img.alt = f.name + ', Co-Founder, Domain Brothers';
					img.loading = 'lazy';
					var name = document.createElement('span');
					name.textContent = f.name;
					item.appendChild(img);
					item.appendChild(name);
					row.appendChild(item);
				});
				founderPara.parentNode.insertBefore(row, founderPara.nextSibling);

				// Wrap the heading + intro paragraph + founder photos in
				// their own section so it reads as a distinct block instead
				// of blending into the same canvas as "Why Users Choose" /
				// "Our Services" below it.
				var welcomeHeading = Array.prototype.find.call(
					document.querySelectorAll('.pageNewContent h2.wp-block-heading'),
					function (h) { return /Welcome to Domain Brothers/i.test(h.textContent || ''); }
				);
				if (welcomeHeading && !document.querySelector('.db-welcome-section')) {
					var welcomeWrap = document.createElement('div');
					welcomeWrap.className = 'db-welcome-section';
					welcomeHeading.parentNode.insertBefore(welcomeWrap, welcomeHeading);
					welcomeWrap.appendChild(welcomeHeading);
					welcomeWrap.appendChild(founderPara);
					welcomeWrap.appendChild(row);
				}
			}

			/* 10.5. /about-us/ names Kartik and Jay by name in its opening
			   paragraph (as LinkedIn links) but, like the homepage before
			   the step above, never shows their faces — the whole page is
			   otherwise a wall of text. Same real photos, same treatment,
			   found here by the two LinkedIn links rather than the
			   homepage's fixed sentence (the wording differs page to
			   page). */
			var aboutFounderPara = Array.prototype.find.call(
				document.querySelectorAll('.entry-content p'),
				function (p) {
					return p.querySelector('a[href*="linkedin.com/in/kartik-mehta"]') &&
						p.querySelector('a[href*="linkedin.com/in/jaynmehta"]');
				}
			);
			if (aboutFounderPara && !document.querySelector('.db-founders-row')) {
				var auploads = DB_UPLOADS + '2024/04/';
				var afounders = [
					{ file: 'kartikmehta.jpg', name: 'Kartik Mehta' },
					{ file: 'jaymehta.jpg', name: 'Jay Mehta' }
				];
				var arow = document.createElement('div');
				arow.className = 'db-founders-row';
				afounders.forEach(function (f) {
					var item = document.createElement('div');
					item.className = 'db-founder';
					var img = document.createElement('img');
					img.src = auploads + f.file;
					img.alt = f.name + ', Co-Founder, Domain Brothers';
					img.loading = 'lazy';
					var name = document.createElement('span');
					name.textContent = f.name;
					item.appendChild(img);
					item.appendChild(name);
					arow.appendChild(item);
				});
				aboutFounderPara.parentNode.insertBefore(arow, aboutFounderPara.nextSibling);
			}

			/* 11. /offer/ ("Make an Offer on a Premium Domain") is a bare
			   page title directly above a form — no context on how the
			   process actually works, unlike the equivalent flow on a
			   domain's own listing page ("Present your best offer / Domain
			   Brothers will negotiate with the domain owner for you").
			   Identified by the offer form's own unique field name rather
			   than a URL or page ID, so it can't misfire on any other CF7
			   form on the site. */
			var offerNameField = document.querySelector('input[name="offer-name"]');
			if (offerNameField && !document.querySelector('.db-offer-intro')) {
				var offerForm = offerNameField.closest('.wpcf7, form') || offerNameField.closest('div');
				if (offerForm && offerForm.parentNode) {
					var intro = document.createElement('div');
					intro.className = 'db-offer-intro';
					var steps = [
						{ svg: ICON_SVGS['service1.png'], bg: 'linear-gradient(160deg, #0a1628 0%, #16305a 100%)', title: 'Tell us your offer', text: 'Share the domain and the price you’d like to offer — no obligation, no cost to submit.' },
						{ svg: ICON_SVGS['TailoredServices.png'], bg: 'linear-gradient(160deg, #1d4fd7 0%, #2563eb 100%)', title: 'We negotiate for you', text: 'Domain Brothers presents your offer to the domain owner and works to get you the best deal.' },
						// A dedicated lock glyph, not one of the ICON_SVGS keys above —
						// service4.png (the only otherwise-unused entry) is a
						// megaphone used elsewhere for "Digital Marketing", not
						// a fit for a step-by-step transfer, so this defines its own.
						{ svg: '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>', bg: 'linear-gradient(160deg, #137a3e 0%, #1e9c54 100%)', title: 'Step-by-step transfer', text: 'If it’s accepted, the sale completes through a secure, step-by-step transfer.' }
					];
					var grid = document.createElement('div');
					grid.className = 'db-offer-steps';
					steps.forEach(function (s) {
						var box = document.createElement('div');
						box.className = 'db-offer-step';
						var badge = document.createElement('span');
						badge.className = 'db-icon-badge';
						badge.style.background = s.bg;
						badge.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + s.svg + '</svg>';
						var h = document.createElement('h4');
						h.textContent = s.title;
						var p = document.createElement('p');
						p.textContent = s.text;
						box.appendChild(badge); box.appendChild(h); box.appendChild(p);
						grid.appendChild(box);
					});
					intro.appendChild(grid);
					offerForm.parentNode.insertBefore(intro, offerForm);
				}
			}

			/* 12. Live news card preview modal (db-news-block.php's
			   .db-news-card__trigger buttons). Built once, reused for every
			   card; the one real external link lives inside it, clearly
			   labelled, instead of the card itself navigating off-site. */
			var newsScrim = null;
			function openNewsPreview(btn) {
				if (!newsScrim) {
					newsScrim = document.createElement('div');
					newsScrim.className = 'db-news-modal-scrim';
					newsScrim.innerHTML = '<div class="db-news-modal" role="dialog" aria-modal="true">' +
						'<button type="button" class="db-news-modal-close" aria-label="Close">&times;</button>' +
						'<img class="db-news-modal-img" alt="" hidden>' +
						'<div class="db-news-modal-body">' +
							'<h3 class="db-news-modal-title"></h3>' +
							'<p class="db-news-modal-excerpt"></p>' +
							'<a class="db-news-modal-link" target="_blank" rel="noopener nofollow"><span class="db-news-modal-link__label">Continue reading</span> <span aria-hidden="true">&rarr;</span></a>' +
							'<p class="db-news-modal-note"></p>' +
						'</div></div>';
					document.body.appendChild(newsScrim);
					newsScrim.addEventListener('click', function (e) {
						if (e.target === newsScrim || e.target.closest('.db-news-modal-close')) { closeNewsPreview(); }
					});
					document.addEventListener('keydown', function (e) {
						if (e.key === 'Escape' && newsScrim.classList.contains('is-open')) { closeNewsPreview(); }
					});
				}
				var img = newsScrim.querySelector('.db-news-modal-img');
				var image = btn.getAttribute('data-image');
				if (image) { img.src = image; img.hidden = false; } else { img.hidden = true; img.removeAttribute('src'); }
				newsScrim.querySelector('.db-news-modal-title').textContent = btn.getAttribute('data-title') || '';
				newsScrim.querySelector('.db-news-modal-excerpt').textContent = btn.getAttribute('data-excerpt') || '';
				var link = btn.getAttribute('data-link') || '#';
				var source = btn.getAttribute('data-source') || 'the source';
				var linkEl = newsScrim.querySelector('.db-news-modal-link');
				linkEl.href = link;
				linkEl.querySelector('.db-news-modal-link__label').textContent = 'Continue reading at ' + source;
				var host = '';
				try { host = new URL(link).hostname.replace(/^www\./, ''); } catch (e) {}
				newsScrim.querySelector('.db-news-modal-note').textContent = host
					? 'This article is published by ' + source + ' (' + host + '), not Domain Brothers — the link above leaves this site.'
					: '';
				newsScrim.classList.add('is-open');
				document.body.classList.add('db-mnav-open'); // reuses the drawer's existing scroll-lock rule
			}
			function closeNewsPreview() {
				if (newsScrim) { newsScrim.classList.remove('is-open'); }
				document.body.classList.remove('db-mnav-open');
			}
			document.addEventListener('click', function (e) {
				var trigger = e.target.closest && e.target.closest('.db-news-card__trigger');
				if (trigger) {
						/* No popup: open the publisher's article in a new tab. */
						var href = trigger.getAttribute('data-link') || '';
						if (/^https?:\/\//i.test(href)) { window.open(href, '_blank', 'noopener,noreferrer'); } else { openNewsPreview(trigger); }
					}
			});
		} catch (e) { /* enhancement only — never break the page */ }
	})();
	</script>
	<?php
	db_external_script( 'ui-enhancer', (string) ob_get_clean() );
}, 98 );

/* ============================================================
   BLOCK 11 — DB Honeypot anti-spam for CF7 forms
   ============================================================ */

/*
 * Adds a hidden honeypot field to all CF7 forms.
 * Bots fill every field; humans never see or touch the honeypot.
 * If it arrives non-empty, the submission is silently discarded
 * (wpcf7_spam filter returns true = block the mail).
 */

if ( ! defined( 'DB_HONEYPOT_FIELD' ) ) {
	// A name no browser or password manager recognises. It used to be
	// "db_hp_website": autofill can put a saved website address into a field
	// with "website" in its name, which silently blocked real visitors.
	define( 'DB_HONEYPOT_FIELD', 'db_hp_k7q' );
}

/* Inject the honeypot field into every CF7 form output. */
add_filter( 'wpcf7_form_elements', function ( $html ) {
	$hp = '<div class="db-hp-trap" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden;">'
	      . '<label for="' . DB_HONEYPOT_FIELD . '">Leave this field empty</label>'
	      . '<input type="text" name="' . DB_HONEYPOT_FIELD . '" id="' . DB_HONEYPOT_FIELD . '" tabindex="-1" autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-form-type="other" value="">'
	      . '</div>';
	// Inject just before the closing </form> equivalent (after last submit button area).
	return $html . $hp;
} );

/* Block submission if honeypot was filled. */
add_filter( 'wpcf7_spam', function ( $is_spam ) {
	if ( $is_spam ) {
		return true; // already flagged by another check
	}
	if ( ! empty( $_POST[ DB_HONEYPOT_FIELD ] ) ) {
		// Recorded in Contact Form 7's spam log, shown under Domain Brothers > Form log.
		$sub = class_exists( 'WPCF7_Submission' ) ? WPCF7_Submission::get_instance() : null;
		if ( $sub && method_exists( $sub, 'add_spam_log' ) ) {
			$sub->add_spam_log( array( 'agent' => 'db_honeypot', 'reason' => 'the hidden honeypot field was filled in' ) );
		}
		return true; // bot filled the trap
	}
	return false;
} );


/* ============================================================
   BLOCK 12 — DB Dynamic SEO meta for domain CPT pages
   ============================================================ */

/*
 * Overrides <title> and <meta description> for individual domain listing pages
 * (custom post type "domain"). Works alongside RankMath — if RankMath is active
 * and has a manually set title/description we leave it alone; we only fill the
 * gap when no custom meta is set.
 *
 * Also adds Open Graph tags specific to the domain post.
 */

/* Remove the default wp_title on domain singular pages so we can set our own.
 * Deferred to RankMath's own title output when it's active, same as the
 * meta-description hook below — otherwise this always wins the title-filter
 * chain (it's the last one applied) and silently overrides RankMath's title
 * on every domain listing. */
add_filter( 'pre_get_document_title', function ( $title ) {
	if ( ! is_singular( 'domain' ) || db_seo_other_plugin() ) {
		return $title;
	}
	$post = get_queried_object();
	if ( function_exists( 'db_listing_state' ) && in_array( db_listing_state( $post ), array( 'sold', 'not_for_sale' ), true ) ) {
		return $title;
	}
	$domain_name = get_post_meta( $post->ID, 'domain_name', true );
	if ( ! $domain_name ) {
		$domain_name = $post->post_title;
	}
	$price = get_post_meta( $post->ID, 'domain_price', true );
	$price_str = $price ? ' — $' . number_format( (float) $price, 0 ) : '';
	return esc_html( $domain_name ) . $price_str . ' | Domain Brothers';
} );

/*
 * This block no longer emits <meta name="description"> or its own
 * db_aeo_description filter. The SEO Meta block is now the single owner of
 * the description tag for every URL on the site, domain listings included;
 * while both emitted, every listing page shipped two competing descriptions.
 * See db_seo_domain_def() in db-seo-meta-block.php.
 */


/* ============================================================
   BLOCK 13 — DB Service pages creator
   ============================================================ */

/*
 * Creates (or refreshes) the 5 Domain Brothers service landing pages.
 * Trigger: /?db_make_service_pages=1 (admin only, nonce-protected confirm).
 *
 * Each page gets: slug, title, a featured image placeholder, and rich content
 * matching Domain Brothers' service offering + 27+ yrs agency network.
 */

if ( ! function_exists( 'db_service_page_defs' ) ) {
	function db_service_page_defs() {
		return array(
			array(
				'slug'    => 'website-design-development',
				'title'   => 'Website Design & Development',
				'excerpt' => 'Custom, high-performance websites designed and built by vetted agency partners with 27+ years of combined experience — from domain to launch in as little as 4 weeks.',
				'content' => <<<'HTML'
<p>A premium domain deserves a website that lives up to it. Domain Brothers connects you with a network of vetted agency partners — including <strong>Mindshare Consulting Inc.</strong>, <strong>Jay Mehta Digital</strong>, and <strong>Netclues</strong> — with <strong>27+ years of combined experience</strong> building websites that rank, convert, and scale. You get one point of contact, a fixed scope, and a team that has already shipped hundreds of sites; we handle the coordination so you never have to manage an agency yourself.</p>

<h2>Custom WordPress &amp; CMS Development</h2>
<p>Most business sites we deliver are built on WordPress or a headless CMS, so your team can update content without a developer. Every build is custom-designed — no recycled templates — with clean, documented code that any future developer can maintain. You own the site and the code outright.</p>

<h2>E-Commerce &amp; Marketplace Builds</h2>
<p>From WooCommerce stores to full multi-vendor marketplaces, our partners build stores around the way you actually sell: product configurators, subscriptions, wholesale pricing tiers, and payment plans. Checkout flows are tested against real user behaviour to reduce cart abandonment before launch, not after.</p>

<h2>Landing Pages &amp; Conversion Optimization</h2>
<p>A landing page has one job: turn a visitor into a lead. We write the copy, structure the page around a single call to action, and instrument it with analytics so you can see exactly where visitors drop off. For paid-traffic campaigns, we A/B test headlines and layouts until the numbers improve.</p>

<h2>Performance &amp; Core Web Vitals</h2>
<p>Site speed is a ranking factor and a revenue factor. Every site we ship is optimized to pass Google's Core Web Vitals — compressed images, cached pages, minimal scripts — because a one-second delay in load time measurably cuts conversions.</p>

<h2>Accessibility &amp; Compliance</h2>
<p>We build to WCAG 2.1 AA standards: keyboard navigation, screen-reader support, sufficient colour contrast. Accessible sites reach more customers and reduce legal exposure under ADA and similar legislation.</p>

<h2>How We Work</h2>
<h3>1. Discovery call</h3>
<p>A free 30-minute call to understand your goals, audience, and budget. No pitch deck, no obligation.</p>
<h3>2. Fixed-scope proposal</h3>
<p>Within 48 hours you receive a written proposal with a fixed price, a page-by-page scope, and a delivery date.</p>
<h3>3. Design and build</h3>
<p>You review designs before a line of code is written, then see staged progress weekly until launch.</p>
<h3>4. Launch and support</h3>
<p>We deploy, test, and hand over full credentials — with 30 days of post-launch support included.</p>

<h2>Frequently Asked Questions</h2>
<h3>How much does a custom website cost?</h3>
<p>A custom-designed business website typically costs $3,500–$8,000; e-commerce builds run $8,000–$25,000 depending on catalogue size and integrations. You get an exact fixed quote within 48 hours of the discovery call, and flexible payment plans are available.</p>
<h3>How long does a website take to build?</h3>
<p>A standard business site takes 4–6 weeks from kickoff to launch. E-commerce and custom-functionality builds take 8–12 weeks. The timeline is written into your proposal.</p>
<h3>Can you build on a domain I already own?</h3>
<p>Yes. You do not need to buy a domain from Domain Brothers to use our web design services — we build on any domain you own, and we can also help you upgrade to a stronger domain as part of the project.</p>
<h3>Who owns the website when it's done?</h3>
<p>You do. On final payment you receive full ownership of the design, code, content, and all accounts — no lock-in, no ongoing licence fees.</p>

<p>Ready to build on your domain? <a href="/contact/" class="button">Get a Free Quote</a> — we respond within one business day.</p>
HTML
				,
			),
			array(
				'slug'    => 'digital-marketing',
				'title'   => 'Digital Marketing',
				'excerpt' => 'SEO, Google and Meta ads, content, and email automation — full-funnel digital marketing run by vetted agency partners, reported in numbers you can act on.',
				'content' => <<<'HTML'
<p>A premium domain gives you a head start in search and instant credibility with customers — but traffic still has to be earned. Domain Brothers works with a network of vetted marketing partners with <strong>27+ years of combined experience</strong> running campaigns for businesses from local services to national e-commerce brands. Because we broker domains for a living, we understand better than most agencies how domain authority, branding, and search behaviour fit together.</p>

<h2>Search Engine Optimization</h2>
<p>We cover all three layers of SEO: technical (crawlability, site speed, structured data), on-page (content targeting the queries your customers actually type), and off-page (earning links from relevant, reputable sites). Campaigns start with a keyword and competitor audit so budget goes to the terms most likely to produce revenue — not vanity rankings.</p>

<h2>Google Ads &amp; Meta Ads Management</h2>
<p>Paid search and social put you in front of buyers on day one. Our partners build campaigns around tracked conversions — calls, form fills, purchases — and report cost per lead, not clicks. Accounts are audited weekly; underperforming ads are paused and budgets shift to what works.</p>

<h2>Content Strategy &amp; Copywriting</h2>
<p>Search engines and AI assistants now reward pages that answer questions directly. We plan and write content mapped to real customer questions — service pages, comparison guides, FAQs — written by humans, edited for accuracy, and structured so both Google and answer engines can cite it.</p>

<h2>Email Marketing Automation</h2>
<p>Email remains the highest-ROI channel in digital marketing. We set up automated sequences — welcome flows, abandoned-cart recovery, post-purchase follow-ups — in platforms like Mailchimp and Klaviyo, so revenue arrives while you sleep.</p>

<h2>Analytics &amp; Reporting</h2>
<p>Every engagement includes GA4 and Search Console configured correctly, conversion tracking verified end-to-end, and a monthly plain-English report: what we did, what it produced, and what happens next.</p>

<h2>How We Work</h2>
<h3>1. Audit</h3>
<p>We review your current traffic, rankings, ad accounts, and competitors, and identify the fastest wins.</p>
<h3>2. Strategy</h3>
<p>You receive a 90-day plan with specific targets — traffic, leads, cost per acquisition — and a fixed monthly price.</p>
<h3>3. Execute and report</h3>
<p>We run the campaigns and send a monthly performance report; you keep full ownership and admin access to every account.</p>

<h2>Frequently Asked Questions</h2>
<h3>How long does SEO take to show results?</h3>
<p>Expect meaningful movement in 3–6 months for most markets. Quick technical fixes can lift traffic within weeks, but competitive rankings are earned over months — any agency promising page one in 30 days is guessing or gaming.</p>
<h3>What ad budget do I need to start?</h3>
<p>For most local and niche campaigns, $1,000–$2,500 per month in media spend is enough to gather reliable data and produce leads. We tell you honestly if your market needs more before you commit.</p>
<h3>Do you require long-term contracts?</h3>
<p>No. Engagements start with a 90-day initial term — the minimum needed to show real results — then continue month to month. You can leave any time after that with 30 days' notice and keep all accounts and data.</p>
<h3>How will I know it's working?</h3>
<p>Every campaign is tied to tracked conversions. Your monthly report shows leads generated, cost per lead, and revenue attributed — the same numbers we use to judge our own work.</p>

<p>Want the traffic your domain deserves? <a href="/contact/" class="button">Book a Free Strategy Call</a> and get a 90-day plan with no obligation.</p>
HTML
				,
			),
			array(
				'slug'    => 'software-development',
				'title'   => 'Software Development',
				'excerpt' => 'SaaS platforms, APIs, and integrations engineered by senior developers from a 27+ year agency network — fixed scopes, weekly demos, and code you own outright.',
				'content' => <<<'HTML'
<p>Custom software is where good ideas either become products or become expensive lessons. Domain Brothers' engineering partners — drawn from an agency network with <strong>27+ years of combined experience</strong> — have shipped SaaS platforms, internal tools, and integrations for startups and established businesses alike. Every project gets a senior engineer from day one, a written scope, and working software demonstrated every week, so you always know exactly where your budget is going.</p>

<h2>SaaS Platform Development</h2>
<p>From first prototype to paying customers: multi-tenant architecture, subscription billing through Stripe, role-based access, and an admin panel your team can actually use. We design for the load you will have in two years, not just the demo next month.</p>

<h2>API Design &amp; Integrations</h2>
<p>Well-designed REST and GraphQL APIs let your product plug into the tools your customers already use. We build APIs with versioning, authentication, and documentation included by default, and we integrate with third-party platforms — Stripe, Salesforce, HubSpot, QuickBooks, shipping carriers — without the brittle glue code that breaks at 2 a.m.</p>

<h2>Database Design &amp; Architecture</h2>
<p>Most slow software is slow because of its data layer. Our engineers design schemas around your real query patterns, index deliberately, and load-test before launch, so the application that is fast with 100 records stays fast with 10 million.</p>

<h2>Cloud Infrastructure &amp; DevOps</h2>
<p>We deploy to AWS and Google Cloud with infrastructure defined as code, automated CI/CD pipelines, monitoring, and daily backups. Deployments become a non-event: push, test, release — with instant rollback if anything looks wrong.</p>

<h2>Maintenance &amp; Long-Term Support</h2>
<p>Software is never finished. We offer monthly support retainers covering security patches, dependency updates, small features, and priority bug fixes — with guaranteed response times in writing.</p>

<h2>How We Work</h2>
<h3>1. Technical discovery</h3>
<p>A working session to map requirements, integrations, and risks. You get a written technical brief even if you build elsewhere.</p>
<h3>2. Scope and estimate</h3>
<p>A milestone-based plan with a price and delivery date for each stage — you approve every milestone before it starts.</p>
<h3>3. Build in weekly sprints</h3>
<p>Working software demonstrated every week in a staging environment you can click through yourself.</p>
<h3>4. Launch and handover</h3>
<p>Deployment, documentation, and a full handover of code and infrastructure credentials. The IP is yours.</p>

<h2>Frequently Asked Questions</h2>
<h3>How much does custom software development cost?</h3>
<p>A focused MVP typically costs $20,000–$60,000; larger platforms range higher. Because we quote per milestone, you can fund the first stage, evaluate the result, and decide whether to continue — you are never locked into the full budget up front.</p>
<h3>How long does it take to build an MVP?</h3>
<p>Most MVPs ship in 8–16 weeks. The discovery phase produces a week-by-week plan, and weekly demos mean you see progress from the second week — not a big reveal at the end.</p>
<h3>What technologies do you use?</h3>
<p>Primarily PHP/Laravel, Node.js, and Python on the backend, React and Vue on the frontend, and PostgreSQL or MySQL for data — mature, widely supported stacks that any competent developer can maintain after handover.</p>
<h3>Who owns the intellectual property?</h3>
<p>You do. Every contract assigns full IP ownership of the code, designs, and documentation to you on payment. We keep nothing proprietary in your stack.</p>

<p>Have a product in mind? <a href="/contact/" class="button">Discuss Your Requirements</a> — a senior engineer reviews every enquiry.</p>
HTML
				,
			),
			array(
				'slug'    => 'mobile-app-development',
				'title'   => 'Mobile App Development',
				'excerpt' => 'iOS and Android apps from concept to App Store launch — React Native, Swift, and Kotlin builds with store submission and post-launch support handled for you.',
				'content' => <<<'HTML'
<p>Turning a domain into a product often means putting it in your customers' pockets. Domain Brothers' mobile development partners — part of an agency network with <strong>27+ years of combined experience</strong> — have taken consumer and business apps from first sketch to live App Store and Google Play listings. We handle the parts most first-time founders underestimate: store review guidelines, push notification infrastructure, analytics, and the updates that keep an app alive after launch.</p>

<h2>Cross-Platform Development</h2>
<p>For most products, React Native or Flutter is the right call: one codebase runs on both iOS and Android, cutting build cost and time by 30–40% compared with two native apps, while still delivering native-feeling performance for the vast majority of use cases.</p>

<h2>Native iOS &amp; Android</h2>
<p>When your app depends on heavy device features — camera pipelines, Bluetooth hardware, background processing, ARKit — we build native in Swift and Kotlin. You get the full performance and platform integration that only native code provides.</p>

<h2>MVP Development &amp; Prototyping</h2>
<p>The cheapest mistake is the one you catch before building. We start with clickable prototypes you can put in front of real users within two weeks, then build a focused first version around the features those users actually respond to.</p>

<h2>App Store Launch &amp; ASO</h2>
<p>We prepare listings, screenshots, and metadata; manage TestFlight and Play Console beta programs; handle Apple's review process (including the rejections that stall most first submissions); and optimize your store listing so the right users find it.</p>

<h2>Post-Launch Maintenance</h2>
<p>iOS and Android each ship major updates every year, and an unmaintained app breaks within one or two cycles. Our maintenance retainers cover OS compatibility updates, crash monitoring, security patches, and incremental feature releases.</p>

<h2>How We Work</h2>
<h3>1. Product workshop</h3>
<p>We define the core user journey, cut the feature list to what launch actually requires, and agree success metrics.</p>
<h3>2. Prototype and validate</h3>
<p>A clickable design prototype in about two weeks — test it with real users before committing to development.</p>
<h3>3. Build and beta</h3>
<p>Development in two-week sprints with a new installable build on your own phone at the end of each one.</p>
<h3>4. Launch and iterate</h3>
<p>We manage store submission and release, then use live analytics and crash data to plan the next versions.</p>

<h2>Frequently Asked Questions</h2>
<h3>How much does it cost to build a mobile app?</h3>
<p>A cross-platform MVP typically costs $25,000–$60,000; complex or fully native apps run higher. The product workshop produces a fixed, milestone-based quote, and flexible payment plans are available on development fees.</p>
<h3>Should I build native or cross-platform?</h3>
<p>Cross-platform (React Native or Flutter) is right for roughly 80% of apps — it is faster and cheaper with near-native quality. Go native when you rely heavily on device hardware or need every millisecond of performance. We recommend the cheaper option whenever it genuinely fits.</p>
<h3>How long does app development take?</h3>
<p>From workshop to App Store launch, plan for 12–20 weeks for an MVP. You will have an installable beta on your own device around the halfway mark.</p>
<h3>Do you handle App Store and Google Play submission?</h3>
<p>Yes — accounts, certificates, listings, review responses, and release management are all included. Both store listings are registered under your accounts, so you keep full control.</p>

<p>Ready to put your brand on the home screen? <a href="/contact/" class="button">Start Your App Project</a> with a free product workshop consultation.</p>
HTML
				,
			),
			array(
				'slug'    => 'other-services',
				'title'   => 'Other Services',
				'excerpt' => 'Domain valuations, portfolio consulting, brand naming, DNS and email setup, and acquisition monitoring — everything around the domain, handled by the brokers who trade them daily.',
				'content' => <<<'HTML'
<p>Buying the domain is one decision; making it work for your business involves a dozen more. Domain Brothers — backed by an agency network with <strong>27+ years of combined experience</strong> — offers the supporting services that turn a domain purchase into a working brand: honest valuations, portfolio strategy, naming, technical setup, and ongoing monitoring. These are services delivered by people who broker domains every day, not generalists reading the same public price guides you can.</p>

<h2>Domain Valuation Reports</h2>
<p>Whether you are selling, buying, insuring, or raising finance against a domain, you need a defensible number. Our written valuation reports combine comparable-sale data, search volume, TLD strength, and brandability into a documented market value you can hand to a buyer, a bank, or a tax adviser.</p>

<h2>Domain Portfolio Consulting</h2>
<p>Most portfolios carry dead weight — renewals on names that will never sell, while strong names sit unlisted. We audit your holdings, tell you plainly which domains to sell, hold, or drop, and set realistic pricing so your portfolio produces income instead of renewal invoices.</p>

<h2>Brand Name Development</h2>
<p>Naming a company backwards — falling in love with a name whose domain is taken — is expensive. We run naming the right way: shortlists screened against available (or acquirable) domains, preliminary trademark checks, and social handle availability, so the name you choose is a name you can actually own everywhere.</p>

<h2>DNS &amp; Business Email Setup</h2>
<p>A new domain is only useful once it resolves. We configure DNS correctly the first time — including SPF, DKIM, and DMARC records so your email lands in inboxes rather than spam folders — and set up business email on Google Workspace or Microsoft 365, with migration from your old addresses handled for you.</p>

<h2>Domain Monitoring &amp; Acquisition Watch</h2>
<p>The domain you want today may expire or come to market tomorrow. We monitor target domains for expiry, ownership changes, and listing events, and can open anonymous negotiations the moment an opportunity appears — before the name hits public auction.</p>

<h2>How We Work</h2>
<h3>1. Tell us what you need</h3>
<p>Send the domain, portfolio, or naming brief through our contact form — we respond within one business day.</p>
<h3>2. Fixed quote</h3>
<p>Every service is quoted as a fixed fee in writing before any work begins. No hourly surprises.</p>
<h3>3. Delivery</h3>
<p>Valuations and audits are delivered as written reports; technical setups are tested end-to-end and documented before handover.</p>

<h2>Frequently Asked Questions</h2>
<h3>How much does a domain valuation cost?</h3>
<p>A single-domain written valuation report starts at $199 and is delivered within 3–5 business days. Portfolio valuations are quoted by size, and the fee is credited back if you later sell the domain through Domain Brothers.</p>
<h3>Can you manage my domain portfolio for me?</h3>
<p>Yes. We offer ongoing portfolio management covering renewals, listings, inbound offers, and negotiation, under a simple agreement where you approve every sale before it happens.</p>
<h3>Do you handle trademark registration?</h3>
<p>We run preliminary trademark screening as part of every naming project to flag obvious conflicts early, then refer you to a licensed trademark attorney for filing. We tell you when you need a lawyer — we don't pretend to be one.</p>
<h3>How quickly can you set up DNS and email on a new domain?</h3>
<p>Standard DNS and business email setup completes within 24–48 hours of receiving access, including SPF, DKIM, and DMARC configuration and deliverability testing.</p>

<p>Need something around your domain rather than the domain itself? <a href="/contact/" class="button">Contact Us</a> and tell us what you're trying to do — we'll point you straight even if it's not a service we sell.</p>
HTML
				,
			),
		);
	}
}

add_action( 'init', function () {
	if ( empty( $_GET['db_make_service_pages'] ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}

	// Nonce gate.
	if ( empty( $_GET['_wpnonce'] ) || ! wp_verify_nonce( $_GET['_wpnonce'], 'db_make_service_pages' ) ) {
		$confirm_url = wp_nonce_url( add_query_arg( 'db_make_service_pages', '1', home_url( '/' ) ), 'db_make_service_pages' );
		wp_die( 'Create / refresh the 5 service pages? <a href="' . esc_url( $confirm_url ) . '">Confirm</a>', 'DB Service Pages', array( 'response' => 200 ) );
	}

	$results = array();
	foreach ( db_service_page_defs() as $def ) {
		$existing = get_page_by_path( $def['slug'] );
		$page_data = array(
			'post_title'   => $def['title'],
			'post_content' => $def['content'],
			'post_excerpt' => $def['excerpt'],
			'post_status'  => 'publish',
			'post_type'    => 'page',
			'post_name'    => $def['slug'],
		);
		if ( $existing ) {
			$page_data['ID'] = $existing->ID;
			wp_update_post( $page_data );
			$results[] = 'Updated: /' . $def['slug'] . '/';
		} else {
			$id = wp_insert_post( $page_data );
			$results[] = $id && ! is_wp_error( $id ) ? 'Created: /' . $def['slug'] . '/' : 'Failed: ' . $def['slug'];
		}
	}

	$list = '<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $results ) ) . '</li></ul>';
	wp_die( 'DB Service Pages — Done:<br>' . $list . '<br><a href="' . esc_url( home_url( '/about-us/' ) ) . '">View About Us</a>', 'DB Service Pages', array( 'response' => 200 ) );
} );

/* ============================================================
   BLOCK 13.5 — DB /our-services/ overview: add the missing cards
   ============================================================ */

/*
 * /our-services/ only ever listed 3 of the 5 real services as .shadowBox
 * cards (Buy Domains, Sell Domains — now hidden site-wide, Website Design
 * & Development) — Digital Marketing, Software Development, Mobile App
 * Development, and Other Services all already have their own live,
 * fully-written, SEO-tagged pages (see db_service_page_defs() above and
 * db_seo_defs() in db-seo-meta-block.php — those pages already have real
 * <title>/<meta description>/<meta keywords> confirmed live), they were
 * simply never linked to from this overview page, so a visitor landing
 * here would never find them. Adds the 4 missing cards, each linking to
 * its already-existing dedicated page, idempotently (checked by heading
 * text so re-running this never duplicates a card).
 * Trigger: /?db_fix_services_page=1 (admin only, nonce-protected confirm).
 */

if ( ! function_exists( 'db_missing_service_cards' ) ) {
	function db_missing_service_cards() {
		return array(
			array(
				'heading' => 'Digital Marketing',
				'slug'    => 'digital-marketing',
				'p1'      => 'SEO, Google and Meta advertising, content marketing, and email automation — run by the same vetted agency network behind everything else we offer. We report in numbers you can act on: traffic, leads, and revenue, not vanity metrics.',
				'p2'      => 'Every engagement starts with a free strategy call, so the plan matches your budget and goals before anything is booked.',
			),
			array(
				'heading' => 'Software Development',
				'slug'    => 'software-development',
				'p1'      => 'SaaS platforms, APIs, and system integrations engineered by a senior development team from our 27+ year agency network. Fixed scopes and weekly demos, with code you own outright when the project is done.',
				'p2'      => 'From a single integration to a full platform rebuild, you get one point of contact and a written scope before any work starts.',
			),
			array(
				'heading' => 'Mobile App Development',
				'slug'    => 'mobile-app-development',
				'p1'      => 'iOS and Android apps from concept to App Store launch, built in React Native, Swift, or Kotlin depending on what the project actually needs. Store submission is handled for you.',
				'p2'      => '30 days of post-launch support are included with every build, so a rough edge after release doesn\'t become your problem to solve alone.',
			),
			array(
				'heading' => 'Other Services',
				'slug'    => 'other-services',
				'p1'      => 'Domain valuations, portfolio consulting, brand naming, DNS and email setup, and acquisition monitoring — everything around the domain itself, handled by brokers who trade domains daily.',
				'p2'      => 'If it touches your domain portfolio and isn\'t listed elsewhere on this page, ask — there\'s a good chance we already handle it.',
			),
		);
	}
}

add_action( 'init', function () {
	if ( empty( $_GET['db_fix_services_page'] ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( empty( $_GET['_wpnonce'] ) || ! wp_verify_nonce( $_GET['_wpnonce'], 'db_fix_services_page' ) ) {
		$confirm_url = wp_nonce_url( add_query_arg( 'db_fix_services_page', '1', home_url( '/' ) ), 'db_fix_services_page' );
		wp_die( 'Add the missing service cards to /our-services/? <a href="' . esc_url( $confirm_url ) . '">Confirm</a>', 'DB Services Page', array( 'response' => 200 ) );
	}

	$page = get_page_by_path( 'our-services' );
	if ( ! $page ) {
		wp_die( '/our-services/ page not found.', 'DB Services Page', array( 'response' => 200 ) );
	}

	$content = $page->post_content;
	$added   = array();
	$skipped = array();
	$pending = array();

	foreach ( db_missing_service_cards() as $card ) {
		// Idempotent: skip any card whose heading text is already present
		// (as plain text, ignoring markup) anywhere in the page.
		if ( false !== stripos( wp_strip_all_tags( $content ), $card['heading'] ) ) {
			$skipped[] = $card['heading'] . ' (already present)';
			continue;
		}
		$pending[] = $card;
		$added[]   = $card['heading'];
	}

	// Two cards per row, same as the existing Buy Domains / Sell Domains
	// pair — a single card alone in its own row (as the very next one,
	// Website Design & Development, already sits pre-existing) reads as
	// half-empty on anything wider than a phone.
	for ( $i = 0; $i < count( $pending ); $i += 2 ) {
		$pair = array_slice( $pending, $i, 2 );
		$cols = '';
		foreach ( $pair as $card ) {
			$cols .= sprintf(
				'<div class="wp-block-column is-layout-flow wp-block-column-is-layout-flow"><div class="shadowBox mb-25 mt-25"><h5 class="wp-block-heading"><strong>%1$s</strong></h5><p>%2$s</p><p>%3$s</p><div class="mb-25"><div class="wp-block-buttons"><div class="wp-block-button"><a href="%4$s" class="wp-block-button__link has-text-align-center wp-element-button">Learn More</a></div></div></div></div></div>',
				esc_html( $card['heading'] ),
				esc_html( $card['p1'] ),
				esc_html( $card['p2'] ),
				esc_url( home_url( '/' . $card['slug'] . '/' ) )
			);
		}
		$content .= "\n\n" . '<div class="wp-block-columns is-layout-flex wp-block-columns-is-layout-flex">' . $cols . '</div>';
	}

	if ( ! empty( $added ) ) {
		wp_update_post( array( 'ID' => $page->ID, 'post_content' => $content ) );
	}

	$msg = '';
	if ( ! empty( $added ) ) {
		$msg .= 'Added: ' . implode( ', ', $added ) . '<br>';
	}
	if ( ! empty( $skipped ) ) {
		$msg .= 'Skipped: ' . implode( ', ', $skipped ) . '<br>';
	}
	wp_die( 'DB Services Page — Done:<br>' . $msg . '<br><a href="' . esc_url( home_url( '/our-services/' ) ) . '">View /our-services/</a>', 'DB Services Page', array( 'response' => 200 ) );
} );

/* ============================================================
   BLOCK 14 — (removed) DB DevOne logo fix for ?lis=y pages
   ============================================================
   db-safety-block.php now 301-redirects every ?lis=y domain-page request to
   the canonical URL before the template (and this filter/wp_head hook) ever
   runs, so this branding patch for that legacy page's own footer logo is
   unreachable. Removed rather than left as dead code. */

/* ============================================================
   PHASE 4 — CRM Lead Management
   ============================================================ */
require_once __DIR__ . '/db-crm-block.php';

/* ============================================================
   EMAIL + THANK-YOU BLOCK — Branded emails & thank-you page
   ============================================================ */
require_once __DIR__ . '/db-emails-block.php';
require_once __DIR__ . '/db-email-thankyou-block.php';
require_once __DIR__ . '/db-acquire-prefill-block.php';
require_once __DIR__ . '/db-hosting-catalog-block.php';
require_once __DIR__ . '/db-removed-services-block.php';
require_once __DIR__ . '/db-request-forms-block.php';
require_once __DIR__ . '/db-kb-block.php';
require_once __DIR__ . '/db-qa-admin-block.php';
require_once __DIR__ . '/db-chat-block.php';
require_once __DIR__ . '/db-category-intro-block.php';
require_once __DIR__ . '/db-webp-block.php';
require_once __DIR__ . '/db-epp-guide-block.php';
require_once __DIR__ . '/db-account-actions-block.php';
require_once __DIR__ . '/db-account-security-block.php';
require_once __DIR__ . '/db-account-email-block.php';
require_once __DIR__ . '/db-notify-admin-block.php';

/* ============================================================
   PHASE 2 — Stripe Checkout, Webhooks & Payment Integration
   ============================================================ */
require_once __DIR__ . '/db-stripe-block.php';
require_once __DIR__ . '/db-plan-lifecycle-block.php';
require_once __DIR__ . '/db-domain-details-block.php';

/* ============================================================
   ANALYTICS — CRM dashboard charts (leads, pipeline, sources)
   ============================================================ */
require_once __DIR__ . '/db-analytics-block.php';

/* ============================================================
   PWA — installable app + home-screen support
   ============================================================ */
require_once __DIR__ . '/db-pwa-block.php';

/* ============================================================
   TLS — forced HTTPS, HSTS, upgrade-insecure-requests
   ============================================================ */
require_once __DIR__ . '/db-tls-block.php';

/* ============================================================
   SEO META — Yoast-aware per-page titles/descriptions/keywords
   ============================================================ */
require_once __DIR__ . '/db-seo-meta-block.php';

/* ============================================================
   MOBILE NAV — site-wide hamburger drawer
   ============================================================ */
require_once __DIR__ . '/db-mobilenav-block.php';

/* ============================================================
   SAFETY — fatal-error recorder + branded failure page
   ============================================================ */
require_once __DIR__ . '/db-safety-block.php';
require_once __DIR__ . '/db-crawl-block.php'; // canonical URLs, crawl traps, faceted noindex, robots.txt
require_once __DIR__ . '/db-schema-block.php'; // Rank Math JSON-LD repairs (logo, author, relative ids, breadcrumbs)
if ( is_readable( __DIR__ . '/db-log-block.php' ) ) {
	require_once __DIR__ . '/db-log-block.php'; // log manager: Tools > Error log
}

/* ============================================================
   DOMAIN PAGE — restores theme CSS + Make an Offer modal
   ============================================================ */
require_once __DIR__ . '/db-domain-page-block.php';

/* ============================================================
   NEWS — live RSS feed on /news/, duplicate-image fix on posts
   ============================================================ */
require_once __DIR__ . '/db-news-block.php';

/* ============================================================
   BREADCRUMBS — real trail on every front-end template
   ============================================================ */
require_once __DIR__ . '/db-breadcrumbs-block.php';

/* ============================================================
   CACHE — never-cache rules ahead of turning on LiteSpeed Cache
   ============================================================ */
require_once __DIR__ . '/db-cache-block.php';

/* ============================================================
   OKF — Open Knowledge Format bundle for AI agents
   ============================================================ */
require_once __DIR__ . '/db-okf-block.php';

/* ============================================================
   ON-PAGE SEO — noscript fallback, image lazy-loading, 404 recovery
   ============================================================ */
require_once __DIR__ . '/db-onpage-seo-block.php';

/* ============================================================
   /all-domains/ FILTER + SORT BAR
   ============================================================ */
require_once __DIR__ . '/db-domain-filter-block.php';
require_once __DIR__ . '/db-hero-showcase-block.php';

/* ============================================================
   RECOMMENDED DOMAINS + EXIT OFFER ON DOMAIN PAGES
   ============================================================ */
require_once __DIR__ . '/db-recommend-block.php';
require_once __DIR__ . '/db-exit-offer-block.php';
require_once __DIR__ . '/db-events-block.php';
require_once __DIR__ . '/db-page-actions-block.php';
require_once __DIR__ . '/db-offer-page-block.php';

/* ============================================================
   DESIGN REFRESH — the exit-offer popup's look, site-wide
   ============================================================ */
require_once __DIR__ . '/db-design-block.php';
require_once __DIR__ . '/db-perf-block.php';
require_once __DIR__ . '/db-listing-state-block.php';
require_once __DIR__ . '/db-orders-block.php';
require_once __DIR__ . '/db-offers-block.php';
require_once __DIR__ . '/db-sold-block.php';
require_once __DIR__ . '/db-hits-block.php';
require_once __DIR__ . '/db-modern-block.php';
require_once __DIR__ . '/db-wishlist-block.php';
require_once __DIR__ . '/db-account-block.php';
require_once __DIR__ . '/db-ads-block.php';
require_once __DIR__ . '/db-cluster-block.php';
require_once __DIR__ . '/db-turnstile-block.php';
require_once __DIR__ . '/db-launch-block.php';
require_once __DIR__ . '/db-sales-block.php';
require_once __DIR__ . '/db-sales-ops-block.php';
require_once __DIR__ . '/db-domain-tools-block.php';
require_once __DIR__ . '/db-platform-block.php';
require_once __DIR__ . '/db-pagecache-block.php';
require_once __DIR__ . '/db-delay-block.php';
require_once __DIR__ . '/db-pages-block.php';
require_once __DIR__ . '/db-sections-block.php';
require_once __DIR__ . '/db-priced-block.php';
require_once __DIR__ . '/db-seo-audit-block.php';
require_once __DIR__ . '/db-rankmath-block.php';
require_once __DIR__ . '/db-focus-block.php';
require_once __DIR__ . '/db-header-block.php';
require_once __DIR__ . '/db-index-policy-block.php';
require_once __DIR__ . '/db-transfer-block.php';
require_once __DIR__ . '/db-form-entries-block.php';
require_once __DIR__ . '/db-service-art-block.php';
require_once __DIR__ . '/db-handles-block.php';
require_once __DIR__ . '/db-offer-page-block.php';
require_once __DIR__ . '/db-designer-bridge-block.php';
require_once __DIR__ . '/db-payment-plans-block.php';
require_once __DIR__ . '/db-wishlist-intro-block.php';
require_once __DIR__ . '/db-spamguard-block.php';
require_once __DIR__ . '/db-image-guard-block.php';
require_once __DIR__ . '/db-register-block.php';
require_once __DIR__ . '/db-account-ui-block.php';
require_once __DIR__ . '/db-account-data-block.php';
require_once __DIR__ . '/db-policies-block.php';
require_once __DIR__ . '/db-service-template-block.php';
require_once __DIR__ . '/db-domain-lookup-block.php';
require_once __DIR__ . '/db-tool-pages-block.php';
require_once __DIR__ . '/db-resolve-tools-block.php';
require_once __DIR__ . '/db-learn-pages-block.php';
require_once __DIR__ . '/db-site-hygiene-block.php';
require_once __DIR__ . '/db-search-log-block.php';
require_once __DIR__ . '/db-alerts-block.php';
require_once __DIR__ . '/db-article-block.php';
if ( is_readable( __DIR__ . '/db-landing-pages-block.php' ) ) {
	require_once __DIR__ . '/db-landing-pages-block.php'; // Acquire page copy and shared landing pieces
}
if ( is_readable( __DIR__ . '/db-links-block.php' ) ) {
	require_once __DIR__ . '/db-links-block.php'; // internal linking network
}
// Loaded only when present, so a partial plugin upload (main file updated,
// new block missing) can never take the whole site down with a fatal error.
// Seller marketplace phase 1: list your domains with us (switch: option db_seller_on; staging only by default).
if ( is_readable( __DIR__ . '/db-seller-block.php' ) && is_readable( __DIR__ . '/db-seller-lib.php' ) ) {
	require_once __DIR__ . '/db-seller-block.php';
	// Stripe Connect for sellers: onboarding, platform products, storefront, destination charges.
	if ( is_readable( __DIR__ . '/db-connect-block.php' ) ) {
		require_once __DIR__ . '/db-connect-block.php';
	}
}
// White-label domain registration (Host IT Smart WHMCS backend): settings, API wrapper, health check.
if ( is_readable( __DIR__ . '/db-domainreg-block.php' ) && is_readable( __DIR__ . '/db-domainreg-lib.php' ) ) {
	require_once __DIR__ . '/db-domainreg-block.php';
}
/*
 * "?domain=name" on an ordinary page (old contact and offer links) is read by
 * WordPress as a request for the domain post of that name, which redirected
 * the visitor away from the page (bug RS-1). On a page URL, the parameter is
 * only data: drop it from the query so the page itself loads.
 */
add_filter( 'request', function ( $vars ) {
	if ( isset( $vars['domain'], $_GET['domain'] ) && ! is_admin() ) { // phpcs:ignore WordPress.Security.NonceVerification
		$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( '' !== $path && 0 !== strpos( $path, 'domains/' ) && get_page_by_path( $path ) ) {
			unset( $vars['domain'], $vars['post_type'], $vars['name'] );
			$vars['pagename'] = $path;
		}
	}
	return $vars;
} );

/* Contact links from domain pages ("?dom=name&topic=develop") fill in the form, in the server HTML. */
add_filter( 'wpcf7_form_tag', function ( $tag ) {
	if ( is_admin() || empty( $tag['name'] ) ) {
		return $tag;
	}
	$dom = isset( $_GET['dom'] ) ? $_GET['dom'] : ( isset( $_GET['domain'] ) ? $_GET['domain'] : '' ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	$dom = strtolower( preg_replace( '/[^a-z0-9.-]/i', '', sanitize_text_field( wp_unslash( (string) $dom ) ) ) );
	if ( '' === $dom ) {
		return $tag;
	}
	if ( 'contact-domain' === $tag['name'] ) {
		$tag['values'] = array( $dom );
	} elseif ( 'contact-msg' === $tag['name'] && isset( $_GET['topic'] ) && 'develop' === sanitize_key( wp_unslash( $_GET['topic'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$tag['values'] = array( 'I own ' . $dom . ' and would like help developing it (website, app or marketing).' );
	}
	return $tag;
} );

/*
 * Form fields without a label (bug A-1): several service forms use
 * placeholders only, so screen readers announced "edit text". Give every
 * field that has no aria-label one, from its placeholder or a known name.
 */
add_filter( 'wpcf7_form_elements', function ( $html ) {
	$names = array( 'contact-name' => 'Your name', 'contact-email' => 'Your email', 'contact-phone' => 'Phone number', 'contact-interest' => 'What you are interested in', 'contact-domain' => 'Domain name', 'contact-msg' => 'Your message', 'your-name' => 'Your name', 'your-email' => 'Your email', 'your-message' => 'Your message' );
	return (string) preg_replace_callback( '/<(input|select|textarea)\b([^>]*)>/i', function ( $m ) use ( $names ) {
		$attrs = $m[2];
		if ( preg_match( '/\baria-label(ledby)?=/i', $attrs ) || preg_match( '/type="(hidden|submit|button|checkbox|radio)"/i', $attrs ) || ! preg_match( '/\bname="([^"]+)"/i', $attrs, $n ) ) {
			return $m[0];
		}
		$label = '';
		if ( preg_match( '/\bplaceholder="([^"]+)"/i', $attrs, $ph ) ) {
			$label = html_entity_decode( $ph[1], ENT_QUOTES );
		}
		$key = preg_replace( '/\[\]$/', '', $n[1] );
		if ( isset( $names[ $key ] ) ) {
			$label = $names[ $key ];
		}
		if ( '' === trim( $label ) ) {
			$label = ucfirst( trim( str_replace( array( '-', '_' ), ' ', $key ) ) );
		}
		$close = '>';
		if ( '/' === substr( rtrim( $attrs ), -1 ) ) {
			$attrs = substr( rtrim( $attrs ), 0, -1 );
			$close = ' />';
		}
		return '<' . $m[1] . rtrim( $attrs ) . ' aria-label="' . esc_attr( $label ) . '"' . $close;
	}, $html );
}, 20 );

/*
 * Pagination and search edge cases (bugs RS-3, RS-4, RS-5):
 *  - a page number past the last page of a list (/news/page/99/) is a 404;
 *  - /all-domains/ shows every name on one page, so /all-domains/page/2/ is
 *    a duplicate and redirects to /all-domains/;
 *  - an empty search (/?s=) goes to the full domain list.
 */
add_action( 'template_redirect', function () {
	global $wp_query;
	if ( is_admin() || ! $wp_query instanceof WP_Query ) {
		return;
	}
	$paged = (int) get_query_var( 'paged' );
	if ( is_search() && isset( $_GET['s'] ) && '' === trim( (string) wp_unslash( $_GET['s'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		wp_safe_redirect( home_url( '/all-domains/' ), 302 );
		exit;
	}
	if ( $paged > 1 && is_page( 'all-domains' ) ) {
		wp_safe_redirect( get_permalink( get_queried_object_id() ), 301 );
		exit;
	}
	if ( $paged > 1 && ( is_home() || is_archive() ) && $paged > max( 1, (int) $wp_query->max_num_pages ) ) {
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
}, 2 );

/* Internal links to retired slugs (bug RS-6): point them straight at the current pages, sparing a redirect. */
add_action( 'template_redirect', function () {
	if ( is_admin() || wp_doing_ajax() || is_feed() ) {
		return;
	}
	$map = array(
		'/digital-marketing/'      => '/digital-marketing-services/',
		'/software-development/'   => '/custom-software-development-services/',
		'/other-services/'         => '/our-services/',
		'/web-hosting-maintenance-services/' => '/our-services/',
		'/mobile-app-development/' => '/mobile-app-development-services/',
	);
	$home = untrailingslashit( home_url() );
	$from = array();
	$to   = array();
	foreach ( $map as $old => $new ) {
		foreach ( array( $home, '' ) as $base ) {
			$from[] = 'href="' . $base . $old . '"';
			$to[]   = 'href="' . $home . $new . '"';
			$from[] = 'href="' . $base . rtrim( $old, '/' ) . '"';
			$to[]   = 'href="' . $home . $new . '"';
		}
	}
	ob_start( function ( $html ) use ( $from, $to ) {
		return is_string( $html ) && '' !== $html ? str_replace( $from, $to, $html ) : $html;
	} );
}, 4 );

if ( ! function_exists( 'db_on_canonical_host' ) ) {
	/**
	 * True when the request came in on the site's own host (the stored "home"
	 * option). Hosting preview hosts rewrite home_url() per request, so links
	 * built there must not be cached for everyone. CLI and cron count as canonical.
	 */
	function db_on_canonical_host() {
		if ( empty( $_SERVER['HTTP_HOST'] ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return true;
		}
		global $wpdb;
		static $home = null;
		if ( null === $home ) {
			$home = strtolower( (string) wp_parse_url( (string) $wpdb->get_var( "SELECT option_value FROM {$wpdb->options} WHERE option_name = 'home' LIMIT 1" ), PHP_URL_HOST ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
		$host = strtolower( preg_replace( '/:\d+$/', '', (string) wp_unslash( $_SERVER['HTTP_HOST'] ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		return '' === $home || $host === $home;
	}
}
// Payment plans in the customer account (plans need an account; schedule and next payment in My account).
if ( is_readable( __DIR__ . '/db-account-plans-block.php' ) ) {
	require_once __DIR__ . '/db-account-plans-block.php';
}
// The designer's UI fixes (bundled from the standalone add-on; stands down while the add-on is active).
if ( is_readable( __DIR__ . '/db-ui-fixes-block.php' ) && is_readable( __DIR__ . '/designer/ui-fixes/includes/html-filters.php' ) ) {
	require_once __DIR__ . '/db-ui-fixes-block.php';
}
// Contextual internal links: first mention of a topic links to the page that owns it.
if ( is_readable( __DIR__ . '/db-autolink-block.php' ) ) {
	require_once __DIR__ . '/db-autolink-block.php';
}
// Motion layer: scroll reveal, page cross-fade, smooth hover and press (CSS only).
if ( is_readable( __DIR__ . '/db-design26-block.php' ) ) {
	require_once __DIR__ . '/db-design26-block.php';
}
if ( is_readable( __DIR__ . '/db-motion-block.php' ) ) {
	require_once __DIR__ . '/db-motion-block.php';
}
if ( is_readable( __DIR__ . '/db-faq-block.php' ) ) {
	require_once __DIR__ . '/db-faq-block.php';
}
if ( is_readable( __DIR__ . '/db-team-block.php' ) ) {
	require_once __DIR__ . '/db-team-block.php';
}
if ( is_readable( __DIR__ . '/db-forms-block.php' ) ) {
	require_once __DIR__ . '/db-forms-block.php';
}
foreach ( array( 'db-consent-block.php', 'db-footer-links-block.php', 'db-service-redirects-block.php', 'db-test-data-block.php' ) as $db_optional_block ) {
	if ( is_readable( __DIR__ . '/' . $db_optional_block ) ) {
		require_once __DIR__ . '/' . $db_optional_block;
	}
}
unset( $db_optional_block );
