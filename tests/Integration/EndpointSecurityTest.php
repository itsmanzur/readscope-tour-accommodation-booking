<?php
/**
 * Endpoint security audit (roadmap 1.2.0).
 *
 * Every AJAX and admin-post endpoint is listed here with the protection it was reviewed for.
 * A new endpoint makes the first test fail until it is reviewed and added. Staff endpoints must
 * check a nonce and a capability before they read request input; public write endpoints must be
 * rate limited. See docs/SECURITY-AUDIT.md for the full table.
 */

declare(strict_types=1);

namespace Readscope\Tests\Integration;

use Readscope\Providers\TemplateServiceProvider;
use Readscope\Services\PaymentService;
use Readscope\Shortcodes\MyBookingsShortcode;
use Readscope\Tests\TestCase;

class EndpointSecurityTest extends TestCase
{
    /** Staff-only endpoints: hook => [file, method]. Nonce and capability are required before input is read. */
    private const STAFF = [
        'admin_post_readscope_export_bookings_csv'   => ['app/Services/ExportService.php', 'handleExportRequest'],
        'admin_post_readscope_export_accounting_csv' => ['app/Services/ReportingService.php', 'handleExportRequest'],
        'admin_post_readscope_save_settings'         => ['app/Admin/SettingsPage.php', 'handleSave'],
        'admin_post_readscope_fix_proxy'             => ['app/Providers/AdminServiceProvider.php', 'handleFixProxy'],
        'admin_post_readscope_retry_migration'       => ['app/Providers/DatabaseServiceProvider.php', 'handleRetryMigration'],
        'wp_ajax_readscope_import_sample_data'       => ['app/Providers/AdminServiceProvider.php', 'handleSampleDataImport'],
        'wp_ajax_readscope_dismiss_welcome_notice'   => ['app/Providers/AdminServiceProvider.php', 'handleDismissWelcomeNotice'],
        'wp_ajax_readscope_update_booking_status'    => ['app/Providers/AdminServiceProvider.php', 'handleUpdateBookingStatus'],
        'wp_ajax_readscope_revoke_booking_links'     => ['app/Providers/AdminServiceProvider.php', 'handleRevokeBookingLinks'],
        'wp_ajax_readscope_create_manual_booking'    => ['app/Providers/AdminServiceProvider.php', 'handleCreateManualBooking'],
        'wp_ajax_readscope_update_inquiry_status'    => ['app/Providers/AdminServiceProvider.php', 'handleUpdateInquiryStatus'],
        'wp_ajax_readscope_delete_inquiry'           => ['app/Providers/AdminServiceProvider.php', 'handleDeleteInquiry'],
        'wp_ajax_readscope_send_test_email'          => ['app/Providers/AdminServiceProvider.php', 'handleSendTestEmail'],
        'wp_ajax_readscope_send_test_webhook'        => ['app/Providers/AdminServiceProvider.php', 'handleSendTestWebhook'],
        'wp_ajax_readscope_get_booking_timeline'     => ['app/Providers/AdminServiceProvider.php', 'handleGetBookingTimeline'],
        'wp_ajax_readscope_add_booking_note'         => ['app/Providers/AdminServiceProvider.php', 'handleAddBookingNote'],
        'wp_ajax_readscope_get_admin_calendar'       => ['app/Providers/AdminServiceProvider.php', 'handleGetAdminCalendar'],
        'wp_ajax_readscope_update_availability'      => ['app/Providers/AdminServiceProvider.php', 'handleUpdateAvailability'],
        'wp_ajax_readscope_retention_dry_run'        => ['app/Providers/AdminServiceProvider.php', 'handleRetentionDryRun'],
        'wp_ajax_readscope_get_export_preview'       => ['app/Services/ExportService.php', 'handlePreviewAjax'],
        'wp_ajax_readscope_record_payment'           => ['app/Providers/AdminServiceProvider.php', 'handleRecordPayment'],
        'admin_post_readscope_close_setup_guide'     => ['app/Admin/SetupGuide.php', 'handleClose'],
        'wp_ajax_readscope_wizard_save_step'         => ['app/Admin/SetupWizard.php', 'handleSaveStep'],
        'wp_ajax_readscope_wizard_create_first'      => ['app/Admin/SetupWizard.php', 'handleCreateFirst'],
        'wp_ajax_readscope_wizard_save_step1'        => ['app/Admin/SetupWizard.php', 'handleSaveStep1'],
        'wp_ajax_readscope_wizard_create_pages'      => ['app/Admin/SetupWizard.php', 'handleCreatePages'],
        'wp_ajax_readscope_install_template'         => ['app/Admin/TemplatesPage.php', 'handleInstall'],
        'wp_ajax_readscope_remove_template'          => ['app/Admin/TemplatesPage.php', 'handleRemove'],
        'wp_ajax_readscope_wizard_import_demo'       => ['app/Admin/SetupWizard.php', 'handleImportDemo'],
    ];

