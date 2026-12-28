<?php

declare(strict_types=1);

namespace Readscope\Support;

use Readscope\Models\Hotel;
use Readscope\PostTypes\HotelPostType;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Loads in a few queries what a list of cards would otherwise ask for one item at a time: the posts with their
 * meta and terms, their featured images and, for hotels, their rooms. With a persistent object cache most of
 * this needs no query at all.
 */
final class QueryPrimer
{
    /**
     * Load every photo of one tour or hotel page at once, a hotel's rooms included. Called before the first photo
     * is asked for, which is the sharing image in the head.
     */
    public static function page(int $postId): void
    {
        if ($postId <= 0 || !function_exists('_prime_post_caches')) {
            return;
        }

        $owners = [$postId];
        if (get_post_type($postId) === HotelPostType::POST_TYPE) {
            foreach ((new Hotel($postId))->getRooms() as $room) {
                $owners[] = $room->getId();
            }
        }

        $photos = [];
        foreach ($owners as $id) {
            $photos[] = (int) get_post_thumbnail_id($id);
            array_push($photos, ...Gallery::storedIds($id));
        }
        $photos = array_values(array_unique(array_filter($photos)));
        if ($photos !== []) {
            _prime_post_caches($photos, false, true);
        }
    }

    /**
     * @param array<int|object> $posts     Posts or post IDs about to be shown.
     * @param bool              $galleries Also load every gallery photo (cards only show the featured image).
     */
    public static function listing(array $posts, bool $galleries = false): void
    {
        $ids = [];
        foreach ($posts as $post) {
            $id = (int) (is_object($post) ? $post->ID : $post);
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        if ($ids === [] || !function_exists('_prime_post_caches')) {
            return;
        }

        _prime_post_caches(array_values($ids), true, true);

        $photos = [];
        $hotels = [];
        foreach ($ids as $id) {
            $photo = (int) get_post_thumbnail_id($id);
            if ($photo > 0) {
                $photos[$photo] = $photo;
            }
            foreach ($galleries ? Gallery::storedIds($id) : [] as $galleryId) {
                $photos[$galleryId] = $galleryId;
            }
            if (get_post_type($id) === HotelPostType::POST_TYPE) {
                $hotels[] = $id;
            }
        }
        if ($photos !== []) {
            _prime_post_caches(array_values($photos), false, true);
        }
        if ($hotels !== []) {
            Hotel::primeRooms($hotels);
        }
    }
}
