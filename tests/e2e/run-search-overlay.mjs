/**
 * Real browser behaviour of the Search widget's full-screen skin (openspec
 * widgets/search, task 7.2): the overlay is a modal dialog with an accessible
 * name, focus starts in the field and cycles only between the field and the
 * close control, Escape closes it and returns focus to the toggle, and a
 * widget re-rendered ten times (the way the editor replaces the element)
 * leaves exactly one Escape/keydown listener, not ten.
 *
 * Fixture: tests/integration/search-overlay-browser-fixture.php (one Canvas
 * page with focusable content around the widget).
 * Usage:   ELEMACY_TEST_ENV=<env> node run-search-overlay.mjs
 */
import assert from 'node:assert/strict';
import { chromium } from 'playwright-core';
import { writeFileSync } from 'node:fs';
import { base, phpRun, reportPath, startServer } from './shared/native-site.mjs';

const FIXTURE = 'search-overlay-browser-fixture.php';
const report = reportPath('search-overlay-report.json');
const results = [];
const errors = [];
let fixture;
let server;
let browser;

const WIDGET = '.elementor-element-sow0001';
const PAGE_BEHIND = ['so-before-link', 'so-before-button', 'so-after-link', 'so-after-input'];

/**
 * Records every keydown listener search.js attaches to the document (found by
 * the script URL in the call stack), with the AbortSignal that removes it, so
 * the runner can count the ones still active.
 */
function instrumentKeydownListeners() {
  window.__searchKeydown = [];
  const add = EventTarget.prototype.addEventListener;
  EventTarget.prototype.addEventListener = function (type, listener, options) {
    if (this === document && type === 'keydown' && /search(\.min)?\.js/.test(new Error().stack || '')) {
      window.__searchKeydown.push({ signal: options && options.signal ? options.signal : null, removed: false, listener });
    }
    return add.call(this, type, listener, options);
  };
  const remove = EventTarget.prototype.removeEventListener;
  EventTarget.prototype.removeEventListener = function (type, listener, options) {
    if (this === document && type === 'keydown') {
      for (const entry of window.__searchKeydown) if (entry.listener === listener) entry.removed = true;
    }
    return remove.call(this, type, listener, options);
  };
}

const activeKeydownListeners = page => page.evaluate(() =>
  window.__searchKeydown.filter(entry => !entry.removed && !(entry.signal && entry.signal.aborted)).length);

async function open(context) {
  const page = await context.newPage();
  await page.addInitScript(instrumentKeydownListeners);
  page.on('pageerror', error => errors.push({ kind: 'pageerror', message: error.message }));
  page.on('console', message => { if (message.type() === 'error') errors.push({ kind: 'console', message: message.text() }); });
  await page.goto(fixture.url, { waitUntil: 'networkidle' });
  await page.waitForSelector(`${WIDGET}.elemacy-search-form--skin-full_screen`);

  return page;
}

/** Where focus is: the id and class of the active element, and whether it is inside the dialog. */
const focusState = page => page.evaluate(widget => {
  const active = document.activeElement;
  const dialog = document.querySelector(`${widget} .elemacy-search-form__container`);

  return { id: active.id, cls: active.className, inside: dialog.contains(active) };
}, WIDGET);

