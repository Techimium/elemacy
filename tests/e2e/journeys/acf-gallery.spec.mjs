import { test, expect } from '../shared/fixtures.mjs';
import { readyEditor, addWidget, saveEditor } from '../shared/editor.mjs';
import { seedAcfGalleryPage } from '../shared/seed.mjs';

// The ACF gallery widget keeps the ACF field's name in its own gallery_field setting; Elementor's
// wp_gallery (the picked images) is not used for it any more.
const WIDGET = '.elementor-widget-elemacy-acf-gallery';

const savedSettings = page => page.evaluate(type => {
  const find = elements => {
    for (const element of elements) {
      if (element.widgetType === type) return element.settings;
      const inner = find(element.elements || []);
      if (inner) return inner;
    }
    return null;
  };
  return find(window.elementor.elements.toJSON({ remove: ['default'] }));
}, 'elemacy-acf-gallery');

test('elemacy:journey:widget:acf-gallery @widgets @acf-pro', async ({ page, author, browser, checkpoint }) => {
  // ACF Free has no gallery field type: the field, its images and the page need ACF Pro.
  const seeded = seedAcfGalleryPage(author.manifest);
  test.skip(Boolean(seeded.skip), seeded.skip || '');

  await page.goto(seeded.page.edit);
  let frame = await addWidget(page, 'ACF Gallery', WIDGET);
  await frame.locator(WIDGET).click();
  const field = page.locator('[data-setting="gallery_field"]');
  await expect(field, 'The field name is its own control, not the image picker').toBeVisible();
  await expect(page.locator('.elementor-control-wp_gallery')).toHaveCount(0);
  await field.fill('');
  await field.pressSequentially(seeded.field);
  await field.press('Tab');
  await expect(frame.locator(`${WIDGET} img`)).toHaveCount(3, { timeout: 15000 });
  await checkpoint('acf-gallery-authored');
  await saveEditor(page);

  await page.reload();
  frame = await readyEditor(page);
  await frame.locator(WIDGET).click();
  await expect(page.locator('[data-setting="gallery_field"]')).toHaveValue(seeded.field);
  const saved = await savedSettings(page);
  expect(saved, 'The reopened document holds the gallery').not.toBeNull();
  expect(saved.gallery_field).toBe(seeded.field);
  expect(JSON.stringify(saved), 'The ACF field name is not stored as the picked images').not.toContain('wp_gallery');
  await expect(frame.locator(`${WIDGET} img`)).toHaveCount(3);
  await checkpoint('acf-gallery-reopened');

  const guest = await browser.newContext();
  try {
    const visitor = await guest.newPage();
    await visitor.goto(seeded.page.url);
    const images = visitor.locator(`${WIDGET} img`);
    await expect(images, 'The ACF field\'s three images are rendered').toHaveCount(3);
    const sources = await images.evaluateAll(list => list.map(img => img.currentSrc || img.src));
    for (const name of seeded.filenames) {
      expect(sources.some(src => src.includes(name)), `${name} is rendered`).toBe(true);
    }
    await checkpoint('visitor-acf-gallery', visitor);
  } finally {
    await guest.close();
  }
});
