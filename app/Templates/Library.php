<?php

declare(strict_types=1);

namespace Readscope\Templates;

use Readscope\Config\Config;
use Readscope\Templates\Designs\BoutiqueHotel;
use Readscope\Templates\Designs\DayTours;
use Readscope\Templates\Designs\Design;
use Readscope\Templates\Designs\TourOperator;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * The designs to choose from.
 *
 * @package Readscope\Templates
 */
final class Library
{
    /**
     * @return array<string, Design> Slug => design.
     */
    public static function all(): array
    {
        /**
         * Add designs of your own: objects that extend Readscope\Templates\Designs\Design.
         *
         * @param array<int, Design> $designs
         */
        $designs = (array) apply_filters('readscope/templates', [new TourOperator(), new BoutiqueHotel(), new DayTours()]);

        $all = [];
        foreach ($designs as $design) {
            if ($design instanceof Design) {
                $all[$design->slug()] = $design;
            }
        }

        return $all;
    }

    public static function find(string $slug): ?Design
    {
        return self::all()[$slug] ?? null;
    }

    public static function businessName(): string
    {
        return (string) (Config::get('email_from_name', '') ?: get_bloginfo('name'));
    }

    /**
     * Address of a photo in the plugin folder, for previews.
     *
     * @return array{id: int, url: string}
     */
    public static function bundledPhoto(string $name): array
    {
        return ['id' => 0, 'url' => READSCOPE_PLUGIN_URL . 'assets/demo/' . $name . '.webp'];
    }
}