const scenarios = {
  async 'Opened, the overlay is a modal dialog with an accessible name and focus starts in the search field'(context) {
    const page = await open(context);
    const dialog = page.locator(`${WIDGET} .elemacy-search-form__container`);
    const toggle = page.locator(`${WIDGET} .elemacy-search-form__toggle`);
    await toggle.click();
    await page.waitForSelector(`${WIDGET}.is-open`);

    assert.equal(await dialog.getAttribute('role'), 'dialog');
    assert.equal(await dialog.getAttribute('aria-modal'), 'true');
    assert.ok((await dialog.getAttribute('aria-label') || '').trim() !== '', 'The dialog has an accessible name.');
    assert.equal(await toggle.getAttribute('aria-expanded'), 'true');
    await page.waitForFunction(widget => document.activeElement === document.querySelector(`${widget} .elemacy-search-form__input`), WIDGET);
    await page.close();
  },

  async 'Tab and Shift+Tab cycle between the search field and the close control and never reach the page behind'(context) {
    const page = await open(context);
    await page.locator(`${WIDGET} .elemacy-search-form__toggle`).click();
    await page.waitForFunction(widget => document.activeElement === document.querySelector(`${widget} .elemacy-search-form__input`), WIDGET);

    const visited = new Set();
    for (const key of ['Tab', 'Tab', 'Tab', 'Tab', 'Tab', 'Shift+Tab', 'Shift+Tab', 'Shift+Tab', 'Shift+Tab', 'Shift+Tab']) {
      await page.keyboard.press(key);
      const state = await focusState(page);
      assert.ok(state.inside, `${key} keeps focus inside the dialog (focus on #${state.id} .${state.cls}).`);
      assert.ok(!PAGE_BEHIND.includes(state.id), `${key} never reaches the page behind (#${state.id}).`);
      visited.add(/close/.test(state.cls) ? 'close' : /input/.test(state.cls) ? 'input' : state.cls);
    }
    assert.deepEqual([...visited].sort(), ['close', 'input'], 'Focus moves only between the field and the close control.');
    await page.close();
  },

  async 'Escape closes the overlay and returns focus to the search toggle'(context) {
    const page = await open(context);
    const toggle = page.locator(`${WIDGET} .elemacy-search-form__toggle`);
    await toggle.focus();
    await toggle.click();
    await page.waitForSelector(`${WIDGET}.is-open`);
    await page.waitForFunction(widget => document.activeElement === document.querySelector(`${widget} .elemacy-search-form__input`), WIDGET);

    await page.keyboard.press('Escape');
    await page.waitForSelector(`${WIDGET}:not(.is-open)`);
    assert.equal(await toggle.getAttribute('aria-expanded'), 'false');
    assert.equal(await page.evaluate(() => document.body.classList.contains('elemacy-search-form-is-open')), false, 'The page scroll lock is released.');
    assert.equal(await page.evaluate(widget => document.activeElement === document.querySelector(`${widget} .elemacy-search-form__toggle`), WIDGET), true,
      'Focus returns to the toggle.');
    assert.equal(await activeKeydownListeners(page), 0, 'Closing removes the page-level key listener.');
    await page.close();
  },

  async 'Under a theme that transitions every input property, Enter and a click focus the field at once, and every way out returns focus'(context) {
    const page = await open(context);
    // Hello Elementor's reset gives inputs "transition: all .3s", which also
    // delayed the visibility the field inherits.
    await page.addStyleTag({ content: 'input[type=search], textarea, [type=button], button { transition: all .3s; }' });
    const toggle = page.locator(`${WIDGET} .elemacy-search-form__toggle`);
    const inputFocused = () => page.evaluate(widget => document.activeElement === document.querySelector(`${widget} .elemacy-search-form__input`), WIDGET);
    const toggleFocused = () => page.evaluate(widget => document.activeElement === document.querySelector(`${widget} .elemacy-search-form__toggle`), WIDGET);
    const ways = {
      Escape: () => page.keyboard.press('Escape'),
      'the close button': () => page.locator(`${WIDGET} .elemacy-search-form__close`).click(),
      'a click outside': () => page.mouse.click(5, 5),
    };

    for (const [way, close] of Object.entries(ways)) {
      await toggle.focus();
      await page.keyboard.press('Enter');
      await page.waitForTimeout(60);
      assert.equal(await inputFocused(), true, `Enter puts focus in the field before ${way} (no wait for a fade).`);
      await page.keyboard.type('abc');
      assert.equal(await page.locator(`${WIDGET} .elemacy-search-form__input`).inputValue(), 'abc', 'Typing goes into the field.');
      await page.locator(`${WIDGET} .elemacy-search-form__input`).fill('');

      await close();
      await page.waitForSelector(`${WIDGET}:not(.is-open)`);
      assert.equal(await toggleFocused(), true, `${way} returns focus to the toggle.`);
    }

    await toggle.click();
    await page.waitForTimeout(60);
    assert.equal(await inputFocused(), true, 'A click on the toggle puts focus in the field too.');
    await page.close();
  },

  async 'Theme and kit button styles do not reach the toggle, close and submit buttons'(context) {
    const page = await open(context);
    // What Hello Elementor and Elementor's Theme Style > Buttons print.
    await page.addStyleTag({ content: `
      button { border: 1px solid #c36; color: #c36; background-color: transparent; text-transform: uppercase; }
      button:focus, button:hover { background-color: #c36; color: #fff; }
      body button { background-color: #eeeeee; color: #222222; box-shadow: 0 0 0 3px #222; }` });
    const look = selector => page.locator(selector).evaluate(element => {
      const style = getComputedStyle(element);
      const svg = element.querySelector('svg');
      return { background: style.backgroundColor, border: style.borderTopColor, shadow: style.boxShadow, transform: style.textTransform, icon: svg ? getComputedStyle(svg).fill : null };
    });
    const toggle = `${WIDGET} .elemacy-search-form__toggle`;
    const submit = '.elementor-element-sow0002 .elemacy-search-form__submit';
    const plain = state => {
      assert.equal(state.background, 'rgba(0, 0, 0, 0)', 'No theme background.');
      assert.equal(state.shadow, 'none');
      assert.equal(state.transform, 'none');
    };

    plain(await look(toggle));
    await page.hover(toggle);
    plain(await look(toggle));
    await page.focus(toggle);
    await page.mouse.move(0, 0);
    await page.waitForTimeout(400);
    plain(await look(toggle));

    await page.click(toggle);
    await page.waitForSelector(`${WIDGET}.is-open`);
    await page.hover(`${WIDGET} .elemacy-search-form__close`);
    await page.waitForTimeout(400);
    plain(await look(`${WIDGET} .elemacy-search-form__close`));
    await page.keyboard.press('Escape');

    const classic = await look(submit);
    assert.equal(classic.icon, 'rgb(255, 255, 255)', 'The classic icon stays white on its button.');
    assert.notEqual(classic.background, 'rgb(238, 238, 238)', 'The submit keeps its own background.');
    assert.equal(classic.shadow, 'none');
    await page.close();
  },

  async 'A widget re-rendered ten times leaves one Escape listener, not ten'(context) {
    const page = await open(context);
    await page.evaluate(widget => { window.__pristine = document.querySelector(widget).outerHTML; }, WIDGET);

    // The editor replaces the widget's element on every setting change and
    // Elementor attaches the handler to the new one; do the same ten times.
    for (let cycle = 0; cycle < 10; cycle++) {
      await page.evaluate(widget => {
        const template = document.createElement('template');
        template.innerHTML = window.__pristine;
        const fresh = template.content.firstElementChild;
        document.querySelector(widget).replaceWith(fresh);
        elementorFrontend.elementsHandler.runReadyTrigger(window.jQuery(fresh));
      }, WIDGET);
    }

    const toggle = page.locator(`${WIDGET} .elemacy-search-form__toggle`);
    await toggle.click();
    await page.waitForSelector(`${WIDGET}.is-open`);
    assert.equal(await activeKeydownListeners(page), 1, 'Exactly one keydown listener is active for the widget while it is open.');

    await page.keyboard.press('Escape');
    await page.waitForSelector(`${WIDGET}:not(.is-open)`);
    assert.equal(await activeKeydownListeners(page), 0, 'None remain after Escape.');

    // Reopening still works once, and one more Escape still closes it.
    await toggle.click();
    await page.waitForSelector(`${WIDGET}.is-open`);
    assert.equal(await activeKeydownListeners(page), 1, 'Reopening adds one listener, not a second.');
    await page.keyboard.press('Escape');
    await page.waitForSelector(`${WIDGET}:not(.is-open)`);
    await page.close();
  },
};

