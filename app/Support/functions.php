<?php
/**
 * Readscope Booking Public Global Helper Functions & Developer API
 *
 * Provides a standardized template engine, price formatting, and model accessor helpers
 * for theme developers, child themes, and third-party integrations.
 *
 * @package Readscope\Support
 */

declare(strict_types=1);

use Readscope\Config\Config;
use Readscope\Models\Hotel;
use Readscope\Models\Room;
use Readscope\Models\Tour;
use Readscope\Support\Money;

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('readscope_template_header')) {
    /**
     * Open a single tour or hotel page with the active theme header.
     * Block themes have no header.php, so the site menu is printed from the header template part.
     */
    function readscope_template_header(): void
    {
        $blockTheme = function_exists('wp_is_block_theme') && wp_is_block_theme() && function_exists('block_header_area');
        if (!$blockTheme) {
            if (function_exists('get_header')) {
                get_header();
            }
            return;
        }

        // Render both template parts before wp_head(), as core's block template canvas does: their blocks then queue
        // their CSS for the head. Printed late, it left the site menu unstyled at first and the page jumped.
        ob_start();
        block_header_area();
        $header = (string) ob_get_clean();

        ob_start();
        block_footer_area();
        $GLOBALS['readscope_block_footer'] = (string) ob_get_clean();

        echo '<!DOCTYPE html><html ';
        language_attributes();
        echo '><head><meta charset="' . esc_attr(get_bloginfo('charset')) . '">';
        echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
        wp_head();
        echo '</head><body ';
        body_class();
        echo '>';
        wp_body_open();
        // Block markup rendered by core, printed unchanged as core does.
        echo $header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo '<main class="wp-block-group readscope-block-main">';
    }
}

if (!function_exists('readscope_template_footer')) {
    /**
     * Close a single tour or hotel page with the active theme footer.
     */
    function readscope_template_footer(): void
    {
        $blockTheme = function_exists('wp_is_block_theme') && wp_is_block_theme() && function_exists('block_footer_area');
        if (!$blockTheme) {
            if (function_exists('get_footer')) {
                get_footer();
            }
            return;
        }

        echo '</main>';
        if (isset($GLOBALS['readscope_block_footer'])) {
            // Rendered in readscope_template_header().
            echo $GLOBALS['readscope_block_footer']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        } else {
            // A theme's copy of the template that opens the page its own way.
            block_footer_area();
        }
        wp_footer();
        echo '</body></html>';
    }
}

if (!function_exists('readscope_place_search')) {
    /**
     * Print the trip search bar on a single tour or hotel page.
     */
    function readscope_place_search(): void
    {
        do_action('readscope/place_search');
    }
}

if (!function_exists('readscope_related_place')) {
    /**
     * Print other tours and hotels in the same destination.
     */
    function readscope_related_place(): void
    {
        do_action('readscope/related_place');
    }
}

if (!function_exists('readscope_locate_template')) {
    /**
     * Locate a template and return the path for inclusion.
     *
     * Search order:
     * 1. yourtheme/readscope/$template_name
     * 2. yourtheme/$template_name
     * 3. plugins/the-readscope-tour-and-accommodation-booking/templates/$template_name
     *
     * @param string $templateName Template to locate.
     * @param string $templatePath Subdirectory in theme (default 'readscope/').
     * @param string $defaultPath  Fallback plugin template path.
     * @return string
     */
    function readscope_locate_template(string $templateName, string $templatePath = '', string $defaultPath = ''): string
    {
        if (empty($templatePath)) {
            $templatePath = (string) apply_filters('readscope/template_path', 'readscope/');
        }

        if (empty($defaultPath)) {
            $defaultPath = untrailingslashit(READSCOPE_PLUGIN_DIR) . '/templates/';
        }

        // Look within theme/child-theme first
        $template = locate_template([
            trailingslashit($templatePath) . $templateName,
            // Overrides created for 1.0.x lived in yourtheme/tourivo/.
            'tourivo/' . $templateName,
            $templateName,
        ]);

        // Fallback to plugin default template
        if (!$template || file_exists($template) === false) {
            $template = trailingslashit($defaultPath) . $templateName;
        }

        return (string) apply_filters('readscope/locate_template', $template, $templateName, $templatePath);
    }
}