    /** Public or customer endpoints, with the protection each one relies on (reviewed by hand). */
    private const PUBLIC = [
        'wp_ajax_readscope_submit_inquiry'                     => 'nonce + rate limit (InquiryService)',
        'wp_ajax_nopriv_readscope_submit_inquiry'              => 'nonce + rate limit (InquiryService)',
        'wp_ajax_readscope_submit_payment_reference'           => 'nonce + HMAC token or owner account + rate limit (PaymentService)',
        'wp_ajax_nopriv_readscope_submit_payment_reference'    => 'nonce + HMAC token or owner account + rate limit (PaymentService)',
        'admin_post_readscope_print_voucher'                   => 'HMAC token, or staff nonce + capability',
        'admin_post_nopriv_readscope_print_voucher'            => 'HMAC token, or staff nonce + capability',
        'admin_post_readscope_download_ics'                    => 'HMAC token, or staff nonce + capability',
        'admin_post_nopriv_readscope_download_ics'             => 'HMAC token, or staff nonce + capability',
        'admin_post_readscope_verify_email'                    => 'HMAC token with expiry + rate limit',
        'admin_post_nopriv_readscope_verify_email'             => 'HMAC token with expiry + rate limit',
        'wp_ajax_readscope_lookup_booking'                     => 'nonce + code and email + rate limit',
        'wp_ajax_nopriv_readscope_lookup_booking'              => 'nonce + code and email + rate limit',
        'wp_ajax_readscope_request_booking_cancellation'       => 'nonce + code and email + rate limit',
        'wp_ajax_nopriv_readscope_request_booking_cancellation' => 'nonce + code and email + rate limit',
        'wp_ajax_readscope_get_lookup_nonce'                   => 'issues a nonce only (cached pages)',
        'wp_ajax_nopriv_readscope_get_lookup_nonce'            => 'issues a nonce only (cached pages)',
        'wp_ajax_readscope_refresh_tokens'                     => 'issues nonces only (cached pages)',
        'wp_ajax_nopriv_readscope_refresh_tokens'              => 'issues nonces only (cached pages)',
        'wp_ajax_readscope_my_bookings_cancel'                 => 'logged in + nonce + ownership',
        'wp_ajax_readscope_my_bookings_details'                => 'logged in + nonce + ownership',
        'wp_ajax_readscope_get_my_bookings_nonce'              => 'issues a nonce only',
        'wp_ajax_nopriv_readscope_my_bookings_cancel'          => 'always 401',
        'wp_ajax_nopriv_readscope_my_bookings_details'         => 'always 401',
        'wp_ajax_nopriv_readscope_get_my_bookings_nonce'       => 'issues a nonce only',
        'wp_ajax_readscope_filter_items'                       => 'nonce, read-only public listing',
        'wp_ajax_nopriv_readscope_filter_items'                => 'nonce, read-only public listing',
        'wp_ajax_readscope_get_wishlist_items'                 => 'nonce, read-only public listing',
        'wp_ajax_nopriv_readscope_get_wishlist_items'          => 'nonce, read-only public listing',
        'wp_ajax_readscope_sync_wishlist'                      => 'nonce + logged in, own user meta, bounded list',
        'wp_ajax_nopriv_readscope_sync_wishlist'               => 'nonce, no-op for guests',
        // 1.0.x link aliases (print_voucher, verify_email, download_ics), same handlers as above.
        'admin_post_tourivo_'                                  => 'legacy alias of the token-protected handlers',
        'admin_post_nopriv_tourivo_'                           => 'legacy alias of the token-protected handlers',
    ];

    private function root(): string
    {
        return dirname(__DIR__, 2);
    }

    /** @return string[] Every wp_ajax_* and admin_post_* hook registered in app/. */
    private function registeredHooks(): array
    {
        $hooks = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->root() . '/app', \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            preg_match_all("/(?:addAction|add_action)\(\s*'((?:wp_ajax|admin_post)_[a-z_]+)'/", (string) file_get_contents($file->getPathname()), $m);
            foreach ($m[1] as $hook) {
                $hooks[] = $hook;
            }
        }

