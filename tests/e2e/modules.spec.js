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
    await expect(wrap.locator('.counter-num')).toHaveText('0');
    expect(errors).toEqual([]);
});

test('reloaded filter results keep the count and saved hearts', async ({ page }) => {
    await page.goto('/e2e-filter/');
    const wrap = page.locator('.readscope-live-filter-wrapper');
    const hearts = wrap.locator('.readscope-live-results .readscope-wishlist-toggle');
    await expect(hearts.first()).toBeVisible();
    // Save every listed trip, so whichever cards come back must show a saved heart.
    const ids = await hearts.evaluateAll((all) => all.map((b) => Number(b.getAttribute('data-id'))));
    await page.evaluate((saved) => localStorage.setItem('readscope_traveler_wishlist', JSON.stringify(saved)), ids);
    await page.reload();

    const reply = page.waitForResponse((r) => r.url().includes('action=readscope_filter_items'));
    await wrap.locator('.readscope-btn-reset-filters').click();
    expect((await reply).status()).toBe(200);
    await expect(wrap.locator('.readscope-live-results')).toHaveCSS('opacity', '1');
    const count = await wrap.locator('.readscope-live-results .readscope-card').count();
    expect(count).toBeGreaterThan(0);
    await expect(wrap.locator('.counter-num')).toHaveText(String(count));
    await expect(wrap.locator('.readscope-live-results .readscope-wishlist-toggle.is-active')).toHaveCount(count);
});

test('the budget slider hides nothing until it is moved', async ({ page }) => {
    await page.goto('/e2e-filter/');
    const wrap = page.locator('.readscope-live-filter-wrapper');
    const cards = wrap.locator('.readscope-live-results .readscope-card');
    await expect(cards.first()).toBeVisible();
    const listed = await cards.count();
    const slider = wrap.locator('.readscope-filter-range');
    const max = String(await slider.getAttribute('max'));
    await expect(slider).toHaveValue(max);
    await expect(wrap.locator('.price-val-indicator')).toHaveText(max);

    const reload = async (act) => {
        const reply = page.waitForResponse((r) => r.url().includes('action=readscope_filter_items'));
        await act();
        const response = await reply;
        await expect(wrap.locator('.readscope-live-results')).toHaveCSS('opacity', '1');
        return new URL(response.url()).searchParams;
    };
    const reset = () => wrap.locator('.readscope-btn-reset-filters').click();

    expect((await reload(reset)).has('max_price')).toBe(false);
    await expect(cards).toHaveCount(listed);

    expect((await reload(() => slider.fill('50'))).get('max_price')).toBe('50');
    await expect.poll(() => cards.count()).toBeLessThan(listed);

    await reload(reset);
    await expect(slider).toHaveValue(max);
    await expect(cards).toHaveCount(listed);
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
