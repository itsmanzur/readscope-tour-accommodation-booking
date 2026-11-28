<?php
/**
 * Upgrade regression test, step 2: runs after the new build replaced the old release in place
 * (no deactivation, the way a WordPress update works) and the site served its first request.
 *
 *   wp eval-file tests/upgrade/verify.php /path/to/snapshot.json
 *
 * Fails when anything from the old snapshot is missing or changed, the schema or version options are not
 * current, or the booking pages do not render. Exit code 0 = every check held.
 */

declare(strict_types=1);

require_once __DIR__ . '/snapshot.php';

global $wpdb;
$file = $args[0] ?? '';
$old  = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
if (!is_array($old)) {
    fwrite(STDERR, "Usage: wp eval-file tests/upgrade/verify.php /path/to/snapshot.json\n");
    exit(2);
}

$fail = 0;
$ok   = static function (bool $cond, string $label) use (&$fail): void {
    echo ($cond ? '[PASS] ' : '[FAIL] ') . $label . "\n";
    if (!$cond) {
        $fail++;
    }
};

echo 'Upgrade ' . ($old['from'] ?? '?') . ' → ' . (defined('READSCOPE_VERSION') ? READSCOPE_VERSION : '?') . "\n";

// Versions.
$ok(defined('READSCOPE_VERSION') && !defined('TOURIVO_VERSION'), 'new build is the one running');
$ok(get_option('readscope_version') === READSCOPE_VERSION, 'stored plugin version updated');
$ok(get_option(\Readscope\Database\Schema::DB_VERSION_OPTION) === \Readscope\Database\Schema::CURRENT_DB_VERSION, 'database version is current');
$ok(get_option('readscope_legacy_migrated') !== false, 'legacy migration check ran');
$ok(get_option('readscope_legacy_last_error') === false, 'no legacy migration error stored');

// Every column the current schema defines exists.
foreach (\Readscope\Database\Schema::getMigrations() as $class) {
    $migration = new $class();
    $sql       = $migration->up($wpdb->prefix . 'readscope_', '');
    if (!preg_match('/CREATE TABLE\s+(\S+)/i', $sql, $m)) {
        continue;
    }
    $table = $m[1];
    preg_match_all('/^\s+`?([a-z_]+)`?\s+(?:bigint|int|tinyint|smallint|varchar|char|text|longtext|mediumtext|decimal|datetime|date|timestamp)\b/mi', $sql, $cols);
    $have    = array_map('strval', (array) $wpdb->get_col("SHOW COLUMNS FROM {$table}")); // phpcs:ignore
    $missing = array_diff($cols[1], $have);
    $ok($missing === [], "table {$table} has every current column" . ($missing ? ' (missing: ' . implode(', ', $missing) . ')' : ''));
}

// Nothing from the old site is lost or changed (new rows and columns are allowed).
$new = readscope_upgrade_snapshot($old['columns']);

$subset = static function (array $before, array $after): array {
    $count = array_count_values($after);
    $lost  = [];
    foreach ($before as $row) {
        if (($count[$row] ?? 0) > 0) {
            $count[$row]--;
        } else {
            $lost[] = $row;
        }
    }
    return $lost;
};

$groups = ['posts' => $old['posts'], 'meta' => $old['meta'], 'terms' => $old['terms'], 'relationships' => $old['relationships']];
foreach ($old['tables'] as $t => $rows) {
    $groups["table {$t}"] = $rows;
}
foreach ($groups as $label => $before) {
    $after = str_starts_with($label, 'table ') ? $new['tables'][substr($label, 6)] : $new[$label];
    $lost  = $subset((array) $before, (array) $after);
    $ok($lost === [], sprintf('%s: all %d rows kept unchanged', $label, count((array) $before)));
    foreach (array_slice($lost, 0, 3) as $row) {
        echo '       lost/changed: ' . mb_substr($row, 0, 300) . "\n";
    }
}

$changed = [];
foreach ((array) $old['settings'] as $key => $value) {
    if (($new['settings'][$key] ?? null) !== $value) {
        $changed[] = $key;
    }
}
$ok($changed === [], 'settings kept' . ($changed ? ' (changed: ' . implode(', ', $changed) . ')' : ''));

// The booking data is usable through the plugin, not only present in the table.
$booking = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}readscope_bookings WHERE booking_code = %s", 'UPG-TEST-0001'));
$ok($booking !== null, 'seeded booking found by its code');
if ($booking) {
    $items = (array) $wpdb->get_results($wpdb->prepare("SELECT * FROM {$wpdb->prefix}readscope_booking_items WHERE booking_id = %d", (int) $booking->id));
    $data  = \Readscope\Shortcodes\BookingLookupShortcode::formatLookupResponseData($booking, $items);
    $ok(($data['booking_code'] ?? $data['code'] ?? '') === 'UPG-TEST-0001' || str_contains((string) wp_json_encode($data), 'UPG-TEST-0001'), 'booking lookup formats the old booking');
    $token = \Readscope\Shortcodes\BookingLookupShortcode::generateVoucherToken((int) $booking->id, (string) $booking->customer_email, (string) $booking->access_key);
    $ok(\Readscope\Shortcodes\BookingLookupShortcode::verifyVoucherToken((int) $booking->id, (string) $booking->customer_email, (string) $booking->access_key, $token), 'voucher link works for the old booking');
}

// Front end renders after the upgrade.
$fetch = static function (string $url): array {
    $res = wp_remote_get($url, ['timeout' => 30, 'sslverify' => false, 'redirection' => 3]);
    return is_wp_error($res) ? [0, $res->get_error_message()] : [(int) wp_remote_retrieve_response_code($res), (string) wp_remote_retrieve_body($res)];
};
$fatal = static fn (string $body): bool => str_contains($body, 'critical error') || str_contains($body, 'Fatal error');

$page = get_page_by_path('upgrade-tours');
if ($page) {
    [$code, $body] = $fetch((string) get_permalink($page));
    $ok($code === 200 && !$fatal($body), "page with the old shortcode loads (HTTP {$code})");
    $ok(str_contains($body, 'class="readscope-grid'), 'old shortcode still renders the tour grid');
}

$tourId = (int) $wpdb->get_var("SELECT ID FROM {$wpdb->posts} WHERE post_type = 'readscope_tour' AND post_status = 'publish' ORDER BY ID LIMIT 1");
[$code, $body] = $fetch((string) get_permalink($tourId));
$ok($code === 200 && !$fatal($body), "single tour page loads (HTTP {$code})");
$ok(str_contains($body, 'readscope-booking-panel'), 'booking panel is on the tour page');

echo $fail === 0 ? "\nAll upgrade checks held.\n" : "\n{$fail} check(s) FAILED.\n";
exit($fail === 0 ? 0 : 1);
