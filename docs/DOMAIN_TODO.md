# Domain registration: what is done and what is left

Updated 2026-12-05, plugin 3.150.77 on beta. Selling is switched off; nothing has run against
Host IT Smart's WHMCS yet (no keys). Details: `DOMAIN_REGISTRATION_PLAN.md`,
`DOMAIN_REVENUE_PLAN.md`, `DOMAIN_REGISTRATION_HOSTITSMART_STEPS.md`.

## Done (built, on beta, offline tests passing)

- [x] Admin screen for keys, IDs, extensions, invoice details, on/off switch (Tools > Domain registration)
- [x] Guarded WHMCS connection: 24 allowed commands, forbidden commands blocked, no automatic repeats of changes, redacted log
- [x] Customer accounts linked to WHMCS clients (lookup first, never created twice)
- [x] Domain search with prices from WHMCS, premium listings in the same results
- [x] Cart, sign-in, details, payment by Stripe, confirmation
- [x] Payments recorded in WHMCS once, with retries and an admin review list
- [x] My domains: name servers, contacts, transfer lock, transfer code, auto-renew, renew now
- [x] Invoices: list, detail, print/PDF, pay
- [x] "Protect your brand" bundle in the cart, premium cross-sell, multi-year nudge
- [x] Saved carts and three abandoned-cart e-mails (consent checked)
- [x] Automatic renewal payments with a saved card (opt-in, notice before each charge)
- [x] Renewal and expiry reminder e-mails
- [x] Home page and landing sections (shown to visitors only when selling is on)
- [x] Sync with WHMCS every 5 minutes and hourly, admin Sync panel, price-change log
- [x] Two independent code reviews of the payment code; all 23 findings fixed

## Left: waiting on the owner

- [ ] Send the Host IT Smart steps; get keys, IDs, USD prices, test system
- [ ] Server cron every minute (Hostinger hPanel > Advanced > Cron jobs)
- [ ] Notices mailbox; invoice legal name, address, tax ID
- [ ] Legal review: registration terms, auto-renewal wording, refund policy
- [ ] Decision: add e-mail-and-password sign-in, or keep the e-mailed code only
- [ ] Production restore (older task)

## Left: can be built now

- [ ] Update the Host IT Smart steps with the new questions (transfer, renewal and privacy prices; invoice timing; hosting; site migration)
- [ ] Transfer to Domain Brothers page (GoDaddy walk-through, bulk paste, pre-checks, tracker)
- [ ] Copy of DNS records before a transfer
- [ ] Premium buyer offers: hold the name with us, renew up to 10 years, bundle
- [ ] "Add all available extensions" button on search results
- [ ] Header and phone menu, services, site FAQ, site map, llms.txt, Explore block, in-text links
- [ ] Policy drafts: registration, renewal, automatic payment, refunds
- [ ] Branded e-mail templates
- [ ] Account details page synced to WHMCS
- [ ] More sales e-mails: expired-name recovery, monthly digest, search follow-up, wishlist prompts, seller offers
- [ ] Quality pass: accessibility, design audit, phone layouts, automated page tests

## Left: blocked on Host IT Smart

- [ ] Enter keys on beta, test connection, first real price sync
- [ ] Full test on the test WHMCS (account, order, payment, registration, renewals, automatic charge)
- [ ] Confirm .ca fields, contact field names, renewal order call, WHMCS time zone
- [ ] Privacy protection price in the cart
- [ ] Hosting plans (needs wider API access and plans set up in USD)
- [ ] "Move my website and e-mail" request form (needs hosting)
- [ ] Launch on beta, then production
