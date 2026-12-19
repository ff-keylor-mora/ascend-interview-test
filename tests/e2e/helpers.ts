import { expect, type Page, type TestInfo } from '@playwright/test';

export const ADMIN = { email: 'coordinator@pantry.local', password: 'pantry-demo-2026' };

export async function login(page: Page): Promise<void> {
    await page.goto('/admin/login');
    await page.getByLabel('Email').fill(ADMIN.email);
    await page.getByLabel('Password').fill(ADMIN.password);
    await page.getByRole('button', { name: 'Log in' }).click();
    await expect(page.getByRole('heading', { name: 'Welcome back' })).toBeVisible();
}

/** Names unique per project so mobile and desktop runs don't collide. */
export function uniqueName(base: string, testInfo: TestInfo): string {
    return `${base} ${testInfo.project.name} ${Date.now().toString(36)}`;
}

export async function expectNoHorizontalScroll(page: Page): Promise<void> {
    const overflow = await page.evaluate(
        () => document.documentElement.scrollWidth - document.documentElement.clientWidth,
    );
    expect(overflow, 'page is wider than the screen').toBeLessThanOrEqual(0);
}
