# Elemacy (Free)

WordPress plugin that extends Elementor: theme builder, popups, loop builder, forms, widgets and
dynamic tags. PHP 7.4+. `elemacy-pro` is a separate repo that sits next to this folder.
OpenSpec specs and changes live in the `elemacy-root` repo (`openspec/`); attach it for large tasks.

## Commands
- Once per machine: `bash tests/cloud/setup.sh`. In a cloud session (`CLAUDE_CODE_REMOTE=true`),
  run it yourself before the first test.
- Checks: `tests/run-all.sh [fast] [integration] [browser] [journeys] [package]`. While working, run
  only the group you need; run all of them once at the end.
- One unit run: `php tests/php/run.php`. Coding standards: `vendor/bin/phpcs -q`.
- Admin app: `npm run lint` and `npm run build`, in `src-react/`.
- Paid plugins, when you have them: `ELEMACY_ACF_PRO=<folder>`, `ELEMACY_ELEMENTOR_PRO=<folder>`.

## Always
- Test only on the disposable site the scripts create. Never touch a development database.
- Run one browser or integration run at a time. On a small machine, cap its memory.
- Pro's CI pins a Free commit (`ELEMACY_FREE_REVISION` in its `ci.yml`). If Free tests that use Pro
  change, push Free first, then move the pin.
- `run-elementor-lifecycle.mjs` rewrites the tracked `tests/e2e/elementor-lifecycle.js`.
- The admin contract build orders type unions at random, so "Admin contract pin (Pro)" can fail by
  chance. Rerun `npm run build:contract` before treating it as real.

## High risk (plan and wait for review)
Uninstall, migrations and stored data, public hooks and contracts, licensing, release packaging.

## Read only when needed
- How the code is organised and recipes: `CONTRIBUTING.md`, `docs/ARCHITECTURE.md`
- Public contracts and stored data: `docs/CONTRACTS.md`, `docs/STORAGE.md`
- Test site details: `tests/integration/README.md`; browser journeys: `tests/e2e/JOURNEYS.md`
- Releasing: `docs/RELEASE.md`
