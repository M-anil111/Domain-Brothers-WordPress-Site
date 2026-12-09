# Domain Brothers × Host IT Smart: set-up steps

> **Scope change, 8 Dec 2026:** Domain Brothers no longer sells web hosting, VPS, dedicated servers, website builder or e-mail services. Everything below about hosting plans, hosting in the cart, My hosting, control panels, site and e-mail migration and hosting product groups is historical and was removed from the plugin in 3.153.0 and 3.153.1. Only domain registration, renewal, transfer, DNS and WHOIS privacy remain with the supplier.


Domain Brothers (domainbrothers.com) will sell domain registrations under its own name, with
Host IT Smart's WHMCS (manage.hostitsmart.com) and ResellerClub as the backend, following your
"White-Label Domain Registration: Developer Build Guide". This list covers the one-time tasks
in section 4.1 of that guide, changed where our set-up differs, plus the items in section 18.2.

**What is different from the guide**

- We take payment with **Stripe in USD**, not Razorpay. Guide task 7 is not needed. We record
  each payment in WHMCS with `AddInvoicePayment` (transaction ID = the Stripe payment ID).
- Our site runs on WordPress, not Laravel. The API commands, the never-retry rules and the
  "WHMCS registers when the invoice is Paid" rule stay as the guide describes.
- We only use the 24 commands in section 20. We never send `AcceptOrder`, `DomainRegister`,
  `DomainRenew`, `DomainTransfer`, `CancelOrder` or `DeleteClient`, and our code blocks them.

---

## Part A: one-time tasks in WHMCS and the partner panels

**1. API admin user, credential and role**
- Create an admin user for Domain Brothers with **API Access**.
- Create an **API credential** for that user.
- Create an **API role** that allows only these 24 commands: GetCurrencies, GetTLDPricing,
  DomainWhois, AddClient, AddContact, GetClients, GetClientsDetails, UpdateClient, AddOrder,
  GetOrders, GetClientsDomains, DomainGetNameservers, DomainUpdateNameservers,
  DomainGetWhoisInfo, DomainUpdateWhoisInfo, DomainGetLockingStatus, DomainUpdateLockingStatus,
  DomainRequestEPP, UpdateClientDomain, GetInvoices, GetInvoice, GetTransactions,
  AddInvoicePayment, AddUser.
- Send us: the **API identifier** and **API secret** (see Part C for how).

**2. API IP allow-list**
- Go to Setup > General Settings > Security > API IP Access Restriction.
- Add the outgoing IP addresses of our staging server:
  - IPv4 `193.203.166.191`
  - IPv6 `2a02:4780:b:1234::bf`
- We will send our production server's address separately before launch. That server is
  being moved, so its address is not final yet.
- Shared hosting can change these addresses. We will tell you if our host changes them.

**3. Client group**
- Create the client group **"Domain Brothers"** (Clients > Client Groups).
- Send us: the **group ID**.

**4. Owner user**
- Create one internal WHMCS user to own all Domain Brothers clients, for example
  `whmcs-owner@domainbrothers.com`, with a random 32-character password.
- Nobody will ever log in as this user.
- Send us: the **user ID**.
- If you prefer, we can create this user ourselves with `AddUser`. Tell us, and we will send you
  the ID it returns.

**5. Separate payment method**
- Activate the bundled **Mail In Payment** module (system name `mailin`) for Domain Brothers.
- Display name: "Domain Brothers Online Payment".
- Do not show it on WHMCS order forms.
- Please confirm Host IT Smart does not already use `mailin`. If you do, tell us the system name
  of the method you set up instead.
- Send us: the **system name**.

**6. Notices mailbox**
- We will create `whmcs-notices@domainbrothers.com`, watched by our support team, and send it to
  you.
- Please confirm the WHMCS and registrar notices for our clients will go to the contact we add
  for each client at that address.

**7. Payment account (Razorpay)**
- Not needed. Payments go through Domain Brothers' own Stripe account.

**8. Name servers and registrar branding**
- We would like `ns1.domainbrothers.com` and `ns2.domainbrothers.com` as glue records pointing to
  your DNS servers.
