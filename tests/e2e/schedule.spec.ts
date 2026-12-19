import { expect, test } from '@playwright/test';
import { login } from './helpers';

test('closing the pantry today shows on the public page', async ({ page, context }, testInfo) => {
    const note = `Closed today (${testInfo.project.name})`;

    await login(page);
    await page.goto('/admin/schedule');

    // Today is the default date; "Closed all day" is the default choice.
    await page.getByLabel('Note for the public page (optional)').fill(note);
    await page.getByRole('button', { name: 'Save date' }).click();
    await expect(page.getByText(/^Saved special hours for /)).toBeVisible();

    const visitor = await context.newPage();
    await visitor.goto('/');
    await expect(visitor.getByText('Closed now')).toBeVisible();
    await expect(visitor.locator('[data-section="status"]')).toContainText(note);

    // Clean up: the weekly schedule applies again.
    await page
        .getByRole('button', { name: /^Remove special hours for / })
        .first()
        .click();
    await page.getByRole('button', { name: 'Remove', exact: true }).click();
    await expect(page.getByText(/The weekly schedule applies again/)).toBeVisible();
});

test('the weekly editor rejects overlapping shifts', async ({ page }) => {
    await login(page);
    await page.goto('/admin/schedule');

    const monday = page.getByRole('listitem').filter({ has: page.getByRole('heading', { name: 'Monday' }) });
    await monday.getByRole('button', { name: /Add shift/ }).click();
    await monday.getByRole('button', { name: /Add shift/ }).click();
    await monday.getByLabel('Opens').nth(1).fill('10:00');
    await page.getByRole('button', { name: 'Save weekly schedule' }).click();

    await expect(monday.getByRole('alert')).toHaveText('This shift overlaps another shift on the same day.');
});