if (!function_exists('readscope_get_template')) {
    /**
     * Load a template with arguments.
     *
     * @param string               $templateName Template name (e.g. 'single-tour.php' or 'cards/tour-card.php').
     * @param array<string, mixed> $args         Arguments to extract and pass into the template scope.
     * @param string               $templatePath Subdirectory in theme (default 'readscope/').
     * @param string               $defaultPath  Fallback plugin template path.
     * @return void
     */
    function readscope_get_template(string $templateName, array $args = [], string $templatePath = '', string $defaultPath = ''): void
    {
        $args = (array) apply_filters('readscope/template_args', $args, $templateName);

        $located = readscope_locate_template($templateName, $templatePath, $defaultPath);

        if (!file_exists($located)) {
            return;
        }

        // Emails carry their own styles and the voucher is a standalone print page.
        if (!str_starts_with($templateName, 'emails/') && $templateName !== 'booking-voucher.php') {
            \Readscope\Support\FrontendAssets::need(\Readscope\Support\FrontendAssets::moduleForTemplate($templateName));
        }

        do_action('readscope/before_template', $templateName, $located, $args);

        if (!empty($args)) {
            extract($args); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
        }

        include $located;

        do_action('readscope/after_template', $templateName, $located, $args);
    }
}

if (!function_exists('readscope_get_template_part')) {
    /**
     * Load a template part into a template.
     *
     * @param string               $slug Template slug (e.g. 'cards/tour' or 'booking-panel').
     * @param string               $name Template name (e.g. 'compact' or 'grid').
     * @param array<string, mixed> $args Arguments to pass into template part.
     * @return void
     */
    function readscope_get_template_part(string $slug, string $name = '', array $args = []): void
    {
        $template = '';

        if (!empty($name)) {
            $template = readscope_locate_template("{$slug}-{$name}.php");
        }

        if (empty($template) || !file_exists($template)) {
            $template = readscope_locate_template("{$slug}.php");
        }

        if (!empty($template) && file_exists($template)) {
            readscope_get_template(basename($template), $args, dirname($template));
        }
    }
}

if (!function_exists('readscope_format_price')) {
    /**
     * Format a price with currency symbol and formatting rules.
     *
     * @param float       $amount   Monetary amount.
     * @param string|null $currency Currency code or symbol (optional).
     * @return string
     */
    function readscope_format_price(float $amount, ?string $currency = null): string
    {
        return Money::format($amount, $currency);
    }
}

if (!function_exists('readscope_get_tour')) {
    /**
     * Get a Tour model instance by ID or current post.
     *
     * @param int|null $postId
     * @return Tour|null
     */
    function readscope_get_tour(?int $postId = null): ?Tour
    {
        $id = $postId ?: (int) get_the_ID();
        if ($id <= 0 || get_post_type($id) !== 'readscope_tour') {
            return null;
        }

        return new Tour($id);
    }
}

if (!function_exists('readscope_get_hotel')) {
    /**
     * Get a Hotel model instance by ID or current post.
     *
     * @param int|null $postId
     * @return Hotel|null
     */
    function readscope_get_hotel(?int $postId = null): ?Hotel
    {
        $id = $postId ?: (int) get_the_ID();
        if ($id <= 0 || get_post_type($id) !== 'readscope_hotel') {
            return null;
        }

        return new Hotel($id);
    }
}

if (!function_exists('readscope_get_room')) {
    /**
     * Get a Room model instance by ID or current post.
     *
     * @param int|null $postId
     * @return Room|null
     */
    function readscope_get_room(?int $postId = null): ?Room
    {
        $id = $postId ?: (int) get_the_ID();
        if ($id <= 0 || get_post_type($id) !== 'readscope_room') {
            return null;
        }

        return new Room($id);
    }
}

if (!function_exists('readscope_get_booking')) {
    /**
     * Retrieve booking object from database by numeric ID.
     *
     * @param int $bookingId
     * @return object|null
     */
    function readscope_get_booking(int $bookingId): ?object
    {
        global $wpdb;
        if ($bookingId <= 0 || !$wpdb) {
            return null;
        }

        $cacheKey = 'readscope_booking_' . $bookingId;
        $cached   = wp_cache_get($cacheKey, 'readscope');
        if ($cached !== false) {
            return is_object($cached) ? $cached : null;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}readscope_bookings WHERE id = %d LIMIT 1", $bookingId));
        wp_cache_set($cacheKey, $row ?: '', 'readscope', 3600);

        return $row ?: null;
    }
}

