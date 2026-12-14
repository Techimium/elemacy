import { test, expect } from '../shared/fixtures.mjs';
import { readyEditor, addWidget, saveEditor } from '../shared/editor.mjs';
import { seedElementorPage } from '../shared/seed.mjs';

// Form Builder's Column Width is a responsive control under the same saved key (width). A device value goes
// out through Elementor's `{{WRAPPER}} {{CURRENT_ITEM}}` rule on the row's elementor-repeater-item-<id>
// class; a form saved with only `width` keeps that width on every device.
const WIDGET = '.elementor-widget-elemacy-form';
const DEVICES = { desktop: { width: 1280, height: 900 }, tablet: { width: 820, height: 900 }, mobile: { width: 390, height: 800 } };

const fieldRow = (id, label) => ({ _id: id, custom_id: label.toLowerCase(), label, type: 'text' });
const formPage = (rows, widgetId) => [{
  id: 'jfc0001', elType: 'container', settings: {}, elements: [{
    id: widgetId, elType: 'widget', widgetType: 'elemacy-form', elements: [],
    settings: { form_fields: rows, button_text: 'Send' },
  }],
}];

/** Boxes of the form and of the given rows' fields, as a visitor's browser lays them out. */
const layout = (page, rowIds) => page.evaluate(ids => {
  const box = element => { const r = element.getBoundingClientRect(); return { left: r.left, right: r.right, top: r.top, bottom: r.bottom, width: r.width }; };
  const form = document.querySelector('.elementor-widget-elemacy-form .elemacy-form');
  return { form: box(form), fields: ids.map(id => {
    const field = form.querySelector('.elementor-repeater-item-' + id);
    return field ? box(field) : null;
  }) };
}, rowIds);

const sideBySide = (a, b) => Math.abs(a.top - b.top) < 2 && b.left >= a.right - 1;
const stacked = (a, b) => b.top >= a.bottom - 1 && Math.abs(a.left - b.left) < 2;
const ratio = (field, form) => field.width / form.width;

/** Opens a repeater row of the Form's Form Fields control and returns its controls. */
async function openRow(page, index) {
  const row = page.locator('.elementor-control-form_fields .elementor-repeater-fields').nth(index);
  await row.locator('.elementor-repeater-row-item-title').click();
  const controls = row.locator('.elementor-repeater-row-controls');
  await expect(controls).toBeVisible();
  return { row, controls };
}

/** Switches the editor to a device through the Column Width control's own switcher. */
async function switchDevice(page, row, device) {
  const switchers = row.locator('.elementor-control-width .elementor-control-responsive-switchers');
  await switchers.locator('.elementor-responsive-switcher').filter({ visible: true }).first().click();
  await switchers.locator(`.elementor-responsive-switcher-${device}`).click();
  await expect(page.locator('body')).toHaveClass(new RegExp(`elementor-device-${device}`));
}

const savedRows = page => page.evaluate(() => {
  const find = elements => {
    for (const element of elements) {
      if (element.widgetType === 'elemacy-form') return element.settings.form_fields;
      const inner = find(element.elements || []);
      if (inner) return inner;
    }
    return null;
  };
  return find(window.elementor.elements.toJSON({ remove: ['default'] }));
});

test('elemacy:journey:widget:form-column-width-devices @widgets @forms', async ({ page, author, browser, checkpoint }) => {
  const rows = [fieldRow('jfrow01', 'First'), fieldRow('jfrow02', 'Second')];
  const seeded = seedElementorPage(author.manifest, formPage(rows, 'jfw0001'));

  await page.goto(seeded.edit);
  let frame = await readyEditor(page);
  await frame.locator(WIDGET).click();
  // Desktop 50% on both fields, then 100% on the phone, each in the row's own Column Width control.
  for (const index of [0, 1]) {
    const { controls } = await openRow(page, index);
    await controls.locator('select[data-setting="width"]').selectOption('50');
  }
  const first = await openRow(page, 0);
  await switchDevice(page, first.row, 'mobile');
  for (const index of [0, 1]) {
    const { controls } = index === 0 ? first : await openRow(page, 1);
    await controls.locator('select[data-setting="width_mobile"]').selectOption('100');
  }
  await checkpoint('widths-authored');
  await saveEditor(page);

  await page.reload();
  frame = await readyEditor(page);
  const saved = await savedRows(page);
  expect(saved, 'The reopened form keeps both fields').toHaveLength(2);
  for (const row of saved) {
    expect(row.width, 'The desktop width keeps its original saved key').toBe('50');
    expect(row.width_mobile, 'The phone width is its own device value').toBe('100');
  }
  await checkpoint('widths-reopened');

  const guest = await browser.newContext();
  try {
    const visitor = await guest.newPage();
    await visitor.setViewportSize(DEVICES.desktop);
    await visitor.goto(seeded.url);
    await expect(visitor.locator('.elemacy-form')).toBeVisible();
    let boxes = await layout(visitor, ['jfrow01', 'jfrow02']);
    expect(boxes.fields.every(Boolean), 'FormRenderer adds elementor-repeater-item-<id> to each field').toBe(true);
    expect(sideBySide(boxes.fields[0], boxes.fields[1]), 'Two 50% fields sit side by side on desktop').toBe(true);
    await checkpoint('visitor-desktop', visitor);

    await visitor.setViewportSize(DEVICES.mobile);
    await expect.poll(async () => {
      const { fields } = await layout(visitor, ['jfrow01', 'jfrow02']);
      return stacked(fields[0], fields[1]);
    }, { message: 'They stack on a phone', timeout: 5000 }).toBe(true);
    boxes = await layout(visitor, ['jfrow01', 'jfrow02']);
    expect(stacked(boxes.fields[0], boxes.fields[1]), 'They stack on a phone').toBe(true);
    expect(ratio(boxes.fields[0], boxes.form), 'and are full width there').toBeGreaterThan(0.98);
    await checkpoint('visitor-mobile', visitor);
  } finally {
    await guest.close();
  }
});

test('elemacy:journey:widget:form-column-width-saved-earlier @widgets @forms', async ({ page, author, browser, checkpoint }) => {
  // A form saved before the width was responsive has only `width: '50'`, no width_tablet or width_mobile.
  const rows = [{ ...fieldRow('jfold01', 'Old one'), width: '50' }, { ...fieldRow('jfold02', 'Old two'), width: '50' }];
  const seeded = seedElementorPage(author.manifest, formPage(rows, 'jfw0002'));

  const guest = await browser.newContext();
  try {
    const visitor = await guest.newPage();
    for (const [device, viewport] of Object.entries(DEVICES)) {
      await visitor.setViewportSize(viewport);
      await visitor.goto(seeded.url);
      await expect(visitor.locator('.elemacy-form')).toBeVisible();
      const boxes = await layout(visitor, ['jfold01', 'jfold02']);
      expect(boxes.fields.every(Boolean), `${device}: both fields render`).toBe(true);
      for (const box of boxes.fields) {
        expect(Math.abs(ratio(box, boxes.form) - 0.5), `${device}: a field saved at 50% stays 50% wide`).toBeLessThan(0.02);
      }
      expect(sideBySide(boxes.fields[0], boxes.fields[1]), `${device}: the two 50% fields share a row`).toBe(true);
      await checkpoint(`visitor-${device}`, visitor);
    }
  } finally {
    await guest.close();
  }
});
