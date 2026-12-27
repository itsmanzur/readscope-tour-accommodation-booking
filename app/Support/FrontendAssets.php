<?php

declare(strict_types=1);

namespace Readscope\Support;

use Readscope\Config\Config;
use Readscope\PostTypes\HotelPostType;
use Readscope\PostTypes\RoomPostType;
use Readscope\PostTypes\TourPostType;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Decides on which front-end pages the booking stylesheet, script and fonts are loaded.
 *
 * The handles are registered on every page (nothing is printed for that). They are enqueued:
 * - in the head, when the request is known to need them: tour, hotel and room pages, their archives, content with
 *   a Readscope shortcode or block (Elementor data included), and the optional travel homepage;
 * - otherwise as soon as anything renders Readscope markup (shortcode in a widget, a theme template, a PHP
 *   do_shortcode() call). WordPress then prints the late stylesheet in the footer.
 *
 * Filters: readscope/assets/needed (bool) overrides the head decision, for example to load everywhere on a site
 * that styles its own markup with Readscope classes. Add-ons that render their own markup call
 * do_action('readscope/assets/enqueue') and can hook readscope/assets/enqueued to load alongside.
 */
final class FrontendAssets
{
    public const HANDLE = 'readscope-frontend';

    /**
     * Parts of the booking script that load only where their markup is. The selector lets the core script
     * fetch a module the server did not know about (a theme's own copy of a template, a popup builder).
     */
    public const MODULES = [
        'panel'    => ['file' => 'js/readscope-panel.js', 'selector' => '.readscope-booking-panel'],
        'search'   => ['file' => 'js/readscope-search.js', 'selector' => '.readscope-search-form, .readscope-guest-stepper'],
        'filters'  => ['file' => 'js/readscope-filters.js', 'selector' => '.readscope-live-filter-wrapper'],
        'contact'  => ['file' => 'js/readscope-contact.js', 'selector' => '.readscope-contact-form'],
        'lightbox' => ['file' => 'js/readscope-lightbox.js', 'selector' => '.readscope-hero-img, .readscope-featured-banner, .readscope-gallery-item, .readscope-gallery-grid, .readscope-room-card-img'],
    ];

    /** Front-end templates that need a module. */
    private const TEMPLATE_MODULES = ['booking-panel.php' => 'panel', 'search-bar.php' => 'search'];

    /** Set when something on this request rendered Readscope markup. */
    private static bool $needed = false;

    /** @var array<string, true> Modules asked for on this request. */
    private static array $modules = [];

    /**
     * Report that Readscope markup is being rendered. Safe to call at any point and more than once.
     * Pass module names (keys of MODULES) the markup needs.
     */
    public static function need(string ...$modules): void
    {
        self::$needed = true;
        foreach ($modules as $module) {
            if (isset(self::MODULES[$module])) {
                self::$modules[$module] = true;
            }
        }

        // Block themes render content before wp_head: wait, so the stylesheet keeps its normal place in the queue.
        if (function_exists('did_action') && did_action('wp_enqueue_scripts')) {
            self::enqueue();
        }
    }

    /**
     * Runs on wp_enqueue_scripts, after the handles are registered.
     */
    public static function enqueueIfNeeded(): void
    {
        if (self::$needed || self::isNeededForRequest()) {
            self::enqueue();
        }
    }

    public static function enqueue(): void
    {
        if (!wp_style_is(self::HANDLE, 'registered')) {
            return;
        }

        $first = !wp_style_is(self::HANDLE, 'enqueued');
        if ($first) {
            wp_enqueue_style(self::HANDLE);
            Typography::enqueue();
            wp_enqueue_script(self::HANDLE);
        }

        foreach (array_keys(self::$modules) as $module) {
            wp_enqueue_script(self::moduleHandle($module));
        }

        if ($first) {
            do_action('readscope/assets/enqueued');
        }
    }

