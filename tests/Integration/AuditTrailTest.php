<?php
/**
 * Admin audit trail (roadmap 1.2.0): site-wide staff actions are recorded with the acting user, settings
 * changes never leak secrets, and old site-wide entries are purged.
 */

declare(strict_types=1);

namespace Readscope\Tests\Integration;

use Readscope\Services\AuditTrail;
use Readscope\Tests\TestCase;

class AuditTrailTest extends TestCase
{
    private function source(string $path): string
    {
        return (string) file_get_contents(dirname(__DIR__, 2) . '/' . $path);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function logsWithAction(string $action): array
    {
        global $wpdb;
        return array_values(array_filter((array) $wpdb->logs, static fn ($log): bool => ($log['action'] ?? '') === $action));
    }

    public function test_settings_change_lists_changed_keys_with_old_and_new_values(): void
    {
        $lines = AuditTrail::describeSettingsChange(
            ['currency' => 'USD', 'store_ip' => 1, 'unchanged' => 'x', 'retention_statuses' => ['cancelled']],
            ['currency' => 'BDT', 'store_ip' => 0, 'unchanged' => 'x', 'retention_statuses' => ['cancelled', 'completed']]
        );

        $this->assertContains('currency: USD → BDT', $lines);
        $this->assertContains('store_ip: 1 → 0', $lines);
        $this->assertContains('retention_statuses: cancelled → cancelled, completed', $lines);
        foreach ($lines as $line) {
            $this->assertStringNotContainsString('unchanged', $line);
        }
    }

    public function test_settings_change_never_logs_secret_values(): void
    {
        $lines = AuditTrail::describeSettingsChange(
            ['webhook_secret' => 'old-secret-123', 'stripe_api_key' => 'sk_old', 'webhook_url' => 'https://a.test/x?token=1'],
            ['webhook_secret' => 'new-secret-456', 'stripe_api_key' => 'sk_new', 'webhook_url' => 'https://b.test/y?token=2']
        );

        $this->assertCount(3, $lines);
        $joined = implode("\n", $lines);
        foreach (['old-secret-123', 'new-secret-456', 'sk_old', 'sk_new', 'token=1', 'token=2'] as $secret) {
            $this->assertStringNotContainsString($secret, $joined);
        }
        $this->assertStringContainsString('webhook_secret: changed', $joined);
    }

    public function test_settings_update_hook_writes_one_site_wide_entry_with_the_user(): void
    {
        global $wpdb;
        $wpdb->logs = [];
        wp_set_current_user(7);

        AuditTrail::onSettingsUpdated(['proxy_mode' => 'disabled'], ['proxy_mode' => 'cloudflare']);
        AuditTrail::onSettingsUpdated(['proxy_mode' => 'cloudflare'], ['proxy_mode' => 'cloudflare']);

        $entries = $this->logsWithAction('settings_updated');
        $this->assertCount(1, $entries, 'no entry when nothing changed');
        $this->assertEquals(0, (int) $entries[0]['booking_id']);
        $this->assertEquals(7, (int) $entries[0]['user_id']);
        $this->assertStringContainsString('proxy_mode: disabled → cloudflare', (string) $entries[0]['details']);
    }

    public function test_hooks_are_registered_on_boot(): void
    {
        $this->assertStringContainsString("add_action('update_option_readscope_settings', [self::class, 'onSettingsUpdated'], 10, 2)", $this->source('app/Services/AuditTrail.php'));
        $this->assertStringContainsString('self::purgeExpired();', $this->source('app/Services/AuditTrail.php'));
        $this->assertStringContainsString('AuditTrail::register();', $this->source('app/Providers/AppServiceProvider.php'));
    }

    public function test_staff_actions_without_a_booking_are_recorded(): void
    {
        $expected = [
            'app/Services/InquiryService.php'   => ["record('inquiry_status_changed'", "record('inquiry_deleted'"],
            'app/Services/ExportService.php'    => ["record('data_exported'"],
            'app/Services/ReportingService.php' => ["record('data_exported'"],
            'app/Database/Seeder.php'           => ["record('demo_imported'"],
        ];
        foreach ($expected as $file => $needles) {
            foreach ($needles as $needle) {
                $this->assertStringContainsString($needle, $this->source($file), "$file: $needle");
            }
        }
    }

    public function test_purge_can_be_switched_off(): void
    {
        global $readscope_mock_filters;
        $readscope_mock_filters['readscope/audit_log/retention_days'] = [static fn () => 0];
        try {
            $this->assertEquals(0, AuditTrail::purgeExpired());
        } finally {
            unset($readscope_mock_filters['readscope/audit_log/retention_days']);
        }
        $this->assertStringContainsString('WHERE booking_id = 0 AND created_at < %s', $this->source('app/Services/AuditTrail.php'), 'only site-wide entries are purged');
    }

    public function test_activity_log_screen_is_admin_only_and_escapes_output(): void
    {
        $page = $this->source('app/Admin/ActivityLogPage.php');
        $this->assertStringContainsString("CAPABILITY = 'manage_readscope_settings'", $page);
        $this->assertStringContainsString('if (!current_user_can(self::CAPABILITY))', $page);
        $this->assertStringContainsString('nl2br(esc_html(self::detailsText(', $page);
        $this->assertStringContainsString('ActivityLogPage::CAPABILITY', $this->source('app/Providers/AdminServiceProvider.php'));
    }
}
