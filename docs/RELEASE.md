# Releasing Elemacy

## Release checklist

1. Review `release/1.0.0` in both repositories, Free first. It is the only branch to merge.
2. Confirm CI is green on its head in both repositories (Free's CI runs on `release/**` pushes and on pull requests).
3. Merge Free's `release/1.0.0` into `main` and push. `main` must hold the released source before WordPress.org submission: the readme links it.
4. In Pro, set `ELEMACY_FREE_REVISION` in `.github/workflows/ci.yml` to Free's merge commit, push, and wait for green CI, including the PHP 7.4 + WordPress 6.8 `minimums` job.
5. Merge Pro's `release/1.0.0` into `main`.
6. Replace the generated listing images in `wp-assets/` if the designed ones are ready.
7. Tag Free's merge commit `v1.0.0` and push the tag. The deploy workflow re-runs CI on it and publishes only if CI passes.
8. Check the WordPress.org listing, install the listed plugin on a clean site and open one page of each builder.
9. Tag Pro's merge commit `v1.0.0` and push the tag. Every Pro release is tagged, so that older releases can be searched before Free changes something they use (`docs/CONTRACTS.md` § Deprecation policy).
10. Ship the Pro archive from Pro's CI `package` artifact through Pro's updater.
11. Archive the OpenSpec change (`/opsx:archive make-1-0-release-ready`).

Every step is a command. The gate is the same on a developer machine and in CI; a release that has not passed it is not a release.

Paths: `F` is `wp-content/plugins/elemacy`, `P` is `wp-content/plugins/elemacy-pro`. Commands run from the plugin root unless a path is shown.

## 1. The gate

Run at every phase boundary of a change and before packaging.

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

Plugin Check run on the built archive (report kept beside the archive as `build/plugin-check.txt`): **0 errors, 101 warnings** at the last recorded run (2026-11-28, Plugin Check 2.2.0), all in the groups below; the `load_plugin_textdomain` warning among them is gone, since Free no longer calls it (WordPress loads WordPress.org translations just in time). Rerun it on the final archive and record the new count here. Every group is accepted with a reason; a new warning outside these groups is fixed before release.

| Check | Where | Why it is accepted |
| --- | --- | --- |
| `WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound` | every `do_action`/`apply_filters` through `Core\Hooks` constants | The sniff cannot read a class constant. Every constant's value starts with `elemacy/` (see `docs/CONTRACTS.md`). |
| `WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound` | `Elementor/Rendering/TemplateAssetsRegistrar.php`, `Loop/Items/PostLoopItem.php`, `Modules/DynamicTags/Tags/Base/PostContent.php`, `PostExcerpt.php`, `Widgets/NavMenu/MenuMarkup.php`, `Modules/ThemeBuilder/Documents/ChromeDocument.php` | The plugin applies hooks owned by others so their filters keep working: WordPress's `the_content`, `the_excerpt`, `the_title` and `nav_menu_*`, Elementor's `elementor/post/render` and `elementor/documents/register_controls`. It defines no hook of its own without the `elemacy/` prefix. |
| `WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound` | `Loop/Items/WordPressPostScope.php` | It writes `$GLOBALS[$key]` only to restore WordPress's own `$post` / `$wp_query` from a snapshot it took itself; it introduces no global. |
| `WordPress.DB.DirectDatabaseQuery.*` | `uninstall.php`, `Core/Migrator.php`, `Core/Migrations/DatabaseLease.php`, `TemplateLibrary/ResolverCache.php`, `Modules/FormBuilder/Services/SubmissionRateLimiter.php` | Deliberate atomic operations that the options and meta APIs cannot express: compare-and-swap leases, bounded limiter buckets, generation-guarded cache writes and bounded uninstall batches. All prepared, all documented in `docs/STORAGE.md`. |
| `WordPress.DB.SlowDBQuery.slow_db_query_meta_query` | `TemplateLibrary/Services/BlockTemplateService.php`, `Modules/ThemeBuilder/Services/TemplateService.php`, `Modules/Popups/Services/PopupService.php`, `Modules/Popups/Support/PopupChoices.php` | Listings of the single library post type filtered by its type discriminator meta, paginated or capped (the popup picker at `PopupChoices::LIMIT`) and bounded by the library's size. Frontend lookups go through `ResolverCache`, not these queries. |
| `WordPress.DB.SlowDBQuery.slow_db_query_tax_query` | `Modules/ThemeBuilder/Services/ArchivePreviewQuery.php` | The editor preview of an Archive template must run the same query WordPress runs for a custom taxonomy archive, which is a single-term `tax_query`; categories and tags use `cat` / `tag_id` instead. It runs only in the editor preview, for the author, with the archive's normal page size. |
| `WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_*` | `Loop/Sources/Posts/PostsQuery.php`, `Loop/Sources/Terms/TermsQuery.php`, `Loop/Sources/Users/UsersQuery.php`, `Widgets/SiteLogo/SiteLogo.php`, `Widgets/NavMenu/Controls/DropdownStyleSection.php` | "Exclude the current post / term / user" is an authored loop option with a single-id exclusion, and the public loop page size is capped at 100. In the widgets the `exclude` key is an Elementor group control's list of sub-controls to hide, not a query. |
| `mismatched_plugin_name` | `readme.txt` | The listing title carries the product description ("Elemacy – Theme Builder, Popups, Forms & Loops for Elementor") while the plugin header stays "Elemacy" for the Plugins screen, as Elementor itself does; WordPress.org shows the readme title. Change both together if the listing name should match exactly. |

## 8. Post-review steps

1.0.0 is handed off on the `release/1.0.0` branch of both repositories, pushed and **not merged**. It holds every earlier 1.0 branch, so it is the only branch to review and merge. The owner reviews it manually and then follows the checklist at the top of this document; nothing in CI merges, tags or deploys on its own.

### CI root cause: "critical error" when the built archives are installed

The package jobs install the built ZIP in a clean site, then run `tests/integration/run.php` from the checkout. That runner first loads the checkout's own `vendor/autoload.php` (for PHPUnit), then WordPress loads the installed plugin's `vendor/autoload.php`. Composer names the autoloader class `ComposerAutoloaderInit<composer.lock content-hash>` when it writes a fresh `vendor/`, and both the CI checkout and the archive's staged install were fresh installs of the same lock, so both declared `ComposerAutoloaderInit8b5ef7d6eaf081a1e7ee9dc8f5538800` from different files. PHP stopped with a class redeclaration, which WordPress reports as "There has been a critical error". Activation through WP-CLI passed because it never loads the checkout's autoloader, and a developer machine whose `vendor/` was first created with a random suffix never saw it. The build now gives the shipped autoloader the suffix `<slug>_<content-hash>`, and `verify-package.py` rejects an archive without it.

### Evidence for the branch head

Each profile ran on a fresh disposable site (`tests/integration/setup.py --private-mysql`, WordPress 7.1.3, Elementor 4.3.5), every job alone and memory-capped.

| Check | Result |
| --- | --- |
| Fast harness | F 494/494, P 88/88 |
| phpcs | 0 errors in both repositories; the existing reserved-keyword and `Resource` class-name warnings only |
| Architecture check (rules 1–9, Pro beside Free) | 0 violations |
| Coverage inventory | `tests/coverage/check.py` passes; roadmaps current |
| Admin app | `npm run lint` and `npm run build` pass; every admin string is extractable (`wp.i18n.__`), `languages/*.pot` regenerated |
| Integration, free + Pro + ACF Pro | 676 tests, 0 failures, 38 skipped (real themes, Elementor Pro, Hello Elementor) |
| Integration, free-only + free ACF | 563 tests, 0 failures, 75 skipped (also Pro and ACF Pro) |
| Integration, free + Pro + ACF Pro + Elementor Pro + Hello Elementor | 676 tests, 0 failures, 27 skipped (real themes not installed) |
| Browser runners, free + Pro + ACF Pro | all 14 that apply pass, first run on a fresh site (popups 162, form submissions 35, nav menu 23, popup assets 13, loop load-more 13, loop pagination 11, current-query editor 11, current-query pagination 10, loop load-more editor 10, admin contract 7, editor template styles 7, Elementor lifecycle 7, nested repeater 5, builders 4) |
| Pro's own `run-popups-pro.mjs` | 65 pass, no page errors |
| Browser runners, Elementor Pro + Hello Elementor profile | nav-menu parity 9, topbar prerender 8, admin contract 7 |
| Browser runners, free-only | every free runner passes; Pro- and ACF-Pro-only runners skip by profile |
| Native journeys (Playwright) | free + Pro: 66/66; free-only (`--grep-invert @pro`): 47 passed, 1 skipped by profile |
| `verify-package.py` | F 585 files, P 98 files, all checks pass |
| Plugin Check on `build/elemacy-1.0.0.zip` | 0 errors, 99 warnings, all accepted in section 7; report at `build/plugin-check.txt` |
| Installed archive pair (both ZIPs installed, Pro + ACF Pro) | admin contract 7, popup assets 13, loop pagination 11, form submissions 35 |
| Storage-contract follow-up (Free `uninstall.php` only) | uninstall fixtures pass on fresh sites: single site `free`, `free-retain`, `pro`, `pro-retain` (free + Pro) and `free`, `free-retain` (free-only); 105-site network `free-retain`, `pro-retain` and opted-in removal with injected failure and retry; the new `free-retain` assertions fail against the previous `uninstall.php`. Free archive rebuilt, `verify-package.py` and Plugin Check rerun (the 4 new warnings are `DirectDatabaseQuery` in `uninstall.php`). No other shipped file changed and Pro's archive is unchanged, so the other rows stand. |
| Admin contract hardening (minimum contract version and named components checked by Pro's loader; bridge components equal the declared contract; version and pin checks) | Free `a83c829`, Pro `0a8a582`. Free: type check and build, lint, architecture check (new admin-contract-version rule fails on a planted mismatch), PHPCS (the only findings are in files this change does not touch), 494/494 fast tests, coverage checker. Pro: PHPCS clean, 90/90 fast tests, loader unit test 29/29 (each rule removal fails a case), requirements check and Vite build (fails on a planted undeclared import), `verify-contract-pin.mjs` passes on the real pair and fails on an altered declaration or version. Integration suite on the source tree: 563 tests, 4645 assertions, 44 skips (ACF Pro 6, Elementor Pro 3, real themes not provisioned 35). Admin contract runner on the source tree and on both installed archives: all 6 scenarios pass, including `older-contract` and `missing-component`, which fail against the previous loader. Installed-archive integration run: 563 tests, the only differences from the source run are 4 ACF skips and 1 incomplete because that site was provisioned without ACF. Both archives rebuilt from clean committed trees and `verify-package.py` passes: F 585 files, P 99 files (the requirements file is new; the build report is not shipped). Plugin Check and the native Playwright journeys were not rerun for this change; the admin screens the journeys drive are unchanged apart from the bridge's component list, which Free's own screens never read. |
| Post Grid and Post Carousel (built-in post card, new Posts filters, Manual Selection and Related Posts sources, shared page size, Elementor Pro style classic pagination with 404 guards) | Free `76beb54`, Pro unchanged. 530/530 fast tests, architecture check (including the PHP 7.4 floor), PHPCS (no new findings), coverage checker. Integration suite on the source tree: free + Pro + ACF Pro 829 tests, 0 failures, 39 skips; free-only (`--exclude-group requires-acf-pro`) 712 tests, 0 failures, 76 skips. Elementor Pro profile: coexistence 4/4 and the classic pagination tests 14/14. Browser runners pass in both profiles: post widgets, loop pagination, Load More (front and editor), Current Query pagination and editor, Elementor lifecycle, nested repeater Load More. `loop-control-defaults` regenerated with no difference from the reviewed fixture. Free archive rebuilt from the clean committed tree and `verify-package.py` passes: F 634 files. Plugin Check and the installed-archive runs were not rerun for this change. |
| Make 1.0 release-ready (post picker permissions, registry duplicates warn, renames that freeze at 1.0, settings snapshot, narrowed Http surface, editor-only lists, visit counter gate, carousel/search/pagination/form/lifecycle front-end fixes, Elementor Pro mixed-chrome fix, React from WordPress, CI and docs) | Uncommitted on `release/1.0.0` (Free base `19b9b47`, Pro base `04d41af`), 2026-11-28, WordPress 7.1.4. Fast harness F 561/561, P 99/99; architecture check, coverage checker and PHPCS clean in both. Integration: free + Pro + ACF Pro 858 tests 0 failures 41 skips; + Elementor Pro + Hello 858/0, 23 skips; free-only 740/0, 80 skips; free-only on Elementor 3.35.9 740/0, 83 skips (3 atomic). Skips are real themes not provisioned (only Twenty Twenty-One 2.9 was), paid plugins absent from a profile, and the fixture-regeneration test. Browser: every runner passes in both profiles except the search overlay, which failed on focus and passes 6/6 after its fix (rerun in the Pro profile only). Journeys gave 69/70, and the one stale journey (archive-preview) plus the library journeys pass after the fix (Pro profile). Pro e2e 65, nav-menu parity 9. A failing admin request is fetched once per route and shows one error. Built pair installs and activates from the ZIPs, admin app and front end load. Plugin Check on the Free ZIP: 0 errors, 101 warnings (section 7). `verify-package.py`: only "built from uncommitted changes" until the owner commits. Admin on WordPress's React 18.3 (Pro profile, after converting 34 UI wrappers to `forwardRef` and making the condition Select controlled): admin-contract runner passes, 55/55 admin journeys pass, and the console is clean with `SCRIPT_DEBUG` on (every dialog, select, menu, popover, date picker and the conditions combobox). Free-only click-through passes too. Fixed after that run and not rerun in a browser: a duplicate React key on Theme Builder cards when a template has two identical conditions. Not run: CI, real themes other than Twenty Twenty-One. |

Archive checksums of the last recorded build (`build/*.sha256`, produced by the package job); they predate this change's build changes and are replaced at hand-off:

```
a33528a3b3554bca49066cae8074c07e8a994b0935fec3ab0f53660cb9aa9f48  elemacy-1.0.0.zip
eda3e71fc293d7e83941e5c88dee20d0cf04f172903ada26099035688ea13079  elemacy-pro-1.0.0.zip
```

The build is reproducible (fixed timestamps, sorted entries written one at a time, no commit hash in the Composer metadata, a fixed autoloader suffix and `.pot` header), and `build/`, `docs/`, `.github/` and tests are not shipped, so the checksums recorded at hand-off hold for the branch head. Rebuild with `npm run build:zip` from `src-react/` and compare; a different checksum means a shipped file changed after the hand-off and the gate must run again.

### Hand-off: make 1.0 release-ready (2026-11-28)

CI is green on both pull requests' branches (`release/make-1-0-release-ready`): Free `feb7600` and Pro `ce0926b`, with Pro pinned to that Free commit. Every integration job ran the full suite: Free on Elementor 3.35.9 and 4.3.5 and its installed archive (740 tests each, 0 failures); Pro on PHP 7.4 + WordPress 6.8 and its installed Free and Pro pair (740 tests, 0 failures, then every packaged browser runner). The suite runner now fails a job that ends before PHPUnit finishes. A test that switched to a missing theme had been ending two jobs halfway with exit status 0.

Still to do before tagging, each a step only the owner can take:
- Review and merge the Free pull request into `release/1.0.0` first, then the Pro one.
- Rebuild both ZIPs from the merged trees and record their checksums above.
- `main` must hold the released source before the WordPress.org submission (the readme links the public repository).

Saved content to re-save on demo and test sites, because 1.0 renames these settings without a migration:
- Loop Carousel and Post Carousel dot styling (`pagination_*` became `dots_*`).
- The ACF Gallery field name (moved from `wp_gallery` to `gallery_field`).
- Every Loop Grid and Loop Carousel on Pro's ACF Repeater source, and their Loop Item preview path (all `acf_repeater_*`).
- Templates of the withdrawn Section type remain in the database but are no longer listed.

Known limitations are recorded in `docs/ELEMENTOR-COMPATIBILITY.md`. Plugin Check reports 20 errors on the Pro archive (output escaping, `parse_url`, i18n comments, its own updater, no readme). Pro is not submitted to WordPress.org, so these do not block 1.0, but they are worth a pass.

### Owner steps

Follow the release checklist at the top of this document.
