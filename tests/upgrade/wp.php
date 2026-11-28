<?php
/**
 * Small stand-in for WP-CLI used by tests/upgrade/run.sh, so the upgrade test runs the same way locally and in CI.
 *
 *   php wp.php <wp-dir> install <url>              Create the database (from DB_* env vars) and install WordPress.
 *   php wp.php <wp-dir> activate <plugin-file>     Activate a plugin, running its activation hook.
 *   php wp.php <wp-dir> admin-visit                Load wp-admin as user 1 and fire admin_init (what the first dashboard visit does).
 *   php wp.php <wp-dir> eval-file <file> [args...] Load WordPress as user 1 and run a script with $args set.
 */

declare(strict_types=1);

error_reporting(E_ALL);

[$self, $dir, $command] = array_pad($argv, 3, '');
$rest = array_slice($argv, 3);
$dir  = rtrim($dir, '/\\');

$_SERVER['HTTP_HOST']   = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['SERVER_NAME'] = 'localhost';

switch ($command) {
    case 'install':
        $url  = $rest[0] ?? 'http://127.0.0.1:8090';
        $host = getenv('DB_HOST') ?: '127.0.0.1';
        $name = getenv('DB_NAME') ?: 'readscope_upgrade';
        $user = getenv('DB_USER') ?: 'root';
        $pass = (string) getenv('DB_PASSWORD');
        [$h, $port] = array_pad(explode(':', $host, 2), 2, null);

        $db = new mysqli($h, $user, $pass, '', $port ? (int) $port : 3306);
        $db->query("DROP DATABASE IF EXISTS `{$name}`");
        $db->query("CREATE DATABASE `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $db->close();

        $config = file_get_contents($dir . '/wp-config-sample.php');
        $config = str_replace(
            ["'database_name_here'", "'username_here'", "'password_here'", "'localhost'"],
            [var_export($name, true), var_export($user, true), var_export($pass, true), var_export($host, true)],
            (string) $config
        );
        $extra  = "define('WP_DEBUG', true);\ndefine('WP_DEBUG_LOG', true);\ndefine('WP_DEBUG_DISPLAY', false);\n";
        $extra .= "define('WP_HOME', " . var_export($url, true) . ");\ndefine('WP_SITEURL', " . var_export($url, true) . ");\n";
        $extra .= "define('DISABLE_WP_CRON', true);\n";
        $config = str_replace("define( 'WP_DEBUG', false );", $extra, $config);
        file_put_contents($dir . '/wp-config.php', $config);

        define('WP_INSTALLING', true);
        require $dir . '/wp-load.php';
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $result = wp_install('Upgrade Test', 'admin', 'admin@example.com', false, '', wp_generate_password(24));
        update_option('permalink_structure', '');
        echo 'Installed WordPress ' . get_bloginfo('version') . ' (user ' . (int) $result['user_id'] . ")\n";
        exit(0);

    case 'activate':
        require $dir . '/wp-load.php';
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
        wp_set_current_user(1);
        $res = activate_plugin($rest[0] ?? '');
        if (is_wp_error($res)) {
            fwrite(STDERR, 'Activation failed: ' . $res->get_error_message() . "\n");
            exit(1);
        }
        echo "Activated {$rest[0]}\n";
        exit(0);

    case 'admin-visit':
        define('WP_ADMIN', true);
        $_SERVER['REQUEST_URI'] = '/wp-admin/';
        require $dir . '/wp-load.php';
        require_once ABSPATH . 'wp-admin/includes/admin.php';
        wp_set_current_user(1);
        do_action('admin_init');
        echo "admin_init done\n";
        exit(0);

    case 'eval-file':
        require $dir . '/wp-load.php';
        wp_set_current_user(1);
        $args = array_slice($rest, 1);
        require $rest[0];
        exit(0);
}

fwrite(STDERR, "Usage: php wp.php <wp-dir> install|activate|eval-file ...\n");
exit(2);
