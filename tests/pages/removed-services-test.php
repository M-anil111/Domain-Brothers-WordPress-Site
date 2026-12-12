<?php
/**
 * Offline check: old hosting, server and e-mail service addresses redirect to live pages.
 * Run: php tests/pages/removed-services-test.php
 */
define( 'ABSPATH', __DIR__ );
function add_action() {}
require dirname( __DIR__, 2 ) . '/db-custom-blocks/db-removed-services-block.php';
$pass = 0;
$fail = 0;
function check( $name, $ok ) {
	global $pass, $fail;
	if ( $ok ) {
		$pass++;
		echo "PASS $name\n";
	} else {
		$fail++;
		echo "FAIL $name\n";
	}
}
$cases = array(
	'/hosting/shared/'                         => '/our-services/',
	'/hosting/'                                => '/our-services/',
	'/servers/linux-vps/'                      => '/our-services/',
	'/email/google-workspace/'                 => '/our-services/',
	'/Email/Microsoft-365'                     => '/our-services/',
	'/hosting-plans/'                          => '/our-services/',
	'/hosting-deals/'                          => '/our-services/',
	'/website-builder/'                        => '/our-services/',
	'/web-hosting-maintenance-services/'       => '/our-services/',
	'/hosting-sitemap.xml'                     => '/sitemap_index.xml',
	'/help/web-hosting/'                       => '/help/',
	'/help/vps-and-servers/what-is-a-vps/'     => '/help/',
	'/help/email-and-ssl/why-is-my-site-not-secure/' => '/help/ssl-certificates/',
	'/request/hosting-advice/'                 => '/request/',
	'/request/server-quote/'                   => '/request/',
	'/request/email-setup/'                    => '/request/',
	'/request/website-migration/'              => '/request/',
);
foreach ( $cases as $from => $to ) {
	check( "$from -> $to", db_removed_target( $from ) === $to );
}
foreach ( array( '/', '/ssl-certificates/', '/help/', '/help/domain-basics/', '/request/question/', '/emails/', '/hosting-company-names/', '/domains/hosting.com/', '/our-services/', '/domain-tools/' ) as $keep ) {
	check( "$keep is not redirected", '' === db_removed_target( $keep ) );
}
echo "\n$pass passed, $fail failed\n";
exit( $fail ? 1 : 0 );
