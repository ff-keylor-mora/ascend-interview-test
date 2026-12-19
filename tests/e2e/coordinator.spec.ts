import { expect, test } from '@playwright/test';
import { expectNoHorizontalScroll, login, uniqueName } from './helpers';

test('the coordinator updates the lists and the public page follows without a reload', async ({
    page,
    context,
}, testInfo) => {
    const product = uniqueName('Apples', testInfo);

    // The public page is already open on someone's phone.
    const visitor = await context.newPage();
    await visitor.goto('/');
    await expect(visitor.locator('#need')).not.toContainText(product);

    await login(page);
    await page.goto('/admin/needs');
    await expectNoHorizontalScroll(page);

    // Type a new product: it is created and added in one go.
    const search = page.getByRole('combobox', { name: 'Add a product' });
    await search.fill(product);
    await search.press('Enter');
    const toast = page.getByText(`Created “${product}” and added it to What we need.`);
    await expect(toast).toBeVisible();
    // Toasts sit in the bottom-right corner and go away by themselves.
    const toastBox = await toast.boundingBox();
    const viewport = page.viewportSize()!;
    expect(toastBox!.y).toBeGreaterThan(viewport.height / 2);
    await expect(toast).toBeHidden({ timeout: 8_000 });
    await expect(page.getByRole('list', { name: 'Products on this list' })).toContainText(product);

    // Live update (poll interval is 2 s in the e2e app).
    await expect(visitor.locator('#need')).toContainText(product, { timeout: 10_000 });

    // Moving it to the other list removes it from "need".
    await page.goto('/admin/dont-need');
    await search.fill(product.toUpperCase());
    await search.press('Enter');
    await expect(page.getByText(`Moved “${product}” from What we need to What we don’t need.`)).toBeVisible();
    await expect(visitor.locator('#dont-need')).toContainText(product, { timeout: 10_000 });
    await expect(visitor.locator('#need')).not.toContainText(product);

    // Unchecking hides it from the public page.
    await page.getByRole('checkbox', { name: product }).uncheck();
    await expect(page.getByText(`“${product}” is hidden from the public page.`)).toBeVisible();
    await expect(visitor.locator('#dont-need')).not.toContainText(product, { timeout: 10_000 });

    // Deleting the product (from Products) cleans up.
    await page.goto('/admin/products');
    await page.getByRole('searchbox', { name: 'Search products' }).fill(product);
    await page.getByRole('button', { name: `Delete ${product}` }).click();
    await page.getByRole('button', { name: 'Delete product' }).click();
    await expect(page.getByText(`Deleted “${product}” and removed it from What we don’t need.`)).toBeVisible();
});

test('the products page rejects duplicates', async ({ page }) => {
    await login(page);
    await page.goto('/admin/products');
    await page.getByLabel('Add a product').fill('  peanut   BUTTER ');
    await page.getByRole('button', { name: 'Add', exact: true }).click();
    await expect(page.getByRole('alert')).toHaveText('“Peanut BUTTER” is already in the product list.');
});
