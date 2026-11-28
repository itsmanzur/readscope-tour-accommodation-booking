// @ts-check
const { test, expect } = require('@playwright/test');
const { TOUR, firstOpenDay } = require('./helpers');

test('inquiry dialog: focus moves in, Tab is trapped, Esc closes and returns focus', async ({ page }) => {
    await page.goto(TOUR);
    const opener = page.locator('#readscope-open-inquiry-modal');
    await opener.focus();
    await page.keyboard.press('Enter');

    const dialog = page.locator('#readscope-inquiry-modal [role="dialog"]');
    await expect(dialog).toBeVisible();
    await expect(page.locator('#readscope-inquiry-form [name="customer_name"]')).toBeFocused();

    for (let i = 0; i < 15; i++) {
        await page.keyboard.press('Tab');
        expect(await dialog.evaluate((el) => el.contains(document.activeElement))).toBe(true);
    }
    await page.keyboard.press('Shift+Tab');
    expect(await dialog.evaluate((el) => el.contains(document.activeElement))).toBe(true);

    await page.keyboard.press('Escape');
    await expect(dialog).toBeHidden();
    await expect(opener).toBeFocused();
});

test('calendar and counters work with the keyboard only', async ({ page }) => {
    await page.goto(TOUR);
    const day = await firstOpenDay(page);
    await day.focus();
    const start = await day.getAttribute('data-date');

    await page.keyboard.press('ArrowRight');
    const moved = await page.evaluate(() => document.activeElement && document.activeElement.getAttribute('data-date'));
    expect(moved && start && moved > start).toBeTruthy();

    await page.keyboard.press('Enter');
    await expect(page.locator('#readscope-check-in')).toHaveValue(/** @type {string} */ (moved));

    const adults = page.locator('#adults-count');
    const before = Number(await adults.inputValue());
    await page.getByRole('button', { name: 'More adults' }).first().focus();
    await page.keyboard.press('Enter');
    await expect(adults).toHaveValue(String(before + 1));
});
