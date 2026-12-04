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

    /** Set when something on this request rendered Readscope markup. */
    private static bool $needed = false;

    /**
     * Report that Readscope markup is being rendered. Safe to call at any point and more than once.
     */
    public static function need(): void
    {
        self::$needed = true;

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
        if (!wp_style_is(self::HANDLE, 'registered') || wp_style_is(self::HANDLE, 'enqueued')) {
            return;
        }

        wp_enqueue_style(self::HANDLE);
        Typography::enqueue();
        wp_enqueue_script(self::HANDLE);

        do_action('readscope/assets/enqueued');
    }

    /**
     * Whether the main query alone shows that the page needs the assets.
     */
    public static function isNeededForRequest(): bool
    {
        return (bool) apply_filters('readscope/assets/needed', self::detect());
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
        self::$needed = false;
    }

    private static function detect(): bool
    {
        $types      = [TourPostType::POST_TYPE, HotelPostType::POST_TYPE, RoomPostType::POST_TYPE];
        $taxonomies = [TourPostType::TAX_DESTINATION, TourPostType::TAX_ACTIVITY, TourPostType::TAX_FEATURE, HotelPostType::TAX_AMENITY];

        if (is_singular($types) || is_post_type_archive($types) || is_tax($taxonomies)) {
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
