# Site content and SEO: premium domains, new domains and hosting

> **Scope change, 8 Dec 2026:** Domain Brothers no longer sells web hosting, VPS, dedicated servers, website builder or e-mail services. Everything below about hosting plans, hosting in the cart, My hosting, control panels, site and e-mail migration and hosting product groups is historical and was removed from the plugin in 3.153.0 and 3.153.1. Only domain registration, renewal, transfer, DNS and WHOIS privacy remain with the supplier.


Written 2026-12-05. Domain Brothers is moving from a premium domain marketplace to three things:
premium domains (live), new domain registrations (built, off until Host IT Smart's keys are in)
and web hosting (built, off until Host IT Smart adds the hosting API access). Structure follows
the large registrars (GoDaddy's home page, read 2026-12-05: Domains, Websites, Hosting, Email,
Marketing; title "Get a Domain & Launch Your Website").

## 1. Search data (SE Ranking, US, December 2026)

| Keyword | Searches/month | Difficulty | What it means for us |
|---|---|---|---|
| domain registration | 135,000 | 98 | Out of reach for years; registrars own it. Use in copy, do not target |
| website hosting / web hosting | 90,500 / 60,500 | 96 / 97 | Same |
| domain name search | 40,500 | 98 | Same |
| domain name registration | 33,100 | 99 | Same |
| buy domain name | 10,800 | 99 | Same |
| domain names | 6,600 | 83 | Long term |
| cheap web hosting | 5,400 | 78 | Not our position (we do not compete on lowest price) |
| transfer domain from godaddy | 2,900 | 75 | **Target**: transfer page with a GoDaddy walk-through |
| domain and hosting | 2,900 | 78 | Hosting page, secondary |
| domain renewal | 2,400 | 81 | Renewals section and FAQ |
| domain broker | 1,000 | 79 | Already targeted by the brokerage page |
| register a domain | 810 | 65 | **Target**: /register-a-domain/ |
| cheap domain names | 810 | 48 | Supporting copy only (prices are shown, not "cheap" claims) |
| buy premium domain | 590 | 13 | **Target**: home page and All domains (we can win this) |
| premium domain names for sale | 390 | 28 | **Target**: home page (current focus keyword) |
| premium domains | 330 | 29 | **Target**: home page and the premium explainer |
| domain transfer | 240 | 46 | Transfer page |

**Strategy:** premium domains stay the home page's lead keyword, because that is where a site
of our size can rank and where our margin is. New domains and hosting are presented as part of
one place to get a name and get online, each with its own page aimed at the long-tail terms
above.

## 2. Built into the plugin (switches with each product)

| Area | Premium only (now) | + registrations on | + hosting on |
|---|---|---|---|
| Home title | Unchanged ("Premium Domain Names for Sale: Best Picks, Payment Plans") | "Domain Names and Premium Domains for Sale" | "Domain Names, Premium Domains and Web Hosting" |
| Home sections | Unchanged | Search band with real prices, extension cards, why us, premium, steps, FAQ | Same |
| Header and phone menu | Unchanged | Domains panel gains "New domains": Register a domain, My domains | New "Hosting" panel after Domains |
| llms.txt | Unchanged | New section and summary naming registrations | Adds hosting |
| FAQ page | Unchanged | New topic "New domains and renewals" | "New domains, renewals and hosting" |
| In-text links | Unchanged | "register a domain", "domain registration", "new domain names" link to /register-a-domain/ | (hosting is not linked in text: it has its own page) |
| /register-a-domain/ | Private | Indexable: title "Register a Domain Name: Search New and Premium Domains", Service schema with the real price range, FAQ schema | Same |
| /web-hosting/ | Not created | Not created | Indexable page with plans, offer schema and FAQ schema |

Cart, checkout, payment, confirmation, account and search-result views are always noindex.

## 3. Page text in WordPress: drafts for approval

These pages are written in WordPress, not the plugin. Nothing is changed until you approve,
and each change goes live only when the product it mentions is on.

### About (`/about-us/`)
Replace the opening paragraph with:
> Domain Brothers helps you get the right name and get online. We sell premium domain names,
> with payment plans over 3 to 12 months, and register new domains at clear prices. When the
> name you want is already owned, our brokers contact the owner for you.

Add once hosting is on: "...and host your website and e-mail, all from one account."

### Services hub (`/our-services/`)
Add a first row of two cards above the broker services:
- **Register a new domain**: "Search once to see the names you can register today, with
  first-year and renewal prices." Link: Register a domain.
- **Web hosting** (when on): "Hosting for your website and e-mail, ordered with your domain in
  one checkout." Link: See hosting plans.

### Domain management (`/domain-management-services/`)
Add a paragraph: "Names you register with us are managed from My domains: name servers,
contact details, transfer lock, transfer codes and renewals. Turn on automatic renewal
payments and we e-mail you before every charge." Link: My domains.

### Domain transfer (`/domain-transfer/`)
Becomes the "Transfer to Domain Brothers" page (task 83), targeting "transfer domain from
godaddy": GoDaddy walk-through, bulk paste of names and codes, checks, tracker.

### Payment terms (`/payment-terms/`)
Add a short section: "New domain registrations and hosting are paid in full by card, Apple Pay
or Google Pay. Renewals are invoiced before the due date; automatic renewal payments are
optional." Requires the legal review (task 87).

### Terms of use and refund policy
Registration, renewal, automatic payment and refund sections (task 95), after legal review.

## 4. Later

- Blog guides for the long-tail terms: "how to transfer a domain from GoDaddy", "domain renewal:
  what happens and what it costs", "premium vs new domain: which to buy".
- Organization schema `description` naming all three products once both are live.
- A transfer page in the sitemap and menu once task 83 is built.
