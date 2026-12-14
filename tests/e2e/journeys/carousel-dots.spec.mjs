import { test, expect } from '../shared/fixtures.mjs';
import { fixture } from '../shared/environment.mjs';
import { readyEditor, addWidget, saveEditor } from '../shared/editor.mjs';
import { createTemplate } from '../shared/templates.mjs';

// The Pagination (dots) style controls of the carousels are saved as dots_size, dots_alignment,
// dots_offset, dots_color and dots_active_color (section_dots_style). They were pagination_* before.
const WIDGET = '.elementor-widget-elemacy-post-carousel';
const DOT_SETTINGS = ['dots_size', 'dots_color', 'dots_active_color'];
const OLD_SETTINGS = ['pagination_size', 'pagination_alignment', 'pagination_offset', 'pagination_color', 'pagination_active_color'];

/** The saved settings of the first widget of a type in the open document, as Elementor would save them. */
const savedSettings = (page, widgetType) => page.evaluate(type => {
  const find = elements => {
    for (const element of elements) {
      if (element.widgetType === type) return element.settings;
      const inner = find(element.elements || []);
      if (inner) return inner;
    }
    return null;
  };
  return find(window.elementor.elements.toJSON({ remove: ['default'] }));
}, widgetType);

async function openDotsSection(page, frame) {
  await frame.locator(WIDGET).click();
  await page.locator('.elementor-tab-control-style').click();
  const section = page.locator('.elementor-control-section_dots_style');
  await expect(section, 'The Pagination style section keeps its new key').toBeVisible();
  if (!(await page.locator('.elementor-control-dots_size').isVisible())) await section.click();
  await expect(page.locator('.elementor-control-dots_size')).toBeVisible();
}

async function pickColor(page, control, hex) {
  await page.locator(`.elementor-control-${control} .pcr-button`).click();
  const input = page.locator('.pcr-app.visible .pcr-result');
  await expect(input).toBeVisible();
  await input.fill(hex);
  await input.press('Enter');
  // Escape would deselect the widget in the editor; close the picker by clicking the control's own label.
  await page.locator(`.elementor-control-${control} .elementor-control-title`).click();
}

test('elemacy:journey:widget:carousel-dots @widgets', async ({ page, author, browser, checkpoint }) => {
  // More posts than the slides on screen: a carousel whose slides all fit has no dots.
  fixture('seed-posts', author.manifest, 4);
  await createTemplate(page, { title: `Journey carousel dots ${author.user}`, type: 'Header', edit: true });

  let frame = await addWidget(page, 'Post Carousel', WIDGET);
  await openDotsSection(page, frame);
  const size = page.locator('.elementor-control-dots_size input[type="number"]');
  await size.fill('18');
  await size.press('Tab');
  await pickColor(page, 'dots_color', '#ff0000');
  await pickColor(page, 'dots_active_color', '#0000ff');
  await checkpoint('dots-authored');
  await saveEditor(page);

  await page.reload();
  frame = await readyEditor(page);
  await openDotsSection(page, frame);
  await expect(page.locator('.elementor-control-dots_size input[type="number"]')).toHaveValue('18');
  const saved = await savedSettings(page, 'elemacy-post-carousel');
  expect(saved, 'The reopened document holds the carousel').not.toBeNull();
  for (const key of DOT_SETTINGS) expect(saved, `${key} persists under its new key`).toHaveProperty(key);
  expect(saved.dots_size.size).toBe(18);
  expect(saved.dots_color.toLowerCase()).toMatch(/^#ff0000/);
  expect(saved.dots_active_color.toLowerCase()).toMatch(/^#0000ff/);
  for (const key of OLD_SETTINGS) expect(saved, `${key} is no longer saved`).not.toHaveProperty(key);
  await checkpoint('dots-reopened');

  const guest = await browser.newContext();
  try {
    const visitor = await guest.newPage();
    await visitor.goto(new URL('/', page.url()).href);
    const bullets = visitor.locator(`${WIDGET} .swiper-pagination-bullet`);
    await expect(bullets.first()).toBeVisible({ timeout: 15000 });
    const plain = visitor.locator(`${WIDGET} .swiper-pagination-bullet:not(.swiper-pagination-bullet-active)`);
    const style = locator => locator.evaluate(el => { const s = getComputedStyle(el); return { width: s.width, height: s.height, background: s.backgroundColor }; });
    const active = await style(visitor.locator(`${WIDGET} .swiper-pagination-bullet-active`));
    expect(active, 'The active dot takes the Active Color and the Size').toEqual({ width: '18px', height: '18px', background: 'rgb(0, 0, 255)' });
    if (await plain.count()) {
      expect(await style(plain.first()), 'The other dots take Color and Size').toEqual({ width: '18px', height: '18px', background: 'rgb(255, 0, 0)' });
    }
    await checkpoint('visitor-dots', visitor);
  } finally {
    await guest.close();
  }
});
