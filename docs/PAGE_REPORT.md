# Page-by-page report, version 3.151.0 (7 Dec 2026)

Status words: **Built** = code written, offline tests pass, not yet seen in a browser on beta. **Verified** = seen in a browser on beta after deploy. **Not done** = left out, with the reason. Nothing here touches production.

## Cross-site

| Item | State | Notes |
|---|---|---|
| Help Center `/help/` | Built (15 categories, 266 articles, 0 checker problems) | New category "Websites, apps and marketing" (20 articles) for the four service pages that had no KB entries |
| Q&A | Built | `/request/question/` stores a question; Tools > Questions publishes a reworded answer into the Help Center; no name or e-mail is ever shown |
| Help chat | Built | Own widget, answers only from the Help Center, hand-off to the matching request form, anonymous helpful votes, switch `db_chat_on` (on by default on staging only), hidden on cart, checkout, offer and payment pages |
| Request forms | Built (14 forms) | 46 `/contact-us/` links reviewed; billing, account, seller and build links now go to their own form; trust centre lists privacy, trademark, abuse and billing forms |
| Shared hero | Built | Photo, context trust line and eyebrow on every page drawn by `db_sales_render()` (find a domain, collections, tools, learn, trust pages); pages with their own hero (hosting, search, payment plans) unchanged |
| WebP | Built | Copy written on upload, Tools > WebP images converts 25 per click, WebP served where the copy exists. **The batch converter has to be run after deploy; until then nothing changes** |
| About pages | Built | `/about-domain-brothers/` 301 to `/about-us/` (2,019 and 2,276 words competed for the same searches); old page leaves the sitemap through the existing redirect rule |
| Empty domain categories | Built | `noindex, follow`; no intro block |
| Scroll behaviour of the header | Verified earlier (3.150.165) | hover intent and hide on scroll |
| Confetti | Built, **not verified in a browser** | Verify after deploy |

## Page types

| Page or group | What changed | State |
|---|---|---|
| Home | none this round | - |
| `/register-a-domain/` and search results | Questions come from the Help Center (`business-name-generator`, transfer view, hosting view); suggestions stop inventing names around famous marks, hyphenated names and 20+ letter names; 20-name review in `docs/SEARCH_RECOMMENDATIONS.md` | Built |
| `/find-a-domain/`, `/collections/*`, `/domain-tools/*`, glossary, price index | Photo hero with the right trust line (tools, market, learn) | Built |
| `/acquire-premium-domain/`, `/sell-your-domains/` | FAQ block reads from the Help Center when it has 5 or more questions for the page; own list stays as fallback | Built |
| `/domain-appraisal-services/`, `/domain-brokerage-services/`, `/domain-management-services/` | FAQ from the Help Center | Built |
| `/digital-marketing-services/`, `/custom-software-development-services/`, `/mobile-app-development-services/`, `/web-hosting-maintenance-services/` | New Help Center articles; FAQ now reads from them | Built |
| 18 `/domain-category/*` pages | 110-word intro with the focus phrase four times, payment-plan link, request link, up to 6 related categories; empty categories noindex | Built. **Check the H1 after deploy**: the theme prints "Business Names - 76 Domains", the intro adds the keyword phrase below it |
| Hosting, VPS, dedicated, e-mail, SSL (14 pages) | Chooser for control panel (managed VPS, dedicated), Windows Server version (Windows VPS), seats calculator (Google Workspace, Microsoft 365; price per user taken from the plan cards) | Built |
| Legal pages (terms, privacy, refund, cookie) | Links from the trust centre to privacy, trademark, abuse and billing forms | Partly: these pages are WordPress content in the database, so their own text is unchanged |
| `/our-team/`, `/our-team/jay-mehta/` | none | Not done |
| 26 blog posts and 16 cluster guides | none this round | Not done |
| `/faqs/` | Kept as is (301 to `/help/` is an owner decision: it ranks today) | Not done |
| Handles pages | Only 2 Help Center answers exist, below the minimum of 3; own FAQ stays | Not done |
| Wishlist | none | Not done |

