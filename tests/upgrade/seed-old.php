<?php
/**
 * Upgrade regression test, step 1: runs while the OLD release (1.0.0 or 1.1.x from WordPress.org) is active.
 *
 *   wp eval-file tests/upgrade/seed-old.php /path/to/snapshot.json
 *
 * Imports the demo tours/hotels/rooms with the old release's own seeder, adds the data a live site has
 * (a booking with an item, inventory, an inquiry, a log entry, changed settings, a page with a shortcode and a
 * menu link to a destination), then writes a snapshot of it all to the given file.
 */

declare(strict_types=1);

require_once __DIR__ . '/snapshot.php';

global $wpdb;
$out = $args[0] ?? '';
if ($out === '') {
    fwrite(STDERR, "Usage: wp eval-file tests/upgrade/seed-old.php /path/to/snapshot.json\n");
    exit(2);
}

wp_set_current_user(1);
$p       = readscope_upgrade_prefix();
$version = defined('TOURIVO_VERSION') ? TOURIVO_VERSION : (defined('READSCOPE_VERSION') ? READSCOPE_VERSION : '?');
echo "Seeding with {$p} {$version}\n";

$seeder = $p === 'tourivo' ? '\\Tourivo\\Database\\Seeder' : '\\Readscope\\Database\\Seeder';
$result = $seeder::run();
if (empty($result['success'])) {
    fwrite(STDERR, 'Demo import failed: ' . wp_json_encode($result) . "\n");
    exit(1);
}

$tourId = (int) $wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_status = 'publish' ORDER BY ID LIMIT 1", "{$p}_tour"));
$roomId = (int) $wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_type = %s ORDER BY ID LIMIT 1", "{$p}_room"));
if (!$tourId || !$roomId) {
    fwrite(STDERR, "Demo import created no tour or room.\n");
    exit(1);
}

$settings = get_option("{$p}_settings", []);
$settings = array_merge(is_array($settings) ? $settings : [], [
    'currency'           => 'EUR',
    'notification_email' => 'upgrade-test@example.com',
]);
update_option("{$p}_settings", $settings);

$table   = static fn (string $t): string => $wpdb->prefix . $p . '_' . $t;
$checkIn = gmdate('Y-m-d', strtotime('+30 days'));
$insert  = static function (string $table, array $row) use ($wpdb): void {
    if ($wpdb->insert($table, $row) === false) {
        fwrite(STDERR, "Insert into {$table} failed: {$wpdb->last_error}\n");
        exit(1);
    }
};

$insert($table('bookings'), [
    'booking_code'   => 'UPG-TEST-0001',
    'customer_name'  => 'Upgrade Tester',
    'customer_email' => 'guest@example.com',
    'customer_phone' => '+10000000000',
    'total_amount'   => '250.00',
    'paid_amount'    => '100.00',
    'due_amount'     => '150.00',
    'currency'       => 'EUR',
    'payment_status' => 'partial',
    'booking_status' => 'confirmed',
    'customer_notes' => 'Window seat, please. Ünïcödé ✓',
    'access_key'     => str_repeat('a1', 16),
    'ip_address'     => '127.0.0.1',
]);
$bookingId = (int) $wpdb->insert_id;

$insert($table('booking_items'), [
    'booking_id'        => $bookingId,
    'item_id'           => $tourId,
    'item_type'         => 'tour',
    'item_title'        => get_the_title($tourId),
    'check_in'          => $checkIn . ' 00:00:00',
    'adults_count'      => 2,
    'children_count'    => 1,
    'unit_price'        => '100.00',
    'total_price'       => '250.00',
    'pricing_breakdown' => wp_json_encode(['adults' => 200, 'children' => 50]),
]);
$insert($table('inventories'), [
    'item_id'        => $tourId,
    'item_type'      => 'tour',
    'event_date'     => $checkIn,
    'total_capacity' => 20,
    'booked_count'   => 3,
    'price_override' => '95.00',
]);
$insert($table('inventories'), [
    'item_id'        => $roomId,
    'item_type'      => 'room',
    'event_date'     => $checkIn,
    'total_capacity' => 5,
    'status'         => 'blocked',
]);
$insert($table('inquiries'), [
    'item_id'        => $tourId,
    'customer_name'  => 'Inquiry Person',
    'customer_email' => 'inquiry@example.com',
    'travel_date'    => $checkIn,
    'guests'         => 4,
    'message'        => 'Do you have a private option?',
]);
$insert($table('logs'), [
    'booking_id' => $bookingId,
    'action'     => 'status_changed',
    'user_id'    => 1,
    'details'    => 'pending → confirmed',
]);

wp_insert_post([
    'post_type'    => 'page',
    'post_status'  => 'publish',
    'post_title'   => 'Upgrade Tours Page',
    'post_name'    => 'upgrade-tours',
    'post_content' => "[{$p}_tours count=\"3\"]",
]);

$destination = get_terms(['taxonomy' => "{$p}_destination", 'hide_empty' => false, 'number' => 1]);
if (is_array($destination) && $destination) {
    $menuId = wp_create_nav_menu('Upgrade Menu');
    if (!is_wp_error($menuId)) {
        wp_update_nav_menu_item($menuId, 0, [
            'menu-item-type'      => 'taxonomy',
            'menu-item-object'    => "{$p}_destination",
            'menu-item-object-id' => $destination[0]->term_id,
            'menu-item-status'    => 'publish',
        ]);
    }
}

$snap = readscope_upgrade_snapshot();
$snap['from'] = $version;
file_put_contents($out, (string) wp_json_encode($snap, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

printf(
    "Snapshot: %d bookings, %d items, %d inventory rows, %d inquiries, %d logs, %d posts, %d meta rows, %d terms\n",
    count($snap['tables']['bookings']),
    count($snap['tables']['booking_items']),
    count($snap['tables']['inventories']),
    count($snap['tables']['inquiries']),
    count($snap['tables']['logs']),
    count($snap['posts']),
    count($snap['meta']),
    count($snap['terms'])
);
