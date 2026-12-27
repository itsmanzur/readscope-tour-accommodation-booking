<?php

declare(strict_types=1);

namespace Readscope\Shortcodes;

use Readscope\Models\Hotel;
use Readscope\Models\Tour;
use Readscope\PostTypes\HotelPostType;
use Readscope\PostTypes\TourPostType;
use WP_Query;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class FilterSearchShortcode
 *
 * Shortcode: [readscope_filter_search type="tour" columns="3" count="9" layout="top"]
 *
 * @package Readscope\Shortcodes
 */
class FilterSearchShortcode
{
    private const PRICE_STEP = 50;

    /** Top of the budget slider when nothing listed has a price. */
    private const DEFAULT_PRICE_CEILING = 5000;

    public static function register(): void
    {
        add_shortcode('readscope_filter_search', [self::class, 'render']);
    }

    /**
     * Render the Live Search & AJAX Filter interface.
     *
     * @param array<string, mixed>|string $atts
     * @return string
     */
    public static function render(array|string $atts = []): string
    {
        \Readscope\Support\FrontendAssets::need('filters');

        $attributes = shortcode_atts([
            'type'    => 'tour', // 'tour' or 'hotel'
            'columns' => 3,
            'count'   => 9,
            'layout'  => 'top', // 'top' or 'sidebar'
        ], (array) $atts, 'readscope_filter_search');

        $type = ($attributes['type'] === 'hotel') ? 'hotel' : 'tour';
        $cols = max(1, min(4, (int) $attributes['columns']));
        $count = max(1, min(50, (int) $attributes['count']));
        $layout = $attributes['layout'] === 'sidebar' ? 'sidebar' : 'top';

        $destinations = get_terms([
            'taxonomy'   => TourPostType::TAX_DESTINATION,
            'hide_empty' => false,
        ]);

        $activities = ($type === 'tour') ? get_terms([
            'taxonomy'   => TourPostType::TAX_ACTIVITY,
            'hide_empty' => false,
        ]) : [];

        $currency = (string) apply_filters('readscope/currency_symbol', (string) \Readscope\Config\Config::get('currency_symbol', '$'));
        $priceCeiling = self::priceCeiling($type);

        ob_start();
        ?>
        <div class="readscope-live-filter-wrapper readscope-layout-<?php echo esc_attr($layout); ?>" 
             data-type="<?php echo esc_attr($type); ?>" 
             data-columns="<?php echo esc_attr((string) $cols); ?>" 
             data-count="<?php echo esc_attr((string) $count); ?>">

            <!-- Filter Controls Bar -->
            <form class="readscope-filter-form">
                <div class="readscope-filter-grid">
                    <!-- Keyword Search -->
                    <div class="readscope-filter-col filter-keyword">
                        <label for="filter-keyword-<?php echo esc_attr($type); ?>">🔍 <?php esc_html_e('Search', 'the-readscope-tour-and-accommodation-booking'); ?></label>
                        <input type="text" id="filter-keyword-<?php echo esc_attr($type); ?>" name="s" class="readscope-filter-input" placeholder="<?php echo $type === 'hotel' ? esc_attr__('Search hotels, cities...', 'the-readscope-tour-and-accommodation-booking') : esc_attr__('Search trips, keywords...', 'the-readscope-tour-and-accommodation-booking'); ?>">
                    </div>

                    <!-- Destination -->
                    <div class="readscope-filter-col filter-destination">
                        <label for="filter-dest-<?php echo esc_attr($type); ?>">📍 <?php esc_html_e('Destination', 'the-readscope-tour-and-accommodation-booking'); ?></label>
                        <select id="filter-dest-<?php echo esc_attr($type); ?>" name="destination" class="readscope-filter-select">
                            <option value=""><?php esc_html_e('All Destinations', 'the-readscope-tour-and-accommodation-booking'); ?></option>
                            <?php if (!empty($destinations) && !is_wp_error($destinations)) : foreach ($destinations as $dest) : ?>
                                <option value="<?php echo esc_attr($dest->slug); ?>"><?php echo esc_html($dest->name); ?></option>
                            <?php endforeach; endif; ?>
                        </select>
                    </div>

                    <?php if ($type === 'tour') : ?>
                        <!-- Activity Type -->
                        <div class="readscope-filter-col filter-activity">
                            <label for="filter-act-<?php echo esc_attr($type); ?>">🏷️ <?php esc_html_e('Activity', 'the-readscope-tour-and-accommodation-booking'); ?></label>
                            <select id="filter-act-<?php echo esc_attr($type); ?>" name="activity" class="readscope-filter-select">
                                <option value=""><?php esc_html_e('All Activities', 'the-readscope-tour-and-accommodation-booking'); ?></option>
                                <?php if (!empty($activities) && !is_wp_error($activities)) : foreach ($activities as $act) : ?>
                                    <option value="<?php echo esc_attr($act->slug); ?>"><?php echo esc_html($act->name); ?></option>
                                <?php endforeach; endif; ?>
                            </select>
                        </div>

                        <!-- Duration Filter -->
                        <div class="readscope-filter-col filter-duration">
                            <label for="filter-dur-<?php echo esc_attr($type); ?>">⏱️ <?php esc_html_e('Duration', 'the-readscope-tour-and-accommodation-booking'); ?></label>
                            <select id="filter-dur-<?php echo esc_attr($type); ?>" name="duration" class="readscope-filter-select">
                                <option value=""><?php esc_html_e('Any Duration', 'the-readscope-tour-and-accommodation-booking'); ?></option>
                                <option value="short"><?php esc_html_e('1 - 3 Days', 'the-readscope-tour-and-accommodation-booking'); ?></option>
                                <option value="medium"><?php esc_html_e('4 - 7 Days', 'the-readscope-tour-and-accommodation-booking'); ?></option>
                                <option value="long"><?php esc_html_e('8+ Days', 'the-readscope-tour-and-accommodation-booking'); ?></option>
                            </select>
                        </div>
                    <?php else : ?>
                        <!-- Star Rating for Hotels -->
                        <div class="readscope-filter-col filter-rating">
                            <label for="filter-stars-<?php echo esc_attr($type); ?>">⭐ <?php esc_html_e('Star Rating', 'the-readscope-tour-and-accommodation-booking'); ?></label>
                            <select id="filter-stars-<?php echo esc_attr($type); ?>" name="star_rating" class="readscope-filter-select">
                                <option value=""><?php esc_html_e('All Ratings', 'the-readscope-tour-and-accommodation-booking'); ?></option>
                                <option value="5">★★★★★ (5 Star)</option>
                                <option value="4">★★★★☆ (4+ Star)</option>
                                <option value="3">★★★☆☆ (3+ Star)</option>
                            </select>
                        </div>
                    <?php endif; ?>

                    <!-- Price Range Slider -->
                    <div class="readscope-filter-col filter-price">
                        <div class="price-header-labels">
                            <label>💰 <?php esc_html_e('Max Budget:', 'the-readscope-tour-and-accommodation-booking'); ?></label>
                            <span class="readscope-price-display"><strong><?php echo esc_html($currency); ?><span class="price-val-indicator"><?php echo esc_html((string) $priceCeiling); ?></span></strong></span>
                        </div>
                        <input type="range" name="max_price" class="readscope-filter-range" min="0" max="<?php echo esc_attr((string) $priceCeiling); ?>" step="<?php echo esc_attr((string) self::PRICE_STEP); ?>" value="<?php echo esc_attr((string) $priceCeiling); ?>">
                    </div>

                    <!-- Sort Order -->
                    <div class="readscope-filter-col filter-sort">
                        <label for="filter-sort-<?php echo esc_attr($type); ?>">🔀 <?php esc_html_e('Sort By', 'the-readscope-tour-and-accommodation-booking'); ?></label>
                        <select id="filter-sort-<?php echo esc_attr($type); ?>" name="orderby" class="readscope-filter-select">
                            <option value="newest"><?php esc_html_e('Newest First', 'the-readscope-tour-and-accommodation-booking'); ?></option>
                            <option value="price_low"><?php esc_html_e('Price: Low to High', 'the-readscope-tour-and-accommodation-booking'); ?></option>
                            <option value="price_high"><?php esc_html_e('Price: High to Low', 'the-readscope-tour-and-accommodation-booking'); ?></option>
                            <option value="rating"><?php esc_html_e('Customer Rating', 'the-readscope-tour-and-accommodation-booking'); ?></option>
                            <option value="title"><?php esc_html_e('Title: A to Z', 'the-readscope-tour-and-accommodation-booking'); ?></option>
                        </select>
                    </div>

                    <!-- Reset Button -->
                    <div class="readscope-filter-col filter-reset">
                        <button type="button" class="readscope-btn-reset-filters">
                            <span class="dashicons dashicons-image-rotate"></span> <?php esc_html_e('Reset', 'the-readscope-tour-and-accommodation-booking'); ?>
                        </button>
                    </div>
                </div>
            </form>

            <!-- Results Counter & Live Grid -->
            <div class="readscope-filter-results-bar">
                <p class="readscope-results-counter">
                    <span class="dashicons dashicons-list-view"></span> <span class="counter-num">...</span> <?php esc_html_e('items found', 'the-readscope-tour-and-accommodation-booking'); ?>
                </p>
            </div>

            <div class="readscope-filter-grid-container" style="position: relative; min-height: 200px;">
                <div class="readscope-filter-loader" style="display: none;">
                    <span class="dashicons dashicons-update spin"></span>
                </div>
                <div class="readscope-grid readscope-live-results" style="--trv-grid-cols: <?php echo esc_attr((string)$cols); ?>;">
                    <!-- Pre-rendered Initial Posts -->
                    <?php
                    \Readscope\Support\Html::print(self::queryAndRender([
                        'type'     => sanitize_key($type),
                        'columns'  => absint($cols),
                        'count'    => absint($count),
                    ]));
                    ?>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean() ?: '';
    }