        return array_values(array_unique($hooks));
    }

    private function methodBody(string $file, string $method): string
    {
        $src = (string) file_get_contents($this->root() . '/' . $file);
        if (!preg_match('/function\s+' . $method . '\s*\([^)]*\)[^{]*\{/', $src, $m, PREG_OFFSET_CAPTURE)) {
            throw new \RuntimeException("Method {$method} not found in {$file}");
        }
        $start = $m[0][1] + strlen($m[0][0]);
        $depth = 1;
        $i     = $start;
        for ($len = strlen($src); $i < $len && $depth > 0; $i++) {
            if ($src[$i] === '{') {
                $depth++;
            } elseif ($src[$i] === '}') {
                $depth--;
            }
        }

        return substr($src, $start, $i - $start);
    }

    public function test_every_endpoint_has_been_reviewed(): void
    {
        $reviewed = array_merge(array_keys(self::STAFF), array_keys(self::PUBLIC));
        $missing  = array_diff($this->registeredHooks(), $reviewed);

        $this->assertEmpty($missing, 'Endpoints without a security review entry: ' . implode(', ', $missing));
    }

    public function test_staff_endpoints_check_nonce_and_capability_before_reading_input(): void
    {
        foreach (self::STAFF as $hook => [$file, $method]) {
            $body = $this->methodBody($file, $method);

            $nonce = preg_match('/check_ajax_referer|check_admin_referer|wp_verify_nonce/', $body, $n, PREG_OFFSET_CAPTURE) ? $n[0][1] : -1;
            $cap   = preg_match('/current_user_can|authorizeInventoryItem/', $body, $c, PREG_OFFSET_CAPTURE) ? $c[0][1] : -1;
            $input = preg_match('/\$_(?:POST|GET|REQUEST)\b/', $body, $i, PREG_OFFSET_CAPTURE) ? $i[0][1] : PHP_INT_MAX;

            $this->assertTrue($nonce >= 0, "{$hook}: no nonce check.");
            $this->assertTrue($cap >= 0, "{$hook}: no capability check.");
            // The only input allowed before the checks is the item id/type the capability check needs.
            if ($method !== 'handleGetAdminCalendar' && $method !== 'handleUpdateAvailability') {
                $this->assertTrue($input > $nonce && $input > $cap, "{$hook}: request input is read before the nonce and capability checks.");
            } else {
                $this->assertTrue($input > $nonce, "{$hook}: request input is read before the nonce check.");
            }
        }
    }

    public function test_public_write_endpoints_are_rate_limited(): void
    {
        $checks = [
            'inquiry'            => ['app/Services/InquiryService.php', 'createInquiry'],
            'payment reference'  => ['app/Services/PaymentService.php', 'submitTransactionReference'],
            'booking lookup'     => ['app/Shortcodes/BookingLookupShortcode.php', 'handleLookupAjax'],
            'cancellation'       => ['app/Shortcodes/BookingLookupShortcode.php', 'processCancellationRequest'],
            'email verification' => ['app/Providers/AdminServiceProvider.php', 'handleVerifyEmail'],
            'REST booking'       => ['app/Controllers/Api/BookingController.php', 'directCheckout'],
            'REST hold'          => ['app/Controllers/Api/AvailabilityController.php', 'hold'],
        ];

        foreach ($checks as $label => [$file, $method]) {
            $this->assertStringContainsString('RateLimiter::hit(', $this->methodBody($file, $method), "{$label} is not rate limited.");
        }
    }

    public function test_payment_reference_attempts_are_rate_limited(): void
    {
        $this->cleanDatabaseTables();
        $service = new PaymentService();

        for ($i = 0; $i < 10; $i++) {
            $res = $service->submitTransactionReference('TRV-NOPE-' . $i, 'TXN-1');
            $this->assertStringNotContainsString('Too many attempts', (string) $res['message'], "Attempt {$i} must not be blocked yet.");
        }

        $blocked = $service->submitTransactionReference('TRV-NOPE-X', 'TXN-1');
        $this->assertFalse($blocked['success']);
        $this->assertStringContainsString('Too many attempts', (string) $blocked['message']);
        $this->cleanDatabaseTables();
    }

    public function test_wishlist_sync_stores_a_bounded_list(): void
    {
        global $readscope_current_user_id, $readscope_mock_usermeta;

        $previousUser = $readscope_current_user_id ?? 0;
        $readscope_current_user_id = 42;
        $readscope_mock_usermeta   = [];
        $_POST = ['nonce' => wp_create_nonce('readscope_frontend_nonce'), 'ids' => range(1, 500)];

        $provider = (new \ReflectionClass(TemplateServiceProvider::class))->newInstanceWithoutConstructor();
        $provider->handleSyncWishlist();

        $stored = $readscope_mock_usermeta[42]['_readscope_wishlist'] ?? [];
        $this->assertCount(TemplateServiceProvider::WISHLIST_MAX, $stored);

        $_POST = [];
        $readscope_current_user_id = $previousUser;
    }

    public function test_guest_booking_email_match_can_be_switched_off(): void
    {
        global $readscope_mock_filters;

        $owns = new \ReflectionMethod(MyBookingsShortcode::class, 'userOwnsBooking');
        $owns->setAccessible(true);
        $guestBooking = (object) ['customer_id' => 0, 'customer_email' => 'Guest@Example.com'];

        $this->assertTrue($owns->invoke(null, $guestBooking, 5, 'guest@example.com'), 'Matches by email by default.');
        $this->assertFalse($owns->invoke(null, $guestBooking, 5, 'other@example.com'));
        $this->assertFalse($owns->invoke(null, (object) ['customer_id' => 9, 'customer_email' => 'guest@example.com'], 5, 'guest@example.com'), 'Another account\'s booking.');

        $saved = $readscope_mock_filters['readscope/my_bookings/match_guest_by_email'] ?? null;
        add_filter('readscope/my_bookings/match_guest_by_email', '__return_false');
        $this->assertFalse($owns->invoke(null, $guestBooking, 5, 'guest@example.com'), 'Filter switches email matching off.');

        if ($saved === null) {
            unset($readscope_mock_filters['readscope/my_bookings/match_guest_by_email']);
        } else {
            $readscope_mock_filters['readscope/my_bookings/match_guest_by_email'] = $saved;
        }
    }
}
