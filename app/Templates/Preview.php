<?php

declare(strict_types=1);

namespace Readscope\Templates;

use Readscope\Config\Config;
use Readscope\Templates\Designs\Design;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Shows a design inside the site's own theme before anything is created. Only for people who may use the setup.
 *
 * Address: /?readscope_template=operator&readscope_template_page=about
 *
 * @package Readscope\Templates
 */
final class Preview
{
    private static ?Design $design = null;

    private static string $page = 'home';

    /** Shown small inside a picture frame of the library: no bar, no toolbar. */
    private static bool $framed = false;

    public static function register(): void
    {
        add_action('wp', [self::class, 'start']);
    }

    public static function isActive(): bool
    {
        return self::$design !== null;
    }

    public static function url(string $slug, string $page = 'home', bool $framed = false): string
    {
        return add_query_arg(
            ['readscope_template' => $slug, 'readscope_template_page' => $page] + ($framed ? ['readscope_template_frame' => '1'] : []),
            home_url('/')
        );
    }

    public static function start(): void
    {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Shows a page, changes nothing.
        if (is_admin() || !isset($_GET['readscope_template']) || !current_user_can('manage_readscope_settings')) {
            return;
        }

        readscope_load_plugin_textdomain();
        $design = Library::find(sanitize_key(wp_unslash((string) $_GET['readscope_template'])));
        if ($design === null) {
            return;
        }

        $page         = isset($_GET['readscope_template_page']) ? sanitize_key(wp_unslash((string) $_GET['readscope_template_page'])) : 'home';
        self::$design = $design;
        self::$page   = isset($design->pages()[$page]) ? $page : 'home';
        self::$framed = isset($_GET['readscope_template_frame']);
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        nocache_headers();
        add_filter('show_admin_bar', '__return_false');
        add_filter('wp_robots', 'wp_robots_no_robots');
        add_filter('pre_render_block', [SampleListings::class, 'fill'], 10, 2);
        add_action('wp_enqueue_scripts', [self::class, 'useColors'], 30);
        if (!self::$framed) {
            add_action('wp_footer', [self::class, 'bar']);
        }
    }

    /**
     * The design's own colours, whatever is saved in Settings.
     */
    public static function useColors(): void
    {
        if (self::$design === null) {
            return;
        }

        [$primary, $hover, $accent] = self::$design->colors();
        wp_add_inline_style(PageView::STYLE, sprintf(
            ':root{--trv-primary:%1$s;--trv-primary-text:%1$s;--trv-primary-hover:%2$s;--trv-accent:%3$s;--trv-btn-color:#fff}',
            $primary,
            $hover,
            $accent
        ));
    }

    public static function content(): string
    {
        if (self::$design === null) {
            return '';
        }

        $urls = [];
        foreach (self::$design->pages() as $key => $page) {
            $urls[$key] = self::url(self::$design->slug(), $key);
        }
        $site = new Context($urls, static fn (string $name): array => Library::bundledPhoto($name), Library::businessName(), (string) Config::get('business_phone', ''));

        return do_blocks(self::$design->content(self::$page, $site));
    }

    /**
     * @return array<int, array{0: string, 1: string}>
     */
    public static function menuLinks(): array
    {
        $links = [];
        foreach (self::$design?->pages() ?? [] as $key => $page) {
            if ($key !== 'home') {
                $links[] = [$page['title'], self::url((string) self::$design?->slug(), $key)];
            }
        }

        return $links;
    }

    /**
     * Bar at the bottom of the window: go to another page, or use the design.
     */
    public static function bar(): void
    {
        if (self::$design === null) {
            return;
        }
        ?>
        <nav class="rs-tpl-preview-bar" aria-label="<?php esc_attr_e('Preview', 'the-readscope-tour-and-accommodation-booking'); ?>">
            <strong><?php echo esc_html(self::$design->name()); ?></strong>
            <span class="rs-tpl-preview-pages">
                <?php foreach (self::$design->pages() as $key => $page) : ?>
                    <a href="<?php echo esc_url(self::url(self::$design->slug(), $key)); ?>"<?php echo $key === self::$page ? ' aria-current="page"' : ''; ?>><?php echo esc_html($page['title']); ?></a>
                <?php endforeach; ?>
            </span>
            <a class="rs-tpl-preview-use" href="<?php echo esc_url(admin_url('admin.php?page=readscope-templates#' . self::$design->slug())); ?>"><?php esc_html_e('Use this design', 'the-readscope-tour-and-accommodation-booking'); ?></a>
        </nav>
        <?php
    }
}