    /**
     * The highest price of the published tours or hotels, rounded up to the slider step.
     *
     * @param string $type 'tour' or 'hotel'.
     * @return int
     */
    public static function priceCeiling(string $type): int
    {
        $isHotel = $type === 'hotel';
        $key = $isHotel ? '_readscope_min_price' : '_readscope_base_price';

        // phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_key
        $dearest = get_posts([
            'post_type'      => $isHotel ? HotelPostType::POST_TYPE : TourPostType::POST_TYPE,
            'post_status'    => 'publish',
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_key'       => $key,
            'orderby'        => 'meta_value_num',
            'order'          => 'DESC',
        ]);
        // phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_meta_key

        $highest = $dearest ? (float) get_post_meta((int) $dearest[0], $key, true) : 0.0;

        return $highest > 0 ? (int) ceil($highest / self::PRICE_STEP) * self::PRICE_STEP : self::DEFAULT_PRICE_CEILING;
    }

    /**
     * Sort by a numeric meta value without dropping the items that do not have it (a new tour has no rating yet).
     *
     * The NOT EXISTS clause is the one to sort by: its join is limited to this meta key, so it holds the
     * value when there is one and NULL when there is none.
     *
     * @param array<string, mixed> $args  WP_Query arguments.
     * @param string               $key   Meta key.
     * @param string               $order ASC or DESC.
     * @return array<string, mixed>
     */
    private static function sortByMeta(array $args, string $key, string $order): array
    {
        // phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_query
        $args['meta_query'] = array_merge((array) ($args['meta_query'] ?? []), [[
            'relation'        => 'OR',
            'readscope_has'   => ['key' => $key, 'compare' => 'EXISTS'],
            'readscope_value' => ['key' => $key, 'compare' => 'NOT EXISTS', 'type' => 'DECIMAL(12,2)'],
        ]]);
        // phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_meta_query
        $args['orderby'] = ['readscope_value' => $order, 'date' => 'DESC'];

        return $args;
    }

