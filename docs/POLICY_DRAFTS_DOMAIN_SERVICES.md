# Policy drafts: new domains, renewals, automatic payments, transfers and hosting

> **Scope change, 8 Dec 2026:** Domain Brothers no longer sells web hosting, VPS, dedicated servers, website builder or e-mail services. Everything below about hosting plans, hosting in the cart, My hosting, control panels, site and e-mail migration and hosting product groups is historical and was removed from the plugin in 3.153.0 and 3.153.1. Only domain registration, renewal, transfer, DNS and WHOIS privacy remain with the supplier.


Status: **draft for legal review (task 87). Not published.** These sections must not be copied
into `content-policies/src/` until the owner and a lawyer approve them: the plugin republishes
the policy pages from those files automatically.

Written 2026-12-05 to match what the plugin does today (`db-domainreg-*.php`). Where the
wording depends on a business decision, the choices are marked **DECISION** with the options.

## Decisions needed first

| # | Question | Options | What the code does now |
|---|---|---|---|
| D1 | **DECIDED 2026-12-06: (a) final, no refunds.** Can a new registration be cancelled for a refund shortly after purchase? | (a) Final, like premium sales. (b) Refund on request within 5 days, the registry "add grace period", for extensions where Host IT Smart confirms the registry credits us | Nothing automatic; any refund is manual in WHMCS and Stripe |
| D2 | **DECIDED 2026-12-06: (a) final, no refunds.** Renewals and transfers refundable? | (a) Final. (b) Refund within 5 days if the renewal or transfer was charged automatically and the customer did not want it | Final |
| D3 | Hosting refund window | (a) Final. (b) A money-back period (for example 30 days) for the first payment of a new plan, if Host IT Smart offers the same to us | Final |
| D4 | How far ahead do we e-mail before an automatic renewal charge? | The code sends the pre-charge e-mail when WHMCS issues the renewal invoice and charges at the scheduled time (`db_dr_autopay_charge_time`) | Confirm the number of days with Host IT Smart (renewal invoice timing, steps item 9) |
| D5 | Legal name, address and tax registration on invoices | Owner task 86 | Placeholder in WHMCS |

Questions for the lawyer: Ontario consumer protection rules on automatic renewals and on
cancellation of online contracts for consumers; whether the "all sales are final" rule can
apply to registrations sold to consumers; CIRA requirements for .ca registrants; ICANN
registrant benefits and responsibilities (linked at checkout).

## Terms of use: new sections

Proposed as new sections after "14. Domain acquisition service" (the rest renumber).

### 15. Registering new domain names
When you register a domain name through Domain Brothers, the name is registered with an
accredited registrar through our technology partner, and you are its registrant. You agree to
the registrar's registration agreement and to the rules of the registry for the extension,
which may change. You must give accurate contact details and keep them up to date; a registry
or registrar may suspend a name whose details are false or out of date. Some extensions have
extra conditions, for example .ca names are for Canadians and Canadian organisations and
require acceptance of the CIRA registrant agreement.

A registration starts when your payment is recorded and the registry confirms it, usually
within minutes. If a name is taken by someone else before the registration completes, we
return the payment for that name. Registration gives you the right to use the name for the
term you paid for; it does not give you any trademark or other rights in it.

### 16. Renewals
A domain name stays registered only for the term paid. Before a name expires we e-mail the
registrant contact on your account with the renewal price. Renewal prices are shown in your
cart and in My domains and can differ from the first-year price. If a name is not renewed
before it expires, it may stop working and may later be deleted by the registry, and
restoring it, where the registry allows, can cost more than a renewal.

### 17. Automatic renewal payments
Automatic renewal payments are off unless you turn them on. When they are on, we save your
card with our payment processor, Stripe, and charge it for renewals of your domains (and
hosting plans) at the renewal price on the invoice. We e-mail you before each charge with
the names, the amount and the date (**DECISION D4**: number of days). If a charge fails we
e-mail you and the invoice stays open so you can pay it yourself. You can turn automatic
payments off at any time in My domains; a charge already made is not reversed by turning it
off (see the Refund Policy).

### 18. Transfers to Domain Brothers
You may transfer a domain name you control from another registrar to us. You confirm that
you are the registrant or are authorised by the registrant. A transfer needs the
authorisation code from your current registrar; we pass the code to the registry and do not
keep it. Registries do not allow a transfer within 60 days of a registration or a previous
transfer, or while the name is locked. A transfer usually takes 5 to 7 days and adds one year
to the current expiry date. If a transfer is refused or does not complete (for example a
wrong code, a lock, or the current registrar refuses it), we tell you, and the payment for
that name is returned or kept as a credit for a new attempt (**DECISION**: return to card,
or credit).

### 19. Hosting
Hosting plans are provided through our technology partner. The plan's features and limits
are shown on the plan before you order. You are responsible for the content you host and
must follow our Acceptable Use Policy. Plans renew for the same billing period at the price
shown unless you cancel before the renewal date. We may suspend a plan that is not paid, or
that is used against the Acceptable Use Policy or the law.

### 20. Domain names you manage with us
From My domains you can change name servers, contact details, the transfer lock and get the
authorisation code to move a name elsewhere. Changing the registrant's name, organisation or
e-mail can start a 60-day transfer lock at the registry; we warn you before such a change.
We may refuse or delay an action that a registry, registrar or court requires us to refuse,
or that we reasonably believe is fraudulent.

## Refund policy: new section

Proposed as a new section after "What this covers".

### New domains, renewals, transfers and hosting
The rule above applies to premium domain sales. For other services:

- **New registrations:** final once the registration completes. No refunds (owner decision D1, 2026-12-06).
- **Renewals and transfers:** final once processed. No refunds, including automatic renewals (owner decision D2, 2026-12-06). Automatic renewal can be turned off in My domains before the charge.
- **Hosting:** (**DECISION D3**) final, or a money-back period for the first payment of a
  new plan.
- **Names we cannot deliver:** if a registration or transfer cannot be completed, the payment
  for that name is returned to the card it came from, as for any order we cannot deliver.

## Payment terms: new section (page edited in WordPress)

### Domain registrations, transfers and hosting
New domain registrations, transfers and hosting are paid in full by card, Apple Pay or
Google Pay, in US dollars, through Stripe. Taxes, if any, are added on the invoice before you
pay. Renewals are invoiced before the due date; automatic renewal payments are optional and
can be turned off in My domains. Payment plans apply to premium domains only.

## Privacy policy: additions

- Registrant contact details are shared with the registrar, the registry and our technology
  partner to register and manage names, as registries require; public WHOIS shows them only
  where the extension does not offer privacy.
- For transfers, we look up the name's public registry (RDAP) record to check whether it can
  be transferred; we keep only the lock status and dates, for 10 minutes.
- Authorisation codes typed at checkout are sent to our technology partner and are not stored
  by Domain Brothers.
