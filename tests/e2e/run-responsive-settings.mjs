/**
 * A setting offered per device applies on that device (openspec
 * widgets/responsive-settings): Form button alignment and Search size, every
 * option and one widget of each whose value differs per device, measured on
 * desktop, tablet and mobile.
 *
 * Fixture: tests/integration/responsive-settings-browser-fixture.php
 * Usage:   ELEMACY_TEST_ENV=<env> node run-responsive-settings.mjs
 */
import assert from 'node:assert/strict';
import { chromium } from 'playwright-core';
import { writeFileSync } from 'node:fs';
import { base, phpRun, reportPath, startServer } from './shared/native-site.mjs';

const FIXTURE = 'responsive-settings-browser-fixture.php';
const report = reportPath('responsive-settings-report.json');
const results = [];
const errors = [];
let fixture;
let server;
let browser;

const WIDTHS = { desktop: 1280, tablet: 800, mobile: 375 };
const SIZES = {
  xs: { height: 34, font: 12 },
  sm: { height: 40, font: 13 },
  md: { height: 50, font: 15 },
  lg: { height: 60, font: 17 },
  xl: { height: 72, font: 19 },
};

async function measure(context, read) {
  const page = await context.newPage();
  page.on('pageerror', error => errors.push({ kind: 'pageerror', message: error.message }));
  page.on('console', message => { if (message.type() === 'error') errors.push({ kind: 'console', message: message.text() }); });
  const measured = {};
  for (const [device, width] of Object.entries(WIDTHS)) {
    await page.setViewportSize({ width, height: 900 });
    await page.goto(fixture.url, { waitUntil: 'networkidle' });
    measured[device] = await page.evaluate(read);
  }
  await page.close();

  return measured;
}

/** Where each form's button sits in its row: start, center, end or stretch. */
const buttonPositions = () => Object.fromEntries([...document.querySelectorAll('[class*="rs-button-"]')].map(widget => {
  const row = widget.querySelector('.elemacy-form-field-submit');
  const { paddingLeft, paddingRight } = getComputedStyle(row);
  const outer = row.getBoundingClientRect();
  const button = widget.querySelector('.elemacy-form-button').getBoundingClientRect();
  const left = Math.round(button.left - outer.left - parseFloat(paddingLeft));
  const right = Math.round(outer.right - button.right - parseFloat(paddingRight));
  const position = left <= 1 && right <= 1 ? 'stretch'
    : Math.abs(left - right) <= 1 ? 'center'
      : left <= 1 ? 'start'
        : right <= 1 ? 'end' : `neither (${left}, ${right})`;

  return [[...widget.classList].find(name => name.startsWith('rs-button-')).replace('rs-button-', ''), position];
}));

const searchSizes = () => Object.fromEntries([...document.querySelectorAll('[class*="rs-size-"]')].map(widget => {
  const input = getComputedStyle(widget.querySelector('.elemacy-search-form__input'));

  return [[...widget.classList].find(name => name.startsWith('rs-size-')).replace('rs-size-', ''),
    { height: parseFloat(input.height), font: parseFloat(input.fontSize) }];
}));

const scenarios = {
  async 'Every button alignment holds on each device, and a per-device alignment applies on its device'(context) {
    const same = { start: 'start', center: 'center', end: 'end', stretch: 'stretch', default: 'stretch' };
    const measured = await measure(context, buttonPositions);

    assert.deepEqual(measured, {
      desktop: { ...same, devices: 'stretch' },
      tablet: { ...same, devices: 'center' },
      mobile: { ...same, devices: 'start' },
    });
  },

  async 'Every Search size holds on each device, and a per-device size applies on its device'(context) {
    const measured = await measure(context, searchSizes);

    assert.deepEqual(measured, {
      desktop: { ...SIZES, default: SIZES.md, devices: SIZES.md, minimal: SIZES.lg },
      tablet: { ...SIZES, default: SIZES.md, devices: SIZES.xs, minimal: SIZES.lg },
      mobile: { ...SIZES, default: SIZES.md, devices: SIZES.xl, minimal: SIZES.sm },
    });
  },
};

try {
  fixture = JSON.parse(phpRun(FIXTURE, 'create'));
  server = await startServer();
  browser = await chromium.launch(process.env.ELEMACY_CHROMIUM ? { executablePath: process.env.ELEMACY_CHROMIUM } : {});

  for (const [name, scenario] of Object.entries(scenarios)) {
    const context = await browser.newContext({ baseURL: base.href });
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
