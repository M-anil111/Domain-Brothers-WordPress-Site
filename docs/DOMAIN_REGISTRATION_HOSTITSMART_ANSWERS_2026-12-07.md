# Host IT Smart answers of 7 Dec 2026 and what they change

Source: e-mail thread "Domain Registration Integration Documentation For Mindshare", last message 7 Dec 2026 14:23 UTC. Our reply went the same day (reply-all on that message).

## Answers received

| # | Topic | Answer | Effect on our side |
|---|---|---|---|
| 1 | API user | Created for Domain Brothers | Waiting for staging identifier and secret (they come after the ResellerClub prerequisite) |
| 2 | IP allow-list | Our IPs added | none |
| 3 | Client group | "Domain Brothers" created, **ID not sent** | Asked for the ID |
| 4 | Owner user | ID **29094** | Enter in Tools > Domain registration (owner user ID) when the live keys arrive |
| 5 | Payment method | `mailin` already used; they can add a second Mail In gateway | Asked for the system name of the new one |
| 6 | Notices | Can send to whmcs-notices@domainbrothers.com | We must create that mailbox first (owner task) |
| 7 | Staging | Separate staging WHMCS exists; needs ResellerClub test details | Blocked on the prerequisite below |
| 8 | USD | Currency ID **10** | Enter as currency ID |
| 9 | Prices | They will send confirmed extensions and USD prices; .ca supported | Waiting; the site must show exactly these |
| 10 | Privacy | **$4.49**, period not stated | Asked: per domain per year? Not shown in the cart until confirmed (task 97) |
| 11 | Renewal invoices | Created **15 days** before due date | Checked: our first unpaid-invoice reminder is 14 days before due and card auto-pay is 3 days after the notice (or the due date), so both fall inside their 15-day window; no change |
| 12 | Transfers | Payment does **not** start a transfer; they accept the order by hand, then status is Pending Transfer, then Active | Asked how fast and how we are told; the customer sees "submitted" until status changes |
| 13 | Hosting | Spreadsheet to follow; server is provisioned after they accept the order | Waiting |
| 14 | Migration | Only with a billing cycle longer than one year; $20 to $25 per account | Reflect in the migration request copy once confirmed |
| 15 | White label | WHMCS e-mails do not go to our customers | none |
| 16 | ResellerClub | A separate reseller account for Domain Brothers must be created first | Asked who creates it |
| 17 | Name servers | Cloudflare DNS; we can set up ns1/ns2.domainbrothers.com with custom nameservers and glue records | Owner task |
| 18 | Control panel URL | Cannot be branded; their servers show their brand | **White-label gap**: hosting customers who open the control panel will see the supplier's name. Decide before hosting goes on sale |
| 19 | Support | Handled by us | none |
| 20 | Refunds | 30 to 45 days money-back on eligible server products only; all else non-refundable | Matches our registration rule; hosting refund wording needs owner decision D1 to D5 |
| 21 | Tax | None applied on the owner account | We charge tax to customers where required |
| 22 | WHMCS | 8.4, out of support | Security note: keep the API role limited and IP-restricted |

## Their questions to us

1. **Payment.** We answered with the technical facts (one order, one invoice, one `AddInvoicePayment` per order with the Stripe payment reference as transaction ID). **How we settle with them (prepaid credit, per-order, or a combined invoice every 15 or 30 days) is a commercial decision for the owner.**
2. **Pricing.** Our site must match their reseller prices. Agreed.
3. **Hosting location.** They only have India-located servers and hosting. The site said "US data centre" on the dedicated server pages and in one Help Center answer. **Removed in 3.151.6** (nothing about server location is stated now). Owner decision: is India-only acceptable for US and Canadian customers?

## Open owner items

- Create the mailbox whmcs-notices@domainbrothers.com (task 86).
- Decide settlement with Host IT Smart (above).
- Decide on hosting location and on the unbranded control panel (point 18).
- Open or request the ResellerClub account, whichever they answer.
- Set branded name servers in Cloudflare once the glue records exist.

## Update 8 Dec 2026

- The notices mailbox `whmcs-notices@domainbrothers.com` is live (alias set up by the site's e-mail host; DNS configured). Confirmed to the supplier on the same day.
- Hosting and e-mail services are dropped. No longer needed from the supplier: hosting product groups and price list, GetProducts and GetClientsProducts access, hosting location, control-panel branding, website and e-mail migration, India-only hosting questions.
- Still open with the supplier: USD registration, renewal and transfer prices, WHOIS privacy price and period, API identifier and secret, test system.
