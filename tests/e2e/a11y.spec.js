// @ts-check
const { test, expect } = require('@playwright/test');
const { TOUR, pluginViolations } = require('./helpers');

// Roadmap 1.2.0 exit gate: no WCAG 2.2 AA violations from axe-core in plugin markup.
const pages = {
    'single tour': TOUR,
    'tours archive': '/tours/',
    'hotels archive': '/hotels/',
    'destination list': '/destination/bali/',
    'shortcode listing': '/e2e-listing/',
    'booking lookup': '/e2e-lookup/',
};

for (const [name, path] of Object.entries(pages)) {
    test(`axe: ${name} has no WCAG 2.2 AA violations`, async ({ page }) => {
        const response = await page.goto(path);
        expect(response && response.status(), `${path} should load`).toBeLessThan(400);
        await page.waitForLoadState('networkidle');
        expect(await pluginViolations(page)).toEqual([]);
    });
}

test('axe: single hotel has no WCAG 2.2 AA violations', async ({ page }) => {
    await page.goto('/hotels/');
    const link = page.locator('.readscope-card-title a, .readscope-hotel-card a[href*="/hotels/"]').first();
    await page.goto(/** @type {string} */ (await link.getAttribute('href')));
    await page.waitForLoadState('networkidle');
    expect(await pluginViolations(page)).toEqual([]);
});

test('axe: booking panel with checkout step open', async ({ page }) => {
    const { firstOpenDay } = require('./helpers');
    await page.goto(TOUR);
    await (await firstOpenDay(page)).click();
    await expect(page.locator('#readscope-submit-btn')).toBeVisible();
    // Stale prices are faded on purpose while a new quote loads; check the settled panel.
    await expect(page.locator('.price-breakdown-box.is-calculating')).toHaveCount(0);
    expect(await pluginViolations(page)).toEqual([]);
});
