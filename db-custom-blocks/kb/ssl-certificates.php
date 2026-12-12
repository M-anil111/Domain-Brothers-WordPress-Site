<?php
/**
 * Help Center: SSL certificates. See db-kb-block.php for the format and the tokens.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'meta'  => array(
		'slug'    => 'ssl-certificates',
		'title'   => 'SSL certificates',
		'intro'   => 'What an SSL certificate does, which type to choose, how to check one and how to fix "Not secure" warnings.',
		'icon'    => 'lock',
		'keyword' => 'SSL certificate',
		'order'   => 130,
	),
	'items' => array(
		array(
			'slug'    => 'what-is-an-ssl-certificate-and-do-i-need-one',
			'q'       => 'What is an SSL certificate and do I need one?',
			'a'       => '<p>An SSL certificate is a file that lets browsers open an encrypted connection to your website, so logins, forms and payments cannot be read on the way. Yes, you need one for any site with forms, logins or payments, and browsers warn visitors about sites without one.</p><p>When a certificate is installed, your address starts with <strong>https://</strong> and visitors see a padlock. Without it, browsers show "Not secure". Today the technology is called TLS, but the name SSL is still used everywhere.</p><p>Our <a href="{{site}}/ssl-certificates/">SSL certificates</a> start at {{from:ssl-certificates}} a year. To see what a site presents today, use the <a href="{{site}}/domain-tools/ssl-certificate-checker/">SSL certificate checker</a>.</p>',
			'tags'    => array( 'ssl', 'tls', 'https', 'padlock', 'encryption', 'secure site', 'ssl certificate', 'what is ssl' ),
			'pages'   => array( 'ssl-certificates' ),
			'related' => array( 'domain-validated-vs-wildcard-ssl-certificates', 'why-does-my-site-say-not-secure' ),
			'pop'     => true,
			'src'     => array( array( 'Let\'s Encrypt: how it works', 'https://letsencrypt.org/how-it-works/' ) ),
		),
		array(
			'slug'    => 'domain-validated-vs-wildcard-ssl-certificates',
			'q'       => 'What is the difference between domain validation (DV) and wildcard SSL?',
			'a'       => '<p>They answer two different questions. <strong>Domain validation (DV)</strong> describes how the certificate is checked; <strong>wildcard</strong> describes which names it covers.</p><p>A DV certificate proves that you control the domain and is issued fast. OV and EV certificates also verify the organisation behind the site. A wildcard certificate covers your main domain and all of its subdomains, such as shop.yourcompany.com and mail.yourcompany.com, with one certificate.</p><p>Our range has three DV certificates:</p><ul><li><strong>Single Domain DV SSL</strong> protects one domain.</li><li><strong>Multi Domain DV SSL</strong> includes 2 extra names (SAN).</li><li><strong>Wildcard DV SSL</strong> covers the main domain and unlimited subdomains.</li></ul><p>Choose single for one site, multi-domain for a few different names, and wildcard when you have many subdomains. See prices on the <a href="{{site}}/ssl-certificates/">SSL certificates page</a>, and read <a href="{{site}}/help/ssl-certificates/what-is-an-ssl-certificate-and-do-i-need-one/">what an SSL certificate does</a> first if the term is new.</p>',
			'tags'    => array( 'dv ssl', 'wildcard ssl', 'multi domain ssl', 'san certificate', 'ov', 'ev', 'subdomains', 'single domain' ),
			'pages'   => array( 'ssl-certificates' ),
			'related' => array( 'what-is-an-ssl-certificate-and-do-i-need-one' ),
			'pop'     => false,
		),
		array(
			'slug'    => 'why-does-my-site-say-not-secure',
			'q'       => 'Why does my website say "Not secure"?',
			'a'       => '<p>Browsers show "Not secure" when a page is loaded over plain HTTP, or when the HTTPS connection has a problem. There are four usual causes:</p><ol><li><strong>No certificate</strong>: the site has no SSL certificate installed, so only HTTP works.</li><li><strong>Expired certificate</strong>: the certificate passed its end date. Browsers show a full-page warning.</li><li><strong>Wrong name</strong>: the certificate was issued for another name, for example example.com but not www.example.com.</li><li><strong>Mixed content</strong>: the page loads, but some images or scripts still load over HTTP.</li></ol><p>Run the <a href="{{site}}/domain-tools/ssl-certificate-checker/">SSL certificate checker</a> to see the issuer, the dates and whether the certificate covers the exact name. If the certificate is fine, read about <a href="{{site}}/help/ssl-certificates/what-is-mixed-content-and-how-do-i-fix-it/">mixed content</a>. If you need a certificate, see our <a href="{{site}}/ssl-certificates/">SSL certificates</a>.</p>',
			'tags'    => array( 'not secure warning', 'connection not private', 'https error', 'ssl error', 'browser warning', 'padlock missing' ),
			'pages'   => array( 'ssl-certificates', 'domain-tools/ssl-certificate-checker' ),
			'related' => array( 'what-is-mixed-content-and-how-do-i-fix-it', 'how-do-i-check-an-ssl-certificate' ),
			'pop'     => false,
		),
		array(
			'slug'    => 'how-do-i-install-an-ssl-certificate',
			'q'       => 'How do I install an SSL certificate?',
			'a'       => '<p>Many hosts install a certificate for you. For a certificate you buy separately, the steps are the same everywhere.</p><ol><li>Order the certificate and complete domain validation by proving you control the domain.</li><li>Generate a certificate request (CSR) on the server or in your control panel. Keep the private key on the server and never share it.</li><li>Install the issued certificate and its chain in the control panel or web server.</li><li>Redirect HTTP to HTTPS and update any internal links.</li><li>Check the result with the <a href="{{site}}/domain-tools/ssl-certificate-checker/">SSL certificate checker</a>.</li></ol><p>If you are not sure which step to use for your server, <a href="{{site}}/request/question/">send us a question</a> and a person will answer within one business day. You can read the certificate details you receive with the <a href="{{site}}/domain-tools/certificate-decoder/">certificate decoder</a>. Compare options on the <a href="{{site}}/ssl-certificates/">SSL certificates page</a>.</p>',
			'tags'    => array( 'install ssl', 'csr', 'private key', 'certificate installation', 'activate ssl', 'enable https' ),
			'pages'   => array( 'ssl-certificates' ),
			'related' => array( 'how-long-does-ssl-certificate-issuance-take', 'how-do-i-check-an-ssl-certificate' ),
			'pop'     => false,
		),
		array(
			'slug'    => 'how-long-does-ssl-certificate-issuance-take',
			'q'       => 'How long does it take to get an SSL certificate?',
			'a'       => '<p>A domain-validated (DV) certificate is issued quickly once you have proved you control the domain. The wait is almost always the validation step, not the certificate itself.</p><p>Validation usually means answering an e-mail sent to an address at the domain, adding a DNS record or placing a file on the site. If you add a DNS record, it can take time before the issuer sees it, which you can follow with the <a href="{{site}}/domain-tools/dns-propagation-checker/">DNS propagation checker</a>.</p><p>Certificates that also verify the organisation (OV and EV) take longer because someone checks the business details. We do not promise a fixed time, since it depends on the issuer and how fast you respond. Ask us for an estimate for your order through the <a href="{{site}}/request/question/">question form</a>. See all certificate types on the <a href="{{site}}/ssl-certificates/">SSL certificates page</a>.</p>',
			'tags'    => array( 'ssl issuance time', 'ssl validation', 'how long ssl', 'certificate delay', 'dv validation', 'pending certificate' ),
			'pages'   => array( 'ssl-certificates' ),
			'related' => array( 'how-do-i-install-an-ssl-certificate', 'domain-validated-vs-wildcard-ssl-certificates' ),
			'pop'     => false,
		),
		array(
			'slug'    => 'how-does-ssl-certificate-renewal-work',
			'q'       => 'How does SSL certificate renewal work?',
			'a'       => '<p>Every certificate has an end date, and you must renew or replace it before then. After that date browsers show a full-page warning and most visitors leave.</p><p>The maximum lifetime of publicly trusted certificates keeps getting shorter, so plan for renewal as a routine task, not an annual surprise. Where your host or provider renews automatically, check that it actually does. Where you renew by hand, set a reminder well ahead of the date.</p><p>To see how many days a certificate has left, enter the domain in the <a href="{{site}}/domain-tools/ssl-certificate-checker/">SSL certificate checker</a>. If the days left are low, renew now. When a certificate expires, browsers show a warning until you renew, as described on the <a href="{{site}}/ssl-certificates/">SSL certificates page</a>. After renewing, install the new certificate and test again.</p>',
			'tags'    => array( 'renew ssl', 'ssl expired', 'certificate expiry', 'auto renew', 'days left', 'expiration date' ),
			'pages'   => array( 'ssl-certificates', 'domain-tools/ssl-certificate-checker' ),
			'related' => array( 'how-do-i-check-an-ssl-certificate', 'why-does-my-site-say-not-secure' ),
			'pop'     => false,
		),
		array(
			'slug'    => 'how-do-i-check-an-ssl-certificate',
			'q'       => 'How do I check a website\'s SSL certificate?',
			'a'       => '<p>Enter the domain in our <a href="{{site}}/domain-tools/ssl-certificate-checker/">SSL certificate checker</a>. It connects to the site on port 443 and shows who issued the certificate, when it is valid, how many days are left and whether it covers the exact name you entered.</p><p>The tool reads the certificate a site presents. It does not test the full certificate chain or which protocol versions a server accepts.</p><p>If you have the certificate as text (a PEM file) and want to read what is inside, paste it into the <a href="{{site}}/domain-tools/certificate-decoder/">certificate decoder</a>. It shows the subject, issuer, dates and covered names. Never paste a private key into any website.</p><p>If the result says the name is not covered or no certificate was found, read <a href="{{site}}/help/ssl-certificates/why-does-my-site-say-not-secure/">why a site says "Not secure"</a>.</p>',
			'tags'    => array( 'ssl checker', 'check certificate', 'certificate decoder', 'view certificate', 'ssl expiry check', 'pem', 'certificate details' ),
			'pages'   => array( 'domain-tools/ssl-certificate-checker', 'domain-tools/certificate-decoder', 'ssl-certificates' ),
			'related' => array( 'how-does-ssl-certificate-renewal-work', 'why-does-my-site-say-not-secure' ),
			'pop'     => false,
		),
		array(
			'slug'    => 'what-is-mixed-content-and-how-do-i-fix-it',
			'q'       => 'What is mixed content and how do I fix it?',
			'a'       => '<p>Mixed content is an HTTPS page that still loads some resources, such as images, scripts or style sheets, over plain HTTP. Browsers flag or block those items, and the page can lose its padlock even though the certificate is valid.</p><p>To fix it:</p><ol><li>Find the insecure items. Open the browser developer tools and read the console messages, which list each blocked or insecure address.</li><li>Change those addresses from http:// to https://, or use addresses without the protocol.</li><li>On WordPress, update the site address and the URLs stored in your content and theme settings.</li><li>Redirect every HTTP address to its HTTPS version and check the result.</li></ol><p>Use the <a href="{{site}}/domain-tools/http-header-checker/">HTTP header checker</a> to confirm the redirect and the <a href="{{site}}/domain-tools/security-headers-checker/">security headers checker</a> to see whether HSTS is set.</p>',
			'tags'    => array( 'mixed content', 'http images', 'insecure content', 'padlock broken', 'https redirect', 'wordpress https', 'blocked content' ),
			'pages'   => array( 'ssl-certificates', 'domain-tools/http-header-checker' ),
			'related' => array( 'why-does-my-site-say-not-secure', 'does-https-affect-seo' ),
			'pop'     => false,
			'src'     => array( array( 'web.dev: what is mixed content', 'https://web.dev/articles/what-is-mixed-content' ) ),
		),
		array(
			'slug'    => 'does-https-affect-seo',
			'q'       => 'Does HTTPS help my SEO and rankings?',
			'a'       => '<p>Yes, a little. Search engines have said that HTTPS is a lightweight ranking signal, so it will not lift a weak page, but a site without it is at a disadvantage. The bigger effect is on trust: visitors leave when a browser says "Not secure".</p><p>HTTPS also protects what visitors type, which matters for any page with a form, a login or a payment.</p><p>When you switch a site from HTTP to HTTPS, treat it like a move so you do not lose rankings:</p><ul><li>install a valid certificate that covers the exact names you use;</li><li>301-redirect every HTTP address to its HTTPS version;</li><li>update internal links, canonical tags and your sitemap;</li><li>fix <a href="{{site}}/help/ssl-certificates/what-is-mixed-content-and-how-do-i-fix-it/">mixed content</a>.</li></ul><p>Check the redirect with the <a href="{{site}}/domain-tools/http-header-checker/">HTTP header checker</a> and the certificate with the <a href="{{site}}/domain-tools/ssl-certificate-checker/">SSL certificate checker</a>.</p>',
			'tags'    => array( 'https seo', 'ssl ranking factor', 'google https', 'secure site ranking', 'http to https', 'redirect to https' ),
			'pages'   => array( 'ssl-certificates', 'domain-tools/http-header-checker' ),
			'related' => array( 'what-is-mixed-content-and-how-do-i-fix-it', 'what-is-an-ssl-certificate-and-do-i-need-one' ),
			'pop'     => false,
			'src'     => array( array( 'web.dev: why HTTPS matters', 'https://web.dev/articles/why-https-matters' ) ),
		),
	),
);
