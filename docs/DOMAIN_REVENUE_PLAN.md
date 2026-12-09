# Domain revenue plan: premium and standard names together

> **Scope change, 8 Dec 2026:** Domain Brothers no longer sells web hosting, VPS, dedicated servers, website builder or e-mail services. Everything below about hosting plans, hosting in the cart, My hosting, control panels, site and e-mail migration and hosting product groups is historical and was removed from the plugin in 3.153.0 and 3.153.1. Only domain registration, renewal, transfer, DNS and WHOIS privacy remain with the supplier.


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

## 4. Hosting plans and moving from GoDaddy (planned, needs Host IT Smart)

### 4.1 Selling hosting

Host IT Smart's public range (global.hostitsmart.com, read 2026-12-05): shared hosting, website
builder, VPS, dedicated servers, SSL certificates and Google Workspace. The same WHMCS can sell
these to our clients, but the API role agreed for domains does not cover them.

| Needed | Why |
|---|---|
| API role additions: `GetProducts`, `GetClientsProducts`, `UpgradeProduct`, and whether `ModuleChangePassword` / single sign-on to the control panel is allowed | Listing plans and prices from WHMCS, showing a customer's services, upgrades, opening cPanel |
| Product group for Domain Brothers with USD prices and billing cycles | Prices must come from WHMCS, as for domains |
| How the customer reaches the control panel without seeing Host IT Smart (white-label cPanel/Plesk URL, branded name servers) | White-label rule |
| Welcome e-mail content (server, user name, name servers) delivered to us, not sent by WHMCS | We send our own e-mail |
| Support path for hosting problems, and its response times | We are the customer's only contact |
| Reseller price or margin per plan, and refund terms | Our pricing |

Build once those are agreed: hosting plans page (`/hosting/`) with plan cards from WHMCS; a
plan in the same cart as domains (`AddOrder` with `pid`, `billingcycle`, `domain`); "My hosting"
beside My domains; renewals through the same invoice, reminder and automatic-payment flow that
is already built. About 2 to 3 weeks.

### 4.2 Moving from GoDaddy

Three things move, in this order, so the site never goes down:

| Step | What we build | Depends on |
|---|---|---|
| 1. Domains | "Transfer to Domain Brothers" page with a GoDaddy walk-through (unlock, get the authorisation code, approve the transfer e-mail), one box to paste many names and codes, a check of each name first (registered, older than 60 days, unlocked), `AddOrder` with `domaintype=transfer`, and a status tracker per name. A transfer adds a year and keeps the name servers, so nothing stops working | Transfer prices in USD |
| 2. DNS records | Before the transfer we read the name's live DNS records (the lookup tool already does this) and keep a copy the customer can download, so nothing is lost if they later change name servers | Whether Host IT Smart offers DNS hosting through the API (not in the current 24 commands) |
| 3. Website and e-mail | "Move my website" request form: the customer gives the site address and, in a secure form, the access needed; Host IT Smart's team copies the site and mailboxes to the new plan, we check it on a temporary address, then switch the name servers | Hosting being sold (4.1); whether Host IT Smart migrates for free and how long it takes |

Honest limits to state on the page: a domain cannot be transferred in its first 60 days or
within 60 days of a previous transfer; a transfer takes 5 to 7 days unless the customer approves
it at GoDaddy; we never ask for a GoDaddy password by e-mail or chat.
