/**
 * Real browser AJAX loop pagination (task 1.11): fresh-context pagination on
 * a flat page, cached-context replay (reload the same page, paginate
 * again), and genuinely nested pagination (an outer Loop Grid whose item
 * template contains another, AJAX-paginated Loop Grid). Archive/search
 * placement is exercised at the PHP level only (ThemeBuilderPlacementResolver
 * against real WordPress archive URLs) — see docs/RELEASE-VALIDATION.md for
 * what this file covers versus what remains browser-unverified.
 */
import assert from 'node:assert/strict';
import { chromium } from 'playwright-core';
import { spawn, execFileSync } from 'node:child_process';
import { writeFileSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { setTimeout as delay } from 'node:timers/promises';

const integration = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../integration');
const php = process.env.ELEMACY_TEST_PHP || 'php';
const phpRun = (...args) => execFileSync(php, args, { encoding: 'utf8', env: process.env, timeout: 60_000 });
const environment = JSON.parse(phpRun('-r',
  'require $argv[1]; echo json_encode(elemacy_test_environment((string) getenv("ELEMACY_TEST_ENV")));',
  path.join(integration, 'environment.php')));
const fixtureScript = path.join(integration, 'loop-pagination-browser-fixture.php');
const base = new URL(environment.url);
let fixture;
let server;
let browser;
const errors = [];
const results = [];
const report = path.join(path.dirname(environment.root), 'loop-pagination-report.json');

/**
 * Post IDs of the currently rendered items, from their
 * elemacy-loop-item-<ID>-<hash> class — the trailing hash is a render-
 * identity scope (design.md D8/task 8.7: it also encodes placement/batch,
 * deliberately differing between a classic page-1 render and an AJAX
 * request for that same page-1 content, so two fetches of identical
 * underlying items are never meant to share one scope) and is stripped
 * here, the same way loop-pagination-phase1-closeout.php's own PHP-side
 * regex helper already does, so this compares underlying item identity, not
 * incidental render scope.
 */
async function itemIds(container) {
  return container.locator('.elemacy-loop-item').evaluateAll(
    elements => elements.map(el => {
      const full = [...el.classList].find(c => c.startsWith('elemacy-loop-item-'))?.replace('elemacy-loop-item-', '');
      return full?.match(/^\d+/)?.[0];
    })
  );
}

/**
 * Whether every elemacy-fixture-thirdparty widget currently in the
 * container has actually been initialized by Elementor's own
 * frontend/element_ready mechanism (task 9.5's fixture — see
 * loop-pagination-browser-fixture.php), through the shared lifecycle
 * adapter rather than loop-grid.js's own now-removed duplicate of that
 * logic. Requires at least one such widget to be present at all, so a
 * selector typo can't silently report a false pass.
 */
async function allThirdPartyWidgetsHydrated(container) {
  const widgets = container.locator('[data-elemacy-fixture-thirdparty]');
  const count = await widgets.count();
  if (count === 0) return false;
  const flags = await widgets.evaluateAll(elements => elements.map(el => el.getAttribute('data-elemacy-fixture-thirdparty-initialized')));
  return flags.every(flag => flag === 'true');
}

/**
 * Clicks a numbered page link while holding the request that loads the page
 * (task 7.3, loop-pagination spec), and reports what a keyboard or
 * screen-reader visitor gets: the loop's aria-busy while the page loads,
 * where focus lands once it is shown, and whether the scroll back to the loop
 * had already finished at that moment (it must, under reduced motion).
 */
async function accessiblePageChange(page, container, linkText, isPageRequest) {
  let release;
  const held = new Promise(resolve => { release = resolve; });
  let observed;
  const requested = new Promise(resolve => { observed = resolve; });
  const hold = async route => {
    if (!isPageRequest(route.request())) return route.fallback();
    observed();
    await held;
    return route.fallback();
  };
  // Record the scroll position in the same task that clears the busy state.
  await container.evaluate(el => {
    window.__elemacySwapScroll = null;
    new MutationObserver((records, observer) => {
      if (el.hasAttribute('aria-busy')) return;
      observer.disconnect();
      const max = document.documentElement.scrollHeight - window.innerHeight;
      const target = Math.max(0, Math.min(el.getBoundingClientRect().top + window.scrollY - 80, max));
      window.__elemacySwapScroll = { y: window.scrollY, target };
    }).observe(el, { attributes: true, attributeFilter: ['aria-busy'] });
  });
  await page.route('**/*', hold);
  try {
    await container.locator('.elemacy-pagination a.page-numbers', { hasText: linkText }).first().click();
    await requested;
    const busyDuring = await container.getAttribute('aria-busy');
    release();
    await page.waitForFunction(el => !el.hasAttribute('aria-busy') && window.__elemacySwapScroll, await container.elementHandle(), { timeout: 8000 });
    const after = await container.evaluate(el => {
      const grid = el.querySelector('.elemacy-loop-grid');
      const first = grid && [...grid.children].find(child => !/^(STYLE|SCRIPT|LINK|TEMPLATE)$/.test(child.tagName));
      return {
        onFirstItem: !!first && document.activeElement === first,
        onBody: document.activeElement === document.body || document.activeElement === null,
        scroll: window.__elemacySwapScroll,
      };
    });
    return { busyDuring, ...after, scrolledInstantly: Math.abs(after.scroll.y - after.scroll.target) <= 1 };
  } finally {
    release();
    await page.unroute('**/*', hold);
  }
}

async function waitForAjaxSuccess(page, container, action) {
  const [response] = await Promise.all([
    page.waitForResponse(res => res.url().includes('admin-ajax.php') && res.request().method() === 'POST'),
    action(),
  ]);
  assert.equal(response.status(), 200, 'AJAX pagination request must return HTTP 200.');
  const body = await response.json();
  assert.equal(body.success, true, `AJAX pagination must succeed: ${JSON.stringify(body)}`);
  // The network response resolves before jQuery's success/complete handlers
  // run and actually replace the grid's HTML — wait for that DOM update
  // (elemacy-is-loading is removed only in the complete() callback).
  await page.waitForFunction(
    (el) => !el.classList.contains('elemacy-is-loading'),
    await container.elementHandle(),
    { timeout: 5000 }
  );
  return body;
}

try {
  fixture = JSON.parse(phpRun(fixtureScript, 'create'));
  server = spawn(php, ['-S', base.host, '-t', environment.root, path.join(integration, 'router.php')], {
    env: process.env, stdio: ['ignore', 'pipe', 'pipe'],
  });
  let serverOutput = '';
  let serverError;
  server.on('error', error => { serverError = error; });
  server.stdout.on('data', data => { serverOutput += data; });
  server.stderr.on('data', data => { serverOutput += data; });
  let ready = false;
  for (let attempt = 0; attempt < 100; attempt++) {
    if (serverError) throw serverError;
    if (server.exitCode !== null) throw new Error(`PHP server exited: ${serverOutput}`);
    try {
      const response = await fetch(new URL('/__elemacy_integration_health', base), { signal: AbortSignal.timeout(500) });
      const health = await response.json();
      assert.equal(health.token, environment.token, 'Port belongs to a different server.');
      ready = true;
      break;
    } catch (error) {
      if (error instanceof assert.AssertionError) throw error;
      await delay(100);
    }
  }
  assert.ok(ready, `PHP server did not become ready: ${serverOutput}`);

  browser = await chromium.launch(process.env.ELEMACY_CHROMIUM
    ? { executablePath: process.env.ELEMACY_CHROMIUM } : {});
  const context = await browser.newContext({ viewport: { width: 1280, height: 800 } });
  const page = await context.newPage();
  page.on('pageerror', error => errors.push({ kind: 'pageerror', message: error.message }));
  page.on('console', message => {
    if (message.type() === 'error') errors.push({ kind: 'console', message: message.text() });
  });

  const pageTwoPattern = /(?:[?&]page=2\b|\/2\/?$)/;

  // --- Fresh-context pagination on a flat page ---
  let response = await page.goto(fixture.flat_url, { waitUntil: 'networkidle' });
  assert.equal(response.status(), 200);
  const flatGrid = page.locator('.elemacy-ajax-pagination').first();
  await flatGrid.waitFor();
  assert.ok(await flatGrid.getAttribute('data-elemacy-loop-request'), 'Flat grid did not emit a request envelope.');
  const flatPage1 = await itemIds(flatGrid);
  assert.ok(flatPage1.length > 0, 'Flat grid rendered no items.');
  // The grid's page links are its page's own paged URLs (never a widget argument,
  // since it is the only paginated grid of its document); page one is the clean URL.
  assert.equal(await flatGrid.getAttribute('data-elemacy-loop-singular'), '1', 'The grid is marked as a singular page\'s.');
  assert.equal(await flatGrid.getAttribute('data-elemacy-loop-page-arg'), null, 'A lone grid has no argument of its own.');
  const flatLinkTwo = new URL(await flatGrid.locator('.elemacy-pagination a.page-numbers', { hasText: '2' }).first().getAttribute('href'), page.url());
  assert.match(flatLinkTwo.pathname + flatLinkTwo.search, pageTwoPattern, 'The page-2 link is the page\'s own paged URL.');
  assert.ok(!flatLinkTwo.search.includes('elemacy-page-'), 'No widget argument on a lone grid\'s link.');
  results.push('PASS: classic page links of a lone grid are the page\'s own paged URLs');
  assert.ok(await allThirdPartyWidgetsHydrated(flatGrid), 'Page 1\'s items must already be hydrated on normal page load.');
  results.push('PASS: page 1\'s Elementor widgets are hydrated on normal (non-AJAX) page load');
  await waitForAjaxSuccess(page, flatGrid, () => flatGrid.locator('.elemacy-pagination a.page-numbers', { hasText: '2' }).first().click());
  const flatPage2 = await itemIds(flatGrid);
  assert.notDeepEqual(flatPage1, flatPage2, 'Page 2 must show different items than page 1.');
  assert.ok(await allThirdPartyWidgetsHydrated(flatGrid), 'Page 2\'s AJAX-loaded items must be hydrated through the shared Elementor lifecycle adapter.');
  results.push('PASS: fresh-context AJAX pagination updates the grid in a real browser, and hydrates the newly-loaded Elementor widgets exactly once each (task 9.5)');

  // --- Cached-context replay: reload the same page, paginate again ---
  response = await page.reload({ waitUntil: 'networkidle' });
  assert.equal(response.status(), 200);
  const reloadedGrid = page.locator('.elemacy-ajax-pagination').first();
  await reloadedGrid.waitFor();
  const reloadedPage1 = await itemIds(reloadedGrid);
  assert.deepEqual(reloadedPage1, flatPage1, 'A reloaded page must show the same page-1 items.');
  await waitForAjaxSuccess(page, reloadedGrid, () => reloadedGrid.locator('.elemacy-pagination a.page-numbers', { hasText: '2' }).first().click());
  const reloadedPage2 = await itemIds(reloadedGrid);
  assert.notDeepEqual(reloadedPage1, reloadedPage2);
  assert.deepEqual(reloadedPage2, flatPage2, 'A reloaded page\'s signed context must page to the exact same items.');
  assert.ok(await allThirdPartyWidgetsHydrated(reloadedGrid), 'Page 2\'s AJAX-loaded items must be hydrated after a page reload too.');
  results.push('PASS: cached-context (reloaded page) pagination succeeds identically');

  // A second, consecutive AJAX load onto the SAME grid container (task 9.5's
  // own regression risk: loop-grid.js's container node is never replaced by
  // .html(), only its contents are — without release() before hydrate(),
  // the shared adapter's own "never initialize an already-seen subtree
  // twice" guard would silently skip every AJAX load after the first).
  await waitForAjaxSuccess(page, reloadedGrid, () => reloadedGrid.locator('.elemacy-pagination a.page-numbers', { hasText: '1' }).first().click());
  const reloadedPage3 = await itemIds(reloadedGrid);
  assert.deepEqual(reloadedPage3, flatPage1, 'Paging back to page 1 must show the original page-1 items.');
  assert.ok(await allThirdPartyWidgetsHydrated(reloadedGrid), 'A SECOND consecutive AJAX load\'s items must also be hydrated, not silently skipped by the adapter\'s already-initialized guard.');
  results.push('PASS: a second, consecutive AJAX load onto the same grid container hydrates its new items too (not silently skipped)');

  // --- Keyboard and screen-reader safety (task 7.3) ---
  // The page carries no per-visitor token: only the endpoint address.
  response = await page.goto(fixture.flat_url, { waitUntil: 'networkidle' });
  const source = await response.text();
  assert.ok(!source.includes('elemacy_ajax_nonce') && !/var elemacy\s*=/.test(source), 'The page source holds no front-end nonce or `elemacy` global.');
  assert.ok(source.includes('elemacyLoopConfig'), 'The loop script carries its endpoint as elemacyLoopConfig.');
  results.push('PASS: the page source holds no front-end nonce, only elemacyLoopConfig');
  const a11yGrid = page.locator('.elemacy-ajax-pagination').first();
  await a11yGrid.waitFor();
  const isEndpoint = request => request.url().includes('admin-ajax.php') && request.method() === 'POST';
  let change = await accessiblePageChange(page, a11yGrid, '2', isEndpoint);
  assert.equal(change.busyDuring, 'true', 'The grid is marked busy while page 2 loads.');
  assert.ok(change.onFirstItem, 'Focus moves to the first item of page 2.');
  assert.ok(!change.onBody, 'Focus is not left on the document body.');
  results.push('PASS: endpoint pagination marks the grid busy, then focuses the first item of the new page');
  await page.emulateMedia({ reducedMotion: 'reduce' });
  await page.evaluate(() => { document.body.style.paddingBottom = '3000px'; window.scrollTo(0, document.documentElement.scrollHeight); });
  change = await accessiblePageChange(page, a11yGrid, '1', isEndpoint);
  assert.ok(change.scrolledInstantly, `Under reduced motion the view is back at the loop at once: ${JSON.stringify(change.scroll)}`);
  assert.ok(change.onFirstItem, 'Focus moves to the first item of page 1.');
  await page.emulateMedia({ reducedMotion: null });
  results.push('PASS: under reduced motion the view returns to the loop without an animated scroll');

  // --- Fast clicks: the last page clicked is the one shown ---
  // Page 2's answer is held until page 3 is on screen, then let go.
  await page.goto(fixture.flat_url, { waitUntil: 'networkidle' });
  const fastGrid = page.locator('.elemacy-ajax-pagination').first();
  await fastGrid.waitFor();
  const fastUrl = page.url();
  const currentPage = () => fastGrid.locator('.elemacy-pagination .page-numbers.current').textContent();
  let releasePageTwo;
  const pageTwoHeld = new Promise(resolve => { releasePageTwo = resolve; });
  let pageTwoDone;
  const pageTwoAnswered = new Promise(resolve => { pageTwoDone = resolve; });
  const holdPageTwo = async route => {
    const sent = JSON.parse(new URLSearchParams(route.request().postData() || '').get('request') || '{}');
    if (sent.page !== 2) return route.fallback();
    await pageTwoHeld;
    // The browser may already have dropped the replaced request.
    await route.continue().catch(() => {});
    pageTwoDone();
  };
  await page.route('**/admin-ajax.php', holdPageTwo);
  try {
    await fastGrid.locator('.elemacy-pagination a.page-numbers', { hasText: '2' }).first().click();
    await fastGrid.locator('.elemacy-pagination a.page-numbers', { hasText: '3' }).first().click();
    await page.waitForFunction(el => !el.hasAttribute('aria-busy')
      && el.querySelector('.elemacy-pagination .page-numbers.current')?.textContent.trim() === '3',
    await fastGrid.elementHandle(), { timeout: 8000 });
    const lastClicked = await itemIds(fastGrid);
    releasePageTwo();
    await pageTwoAnswered;
    await page.waitForLoadState('networkidle');
    await delay(500);
    assert.equal((await currentPage()).trim(), '3', 'The older request must not replace the page clicked last.');
    assert.deepEqual(await itemIds(fastGrid), lastClicked, 'The items of the page clicked last stay.');
    assert.equal(page.url(), fastUrl, 'A replaced request never navigates away.');
  } finally {
    releasePageTwo();
    await page.unroute('**/admin-ajax.php', holdPageTwo);
  }
  results.push('PASS: after fast clicks on two page numbers the list shows the last one clicked');

  // --- No page-embedded token, and any failure falls back to the real link ---
  // A cached page may be days old, so the request must carry no nonce, and a
  // rejected or unsuccessful answer must end in an ordinary page load.
  const ajaxPattern = /admin-ajax\.php/;
  const expectedFailures = [];
  const recordIntentionalErrors = (before) => {
    // The browser's own "Failed to load resource" line and the script's
    // single console.error are the deliberate result of the forced failure.
    expectedFailures.push(...errors.splice(before));
  };

  response = await page.goto(fixture.flat_url, { waitUntil: 'networkidle' });
  assert.equal(response.status(), 200);
  const probeGrid = page.locator('.elemacy-ajax-pagination').first();
  await probeGrid.waitFor();
  let sentBody = '';
  await page.route(ajaxPattern, route => { sentBody = route.request().postData() || ''; route.continue(); });
  await waitForAjaxSuccess(page, probeGrid, () => probeGrid.locator('.elemacy-pagination a.page-numbers', { hasText: '2' }).first().click());
  await page.unroute(ajaxPattern);
  assert.ok(sentBody.includes('action=elemacy_loop_builder_pagination'), 'The pagination request was not observed.');
  assert.ok(!sentBody.includes('_wpnonce'), 'The pagination request must carry no nonce.');
  results.push('PASS: the pagination request carries no page-embedded nonce');

  for (const [label, fulfil] of [
    ['an error status', route => route.fulfill({ status: 403, contentType: 'application/json', body: '{"success":false,"data":"Security check failed"}' })],
    ['a stale-definition answer', route => route.fulfill({ status: 200, contentType: 'application/json', body: '{"success":false,"data":{"message":"This list has changed. Refresh the page to continue."}}' })],
    ['a dropped connection', route => route.abort('failed')],
  ]) {
    response = await page.goto(fixture.flat_url, { waitUntil: 'networkidle' });
    assert.equal(response.status(), 200);
    const failingGrid = page.locator('.elemacy-ajax-pagination').first();
    await failingGrid.waitFor();
    const before = errors.length;
    await page.route(ajaxPattern, fulfil);
    await Promise.all([
      page.waitForURL(pageTwoPattern, { timeout: 10000 }),
      failingGrid.locator('.elemacy-pagination a.page-numbers', { hasText: '2' }).first().click(),
    ]);
    await page.unroute(ajaxPattern);
    await page.waitForLoadState('networkidle');
    assert.equal(await page.locator('.elemacy-loop-stale-notice').count(), 0, 'No dead-end "refresh" notice may be shown.');
    assert.ok((await itemIds(page.locator('.elemacy-ajax-pagination').first())).length > 0, 'The fallback page must render the loop.');
    recordIntentionalErrors(before);
    results.push(`PASS: ${label} on page 2 ends in a normal page load of the page link`);
  }

  // --- Genuinely nested AJAX pagination ---
  response = await page.goto(fixture.nested_url, { waitUntil: 'networkidle' });
  assert.equal(response.status(), 200);
  const nestedGrid = page.locator('.elemacy-ajax-pagination').first();
  await nestedGrid.waitFor();
  assert.ok(await nestedGrid.getAttribute('data-elemacy-loop-request'), 'Nested grid did not emit a request envelope.');
  const nestedPage1 = await itemIds(nestedGrid);
  assert.ok(nestedPage1.length > 0, 'Nested grid rendered no items.');
  assert.ok(await allThirdPartyWidgetsHydrated(nestedGrid), 'The nested grid\'s page-1 items must be hydrated on normal page load.');
  await waitForAjaxSuccess(page, nestedGrid, () => nestedGrid.locator('.elemacy-pagination a.page-numbers', { hasText: '2' }).first().click());
  const nestedPage2 = await itemIds(nestedGrid);
  assert.notDeepEqual(nestedPage1, nestedPage2, 'The nested grid\'s page 2 must show different items.');
  assert.ok(await allThirdPartyWidgetsHydrated(nestedGrid), 'The nested grid\'s AJAX-loaded page-2 items must be hydrated too.');
  results.push('PASS: a nested Loop Grid (inside another Loop Grid\'s item template) paginates via AJAX in a real browser, and hydrates its Elementor widgets at every level');

  // --- Columns follow the screen without any setup ---
  const viewport = page.viewportSize();
  await page.goto(fixture.nested_url, { waitUntil: 'networkidle' });
  const columns = {};
  for (const width of [1280, 800, 375]) {
    await page.setViewportSize({ width, height: 800 });
    columns[width] = await page.locator('.elemacy-loop-grid').first().evaluate(el => getComputedStyle(el).gridTemplateColumns.split(' ').length);
  }
  await page.setViewportSize(viewport);
  assert.deepEqual(columns, { 375: 1, 800: 2, 1280: 3 }, 'A new grid shows 3 columns on desktop, 2 on tablet and 1 on mobile.');
  results.push('PASS: a new Loop Grid shows 3, 2 and 1 columns on desktop, tablet and mobile');

  // --- A list only ever changes itself ---
  // Two outer items, each with its own inner list over the same posts.
  const lists = async () => {
    await page.locator('.elemacy-loop-builder-grid .elemacy-loop-builder-grid').nth(1).waitFor();
    const outer = page.locator('.elemacy-loop-builder-grid').first();
    const inner = outer.locator('.elemacy-loop-builder-grid');
    return { outer, first: inner.nth(0), second: inner.nth(1) };
  };
  const ownItems = list => list.evaluate(el => [...el.querySelector(':scope > .elemacy-loop-grid').children]
    .filter(child => child.matches('.elemacy-loop-item'))
    .map(child => child.dataset.elemacyItem));
  const ownPage = list => list.evaluate(el => el.querySelector(':scope > .elemacy-pagination .page-numbers.current')?.textContent.trim() ?? null);
  const ownLink = (list, text) => list.locator('xpath=./*[contains(concat(" ", @class, " "), " elemacy-pagination ")]').locator('a.page-numbers', { hasText: text }).first();
  let requests = 0;
  page.on('request', request => { if (request.url().includes('admin-ajax.php') && request.method() === 'POST') requests++; });

  await page.goto(fixture.nested_url, { waitUntil: 'networkidle' });
  let { outer, first, second } = await lists();
  let before = { outer: await ownItems(outer), first: await ownItems(first) };
  assert.equal(before.outer.length, 2, 'The outer list shows two items.');
  requests = 0;
  await waitForAjaxSuccess(page, second, () => ownLink(second, '2').click());
  await delay(300);
  assert.equal(requests, 1, 'One click sends one request.');
  assert.equal(await ownPage(second), '2', 'The clicked list is on its page 2.');
  assert.equal(await ownPage(first), '1', 'The neighbouring list keeps its page.');
  assert.deepEqual(await ownItems(first), before.first, 'The neighbouring list keeps its items.');
  assert.notDeepEqual(await ownItems(second), before.first, 'The clicked list shows other items.');
  assert.deepEqual(await ownItems(outer), before.outer, 'The outer list keeps its items.');
  results.push('PASS: paging one of two inner lists in an unpaginated outer list changes only that list');

  await page.goto(fixture.nested_paged_url, { waitUntil: 'networkidle' });
  ({ outer, first, second } = await lists());
  before = { outer: await ownItems(outer), first: await ownItems(first) };
  requests = 0;
  await waitForAjaxSuccess(page, second, () => ownLink(second, '2').click());
  await delay(300);
  assert.equal(requests, 1, 'An inner click reaches no outer handler.');
  assert.deepEqual([await ownPage(outer), await ownPage(first), await ownPage(second)], ['1', '1', '2']);
  assert.deepEqual(await ownItems(outer), before.outer, 'The outer list keeps its items.');
  results.push('PASS: with both levels paginated, an inner page change leaves the outer list alone');
  await waitForAjaxSuccess(page, outer, () => ownLink(outer, '2').click());
  ({ outer, first, second } = await lists());
  assert.notDeepEqual(await ownItems(outer), before.outer, 'The outer list shows its page 2.');
  assert.deepEqual([await ownPage(outer), await ownPage(first), await ownPage(second)], ['2', '1', '1'], 'New inner lists keep their own pagination.');
  requests = 0;
  await waitForAjaxSuccess(page, first, () => ownLink(first, '2').click());
  await delay(300);
  assert.equal(requests, 1);
  assert.deepEqual([await ownPage(outer), await ownPage(first), await ownPage(second)], ['2', '2', '1'], 'Lists loaded by AJAX page on their own too.');
  results.push('PASS: paging the outer list brings new inner lists that page independently');

  await page.goto(fixture.nested_load_more_url, { waitUntil: 'networkidle' });
  const loadMoreUrl = page.url();
  ({ outer, first, second } = await lists());
  before = { outer: await ownItems(outer), first: await ownItems(first), second: await ownItems(second) };
  for (let press = 0; press < 2; press++) {
    requests = 0;
    await Promise.all([
      page.waitForResponse(res => res.url().includes('admin-ajax.php') && res.request().method() === 'POST'),
      second.locator('a.elemacy-load-more').first().click(),
    ]);
    await page.waitForLoadState('networkidle');
    await delay(300);
    assert.equal(requests, 1, 'One press sends one request.');
  }
  assert.equal(page.url(), loadMoreUrl, 'The visitor stays on the page.');
  assert.ok((await ownItems(second)).length > before.second.length, 'The pressed list grows.');
  assert.deepEqual(await ownItems(first), before.first, 'The neighbouring list does not grow.');
  assert.deepEqual(await ownItems(outer), before.outer, 'The outer list does not grow.');
  results.push('PASS: Load More inside Load More grows only the pressed list');

  assert.deepEqual(errors, [], 'Browser console/network failures are recorded in loop-pagination-report.json');
  results.push('PASS: no browser JavaScript or console failures across all scenarios');
} catch (error) {
  process.exitCode = 1;
  results.push(`FAIL: ${error.stack || error.message}`);
} finally {
  if (browser) await browser.close();
  if (server && server.exitCode === null) {
    server.kill('SIGTERM');
    await Promise.race([new Promise(resolve => server.once('exit', resolve)), delay(3000)]);
    if (server.exitCode === null && server.signalCode === null) server.kill('SIGKILL');
  }
  if (fixture) {
    try {
      phpRun(fixtureScript, 'cleanup', fixture.manifest);
      results.push('PASS: browser fixture documents removed');
    } catch (error) {
      process.exitCode = 1;
      results.push(`FAIL: fixture cleanup: ${error.message}`);
    }
  }
  writeFileSync(report, JSON.stringify({ results, errors }, null, 2) + '\n', { mode: 0o600 });
  console.log(results.join('\n'));
  console.log(`Report: ${report}`);
}
