// @ts-check
const { test, expect } = require('@playwright/test');
const { TOUR } = require('./helpers');

// Roadmap 1.3.0: responsive, prioritised images that do not shift the page. The seed gives every item a photo.

/** Total layout shift caused by Readscope elements while the page loads. */
async function pluginLayoutShift(page, path) {
    await page.addInitScript(() => {
        window.__shift = 0;
        window.__shifts = [];
        const describe = (s) => `${s.node && s.node.nodeName}.${(s.node && s.node.className) || ''} y${Math.round(s.previousRect.y)}>${Math.round(s.currentRect.y)} h${Math.round(s.previousRect.height)}>${Math.round(s.currentRect.height)}`;
        new PerformanceObserver((list) => {
            for (const entry of /** @type {any[]} */ (list.getEntries())) {
                // The theme's <main> carries a readscope class. When it moves as a whole, something above it
                // grew (the theme's header); anything moving inside it is still counted.
                const ours = (entry.sources || []).some((s) => s.node && s.node.nodeType === 1
                    && !s.node.classList.contains('readscope-block-main') && s.node.closest('[class*="readscope-"]:not(main)'));
                if (!entry.hadRecentInput && ours) {
                    window.__shift += entry.value;
                    window.__shifts.push(`${entry.value.toFixed(4)} at ${Math.round(entry.startTime)}ms: ${(entry.sources || []).map(describe).join(' | ')}`);
                }
            }
        }).observe({ type: 'layout-shift', buffered: true });
    });
    await page.goto(path);
    await page.waitForLoadState('networkidle');
    return page.evaluate(() => ({ total: window.__shift, entries: window.__shifts.join(' ;; ') }));
}

test('tour cover photo is responsive and fetched first', async ({ page }) => {
    await page.goto(TOUR);
    const cover = page.locator('.readscope-featured-banner .readscope-hero-img');
    await expect(cover).toHaveAttribute('fetchpriority', 'high');
    await expect(cover).not.toHaveAttribute('loading', 'lazy');
    await expect(cover).toHaveAttribute('srcset', /\s\d+w,/);
    await expect(cover).toHaveAttribute('sizes', /640px/);
    await expect(cover).toHaveAttribute('width', /^\d+$/);
    await expect(cover).toHaveAttribute('data-full-src', /readscope-e2e-photo[^-]*\.jpg$|\.(jpe?g|png|webp)$/);
});

test('card photos have srcset, dimensions and the card width', async ({ page }) => {
    await page.goto('/e2e-listing/');
    const images = page.locator('.readscope-card-thumb img');
    expect(await images.count()).toBeGreaterThan(1);
    for (const image of await images.all()) {
        await expect(image).toHaveAttribute('srcset', /\s\d+w/);
        await expect(image).toHaveAttribute('sizes', /400px/);
        await expect(image).toHaveAttribute('height', /^\d+$/);
    }
});

test('photos do not shift the layout on a phone', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 812 });
    const tour = await pluginLayoutShift(page, TOUR);
    expect(tour.total, tour.entries).toBeLessThan(0.02);
    const other = await page.context().newPage();
    await other.setViewportSize({ width: 375, height: 812 });
    const listing = await pluginLayoutShift(other, '/e2e-listing/');
    expect(listing.total, listing.entries).toBeLessThan(0.02);
});

test('lightbox shows the full size cover photo', async ({ page }) => {
    await page.goto(TOUR);
    const cover = page.locator('.readscope-featured-banner .readscope-hero-img');
    const full = await cover.getAttribute('data-full-src');
    await cover.click();
    await expect(page.locator('.readscope-lightbox-img')).toHaveAttribute('src', String(full));
});
