// @ts-check
const { defineConfig, devices } = require('@playwright/test');

/**
 * Visual regression (roadmap 1.4.0): screenshots of the plugin's own blocks, compared with a saved baseline.
 *
 * Baselines depend on the machine, the theme and the data, so they are not committed. Take them from the code you
 * trust, change the code, then compare:
 *   E2E_BASE_URL=http://your-site npm run visual:update
 *   E2E_BASE_URL=http://your-site npm run visual
 * VISUAL_THEME names the active theme, so each theme keeps its own baseline.
 */
const theme = process.env.VISUAL_THEME || 'default';

module.exports = defineConfig({
    testDir: './tests/visual',
    snapshotPathTemplate: `{testDir}/__screenshots__/${theme}/{projectName}/{arg}{ext}`,
    outputDir: './test-results/visual',
    timeout: 90000,
    fullyParallel: false,
    workers: 1,
    reporter: process.env.CI ? [['list'], ['html', { open: 'never', outputFolder: `visual-report/${theme}` }]] : 'list',
    expect: {
        timeout: 20000,
        toHaveScreenshot: {
            animations: 'disabled',
            caret: 'hide',
            // Runs on one machine are identical; a few pixels of slack still catches a changed corner radius.
            maxDiffPixels: 20,
            stylePath: './tests/visual/screenshot.css',
        },
    },
    use: {
        baseURL: process.env.E2E_BASE_URL || 'http://localhost:8888',
        locale: 'en-US',
        timezoneId: 'UTC',
        // Coloured (LCD) smoothing differs from run to run in native form controls.
        launchOptions: { args: ['--disable-lcd-antialiasing', '--font-render-hinting=none'] },
    },
    projects: [
        { name: 'desktop', use: { ...devices['Desktop Chrome'], channel: process.env.PW_CHANNEL || undefined } },
        {
            name: 'mobile',
            use: {
                ...devices['Desktop Chrome'],
                viewport: { width: 375, height: 812 },
                channel: process.env.PW_CHANNEL || undefined,
            },
        },
    ],
});