try {
  fixture = JSON.parse(phpRun(FIXTURE, 'create'));
  server = await startServer();
  browser = await chromium.launch(process.env.ELEMACY_CHROMIUM ? { executablePath: process.env.ELEMACY_CHROMIUM } : {});

  for (const [name, scenario] of Object.entries(scenarios)) {
    const context = await browser.newContext({ baseURL: base.href, viewport: { width: 1280, height: 800 } });
    try {
      await scenario(context);
      results.push(`PASS: ${name}`);
    } catch (error) {
      process.exitCode = 1;
      results.push(`FAIL: ${name}: ${error.stack || error.message}`);
    } finally {
      await context.close();
    }
  }

  const unexpected = errors.filter(error => !/Failed to load resource|favicon/.test(error.message));
  if (unexpected.length) {
    process.exitCode = 1;
    results.push(`FAIL: unexpected browser errors: ${JSON.stringify(unexpected.slice(0, 5))}`);
  } else {
    results.push('PASS: no unexpected browser JavaScript or console errors');
  }
} catch (error) {
  process.exitCode = 1;
  results.push(`FAIL: ${error.stack || error.message}`);
} finally {
  if (browser) await browser.close();
  if (server) await server.stop();
  if (fixture) {
    try {
      phpRun(FIXTURE, 'cleanup', fixture.manifest);
      results.push('PASS: browser fixture removed');
    } catch (error) {
      process.exitCode = 1;
      results.push(`FAIL: fixture cleanup: ${error.message}`);
    }
  }
  writeFileSync(report, JSON.stringify({ results, errors }, null, 2) + '\n', { mode: 0o600 });
  console.log(results.join('\n'));
  console.log(`Report: ${report}`);
}
