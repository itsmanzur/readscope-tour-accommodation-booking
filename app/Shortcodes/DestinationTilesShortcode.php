<?php

declare(strict_types=1);

namespace Readscope\Shortcodes;

use Readscope\PostTypes\TourPostType;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Shortcode: [readscope_destinations count="6"]
 *
 * Photo tiles of the destinations with the most tours. A tile shows the photo of the newest tour there.
 *
 * @package Readscope\Shortcodes
 */
class DestinationTilesShortcode
{
    public static function register(): void
    {
        add_shortcode('readscope_destinations', [self::class, 'render']);
    }

    /**
     * @param array<string, mixed>|string $atts
     */
    public static function render(array|string $atts = []): string
    {
        \Readscope\Support\FrontendAssets::need();

        $attributes = shortcode_atts(['count' => 6], (array) $atts, 'readscope_destinations');
        $terms      = get_terms([
            'taxonomy'   => TourPostType::TAX_DESTINATION,
            'hide_empty' => true,
            'orderby'    => 'count',
            'order'      => 'DESC',
            'number'     => max(1, min(24, (int) $attributes['count'])),
        ]);
        if (!is_array($terms)) {
            return '';
        }

        // One query for all tiles: the newest tours with a photo, then the first of them in each place.
        $tours = get_posts([
            'post_type'      => TourPostType::POST_TYPE,
            'post_status'    => 'publish',
            'posts_per_page' => 100,
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Only tours with a photo.
            'meta_key'       => '_thumbnail_id',
        ]);
        $photos = [];
        foreach ($tours as $tour) {
            $places = get_the_terms($tour, TourPostType::TAX_DESTINATION);
            foreach (is_array($places) ? $places : [] as $place) {
                $photos[$place->term_id] ??= (int) get_post_thumbnail_id($tour);
            }
        }

        // Hotels share the destinations, so a place can be in use without a tour.
        $terms = array_filter($terms, static fn ($term): bool => isset($photos[$term->term_id]));
        if (function_exists('_prime_post_caches')) {
            _prime_post_caches(array_map(static fn ($term): int => $photos[$term->term_id], $terms), false, true);
        }

        $tiles = [];
        foreach ($terms as $term) {
            $link = get_term_link($term);
            if (is_string($link)) {
                $tiles[] = self::tile($link, $term->name, wp_get_attachment_image($photos[$term->term_id], 'readscope-card', false, ['alt' => '', 'loading' => 'lazy']));
            }
        }

        return self::grid($tiles);
    }

    /**
     * @param array<int, string> $tiles
     */
    public static function grid(array $tiles): string
    {
        return $tiles === [] ? '' : '<ul class="readscope-destinations">' . implode('', $tiles) . '</ul>';
    }

    /**
     * @param string $image Escaped <img> tag.
     */
    public static function tile(string $link, string $name, string $image): string
    {
        return '<li><a href="' . esc_url($link) . '">' . $image . '<span>' . esc_html($name) . '</span></a></li>';
    }
}
