<?php

declare(strict_types=1);

namespace Readscope\Services;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Site-wide audit trail of staff actions (roadmap 1.2.0).
 *
 * Booking events (status, payment, notes, revoked links) were already written to `readscope_logs` per booking
 * with the acting user. This class adds the actions that are not tied to one booking (settings, exports,
 * inquiries, demo import) as entries with booking id 0, reads the whole table for the Activity Log screen, and
 * purges old site-wide entries.
 */
final class AuditTrail
{
    /** Site-wide entries older than this are removed by the daily retention job. Filter: readscope/audit_log/retention_days. */
    public const DEFAULT_RETENTION_DAYS = 730;

    /** Setting keys whose values are never written to the log, only that they changed. */
    private const SECRET_KEY_PATTERN = '/secret|token|password|api_key|_key$|webhook_url/i';

    public static function register(): void
    {
        add_action('update_option_readscope_settings', [self::class, 'onSettingsUpdated'], 10, 2);
        add_action('readscope_daily_privacy_retention', static function (): void {
            self::purgeExpired();
        });
    }

    /**
     * Record a site-wide action by the current user.
     */
    public static function record(string $action, string $details, int $bookingId = 0): int
    {
        return LogService::log($bookingId, $action, $details);
    }

    /**
     * Log which settings changed. Secret values are masked; long values are shortened.
     *
     * @param mixed $old
     * @param mixed $new
     */
    public static function onSettingsUpdated($old, $new): void
    {
        // A key missing from the stored option already behaves as its default, so filling in defaults is not a change.
        $defaults = \Readscope\Config\Config::getDefaults();
        $changes  = self::describeSettingsChange(
            array_merge($defaults, is_array($old) ? $old : []),
            array_merge($defaults, is_array($new) ? $new : [])
        );
        if ($changes !== []) {
            self::record('settings_updated', implode("\n", $changes));
        }
    }

    /**
     * One line per changed key: "key: old → new" (or "key: changed" for secrets and non-scalar values).
     *
     * @param array<string, mixed> $old
     * @param array<string, mixed> $new
     * @return string[]
     */
    public static function describeSettingsChange(array $old, array $new): array
    {
        $lines = [];
        $keys = array_unique(array_merge(array_keys($old), array_keys($new)));
        sort($keys);

        foreach ($keys as $key) {
            $before = $old[$key] ?? null;
            $after  = $new[$key] ?? null;
            if (self::normalize($before) === self::normalize($after)) {
                continue;
            }
            if (preg_match(self::SECRET_KEY_PATTERN, (string) $key) || !self::isPrintable($before) || !self::isPrintable($after)) {
                $lines[] = sprintf('%s: %s', $key, __('changed', 'the-readscope-tour-and-accommodation-booking'));
                continue;
            }
            $lines[] = sprintf('%s: %s → %s', $key, self::show($before), self::show($after));
        }

        return $lines;
    }

    /**
     * Remove site-wide entries (booking id 0) older than the retention period. Booking timelines stay with their
     * booking and are handled by the booking retention/anonymization routine.
     */
    public static function purgeExpired(): int
    {
        $days = self::retentionDays();
        if ($days <= 0) {
            return 0;
        }

        global $wpdb;
        $table  = $wpdb->prefix . 'readscope_logs';
        $cutoff = gmdate('Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS);

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name from $wpdb->prefix; values prepared.
        $deleted = $wpdb->query($wpdb->prepare("DELETE FROM {$table} WHERE booking_id = 0 AND created_at < %s", $cutoff));

        return (int) $deleted;
    }

    /**
     * Days to keep site-wide entries: Settings → Privacy, then the readscope/audit_log/retention_days filter. 0 keeps them.
     */
    public static function retentionDays(): int
    {
        $setting = (int) \Readscope\Config\Config::get('audit_log_retention_days', self::DEFAULT_RETENTION_DAYS);

        return max(0, (int) apply_filters('readscope/audit_log/retention_days', $setting));
    }

    /**
     * Entries for the Activity Log screen, newest first.
     *
     * @param array{action?: string, user_id?: int, booking_code?: string, from?: string, to?: string, scope?: string} $filters
     * @return array{rows: array<int, array<string, mixed>>, total: int}
     */
    public static function query(array $filters, int $page = 1, int $perPage = 50): array
    {
        global $wpdb;
        $logs     = $wpdb->prefix . 'readscope_logs';
        $bookings = $wpdb->prefix . 'readscope_bookings';

        $where = ['1=1'];
        $args  = [];

        if (!empty($filters['action'])) {
            $where[] = 'l.action = %s';
            $args[]  = sanitize_key($filters['action']);
        }
        if (!empty($filters['user_id'])) {
            $where[] = 'l.user_id = %d';
            $args[]  = (int) $filters['user_id'];
        }
        if (($filters['scope'] ?? '') === 'staff') {
            $where[] = 'l.user_id > 0';
        }
        if (!empty($filters['booking_code'])) {
            $where[] = 'b.booking_code = %s';
            $args[]  = strtoupper(sanitize_text_field($filters['booking_code']));
        }
        if (!empty($filters['from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['from'])) {
            $where[] = 'l.created_at >= %s';
            $args[]  = get_gmt_from_date($filters['from'] . ' 00:00:00'); // Dates are entered in site time; rows are GMT.
        }
        if (!empty($filters['to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['to'])) {
            $where[] = 'l.created_at <= %s';
            $args[]  = get_gmt_from_date($filters['to'] . ' 23:59:59');
        }

        $whereSql = implode(' AND ', $where);
        $perPage  = max(1, min(200, $perPage));
        $offset   = max(0, ($page - 1) * $perPage);

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table names from $wpdb->prefix; every value is a placeholder.
        $from  = "FROM {$logs} l LEFT JOIN {$bookings} b ON b.id = l.booking_id WHERE {$whereSql}";
        $total = (int) $wpdb->get_var($args ? $wpdb->prepare("SELECT COUNT(*) {$from}", ...$args) : "SELECT COUNT(*) {$from}");
        $rows  = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT l.id, l.booking_id, l.action, l.user_id, l.details, l.created_at, b.booking_code {$from} ORDER BY l.created_at DESC, l.id DESC LIMIT %d OFFSET %d",
                ...array_merge($args, [$perPage, $offset])
            ),
            ARRAY_A
        );
        // phpcs:enable

        return ['rows' => is_array($rows) ? $rows : [], 'total' => $total];
    }

    /**
     * Distinct action names, for the filter dropdown.
     *
     * @return string[]
     */
    public static function actions(): array
    {
        global $wpdb;
        $logs = $wpdb->prefix . 'readscope_logs';
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name from $wpdb->prefix, no input.
        $list = $wpdb->get_col("SELECT DISTINCT action FROM {$logs} ORDER BY action");

        return array_map('strval', is_array($list) ? $list : []);
    }

    /**
     * @param mixed $value
     */
    private static function normalize($value): string
    {
        return is_scalar($value) || $value === null ? (string) $value : (string) wp_json_encode($value);
    }

    /**
     * @param mixed $value
     */
    private static function isPrintable($value): bool
    {
        return $value === null || is_scalar($value) || (is_array($value) && count($value) <= 10 && array_filter($value, 'is_array') === []);
    }

    /**
     * @param mixed $value
     */
    private static function show($value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }
        $text = is_array($value) ? implode(', ', array_map('strval', $value)) : (string) $value;
        $text = (string) preg_replace('/\s+/', ' ', $text);

        return mb_strlen($text) > 80 ? mb_substr($text, 0, 77) . '…' : $text;
    }
}
