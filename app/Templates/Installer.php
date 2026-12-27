<?php

declare(strict_types=1);

namespace Readscope\Templates;

use Readscope\Config\Config;
use Readscope\Database\Seeder;
use Readscope\Templates\Designs\Design;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Creates the pages of a design on the site, and takes them away again.
 *
 * One design is in use at a time. Everything that was changed is recorded, so removing the design puts the site
 * back: its homepage, settings and any page that was filled instead of created.
 *
 * @package Readscope\Templates
 */
final class Installer
{
    public const OPTION = 'readscope_template';

    /** Pages that may exist already, from the setup wizard: page of the design => setting with its ID. */
    private const SHARED_PAGES = ['tours' => 'tours_page_id', 'bookings' => 'my_bookings_page_id'];

    /** Names classic themes give to the place of their main menu. */
    private const MENU_LOCATIONS = ['primary', 'main', 'menu-1', 'header', 'primary-menu', 'main-menu', 'header-menu'];

    /**
     * @return array<string, mixed> What was done, empty without a design.
     */
    public static function record(): array
    {
        // Asked on every page: without a design, looking the option up would cost a database query each time.
        if (function_exists('wp_load_alloptions') && !isset(wp_load_alloptions()[self::OPTION])) {
            return [];
        }
        $record = get_option(self::OPTION, []);

        return is_array($record) && isset($record['slug'], $record['pages']) ? $record : [];
    }

    public static function activeSlug(): string
    {
        return (string) (self::record()['slug'] ?? '');
    }

    /**
     * @return array<string, int> Page of the design => page ID.
     */
    public static function activePages(): array
    {
        return array_map('intval', (array) (self::record()['pages'] ?? []));
    }

    /**
     * Create the pages of a design. A design that is in use is removed first.
     *
     * @param bool $asHomepage Show the new homepage at the address of the site.
     * @param bool $useColors  Take over the colours of the design.
     * @return array<string, int> Page of the design => page ID, empty when it failed (nothing is left behind).
     */
    public static function install(Design $design, bool $asHomepage, bool $useColors): array
    {
        self::remove();

        // Visitors read these pages, so they are written in the language of the site, not of the person in wp-admin.
        $language = (string) Config::get('plugin_language', 'default');
        readscope_load_plugin_textdomain(['bn' => 'bn_BD', 'en' => 'en_US'][$language] ?? get_locale());

        $settings = (array) get_option('readscope_settings', Config::getDefaults());
        $record   = ['slug' => $design->slug(), 'pages' => [], 'filled' => [], 'before' => [], 'after' => []];

        foreach ($design->pages() as $key => $page) {
            $sharedId = self::sharedPage((int) ($settings[self::SHARED_PAGES[$key] ?? ''] ?? 0));
            if ($sharedId > 0) {
                $record['pages'][$key]       = $sharedId;
                $record['filled'][$sharedId] = [
                    'content'  => (string) get_post_field('post_content', $sharedId, 'raw'),
                    'template' => (string) get_post_meta($sharedId, '_wp_page_template', true),
                ];
                continue;
            }

            $id = wp_insert_post(wp_slash([
                'post_title'     => $page['title'],
                'post_name'      => $page['slug'],
                'post_status'    => 'publish',
                'post_type'      => 'page',
                'comment_status' => 'closed',
            ]));
            if (!is_int($id) || $id <= 0) {
                self::undoPages($record);
                readscope_load_plugin_textdomain();
                return [];
            }
            $record['pages'][$key] = $id;
        }

        // The pages link to each other, so they are filled once all of them have an address.
        $site = new Context(
            array_map(static fn (int $id): string => (string) get_permalink($id), $record['pages']),
            static fn (string $name): array => self::libraryPhoto($name),
            Library::businessName(),
            (string) Config::get('business_phone', '')
        );
        foreach ($record['pages'] as $key => $id) {
            wp_update_post(wp_slash(['ID' => $id, 'post_content' => $design->content($key, $site)]));
            update_post_meta($id, '_wp_page_template', PageView::TEMPLATE);
        }
        readscope_load_plugin_textdomain();

        $change = [];
        foreach (self::SHARED_PAGES as $key => $setting) {
            if (isset($record['pages'][$key])) {
                $change[$setting] = $record['pages'][$key];
            }
        }
        if ($asHomepage) {
            // That homepage would be printed above the new one.
            $change['travel_homepage'] = 0;
        }
        if ($useColors) {
            [$change['primary_color'], $change['primary_hover'], $change['accent_color']] = $design->colors();
        }
        foreach ($change as $name => $value) {
            $record['before']['settings'][$name] = $settings[$name] ?? Config::get($name);
        }
        $record['after']['settings'] = $change;
        update_option('readscope_settings', array_merge($settings, $change));

        if ($asHomepage) {
            $front = ['show_on_front' => 'page', 'page_on_front' => $record['pages']['home']];
            foreach ($front as $name => $value) {
                $record['before']['options'][$name] = get_option($name);
                update_option($name, $value);
            }
            $record['after']['options'] = $front;
        }

        $record['menu'] = self::createMenu($record['pages']);
        update_option(self::OPTION, $record, true);

        return $record['pages'];
    }

