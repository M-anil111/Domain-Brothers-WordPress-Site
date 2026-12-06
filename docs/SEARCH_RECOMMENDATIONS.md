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