- Send us: the **IP addresses of your DNS servers**. We will create the glue records at our
  registrar.
- Set the ResellerClub reseller branding to **Domain Brothers**, so registrar e-mails
  (verification, expiry) carry our name.
- Your own name servers cannot be used: customers see them. Our site refuses name servers or
  addresses that carry another company's name.

**8a. White label: customers only ever see Domain Brothers**

Our customers must never see the name Host IT Smart, a Host IT Smart address or a WHMCS screen.
They sign in only on domainbrothers.com, and every page, price, invoice, renewal and e-mail they
get comes from us. Please confirm each point:

- **No WHMCS client area and no logins.** Our customers never get a WHMCS or panel login from
  you. We create their records through the API with e-mails suppressed and every WHMCS e-mail
  type switched off per client. Please do not re-enable any of them.
- **No e-mails from WHMCS or from you.** No welcome, order, invoice, payment, renewal reminder,
  domain registration, transfer, suspension, ticket or marketing e-mail to clients in the
  "Domain Brothers" group, including e-mails sent by staff by hand. We send all of these
  ourselves. Notices that WHMCS must send go only to our notices contact (item 6).
- **Registrar e-mails** (registrant verification, transfer approval, expiry notices): sent with
  the Domain Brothers reseller branding of item 8, with no Host IT Smart name, logo, link or
  reply address. Please send us a copy of each template as the customer will receive it.
- **WHOIS and RDAP:** the reseller name and reseller URL in public records for our customers'
  names show Domain Brothers and https://www.domainbrothers.com, not Host IT Smart.
- **Hosting (when added):** the control panel opens at an address on our domain (for example
  `https://panel.domainbrothers.com`) with a valid certificate for that address; the panel shows
  Domain Brothers branding; server host names, name servers and shared IP reverse-DNS names
  customers can see use our domain; no Host IT Smart welcome or password e-mail is sent. Tell us
  how the customer's first log-in details reach us so we can send them in our own e-mail.
- **Product and price names:** plan names, plan feature text, product groups and invoice line
  text for our group carry no Host IT Smart name (customers see them on our site).
- **Support:** questions from our customers come to us; you never reply to them directly.

---

## Part B: other items we need (guide section 18.2, adapted)

**9. USD currency and prices**
- Confirm a **USD currency** exists in WHMCS and send us its **currency ID**.
- Add USD register, renew and transfer prices for each extension in item 10.
- We read prices with `GetTLDPricing` and show exactly what WHMCS returns.

**10. Extensions to sell**
- Our first list: .com, .net, .org, .io, .co, .ca, .ai.
- Please confirm each one can be sold through your ResellerClub account.
- List the **extra fields (domainfields)** each extension needs. For .ca (CIRA), for example,
  these include legal type and the CIRA agreement acceptance.

**11. Staging copy of WHMCS (recommended)**
- Please set up a staging copy of WHMCS connected to ResellerClub's test environment, so we can
  run full orders without registering real domains.
- Send us: its **API address**, plus a **separate API identifier and secret** for it.
- Add the staging IPs from item 2 to its allow-list as well.
- If a staging copy is not possible, tell us which real test domains we may register, and who
  pays for them (guide section 17.2).

**12. Taxes on our invoices**
- Tell us which tax names and rates WHMCS will apply to Domain Brothers clients, if any.
- We will confirm with our accountant the seller details that go on our invoices.

**13. Refunds**
- Agree a refund process with us. Refunds go back through our Stripe account, and Host IT Smart
  records them in WHMCS.

**14. Staff rules**
- Please brief your WHMCS staff:
  - never e-mail clients in the "Domain Brothers" group from WHMCS;
  - never reply to them as Host IT Smart;
  - send any question about these clients to us.

**15. WHMCS version**
- The guide lists WHMCS 8.4 as end of life. Please share your upgrade plan and any planned
  maintenance windows.

