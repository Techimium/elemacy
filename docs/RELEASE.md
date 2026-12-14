# Releasing Elemacy

## Release checklist

Do the steps in order, Free before Pro each time.

1. Free: review and merge pull request #13 (`release/make-1-0-release-ready` into `release/1.0.0`), with CI green on its head.
2. Pro: set `ELEMACY_FREE_REVISION` in `.github/workflows/ci.yml` to Free's merge commit and push it to pull request #8 (`release/make-1-0-release-ready` into `release/1.0.0`). Merge it once CI is green, including the PHP 7.4 + WordPress 6.8 `minimums` job.
3. Free: open a pull request from `release/1.0.0` into `main` and merge it once CI is green. `main` must hold the released source before the WordPress.org submission, because the readme links it. Close Free's old pull requests #10 and #4; the release branch holds their commits.
4. Pro: the same from `release/1.0.0` into `main`, with `ELEMACY_FREE_REVISION` set to Free's `main` commit. Close Pro's old pull request #3; the release branch holds its commits.
5. Replace the generated listing images in `wp-assets/` if the designed ones are ready. Do it before step 6: they are committed files.
6. Build both ZIP files from `main` and run sections 1 to 4 on them. Any ZIP built earlier is out of date.
7. Submit Free's ZIP at <https://wordpress.org/plugins/developers/add/> and wait for the approval email. If the reviewers ask for a change, make it in the repository, go back to step 6 and reply with the new ZIP. **Do not tag before approval**: pushing a tag publishes, and the WordPress.org SVN repository exists only after approval.
8. Add the repository secrets `WPORG_USERNAME`, `WPORG_PASSWORD` and `WPORG_SVN_URL` to Free (section 5). The deploy job stops without them.
9. Tag Free's `main` commit `v1.0.0` and push the tag. The deploy workflow runs CI on it again and publishes only if CI passes. If only the deploy job fails on the secrets or on SVN, fix that and run the workflow by hand on the tag, first with `dry_run`, then without. A fix inside the repository is not part of the tag.
10. Check the WordPress.org listing, install the listed plugin on a clean site and open one page of each builder.
11. Tag Pro's `main` commit `v1.0.0` and push the tag. Every Pro release is tagged, so that older releases can be searched before Free changes something they use (`docs/CONTRACTS.md` § Deprecation policy).
12. Ship the Pro archive from Pro's CI `package` artifact through Pro's updater.

Every step is a command. The gate is the same on a developer machine and in CI; a release that has not passed it is not a release.

Paths: `F` is `wp-content/plugins/elemacy`, `P` is `wp-content/plugins/elemacy-pro`. Commands run from the plugin root unless a path is shown.

## 1. The gate

Run at every phase boundary of a change and before packaging. `tests/run-all.sh` runs these checks on disposable sites it creates and removes; the commands below are the manual form.

