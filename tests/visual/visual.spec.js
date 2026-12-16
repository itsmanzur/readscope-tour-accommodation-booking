// @ts-check
const { test, expect } = require('@playwright/test');

// Roadmap 1.4.0: what visitors see must not change by accident while the design is reworked.
// Needs the seed data (tests/e2e/seed.php). Only the plugin's blocks are shot, not the theme's header or menus.

// A month with no bookings, so calendars and "spots left" look the same whenever this runs.
const TODAY = new Date('2027-06-15T12:00:00Z');

const TOUR = '/tours/bali-tropical-beach-temple-explorer/';
const HOTEL = '/hotels/alpine-panorama-grand-lodge/';

test.beforeEach(async ({ page }) => {
    await page.clock.setFixedTime(TODAY);
});

/** Open a page and wait until photos, fonts and script-drawn parts have arrived. */
async function open(page, path) {
    const response = await page.goto(path);
    expect(response?.status(), `${path} must load`).toBe(200);
    await page.evaluate(async () => {
        const images = Array.from(document.images).filter((img) => img.getAttribute('src'));
        images.forEach((img) => (img.loading = 'eager'));
        await Promise.all(images.map((img) => img.decode().catch(() => {})));
        await document.fonts.ready;
    });
    await page.waitForLoadState('networkidle');
}

test('search bar', async ({ page }) => {
    await open(page, '/e2e-listing/');
    await expect(page.locator('.readscope-search-form').first()).toHaveScreenshot('search-bar.png');
});

test('search bar calendar', async ({ page }) => {
    await open(page, '/e2e-listing/');
    const form = page.locator('.readscope-search-form').first();
    await form.locator('.readscope-search-date-btn').click();
    const calendar = form.locator('.readscope-search-cal');
    await expect(calendar.locator('button:not([disabled])').nth(10)).toBeVisible();
    await page.waitForLoadState('networkidle');
    await page.mouse.move(0, 0);
    await expect(calendar).toHaveScreenshot('search-calendar.png');
});

test('tour and hotel cards', async ({ page }) => {
    await open(page, '/e2e-listing/');
    const grids = page.locator('.readscope-grid');
    await expect(grids.nth(0)).toHaveScreenshot('tour-cards.png');
    await expect(grids.nth(1)).toHaveScreenshot('hotel-cards.png');
});

test('live filter', async ({ page }) => {
    await open(page, '/e2e-filter/');
    const wrap = page.locator('.readscope-live-filter-wrapper');
    await expect(wrap.locator('.counter-num')).not.toHaveText('...');
    await expect(wrap).toHaveScreenshot('live-filter.png');
});

test('single tour', async ({ page }) => {
    await open(page, TOUR);
    await expect(page.locator('.readscope-cal-day:not([disabled])').first()).toBeVisible();
    await page.waitForLoadState('networkidle');
    await expect(page.locator('.readscope-container').first()).toHaveScreenshot('single-tour.png');
});

test('single hotel', async ({ page }) => {
    await open(page, HOTEL);
    await expect(page.locator('.readscope-container').first()).toHaveScreenshot('single-hotel.png');
});

test('booking lookup', async ({ page }) => {
    await open(page, '/e2e-lookup/');
    await expect(page.locator('.readscope-lookup-wrapper')).toHaveScreenshot('booking-lookup.png');
});
