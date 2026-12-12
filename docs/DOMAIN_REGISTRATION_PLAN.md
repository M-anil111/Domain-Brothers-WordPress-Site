# Domain registration: build plan

> **Scope change, 8 Dec 2026:** Domain Brothers no longer sells web hosting, VPS, dedicated servers, website builder or e-mail services. Everything below about hosting plans, hosting in the cart, My hosting, control panels, site and e-mail migration and hosting product groups is historical and was removed from the plugin in 3.153.0 and 3.153.1. Only domain registration, renewal, transfer, DNS and WHOIS privacy remain with the supplier.


Domain Brothers sells new domain registrations under its own name. Host IT Smart's WHMCS 8.4
(manage.hostitsmart.com) and ResellerClub do the registering, hidden from customers. Source:
Host IT Smart's "White-Label Domain Registration: Developer Build Guide" (33 pages). The steps
we sent Host IT Smart are in `docs/DOMAIN_REGISTRATION_HOSTITSMART_STEPS.md`.

## How the guide maps onto this site

| Guide | Here |
|---|---|
| Laravel app with its own database | Plugin modules in `db-custom-blocks/`, our own `wp_db_dr_*` tables |
| `.env` values | Tools > Domain registration (option `db_dr_settings`); keys in non-autoloaded options or `wp-config.php` constants |
| Own login, password reset, 2FA | Existing accounts: e-mail sign-in codes, `db_wl` cookie, Turnstile |
| Razorpay (INR, UPI) | Stripe (USD): PaymentIntent, then `AddInvoicePayment` with `transid` = PaymentIntent ID |
| Laravel queue and scheduler | WP cron, driven by a server cron calling `wp-cron.php` every minute (`DISABLE_WP_CRON` is set) |
| Mailer | Site mailer (SendGrid/SMTP); WHMCS customer e-mails switched off per client |
| GST invoice PDF | Invoice PDF with our seller block (legal name, tax ID, address from settings) |

Rules carried over unchanged:

- only the 24 allowed commands;
- never send `AcceptOrder`, `DomainRegister`, `DomainRenew`, `DomainTransfer`, `CancelOrder` or
  `DeleteClient`;
- WHMCS registers the domain itself when the invoice becomes Paid;
- writes are never retried automatically;
- every domain or invoice action checks that it belongs to the signed-in customer
  (`ownedDomain` / `ownedInvoice`);
- no Host IT Smart or WHMCS text ever reaches a customer.

## Milestones

| # | Milestone | Status | Accepted when |
|---|---|---|---|
| 1 | **Foundation**: settings screen, guarded API wrapper, health check, activity log, offline tests | **Built (3.150.64)**: `db-domainreg-block.php`, `db-domainreg-lib.php`, `tests/domainreg/domainreg-test.php` | Test connection is green on staging and live; secrets never printed or logged |
| 2 | **Accounts to WHMCS clients**: first purchase creates the client (`AddClient` in our group, owned by the owner user, `noemail`); notice contact (`AddContact`); `UpdateClient` turns off WHMCS e-mails; profile changes sync | **Built (3.150.65)**: `db_dr_ensure_client()` in `db-domainreg-store-block.php`, table `wp_db_dr_clients`; runs at checkout (milestone 4). Needs the staging API to test | Test client in the Domain Brothers group, owned by the owner user, receives zero WHMCS e-mails |
| 3 | **Search and pricing**: `/register-a-domain/` page, `DomainWhois` for the promoted extensions, prices from `GetTLDPricing` (cached 1 hour), per-IP rate limit | **Built (3.150.65)**: shortcode `[db_domain_register]` on the private page `/register-a-domain/` (administrators only until switched on); parallel `DomainWhois`; prices cached 30 min, answers 2 min; 30 searches a minute per IP. Needs the staging API to test | Prices match the WHMCS admin; 8 extensions checked in under 3 s |
| 4 | **Cart and checkout**: cart in our table, contact details and .ca fields, `AddOrder` once per checkout (lock + stored order ID), `GetInvoice` for the real total | **Built (3.150.69)**: `db-domainreg-checkout-block.php` | One order and one invoice per checkout, even with double clicks and timeouts |
| 5 | **Payments**: Stripe PaymentIntent for the invoice total; the webhook records `AddInvoicePayment` exactly once; reconcile job for missed webhooks | **Built (3.150.69)** | Invoice Paid exactly once; a closed browser is still recorded by the webhook |
| 6 | **My domains**: list, name servers, WHOIS contacts, lock, EPP code, auto-renew (`UpdateClientDomain`), renewals as invoices | **Built (3.150.72)**: `db-domainreg-account-block.php` | Every action works on a test domain; ownership tests pass |
| 7 | **Billing**: invoice list and PDF with our seller block | **Built (3.150.72)**: invoice list, detail with our seller block, print to PDF | PDF totals match WHMCS; no Host IT Smart text |
| 8 | **E-mails and sync**: our templates (order received, registered, renewal due, expiry); hourly sync of domain and invoice status | **Built (3.150.77)**: `db-domainreg-sync-block.php` (5-minute and hourly jobs, admin Sync panel) and `db-domainreg-renewals-block.php`; e-mails are plain text for now | Each template fires once; zero WHMCS e-mails in the test inbox |
| 9 | **Hardening**: guide section 15 checklist, section 16 review, section 17.4 test scenarios, launch on staging WHMCS first | | All scenarios pass on the staging WHMCS |

