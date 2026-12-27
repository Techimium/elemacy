# Conditions and template precedence

Display conditions, which template wins when several match, and the pickers and previews that work from them. Part of the map in `docs/ARCHITECTURE.md`.

**Conditions.** Flat include/exclude matching that mirrors Elementor: includes OR together, any matching exclude vetoes, an exclude-only set means everywhere to `ConditionEvaluator` (which popups use as is). A theme template additionally needs an inclusion rule to display at all; see Template precedence below. A saved condition whose implementation is unavailable suspends the document instead of widening its targeting; `FeatureAvailability` distinguishes "unknown identifier", "extension inactive" and "no client handler" from a predicate that merely evaluated false.

## Template precedence

When several templates of one type match a request, the most specific match wins — not the newest. Each condition declares how narrowly it targets, through `ConditionInterface::get_specificity(ConditionRuleDTO $rule)`, as one of four ordered `Specificity` levels:

| Level | Targets | Examples |
| --- | --- | --- |
| `SITE` | everything | Entire Site |
| `SECTION` | a whole family of requests | Post Type Archive or Singular with no post type |
| `TYPE` | one kind of request | Singular/Archive with a post type; Blog; 404; Search Results; an archive condition with no specific value |
| `OBJECT` | one identified object, or one narrowed kind of request | Specific Post; Child Of; Front Page; an archive condition carrying a term, author or date; Search Results: Post Type with a post type |

The level is taken from the *rule*, not just the condition class, because a condition's reach usually depends on its stored value: a taxonomy archive condition with no term targets a whole taxonomy, the same condition with a term targets one archive.

`ConditionEvaluator::match()` returns the highest level among the inclusions that actually matched, or null when the set does not match at all. A matching exclusion vetoes outright and never contributes a level, so a site-wide template carrying a narrow exclusion never outranks a genuinely narrow one. `TemplateResolver::resolve()` therefore evaluates every candidate of the type rather than stopping at the first match, and keeps the highest-scoring one; candidates stay in the index's newest-first order, which is the tie-break inside one level.

Net ordering: **most specific, then newest, then highest id**, and that ordering is a public contract (`docs/CONTRACTS.md` § Theme template targeting). For a `conditions` type, a template with no inclusion rule — no rules, or only exclusions — is skipped before scoring: it names nowhere to display, so clearing a template's rules never turns it global. `TemplateDisplaySummary` reads the same index and registry to tell the admin list where each template displays: its inclusion rules, "not displayed", "suspended" (naming the unavailable condition), or "overridden by" a newer published template of the type with an identical inclusion rule.

A condition that does not override `get_specificity()` — an extension's included — reports `SITE`, so it still registers and still matches and simply never outranks a condition that does declare a level. The resolver never enumerates condition identifiers, so an extension participates in ordering by declaring its level and nothing else.

Collect-all resolution (`resolve_group()`, used by popups) is unaffected: every matching item is still returned, unordered and unfiltered by specificity.

## "All" and WooCommerce

"All archives" (Post Type Archive with no post type) and "All" under Singular leave WooCommerce's own pages alone, because a theme template drawn over them loses prices, Add to cart and the store's forms. "All archives" skips the products archive (the shop) and the archives of taxonomies registered only for products; Singular "All" skips products and the cart, checkout and account pages that `wc_get_page_id()` names. A template that targets Products, or Pages with that page, still matches them. Without WooCommerce nothing is skipped. A new Single template starts with Singular: Posts, so one built with its defaults changes only blog posts.

## Search Results conditions

A Search template (`search` template type) is offered two conditions, both of condition type `search`, which `BaseCondition` maps to the `search` template type. `search/all` also applies to Header and Footer templates (and to popups, as every condition does), so no Single, Archive or 404 template lists either. Free ships the working "Search Results" (`search/all`: any search, level `TYPE`) and a locked placeholder "Search Results: Post Type" (`search/post_type`); Pro registers the real `search/post_type` under the same identifier, as with every other placeholder.

"Search Results" is the broadest a Search template can be and is what a new one starts with; one with no conditions matches no search. It is the only search results condition: Pro's former `general/search_results` duplicate was removed before release, as was its `archive/all` (Post Type Archive with no post type targets every archive, the blog page included, except WooCommerce's: the `product` archive (the shop) and archives of taxonomies registered only for `product` stay with WooCommerce's own templates unless a template targets Products). The picker names that choice "All archives (blog, categories, tags, dates, authors)" and offers only post types with an archive of their own (a post type archive or a public taxonomy), Posts always. `get_sub_values()` sends the label as the value `''` and the other public types (Pages) marked `hidden`, so a rule saved for Pages keeps its value, label and behaviour but is not offered again. The post type is the one the search *actually runs with*, read with `get_query_var('post_type')`, never the raw URL: WordPress drops a requested `post_type` it does not publicly query (`page`) and searches everything, and a search over several types or over `any` is not a search of one type, so only the global condition matches those.

A plain `?s=term` search carries no post type for the same reason. A rule with a post type outranks the global one (`OBJECT` over `TYPE`); only the order of levels matters.

A rule with a blank condition type is an unknown identifier, so the template holding it is suspended, never matched on every request. Saving refuses a newly supplied blank rule, or one without the value its condition requires (`BaseCondition::requires_value()`, true for Specific Post / Page), through `ConditionRepository::assert_new_rules_are_complete()`, called from `TemplateService` and `PopupService`. A blank or valueless rule already stored on the item is accepted back unchanged so an unrelated edit neither fails nor rewrites it; an author clears it to repair the template. The template form drops rules a newly selected type does not offer and refuses an empty row.

## Picker resolvers

The `elemacy_query` control searches live as the person types, for posts, terms or users, and the one `QueryService` behind its AJAX endpoints knows none of them. Each kind is a `QueryResolverInterface` (`key()`, `capability()`, `search()`, `titles()`) in `Elementor\Controls\Query\Resolvers`: `PostResolver`, `TermResolver`, `UserResolver`. The control's `autocomplete.object` names the resolver, `QueryResolverRegistry` looks it up, and `QueryService::can_query()` applies that resolver's own capability before it answers.

The registry loads on its first lookup, so a request that never runs a picker search builds no resolver and fires no action, and it rejects a second resolver for a key rather than letting the last one win. To add a picker type, write one resolver and add it to `src/Elementor/Config/query_resolvers.php`; add-ons register theirs on `Hooks::QUERY_RESOLVERS_REGISTER_ACTION`. A resolver treats `query` (sent by the client) as a request to narrow, never as a grant: posts and terms intersect it with public post types and taxonomies, and `UserResolver` returns display names only and searches display names only, authors by default and every user only when `who` is `all` (the Users loop preview).

## Rationale

**Feature availability is not truth.** A condition can be available and still evaluate false for this request. Only an unavailable required feature suspends a document, and its stored configuration is preserved for repair rather than dropped.
