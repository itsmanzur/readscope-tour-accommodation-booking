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
     * Gallery photos that still exist in the media library, without the cover photo.
     *
     * @return array<int, int>
     */
    public static function ids(int $postId): array
    {
        $ids = array_values(array_filter(array_map('absint', explode(',', (string) get_post_meta($postId, self::META, true)))));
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
        $ids   = self::ids($postId);

        return $cover > 0 ? array_values(array_unique(array_merge([$cover], $ids))) : $ids;
    }
}
