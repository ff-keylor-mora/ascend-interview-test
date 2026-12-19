import { expect, test } from '@playwright/test';
import { expectNoHorizontalScroll } from './helpers';

test.describe('public page', () => {
    test('shows status, both lists and the week without logging in', async ({ page }) => {
        await page.goto('/');

        await expect(page.getByRole('heading', { level: 1, name: 'Hope Community Food Pantry' })).toBeVisible();
        await expect(page.getByText(/^(Open now|Closed now)$/)).toBeVisible();
        await expect(page.getByRole('heading', { name: /What we need/ })).toBeVisible();
        await expect(page.locator('#need').getByText('Peanut butter')).toBeVisible();
        await expect(page.locator('#dont-need').getByText('Glass jars')).toBeVisible();
        await expect(
            page.getByRole('table', { name: 'Opening hours for the next 7 days' }).getByRole('row'),
        ).toHaveCount(8);
        await expect(page.getByText('Holiday food drive')).toBeVisible();
    });

    test('fits the screen without sideways scrolling', async ({ page }) => {
        await page.goto('/');
        await expectNoHorizontalScroll(page);
    });

    test('jump links take you to each section', async ({ page }) => {
        await page.goto('/');
        await page.getByRole('navigation', { name: 'On this page' }).getByRole('link', { name: 'Hours' }).click();
        await expect(page).toHaveURL(/#hours$/);
    });

    test('works with JavaScript turned off', async ({ browser }) => {
        const context = await browser.newContext({ javaScriptEnabled: false });
        const page = await context.newPage();
        await page.goto('/');

        await expect(page.locator('#need').getByText('Rice')).toBeVisible();
        await expect(page.getByText(/^(Open now|Closed now)$/)).toBeVisible();
        await context.close();
    });
});