    /**
     * The colours and corners chosen in Settings, as CSS variables.
     */
    public static function colorVariables(): string
    {
        $primaryColor = (string) Config::get('primary_color', '#0d9488');
        $primaryHover = (string) Config::get('primary_hover', '#0f766e');
        $accentColor  = (string) Config::get('accent_color', '#f59e0b');
        $borderRadius = (string) Config::get('border_radius', '8px');
        $btnTextColor = (string) Config::get('button_text_color', '#ffffff');

        $primaryText = $primaryColor;
        // WCAG 2.2 AA: keep button text and brand-coloured text readable whatever colours the admin picked.
        if (apply_filters('readscope/enforce_color_contrast', true)) {
            $primaryText  = Color::ensureContrast($primaryColor, '#f1f5f9');
            $primaryColor = Color::ensureContrast($primaryColor, $btnTextColor);
            $primaryHover = Color::ensureContrast($primaryHover, $btnTextColor);
        }

        return ":root {
            --trv-primary: {$primaryColor};
            --trv-primary-text: {$primaryText};
            --trv-primary-hover: {$primaryHover};
            --trv-accent: {$accentColor};
            --trv-radius: {$borderRadius};
            --trv-btn-color: {$btnTextColor};
        }";
    }

    public static function moduleHandle(string $module): string
    {
        return 'readscope-' . $module;
    }

    public static function moduleForTemplate(string $templateName): string
    {
        return self::TEMPLATE_MODULES[$templateName] ?? '';
    }

    /**
     * Register the module scripts (after the core script).
     */
    public static function registerModules(): void
    {
        foreach (self::MODULES as $name => $module) {
            wp_register_script(self::moduleHandle($name), READSCOPE_PLUGIN_URL . 'assets/' . $module['file'], [self::HANDLE], self::version($module['file']), true);
        }
    }

    /**
     * Module URLs and selectors for the core script.
     *
     * @return array<string, array{src: string, selector: string}>
     */
    public static function moduleData(): array
    {
        $data = [];
        foreach (self::MODULES as $name => $module) {
            $data[$name] = [
                'src'      => READSCOPE_PLUGIN_URL . 'assets/' . $module['file'] . '?ver=' . rawurlencode(self::version($module['file'])),
                'selector' => $module['selector'],
            ];
        }

        return $data;
    }

    private static function version(string $file): string
    {
        $path = READSCOPE_PLUGIN_DIR . 'assets/' . $file;

        return file_exists($path) ? (string) filemtime($path) : READSCOPE_VERSION;
    }

    /**
     * Whether the main query alone shows that the page needs the assets.
     */
    public static function isNeededForRequest(): bool
    {
        $detected = self::detect();

        return (bool) apply_filters('readscope/assets/needed', $detected);
    }

    /**
     * Whether post content (or its Elementor data) contains a Readscope shortcode, block or widget.
     */
    public static function contentUsesPlugin(string $content, string $elementorData = ''): bool
    {
        if (preg_match('/\[(?:readscope|tourivo)_[a-z_]+|<!--\s+wp:(?:readscope|tourivo)\//', $content) === 1) {
            return true;
        }

        return $elementorData !== ''
            && preg_match('/"widgetType":"(?:readscope|tourivo)_|\[(?:readscope|tourivo)_/', $elementorData) === 1;
    }

    /**
     * @internal For tests.
     */
    public static function reset(): void
    {
        self::$needed  = false;
        self::$modules = [];
    }

    private static function detect(): bool
    {
        $types      = [TourPostType::POST_TYPE, HotelPostType::POST_TYPE, RoomPostType::POST_TYPE];
        $taxonomies = [TourPostType::TAX_DESTINATION, TourPostType::TAX_ACTIVITY, TourPostType::TAX_FEATURE, HotelPostType::TAX_AMENITY];

        if (is_singular($types)) {
            self::$modules['lightbox'] = true; // Featured photo, gallery and room photos.
            return true;
        }

        if (is_post_type_archive($types) || is_tax($taxonomies)) {
            return true;
        }

        if (is_front_page() && apply_filters('readscope/travel_homepage', (bool) Config::get('travel_homepage', false))) {
            return true;
        }

        if (!is_singular()) {
            return false;
        }

        $post = get_queried_object();
        if (!$post instanceof \WP_Post) {
            return false;
        }

        $elementor = get_post_meta($post->ID, '_elementor_data', true);

        return self::contentUsesPlugin((string) $post->post_content, is_string($elementor) ? $elementor : '');
    }
}
