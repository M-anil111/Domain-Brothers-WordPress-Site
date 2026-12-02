# Domain Brothers: production go-live checklist

Current as of plugin **v3.73.1** (2026-11-08). Before approval, record the exact commit that is deployed: run `tools/build-release.sh` before packaging, then check Domain Brothers > Launch checks, which shows the version and commit. A test pass only counts for the commit it was run against. This replaces the older go-live notes in `HANDOFF.md`, `GOLIVE_TEST_PLAN.md` and `NEXT_STEPS.md` (July 2026, plugin v3.4.0). Those describe 0%-interest plans and features that have since changed.

The detailed record of what was changed, and why, is in `QA_REPORT.md`. How to run the test suites is in `tests/README.md`.

Everything below has been built and tested on **staging only** (`beta.domainbrothers.com`). Production (`www.domainbrothers.com`) does not have this plugin yet.

---

## 1. Before anything else (host / owner)

| # | Task | Why |
|---|---|---|
| 1.1 | **Patch PHP:** production 8.2.21 → **8.2.35**, staging 8.5.11 → **8.5.12** (hPanel → Advanced → PHP Configuration, or ask Hostinger). | The PHP releases of 2026-10-21 fix remote-code-execution bugs. |
| 1.2 | **Rotate every credential that was shared in chat or email:** WP admin, hosting/hPanel, database, the Hostinger API token, and the staging Basic Auth password. | They are exposed. Rotating costs minutes; leaving them is open-ended risk. |
| 1.3 | **Back up production:** a full database export and `wp-content/`. | Needed for rollback. |
| 1.4 | Staging `robots.txt` (the physical file in the site root) → `User-agent: *` / `Disallow: /`. | The plugin already sends noindex, but the physical file still says "allow". |

## 2. Install the plugin on production

