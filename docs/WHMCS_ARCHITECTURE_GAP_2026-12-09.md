# Host IT Smart architecture document of 9 Dec 2026: what it asks, what the site does

Source: e-mail "Domain Registration Integration Documentation For Mindshare", message of 9 Dec 2026 13:10 UTC from Vinod Makwana, attachment "Document 1 - Domain Brothers WordPress Development Architecture" (22 sections, read in full). It describes the WordPress side of selling domains on top of their WHMCS 8.4.1. It was written as a build brief for a new plugin; this site already has most of it, built from their earlier Developer Build Guide.

Version with these changes: 3.153.16 (everything except tickets) and 3.153.17 (tickets).

## Changed in the plugin

| Section | Asked | Now |
|---|---|---|
| 7 step 4 | After the payment is recorded, send AcceptOrder (sendregistrar, autosetup, no e-mail); "already accepted" counts as success | Done. Registration-only orders get AcceptOrder once after `AddInvoicePayment`. An order with a transfer in it is never sent (their rule: a payment does not start a transfer, they accept by hand). Setting "Start registration after payment" (default on) in Tools > Domain registration. AcceptOrder moved from the forbidden list to allowed and never-retry. A refusal alerts the owner; the payment stays recorded |
| Owner answer 3, section 10 | Renewals only after WHMCS creates the renewal invoice. No renewal on demand | Done. The domain page shows "Pay renewal invoice" only when an unpaid invoice exists; otherwise it says the invoice is created before expiry and e-mailed. The old `AddOrder` renewal path is gone (the helper `db_dr_renew_params` stays for its tests, marked retired) |
| 17 | Signed WHMCS events to `/wp-json/db-whmcs/v1/events` | Done: `db-domainreg-hooks-block.php`. Server address check, HMAC-SHA256 over `timestamp.body`, 5-minute window, constant-time compare, one-time event IDs (table `db_dr_events`), 202 at once, work runs from the scheduler. 14 event types. Invoice, domain and client events make the renewals and order-follow jobs look at WHMCS now; ticket events go to the ticket module. The hourly and 5-minute polls stay as the safety net. 503 until the secret exists, 403 for any other address |
| 10 | Reminders 30, 14, 7, 3, 1, 0 days before expiry; overdue 1, 3, 7 days after the invoice due date; a missed run sends only the latest | Done. Expiry reminders 30, 14, 7, 3, 1, 0; invoice reminders 14 and 3 days before, on the due day, then 1, 3, 7 days overdue. Both lists are editable in settings (whole numbers, up to 8). The existing stage counter already sends only the most urgent point after a missed run. Wording follows the day ("Last reminder" at 7 days overdue) |
| 4 | New clients tax exempt | `taxexempt` is sent with AddClient (verify the parameter on 8.4.1) |
| 19, 20 | Pause WHMCS calls for 60 seconds after 5 timeouts in a row | Done in `db_dr_call()`: nothing is sent while paused, so nothing can have happened in WHMCS; the owner is alerted once |
| 5 | Search cache about 60 seconds, never reuse a cached "available" at checkout | Cache cut from 2 minutes to 60 seconds. Checkout always asks again (`db_dr_place_order`) |
| 13 | Tickets both ways | New `db-domainreg-tickets-block.php` (details below) |

## Tickets (section 13)

