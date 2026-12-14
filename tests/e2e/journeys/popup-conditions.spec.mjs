import { test, expect } from '../shared/fixtures.mjs';
import { fixture } from '../shared/environment.mjs';
import { openCreateDialog, editSettings, openPopupSettings, enableCloseButton, visitor, popupRoot, isOpen } from '../shared/popups.mjs';
import { addHeading, saveEditor } from '../shared/editor.mjs';

// Conditions are applied on the server, so a page that does not match must not contain the popup at all.
// Display Conditions are chosen in the popup dialog's Conditions tab. A row is: "Show on" / "Hide on", then a
// condition, then (for a specific post or page) the post to search for.
async function addCondition(page, dialog, { operator = 'Show on', condition, option, value }) {
  await dialog.getByRole('button', { name: '+ Add Condition' }).click();
  const row = dialog.getByRole('combobox', { name: 'Condition', exact: true }).filter({ hasText: 'Select condition…' }).last();
  await row.click();
  await page.getByRole('option', { name: option ?? condition, exact: true }).click();
  if (operator !== 'Show on') {
    await dialog.getByRole('combobox', { name: 'Show or hide', exact: true }).last().click();
    await page.getByRole('option', { name: operator, exact: true }).click();
  }
  if (value) {
    // The post picker is a button until it is opened, then a search field.
    await dialog.getByRole('tabpanel').locator('[aria-haspopup="listbox"]').last().click();
    await dialog.getByRole('combobox', { name: 'Search for a value', exact: true }).fill(value);
    await page.getByRole('option', { name: value, exact: true }).click();
  }
}

// Creates a published Floating Element popup whose Display Conditions are added in the create dialog, then gives it
// content, turns its close button on and saves it, as publishedPopup does.
async function publishedWithConditions(page, { title, conditions }) {
  const dialog = await openCreateDialog(page, { title, type: 'Floating Element' });
  await dialog.getByRole('tab', { name: 'Conditions', exact: true }).click();
  for (const condition of conditions) await addCondition(page, dialog, condition);
  await dialog.getByRole('button', { name: 'Create & Edit with Elementor', exact: true }).click();
  await page.waitForURL(url => url.searchParams.get('action') === 'elementor');
  const id = new URL(page.url()).searchParams.get('post');
  await addHeading(page, `Conditions popup ${title}`);
  await openPopupSettings(page);
  await enableCloseButton(page);
  await saveEditor(page);
  return id;
}

test('elemacy-pro:journey:condition:specific_page_only @popups @pro', async ({ page, author, browser }) => {
  const { page: host } = fixture('seed-host-page', author.manifest);
  const title = `Only the host page ${author.user}`;
  const id = await publishedWithConditions(page, {
    title,
    conditions: [{ condition: 'Specific Post / Page', option: /^Specific Post \/ Page/, value: host.title }],
  });

  const dialog = await editSettings(page, title, 'Conditions');
  await expect(dialog.getByRole('combobox', { name: 'Condition', exact: true }).filter({ hasText: /^Specific Post \/ Page/ }), 'The condition is kept after reopening').toBeVisible();
  await expect(dialog.getByRole('combobox', { name: 'Show or hide', exact: true }), 'The row shows on the page').toContainText('Show on');
  await expect(dialog.getByRole('tabpanel'), 'The chosen post is kept').toContainText(host.title);

  const guest = await visitor(browser);
  try {
    await guest.page.goto(host.url);
    await expect.poll(() => isOpen(guest.page, id), { message: 'It shows on the configured page', timeout: 8000 }).toBe(true);

    await guest.page.goto(new URL('/', page.url()).href);
    await expect(popupRoot(guest.page, id), 'It is not delivered to the home page').toHaveCount(0);
  } finally { await guest.context.close(); }
});

test('elemacy-pro:journey:condition:entire_site_except_page @popups @pro', async ({ page, author, browser }) => {
  const { page: host } = fixture('seed-host-page', author.manifest);
  const title = `Everywhere but the host page ${author.user}`;
  const id = await publishedWithConditions(page, {
    title,
    conditions: [
      { condition: 'Entire Site' },
      { operator: 'Hide on', condition: 'Specific Post / Page', option: /^Specific Post \/ Page/, value: host.title },
    ],
  });

  const dialog = await editSettings(page, title, 'Conditions');
  await expect(dialog.getByRole('combobox', { name: 'Condition', exact: true }).filter({ hasText: 'Entire Site' }), 'Entire site is kept after reopening').toBeVisible();
  await expect(dialog.getByRole('combobox', { name: 'Condition', exact: true }).filter({ hasText: /^Specific Post \/ Page/ })).toBeVisible();
  await expect(dialog.getByRole('combobox', { name: 'Show or hide', exact: true }).last(), 'The post row hides').toContainText('Hide on');
  await expect(dialog.getByRole('tabpanel'), 'The excluded post is kept').toContainText(host.title);

  const guest = await visitor(browser);
  try {
    await guest.page.goto(new URL('/', page.url()).href);
    await expect.poll(() => isOpen(guest.page, id), { message: 'It shows on the home page', timeout: 8000 }).toBe(true);

    await guest.page.goto(host.url);
    await expect(popupRoot(guest.page, id), 'It is not delivered to the excluded page').toHaveCount(0);
  } finally { await guest.context.close(); }
});
