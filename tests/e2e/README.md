# Frontend engine E2E tests

Headless-Chromium regression suite for the popups frontend engine
(`src/Modules/Popups/assets/js/engine.js`). The harness page mirrors the
real runtime contract: its markup matches `PopupRenderer::build_markup()` and
its `window.elemacyPopupsConfig` config matches `PopupConfigResource`. If either
contract changes, update `popups.html` in the same commit.

```bash
cd tests/e2e
npm install
ELEMACY_CHROMIUM=/path/to/chrome npm test   # or let playwright-core resolve it
```

Runners that need the disposable WordPress site (set `ELEMACY_TEST_ENV`) include:

- `npm run test:search-overlay` (`run-search-overlay.mjs`): the Search widget's
  full-screen overlay as a dialog (focus trap, Escape, no listener build-up).
- `npm run test:responsive-settings` (`run-responsive-settings.mjs`): Form
  button alignment and Search size on desktop, tablet and mobile.
- `npm run test:elementor-lifecycle` (`run-elementor-lifecycle.mjs`): the
  lifecycle adapter on a static fixture, plus, with `ELEMACY_TEST_ENV`, a real
  popup with a Nav Menu and a form after a late lifecycle script.

Never shipped: `src-react/scripts/package-manifest.json` only stages `src/`, `assets/` and `languages/`, so `tests/` is never part of a built ZIP.

The pro plugin's `tests/e2e` extends this with the pro triggers/rules/analytics
suite (it loads this repo's engine.js from the sibling checkout).