About 6–7 weeks after Host IT Smart sends the values. Milestones 2–9 need the staging API
(Part B item 11 of the steps) to test without registering real names.

## What is built (milestone 1)

**Tools > Domain registration** (`manage_options` only)

- **Status:** selling on or off, the environment in use, the last staging and live checks, and
  the list of items still missing before launch.
- **Buttons:** test the staging or live connection (`GetCurrencies`, read-only); check this
  server's outgoing IP (for the allow-list); create the owner user once (`AddUser`).
- **Connection:**
  - staging or live switch;
  - API address for each;
  - identifier and secret for each, as password fields that are never filled back in. Leave a
    field blank to keep the saved value; tick Remove to delete it.
- **WHMCS set-up:** client group ID, owner user ID, USD currency ID (the IDs from the last test
  are listed), payment method system name, notices mailbox.
- **What we sell:** extensions sold, promoted extensions, default name servers (2 to 5).
- **Invoices:** legal name, tax ID, address.
- **Switch:** refuses to turn on until every launch item is set.
- **Activity log:** the last 200 API calls (time, environment, command, result, HTTP status,
  duration, message), with credentials and personal data removed.

**`db_dr_call( $action, $params )`** is the only way to reach WHMCS. Its guards:

- allow-list and forbidden list;
- writes refused while switched off (except `AddUser`);
- reads repeated once after a network error, writes never;
- the same write is blocked for 60 seconds;
- after a write with no answer, the outcome is reported as unknown and the write is locked for
  10 minutes;
- 25-second timeout, TLS verified, no redirects followed;
- messages are scrubbed of secrets and e-mail addresses before logging.

**Health:** hourly cron `db_dr_hourly` once an address and keys are saved. If registration is on
and the last check failed, a notice appears on every admin screen.

**Secrets:** options `db_dr_{live,staging}_{identifier,secret}` (not autoloaded), or the
constants `DB_DR_LIVE_IDENTIFIER`, `DB_DR_LIVE_SECRET`, `DB_DR_STAGING_IDENTIFIER` and
`DB_DR_STAGING_SECRET` in `wp-config.php`, which win (recommended for production).

## What is built (milestones 2 and 3)

- **Customer link** (`db_dr_ensure_client( $email, $fields )`), in the guide's order:
  - `GetClients` lookup (exact e-mail);
  - `AddClient` (our group, owner user, USD, `noemail`);
  - `AddContact` for the notice contact (`whmcs-notices+<clientid>@…`, domain e-mails only);
  - `UpdateClient` switching every customer e-mail off.

  Each step is saved, so a failure resumes at the next call. `AddClient` never runs twice for
  one e-mail. If the outcome of an `AddClient` is unknown, the next attempt looks the e-mail up
  again instead of adding. An e-mail that belongs to a client outside our group is a "clash": it
  is never linked, the customer sees "our team will contact you", and the notices mailbox gets
  an alert. Only first and last name, company, address, phone, country and tax ID come from the
  customer (`db_dr_client_fields()`).
- **Errors:** customers only see our own wording (`db_dr_customer_error()`, guide 6.3). WHMCS
  text goes to the activity log, never to the page.
