# Domain revenue plan: premium and standard names together

Domain Brothers now sells two things: premium names from the marketplace, and standard
registrations and renewals through Host IT Smart (see `DOMAIN_REGISTRATION_PLAN.md`). This plan
lists every way the two can sell each other and bring repeat revenue.

Rules that apply to all of it:

- **Nothing is advertised before it can be bought.** Public content about standard
  registrations appears only while registration is switched on (`db_dr_is_on()`, or the
  autoloaded flag `db_dr_on_flag` on cached pages).
- **No invented urgency.** No fake discounts, countdowns or "someone is looking at this name".
  Reminders say only what is true: an unregistered name can be taken by anyone.
- **Marketing e-mail only with consent** (CASL in Canada, CAN-SPAM in the US): sent to account
  holders who accept our e-mails (`db_acct_emails_on()`), each with an unsubscribe link.
  Service messages (receipts, renewal invoices, expiry notices) always go out.
- **Card charges need clear consent.** A card is saved and charged for renewals only after the
  customer ticks a box that says so, and we e-mail before each automatic charge.

## 1. Built

| Feature | Where | What it does |
|---|---|---|
| Premium names in domain search | `db_dr_premium_lookup()` | An exact premium match is the featured result; related premium names are listed under the standard results |
| Standard names on premium listings | `db_dd_html` filter in `db-domainreg-growth-block.php` | "Register the other extensions too" on every listing page, linking to the search for that name |
| "Protect your brand" bundle | `db_dr_bundle_html()` | Under the cart: the other available extensions of each name, pre-ticked, one button adds them all with the total shown |
| Premium pointer in the cart | same | If another extension of a cart name is a premium listing, the cart links to it |
| Multi-year nudge | cart | "Register for 5 years and you will not need to renew until 2031" beside the term selector |
| Saved carts | table `wp_db_dr_carts` | The cart of a signed-in customer is kept on the server |
| Abandoned-cart e-mails | `db_dr_abandoned_run()` (hourly) | Three reminders (1 hour, 1 day, 3 days), consent checked, unsubscribe link, link that restores the cart; never sent twice |
| Renew now | My domains | Pays an existing renewal invoice or creates one |
| Automatic renewal payments | `db-domainreg-renewals-block.php` | Opt-in (unticked box at checkout, or My domains). The next payment saves the card (cards only). For each pure renewal invoice: notice e-mail, charge no sooner than a day later, recorded through the normal recorder. A real card decline gets a pay link and one retry after 3 days. Never charged: invoices with any non-renewal line, invoices more than 30 days overdue, names no longer active, an amount different from the notice (a new notice is sent first). A "charging" marker and a Stripe lookup stop a repeat charge after an interruption |
| Renewal reminders | same, hourly | Unpaid renewal invoices: 14 and 3 days before the due date, on it, 3 days after. Names with auto-renew off: 30 and 7 days before expiry, and on the day. Each sent once |
| Home and landing sections | `db-domainreg-landing-block.php` | Search band with real "from" prices, extension price cards, why buy here, premium names, how it works, FAQ. On the home page only while registration is on; administrators preview at `/?db_home_preview=1` |
| Auto-renew switch | My domains | Explains exactly what it does |

## 2. Next, in order of revenue

| # | Feature | How |
|---|---|---|
| 3 | **Transfer your domain to Domain Brothers** | `AddOrder` with `domaintype=transfer` and the EPP code; a transfer adds one year. Search box gets a "Transfer" tab; pre-checks from guide 9.5 (unlocked, older than 60 days, code ready) |
| 4 | **Premium buyers keep the name with us** | After a premium purchase: "Hold this name in your Domain Brothers account" (transfer in, item 3) and "Renew for up to 10 years now" (the registry maximum), plus the bundle of other extensions. Shown on the premium thank-you page and in the sale e-mail |
| 5 | **Bundle on search results** | "Add all 4 available extensions for $X" on the exact-match card |
| 6 | **Rest of the site pages** | Header: "Register a domain", "Transfer", "My domains". Services, FAQ, payment terms, site map, llms.txt and the Explore block gain registration entries. Terms of use and refund policy gain registration and renewal sections (draft for legal review). All gated by the switch |
| 7 | **Win-back and expiry recovery** | E-mails for names in the grace period ("renew at the normal price until <date>"), and a monthly "names expiring in the next 90 days" digest per customer |
| 8 | **Search-to-account capture** | Signed-in customers who search a name without buying get one "still available" e-mail after 2 days (consent checked) |
| 9 | **Price alerts become registration prompts** | A wishlist name that sells: "the .net and .ca of this name are still available" |
| 10 | **Seller side** | Sellers listing names with us are offered registration, renewal and transfer-in for their portfolio |

## 3. What needs Host IT Smart or the owner

| Item | Needed for |
|---|---|
| Staging API keys | Testing everything above without real registrations |
| Transfer and renewal prices in USD for each extension | Items 1 to 4 |
| Whether privacy protection costs extra, and the price | Showing the privacy price in the cart instead of "shown at review" |
| How many days before expiry WHMCS creates the renewal invoice | Timing of items 1 and 2 |
| A server cron every minute | Reminders, automatic charges and payment retries (the site sets `DISABLE_WP_CRON`) |
| Legal review of the registration terms, auto-renewal consent wording and refund policy | Item 6 and item 1 |