1. Build the zip from this repo: `cd` to the repo root and run `zip -r db-custom-blocks.zip db-custom-blocks`.
2. WP Admin → Plugins → Add New → Upload Plugin → choose the zip → **Replace current with uploaded** (or Install + Activate if it isn't there yet).
3. Check that Plugins shows **Domain Brothers Custom Blocks 3.54.0** as active.
4. Purge the caches: LiteSpeed Cache → Toolbox → Purge All, or visit `/?db_purge_cache=1` while logged in as admin and click **Confirm**. Then purge the CDN or Cloudflare cache if one is in front.

Production-specific behaviour, already handled in code:
- **Table prefix:** the theme hard-codes `Dmb_` (production's prefix). The rewrite only applies on hosts with a different prefix, so on production it does nothing.
- **Staging noindex:** this is tied to the `beta.` host. Production stays indexable.
- **Domain-page banners** (`/images/detail/*.jpg`): these load from `www.domainbrothers.com`, which is correct on production.
- **Contact Form 7 offer form id:** `DB_OFFER_FORM_ID` = **1878**. **Verify that form 1878 exists on production and is the "Make an Offer" form**; if production uses a different id, define `DB_OFFER_FORM_ID` in `wp-config.php`.

## 3. Stripe (owner, with the developer)

| # | Task |
|---|---|
| 3.1 | WP Admin → Settings → **DB Stripe Keys**: enter **live** publishable and secret keys, and **test** keys. Choose the mode. |
| 3.1a | **Already done on staging (sandbox):** test keys entered, mode = test, checkout and a 3-month plan paid with the `4242` test card (QA_REPORT §17). Not yet tested: webhooks (staging is behind Basic Auth, so Stripe cannot reach it), Apple Pay / Google Pay. **Roll the sandbox secret key** (it was pasted in a chat) and never reuse test keys in live mode. |
| 3.2 | Create the webhook, either with the **Auto-Create Stripe Webhook** button on that page or by hand in the Stripe Dashboard. Point it at `https://www.domainbrothers.com/wp-json/db/v1/stripe-webhook` with events `payment_intent.succeeded`, `payment_intent.payment_failed`, `invoice.paid`, `invoice.payment_failed`, `charge.refunded`. Paste the signing secret into the matching field. |
| 3.3 | Stripe Dashboard → Settings → Billing → **Customer portal**: enable it, allowing payment-method updates. The "update my card" link in missed-payment emails opens this portal. |
| 3.4 | **First, in test mode on staging:** run a full purchase and a 3-month plan with test card `4242 4242 4242 4242`. Then a plan with decline card `4000 0000 0000 0341`, which attaches but fails later. Confirm the emails and the plan record. `GOLIVE_TEST_PLAN.md` §1–4 and §12 have the click path, but its plan amounts predate interest: 3 and 6 months are 0%, 9 months 5%, 12 months 10%. |
| 3.5 | Check that WordPress cron runs daily, because plan reminders, retries and termination run from it. On shared hosting, add a real cron job that calls `wp-cron.php` every 15 minutes and set `DISABLE_WP_CRON` true. |
| 3.6 | **Act on "PAYMENT NEEDS REVIEW (possible refund)" emails.** The site sends one when a payment arrives that it will not apply: a second buyer for a reserved or sold domain, or a late installment on a finished or terminated plan. Check the payment in Stripe and refund it if needed. "PLAN CHARGE ERROR" emails mean Stripe refused the request itself (keys, mode, or a deleted customer); nothing was charged, and it retries the next day. |
| 3.7 | **Legal review** of the plan terms text: forfeiture of paid installments after 10 days unpaid, and transfer only on the final payment. The text is in `db_plan_terms_html()` in `db-plan-lifecycle-block.php`. Buyers must tick agreement to it, and their acceptance is stored. |

## 3b. Spam protection on the forms (owner, with the developer)

- **Add a CAPTCHA to the Contact Form 7 forms.** Cloudflare Turnstile is free and invisible to most visitors: create a site key in Cloudflare, then enter it under Contact → Integration in WordPress. The reCAPTCHA tag currently has no site key.
  - The plugin now limits offer-confirmation emails to 3 per visitor IP per hour and 1 per recipient per 30 minutes, and keeps visitor text out of them.
  - A CAPTCHA also stops bots filling the CRM with fake leads.

## 4. Marketing / analytics (owner)

- **Remove Universal Analytics `UA-78917810-32`** in Cloudflare → Zaraz. Google stopped processing UA in July 2024, so it only costs load time.
- **Decide which third-party tags stay:** Google Tag Manager, GA4, Google Ads, Microsoft Clarity, HubSpot, AddToAny and Zaraz together block the main thread for about 0.9 s on mobile. They are the main reason the mobile performance scores are 42–78. Removing unused ones, or loading them after the visitor's first interaction, is a marketing call, because it affects ad attribution.

## 5. Content decisions (owner)

- **19,700 domain records that aren't live: do not delete.** They are consigned listings from other owners, mostly made private in 2017–18, and carry owner, booking and sale history. See `QA_REPORT.md` §13 and `/?db_domain_inventory=1`. Decide commercially which to re-confirm with their owners and republish, and which to mark expired.
- **Clean-up after the backup:** 4,926 old revisions, and the tables left by removed plugins (Yoast, WP Automatic, GOTMLS).
- **Unpublish sold listings.** Checkout already refuses them.
- **Delete `/plugnpay/`** (an empty legacy page) if PlugnPay is no longer used.
- **Affiliate links in old imported news posts:** they are kept and marked sponsored. Delete them if you prefer.

## 6. After go-live: verify

1. Run the live suite against production. It skips the password and checks that production pages are indexable:
   `QA_BASE=https://www.domainbrothers.com NODE_PATH=$(npm root -g) node tests/qa/run-qa.js ./qa-prod`
   - Expect every check to pass. A few checks use specific staging listings (`fatality.ca`, `aethereum.ca`), so a failure on one of those means the listing differs on production, not a bug.
   - This suite only reads pages. It never submits forms or payments.
2. Spot-check by hand:
   - home, a domain page, `/all-domains/` with the filter bar, a news post, `/contact-us/`;
   - one real **Make an Offer** submission, then confirm the email arrives and the CRM lead appears.
3. Google Search Console: submit `https://www.domainbrothers.com/wp-sitemap.xml`, then watch Coverage and Core Web Vitals over the next 2–4 weeks.
4. Re-measure speed on production with PageSpeed Insights. Staging numbers are uncached, because LiteSpeed doesn't cache requests that carry the staging password.

## 7. Rollback

- Plugins → deactivate **Domain Brothers Custom Blocks**. The site falls back to the plain theme.
- Payment plans already running keep their records in `wp_options` (`db_stripe_plan_*`). Re-activating the plugin resumes them.
- For a full rollback, restore the database export from step 1.3.

## Added in v3.62 - v3.63 (account, alerts, ads, emails)

| # | What to do |
|---|---|
| 8.1 | **Email delivery first.** Alerts, sign-in codes, receipts and every other email depend on working SMTP/SendGrid. Send a test of the sign-in code and one receipt to a real Gmail, Outlook and Apple Mail inbox (Domain Brothers > Email templates > a template > Send test email) and check the look. |
| 8.2 | WordPress cron must run (alert emails go out every 15 minutes from `db_acct_digest`). On shared hosting add a real cron job for `wp-cron.php`. |
| 8.3 | **Ads:** create three responsive display ad units in AdSense, then Domain Brothers > Ads: paste the publisher id (`ca-pub-...`) and the three ad unit ids. Add a consent banner for visitors in the EEA, UK and Switzerland before turning personalised ads on. Leave the publisher id empty to show no ads. |
| 8.4 | Review each email template's wording (Domain Brothers > Email templates), especially payment plan terms, and the Design tab (logo, colours, footer). |
| 8.5 | The follower alerts say only that "a new offer was made", never the amount or who. Keep it that way unless counsel advises otherwise. |
| 8.6 | **Email delivery (SMTP2GO)** is set under Settings > DB Email delivery (SMTP): server `mail.smtp2go.com`, port 2525 (STARTTLS), the SMTP2GO username and password, From `sales@domainbrothers.com`. The password is stored encrypted; it is never shown again or kept in the code. Enter the same settings on the production site (or define `DB_SMTP_HOST`, `DB_SMTP_USER`, `DB_SMTP_PASS` in `wp-config.php`). In SMTP2GO, verify the sender domain (SPF and DKIM DNS records) so mail does not land in spam. |
| 8.7 | **AdSense verification:** the code snippet and `/ads.txt` ship with the plugin (v3.65.0). After deploying to production, open `https://www.domainbrothers.com/ads.txt` and view the source of the home page to confirm both, then choose Verify in AdSense. Ads.txt can take Google up to a day to be picked up. |
| 8.8 | **Live ads.txt already exists as a real file** on www.domainbrothers.com with a different publisher (`pub-7194359990997088`), and the live theme prints an older AdSense script (`ca-pub-2138271276562459`). A real file overrides the plugin's `/ads.txt`. After deploying v3.65.1 either add the line `google.com, pub-1077085934387393, DIRECT, f08c47fec0942fa0` to that file, or delete the file so the plugin serves both lines (it keeps the old publisher's line under Domain Brothers > Ads > Other ads.txt lines). Beta cannot be verified by Google: it is behind a password and tells crawlers not to index it, so verify the live domain. |
| 8.9 | **Domain Guides (content cluster):** after deploying v3.67.0 go to Domain Brothers > Content cluster and choose **Import as drafts**. Read each article, adjust wording and the call-to-action buttons to taste, then publish. The articles are written without statistics we cannot verify; if you add numbers, add the source. Submit `/premium-domain-names-complete-guide/` in Search Console after it is live, and link to it from the home page or footer. |

## Go-live report, 2026-11-08: status of each finding

| Finding | Status |
|---|---|
| Release identity not recorded | Fixed in code: `tools/build-release.sh` writes the commit into the package and Launch checks shows it. Run it before every package. |
| Staging robots.txt allows crawling | Not fixed in code: the file served to the internet is Cloudflare's managed robots.txt (cached, `Allow: /`), and it overrides the plugin's staging `Disallow`. Owner action in Cloudflare: give the beta host a `Disallow: /` robots.txt, or turn off managed robots for it. Staging pages still send `X-Robots-Tag: noindex, nofollow`. Launch checks reports this. |
| Bot protection (Turnstile) | Built, off until keys are saved (Domain Brothers > Launch checks). Covers contact forms, sign-in codes and offers. Owner action: create the widget in Cloudflare and save its keys. |
| Stale "Email is failing" warning | Fixed: the warning clears after the first successful send. |
| Escrow statements | Removed in v3.69.6 (QA_REPORT section 35). The site makes no escrow claim; `tests/copy/escrow-claims-test.php` enforces it. Owner: if an escrow arrangement is ever offered, add it back with its terms. |
| Credentials, backups, webhook reachability, SPF/DKIM, legal review, CDN mode, ad ids | Owner or host actions, listed in Launch checks. |
| Real cron | Mitigated in v3.74.0: when a job is more than 10 minutes late, the plugin runs due jobs after the page has been sent, so visitors do not wait (QA_REPORT section 37). Launch checks now reports "cron runs on time". On a quiet site, jobs still wait for the next visitor. Owner action for production: a real cron job every 5 minutes calling `wp-cron.php`, with `DISABLE_WP_CRON` true. |
| Registry records (RDAP) | v3.75.0: an hourly job checks 10 listings per run and pauses when the registry rate-limits (HTTP 429). Domain Brothers > Registry records shows progress and failures. A listing the registry answers with 404 is not registered; check that the name is still held. |
| Site Health | Fixed on staging: unused WPForms Lite deleted, Twenty Twenty-Five installed as the fallback theme, persistent object cache (APCu) in use, page cache in place. Remaining: "WordPress version" only (host-managed core, row below). |
| WordPress core | Staging runs 6.9.11 from a host-managed shared copy (`/opt/h5g/flavors/wp-6.9.11`); WordPress.org's current release is 7.1.4. It cannot be upgraded from wp-admin. Owner action: take a backup, then change the version in hPanel (Websites > WordPress), and re-run the QA matrix. Domain Brothers > Platform shows the state. |
| Speed | v3.77: page cache, APCu object cache, third-party scripts started after load (QA_REPORT section 38). Pages load in about 0.45-0.9 s (was about 3 s). Owner options: cache HTML at Cloudflare's edge (needs Cloudflare access, saves about 0.25 s more); ask Hostinger for `opcache.revalidate_freq=60` (this plan blocks .user.ini); Wordfence adds 110-170 ms to every uncached request. |
| Production site down | On 2026-11-15, domainbrothers.com and www answered HTTP 500 (Apache "Internal Server Error") on every page. That server is not the staging host and was not changed by this work. Owner action: check the production host's error log. |
| Sales roadmap (10 items) | Built (QA_REPORT sections 33 and 36): finder, saved searches, collections, buyer-intent score, funnel, "Why this price?", transfer workspace with stage emails and messages, service options, offer guidance and broker emails, trust center, checkout reminders with consent, offer response timer, one CTA experiment. Not built: transfer document upload, a multi-test experiment framework. Owner: the reminders and timers need the real cron. |

## Added in v3.102.0 (beta only; not deployed to production)

| # | What it is | Owner action |
|---|---|---|
| 9.1 | **Cookie consent** for visitors in the EEA, UK and Switzerland (browser time zone in Europe). Google Consent Mode v2 defaults are denied for those regions; Tag Manager, Analytics, Ads, AdSense, Clarity, HubSpot, AddToAny and the Meta pixel do not start until "Accept all". Setting: Domain Brothers > Platform > Cookie consent. | Turn on consent in Cloudflare Zaraz (it sends the Analytics page view outside WordPress). Before ticking "Show ads", turn on a Google-certified consent message in AdSense > Privacy & messaging. Have the Cookie Policy wording reviewed. |
| 9.2 | **Footer legal row**: every published policy page plus "Cookie settings" (reopens the banner). Unpublished policies are left out. | None. |
| 9.3 | **Policy pages auto-publish on staging only** the first time an admin opens WP Admin after an upload that changes them (result on Tools > Policy pages). | Production: Tools > Policy pages > Publish policy pages, after the legal review. |
| 9.4 | **One URL per service**: /digital-marketing/, /software-development/, /mobile-app-development/ and /other-services/ 301 to the matching *-services page while that page is published; the old pages leave the sitemaps. | After checking the redirects, set the four old pages to Draft (optional). Resubmit the sitemap in Search Console after the production deploy. |
| 9.5 | **Tools > Test data** lists transfer and form-entry record #1, records with test addresses (example.com, *.test, ...) and enquiries marked "test only"; ticked rows are deleted. | Review the list on beta (and later on production) and delete. Test WordPress user logins are under Users. |

## Added in v3.103.0

| # | What it is | Owner action |
|---|---|---|
| 10.1 | **Domains > Export to Excel**: the total number of domains (per status), and a download of every domain (all statuses except Trash) as an .xlsx with 22 columns: Domain Name, Price, Category, Domain as Keywords, Domain Registration Date, Minimum Price, Domain Price, Domain URL, Selling Options, Booked Price, Booked By, Booked From, Renew From, Booking Date, Last Renewal Price, Total Renewal Price, Renewal Date, Booking Status, Parking Page, Nameserver, Domain Owner, Domain Status. Each column is read from the matching ACF field or custom field; a field that is not configured stays blank. The "Field mapping" sheet shows the source of every column. | The file holds buyer names and booking details: keep it private. |
| 10.2 | v3.103.1: the export screen lists every custom field on domains (name and how many domains have a value; never values) and lets an administrator point any column at another field, or leave it blank. The workbook gains an "All custom fields" sheet. | On beta, 7 columns had no field of the same name (Price, Domain Registration Date, Selling Options, Booked Price, Renew From, Last Renewal Price, Total Renewal Price): check the list for their real names and choose them. |

## Added in v3.104.0

| # | What it is | Owner action |
|---|---|---|
| 10.3 | Export: columns are matched to fields spelled differently (Booked Price -> booking_price, Renew From -> renewal_from). Eleven columns from the right-hand boxes of the domain edit screen: Domain Tags, Discount, Original Price, Listing Status (setting), Shown to Visitors As, Sold For (USD), Sold On, Buyer Email, Transfer Stage, Note for the Buyer, Offer Guidance. The Domains sheet ends with a count per status: Published, Draft, Pending review, Private, Scheduled, Total. | Re-check the Field mapping table on the export screen; choose any column still marked "Not configured". |
| 10.4 | **Domains > Import from Excel**: adds and updates domains from a sheet laid out like the export (.xlsx or .csv; any subset of columns, any order). Rows are matched by Post ID, else by Domain Name. A preview shows the counts to add/update, the field each column is written to and every row problem before anything is saved. Imports 100 rows per request. Only fields that differ are written; blank cells keep the current value unless "Blank cells clear the field" is ticked. "Shown to Visitors As" and "Listing page" are never imported; ACF user/post/file fields are reported, not written. Transfer stage changes do not send buyer emails. | Export first as a backup. Try a small sheet on beta before a full one. |
