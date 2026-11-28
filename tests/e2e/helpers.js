// @ts-check
const AxeBuilder = require('@axe-core/playwright').default;

const TOUR = '/tours/bali-tropical-beach-temple-explorer/';

/** First open (enabled) day button in the booking panel calendar, moving up to three months ahead. */
async function firstOpenDay(page) {
    const panel = page.locator('.readscope-booking-panel, form').filter({ has: page.locator('#readscope-check-in') }).first();
    for (let i = 0; i < 4; i++) {
        const day = panel.locator('.readscope-cal-grid .readscope-cal-day:not([disabled])').first();
        if (await day.count()) {
            return day;
        }
        await panel.locator('.readscope-cal-next').first().click();
        await page.waitForTimeout(800);
    }
    throw new Error('No open day in the next months');
}

/**
 * WCAG 2.2 AA violations in plugin markup only (theme markup is not ours to fix).
 * Returns readable strings so a failing assertion shows what broke.
 */
async function pluginViolations(page) {
    const results = await new AxeBuilder({ page })
        .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'])
        .analyze();
    const ours = /readscope|live-grand-total|adults-count|children-count|infants-count|rooms-count/;
    return results.violations.flatMap((v) =>
        v.nodes
            .filter((n) => ours.test(n.target.join(' ') + n.html))
            .map((n) => `${v.id} (${v.impact}): ${n.target.join(' ')} - ${n.failureSummary}`)
    );
}

module.exports = { TOUR, firstOpenDay, pluginViolations };
