# Work breakdown before the next deploy (7 Dec 2026)

Rule agreed with the owner: finish every workstream below, test offline, commit one fix at a time, and deploy to beta once at the end (beta only; production is untouched). Version 3.150.168 is committed and CI is green but not deployed. Each workstream lists what changes, what else must change because of it, and how it is checked.

Order is set by dependencies: things other work reads from come first.

## Dependency map (what feeds what)

```
W1 Shared foundations (query keys, KB slug whitelist, version, smoke)
   -> W2 Knowledge base completion (slugs, page keys, Q&A store)
   -> W3 Request forms (new forms, link rewiring)
        -> W4 Q&A (question form + admin publish) needs W2 + W3
        -> W5 Live chat needs W2 (index), W3 (hand-off forms), W4 (answered questions)
   -> W6 FAQ migration needs W2 (answers must exist before old arrays go)
   -> W7 Shared hero + trust bar needs W1; touches db_sales_render (every virtual page)
        -> W8 Page-by-page pass (home, marketplace, services, tools, learn, handles) needs W6 + W7
        -> W9 Hosting "choose" interactions needs W7
   -> W10 Images/WebP needs W7 (hero images) and feeds W8
   -> W11 Logos report needs W8 + W9 (it reports what they added)
   -> W12 SEO: focus keywords for every page needs W8 (H1 and copy final) ; schema needs W6
   -> W13 Search page review (confetti browser check, recommendations matrix) independent
   -> W14 Lighthouse + Rank Math measurement needs everything above
   -> W15 Reports (docs/PAGE_REPORT.md, reply) last, then ONE deploy
```

## W1 Shared foundations
- `db_scalar_query_keys()` in `db-custom-blocks.php`: every new `$_GET` key (chat `q`, KB `kbq`, Q&A `asked`, forms `sent`, `topic`) is listed. Test: `tests/security/query-arrays-test.php`. Skipping this broke CI once.
- `tools/kb-urls.txt`: every new internal URL (request forms, Q&A, chat page) is whitelisted so `php tools/kb-check.php` stays at 0 problems.
- Before defining any function, grep for the name (the 3.150.161 fatal).
- Version bump at deploy only (header and `DB_BLOCKS_LOADED`).

## W2 Knowledge base completion
- Add `pages` keys so every page type pulls its questions: home, register-a-domain, business-name-generator, find-a-domain, all-domains and categories, services, about, handles, seller, acquire, payment-terms, trust-center, glossary, price-index, tools, hosting pages (done), transfer (done).
- Ripple: `db_kb_for_page()` falls back by prefix (`domain-category/*`, `domain-tools/*`); `/help-sitemap.xml` and autolink phrase map pick new slugs automatically; run `kb-check.php` and the escrow test.
- Add the 14 "does not appear yet" answers found while migrating (see W6).

## W3 Request forms
- Verify 14 forms; add missing: none new, but rewire links (46 `/contact-us/` references in `db-custom-blocks/*.php`).
- Rewire by context: legal pages -> privacy-request / trademark-notice / abuse-report / billing-help; listing pages -> build-this-domain; account -> account-help; seller -> seller-help; services -> server-quote / website-migration; general nav stays on Contact.
- Ripple: `tests/seo/service-redirect-links-test.php`, `tests/consent/footer-links-test.php`, link audit (`tools/link-audit.py`), sitemap (forms are noindex), `db_scalar_query_keys`.

## W4 Q&A
- `/request/question/` already stores the question (form entry). Add: admin screen Tools > Questions (list, answer, publish as KB article stored in option `db_kb_user`), published ones are merged into `db_kb_all()`.
- Ripple: KB search, help sitemap, FAQ schema (one FAQPage per page), chat index, cache purge on publish, entry purge in `db-site-hygiene-block.php` (no personal data in the public article; name and e-mail never shown).

## W5 Live chat (own widget, answers from the KB only)
- New `db-chat-block.php`: launcher on public pages except checkout, cart, account, offer pages; panel calls `/wp-json/db/v1/kb-search`; shows 3 answers with links; "Talk to a person" opens the matching request form; helpful/not helpful counter stored as anonymous totals.
- Ripple: inline scripts are delayed until first interaction (launcher must not wait: use `data-no-delay` only on the tiny launcher, load the panel on click); cookie banner overlap on phones; z-index against header and bottom sheet filters on the search page; a11y (dialog role, focus trap, Escape); page cache (no per-user markup); rate limit via `db_wl_allow`; off switch option `db_chat_on`; test file `tests/hygiene/chat-test.php`.

