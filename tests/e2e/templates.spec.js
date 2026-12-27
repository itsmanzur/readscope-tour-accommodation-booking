// @ts-check
const { test, expect } = require('@playwright/test');
const { pluginViolations } = require('./helpers');

// The template library: put a design on the site, look at its pages, take it away again.
const user = process.env.E2E_ADMIN_USER || (process.env.CI ? 'admin' : '');
const pass = process.env.E2E_ADMIN_PASS || (process.env.CI ? 'password' : '');

test.describe('ready-made websites', () => {
    test.skip(!user, 'no admin test account configured');
    test.setTimeout(180000);

    test.beforeEach(async ({ page }) => {
        await page.goto('/wp-login.php');
        await page.fill('#user_login', user);
        await page.fill('#user_pass', pass);
        await page.click('#wp-submit');
        await page.waitForURL(/wp-admin/);
    });

    test.afterEach(async ({ page }) => {
        // Leave the site as it was, also when a check failed.
        await page.goto('/wp-admin/admin.php?page=readscope-templates');
        const remove = page.locator('[data-remove-design]');
        if (await remove.count()) {
            page.once('dialog', (dialog) => dialog.accept());
            await remove.first().click();
            await expect(page.locator('.readscope-design.is-active')).toHaveCount(0, { timeout: 60000 });
        }
    });

    for (const slug of ['operator', 'hotel', 'daytours']) {
        test(`${slug}: installs, reads well on a phone and is accessible`, async ({ page }) => {
            await page.goto('/wp-admin/admin.php?page=readscope-templates');
            await page.click(`[data-use-design="${slug}"]`);
            await page.click('dialog [type=submit]');
            await expect(page.locator('.readscope-design.is-active')).toHaveCount(1, { timeout: 90000 });

            await page.goto('/');
            await expect(page.locator('.rs-tpl h1')).toHaveCount(1);
            const links = await page.locator(`.rs-tpl-${slug} a[href]`).evaluateAll((all) => all.map((a) => a.href.split('#')[0]));
            const pages = [...new Set(links)].filter((url) => new URL(url).origin === new URL(page.url()).origin);
            expect(pages.length).toBeGreaterThan(2);

            await page.setViewportSize({ width: 390, height: 844 });
            for (const url of ['/', ...pages]) {
                const response = await page.goto(url);
                expect(response && response.status(), url).toBeLessThan(400);
                await page.waitForLoadState('networkidle');
                const wider = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
                expect(wider, `${url} is wider than the screen`).toBeLessThanOrEqual(0);
                expect(await pluginViolations(page), url).toEqual([]);
            }
        });
    }
});