## Not done, and why

1. Backup toggle and plan-period toggle: no per-plan backup or period prices exist in the data, so a total would be invented.
2. Rank Math 90+ and Lighthouse 90+: cannot be measured before deploy; measured after, see the follow-up section.
3. Jay Mehta photo with a logo shirt: only the white-shirt headshot exists; a real person's photo is not edited.
4. Focus keywords for the remaining pages without one (47 of 120 in the 7 Dec audit): domain categories already have "<name> domains" in `db-seo-meta-block.php`, so the audit tool needs to know that; the cluster guides, legal pages and collection pages still need researched keywords.

## Follow-up after deploy

Run `tools/smoke.sh`, the on-page audit (`python3 tools/onpage-audit.py`), Lighthouse on 14 templates, and Playwright shots at 375, 884 and 1440 of: search, a category page, a service page, a hosting page with a chooser, an e-mail page with the calculator, `/help/`, and the chat widget (open, ask, hand-off).

## Measured on beta after deploy (3.151.2, 7 Dec 2026)

Verified in a browser (Chromium, 375 and 1440 px): help chat answer and hand-off panel, shared hero with photo and trust line (two CSS bugs from the theme's `header img` rule found and fixed in 3.151.1 and 3.151.2), category intro, e-mail seats calculator, control-panel chooser, confetti on "Ask us to register", about page 301. Not yet exercised: the WebP batch converter, Tools > Questions, the request-form links.

Lighthouse, mobile, local Chromium (beta is `noindex`, so the SEO score is capped by that and says nothing about production):

| Page | Performance | Accessibility | Best practices | LCP | TBT |
|---|---|---|---|---|---|
| `/` | 85 | 100 | 82 | 2.3 s | 470 ms |
| `/register-a-domain/?q=coffeeshop` | 95 | 96 | 82 | 2.1 s | 80 ms |
| `/hosting/shared/` | 97 | 100 | 82 | 2.3 s | 60 ms |
| `/domain-tools/` | 92 | 100 | 82 | 3.0 s | 120 ms |
| `/help/` | 92 | 100 | 82 | 2.3 s | 230 ms |
| `/domain-category/business/` | 97 | 100 | 82 | 2.0 s | 80 ms |
| `/about-us/` | 96 | 100 | 82 | 2.4 s | 70 ms |
| `/email/google-workspace/` | 97 | 100 | 82 | 2.0 s | 70 ms |

Seven of eight pages are at 90 or above for performance; the home page (85, total blocking time 470 ms) is below target. Best practices is 82 everywhere, so one shared cause (probably the cookie or third-party scripts) is worth finding. Rank Math scores are not measured: virtual pages have none.

On-page audit (`docs/ONPAGE_AUDIT.md`, 133 pages): one H1, canonical, Open Graph, viewport, image alt and schema pass on all; title length 123/133; internal links 130/133; at least 300 words 109/133; images in WebP, AVIF or SVG 81/133 (rises once the batch converter has run); 48 pages still have no focus keyword; keyword in the H1 only 34/85, the weakest check.

## Phone-width crawl of all 133 audited pages (8 Dec 2026, 3.151.6)

Chromium at 375 px, every page loaded and scrolled: all 133 returned 200, none overflowed horizontally, no image failed to load, no request returned 4xx or 5xx, each has one H1. Four pages (`/domain-brokerage-services/`, `/domain-management-services/`, `/domain-transfer/`, `/sell-your-domains/`) log a console message `%c%d font-size:0;color:transparent NaN`. It comes from a script on pages that load a Contact Form 7 form (not from our plugin) and has no visible effect.

## Host IT Smart (7 to 8 Dec)

Their answers and our reply are in `docs/DOMAIN_REGISTRATION_HOSTITSMART_ANSWERS_2026-12-07.md`. A second e-mail on 8 Dec asked ten technical questions (API role, WHMCS time zone, .ca fields, renewals, transfers in, privacy per extension, premium names, statuses, rate limits, automatic registration). The request to create the whmcs-notices@domainbrothers.com mailbox went to the Netclues technical team on 8 Dec; the password is to come through a password manager or a one-time link.

## Gap analysis of 8 Dec 2026 (3.152.0 to 3.152.2)

Method: crawl of 179 pages (all audited pages, the Help Center hub, its 15 categories and 30 articles) for JSON-LD validity and duplicates, titles, descriptions, canonicals and banned wording; a check of 1,157 internal links; Lighthouse on eight templates.

| Finding | Fix |
|---|---|
| Tool pages, glossary and price index used the short page name as `<title>` (their curated SEO titles were overwritten) | Fixed in 3.151.8 |
| Hosting and Help Center pages had two WebPage nodes with the same `@id`; domain category pages had two CollectionPage nodes | Rank Math's copy is dropped on those routes (3.152.0) |
| 10 pages had a breadcrumb on screen but no BreadcrumbList data (tools hub, sell your domains, seller agreement, payment terms, find a domain, collections and 3 collections, trust center) | Added (3.152.0) |
| `/help-sitemap.xml` was served but not in the sitemap index or robots.txt | Added (3.152.0) |
| The ".com", ".ca" ... links on All Domains were sent to the registration search for the word "com" | Fixed (3.152.1) |
| `/about-us/` and `/our-team/` linked to the merged `/about-domain-brothers/` through a 301 | Link rewrite moved earlier so it applies (3.152.1) |
| Home page: 2,000 elements, 1.6 s of style and layout work, 470 ms blocking time | Below-the-fold sections skipped until near the viewport: performance 85 to 91, blocking time 150 ms |
| Taken chip and the rotating trust line failed colour contrast | Darker chip text; the trust line no longer fades on first paint (3.152.2). Search page accessibility 100 |
| Titles and descriptions: no duplicates, none missing, none with an off-site canonical | none needed |
| 1,157 internal links: no 404; only redirects that are by design (`/seller/` sends signed-out visitors to sign in) | none needed |

Lighthouse mobile after the fixes: home 91, search 95, hosting 96, tools 95, help 94, category 97, about 95, e-mail 97 (performance); accessibility 100 on all but none below 96 earlier; best practices 82 everywhere (one Cloudflare bot-detection script uses a deprecated API; not our code).

**Owner decision, not changed:** the sold list and the site map list `hostitsmart.com` and `hostitsmart.in` as sold domains. They are real sold names, but they put the supplier's brand on a public page. Say if you want them hidden from the public lists.

## 8 Dec 2026: hosting and e-mail removed (3.153.0, 3.153.1)

Removed: hosting, VPS, dedicated, website builder, Google Workspace and Microsoft 365 pages, header Hosting menu, hosting Help Center categories, four request forms, the hosting and maintenance service page, hosting in the cart, My hosting and the website-move request. Kept: `/ssl-certificates/` (staging showcase only) and the shared design helpers. Old addresses answer 301 (`db-removed-services-block.php`). Page count: 14 catalog pages fewer; the SSL page remains.

## 9 Dec 2026: gap-analysis loop (3.153.2 to 3.153.7)

Cycle 1 (342 pages): 163 titles over 60 characters, 14 descriptions over 155, 246 pages without a keyword in the audit, one 404 rel=next, 508s from load only.
Fixed: Help Center and page titles fit 60 characters (`db_kb_fit_title`), descriptions trimmed and carrying the keyword on virtual pages, empty-category paging and the theme's rel=next, paste blocking in the theme footer script (WCAG 3.3.8, `db_onpage_unblock_paste`), trust-line contrast measured mid-fade (slides without fading), WebP now served in templates that print upload URLs themselves plus bundled WebP copies of the theme's images (`assets/theme-webp`).
Result (cycle 4): titles over 60 = 0, descriptions over 155 = 0, 606 internal links all 200 or expected redirects, axe clean on 12 pages at desktop and phone width, run-qa 397 pass (the one fail was home TTFB right after a cache clear, 0.4 s warm), Lighthouse mobile home 97, category 97, help 95, about 95, SSL 96, tools 94, accessibility 96-100.

Accepted, with reason:
- Hero H1s on service, about, contact, handle and tool pages keep their brand headline; the keyword is in title, description and body.
- Help Center answers are Q&A pages under 300 words by design; the audit's 300-word check does not apply to them.
- `/register-a-domain/?q=` takes up to 5 s on a name not seen before (live registry lookups, capped at 5 s); Lighthouse 88-95.
- Lighthouse best-practices 82 and robots.txt "Unknown directive" come from Cloudflare's managed block, not our code.
- Heading order on two pages is flagged by tag only; both set aria-level correctly.
- Logos and icons: after hosting removal only payment marks (Visa, Mastercard, Apple Pay, Google Pay, PayPal, Stripe) and certificate marks (Let's Encrypt, OpenSSL, Cloudflare) remain, used on search results and the SSL page; icons come from the shared set. Nothing else was added or skipped.

## 9 Dec 2026: search results redesign (3.153.9 to 3.153.11)

| Change | Why |
|---|---|
| One-line result rows (68 px, was about 125 px): name, badge and one action; the note that repeated the badge is hidden | Six taken same-name rows pushed every available name below the fold |
| Available and premium names rank above taken ones; when every same-name row is taken, "Available names close to yours" comes first | The first screen now shows names a visitor can book |
| Heading "Domains to book" over taken rows renamed "Your name on other extensions" | The old heading said the opposite of the rows under it |
| Results area up to 1180 px (was 880 px) | Heading, search box and results now share one width |
| Phone: Filters, count and Sort on one line; full-width action button | Fewer scrolls before the first name |
| Filter counts darkened to #5b6577 | Axe contrast failure (2.56:1), now above 4.5:1 |

### Trust cards on search results (3.153.12)

Four cards (icon, headline, one line, link) replace the green rotating line on wide screens: 4 across above 1100 px, 2 by 2 from 641 to 1100 px. Phones keep the rotating line. The set follows the situation: new name (renewal price first, secure checkout, one account, people who answer), taken name (in confidence, never face to face, secure transfer, we answer) and premium (buy now, make an offer, secure transfer, checkout by Stripe). Every statement is one the old line already made; links go to Payment terms, the offer page, the acquire page, the question form and FAQs. Axe: 0 violations at 1440, 884 and 375 px, no horizontal scroll. Not done: the cards link to existing pages, not Help Center answers (knowledge base work was set aside on 9 Dec).

### Confetti check (3.153.13 and 3.153.14)

Browser test on beta (Chromium, 1440 px). A burst starts within 350 ms of the click, then the link or form carries on.

| Click | Result |
|---|---|
| "Ask us to register it" row button | One burst |
| "Help me acquire it" on a taken name | One burst |
| Request form "Send my request", valid | One burst, form submits |
| Request form, empty or invalid | No burst; the browser shows its own messages (fixed: it used to burst before validation) |
| "Buy now" on a listing page | One burst, then checkout (new: `.db-act-buy`, `.db-pay-go`) |
| Contact Form 7 forms (contact, offer, acquire, sell) | Burst only on the "mail sent" event, none on "invalid" (new) |
| Reduced-motion setting | No burst; the link opens straight away |

Not tested in a browser: Add to cart and the cart bundle (selling is off on beta), the offer-thread accept button (needs a signed-in account), and the offer page itself (covered through the shared Contact Form 7 event, not through a real send). Sign-in and create-account buttons get no burst on purpose: the page cannot tell a wrong code from a right one before the server answers.
