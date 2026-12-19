import { defineConfig, devices } from '@playwright/test';

/**
 * Runs inside the Playwright container (`make e2e`) against the isolated
 * `app-e2e` service, which has its own freshly seeded SQLite database.
 */
export default defineConfig({
    testDir: 'tests/e2e',
    fullyParallel: false,
    workers: 1, // tests share one database
    forbidOnly: !!process.env.CI,
    retries: process.env.CI ? 1 : 0,
    reporter: [['list'], ['html', { open: 'never', outputFolder: 'playwright-report' }]],
    use: {
        baseURL: process.env.E2E_BASE_URL ?? 'http://localhost:8001',
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
    },
    projects: [
        {
            name: 'mobile-320',
            use: {
                ...devices['iPhone SE'],
                browserName: 'chromium',
                viewport: { width: 320, height: 568 },
                defaultBrowserType: 'chromium',
            },
        },
        {
            name: 'desktop',
            use: { ...devices['Desktop Chrome'], viewport: { width: 1280, height: 800 } },
        },
    ],
});
