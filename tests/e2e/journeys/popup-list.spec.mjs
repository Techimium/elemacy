import { test, expect } from '../shared/fixtures.mjs';
import { openCreateDialog, popupsUrl } from '../shared/popups.mjs';
import { openTemplateSettings, templateCard } from '../shared/templates.mjs';

const fail = route => route.fulfill({ status: 500, contentType: 'application/json', body: '{"message":"fixture failure"}' });

test('elemacy:journey:popup:load-error @popups', async ({ page, author, checkpoint, diagnostics }) => {
  const title = `Journey load error ${author.user}`;
  // Match the requests whatever the permalink structure (`/wp-json/…` or `?rest_route=…`).
  const list = url => /\/elemacy\/v1\/popups(?:[?&]|$)/.test(decodeURIComponent(url.href));
  const single = url => /\/elemacy\/v1\/popups\/\d+(?:[?&]|$)/.test(decodeURIComponent(url.href));

  const dialog = await openCreateDialog(page, { title });
  await dialog.getByRole('button', { name: 'Create Popup', exact: true }).click();
  await expect(dialog).not.toBeVisible();

  await page.route(list, fail);
  await page.goto(popupsUrl, { waitUntil: 'domcontentloaded' });
  await page.reload();
  await expect(page.getByText('Popups could not be loaded', { exact: true })).toBeVisible();
  await expect(page.getByText('No Popups Yet', { exact: true }), 'A failed request is not shown as an empty list').toHaveCount(0);
  await checkpoint('list-error-shown');

  await page.unroute(list);
  await page.getByRole('button', { name: 'Try again', exact: true }).click();
  await expect(templateCard(page, title)).toBeVisible();
  await expect(page.getByText('Popups could not be loaded', { exact: true })).toHaveCount(0);
  await checkpoint('list-retried');

  await page.route(single, fail);
  const settings = await openTemplateSettings(page, title);
  await expect(settings.getByText('This popup could not be loaded', { exact: true }), 'A failed request is not an endless spinner').toBeVisible();
  await checkpoint('popup-error-shown');

  await page.unroute(single);
  await settings.getByRole('button', { name: 'Try again', exact: true }).click();
  await expect(settings.getByRole('textbox', { name: 'Title', exact: true })).toHaveValue(title);
  await checkpoint('popup-retried');

  // The 500s this journey staged are expected; any other browser failure still fails it.
  const staged = error => (error.type === 'http' && error.status === 500 && (list(new URL(error.url)) || single(new URL(error.url))))
    || (error.type === 'console' && error.message.includes('status of 500'));
  for (let i = diagnostics.length - 1; i >= 0; i--) {
    if (staged(diagnostics[i])) diagnostics.splice(i, 1);
  }
});
