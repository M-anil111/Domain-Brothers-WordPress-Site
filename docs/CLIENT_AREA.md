# Client area: how it works (11 Dec 2026)

The customer area is the account pages under `/register-a-domain/?view=...` (My domains, Invoices,
Account details, Support) plus `/my-wishlist/` for sign-in. WHMCS (supplier: Host IT Smart) is the
system of record for clients, domains, invoices and tickets. WordPress owns identity.

## Sign-in

- E-mailed 6-digit code (`db-wishlist-block.php`). No password exists, so there is nothing to reset.
  Changing to e-mail and password is an open owner decision (task 88).
- A code lasts 10 minutes, works once, allows five wrong tries, and is rate-limited per address,
  browser and IP. Each sign-in creates a new random session token (stored hashed; cookie is
  HttpOnly, Secure, SameSite=Lax; 30 days).
- `db_wl_signed_in` fires after every sign-in. Account details has "Sign out everywhere"
  (`db_wl_end_all_sessions()`), recorded in the account audit log.

## Link to WHMCS

- A WHMCS client is created at the first order (`db_dr_ensure_client()`), not at sign-in, so people
  who only use the wishlist are never sent to the supplier.
- Local table `db_dr_clients` keeps: e-mail, client ID, contact ID, link state, last error,
  auto-pay choice and Stripe references (customer, payment method, card label). Name, address and
  phone are read from WHMCS when shown and are not stored.

## Status check ("on hold")

- `db_dr_client_on_hold()` reads the client status with `GetClientsDetails`. The answer is reused
  for 15 minutes. Every sign-in and every WHMCS client event clears it, so the next account page
  asks again.
- Inactive or Closed: banner on every account page, checkout refused, domain changes refused.
  Viewing still works. An unclear answer or a failed call does not put anyone on hold.
- The team gets one e-mail when a client goes on hold and one when the hold ends (client number
  only, no personal data).

## Reads, cache and freshness

- List reads (`GetClientsDomains`, `GetInvoices`) go through `db_dr_client_read()`: fresh for
  5 minutes, last good copy for 24 hours. If WHMCS does not answer, the saved copy is shown with a
  line saying details are being updated.
- `db_dr_client_bump()` clears a client's cached lists after any account action, a recorded
  payment, a sign-in and any WHMCS event for that client.
- Ownership checks (`db_dr_owned_domain()`, `db_dr_owned_invoice()`, `db_dr_tkt_fetch()`) and every
  write are always live and never cached.

## Buying after sign-in

- Every account page has a "Search for a new domain" box that opens the normal live search.
- Orders: `AddOrder` at confirm, Stripe payment, `AddInvoicePayment`, then `AcceptOrder`.
  Renewals are paid only against the WHMCS renewal invoice. My domains shows a notice with the
  number of unpaid invoices.
- Every 5 minutes `db_dr_fast` retries payments that Stripe took but WHMCS has not recorded and
  watches open orders; anything stuck is flagged for the team.

## Admin

Tools > Domain registration > "Customers linked to WHMCS": latest 100 or "Needs attention", with
link state, WHMCS status, auto-pay, last error and a "Check now" button per customer.

## Security notes

- Every account POST needs a nonce and a same-origin request, then a signed-in, linked client.
  Domain, invoice and ticket IDs are checked against the client on every request.
- Account pages are sent `no-store, private`, `noindex`, `X-Frame-Options: SAMEORIGIN`.
- Sensitive profile changes need a fresh code (step-up); changes are written to the audit log and
  the customer is notified.
- No card data and no passwords are stored. WHMCS keys and the webhook secret live in
  `wp-config.php`. Customer-facing text from WHMCS passes `db_dr_brand_scrub()`.

## Not verified yet

Nothing here has run against a real WHMCS: the staging API refuses the beta server's IP until the
supplier allow-lists it. Status check, cache and admin list are covered by offline tests and lint
only. Still to build: credit balance and order history in the account, add-ons per domain, a daily
summary e-mail for the team.