    /**
     * Query and render cards HTML for filter requests.
     *
     * @param array<string, mixed> $params
     * @return string
     */
    public static function queryAndRender(array $params): string
    {
        $type = ($params['type'] ?? 'tour') === 'hotel' ? 'hotel' : 'tour';
        $postType = ($type === 'hotel') ? HotelPostType::POST_TYPE : TourPostType::POST_TYPE;
        $count = max(1, min(50, (int) ($params['count'] ?? 9)));
        $keyword = sanitize_text_field((string) ($params['s'] ?? ''));
        $destination = sanitize_text_field((string) ($params['destination'] ?? ''));
        $activity = sanitize_text_field((string) ($params['activity'] ?? ''));
        $duration = sanitize_text_field((string) ($params['duration'] ?? ''));
        $starRating = (int) ($params['star_rating'] ?? 0);
        $maxPrice = isset($params['max_price']) ? (float) $params['max_price'] : 0.0;
        $orderby = sanitize_text_field((string) ($params['orderby'] ?? 'newest'));

        $args = [
            'post_type'      => $postType,
            'post_status'    => 'publish',
            'posts_per_page' => $count,
        ];

        if (!empty($keyword)) {
            $args['s'] = $keyword;
        }

        // phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_tax_query, WordPress.DB.SlowDBQuery.slow_db_query_meta_query, WordPress.DB.SlowDBQuery.slow_db_query_meta_key
        $taxQuery = [];
        if (!empty($destination)) {
            $taxQuery[] = [
                'taxonomy' => TourPostType::TAX_DESTINATION,
                'field'    => 'slug',
                'terms'    => $destination,
            ];
        }
        if ($type === 'tour' && !empty($activity)) {
            $taxQuery[] = [
                'taxonomy' => TourPostType::TAX_ACTIVITY,
                'field'    => 'slug',
                'terms'    => $activity,
            ];
        }
        if (!empty($taxQuery)) {
            $args['tax_query'] = $taxQuery;
        }

        $metaQuery = [];
        if ($type === 'tour' && $maxPrice > 0) {
            $metaQuery[] = [
                'key'     => '_readscope_base_price',
                'value'   => $maxPrice,
                'type'    => 'NUMERIC',
                'compare' => '<=',
            ];
        } elseif ($type === 'hotel' && $maxPrice > 0) {
            $metaQuery[] = [
                'key'     => '_readscope_min_price',
                'value'   => $maxPrice,
                'type'    => 'NUMERIC',
                'compare' => '<=',
            ];
        }

        if ($type === 'tour' && !empty($duration)) {
            if ($duration === 'short') {
                $metaQuery[] = [
                    'key'     => '_readscope_duration_days',
                    'value'   => [1, 3],
                    'type'    => 'NUMERIC',
                    'compare' => 'BETWEEN',
                ];
            } elseif ($duration === 'medium') {
                $metaQuery[] = [
                    'key'     => '_readscope_duration_days',
                    'value'   => [4, 7],
                    'type'    => 'NUMERIC',
                    'compare' => 'BETWEEN',
                ];
            } elseif ($duration === 'long') {
                $metaQuery[] = [
                    'key'     => '_readscope_duration_days',
                    'value'   => 8,
                    'type'    => 'NUMERIC',
                    'compare' => '>=',
                ];
            }
        }

        if ($type === 'hotel' && $starRating > 0) {
            $metaQuery[] = [
                'key'     => '_readscope_star_rating',
                'value'   => $starRating,
                'type'    => 'NUMERIC',
                'compare' => '>=',
            ];
        }

        if (!empty($metaQuery)) {
            $args['meta_query'] = $metaQuery;
        }

        // Sorting
        switch ($orderby) {
            case 'price_low':
                $args = self::sortByMeta($args, ($type === 'tour') ? '_readscope_base_price' : '_readscope_min_price', 'ASC');
                break;
            case 'price_high':
                $args = self::sortByMeta($args, ($type === 'tour') ? '_readscope_base_price' : '_readscope_min_price', 'DESC');
                break;
            case 'rating':
                $args = self::sortByMeta($args, '_readscope_average_rating', 'DESC');
                break;
            case 'title':
                $args['orderby'] = 'title';
                $args['order'] = 'ASC';
                break;
            case 'newest':
            default:
                $args['orderby'] = 'date';
                $args['order'] = 'DESC';
                break;
        }

        $query = new WP_Query($args);
        // phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_tax_query, WordPress.DB.SlowDBQuery.slow_db_query_meta_query, WordPress.DB.SlowDBQuery.slow_db_query_meta_key

        if (!$query->have_posts()) {
            return '<div class="readscope-no-results-msg" style="grid-column: 1 / -1; text-align: center; padding: 40px 20px; color: #64748b;">
                <div style="font-size: var(--trv-text-3xl); margin-bottom: 8px;">🔍</div>
                <p><strong>' . esc_html__('No results found matching your filters.', 'the-readscope-tour-and-accommodation-booking') . '</strong></p>
                <small>' . esc_html__('Try adjusting your keywords, budget, or destination criteria.', 'the-readscope-tour-and-accommodation-booking') . '</small>
            </div>';
        }

        \Readscope\Support\QueryPrimer::listing($query->posts);

        ob_start();
        while ($query->have_posts()) {
            $query->the_post();
            $post = get_post();
            if ($type === 'tour') {
                $tour = new Tour($post);
                readscope_get_template('cards/tour-card.php', ['tour' => $tour]);
            } else {
                $hotel = new Hotel($post);
                readscope_get_template('cards/hotel-card.php', ['hotel' => $hotel]);
            }
        }
        wp_reset_postdata();

        return ob_get_clean() ?: '';
    }
}
