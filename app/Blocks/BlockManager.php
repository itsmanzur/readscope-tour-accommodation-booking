<?php

declare(strict_types=1);

namespace Readscope\Blocks;

use Readscope\Shortcodes\BookingLookupShortcode;
use Readscope\Shortcodes\BookingPanelShortcode;
use Readscope\Shortcodes\ContactFormShortcode;
use Readscope\Shortcodes\CurrencySwitcherShortcode;
use Readscope\Shortcodes\DestinationTilesShortcode;
use Readscope\Shortcodes\FilterSearchShortcode;
use Readscope\Shortcodes\HotelGridShortcode;
use Readscope\Shortcodes\RoomGridShortcode;
use Readscope\Shortcodes\SearchBarShortcode;
use Readscope\Shortcodes\TourGridShortcode;
use Readscope\Shortcodes\WishlistShortcode;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class BlockManager
 *
 * Registers server-rendered Gutenberg Core Blocks and Readscope Booking custom block category.
 *
 * @package Readscope\Blocks
 */
class BlockManager
{
    /** Script and style handle the block editor loads for every Readscope block. */
    public const EDITOR_HANDLE = 'readscope-blocks';

    /**
     * Register the editor script: without it WordPress knows the blocks on the server only, and the
     * inserter never offers them.
     */
    private static function registerEditorAssets(): void
    {
        wp_register_script(
            self::EDITOR_HANDLE,
            READSCOPE_PLUGIN_URL . 'assets/js/readscope-blocks.js',
            ['wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n'],
            READSCOPE_VERSION,
            true
        );
        wp_register_style(self::EDITOR_HANDLE, READSCOPE_PLUGIN_URL . 'assets/css/frontend.css', [], READSCOPE_VERSION);
        if (is_admin()) {
            wp_add_inline_style(self::EDITOR_HANDLE, \Readscope\Support\FrontendAssets::colorVariables());
        }

        // Texts go through PHP, so the plugin's own .mo file translates them.
        wp_localize_script(self::EDITOR_HANDLE, 'readscopeBlocks', [
            'i18n' => [
                'settings'    => __('Settings', 'the-readscope-tour-and-accommodation-booking'),
                'count'       => __('Number of items', 'the-readscope-tour-and-accommodation-booking'),
                'columns'     => __('Columns', 'the-readscope-tour-and-accommodation-booking'),
                'destination' => __('Destination slug (empty for all)', 'the-readscope-tour-and-accommodation-booking'),
                'activity'    => __('Activity slug (empty for all)', 'the-readscope-tour-and-accommodation-booking'),
                'type'        => __('Show', 'the-readscope-tour-and-accommodation-booking'),
                'tours'       => __('Tours', 'the-readscope-tour-and-accommodation-booking'),
                'hotels'      => __('Hotels', 'the-readscope-tour-and-accommodation-booking'),
                'itemId'      => __('Tour or room ID (0 for the current page)', 'the-readscope-tour-and-accommodation-booking'),
                'hotelId'     => __('Hotel ID (0 for all hotels)', 'the-readscope-tour-and-accommodation-booking'),
                'itemType'    => __('Item type', 'the-readscope-tour-and-accommodation-booking'),
                'tour'        => __('Tour', 'the-readscope-tour-and-accommodation-booking'),
                'room'        => __('Room', 'the-readscope-tour-and-accommodation-booking'),
                'perPage'     => __('Bookings per page', 'the-readscope-tour-and-accommodation-booking'),
                'showStats'   => __('Show the summary boxes', 'the-readscope-tour-and-accommodation-booking'),
                'empty'       => __('Nothing to preview here. The block shows its content on the live page.', 'the-readscope-tour-and-accommodation-booking'),
            ],
        ]);
    }

    /**
     * Register Readscope Booking custom block category.
     *
     * @param array<int, array<string, mixed>> $categories
     * @return array<int, array<string, mixed>>
     */
    public static function registerBlockCategory(array $categories): array
    {
        return array_merge([
            [
                'slug'  => 'readscope',
                'title' => __('Readscope Travel Engine', 'the-readscope-tour-and-accommodation-booking'),
                'icon'  => 'palmtree',
            ],
        ], $categories);
    }

