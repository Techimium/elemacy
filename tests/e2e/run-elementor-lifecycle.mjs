/**
 * E2E suite for the shared Elementor frontend lifecycle adapter
 * (assets/frontend/js/elementor-lifecycle.js, task 3.5; centralized as a
 * shared Core-owned script for both engine.js and loop-grid.js in task 9.5),
 * run in headless Chromium against a minimal static fixture with a stubbed
 * elementorFrontend.elementsHandler.runReadyTrigger — isolating the
 * adapter's own readiness-queuing/once-only/release contract from real
 * WordPress, Elementor and network timing, which run-popup-assets.mjs
 * already exercises end-to-end for the popup endpoint, and
 * run-loop-pagination.mjs for the Loop Grid AJAX endpoint.
 *
 * Covers: delayed readiness (hydrate() called before Elementor's own
 * 'elementor/frontend/init' has fired must still initialize once it does),
 * already-ready (hydrate() called after must initialize synchronously),
 * initializing each subtree at most once (an already-hydrated subtree,
 * as when a popup is reopened, is not initialized a second time), and
 * release() letting a released subtree be initialized again, and a late
 * script (loaded after Elementor started, so no init event ever reaches it)
 * still initializing a hydrated subtree at once.
 *
 * The last case (task 7.5) runs on the real disposable site, not the static
 * fixture: the lifecycle script is blocked while the page loads, so Elementor's
 * front-end has started without it, then loaded late; a popup holding a Nav Menu
 * and a form is opened afterwards and both must be hydrated (the Nav Menu
 * toggle opens its dropdown, the form's submit handler sends its AJAX request).
 * It needs ELEMACY_TEST_ENV; without it that case is reported as SKIP.
 * Fixture: tests/integration/popup-late-lifecycle-browser-fixture.php.
 *
 * Usage:  npm install && node run-elementor-lifecycle.mjs
 */
