<?php

declare(strict_types=1);

namespace Readscope\Admin;

use Readscope\PostTypes\HotelPostType;
use Readscope\PostTypes\TourPostType;
use Readscope\Support\PortalAssets;
use Readscope\Templates\Installer;
use Readscope\Templates\Library;
use Readscope\Templates\Preview;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Readscope > Templates: look at a design, use it, or take it away again.
 *
 * @package Readscope\Admin
 */
final class TemplatesPage
{
    public const SLUG = 'readscope-templates';

    private const NONCE = 'readscope_templates_nonce';

    public static function boot(): void
    {
        add_action('wp_ajax_readscope_install_template', [self::class, 'handleInstall']);
        add_action('wp_ajax_readscope_remove_template', [self::class, 'handleRemove']);
    }

    /**
     * Script and style of the design cards (this page and the setup wizard).
     */
    public static function enqueueAssets(): void
    {
        PortalAssets::enqueue('template-library', [
            'ajaxUrl'     => admin_url('admin-ajax.php'),
            'nonce'       => wp_create_nonce(self::NONCE),
            'wizardNonce' => wp_create_nonce('readscope_wizard_nonce'),
            'i18n'        => [
                'samples'  => __('Adding sample tours and photos. This can take a minute...', 'the-readscope-tour-and-accommodation-booking'),
                'creating' => __('Creating your pages...', 'the-readscope-tour-and-accommodation-booking'),
                'removing' => __('Removing...', 'the-readscope-tour-and-accommodation-booking'),
                'remove'   => __('Remove this design? Its pages, with any changes you made to them, go to the trash. Your homepage and settings go back to what they were before.', 'the-readscope-tour-and-accommodation-booking'),
                'failed'   => __('Something went wrong. Please try again.', 'the-readscope-tour-and-accommodation-booking'),
            ],
        ]);
    }

    /**
     * Who may change the pages, the homepage and the colours of the site.
     */
    private static function isAllowed(): bool
    {
        return current_user_can('manage_readscope_settings') && current_user_can('manage_options');
    }