    /**
     * Register all Readscope Booking Gutenberg dynamic blocks.
     *
     * @return void
     */
    public static function registerBlocks(): void
    {
        if (!function_exists('register_block_type')) {
            return;
        }

        self::registerEditorAssets();

        // Register custom category filter for WordPress 5.8+
        add_filter('block_categories_all', [self::class, 'registerBlockCategory']);

        // 1. Tour Grid Block
        register_block_type('readscope/tour-grid', [
            'api_version'     => 3,
            'editor_script'   => self::EDITOR_HANDLE,
            'editor_style'    => self::EDITOR_HANDLE,
            'title'           => __('Readscope Tour Grid', 'the-readscope-tour-and-accommodation-booking'),
            'category'        => 'readscope',
            'icon'            => 'palmtree',
            'description'     => __('Display tours in a modern responsive grid layout.', 'the-readscope-tour-and-accommodation-booking'),
            'render_callback' => [TourGridShortcode::class, 'render'],
            'attributes'      => [
                'count'       => ['type' => 'number', 'default' => 6],
                'columns'     => ['type' => 'number', 'default' => 3],
                'destination' => ['type' => 'string', 'default' => ''],
                'activity'    => ['type' => 'string', 'default' => ''],
            ],
        ]);

        // 2. Hotel Grid Block
        register_block_type('readscope/hotel-grid', [
            'api_version'     => 3,
            'editor_script'   => self::EDITOR_HANDLE,
            'editor_style'    => self::EDITOR_HANDLE,
            'title'           => __('Readscope Hotel Grid', 'the-readscope-tour-and-accommodation-booking'),
            'category'        => 'readscope',
            'icon'            => 'building',
            'description'     => __('Display hotels and resorts in a responsive grid.', 'the-readscope-tour-and-accommodation-booking'),
            'render_callback' => [HotelGridShortcode::class, 'render'],
            'attributes'      => [
                'count'       => ['type' => 'number', 'default' => 6],
                'columns'     => ['type' => 'number', 'default' => 3],
                'destination' => ['type' => 'string', 'default' => ''],
            ],
        ]);

        // 3. Search Bar Block
        register_block_type('readscope/search-bar', [
            'api_version'     => 3,
            'editor_script'   => self::EDITOR_HANDLE,
            'editor_style'    => self::EDITOR_HANDLE,
            'title'           => __('Readscope Search Bar', 'the-readscope-tour-and-accommodation-booking'),
            'category'        => 'readscope',
            'icon'            => 'search',
            'description'     => __('Destination, date and traveler search filter bar.', 'the-readscope-tour-and-accommodation-booking'),
            'render_callback' => [SearchBarShortcode::class, 'render'],
        ]);

        // 4. Live Filter Search Grid Block
        register_block_type('readscope/filter-search', [
            'api_version'     => 3,
            'editor_script'   => self::EDITOR_HANDLE,
            'editor_style'    => self::EDITOR_HANDLE,
            'title'           => __('Readscope Filter & Search Grid', 'the-readscope-tour-and-accommodation-booking'),
            'category'        => 'readscope',
            'icon'            => 'filter',
            'description'     => __('Live AJAX filtering by destination, price slider, and duration.', 'the-readscope-tour-and-accommodation-booking'),
            'render_callback' => [FilterSearchShortcode::class, 'render'],
            'attributes'      => [
                'type'    => ['type' => 'string', 'default' => 'tour'],
                'columns' => ['type' => 'number', 'default' => 3],
            ],
        ]);

        // 5. Booking Panel Block
        register_block_type('readscope/booking-panel', [
            'api_version'     => 3,
            'editor_script'   => self::EDITOR_HANDLE,
            'editor_style'    => self::EDITOR_HANDLE,
            'title'           => __('Readscope Booking Panel', 'the-readscope-tour-and-accommodation-booking'),
            'category'        => 'readscope',
            'icon'            => 'calendar-alt',
            'description'     => __('Interactive booking panel with instant pricing and checkout.', 'the-readscope-tour-and-accommodation-booking'),
            'render_callback' => [BookingPanelShortcode::class, 'render'],
            'attributes'      => [
                'item_id'   => ['type' => 'number', 'default' => 0],
                'item_type' => ['type' => 'string', 'default' => 'tour'],
            ],
        ]);

        // 6. Track Booking Portal Block
        register_block_type('readscope/booking-lookup', [
            'api_version'     => 3,
            'editor_script'   => self::EDITOR_HANDLE,
            'editor_style'    => self::EDITOR_HANDLE,
            'title'           => __('Readscope Track My Booking', 'the-readscope-tour-and-accommodation-booking'),
            'category'        => 'readscope',
            'icon'            => 'tickets-alt',
            'description'     => __('Self-service portal for travelers to check reservation status and download vouchers.', 'the-readscope-tour-and-accommodation-booking'),
            'render_callback' => [BookingLookupShortcode::class, 'render'],
        ]);

        // 7. Traveler Wishlist Block
        register_block_type('readscope/wishlist', [
            'api_version'     => 3,
            'editor_script'   => self::EDITOR_HANDLE,
            'editor_style'    => self::EDITOR_HANDLE,
            'title'           => __('Readscope Traveler Wishlist', 'the-readscope-tour-and-accommodation-booking'),
            'category'        => 'readscope',
            'icon'            => 'heart',
            'description'     => __('Display saved favorite tours and hotels for the traveler.', 'the-readscope-tour-and-accommodation-booking'),
            'render_callback' => [WishlistShortcode::class, 'render'],
            'attributes'      => [
                'columns' => ['type' => 'number', 'default' => 3],
            ],
        ]);

        // 8. Customer Account / My Bookings Block
        register_block_type('readscope/my-bookings', [
            'api_version'     => 3,
            'editor_script'   => self::EDITOR_HANDLE,
            'editor_style'    => self::EDITOR_HANDLE,
            'title'           => __('Readscope My Bookings Portal', 'the-readscope-tour-and-accommodation-booking'),
            'category'        => 'readscope',
            'icon'            => 'admin-users',
            'description'     => __('Display traveler dashboard with upcoming trips, completed itineraries, and self-management actions.', 'the-readscope-tour-and-accommodation-booking'),
            'render_callback' => [\Readscope\Shortcodes\MyBookingsShortcode::class, 'render'],
            'attributes'      => [
                'per_page'   => ['type' => 'number', 'default' => 10],
                'show_stats' => ['type' => 'string', 'default' => 'yes'],
            ],
        ]);

        // 9. Destinations
        register_block_type('readscope/destination-tiles', [
            'api_version'     => 3,
            'editor_script'   => self::EDITOR_HANDLE,
            'editor_style'    => self::EDITOR_HANDLE,
            'title'           => __('Readscope Destinations', 'the-readscope-tour-and-accommodation-booking'),
            'category'        => 'readscope',
            'icon'            => 'location-alt',
            'description'     => __('Photo tiles of your destinations. The photo is that of the newest tour there.', 'the-readscope-tour-and-accommodation-booking'),
            'render_callback' => [DestinationTilesShortcode::class, 'render'],
            'attributes'      => ['count' => ['type' => 'number', 'default' => 6]],
        ]);

        // 10. Rooms
        register_block_type('readscope/room-grid', [
            'api_version'     => 3,
            'editor_script'   => self::EDITOR_HANDLE,
            'editor_style'    => self::EDITOR_HANDLE,
            'title'           => __('Readscope Rooms', 'the-readscope-tour-and-accommodation-booking'),
            'category'        => 'readscope',
            'icon'            => 'admin-home',
            'description'     => __('Room cards with price. Each leads to the room on its hotel page.', 'the-readscope-tour-and-accommodation-booking'),
            'render_callback' => [RoomGridShortcode::class, 'render'],
            'attributes'      => [
                'count'   => ['type' => 'number', 'default' => 6],
                'columns' => ['type' => 'number', 'default' => 3],
                'hotel'   => ['type' => 'number', 'default' => 0],
            ],
        ]);

        // 11. Contact Form
        register_block_type('readscope/contact-form', [
            'api_version'     => 3,
            'editor_script'   => self::EDITOR_HANDLE,
            'editor_style'    => self::EDITOR_HANDLE,
            'title'           => __('Readscope Contact Form', 'the-readscope-tour-and-accommodation-booking'),
            'category'        => 'readscope',
            'icon'            => 'email',
            'description'     => __('Visitors write to you. Messages arrive under Inquiries.', 'the-readscope-tour-and-accommodation-booking'),
            'render_callback' => [ContactFormShortcode::class, 'render'],
        ]);
    }
}
