<?php
/**
 * Benchmark helper for tests/bench/budget.mjs. Copy into wp-content/mu-plugins on a TEST site only.
 *
 * ?rsbench=1    appends the number of database queries of the request as an HTML comment.
 * ?rsbench=off  the same, with this plugin switched off for the request (the baseline).
 * &rsskip=slug  also switches off other plugins whose path contains the slug.
 */

if (!isset($_GET['rsbench'])) {
    return;
}

add_filter('option_active_plugins', static function ($plugins) {
    $skip = array_filter(array_map('sanitize_key', explode(',', (string) wp_unslash($_GET['rsskip'] ?? ''))));
    if ($_GET['rsbench'] === 'off') {
        $skip[] = 'readscope-tour-and-accommodation-booking';
    }

    return array_values(array_filter((array) $plugins, static function ($plugin) use ($skip) {
        foreach ($skip as $slug) {
            if (strpos((string) $plugin, $slug) !== false) {
                return false;
            }
        }

        return true;
    }));
});

add_action('shutdown', static function () {
    global $wpdb;
    echo "\n<!-- rsbench queries=" . (int) $wpdb->num_queries . " -->";
}, PHP_INT_MAX);