    public static function render(): void
    {
        if (!self::isAllowed()) {
            wp_die(esc_html__('Unauthorized access.', 'the-readscope-tour-and-accommodation-booking'));
        }

        $active   = Installer::activeSlug();
        $pages    = Installer::activePages();
        $hasItems = (int) (wp_count_posts(TourPostType::POST_TYPE)->publish ?? 0) + (int) (wp_count_posts(HotelPostType::POST_TYPE)->publish ?? 0) > 0;
        ?>
        <div class="wrap readscope-admin-wrap readscope-designs">
            <div class="readscope-page-header">
                <div class="readscope-page-header__text">
                    <h1><?php esc_html_e('Templates', 'the-readscope-tour-and-accommodation-booking'); ?></h1>
                    <p class="readscope-subtitle"><?php esc_html_e('A complete website in one click: homepage, tours or rooms, about, contact, questions and bookings. Change every word and photo afterwards in the normal WordPress editor.', 'the-readscope-tour-and-accommodation-booking'); ?></p>
                </div>
            </div>
            <hr class="wp-header-end">

            <div class="readscope-design-grid">
                <?php foreach (Library::all() as $slug => $design) : ?>
                    <article class="readscope-design<?php echo $slug === $active ? ' is-active' : ''; ?>" id="<?php echo esc_attr($slug); ?>">
                        <?php self::frame($slug); ?>
                        <div class="readscope-design-text">
                            <h2><?php echo esc_html($design->name()); ?><?php if ($slug === $active) : ?> <span class="readscope-design-badge"><?php esc_html_e('In use', 'the-readscope-tour-and-accommodation-booking'); ?></span><?php endif; ?></h2>
                            <p><?php echo esc_html($design->description()); ?></p>
                            <p class="readscope-design-pages"><?php echo esc_html(implode(' · ', array_column($design->pages(), 'title'))); ?></p>
                            <div class="readscope-design-actions">
                                <?php if ($slug === $active) : ?>
                                    <a class="button button-primary" href="<?php echo esc_url((string) get_permalink($pages['home'] ?? 0)); ?>"><?php esc_html_e('See the website', 'the-readscope-tour-and-accommodation-booking'); ?></a>
                                    <a class="button" href="<?php echo esc_url((string) get_edit_post_link($pages['home'] ?? 0)); ?>"><?php esc_html_e('Edit the homepage', 'the-readscope-tour-and-accommodation-booking'); ?></a>
                                    <button type="button" class="button-link button-link-delete" data-remove-design><?php esc_html_e('Remove', 'the-readscope-tour-and-accommodation-booking'); ?></button>
                                <?php else : ?>
                                    <button type="button" class="button button-primary" data-use-design="<?php echo esc_attr($slug); ?>" data-name="<?php echo esc_attr($design->name()); ?>"><?php esc_html_e('Use this design', 'the-readscope-tour-and-accommodation-booking'); ?></button>
                                    <a class="button" href="<?php echo esc_url(Preview::url($slug)); ?>" target="_blank" rel="noopener"><?php esc_html_e('Preview', 'the-readscope-tour-and-accommodation-booking'); ?></a>
                                <?php endif; ?>
                            </div>
                            <?php if ($slug === $active) : ?>
                                <p class="readscope-design-note"><?php esc_html_e('Before you open: change the example texts, above all the cancellation rules.', 'the-readscope-tour-and-accommodation-booking'); ?></p>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <p class="readscope-design-error" role="alert" hidden></p>

            <dialog class="readscope-design-dialog" aria-labelledby="readscope-design-title">
                <form method="dialog">
                    <h2 id="readscope-design-title"></h2>
                    <p><?php esc_html_e('New pages are created. The pages you made yourself stay as they are, and you can remove the design again at any time.', 'the-readscope-tour-and-accommodation-booking'); ?></p>
                    <?php if ($active !== '') : ?>
                        <p class="readscope-design-warning"><?php esc_html_e('The design in use now is removed first. Its pages, with any changes you made to them, go to the trash.', 'the-readscope-tour-and-accommodation-booking'); ?></p>
                    <?php endif; ?>
                    <label><input type="checkbox" name="home" value="1" checked> <?php esc_html_e('Make it my homepage', 'the-readscope-tour-and-accommodation-booking'); ?></label>
                    <label><input type="checkbox" name="colors" value="1" checked> <?php esc_html_e('Use the colours of the design for buttons and links', 'the-readscope-tour-and-accommodation-booking'); ?></label>
                    <?php if (!$hasItems) : ?>
                        <label><input type="checkbox" name="demo" value="1" checked> <?php esc_html_e('Add sample tours and rooms, so the pages are not empty', 'the-readscope-tour-and-accommodation-booking'); ?></label>
                    <?php endif; ?>
                    <p class="readscope-design-error" role="alert" hidden></p>
                    <div class="readscope-design-actions">
                        <button type="submit" class="button button-primary"><?php esc_html_e('Create my website', 'the-readscope-tour-and-accommodation-booking'); ?></button>
                        <button type="button" class="button" data-close><?php esc_html_e('Cancel', 'the-readscope-tour-and-accommodation-booking'); ?></button>
                    </div>
                </form>
            </dialog>
        </div>
        <?php
    }

    /**
     * Small live picture of a design: its homepage in the theme of this site.
     */
    public static function frame(string $slug): void
    {
        ?>
        <div class="readscope-design-frame" aria-hidden="true">
            <iframe src="<?php echo esc_url(Preview::url($slug, 'home', true)); ?>" title="" loading="lazy" tabindex="-1" scrolling="no"></iframe>
        </div>
        <?php
    }

    /**
     * AJAX handler: create the pages of a design.
     */
    public static function handleInstall(): void
    {
        check_ajax_referer(self::NONCE, 'nonce');
        if (!current_user_can('manage_readscope_settings') || !current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Unauthorized access.', 'the-readscope-tour-and-accommodation-booking')], 403);
        }

        // phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified above.
        $design = Library::find(isset($_POST['design']) ? sanitize_key(wp_unslash((string) $_POST['design'])) : '');
        $pages  = $design !== null ? Installer::install($design, !empty($_POST['home']), !empty($_POST['colors'])) : [];
        // phpcs:enable WordPress.Security.NonceVerification.Missing
        if ($pages === []) {
            wp_send_json_error(['message' => __('The pages could not be created. Please try again.', 'the-readscope-tour-and-accommodation-booking')], 500);
        }

        wp_send_json_success(['url' => get_permalink($pages['home'])]);
    }

    /**
     * AJAX handler: take the design in use away.
     */
    public static function handleRemove(): void
    {
        check_ajax_referer(self::NONCE, 'nonce');
        if (!current_user_can('manage_readscope_settings') || !current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Unauthorized access.', 'the-readscope-tour-and-accommodation-booking')], 403);
        }
        Installer::remove();
        wp_send_json_success();
    }
}