Both plugins declare PHP 7.4 and WordPress 6.8. The authority for those floors is CI: `php -l` on PHP 7.4 over every PHP file, tests included (the `PHP 7.4 — lint, standards, unit tests` job in each repo's `ci.yml`), and Pro's `minimums` job, which activates both plugins on PHP 7.4 and WordPress 6.8 (with the pinned current Elementor) and runs the free-only integration profile. **The revision being released must have those jobs green.** No local PHP 7.4 is assumed; the architecture check's token scan is the fast local net and covers shipped PHP only, and cannot see every construct (constructor promotion, named arguments, union types, `mixed`).

```bash
# Fast harness (both plugins)
php tests/php/run.php

# Coding standards (both plugins). PHPCompatibility is 9.x, which predates
# PHP 8: it cannot flag PHP 8-only syntax, so it is not the PHP 7.4 guard.
vendor/bin/phpcs -q

# Architecture check: layering, Elementor boundary, no planning references,
# no persisted identifier renamed without a migration, every built-in dynamic
# tag prefixed `elemacy-`, and no PHP 8-only token in shipped PHP (F)
php tests/architecture/check.php

# Release-gate regressions: verify-package.py rejects stale, dirty and manifest-less
# archives (F); verify-endpoints.py rejects unreachable and wrong-shape answers (P)
python3 tests/release/verify-package-test.py        # F
python3 tests/release/verify-endpoints-test.py      # P

# Static popup runtime suites (needs Chromium; ELEMACY_CHROMIUM overrides Playwright's cache)
cd tests/e2e && node run-popups.mjs        # F
cd tests/e2e && node run-popups-pro.mjs    # P

# Real WordPress bootstrap with both plugins active (any WP-CLI-reachable site)
wp --path=/path/to/wordpress eval 'echo "ok";'
wp --path=/path/to/wordpress plugin list --fields=name,status
```

Then the real WordPress and Elementor suites in a disposable site (see `tests/integration/README.md` for every option):

```bash
python3 tests/integration/setup.py --private-mysql --wordpress-source /path/to/wordpress \
    --port 8897 --with-pro --acf-plugin /path/to/advanced-custom-fields
export ELEMACY_TEST_ENV=/tmp/elemacy-integration-<token>/environment.json   # printed by setup
php tests/integration/run.php --exclude-group requires-acf-pro              # drop the flag with ACF Pro
cd tests/e2e && node run-builders.mjs && node run-loop-pagination.mjs \
    && node run-current-query-pagination.mjs && node run-current-query-editor.mjs \
    && node run-loop-load-more.mjs && node run-loop-load-more-editor.mjs \
    && node run-popup-assets.mjs && node run-form-submissions.mjs \
    && node run-editor-template-styles.mjs
```

Tear the site down afterwards:

```bash
mysqladmin --no-defaults --socket=/tmp/elemacy-integration-<token>/mysql.sock --user=root shutdown
rm -rf /tmp/elemacy-integration-<token>
```

## 2. Admin builds

```bash
cd src-react && npm ci && npm run build      # F and P
cd src-react && npm run lint                 # F
node tests/js/run-loader.mjs                  # P (loader compatibility rules, from Pro's root)
node src-react/scripts/verify-contract-pin.mjs --free ../elemacy   # P, after `npm run build:contract` in Free's src-react
```

Pro's build also fails when `assets/admin/contract-requirements.json` does not list a component Pro imports, or asks for a contract above the declaration package it builds against.

Pro's `assets/admin/admin-bundle-report.json` must list zero React modules. With both bundles built and the disposable site provisioned with `--with-pro`, run the admin contract suite:

```bash
cd tests/e2e && node run-admin-contract.mjs   # F
```

## 3. Package

Commit first: an archive is only accepted when it was built from a clean tree at exactly the revision being released. The build needs Composer, PHP, npm, Git and WP-CLI: it generates `languages/<slug>.pot` from the staged files with `wp i18n make-pot`, so the template always matches the shipped strings, and it gives the shipped Composer autoloader its own class-name suffix (`<slug>_<composer.lock content-hash>`), so it never collides with a development install of the same lock loaded in the same process.

```bash
cd src-react && npm run build:zip                                            # F and P
python3 src-react/scripts/verify-package.py build/elemacy-<version>.zip --check-missing-tools
python3 src-react/scripts/verify-package.py build/elemacy-pro-<version>.zip --check-missing-tools   # from P
python3 src-react/scripts/verify-endpoints.py                                # from P
```

`verify-package.py` checks the archive against its manifest and checksum, that it was built from a clean tree at the revision being released (`--release-revision`, default `HEAD`; an older revision is rejected as stale), that `composer.json` ships beside `vendor/`, that no development, test or unshipped file is inside, that the plugin header `Version`, `ELEMACY_VERSION` and the readme `Stable tag` are identical, that the readme `Tested up to` matches the WordPress version the CI matrix ran, that the readme changelog has a `= <version> =` section, that the WordPress.org listing assets exist, that the shipped autoloader carries the package suffix, that the Free archive ships its `.pot` and never calls `load_plugin_textdomain()`, and that every shipped file carrying a third-party license header is listed in `docs/THIRD-PARTY.md`.

`verify-endpoints.py` probes the license server Pro's license SDK targets (`DEFAULT_SERVER` in `P/src/Core/License/Sdk/Product.php`) with a deliberately invalid key: the license check, status and deactivate endpoints must answer HTTP 400 with the JSON error envelope and reason `invalid_key`, and the update-information endpoint must answer HTTP 200 with a version. A Pro artifact is not accepted while it fails.

## 4. WordPress.org readiness

Install the exact archive into a clean disposable site and run the official Plugin Check:

```bash
python3 tests/integration/setup.py --private-mysql --wordpress-source /path/to/wordpress \
    --free-zip build/elemacy-<version>.zip
export ELEMACY_TEST_ENV=/tmp/elemacy-integration-<token>/environment.json
php tests/integration/run.php --exclude-group requires-acf-pro
curl --fail --silent --show-error --location https://downloads.wordpress.org/plugin/plugin-check.latest-stable.zip -o /tmp/plugin-check.zip
wp --path=/tmp/elemacy-integration-<token>/wordpress plugin install /tmp/plugin-check.zip --activate   # the site blocks outbound HTTP
wp --path=/tmp/elemacy-integration-<token>/wordpress plugin check elemacy --format=table
```

Zero error-level findings is the bar. Warnings that are accepted with a reason are listed in section 7 below; anything else is fixed before release.

From the first release after 1.0.0 on, the readme changelog names every user-visible change: limits, fail-closed behaviour, and any step an operator must take after upgrading. The 1.0.0 entry is a plain feature list: no earlier version exists to upgrade from.

## 5. Deploy

`.github/workflows/deploy-wordpress-plugin.yml` builds and verifies the archive on a tag, extracts it, and copies the extracted plugin (never the development tree) to the WordPress.org SVN trunk, with `wp-assets/` published as the listing assets. Pro is distributed through its own updater, not WordPress.org.

Only stable `vX.Y.Z` tags can deploy. The workflow runs the complete reusable CI workflow for that revision, then downloads and re-verifies the exact ZIP that passed its installation, integration and Plugin Check jobs. The Git tag, plugin header, runtime constant, readme stable tag and archive version must agree. The archive is checked against the production file allowlist; listing images, development sources, tests, docs and source maps are excluded.

Set repository secrets `WPORG_USERNAME` and `WPORG_PASSWORD` to the WordPress.org SVN credentials, and `WPORG_SVN_URL` to the repository root URL (for example, `https://plugins.svn.wordpress.org/elemacy`, without `/trunk`, `/tags` or `/assets`). Releases are serialized and committed atomically to `trunk`, a new `tags/X.Y.Z`, and the top-level SVN `assets` directory. Existing releases and version downgrades are rejected. Manual runs must select a version tag and default to a dry run with no SVN commit; uncheck `dry_run` to publish. Tag pushes publish automatically after all checks pass.

## 6. Operator notes for 1.0.0

- The inline notice shown in place of a loop that visitors cannot see appears only for users who can edit the page. Full-page caches serve guests, so the notice never reaches a cached page.
- A Loop Item template that is not published renders nothing for visitors.
- AJAX-paginated loops show at most 100 items per page; "0" or "unlimited" become 100.
- A popup or template whose saved rule, trigger or condition is unavailable (for example after deactivating an extension) is suspended rather than shown to everyone; its settings are kept for repair. The Theme Builder list marks such a template "Suspended" and names the condition.
- A Header, Footer, Single, Archive or Search template displays only where an inclusion condition matches; one with no condition is listed as "Not displayed". New templates start as Draft with their type's broadest condition (Entire Site, Singular, Post Type Archive, Search Results). A 404 template has no conditions and covers every not-found page.
- Deleting Free keeps its templates, popups and settings. Define `ELEMACY_REMOVE_ALL_DATA` as `true` in `wp-config.php` before deleting it to remove them.
- Deleting Pro keeps every popup's impression and conversion counts and its remaining options, and removes its license and temporary data. The same `ELEMACY_REMOVE_ALL_DATA` opt-in removes the counts too.
- With Elementor Pro's Theme Builder active, a location one of its templates applies to is left to Elementor Pro; Elemacy serves every other location. The Theme Builder screen says so.

## 7. Accepted Plugin Check warnings

Plugin Check run on the built archive (report kept beside the archive as `build/plugin-check.txt`): **0 errors, 104 warnings** at the last recorded run (2026-12-14), all in the groups below. Rerun it on the final archive and record the new count here. Every group is accepted with a reason; a new warning outside these groups is fixed before release.

| Check | Where | Why it is accepted |
| --- | --- | --- |
| `WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound` | every `do_action`/`apply_filters` through `Core\Hooks` constants | The sniff cannot read a class constant. Every constant's value starts with `elemacy/` (see `docs/CONTRACTS.md`). |
| `WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound` | `Elementor/Rendering/TemplateAssetsRegistrar.php`, `Loop/Items/PostLoopItem.php`, `Modules/DynamicTags/Tags/Base/PostContent.php`, `PostExcerpt.php`, `Widgets/NavMenu/MenuMarkup.php`, `Modules/ThemeBuilder/Documents/ChromeDocument.php` | The plugin applies hooks owned by others so their filters keep working: WordPress's `the_content`, `the_excerpt`, `the_title` and `nav_menu_*`, Elementor's `elementor/post/render` and `elementor/documents/register_controls`. It defines no hook of its own without the `elemacy/` prefix. |
| `WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound` | `Loop/Items/WordPressPostScope.php` | It writes `$GLOBALS[$key]` only to restore WordPress's own `$post` / `$wp_query` from a snapshot it took itself; it introduces no global. |
| `WordPress.DB.DirectDatabaseQuery.*` | `uninstall.php`, `Core/Migrator.php`, `Core/Migrations/DatabaseLease.php`, `TemplateLibrary/ResolverCache.php`, `Modules/FormBuilder/Services/SubmissionRateLimiter.php` | Deliberate atomic operations that the options and meta APIs cannot express: compare-and-swap leases, bounded limiter buckets, generation-guarded cache writes and bounded uninstall batches. All prepared, all documented in `docs/STORAGE.md`. |
| `WordPress.DB.SlowDBQuery.slow_db_query_meta_query` | `TemplateLibrary/Services/BlockTemplateService.php`, `Modules/ThemeBuilder/Services/TemplateService.php`, `Modules/Popups/Services/PopupService.php`, `Modules/Popups/Support/PopupChoices.php` | Listings of the single library post type filtered by its type discriminator meta, paginated or capped (the popup picker at `PopupChoices::LIMIT`) and bounded by the library's size. Frontend lookups go through `ResolverCache`, not these queries. |
| `WordPress.DB.SlowDBQuery.slow_db_query_tax_query` | `Modules/ThemeBuilder/Services/ArchivePreviewQuery.php` | The editor preview of an Archive template must run the same query WordPress runs for a custom taxonomy archive, which is a single-term `tax_query`; categories and tags use `cat` / `tag_id` instead. It runs only in the editor preview, for the author, with the archive's normal page size. |
| `WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_*` | `Loop/Sources/Posts/PostsQuery.php`, `Loop/Sources/Terms/TermsQuery.php`, `Loop/Sources/Users/UsersQuery.php`, `Widgets/SiteLogo/SiteLogo.php`, `Widgets/NavMenu/Controls/DropdownStyleSection.php` | "Exclude the current post / term / user" is an authored loop option with a single-id exclusion, and the public loop page size is capped at 100. In the widgets the `exclude` key is an Elementor group control's list of sub-controls to hide, not a query. |
| `WordPress.DB.SlowDBQuery.slow_db_query_meta_value` | `Modules/LoopBuilder/DataSources/PostsDataSource.php` | A false positive: `meta_value` is the key of a sort choice in the Order By control, not a query argument. |
| `mismatched_plugin_name` | `readme.txt` | The listing title carries the product description ("Elemacy – Theme Builder, Popups, Forms & Loops for Elementor") while the plugin header stays "Elemacy" for the Plugins screen, as Elementor itself does; WordPress.org shows the readme title. Change both together if the listing name should match exactly. |

## 8. Post-review steps

The owner reviews and merges by hand, following the checklist at the top of this document. CI never merges or tags; pushing a `v*` tag in Free does publish.

### CI root cause: "critical error" when the built archives are installed

The package jobs install the built ZIP in a clean site, then run `tests/integration/run.php` from the checkout. That runner first loads the checkout's own `vendor/autoload.php` (for PHPUnit), then WordPress loads the installed plugin's `vendor/autoload.php`. Composer names the autoloader class `ComposerAutoloaderInit<composer.lock content-hash>` when it writes a fresh `vendor/`, and both the CI checkout and the archive's staged install were fresh installs of the same lock, so both declared `ComposerAutoloaderInit8b5ef7d6eaf081a1e7ee9dc8f5538800` from different files. PHP stopped with a class redeclaration, which WordPress reports as "There has been a critical error". Activation through WP-CLI passed because it never loads the checkout's autoloader, and a developer machine whose `vendor/` was first created with a random suffix never saw it. The build now gives the shipped autoloader the suffix `<slug>_<content-hash>`, and `verify-package.py` rejects an archive without it.

### Evidence: 2026-12-14

The 1.0 review fixes on `release/make-1-0-release-ready` (on top of Free `b76d356` and Pro `0a66819`). Local machine: PHP 8.5.4, WordPress 7.1.4, Elementor 4.3.5, a fresh disposable site per run.

| Check | Result |
| --- | --- |
| Fast harness | F 600/600, P 99/99 |
| PHPCS, architecture check, coverage checker | clean in both |
| Admin apps | F lint and both builds pass, P loader 29/29, contract pin passes |
| Release script regressions | `verify-package-test.py` 20/20, `verify-endpoints-test.py` 5/5 |
| Integration, free + Pro + ACF Pro 6.8.0.1 + the CI theme set | 902 tests, 0 failures, 11 skipped |
| Integration, free-only + free ACF | 784 tests, 0 failures, 53 skipped |
| Browser runners, free + Pro + ACF Pro | 17 of 17 pass; nav-menu parity skipped (needs Elementor Pro) |
| Popup engine in the browser | F 162, P 65, no failures |
| Browser journeys, free + Pro + ACF Pro | 71 of 73 in one run; the other 2 pass rerun on their own, see below |
| Package build and `verify-package.py` | pass: F 605 files, P 100 files |
| Plugin Check on the Free ZIP | 0 errors, 104 warnings (section 7) |
| Integration suite on the installed ZIPs, free + Pro + free ACF | 784 tests, 0 failures, 18 skipped |
| `verify-endpoints.py` against the license server | **fails**, see below |

`elemacy:journey:widget:carousel-dots` failed, and failed the same way on `b76d356` without these fixes: since `5f5f531` a carousel whose slides all fit shows no dots, and the journey seeded only two posts. It now seeds more posts than fit and passes. `elemacy-pro:journey:condition:entire_site_except_page` timed out once while typing in the Elementor editor and passed when rerun.

**The Pro archive is not accepted yet:** `licenses.techimium.com` answers 404 "Product not found" for `elemacy-pro`. Create the product there with its current version, then rerun `verify-endpoints.py` until it passes. Free is not affected.

Not run for this state: PHP 7.4 on this machine (CI covers it), the SVN deployment regression (no `svn` here), the Elementor Pro and Elementor 3.35.9 profiles, and free-only browser runners and journeys. CI's result is on the pull requests.

### Saved content on demo and test sites

1.0 changes these settings without a migration, because no release used the old ones.

Re-save the widget:
- Loop Carousel and Post Carousel dot styling (`pagination_*` became `dots_*`).
- The ACF Gallery field name (moved from `wp_gallery` to `gallery_field`).
- Every Loop Grid and Loop Carousel on Pro's ACF Repeater source, and their Loop Item preview path (all `acf_repeater_*`).

Check how it looks, because a widget that never changed the setting follows the new default:
- Lists from the Posts source now ignore sticky posts. Turn Ignore Sticky Posts off to show them first.
- Loop Grid shows 2 columns on tablet and 1 on mobile.
- A form's email replies to the field with the ID `email`.
- Form button alignment and Search size now apply as chosen, so a Search widget saved with a size other than Medium changes height.

Regenerate CSS once (Elementor > Tools) after updating such a site. Templates of the withdrawn Section type stay in the database but are no longer listed.

### Known limitations

They are listed in `docs/ELEMENTOR-COMPATIBILITY.md`. Plugin Check reported 20 errors on the Pro archive on 2026-11-28 (output escaping, `parse_url`, i18n comments, its own updater, no readme). Pro is not submitted to WordPress.org, so these do not block 1.0, but they are worth a pass.
