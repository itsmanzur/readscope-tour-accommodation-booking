<?php

declare(strict_types=1);

namespace Readscope\Templates;

use Readscope\Support\FrontendAssets;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Shows the pages of a design: the full-width page template, the stylesheet, and the menu of block themes.
 *
 * @package Readscope\Templates
 */
final class PageView
{
    /** Value of _wp_page_template. Not a file of the theme, so another theme keeps the page as it is. */
    public const TEMPLATE = 'readscope-full-width';

    public const STYLE = 'readscope-templates';

    public static function register(): void
    {
        add_filter('theme_page_templates', [self::class, 'offerTemplate']);
        add_filter('template_include', [self::class, 'useTemplate'], 20);
        add_filter('body_class', [self::class, 'bodyClass']);
        add_action('wp_enqueue_scripts', [self::class, 'enqueue'], 20);
        add_filter('render_block_core/group', [self::class, 'unwrapGroup'], 20, 2);
        add_action('enqueue_block_assets', [self::class, 'enqueueInEditor']);
    }

    /**
     * @param array<string, string> $templates
     * @return array<string, string>
     */
    public static function offerTemplate(array $templates): array
    {
        $templates[self::TEMPLATE] = __('Readscope full width', 'the-readscope-tour-and-accommodation-booking');

        return $templates;
    }

    public static function useTemplate(string $template): string
    {
        return self::isFullWidth() ? READSCOPE_PLUGIN_DIR . 'templates/page-full-width.php' : $template;
    }

    /**
     * Whether the request shows a page with the full-width template. Search results, for example, do not.
     */
    private static function isFullWidth(): bool
    {
        return Preview::isActive()
            || (is_page() && get_post_meta((int) get_queried_object_id(), '_wp_page_template', true) === self::TEMPLATE);
    }

    /**
     * @param array<int, string> $classes
     * @return array<int, string>
     */
    public static function bodyClass(array $classes): array
    {
        if (self::isFullWidth()) {
            $classes[] = 'readscope-full-width-page';
            if (!(function_exists('wp_is_block_theme') && wp_is_block_theme())) {
                $classes[] = 'readscope-full-width-classic';
            }
        }

        return $classes;
    }

    /**
     * Page of the current request as HTML.
     */
    public static function content(): string
    {
        if (Preview::isActive()) {
            return Preview::content();
        }

        ob_start();
        while (have_posts()) {
            the_post();
            the_content();
        }

        return (string) ob_get_clean();
    }

    public static function enqueue(): void
    {
        self::registerStyle();

        $post = is_singular() ? get_queried_object() : null;
        if (self::isFullWidth() || ($post instanceof \WP_Post && self::usesDesign($post->post_content))) {
            FrontendAssets::need();
            wp_enqueue_style(self::STYLE);
        }
    }

    /**
     * WordPress puts an extra box inside every group in themes without a theme.json. The grids of the designs need
     * their parts directly inside the group, as in all other themes.
     *
     * @param array<string, mixed> $block
     */
    public static function unwrapGroup(string $html, array $block): string
    {
        if (!str_starts_with((string) ($block['attrs']['className'] ?? ''), 'rs-tpl')) {
            return $html;
        }

        return (string) preg_replace(
            '~^(\s*<div\b[^>]*>)\s*<div class="wp-block-group__inner-container[^"]*">(.*)</div>(\s*</div>\s*)$~s',
            '$1$2$3',
            $html
        );
    }

    /**
     * The block editor shows a design's pages the way visitors see them.
     */
    public static function enqueueInEditor(): void
    {
        $post = is_admin() ? get_post() : null;
        if ($post instanceof \WP_Post && self::usesDesign($post->post_content)) {
            self::registerStyle();
            wp_enqueue_style(self::STYLE);
            wp_add_inline_style(self::STYLE, FrontendAssets::colorVariables());
        }
    }

    public static function usesDesign(string $content): bool
    {
        return str_contains($content, 'rs-tpl ');
    }

    private static function registerStyle(): void
    {
        $file = 'assets/css/readscope-templates.css';
        wp_register_style(self::STYLE, READSCOPE_PLUGIN_URL . $file, [], (string) (filemtime(READSCOPE_PLUGIN_DIR . $file) ?: READSCOPE_VERSION));
    }

    /**
     * Menu links while a design is in use or previewed.
     *
     * @return array<int, array{0: string, 1: string}> Text and address, empty without a design.
     */
    public static function menuLinks(): array
    {
        if (Preview::isActive()) {
            return Preview::menuLinks();
        }

        $links = [];
        $pages = Installer::activePages();
        _prime_post_caches(array_values($pages), false, false);
        foreach ($pages as $key => $id) {
            // The site name already leads home.
            if ($key !== 'home' && get_post_status($id) === 'publish') {
                $links[] = [get_the_title($id), (string) get_permalink($id)];
            }
        }

        return $links;
    }
}