if (!function_exists('readscope_get_booking_by_code')) {
    /**
     * Retrieve booking object by reference code.
     *
     * @param string $bookingCode
     * @return object|null
     */
    function readscope_get_booking_by_code(string $bookingCode): ?object
    {
        global $wpdb;
        $bookingCode = sanitize_text_field($bookingCode);
        if (empty($bookingCode) || !$wpdb) {
            return null;
        }

        $cacheKey = 'readscope_booking_code_' . md5($bookingCode);
        $cached   = wp_cache_get($cacheKey, 'readscope');
        if ($cached !== false) {
            return is_object($cached) ? $cached : null;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}readscope_bookings WHERE booking_code = %s LIMIT 1", $bookingCode));
        wp_cache_set($cacheKey, $row ?: '', 'readscope', 3600);

        return $row ?: null;
    }
}

if (!function_exists('readscope_is_tour')) {
    /**
     * Check if currently viewing a single tour or tour archive.
     *
     * @param int|null $postId
     * @return bool
     */
    function readscope_is_tour(?int $postId = null): bool
    {
        if ($postId !== null) {
            return get_post_type($postId) === 'readscope_tour';
        }

        return is_singular('readscope_tour') || is_post_type_archive('readscope_tour') || is_tax(['readscope_destination', 'readscope_activity']);
    }
}

if (!function_exists('readscope_is_hotel')) {
    /**
     * Check if currently viewing a single hotel or hotel archive.
     *
     * @param int|null $postId
     * @return bool
     */
    function readscope_is_hotel(?int $postId = null): bool
    {
        if ($postId !== null) {
            return get_post_type($postId) === 'readscope_hotel';
        }

        return is_singular('readscope_hotel') || is_post_type_archive('readscope_hotel') || is_tax(['readscope_hotel_type', 'readscope_amenity']);
    }
}

if (!function_exists('readscope_get_destinations')) {
    /**
     * Get list of all tour destinations.
     *
     * @param array<string, mixed> $args
     * @return array<\WP_Term>
     */
    function readscope_get_destinations(array $args = []): array
    {
        $defaults = [
            'taxonomy'   => 'readscope_destination',
            'hide_empty' => false,
        ];
        $parsed = wp_parse_args($args, $defaults);
        $terms = get_terms($parsed);

        return is_array($terms) ? $terms : [];
    }
}

if (!function_exists('readscope_get_activities')) {
    /**
     * Get list of all tour activities.
     *
     * @param array<string, mixed> $args
     * @return array<\WP_Term>
     */
    function readscope_get_activities(array $args = []): array
    {
        $defaults = [
            'taxonomy'   => 'readscope_activity',
            'hide_empty' => false,
        ];
        $parsed = wp_parse_args($args, $defaults);
        $terms = get_terms($parsed);

        return is_array($terms) ? $terms : [];
    }
}

if (!function_exists('readscope_render_wishlist_button')) {
    /**
     * Render a reactive wishlist heart button for any item card or template.
     *
     * @param int    $itemId   Tour or Hotel Post ID.
     * @param string $itemType 'tour' or 'hotel'.
     * @param string $cssClass Additional custom CSS classes.
     * @return string
     */
    function readscope_render_wishlist_button(int $itemId, string $itemType = 'tour', string $cssClass = ''): string
    {
        $itemId   = absint($itemId);
        $itemType = esc_attr($itemType);
        $classes  = 'readscope-card-wishlist-btn ' . esc_attr($cssClass);

        return sprintf(
            '<button type="button" class="%s" data-id="%d" data-type="%s" aria-label="%s" title="%s"><span class="dashicons dashicons-heart"></span></button>',
            $classes,
            $itemId,
            $itemType,
            esc_attr__('Save to wishlist', 'the-readscope-tour-and-accommodation-booking'),
            esc_attr__('Save to wishlist', 'the-readscope-tour-and-accommodation-booking')
        );
    }
}

if (!function_exists('readscope_bn_number')) {
    /**
     * Convert English numbers to Bengali digits.
     *
     * @param int|float|string $number
     * @return string
     */
    function readscope_bn_number($number): string
    {
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $bn = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
        return str_replace($en, $bn, (string) $number);
    }
}

