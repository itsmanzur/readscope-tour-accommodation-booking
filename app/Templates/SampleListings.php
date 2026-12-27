<?php

declare(strict_types=1);

namespace Readscope\Templates;

use Readscope\PostTypes\RoomPostType;
use Readscope\PostTypes\TourPostType;
use Readscope\Shortcodes\DestinationTilesShortcode;
use Readscope\Shortcodes\RoomGridShortcode;
use Readscope\Support\Money;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Fills the tour, room and destination lists of a preview while the site has none of its own yet. Nothing is saved.
 *
 * @package Readscope\Templates
 */
final class SampleListings
{
    /**
     * Hooked to pre_render_block during a preview.
     *
     * @param mixed $html  Null, or what another plugin already printed.
     * @param mixed $block Parsed block.
     * @return mixed
     */
    public static function fill(mixed $html, mixed $block): mixed
    {
        if ($html !== null || !is_array($block)) {
            return $html;
        }

        $count = (int) ($block['attrs']['count'] ?? 6);

        return match ($block['blockName'] ?? '') {
            'readscope/tour-grid', 'readscope/filter-search' => self::has(TourPostType::POST_TYPE) ? null : RoomGridShortcode::grid(self::tours($count), 3),
            'readscope/room-grid'         => self::has(RoomPostType::POST_TYPE) ? null : RoomGridShortcode::grid(self::rooms($count), 3),
            'readscope/destination-tiles' => self::has(TourPostType::POST_TYPE) ? null : self::destinations($count),
            default                       => null,
        };
    }

    private static function has(string $postType): bool
    {
        return (int) (wp_count_posts($postType)->publish ?? 0) > 0;
    }

    private static function image(string $photo): string
    {
        return '<img src="' . esc_url(Library::bundledPhoto($photo)['url']) . '" alt="" width="600" height="400">';
    }

    private static function tours(int $count): string
    {
        $tours = [
            ['bali-1', __('Cliffs and temples by the sea', 'the-readscope-tour-and-accommodation-booking'), 5, 299],
            ['alps-1', __('By train through the mountains', 'the-readscope-tour-and-accommodation-booking'), 4, 549],
            ['dubai-2', __('Desert evening with dinner', 'the-readscope-tour-and-accommodation-booking'), 1, 119],
            ['sajek-1', __('Above the clouds in the hills', 'the-readscope-tour-and-accommodation-booking'), 3, 149],
            ['coxsbazar-1', __('Sunset on the long beach', 'the-readscope-tour-and-accommodation-booking'), 3, 129],
            ['alps-3', __('A day on the green lake', 'the-readscope-tour-and-accommodation-booking'), 1, 89],
        ];

        $cards = '';
        foreach (array_slice($tours, 0, $count) as [$photo, $title, $days, $price]) {
            /* translators: %d: number of days */
            $length = sprintf(_n('%d day', '%d days', $days, 'the-readscope-tour-and-accommodation-booking'), $days);
            $cards .= '<div class="readscope-card readscope-tour-card"><div class="readscope-card-thumb">' . self::image($photo) . '</div>'
                . '<div class="readscope-card-body"><div class="readscope-card-meta"><span class="meta-item"><span class="dashicons dashicons-clock"></span> ' . esc_html($length) . '</span></div>'
                . '<h3 class="readscope-card-title"><a href="#">' . esc_html($title) . '</a></h3>'
                . '<div class="readscope-card-footer"><div class="readscope-price-box"><span class="price-from">' . esc_html__('From', 'the-readscope-tour-and-accommodation-booking') . '</span><span class="price-val">' . esc_html(Money::format($price)) . '</span></div>'
                . '<a href="#" class="readscope-btn readscope-btn-sm">' . esc_html__('Explore', 'the-readscope-tour-and-accommodation-booking') . ' &rarr;</a></div></div></div>';
        }

        return $cards;
    }

    private static function rooms(int $count): string
    {
        $rooms = [
            ['room-1', __('Garden room', 'the-readscope-tour-and-accommodation-booking'), 2, '28 m²', 140],
            ['room-3', __('Sea view room', 'the-readscope-tour-and-accommodation-booking'), 2, '32 m²', 180],
            ['room-2', __('Family suite', 'the-readscope-tour-and-accommodation-booking'), 4, '54 m²', 260],
        ];

        ob_start();
        foreach (array_slice($rooms, 0, $count) as [$photo, $title, $guests, $size, $price]) {
            readscope_get_template('cards/room-card.php', ['room' => [
                'link'   => '#',
                'title'  => $title,
                'image'  => self::image($photo),
                'guests' => $guests,
                'bed'    => '',
                'size'   => $size,
                'price'  => Money::format($price),
            ]]);
        }

        return (string) ob_get_clean();
    }

    private static function destinations(int $count): string
    {
        $places = [
            'bali-2'      => __('Bali', 'the-readscope-tour-and-accommodation-booking'),
            'alps-2'      => __('Switzerland', 'the-readscope-tour-and-accommodation-booking'),
            'dubai-3'     => __('Dubai', 'the-readscope-tour-and-accommodation-booking'),
            'sajek-2'     => __('Sajek', 'the-readscope-tour-and-accommodation-booking'),
            'coxsbazar-2' => __("Cox's Bazar", 'the-readscope-tour-and-accommodation-booking'),
        ];

        $tiles = [];
        foreach (array_slice($places, 0, $count) as $photo => $name) {
            $tiles[] = DestinationTilesShortcode::tile('#', $name, self::image($photo));
        }

        return DestinationTilesShortcode::grid($tiles);
    }
}