    /**
     * Take the design away. Its pages go to the trash; settings somebody changed in the meantime stay as they are.
     */
    public static function remove(): bool
    {
        $record = self::record();
        if ($record === []) {
            return false;
        }

        // First the homepage: WordPress changes these options itself when the front page goes to the trash.
        foreach ((array) ($record['after']['options'] ?? []) as $name => $value) {
            if ((string) get_option($name) === (string) $value) {
                update_option($name, $record['before']['options'][$name]);
            }
        }

        $settings = (array) get_option('readscope_settings', []);
        foreach ((array) ($record['after']['settings'] ?? []) as $name => $value) {
            if ((string) ($settings[$name] ?? '') === (string) $value) {
                $settings[$name] = $record['before']['settings'][$name];
            }
        }
        update_option('readscope_settings', $settings);

        self::undoPages($record);
        if ((int) ($record['menu'] ?? 0) > 0) {
            wp_delete_nav_menu((int) $record['menu']);
        }
        delete_option(self::OPTION);

        return true;
    }

    /**
     * A page from the setup wizard that nobody has worked on yet, 0 for any other. A page at "tours" does not
     * count: WordPress shows its own list of all tours at that address.
     */
    private static function sharedPage(int $id): int
    {
        $page = $id > 0 ? get_post($id) : null;
        if (!$page instanceof \WP_Post || $page->post_type !== 'page' || $page->post_status !== 'publish' || $page->post_name === 'tours' || get_post_meta($id, '_elementor_edit_mode', true)) {
            return 0;
        }

        $content = trim((string) preg_replace('/<!--.*?-->/s', '', $page->post_content));

        return preg_match('/^\[readscope_[a-z_]+[^\]]*\]$/', $content) === 1 ? $id : 0;
    }

    /**
     * @param array<string, mixed> $record
     */
    private static function undoPages(array $record): void
    {
        $filled = (array) $record['filled'];
        foreach ((array) $record['pages'] as $id) {
            $id = (int) $id;
            if (!isset($filled[$id])) {
                wp_trash_post($id);
                continue;
            }
            if (get_post($id) === null) {
                continue;
            }
            wp_update_post(wp_slash(['ID' => $id, 'post_content' => (string) $filled[$id]['content']]));
            if ((string) $filled[$id]['template'] !== '') {
                update_post_meta($id, '_wp_page_template', $filled[$id]['template']);
            } else {
                delete_post_meta($id, '_wp_page_template');
            }
        }
    }

    /**
     * The photo in the media library, where the owner can swap it.
     *
     * @return array{id: int, url: string}
     */
    private static function libraryPhoto(string $name): array
    {
        $id  = Seeder::photoId($name);
        $url = $id > 0 ? wp_get_attachment_url($id) : false;

        return is_string($url) && $url !== '' ? ['id' => $id, 'url' => $url] : Library::bundledPhoto($name);
    }

    /**
     * Give a classic theme without a main menu one with these pages. Block themes get their links from PageView.
     *
     * @param array<string, int> $pages
     * @return int Menu ID, 0 when none was needed.
     */
    private static function createMenu(array $pages): int
    {
        if (function_exists('wp_is_block_theme') && wp_is_block_theme()) {
            return 0;
        }

        $location = current(array_intersect(self::MENU_LOCATIONS, array_keys(get_registered_nav_menus())));
        $used     = get_nav_menu_locations();
        if ($location === false || (!empty($used[$location]) && wp_get_nav_menu_object((int) $used[$location]) !== false)) {
            return 0;
        }

        $menu = wp_create_nav_menu(__('Travel website', 'the-readscope-tour-and-accommodation-booking'));
        if (!is_int($menu)) {
            return 0;
        }
        foreach ($pages as $id) {
            wp_update_nav_menu_item($menu, 0, [
                'menu-item-object-id' => $id,
                'menu-item-object'    => 'page',
                'menu-item-type'      => 'post_type',
                'menu-item-status'    => 'publish',
            ]);
        }
        set_theme_mod('nav_menu_locations', [$location => $menu] + $used);

        return $menu;
    }
}
