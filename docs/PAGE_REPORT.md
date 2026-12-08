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
