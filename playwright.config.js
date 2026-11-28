// @ts-check
const { defineConfig, devices } = require('@playwright/test');

/**
 * End-to-end tests (roadmap 1.2.0). CI runs them against wp-env (http://localhost:8888).
 * Locally: E2E_BASE_URL=http://your-site npx playwright test  (add PW_CHANNEL=chrome to use installed Chrome).
 */
module.exports = defineConfig({
    testDir: './tests/e2e',
    timeout: 60000,
    expect: { timeout: 15000 },
    fullyParallel: false,
    workers: 1,
    retries: process.env.CI ? 1 : 0,
    reporter: process.env.CI ? [['list'], ['github'], ['html', { open: 'never', outputFolder: 'playwright-report' }]] : 'list',
    use: {
        baseURL: process.env.E2E_BASE_URL || 'http://localhost:8888',
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
        locale: 'en-US',
    },
    projects: [
        {
            name: 'chromium',
            use: { ...devices['Desktop Chrome'], channel: process.env.PW_CHANNEL || undefined },
        },
    ],
});