- **Search:**
  - the visitor's input is normalised (URLs, `www.`, spaces);
  - a typed extension is checked first, then the promoted ones, then the rest of the sold list,
    8 at most;
  - only extensions with a USD price are offered;
  - results show the first-year price and the renewal price, or "Taken" with a link to our
    acquisition service, plus simple suggestions;
  - the raw WHOIS text never reaches the page;
  - "Add to cart" stays disabled until milestone 4.
- **Admin:**
  - create the private search page;
  - reload prices (lists extensions with no USD price);
  - table of linked customers, with clashes highlighted.

## What is built (milestones 4 and 5, and premium names in search)

The steps follow the usual registrar pattern: search, add to cart, cart, sign in, details,
payment, confirmation. Everything is on the one page `/register-a-domain/`, and only the
payment form needs a script.

- **Search shows both kinds of name.** Standard registrations come from WHMCS. Our premium
  listings (`domain` posts) appear in the same results:
  - an exact premium match becomes the featured card, with Buy now, Make an offer and payment
    plans through the existing premium checkout;
  - related premium names (containing the search) are listed below;
  - a name we list never shows as "Taken".
- **Cart:**
  - kept in a signed, HttpOnly cookie, 20 names at most;
  - choose the term and privacy protection (only where the extension supports it);
  - order summary on the side;
  - adding a name keeps the visitor on the results.
- **Sign in:** the site's e-mail-code sign-in, which then returns to the details step.
- **Details:**
  - registrant contact (skipped once the customer is linked to a WHMCS client);
  - our name servers, or the customer's own;
  - .ca legal type and CIRA agreement (the field names must be confirmed by Host IT Smart);
  - registration agreement.
- **Placing the order**, all inside a per-customer MySQL lock:
  - availability is checked again;
  - `db_dr_ensure_client()` links or creates the WHMCS client;
  - `AddOrder` is sent once, then `GetInvoice` gives the real total including tax.

  An unclear `AddOrder` (timeout, 5xx, garbled reply) is matched with `GetOrders` and never
  sent again. While any checkout is `creating` or `needs_review`, that customer cannot place
  another order until an admin resolves it (Tools > Domain registration > Orders).
- **Payment** (Stripe Payment Element: cards, Apple Pay, Google Pay; USD):
  - the amount is always the invoice balance;
  - a PaymentIntent is reused for 30 minutes;
  - older PaymentIntents are cancelled when the amount changes;
  - no second payment is offered while one is processing or waiting to be recorded.
- **Recording**, `db_dr_record_payment()`, shared by the return page, the Stripe webhook
  (`metadata.type = domainreg`) and a retry job:
  1. read the PaymentIntent from Stripe and check it matches the row;
  2. `GetTransactions`; if the transaction already exists, it is recorded;
  3. `GetInvoice`: the invoice must be Unpaid with a balance equal to the amount paid;
  4. `AddInvoicePayment` (with the Stripe fee, dated in the WHMCS time zone);
  5. a "Payment received" e-mail.

  Failures are retried every 5 minutes for 2 hours, then go to `needs_review` with an alert.
  A payment already taken is still recorded if registration is switched off afterwards.
- **Admin:** an Orders table (with Resolve, optionally linking the real WHMCS order) and a
  Payments table.

Sales features (bundles, saved carts, abandoned-cart e-mails, automatic renewals and more) are
planned in `docs/DOMAIN_REVENUE_PLAN.md`.

## Open risks

| Risk | Plan |
|---|---|
| ICANN RAA 3.12.2/3.12.3: as a reseller we must show registrant rights and responsibilities, and pass on the registrar's terms | Links on checkout and in the order e-mail; ask Host IT Smart for ResellerClub's reseller terms |
| No DNS hosting API among the 24 commands | Customers set name servers only; DNS records stay with their DNS host (state this on the product page) |
| WHMCS 8.4 end of life | Their upgrade plan (steps item 15); our wrapper only uses long-standing commands |
| Shared hosting outgoing IP can change | Recheck with the admin button after hosting changes; the health check shows "Invalid IP" with a hint |
| .ca needs CIRA fields and Canadian presence | Collect legal type and the agreement at checkout; field list from Host IT Smart (item 10) |
| Production server IP not final (production is being moved) | Send it to Host IT Smart before launch; launch on staging WHMCS first |