import { chromium } from 'playwright-core';
import { createServer } from 'node:http';
import { readFileSync, copyFileSync, existsSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const dir = path.dirname(fileURLToPath(import.meta.url));
const repo = path.resolve(dir, '..', '..');
copyFileSync(path.join(repo, 'assets/frontend/js/elementor-lifecycle.js'), path.join(dir, 'elementor-lifecycle.js'));

// The WordPress this plugin is installed in, or else the disposable test site's.
const jqueryCandidates = [path.resolve(repo, '..', '..', '..', 'wp-includes/js/jquery/jquery.js')];
if (process.env.ELEMACY_TEST_ENV && existsSync(process.env.ELEMACY_TEST_ENV)) {
  const { root } = JSON.parse(readFileSync(process.env.ELEMACY_TEST_ENV, 'utf8'));
  jqueryCandidates.push(path.join(root, 'wp-includes/js/jquery/jquery.js'));
}
const wpJquery = jqueryCandidates.find(candidate => existsSync(candidate));
if (!wpJquery) {
  throw new Error(`WordPress core jQuery not found at ${jqueryCandidates.join(' or ')}; this harness serves it locally rather than fetching a CDN copy.`);
}
copyFileSync(wpJquery, path.join(dir, 'jquery.js'));

const server = createServer((req, res) => {
  const requested = req.url.split('?')[0];
  const file = requested === '/' ? '/elementor-lifecycle.html' : requested;
  try {
    const body = readFileSync(path.join(dir, file));
    const contentType = file.endsWith('.js') ? 'text/javascript' : 'text/html';
    res.writeHead(200, { 'Content-Type': contentType });
    res.end(body);
  } catch {
    res.writeHead(404);
    res.end();
  }
});
await new Promise((r) => server.listen(0, '127.0.0.1', r));
const base = `http://127.0.0.1:${server.address().port}`;

const launchOptions = process.env.ELEMACY_CHROMIUM ? { executablePath: process.env.ELEMACY_CHROMIUM } : {};
const browser = await chromium.launch(launchOptions);
const ctx = await browser.newContext({ viewport: { width: 800, height: 600 } });
const page = await ctx.newPage();
const errors = [];
page.on('pageerror', (e) => errors.push(String(e)));

await page.goto(base + '/');

const results = [];
const check = async (name, fn) => {
  try {
    const ok = await fn();
    results.push(`${ok ? 'PASS' : 'FAIL'}: ${name}`);
    if (!ok) process.exitCode = 1;
  } catch (error) {
    results.push(`FAIL: ${name} (threw: ${error.message})`);
    process.exitCode = 1;
  }
};

const readyTriggerCount = (id) => page.evaluate((elId) => {
  const el = document.getElementById(elId).querySelector('.elementor-element');
  return parseInt(el.getAttribute('data-ready-trigger-count') || '0', 10);
}, id);

/* ---------------------------------------------------------------- */
/* Delayed readiness: hydrate() called BEFORE Elementor's own        */
/* readiness event has fired must still initialize once it fires.    */
/* ---------------------------------------------------------------- */

await check('subtree A is not initialized before hydrate() is even called', async () =>
  (await readyTriggerCount('subtree-a')) === 0
);

await page.evaluate(() => {
  window.elemacyElementorLifecycle.hydrate(document.getElementById('subtree-a'));
});

await check('calling hydrate() before elementor/frontend/init has fired does not initialize immediately', async () =>
  (await readyTriggerCount('subtree-a')) === 0
);

await page.evaluate(() => {
  // Elementor builds its elements handler just before it fires the event.
  window.elementorFrontend.elementsHandler = window.elemacyFixtureHandler;
  window.jQuery(window).trigger('elementor/frontend/init');
});

await check('delayed readiness: firing elementor/frontend/init afterwards initializes the already-hydrated subtree exactly once', async () =>
  (await readyTriggerCount('subtree-a')) === 1
);

/* ---------------------------------------------------------------- */
/* Already ready: hydrate() called AFTER readiness initializes        */
/* synchronously, with no wait for a second event firing.             */
/* ---------------------------------------------------------------- */

await page.evaluate(() => {
  window.elemacyElementorLifecycle.hydrate(document.getElementById('subtree-b'));
});

await check('already-ready: hydrate() called after elementor/frontend/init has fired initializes synchronously', async () =>
  (await readyTriggerCount('subtree-b')) === 1
);

/* ---------------------------------------------------------------- */
/* Reopen: hydrate() called again for an already-initialized subtree */
/* (e.g. a popup closed and reopened) must not initialize it twice.  */
/* ---------------------------------------------------------------- */

await page.evaluate(() => {
  window.elemacyElementorLifecycle.hydrate(document.getElementById('subtree-a'));
  window.elemacyElementorLifecycle.hydrate(document.getElementById('subtree-b'));
});

await check('reopen: a second hydrate() call for an already-initialized subtree does not run its ready trigger again', async () =>
  (await readyTriggerCount('subtree-a')) === 1 && (await readyTriggerCount('subtree-b')) === 1
);

/* ---------------------------------------------------------------- */
/* release(): forgetting a subtree lets a later hydrate() treat it   */
/* as new again.                                                     */
/* ---------------------------------------------------------------- */

await page.evaluate(() => {
  window.elemacyElementorLifecycle.release(document.getElementById('subtree-b'));
  window.elemacyElementorLifecycle.hydrate(document.getElementById('subtree-b'));
});

await check('release() lets a later hydrate() call for the same subtree initialize it again', async () =>
  (await readyTriggerCount('subtree-b')) === 2
);

/* ---------------------------------------------------------------- */
/* Late script: this adapter loads AFTER Elementor has started (a     */
/* delaying performance plugin), so the init event never reaches it.  */
/* ---------------------------------------------------------------- */

await page.goto(base + '/?started');
await page.evaluate(() => {
  window.elemacyElementorLifecycle.hydrate(document.getElementById('subtree-a'));
});

await check('late script: hydrate() initializes at once when Elementor had already started before the adapter loaded', async () =>
  (await readyTriggerCount('subtree-a')) === 1
);

await page.evaluate(() => {
  window.elemacyElementorLifecycle.hydrate(document.getElementById('subtree-a'));
});

await check('late script: the same subtree is still initialized only once', async () =>
  (await readyTriggerCount('subtree-a')) === 1
);

/* ---------------------------------------------------------------- */
/* Real popup after a late script (task 7.5): a popup holding a Nav   */
/* Menu and a form, opened after the adapter loaded late.             */
/* ---------------------------------------------------------------- */

if (!process.env.ELEMACY_TEST_ENV) {
  results.push('SKIP: real popup with a Nav Menu and a form after a late lifecycle script (set ELEMACY_TEST_ENV to run it)');
} else {
  const site = await import('./shared/native-site.mjs');
  const fixtureScript = 'popup-late-lifecycle-browser-fixture.php';
  let fixture;
  let wpServer;
  let realContext;
  const realErrors = [];
  try {
    fixture = JSON.parse(site.phpRun(fixtureScript, 'create'));
    wpServer = await site.startServer();
    realContext = await browser.newContext({ viewport: { width: 1280, height: 800 } });
    const real = await realContext.newPage();
    real.on('pageerror', (e) => realErrors.push(String(e)));

    // Elementor starts without the adapter: its request never succeeds.
    await real.route('**/elementor-lifecycle.js*', (route) => route.abort());
    let lifecycleUrl = '';
    real.on('requestfailed', (request) => { if (/elementor-lifecycle\.js/.test(request.url())) lifecycleUrl = request.url(); });
    await real.goto(fixture.url, { waitUntil: 'networkidle' });
    await real.waitForFunction(() => window.elementorFrontend && window.elementorFrontend.elementsHandler, null, { timeout: 15000 });
    await real.waitForFunction(() => window.elemacyPopups && typeof window.elemacyPopups.open === 'function', null, { timeout: 15000 });

    await check('late script (real site): Elementor started and the adapter is still absent', async () =>
      Boolean(lifecycleUrl) && await real.evaluate(() => typeof window.elemacyElementorLifecycle === 'undefined'));

    // Now the delayed script arrives, after Elementor's init event is long gone.
    await real.unroute('**/elementor-lifecycle.js*');
    await real.addScriptTag({ url: lifecycleUrl });
    await check('late script (real site): the adapter loaded after Elementor started', async () =>
      await real.evaluate(() => typeof window.elemacyElementorLifecycle === 'object'));

    const popup = real.locator(`[data-elemacy-popup-id="${fixture.popup_id}"]`);
    await real.evaluate((id) => window.elemacyPopups.open(id), fixture.popup_id);
    await real.waitForFunction((id) => !document.querySelector(`[data-elemacy-popup-id="${id}"]`).hasAttribute('hidden'), fixture.popup_id, { timeout: 10000 });

    await check('late script (real site): the popup holding the Nav Menu and the form is open', async () =>
      (await popup.locator('.elementor-element-llc1001 .elemacy-nav-menu__toggle').count()) === 1
      && (await popup.locator('form.elemacy-form').count()) === 1);

    // Nav Menu handler attached: its toggle opens the dropdown (markup alone never does).
    const toggle = popup.locator('.elementor-element-llc1001 .elemacy-nav-menu__toggle');
    await toggle.click();
    await check('late script (real site): the popup Nav Menu is hydrated (toggle opens its dropdown)', async () =>
      (await toggle.getAttribute('aria-expanded')) === 'true'
      && (await popup.locator('.elementor-element-llc1001 nav.elemacy-nav-menu__dropdown').getAttribute('aria-hidden')) === 'false');

    // Form handler attached: submitting sends its AJAX request and the page stays where it is.
    const pageUrl = real.url();
    // A new form requires Email and Message, so fill it in as a visitor would.
    for (const field of await popup.locator('form.elemacy-form input:not([type=hidden]):not([name=elemacy_honeypot]), form.elemacy-form textarea').all()) {
      await field.fill((await field.getAttribute('type')) === 'email' ? 'visitor@example.com' : 'Hello from the popup');
    }
    const submission = real.waitForResponse((response) => response.url().includes('admin-ajax.php'), { timeout: 15000 });
    await popup.locator('form.elemacy-form button[type="submit"]').click();
    const body = await (await submission).json();
    await check('late script (real site): the popup form is hydrated (its submit handler sends the AJAX request, no page navigation)', async () =>
      body.success === true && real.url() === pageUrl);

    await check('late script (real site): no page errors', () => realErrors.length === 0);
  } catch (error) {
    results.push(`FAIL: real popup after a late lifecycle script (threw: ${error.stack || error.message})`);
    process.exitCode = 1;
  } finally {
    if (realContext) await realContext.close();
    if (wpServer) await wpServer.stop();
    if (fixture) {
      try {
        site.phpRun(fixtureScript, 'cleanup', fixture.manifest);
        results.push('PASS: late lifecycle browser fixture removed');
      } catch (error) {
        results.push(`FAIL: late lifecycle fixture cleanup: ${error.message}`);
        process.exitCode = 1;
      }
    }
  }
}

await check('no page errors across the whole run', () => errors.length === 0);

console.log(results.join('\n'));
await browser.close();
server.close();
