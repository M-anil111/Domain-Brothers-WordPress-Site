<?php
/**
 * Help Center: Domain basics. See db-kb-block.php for the format and the tokens.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'meta'  => array(
		'slug'    => 'domain-basics',
		'title'   => 'Domain name basics',
		'intro'   => 'What a domain is, how it works and what it costs to own one.',
		'icon'    => 'globe',
		'keyword' => 'what is a domain name',
		'order'   => 10,
	),
	'items' => array(
		array(
			'slug'    => 'what-is-a-domain-name',
			'q'       => 'What is a domain name?',
			'a'       => '<p>A domain name is the address people type to reach your website or e-mail, such as <strong>yourbrand.com</strong>. It is easier to remember than the number (the IP address) that computers use, and it is yours to keep for as long as you renew it.</p><p>Every domain has two parts: the name you choose (<em>yourbrand</em>) and the extension (<em>.com</em>). Together they must be unique in the world, which is why good short names are valuable. You can <a href="{{site}}/register-a-domain/">search for a new name</a> or <a href="{{site}}/all-domains/">browse premium names that are already established</a>.</p><p>A domain is only an address. To show a website you also need hosting, and for e-mail on your own name you need a mailbox service. See <a href="{{site}}/hosting-plans/">hosting plans</a> and <a href="{{site}}/email/google-workspace/">business e-mail</a>.</p>',
			'tags'    => array( 'domain', 'domain name', 'address', 'basics', 'what is' ),
			'pages'   => array( 'register-a-domain', 'home' ),
			'related' => array( 'how-does-a-domain-name-work', 'domain-vs-hosting' ),
			'pop'     => true,
			'src'     => array( array( 'ICANN: what is a domain name', 'https://www.icann.org/resources/pages/what-2012-02-25-en' ) ),
		),
		array(
			'slug'    => 'how-does-a-domain-name-work',
			'q'       => 'How does a domain name work?',
			'a'       => '<p>When someone types your domain, their device asks the Domain Name System (DNS) which server holds your site, and the answer sends them there in a fraction of a second. The records that give that answer live at your <strong>name servers</strong>.</p><p>Three things have to line up: the domain is registered to you, its name servers point at the service that holds your DNS records, and those records point at your website and mail servers. You can check any of it with our free <a href="{{site}}/domain-tools/dns-lookup/">DNS lookup</a>, and read how to change them in <a href="{{site}}/help/dns-and-name-servers/">our DNS answers</a>.</p>',
			'tags'    => array( 'dns', 'name servers', 'how it works', 'records' ),
			'pages'   => array( 'domain-tools/dns-lookup' ),
			'related' => array( 'what-is-a-domain-name', 'domain-vs-hosting' ),
			'pop'     => false,
		),
		array(
			'slug'    => 'domain-vs-hosting',
			'q'       => 'What is the difference between a domain and hosting?',
			'a'       => '<p>The domain is your <strong>address</strong>; hosting is the <strong>building</strong> where your website files live. You need both for a website: the domain tells visitors where to go, and the hosting serves the pages when they arrive.</p><p>They can be bought from different places, but keeping them together is simpler because one account then controls renewals, name servers and DNS. Web hosting starts at {{from:hosting/shared}} a month: see <a href="{{site}}/hosting/shared/">cheap web hosting</a>, or <a href="{{site}}/hosting-plans/">compare all hosting plans</a>.</p>',
			'tags'    => array( 'hosting', 'domain', 'difference', 'website' ),
			'pages'   => array( 'hosting-plans', 'hosting/shared' ),
			'related' => array( 'what-is-a-domain-name' ),
			'pop'     => true,
		),
	),
);
