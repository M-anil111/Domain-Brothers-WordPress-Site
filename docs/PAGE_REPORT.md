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