if (!function_exists('readscope_format_date')) {
    /**
     * Format a Y-m-d date with the plugin language's month name.
     *
     * @param string $date
     * @return string
     */
    function readscope_format_date(string $date): string
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}/', $date)) {
            return $date;
        }

        $stamp = strtotime(substr($date, 0, 10) . ' 12:00:00');
        if ($stamp === false) {
            return $date;
        }

        $months = [
            __('January', 'the-readscope-tour-and-accommodation-booking'), __('February', 'the-readscope-tour-and-accommodation-booking'), __('March', 'the-readscope-tour-and-accommodation-booking'),
            __('April', 'the-readscope-tour-and-accommodation-booking'), __('May', 'the-readscope-tour-and-accommodation-booking'), __('June', 'the-readscope-tour-and-accommodation-booking'),
            __('July', 'the-readscope-tour-and-accommodation-booking'), __('August', 'the-readscope-tour-and-accommodation-booking'), __('September', 'the-readscope-tour-and-accommodation-booking'),
            __('October', 'the-readscope-tour-and-accommodation-booking'), __('November', 'the-readscope-tour-and-accommodation-booking'), __('December', 'the-readscope-tour-and-accommodation-booking'),
        ];
        $label = (int) wp_date('j', $stamp) . ' ' . ($months[(int) wp_date('n', $stamp) - 1] ?? '') . ' ' . wp_date('Y', $stamp);
        $banglaDigits = (function_exists('readscope_is_bengali') && readscope_is_bengali())
            || (bool) Config::get('use_bangla_digits', false);

        return $banglaDigits ? readscope_bn_number($label) : $label;
    }
}

if (!function_exists('readscope_current_locale')) {
    /**
     * Get the active plugin locale code (e.g. 'en_US', 'bn_BD').
     *
     * @return string
     */
    function readscope_current_locale(): string
    {
        $lang = (string) Config::get('plugin_language', 'default');
        if ('bn' === $lang) {
            return 'bn_BD';
        }
        if ('en' === $lang) {
            return 'en_US';
        }

        if (function_exists('determine_locale')) {
            return determine_locale();
        }

        return function_exists('get_locale') ? get_locale() : 'en_US';
    }
}

if (!function_exists('readscope_is_bengali')) {
    /**
     * Check if the current plugin language is Bengali.
     *
     * @return bool
     */
    function readscope_is_bengali(): bool
    {
        $locale = readscope_current_locale();
        return str_starts_with($locale, 'bn');
    }
}

if (!function_exists('readscope_load_plugin_textdomain')) {
    /**
     * Centralized loader for plugin textdomain with language switcher & WP.org priority.
     *
     * Prioritizes WordPress.org translation files (/wp-content/languages/plugins/the-readscope-tour-and-accommodation-booking-{locale}.mo)
     * so community updates take precedence, falling back to bundled .mo files in the plugin directory.
     *
     * @param string|null $customLocale Optional specific locale to load.
     * @return void
     */
    function readscope_load_plugin_textdomain(?string $customLocale = null): void
    {
        if (!function_exists('unload_textdomain') || !function_exists('load_textdomain')) {
            return;
        }

        $locale = $customLocale ?: readscope_current_locale();

        unload_textdomain('the-readscope-tour-and-accommodation-booking');

        if ('en_US' === $locale || 'en' === $locale) {
            return;
        }

        $wporgFile   = defined('WP_LANG_DIR') ? WP_LANG_DIR . '/plugins/the-readscope-tour-and-accommodation-booking-' . $locale . '.mo' : '';
        $bundledFile = defined('READSCOPE_PLUGIN_DIR') ? READSCOPE_PLUGIN_DIR . 'languages/the-readscope-tour-and-accommodation-booking-' . $locale . '.mo' : '';
        $bundledPhp  = $bundledFile !== '' ? (string) preg_replace('/\.mo$/', '.l10n.php', $bundledFile) : '';

        // 1. Prioritize WP.org translation updates if available
        if (!empty($wporgFile) && file_exists($wporgFile)) {
            load_textdomain('the-readscope-tour-and-accommodation-booking', $wporgFile, $locale);
        } elseif ($bundledFile !== '' && (file_exists($bundledFile) || ($bundledPhp !== '' && file_exists($bundledPhp)))) {
            // 2. Bundled catalog. WordPress prefers the .l10n.php file beside this .mo path.
            load_textdomain('the-readscope-tour-and-accommodation-booking', $bundledFile, $locale);
        } else {
            // 3. Fallback standard loader
            // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound
            load_plugin_textdomain('the-readscope-tour-and-accommodation-booking', false, dirname(plugin_basename(READSCOPE_PLUGIN_FILE)) . '/languages');
        }
    }
}


