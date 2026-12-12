# Help Center: how to write an article

The Help Center (`/help/`) is the one place the site's questions live. Files: `db-custom-blocks/kb/<category>.php`.
Engine: `db-custom-blocks/db-kb-block.php`. Check your work: `php tools/kb-check.php` (must print 0 problems).

## File format

```php
<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
return array(
	'meta'  => array( 'slug' => 'transfer-and-epp', 'title' => 'Transfers and EPP codes', 'intro' => 'One sentence.', 'icon' => 'refresh', 'keyword' => 'domain transfer', 'order' => 70 ),
	'items' => array(
		array(
			'slug'    => 'how-do-i-transfer-a-domain',   // lowercase words and hyphens, unique across ALL files
			'q'       => 'How do I transfer a domain to Domain Brothers?',  // a real question, in the words a visitor would use
			'a'       => '<p>Direct answer in the first two sentences.</p><p>More detail with a <a href="{{site}}/domain-transfer/">link</a>.</p>',
			'tags'    => array( 'transfer', 'epp code', 'auth code', 'move domain' ),  // 4 to 8 lowercase words and synonyms people search
			'pages'   => array( 'domain-transfer', 'epp-guidelines' ),  // pages this answer also appears on (see "Page keys")
			'related' => array( 'what-is-an-epp-code' ),     // slugs of other articles (must exist)
			'pop'     => true,                                // at most 2 per category: shown on the Help Center front page
			'src'     => array( array( 'ICANN transfer policy', 'https://www.icann.org/resources/pages/transfer-policy-2016-06-01-en' ) ), // optional, 0 or 1
		),
	),
);
```

Icons for `meta.icon`: bolt shield lock mail chat server stack refresh panel globe code cart tag rocket chart users cloud video spark cpu key window check.

## Rules (the checker enforces most of them)

1. 15 articles per category or more, each 90 to 350 words. Answer first, then steps or detail. Short paragraphs, `<ul>`/`<ol>` for steps, `<h3>` only for long answers.
2. Allowed HTML: `p ul ol li strong em a h3 br`. No inline styles, no images, no scripts.
3. At least 2 internal links per answer, written `{{site}}/path/` and taken from `tools/kb-urls.txt` (also `/help/<category>/` and `/help/<category>/<slug>/` of articles that exist). Link to the tool, the plan page, the request form or the sibling answer that helps next, with descriptive anchor text (never "click here").
4. Outside links: none by default. Allowed only to standards bodies and documentation (icann.org, iana.org, rfc-editor.org, developers.google.com, web.dev, wordpress.org, learn.microsoft.com, letsencrypt.org, dmarc.org, w3.org, owasp.org, developer.mozilla.org, wikipedia, cira.ca, wipo.int, ftc.gov, uspto.gov). NEVER link to a registrar, hosting company, marketplace or competitor. Registrar names may appear as plain text only where an answer needs them (for example "where to find the EPP code in your current registrar"), never as links.
5. White label: never write Host IT Smart, WHMCS, ResellerClub, "supplier", "wholesale", "India" or any country-of-origin wording for our hosting.
6. Prices and plan numbers are tokens, never typed: `{{from:hosting/shared}}` (lowest monthly price of a hosting page), `{{price:hosting/shared:Basic}}`, `{{rate:12}}` (payment-plan rate for 12 months), `{{terms}}` ("3, 6, 9 and 12 months"). `{{site}}` is the home URL. Do not invent any price, fee percentage, discount or feature. If you do not know a fact, leave it out or say a person confirms it by e-mail.
7. Facts you may state (from CLAUDE.md, docs/ and content-policies/): domain registrations, renewals and transfers are non-refundable; premium names can be bought in full, over a payment plan (terms from `{{terms}}`) or by offer, and offers are answered within one business day; transfer needs a name older than 60 days and the EPP code, unlocked; a person replies to every e-mail within one business day; checkout is by Stripe (card, Apple Pay, Google Pay); one account holds names, DNS, renewals and premium purchases; EPP codes sent to us are stored encrypted and erased after 30 days; Domain Brothers has 27+ years of domain brokerage experience; the free tools are under /domain-tools/. Read `docs/`, `CLAUDE.md`, `content-policies/src/*.md`, `db-custom-blocks/db-faq-block.php`, `db-hosting-catalog-block.php` and `db-tool-pages-data.php` for more, and keep answers consistent with them.
8. Voice: "we" for Domain Brothers, "you" for the reader, plain words, active voice, no hype, no exclamation marks, no social proof or numbers of customers. Specific beats clever.
9. Each answer should help the reader do the next thing: end with the relevant tool, page or form link.
10. Write questions people really ask, including the short forms ("What is an EPP code?") and the worried forms ("Why was my transfer rejected?").

## Page keys (for `pages`)

The path without slashes, or `home` for the front page: `register-a-domain`, `domain-transfer`, `epp-guidelines`, `all-domains`, `premium-domain-deals`, `sell-your-domains`, `acquire-premium-domain`, `payment-terms`, `domain-brokerage-services`, `domain-appraisal-services`, `domain-management-services`, `business-name-generator`, `find-a-domain`, `trust-center`, `domain-tools/whois-lookup` (any tool slug), `hosting-plans`, `hosting/shared`, `hosting/wordpress`, `hosting/ecommerce`, `hosting/windows`, `hosting-deals`, `website-builder`, `servers/linux-vps`, `servers/managed-vps`, `servers/windows-vps`, `servers/dedicated`, `email/google-workspace`, `email/microsoft-365`, `ssl-certificates`, `acquire-social-media-handles`, `sell-social-media-handles`. Give each answer 1 to 3 page keys that fit it.
