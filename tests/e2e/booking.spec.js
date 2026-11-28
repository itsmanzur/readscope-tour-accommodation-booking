// @ts-check
const { test, expect } = require('@playwright/test');
const { TOUR, firstOpenDay } = require('./helpers');

// Smoke path a real guest takes: book, see the confirmation, open the voucher, find the booking again.
test.describe.serial('guest booking journey', () => {
    /** @type {{ code: string, email: string, thankYouUrl: string }} */
    const booking = { code: '', email: `e2e+${Date.now()}@example.com`, thankYouUrl: '' };

    test('book a tour from the booking panel', async ({ page }) => {
        await page.goto(TOUR);
        await (await firstOpenDay(page)).click();
        await expect(page.locator('#live-grand-total')).not.toHaveText('');

        await page.getByRole('button', { name: 'More adults' }).first().click();
        await expect(page.locator('#adults-count')).toHaveValue('2');

        const details = page.locator('#readscope-customer-details');
        await details.locator('[name="customer_name"]').fill('E2E Traveler');
        await details.locator('[name="customer_email"]').fill(booking.email);
        await details.locator('[name="customer_phone"]').fill('+8801700000000');
        const consent = details.locator('[name="consent"]');
        if (await consent.count()) {
            await consent.check();
        }

        await page.locator('#readscope-submit-btn').click();
        // The seed turns on the thank-you redirect, so the code and its token arrive in the new URL.
        // A failed booking stays on the page with an error alert instead.
        const failed = page.locator('.panel-alert.alert-error');
        await Promise.race([
            page.waitForURL((url) => url.searchParams.has('code')),
            failed.waitFor({ state: 'visible' }).then(async () => {
                throw new Error('Booking failed: ' + (await failed.textContent()));
            }),
        ]);
        const url = new URL(page.url());
        booking.code = /** @type {string} */ (url.searchParams.get('code'));
        booking.thankYouUrl = url.href;
        expect(booking.code).toMatch(/^TRV-/);
    });

    test('thank-you page shows the booking and a working voucher', async ({ page }) => {
        test.skip(!booking.code, 'booking step failed');
        await page.goto(booking.thankYouUrl);
        await expect(page.locator('body')).toContainText(booking.code);

        const voucher = page.locator('a.readscope-btn-voucher');
        if (await voucher.count()) {
            const res = await page.request.get(/** @type {string} */ (await voucher.getAttribute('href')));
            expect(res.status()).toBe(200);
            expect(await res.text()).toContain(booking.code);
        }
    });

    test('booking lookup finds the booking by code and email', async ({ page }) => {
        test.skip(!booking.code, 'booking step failed');
        await page.goto('/e2e-lookup/');
        await page.locator('#readscope_lookup_code').fill(booking.code);
        await page.locator('#readscope_lookup_email').fill(booking.email);
        await page.locator('#readscopeLookupBtn').click();
        await expect(page.locator('#readscopeLookupResult')).toBeVisible();
        await expect(page.locator('#resBookingCode')).toContainText(booking.code);
    });

    test('admin signs in and sees the booking in the bookings list', async ({ page }) => {
        // wp-env's documented default account; set E2E_ADMIN_USER / E2E_ADMIN_PASS for other test sites.
        const user = process.env.E2E_ADMIN_USER || (process.env.CI ? 'admin' : '');
        const pass = process.env.E2E_ADMIN_PASS || (process.env.CI ? 'password' : '');
        test.skip(!booking.code || !user, 'no admin test account configured');

        await page.goto('/wp-login.php');
        await page.locator('#user_login').fill(user);
        await page.locator('#user_pass').fill(pass);
        await page.locator('#wp-submit').click();
        await page.waitForURL(/wp-admin/);

        await page.goto('/wp-admin/admin.php?page=readscope-bookings');
        await expect(page.locator('#wpbody')).toContainText(booking.code);
    });
});
