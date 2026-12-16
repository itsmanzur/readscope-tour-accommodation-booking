// @ts-check
const { test, expect } = require('@playwright/test');
const { TOUR } = require('./helpers');

// Roadmap 1.3.0: a page without Readscope markup gets none of the plugin's stylesheets, scripts or fonts.
const PLUGIN = '/plugins/';
const SLUG = /plugins\/[^/]*(readscope|tourivo)[^/]*\/assets\//;

/** URLs of plugin assets the page requested. */
async function pluginRequests(page, path) {
    const seen = [];
    page.on('request', (r) => {
        if (r.url().includes(PLUGIN) && SLUG.test(r.url())) {
            seen.push(r.url());
        }
    });
    const response = await page.goto(path);
    expect(response && response.status(), `${path} should load`).toBeLessThan(400);
    await page.waitForLoadState('networkidle');
    return seen;
}

test('each page gets only the script modules it shows', async ({ page }) => {
    const modules = (seen) => ['panel', 'search', 'filters', 'lightbox'].filter((m) => seen.some((u) => u.includes(`assets/js/readscope-${m}.js`)));

    // The tour page also carries the search bar; it never needs the filter grid.
    expect(modules(await pluginRequests(page, TOUR))).toEqual(['panel', 'search', 'lightbox']);
    expect(modules(await pluginRequests(await page.context().newPage(), '/e2e-listing/'))).toEqual(['search']);
    expect(modules(await pluginRequests(await page.context().newPage(), '/e2e-lookup/'))).toEqual([]);
});

test('a page without Readscope markup loads no plugin assets', async ({ page }) => {
    expect(await pluginRequests(page, '/e2e-plain/')).toEqual([]);
    await expect(page.locator('#readscope-theme-font')).toHaveCount(0);
});

for (const path of ['/e2e-listing/', TOUR, '/tours/']) {
    test(`booking assets are in the head of ${path}`, async ({ page }) => {
        const seen = await pluginRequests(page, path);
        expect(seen.some((u) => u.includes('assets/css/frontend.css'))).toBe(true);
        expect(seen.some((u) => u.includes('assets/js/frontend-booking.js'))).toBe(true);
        await expect(page.locator('head link#readscope-frontend-css')).toHaveCount(1);
    });
}

test('the body font is preloaded, used, and fetched once', async ({ page }) => {
    const fonts = [];
    page.on('request', (r) => {
        if (r.url().includes('/assets/fonts/AnekBangla-latin.woff2')) {
            fonts.push(r.url());
        }
    });
    await page.goto(TOUR);
    await page.waitForLoadState('networkidle');
    await expect(page.locator('head link[rel="preload"][as="font"][href*="AnekBangla-latin.woff2"]')).toHaveCount(1);
    expect(fonts).toHaveLength(1);
    expect(await page.evaluate(() => document.fonts.check('16px "Readscope Anek"'))).toBe(true);

    await page.goto('/e2e-plain/');
    await expect(page.locator('link[rel="preload"][href*="AnekBangla"]')).toHaveCount(0);
});

// Block themes print a block's CSS late when the header is rendered after wp_head(); the menu then jumps.
for (const path of [TOUR, '/hotels/alpine-panorama-grand-lodge/']) {
    test(`theme block styles are in the head of ${path}`, async ({ page }) => {
        const response = await page.goto(path);
        const html = String(await response?.text());
        const headEnd = html.indexOf('</head>');
        const blockStyle = /<(?:style|link)[^>]+id=['"]wp-block-[^'"]+['"]/g;
        expect(html.slice(0, headEnd)).toContain('wp-block-navigation');
        expect(html.slice(headEnd).match(blockStyle) || []).toEqual([]);
    });
}
