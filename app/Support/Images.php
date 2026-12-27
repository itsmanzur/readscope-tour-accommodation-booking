<?php

declare(strict_types=1);

namespace Readscope\Support;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Attributes for the images in Readscope templates. WordPress builds the tags (srcset, width and height, lazy
 * loading for cards and rooms); these tell it how wide each image is shown and which one is the page's main photo.
 *
 * WebP and AVIF files uploaded to the media library are served like any other image.
 */
final class Images
{
    /** Card in a grid: one column on phones, two on tablets, up to a third of the 1200px container. */
    public const CARD_SIZES = '(max-width: 600px) 100vw, (max-width: 1000px) 50vw, 400px';

    /** Room photo in the room list of a hotel page. */
    public const ROOM_SIZES = '(max-width: 700px) 100vw, 205px';

    /** Smaller photos beside the cover: most of the screen in the swipe strip on phones, a quarter of the page otherwise. */
    public const GALLERY_SIZES = '(max-width: 900px) 85vw, 300px';

    /*
     * Cover photos are 420px high and cropped to fit, so on narrow screens a landscape photo has to be
     * wider than the screen (about 640px) to stay sharp.
     */

    /** Cover photo beside the booking panel. */
    public const TOUR_COVER_SIZES = '(max-width: 600px) 640px, (max-width: 992px) 100vw, 800px';

    /** Cover photo across the whole container. */
    public const HOTEL_COVER_SIZES = '(max-width: 600px) 640px, (max-width: 1200px) 100vw, 1170px';

    /**
     * The cover photo is the largest thing above the fold: fetch it early and never lazy-load it.
     *
     * @return array<string, string>
     */
    public static function coverAttributes(string $sizes, int $postId): array
    {
        return [
            'class'         => 'readscope-hero-img',
            'sizes'         => $sizes,
            'loading'       => 'eager',
            'fetchpriority' => 'high',
            'data-full-src' => (string) get_the_post_thumbnail_url($postId, 'full'),
        ];
    }
}