## W6 FAQ migration (17 sources)
Sources: faqs page, 18 tool pages (done), hosting (done), service pages, transfer (done), seller, acquire, handles, wishlist, search results (done), cluster guides, landing pages, domainreg SEO/site blocks.
- For each: move any answer that is not already a KB article into the right `kb/*.php` file, then replace the array with `db_kb_faq_html()` and delete the old FAQPage JSON-LD for that page (two FAQPage nodes on one page is invalid).
- Ripple: `tests/seo/schema-test.php`, `tests/seo/hosting-catalog-test.php`, `db-domainreg-seo-block.php` schema, cluster HTML rebuilt through `tools/build-cluster.py`, `content-cluster/src`.

## W7 Shared hero and trust bar
- Extend `db_sales_render()` so every virtual page gets the photo hero unless it has the own-hero marker.
- Ripple: pages with their own hero (hosting, search) keep the marker; H1 count stays 1 (`tools/onpage-audit.py`); `tests/hygiene/hero-test.php`; LCP: hero image preloaded once, `fetchpriority=high` on that image only; page cache purge; mobile/foldable CSS.
- Rotating trust bar contexts added: hosting, services, tools, marketplace, checkout.

## W8 Page-by-page pass
Home; register-a-domain; business-name-generator; find-a-domain; contact-us; marketplace pages (all-domains, categories, collections, sold); services (7 + 2); about (merge two, 301 in `db-crawl-block.php`, update sitemap, menus, autolink map, site-map page, breadcrumbs); our-team; tools; glossary; price index; trust/legal; handles; category archives; posts.
- Each page: hero, trust bar, KB block, images, outside link, one anchor from another page, focus keyword (H1, title, meta, first 100 words, 4+ uses).
- Empty category pages: noindex in `db-index-policy-block.php` and removed from the sitemap until they list names.

## W9 Hosting choose interactions
Windows VPS OS choice, control panel chooser (Managed VPS, Dedicated), backup toggle that updates the total, plan period toggle (shared), e-mail seats slider (Google Workspace, Microsoft 365).
- Ripple: prices come from `db_hc_plans`; JSON-LD Offer only when orderable (unchanged); no-JS fallback shows the base price; `tests/seo/hosting-catalog-test.php`.

## W10 Images and WebP
- Bundle WebP for hero and card photos; convert old uploads through the image filters in `db-perf-block.php` (WebP delivery, width/height, `srcset`); logos stay SVG.
- Ripple: alt text on every image; CSS aspect ratio to avoid layout shift; page cache; `SOURCES.txt` for licences; Jay Mehta photo used only as is (no edits to a real person's photo).

## W11 Logos and icons report
- Text marks for tools with no official mark; per page list of added and skipped (and why) in `docs/PAGE_REPORT.md`.

## W12 SEO for every page
- `tools/seo-focus.json`: keyword for all 120 pages (55 missing); `db-focus-block.php` places it; titles at most 60 characters, descriptions 155; breadcrumb JSON-LD on the 10 pages missing it.
- Ripple: Rank Math owns head (feeds via filters at priority 60 for virtual pages), duplicate-title check in `tests/seo/title-test.php`, sitemap lastmod.

## W13 Search page
- Confetti verified in a real browser (button click, bundle add, Ask us, offer submit).
- Recommendation review with 20 test names; write the matrix to `docs/SEARCH_RECOMMENDATIONS.md`; fix rules in `db-domainreg-related-block.php`; `tests/domainreg/related-test.php`.

## W14 Measurement
- Lighthouse mobile and desktop on 14 templates (before and after where possible), Rank Math score from `/db/v1/seo-audit` for real pages; fix worst offenders.

## W15 Reports and the single deploy
- `docs/PAGE_REPORT.md` and the page-by-page reply.
- Lint, all offline tests, CI green, version bump to the next number, `ship.sh`, `tools/smoke.sh`, fatal log empty, Hostinger cache cleared, Playwright shots at 375, 884, 1440.

## Owner-blocked (cannot be finished by code)
Host IT Smart keys and test system (#84, #90–#92, #97), cron on the server (#85), notices mailbox and invoice details (#86), legal review (#87, #107), sign-in method decision (#88), production restore (#45), launch (#103), Jay's photo in the logo shirt (not available; the white-shirt headshot is used).
