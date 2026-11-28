<?php
/**
 * Shared by the upgrade regression test (tests/upgrade/seed-old.php and verify.php).
 *
 * Takes a snapshot of everything the plugin stores: custom table rows, its posts with meta and terms,
 * its taxonomies and the settings option. Values are rewritten from the 1.0.x "tourivo" names to the
 * "readscope" names, so a snapshot taken under 1.0.0 can be compared with one taken after the upgrade.
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

/**
 * "tourivo" when the active plugin is 1.0.x, otherwise "readscope".
 */
function readscope_upgrade_prefix(): string
{
    return defined('TOURIVO_VERSION') ? 'tourivo' : 'readscope';
}

/**
 * Old names → new names in any string.
 */
function readscope_upgrade_normalize(string $value): string
{
    return str_replace(['tourivo', 'Tourivo', 'TOURIVO'], ['readscope', 'Readscope', 'READSCOPE'], $value);
}

/**
 * @param array<string, string[]>|null $columns Columns to read per table (from the old snapshot); null reads all.
 * @return array<string, mixed>
 */
function readscope_upgrade_snapshot(?array $columns = null): array
{
    global $wpdb;
    $p    = readscope_upgrade_prefix();
    $snap = ['tables' => [], 'columns' => [], 'posts' => [], 'meta' => [], 'terms' => [], 'relationships' => [], 'settings' => []];

    foreach (['bookings', 'booking_items', 'inquiries', 'inventories', 'logs'] as $t) {
        $table = $wpdb->prefix . $p . '_' . $t;
        $cols  = $columns[$t] ?? $wpdb->get_col("SHOW COLUMNS FROM {$table}"); // phpcs:ignore
        $snap['columns'][$t] = $cols;
        $list = implode(', ', array_map(static fn (string $c): string => '`' . esc_sql($c) . '`', $cols));
        $rows = $wpdb->get_results("SELECT {$list} FROM {$table} ORDER BY id", ARRAY_A); // phpcs:ignore
        $snap['tables'][$t] = array_map('readscope_upgrade_row', is_array($rows) ? $rows : []);
    }

    $types = ["{$p}_tour", "{$p}_hotel", "{$p}_room", 'page', 'nav_menu_item'];
    $in    = "'" . implode("','", array_map('esc_sql', $types)) . "'";
    $posts = $wpdb->get_results("SELECT ID, post_type, post_title, post_name, post_status, post_content, post_parent FROM {$wpdb->posts} WHERE post_type IN ({$in}) ORDER BY ID", ARRAY_A); // phpcs:ignore
    $snap['posts'] = array_map('readscope_upgrade_row', (array) $posts);

    $ids = array_map('intval', array_column((array) $posts, 'ID'));
    if ($ids) {
        $idList = implode(',', $ids);
        $meta   = $wpdb->get_results("SELECT post_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id IN ({$idList}) AND meta_key NOT IN ('_edit_lock', '_edit_last') ORDER BY post_id, meta_key, meta_id", ARRAY_A); // phpcs:ignore
        $snap['meta'] = array_map('readscope_upgrade_row', (array) $meta);
        $rel = $wpdb->get_results("SELECT tr.object_id, tt.taxonomy, t.slug FROM {$wpdb->term_relationships} tr JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id JOIN {$wpdb->terms} t ON t.term_id = tt.term_id WHERE tr.object_id IN ({$idList}) ORDER BY tr.object_id, tt.taxonomy, t.slug", ARRAY_A); // phpcs:ignore
        $snap['relationships'] = array_map('readscope_upgrade_row', (array) $rel);
    }

    $terms = $wpdb->get_results($wpdb->prepare("SELECT t.term_id, t.name, t.slug, tt.taxonomy, tt.parent, tt.description FROM {$wpdb->terms} t JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = t.term_id WHERE tt.taxonomy LIKE %s ORDER BY t.term_id", $wpdb->esc_like($p . '_') . '%'), ARRAY_A); // phpcs:ignore
    $snap['terms'] = array_map('readscope_upgrade_row', (array) $terms);

    $settings = get_option($p . '_settings', []);
    $snap['settings'] = json_decode(readscope_upgrade_normalize((string) wp_json_encode(is_array($settings) ? $settings : [])), true);

    return $snap;
}

/**
 * One row as a normalized JSON string, so rows compare as a whole.
 *
 * @param array<string, mixed> $row
 */
function readscope_upgrade_row(array $row): string
{
    return readscope_upgrade_normalize((string) wp_json_encode($row));
}
