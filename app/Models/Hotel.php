<?php

declare(strict_types=1);

namespace Readscope\Models;

use Readscope\Common\Abstracts\Model;
use Readscope\PostTypes\HotelPostType;
use Readscope\PostTypes\RoomPostType;
use WP_Query;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Hotel
 *
 * Object model for Hotel entities.
 *
 * @package Readscope\Models
 */
class Hotel extends Model
{
    /**
     * Get star rating (1-5).
     *
     * @return int
     */
    public function getStarRating(): int
    {
        return (int) ($this->getMeta('_readscope_star_rating') ?: 3);
    }

    /**
     * Get full street address.
     *
     * @return string
     */
    public function getAddress(): string
    {
        return (string) ($this->getMeta('_readscope_address') ?: '');
    }

    /**
     * Get city.
     *
     * @return string
     */
    public function getCity(): string
    {
        return (string) ($this->getMeta('_readscope_city') ?: '');
    }

    /**
     * Get check-in time (e.g. "14:00").
     *
     * @return string
     */
    public function getCheckInTime(): string
    {
        return (string) ($this->getMeta('_readscope_check_in_time') ?: '14:00');
    }

    /**
     * Get check-out time (e.g. "11:00").
     *
     * @return string
     */
    public function getCheckOutTime(): string
    {
        return (string) ($this->getMeta('_readscope_check_out_time') ?: '11:00');
    }

    /**
     * Get contact phone.
     *
     * @return string
     */
    public function getPhone(): string
    {
        return (string) ($this->getMeta('_readscope_phone') ?: '');
    }

    /**
     * Get contact email.
     *
     * @return string
     */
    public function getEmail(): string
    {
        return (string) ($this->getMeta('_readscope_email') ?: '');
    }

    /**
     * Get hotel amenities terms.
     *
     * @return array<\WP_Term>
     */
    public function getAmenities(): array
    {
        $terms = get_the_terms($this->id, HotelPostType::TAX_AMENITY);
        return is_array($terms) ? $terms : [];
    }

    /** Object cache group for the room IDs of each hotel. */
    private const ROOMS_CACHE_GROUP = 'readscope_rooms';

    /**
     * Get all rooms belonging to this hotel.
     *
     * @return array<Room>
     */
    public function getRooms(): array
    {
        self::primeRooms([$this->id]);

        $ids = wp_cache_get(self::roomsCacheKey($this->id), self::ROOMS_CACHE_GROUP);
        if (!is_array($ids) || $ids === []) {
            return [];
        }
        if (function_exists('_prime_post_caches')) {
            _prime_post_caches($ids, true, true);
        }

        $rooms = [];
        foreach ($ids as $id) {
            $room = new Room((int) $id);
            if ($room->getPost() !== null) {
                $rooms[] = $room;
            }
        }

        return $rooms;
    }

    /**
     * Look up the rooms of several hotels with one query. Lists of hotel cards call this before rendering.
     *
     * @param array<int> $hotelIds
     */
    public static function primeRooms(array $hotelIds): void
    {
        $missing = [];
        foreach (array_unique(array_map('intval', $hotelIds)) as $hotelId) {
            if ($hotelId > 0 && wp_cache_get(self::roomsCacheKey($hotelId), self::ROOMS_CACHE_GROUP) === false) {
                $missing[] = $hotelId;
            }
        }
        if ($missing === []) {
            return;
        }

        $keys = [];
        foreach ($missing as $hotelId) {
            $keys[$hotelId] = self::roomsCacheKey($hotelId);
        }

        // phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_query
        $query = new WP_Query([
            'post_type'      => RoomPostType::POST_TYPE,
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'no_found_rows'  => true,
            'meta_query'     => [
                [
                    'key'     => '_readscope_parent_hotel_id',
                    'value'   => $missing,
                    'compare' => 'IN',
                ],
            ],
        ]);
        // phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_meta_query

        $rooms = array_fill_keys($missing, []);
        foreach ($query->posts as $roomPost) {
            $roomId = (int) (is_object($roomPost) ? $roomPost->ID : $roomPost);
            $parent = (int) get_post_meta($roomId, '_readscope_parent_hotel_id', true);
            if (isset($rooms[$parent])) {
                $rooms[$parent][] = $roomId;
            }
        }
        foreach ($rooms as $hotelId => $ids) {
            wp_cache_set($keys[$hotelId], $ids, self::ROOMS_CACHE_GROUP, DAY_IN_SECONDS);
        }
    }

    /** Changes whenever any post or post meta changes, so a saved room is seen straight away. */
    private static function roomsCacheKey(int $hotelId): string
    {
        return $hotelId . ':' . wp_cache_get_last_changed('posts');
    }

    /**
     * Get starting / minimum room price for this hotel.
     *
     * @return float
     */
    public function getMinPrice(): float
    {
        $rooms = $this->getRooms();
        if (empty($rooms)) {
            return 0.0;
        }

        $minPrice = PHP_FLOAT_MAX;
        foreach ($rooms as $room) {
            $price = $room->getNightlyPrice();
            if ($price > 0 && $price < $minPrice) {
                $minPrice = $price;
            }
        }

        return ($minPrice === PHP_FLOAT_MAX) ? 0.0 : $minPrice;
    }

    /**
     * Get average customer review rating (e.g. 4.8).
     *
     * @return float
     */
    public function getAverageRating(): float
    {
        return (float) ($this->getMeta('_readscope_average_rating') ?: 0.0);
    }

    /**
     * Get total customer review count.
     *
     * @return int
     */
    public function getReviewCount(): int
    {
        return (int) ($this->getMeta('_readscope_review_count') ?: 0);
    }
}

