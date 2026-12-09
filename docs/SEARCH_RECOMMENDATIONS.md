# Search recommendations (how a name search suggests other names)

Built from public result pages for extension.com, finalfantasy.com and grabtickets.com.
No AI service and no outside API key are used.

## Where it lives

| Piece | File |
|---|---|
| Word groups, tokens, families, premium matching | `db-custom-blocks/db-domainreg-related-block.php` |
| Priced results (WHMCS price list present) | `db_dr_search()` and `db_dr_results_html()` in `db-domainreg-store-block.php` |
| Results without a price list (staging showcase) | `db_dr_search_empty_html()` and `db_dr_idea_names_registry()` in `db-domainreg-search-block.php` |
| Tests | `tests/domainreg/related-test.php` (in CI) |

## How a search turns into suggestions

1. The typed name is split into known words (`db_dr_tokens`): `grabtickets` becomes grab + tickets.
   A name that cannot be split fully is treated as one word.
2. `db_dr_idea_families()` builds candidates in families, each with a label and a per-family cap
   (`db_dr_family_caps()`) so no kind of idea fills the list:
   - `tld`: the same word on other extensions we sell (shown in the main list, skipped in suggestions)
   - `cat`: a category word added (neutral business words first; sports and gaming words lead only for
     names about games or sport; clothing words for shops and fashion)
   - `syn`: one word swapped for a close meaning (`lastfantasy`, `snatchtickets`, `grabseats`)
   - `ord`: words in another order, and initials (`fantasyfinal`, `ff`)
   - `pre`: get, go, my, try, the, join in front
   - `term`: close-meaning single words (`excellent` for `extraordinary`)
3. Names are checked for availability, in family order:
   - priced page: WHMCS `DomainWhois` (cached 2 minutes, parallel, at most 30 names)
   - staging showcase: name servers only (`db_dr_dns_looks_free`, cached 10 minutes, at most 30 names
     and about 2.5 seconds). Wording stays "looks available"; the team confirms before registering.
4. Premium names (`db_dr_premium_matches`) are shown only when they match: the word, a close meaning, or
   every word of a two-word search in any order. Nothing is shown when nothing matches.

## Adding vocabulary

Add a line to `db_dr_concept_groups()` (words with the same or a close meaning, lower case). A word
that appears in a group can also be split out of longer names. Add a check to the test file for the
case that motivated the change.

## Limits

- Meaning comes from the word groups, not a full thesaurus. Unknown words get prefixes and category
  words but no synonyms.
- DNS-only checks can call a registered name without name servers "free"; the priced page uses WHMCS.

## Review of 20 test names (7 Dec 2026, beta, version 3.150.167)

Method: each name searched on `/register-a-domain/?q=<name>`, one request every 1.5 seconds; rows read from the page (A = looks available, T = taken). Raw output was checked row by row.

| Name (type) | Rows | What the list showed | Verdict | Fix |
|---|---|---|---|---|
| coffee (one word) | 9 | 6 extensions taken, then coffeestudio, coffee-team, coffee-official | Sensible | none |
| zorvia (brandable) | 13 | tld set, then pro, hq, services, usa, go/my/join | Sensible | none |
| 24seven (digits) | 13 | tld set, online, hq, hub, team, get/try/join | Sensible | none |
| best-pizza (hyphen) | 13 | `best-pizzaonline.com`, `getbest-pizza.com` | Wrong: glued onto a hyphen | No glued prefix or suffix on hyphenated names |
| thebestpizzaplace... (30 letters) | 13 | 40 to 45 letter names such as `getthebestpizzaplaceinnewyorkcity.com` | Unusable | No prefix or suffix on names over 20 letters |
| nikestore (trademark) | 13 | `getnikestore`, `nikestorepro`, `mynikestore` | Wrong: invents names around a famous mark | Brand guard: only the same name on other extensions |
| google (taken, famous) | 7 | `google-official.com` | Wrong, same reason | Brand guard |
| gogle (typo of a brand) | 13 | `getgogle`, `gogleonline` | Wrong, same reason | Brand guard (one typo away) |
| amazom (typo of a brand) | 13 | `amazompro`, `myamazom` | Wrong, same reason | Brand guard (one typo away) |
| cars, crypto, taxi, petfood (premium words) | 6 to 7 | every extension taken, one or no variation | Thin but honest | Premium matches and the "ask us to acquire" card carry these; no change |
| bluebird (two words) | 11 | `cobaltbird.com` for a close meaning, plus pro, web, hub, team | Sensible | none |
| fitnessclub | 14 | `wellnessclub.com` for a close meaning, plus category words | Sensible | none |
| loans, lawfirm | 10 to 11 | `loansstudio`, `lawfirmstudio` | Odd suffix for a serious service | Noted: suffix list is neutral on purpose; revisit with real click data |
| web3tools | 13 | tld set plus online, pro, hq, group, get/go/my | Sensible | none |
| jaymehta (person) | 13 | tld set plus online, pro, hq, group, get/go/my | Sensible | none |
| a1plumbing | 13 | tld set plus online, pro, hq, group, get/go/my | Sensible | none |

Code: `db_dr_protected_brand()` and the hyphen and length rules in `db_dr_idea_families()`; tests in `tests/domainreg/related-test.php` (85 checks). A list of 60 well-known marks is in the function; add a name there to protect it.

## Second pass: 30 more names (9 Dec 2026, beta, version 3.153.14)

Method: each name run through `db_dr_idea_families()` on beta with the six sold extensions, all ideas read (no availability check, so this tests the rules, not the registry). Names: pizzahouse, bluesky, luxurycars, torontoplumber, casinoking, viagra24, pornhub, pay-pal, amazonstore, teslaparts, ai, xyz, coffee2go, mycoffeeshop, bestdentist, nycrealty, cryptowallet, greenenergy, fitnesscoach, babyclothes, vapestore, loanshark, lawfirm, hotelbooking, cheapflights, petfood, tiktokads, iphonecase, jaymehta, kidsdoctor.

| Finding | Names | Fix (3.153.15) |
|---|---|---|
| Invented variations around adult and drug marks (`pornhubstudio.com`, `viagra24pro.com`) | pornhub, viagra24 | Added pornhub, xvideos, xhamster, onlyfans, brazzers, playboy, viagra, cialis to the protected marks: only the same name on other extensions |
| Suffix repeats a word already in the name (`vapestorestore.com`, `mycoffeeshopshop.com`, `babyclothesclothing.com`) | vapestore, mycoffeeshop, babyclothes | `db_dr_drop_repeated_cats()`: drops a category word the name contains, or any word of its family (shop/store, clothing/apparel/wear, games/gaming, sports/athletics) |
| Synonym swap repeats a word (`skysky.com`, `blueblue.com`) | bluesky | A swap is skipped when it equals another word of the name |
| Brand guard already correct | pay-pal, amazonstore, teslaparts, tiktokads | none |
| Sensible lists | pizzahouse, bestdentist, greenenergy, lawfirm, petfood, kidsdoctor, coffee2go, ai | none |

Known limits, not changed: meaning can drift on synonym swaps (`fitnesscoach` gives `medicalcoach.com`; `lawfirm` gives `justicefirm.com`); two-letter initials such as `ph.com` use up checking slots but are dropped when the availability check finds them taken; names the word list cannot split (luxurycars, torontoplumber) get category suffixes only, no synonyms.