**16. Transfer and renewal prices**
- Please enter USD **transfer** and **renewal** prices for every extension in item 10, as well as
  register prices. We sell transfers in (a transfer adds one year) and show the renewal price
  before purchase. An extension without a transfer price is not offered for transfer.

**17. Privacy protection**
- Is ID protection (WHOIS privacy) charged? If so, the USD price per extension, and whether it
  appears as its own invoice line. We show it in the cart before payment.

**18. Renewal invoices**
- How many days before the due date does WHMCS create renewal invoices for our clients? We
  e-mail the customer before charging a saved card, so we need the exact number of days.
- Please confirm renewal invoices are created as "Domain Renewal - name - N Year/s" lines, and
  hosting renewals as the plan name.

**19. Transfers in**
- Confirm that an `AddOrder` with `domaintype=transfer` and the authorisation code starts the
  transfer automatically once the invoice is marked paid (no manual acceptance).
- Which status does WHMCS show while a transfer runs, and when one fails (we read
  `GetClientsDomains`)?
- Can a name the customer already holds at your registrar account be moved into their Domain
  Brothers client without a transfer (for example a premium name we sold them)?

**20. Hosting (second phase)**
- Add `GetProducts` and `GetClientsProducts` (read only) to our API role.
- Create Domain Brothers hosting plans in their own product group, priced in USD, with plan
  names and features that do not mention Host IT Smart. Send us the **group ID**.
- Hosting must meet the white-label points in item 8a (control panel on our domain, no
  supplier e-mails).
- Tell us how we receive a new plan's first log-in details so that we can send them in our own
  e-mail.

**21. Moving customers' websites and e-mail (later)**
- Can your team migrate a customer's website and mailboxes from another host (for example
  GoDaddy) into a new Domain Brothers hosting plan? If so, the price, what you need from the
  customer, and the usual time. We would take the request on our site and pass it to you.

---

## Part C: how to send keys and other private values

- **Do not send the API identifier or secret by e-mail, chat or ticket.**
- Send them in a shared item in a password manager (1Password or Bitwarden), or in a one-time
  secret link that expires after it is opened. Send the identifier and the secret separately.
- The other values (group ID, user ID, payment method, currency ID, DNS IPs, extension list) can
  be sent by e-mail.
- We enter everything ourselves in our WordPress admin (Tools > Domain registration). Nobody at
  Host IT Smart needs a login to our site.
- We will run the read-only connection test (`GetCurrencies`) as soon as the keys are in, and
  tell you the result.
- If a secret is ever exposed, please rotate the credential in WHMCS and send us the new one the
  same way.

## Summary: values we need back

| # | Value | Used for |
|---|---|---|
| 1 | API identifier and API secret (live) | Every API call |
| 3 | Client group ID | Marking our clients |
| 4 | Owner user ID (or permission for us to create it) | Owning our clients |
| 5 | Payment method system name | Recording our Stripe payments |
| 8 | DNS server IPs for our glue records; branding confirmed | Our name servers and registrar e-mails |
| 8a | Written confirmation of every white-label point, and copies of the registrar e-mail templates | Customers only ever see Domain Brothers |
| 9 | USD currency ID; USD prices entered | Prices and invoices |
| 10 | Extensions confirmed, with their extra fields | Search and checkout |
| 11 | Staging API address, identifier and secret | Testing without real registrations |
| 12–15 | Tax names, refund process, staff briefing, upgrade plan | Invoices and operations |
| 16–19 | Transfer and renewal prices, privacy price, renewal invoice timing, transfer behaviour | Transfers, renewals, automatic payments |
| 20 | Hosting commands added, hosting group ID, log-in details process | Hosting plans |
| 21 | Website and e-mail migration offer | GoDaddy move |

Contact for questions: Domain Brothers support.

## Reference prices seen on the supplier's own public site (USD per year, first year, 2026-12-06)

Recorded only to compare against the first real price sync. They are not shown on our site: all prices on
our pages come from the WHMCS price list, never typed in.

.com 5.40, .info 14.51, .net 16.39, .org 15.03, .in 12.29, .co.in 10.38, .net.in 10.38, .org.in 10.38, .co 26.22
