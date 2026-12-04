// @ts-check
const { test, expect } = require('@playwright/test');
const { TOUR } = require('./helpers');

// Roadmap 1.3.0: the booking script is split into modules; each feature must still work where it appears.

/** Script errors thrown by the plugin's own files while the page is used (theme and core errors are not ours). */
function collectErrors(page) {
    const errors = [];
    page.on('pageerror', (e) => {
        if (/readscope|frontend-booking/.test(e.stack || '')) {
            errors.push(e.stack || e.message);
        }
    });
    return errors;
}

test('photo lightbox opens and closes on a tour page', async ({ page }) => {
    const errors = collectErrors(page);
    // Demo tours have no photos, so add one before the lightbox looks for them.
    await page.addInitScript(() => {
        document.addEventListener('DOMContentLoaded', () => {
            const box = document.createElement('div');
            box.className = 'readscope-gallery-item';
            box.innerHTML = '<img id="e2e-photo" width="200" height="120" alt="Photo" src="data:image/gif;base64,R0lGODlhAQABAAAAACw=">';
            document.body.prepend(box);
        });
    });
    await page.goto(TOUR);
    await page.locator('#e2e-photo').click();
    const overlay = page.locator('#readscope-lightbox-overlay');
    await expect(overlay).toHaveClass(/is-active/);
    await page.keyboard.press('Escape');
    await expect(overlay).not.toHaveClass(/is-active/);
    expect(errors).toEqual([]);
});

test('search bar calendar and traveler counter work', async ({ page }) => {
    const errors = collectErrors(page);
    await page.goto('/e2e-listing/');
    const form = page.locator('.readscope-search-form').first();
    await form.locator('.readscope-search-date-btn').click();
    await expect(form.locator('.readscope-search-cal')).toBeVisible();
    await page.keyboard.press('Escape');
    const named = form.locator('[name="readscope_guests"]');
    const before = Number(await named.inputValue());
    await form.locator('.readscope-guest-plus').click();
    await expect(named).toHaveValue(String(before + 1));
    expect(errors).toEqual([]);
});

test('live filter grid reloads results', async ({ page }) => {
    const errors = collectErrors(page);
    await page.goto('/e2e-filter/');
    const wrap = page.locator('.readscope-live-filter-wrapper');
    await expect(wrap.locator('.readscope-live-results .readscope-card').first()).toBeVisible();
    const reply = page.waitForResponse((r) => r.url().includes('action=readscope_filter_items'));
    await wrap.locator('input.readscope-filter-input').first().fill('zzzz-no-such-tour');
    expect((await reply).status()).toBe(200);
    await expect(wrap.locator('.readscope-live-results .readscope-card')).toHaveCount(0);
    expect(errors).toEqual([]);
});

test('a module the server did not queue is fetched for its markup', async ({ page }) => {
    const errors = collectErrors(page);
    // Markup that appears without any shortcode or template asking for the filters module.
    await page.addInitScript(() => {
        document.addEventListener('DOMContentLoaded', () => {
            const wrap = document.createElement('div');
            wrap.className = 'readscope-live-filter-wrapper';
            document.body.appendChild(wrap);
        });
    });
    const module = page.waitForRequest((r) => r.url().includes('assets/js/readscope-filters.js'));
    await page.goto('/e2e-lookup/');
    await module;
    await page.waitForLoadState('networkidle');
    expect(errors).toEqual([]);
});
