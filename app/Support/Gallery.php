<?php

declare(strict_types=1);

namespace Readscope\Support;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Photo gallery of a tour, hotel or room: media library IDs in one meta value ("12,15,9"), in display order.
 */
final class Gallery
{
    public const META = '_readscope_gallery';

    /**
     * Clean a submitted list of IDs: whole numbers above zero, each once, order kept.
     */
    public static function sanitize(string $raw): string
    {
        $ids = array_filter(array_map('absint', explode(',', $raw)));

        return implode(',', array_unique($ids));
    }

    /**
     * IDs as saved, without checking the media library.
     *
     * @return array<int, int>
     */
    public static function storedIds(int $postId): array
    {
        return array_values(array_filter(array_map('absint', explode(',', (string) get_post_meta($postId, self::META, true)))));
    }

    /**
     * Gallery photos that still exist in the media library, without the cover photo.
     *
     * @return array<int, int>
     */
    public static function ids(int $postId): array
    {
        $ids = self::storedIds($postId);
        if ($ids === []) {
            return [];
        }

        if (function_exists('_prime_post_caches')) {
            _prime_post_caches($ids, false, true);
        }

        return array_values(array_filter($ids, static fn (int $id): bool => wp_attachment_is_image($id)));
    }

    /**
     * Every photo of an item, the cover photo first.
     *
     * @return array<int, int>
     */
    public static function photos(int $postId): array
    {
        $cover = (int) get_post_thumbnail_id($postId);
        // The cover is loaded together with the gallery, not in queries of its own.
        if ($cover > 0 && function_exists('_prime_post_caches')) {
            _prime_post_caches(array_values(array_unique(array_merge([$cover], self::storedIds($postId)))), false, true);
        }
        $ids = self::ids($postId);

        return $cover > 0 ? array_values(array_unique(array_merge([$cover], $ids))) : $ids;
    }
}
