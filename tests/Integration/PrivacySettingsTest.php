<?php
/**
 * Roadmap 1.2.0 leftovers: Activity Log retention and guest-booking email matching as settings,
 * the security disclosure policy and the accessibility statement.
 */

declare(strict_types=1);

namespace Readscope\Tests\Integration;

use Readscope\Services\AuditTrail;
use Readscope\Shortcodes\MyBookingsShortcode;
use Readscope\Tests\TestCase;

class PrivacySettingsTest extends TestCase
{
    private function source(string $path): string
    {
        return (string) file_get_contents(dirname(__DIR__, 2) . '/' . $path);
    }

    /**
     * @param array<string, mixed> $values
     */
    private function withSettings(array $values, callable $fn): void
    {
        $before = get_option('readscope_settings', []);
        update_option('readscope_settings', array_merge(is_array($before) ? $before : [], $values));
        try {
            $fn();
        } finally {
            update_option('readscope_settings', $before);
        }
    }

    public function test_activity_log_retention_comes_from_settings_then_filter(): void
    {
        $this->assertEquals(730, AuditTrail::retentionDays(), 'default');

        $this->withSettings(['audit_log_retention_days' => 90], function (): void {
            $this->assertEquals(90, AuditTrail::retentionDays());

            global $readscope_mock_filters;
            $readscope_mock_filters['readscope/audit_log/retention_days'] = [static fn (int $days): int => $days * 2];
            try {
                $this->assertEquals(180, AuditTrail::retentionDays(), 'filter receives the setting');
            } finally {
                unset($readscope_mock_filters['readscope/audit_log/retention_days']);
            }
        });

        $this->withSettings(['audit_log_retention_days' => 0], function (): void {
            $this->assertEquals(0, AuditTrail::purgeExpired(), '0 keeps everything');
        });
    }

    public function test_settings_log_ignores_keys_that_only_fill_in_defaults(): void
    {
        global $wpdb;
        $wpdb->logs = [];
        wp_set_current_user(5);

        AuditTrail::onSettingsUpdated(['currency' => 'USD'], array_merge(\Readscope\Config\Config::getDefaults(), ['currency' => 'BDT']));

        $entries = array_values(array_filter((array) $wpdb->logs, static fn ($l): bool => ($l['action'] ?? '') === 'settings_updated'));
        $this->assertCount(1, $entries);
        $this->assertEquals('currency: USD → BDT', (string) $entries[0]['details']);
    }

    public function test_guest_email_matching_follows_the_setting(): void
    {
        $this->assertTrue(MyBookingsShortcode::matchesGuestEmail(), 'on by default, as before');
        $this->withSettings(['my_bookings_match_guest_email' => 0], function (): void {
            $this->assertFalse(MyBookingsShortcode::matchesGuestEmail());
        });
    }

    public function test_guest_email_setting_applies_to_list_stats_and_actions(): void
    {
        $src = $this->source('app/Shortcodes/MyBookingsShortcode.php');
        // List query and stats only pass the email when matching is on.
        $this->assertStringContainsString("\$guestEmail = self::matchesGuestEmail() ? \$userEmail : '';", $src);
        $this->assertStringContainsString("self::matchesGuestEmail() ? \$userEmail : ''\n", $src);
        // Both also run each row through the same ownership rule as details/cancel (so the filter applies).
        $this->assertEquals(2, substr_count($src, 'static fn ($b): bool => self::userOwnsBooking($b, $userId, $userEmail)'));
        $this->assertStringContainsString("apply_filters('readscope/my_bookings/match_guest_by_email', self::matchesGuestEmail(), \$booking, \$userId)", $src);
    }

    public function test_settings_page_saves_both_new_fields(): void
    {
        $page = $this->source('app/Admin/SettingsPage.php');
        $this->assertStringContainsString("'audit_log_retention_days'   => min(3650, max(0,", $page);
        $this->assertStringContainsString("'my_bookings_match_guest_email' => isset(\$_POST['my_bookings_match_guest_email']) ? 1 : 0", $page);
        $this->assertStringContainsString('id="audit_log_retention_days"', $page);
        $this->assertStringContainsString('id="my_bookings_match_guest_email"', $page);
    }

    public function test_security_policy_and_accessibility_statement_exist(): void
    {
        $policy = $this->source('SECURITY.md');
        $this->assertStringContainsString('security/advisories/new', $policy);
        $this->assertStringContainsString('## What to expect', $policy);
        $this->assertStringContainsString('SECURITY.md', $this->source('README.md'));

        $docs = $this->source('app/Admin/DocumentationPage.php');
        $this->assertStringContainsString('href="#doc-accessibility"', $docs);
        $this->assertStringContainsString('id="doc-accessibility"', $docs);
        $this->assertStringContainsString('= Is the booking front end accessible? =', $this->source('readme.txt'));
    }
}
