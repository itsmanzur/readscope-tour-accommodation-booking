<?php

declare(strict_types=1);

namespace Readscope\Shortcodes;

use Readscope\Models\Room;
use Readscope\PostTypes\RoomPostType;
use WP_Query;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Shortcode: [readscope_rooms columns="3" count="6" hotel="12"]
 *
 * Room cards. A room has no page of its own, so a card leads to the room on its hotel's page.
 *
 * @package Readscope\Shortcodes
 */
class RoomGridShortcode
{
    public static function register(): void
    {
        add_shortcode('readscope_rooms', [self::class, 'render']);
    }

    /**
     * @param array<string, mixed>|string $atts
     */
    public static function render(array|string $atts = []): string
    {
        \Readscope\Support\FrontendAssets::need();

        $attributes = shortcode_atts(['count' => 6, 'columns' => 3, 'hotel' => 0], (array) $atts, 'readscope_rooms');
        $args       = [
            'post_type'      => RoomPostType::POST_TYPE,
            'post_status'    => 'publish',
            'posts_per_page' => max(1, min(24, (int) $attributes['count'])),
            'orderby'        => 'date',
            'order'          => 'ASC',
            'no_found_rows'  => true,
        ];
        if ((int) $attributes['hotel'] > 0) {
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Rooms are linked to their hotel by meta.
            $args['meta_query'] = [['key' => '_readscope_parent_hotel_id', 'value' => (int) $attributes['hotel']]];
        }

        $query = new WP_Query($args);
        \Readscope\Support\QueryPrimer::listing($query->posts);
        if (function_exists('_prime_post_caches')) {
            $hotelIds = array_map(static fn ($post): int => (int) get_post_meta($post->ID, '_readscope_parent_hotel_id', true), $query->posts);
            _prime_post_caches(array_values(array_unique(array_filter($hotelIds))), false, true);
        }

        $cards = '';
        foreach ($query->posts as $post) {
            $room  = new Room($post);
            $hotel = $room->getHotel();
            if ($hotel === null || get_post_status($hotel->getId()) !== 'publish') {
                continue;
            }
            ob_start();
            readscope_get_template('cards/room-card.php', [
                'room' => [
                    'link'   => $hotel->getPermalink() . '#room-' . $room->getId(),
                    'title'  => $room->getTitle(),
                    'image'  => $room->getThumbnailImage('readscope-card', ['sizes' => \Readscope\Support\Images::CARD_SIZES]),
                    'guests' => $room->getMaxGuests(),
                    'bed'    => $room->getBedType(),
                    'size'   => $room->getRoomSize(),
                    'price'  => $room->getFormattedPrice(),
                ],
            ]);
            $cards .= (string) ob_get_clean();
        }
        if ($cards === '') {
            return '<p class="readscope-no-items">' . esc_html__('No rooms have been added yet.', 'the-readscope-tour-and-accommodation-booking') . '</p>';
        }

        return self::grid($cards, (int) $attributes['columns']);
    }

    public static function grid(string $cards, int $columns): string
    {
        return '<div class="readscope-grid" style="--trv-grid-cols: ' . max(1, min(4, $columns)) . ';">' . $cards . '</div>';
    }
}