- Customer account > Support: list, open a request, read the conversation, reply, close. WHMCS stays the master copy; the page reads it live. Ownership is checked on every call from WHMCS data (`userid` of the ticket must be the signed-in customer's client), never from the form.
- Sent with `OpenTicket` (our reference DBT-000123 on the last line, no WHMCS e-mail), `AddTicketReply` (no `noemail`, so support is told), `UpdateTicket` status Closed. Each is sent once and never repeated automatically.
- Staff replies reach the customer by our e-mail, once per reply ID: from the signed event and from a 5-minute poll of open tickets (45 days, closed ones re-checked after a day). Staff-opened tickets for our customers are adopted and the customer is told. Internal notes are never read. Supplier names in staff text are scrubbed (white label).
- If WHMCS cannot take a new ticket, the text is kept in Tools > Form entries and the team is alerted; the customer is told it was received.
- Off until a department is set (Tools > Domain registration > Support departments, lines `key: WHMCS department ID: label`). Limit 10 actions an hour per customer.
- Not built: attachments (their document marks `GetTicketAttachment` as "verify"); priority and department lists are ours, not read from `GetSupportDepartments`.

## Already as the document asks (no change)

Search through WHMCS `DomainWhois` with a per-IP limit of 30 a minute; client linking with a "clash" case when the e-mail belongs to a client outside our group (nothing is linked or moved); WHMCS e-mails switched off for our clients; every customer e-mail sent by us; `GetTransactions` before `AddInvoicePayment`, one payment record per order; payment checked against Stripe, never the browser; unique keys against double payment; nameservers, contacts, lock and EPP e-mail through the domain commands with ownership checks; DNS record editing left out of v1 (as decided in the document); domain status labels (Grace and Redemption are shown as expired, renewable or recoverable); invoices read from WHMCS (`GetInvoices`, `GetInvoice`) with our own invoice page; fatal-error alerts; `DISABLE_WP_CRON` with a server cron.

## Deliberate differences, with reasons

1. **Order first, payment second (section 6 says payment first).** We create the WHMCS order when the customer confirms the cart, then take the Stripe payment against that invoice. Their flow creates the WHMCS order only after payment, which keeps abandoned carts out of WHMCS. Ours closes unpaid checkouts after 7 days. Switching means: a local order with a price snapshot, Stripe payment checked against the snapshot, then `AddOrder`, `AddInvoicePayment`, `AcceptOrder` from a queued job, and a "paid but name no longer available" state with a refund decision. That is a rewrite of the checkout and cannot be tested without the staging WHMCS. **Decision (owner, 10 Dec 2026): keep as is for launch and decide again after the staging rehearsal (D6). Told to Host IT Smart in the reply of 10 Dec.**
2. **Their own tables and plugin name (`db_customer_map`, `db-whmcs-bridge`).** We use our existing tables (`db_dr_clients`, `db_dr_checkouts`, `db_dr_payments`, `db_dr_renewals`, `db_dr_tickets`, `db_dr_events`) with the same unique keys that matter (one client per e-mail, one payment per Stripe ID, one event per ID). Same behaviour, no reason to migrate.
3. **Credentials.** The document says API credentials live in `wp-config.php` constants, not options. The plugin supports both and the constants win (`DB_DR_LIVE_IDENTIFIER`, `DB_DR_LIVE_SECRET`, `DB_DR_STAGING_IDENTIFIER`, `DB_DR_STAGING_SECRET`). **Use the constants for the real keys.** The new webhook secret is constant-only.
4. **Queue (Action Scheduler).** We use WordPress scheduled events plus the existing polls instead of a separate queue library; the failure rules (never repeat a write, reconcile first, alert) are the same.
5. **Invoice sync at 11:30.** We refresh renewals hourly (25 customers a run, least recently checked first) and on every invoice event. Say if a fixed 11:30 sweep is wanted.
6. **Time zone (their question 5).** Settings hold the WHMCS server time zone (default Asia/Kolkata, which fits their IST remark). Confirm it with them.

## What the owner and Host IT Smart need to do

1. Add to `wp-config.php`: `define( 'DB_WHMCS_WEBHOOK_SECRET', '<32+ random characters>' );` and give the same value to Vinod's team through a password manager or one-time link (never plain e-mail). When changing it later, move the old value to `DB_WHMCS_WEBHOOK_SECRET_PREV` for the overlap.
2. Enter their WHMCS server's IP address in Tools > Domain registration > "WHMCS server IP address". Until then every event is refused.
3. Tell them the contract matches their section 17: header names `X-DB-Event-Id`, `X-DB-Timestamp`, `X-DB-Signature`; body `event_id`, `type`, `whmcs.client_id`, `whmcs.invoice_id | domain_id | ticket_id`; they should send events only for the "Domain Brothers" client group.
4. Create the ResellerClub (LogicBoxes) reseller account (Vinod asked Jay Vagadiya to do this in his 9 Dec message) and send Vinod the Reseller ID and API credentials; he then configures staging WHMCS. Still needed from them: staging API identifier and secret, the client group ID, the system name of the second Mail In gateway ("Domain Brothers Online Payment", hidden), USD prices per extension, the privacy price period, and a hook confirmation list.
5. Put the support departments in settings once WHMCS has them (domains, billing, general).
6. Server cron calling `wp-cron.php` every minute (task 85): the reminders, the 5-minute polls and the ticket poll all depend on it.

## To verify on their staging WHMCS (items they marked "verify")

`AddClient` tax-exempt parameter; `AcceptOrder` answer for an order WHMCS already accepted (we treat "not pending", "already", "accepted", "active" in the message as success, so the exact wording matters); `GetTicket` fields (`userid`, `replies.reply[].admin`); `OpenTicket` with `noemail`; `AddTicketReply` without `noemail`; `UpdateTicket` status Closed; hook payloads against our parser; `DomainWhois` lookup provider is the registrar lookup.

## Tests

`tests/domainreg/domainreg-test.php` 338 checks, including: signature, replay window, rotation, wrong secret, changed body, address list, event parsing and injection text; AcceptOrder rules (registration only, never with a transfer, tolerant of already-accepted); reminder days and the missed-run rule; ticket parameters, parsing, once-per-reply logic, department parsing and form validation; circuit breaker. Live behaviour (events from the real WHMCS, ticket round trips, AcceptOrder) is blocked on the staging system (tasks 90 and 91).

## Incident of 10 Dec 2026 (beta only)

Release 3.153.17 defined a helper named `wp_strip_all_tags_safe` that already existed (guarded) in `db-search-log-block.php`. `php -l` cannot see that: the second definition is a fatal "Cannot redeclare" when the file loads, so every beta page returned 500 from about 15:15 UTC on 9 Dec until 00:16 UTC on 10 Dec, wp-admin included, which also stopped the deploy script. Production was never touched. Fixed by renaming the helper to `db_dr_plain_text` and uploading the two changed files with the Hostinger file service (`db-domainreg-lib.php`, `db-domainreg-tickets-block.php`); beta is back at 3.153.17 and the smoke test passes. New offline check `tests/hygiene/function-clash-test.php` (in CI) fails on any function defined in two files unless every copy is guarded by `function_exists()`; it reports the original mistake when it is put back. The standing rule stays: search the plugin for a function name before defining it.

## Sent on 10 Dec 2026

- To Savan (Mindshare): the beta webhook signing secret and the list of `wp-config.php` constants to add today (`DB_WHMCS_WEBHOOK_SECRET`, then `DB_DR_STAGING_IDENTIFIER` / `DB_DR_STAGING_SECRET`, later `DB_DR_LIVE_*`), asked to be relayed to Host IT Smart through a secure channel. The owner chose e-mail for the beta secret; it is not in this repository. Replace it with a fresh value (and move the old one to `DB_WHMCS_WEBHOOK_SECRET_PREV` for the overlap) before production.
- To Vinod (reply-all on the architecture thread): what is built, the contract we accept, answers to their open questions (USD ID 10, time zone IST to confirm, no WHMCS pages for customers, checkout order kept), and what we need from them (reseller account, staging keys, client group ID, gateway system name, WHMCS server IP, USD prices, privacy period, ticket department IDs).
