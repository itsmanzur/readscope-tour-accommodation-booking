<?php

declare(strict_types=1);

namespace Readscope\Admin;

use Readscope\Config\Config;
use Readscope\PostTypes\HotelPostType;
use Readscope\PostTypes\RoomPostType;
use Readscope\PostTypes\TourPostType;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Leads a new site through its setup: opens the wizard once after the first activation, shows what is left to do on
 * the dashboard, and hides the menus of what the business does not sell.
 *
 * @package Readscope\Admin
 */
final class SetupGuide
{
    /** 'new' until the wizard has opened by itself, 'open' while the dashboard shows the checklist, then 'closed'. Not set on sites from before 1.4.0. */
    public const STATE_OPTION = 'readscope_setup_state';

    public static function boot(): void
    {
        add_action('admin_init', [self::class, 'maybeOpenWizard']);
        add_action('admin_menu', [self::class, 'hideUnusedMenus'], 999);
        add_action('admin_post_readscope_close_setup_guide', [self::class, 'handleClose']);
    }

    /**
     * Open the wizard on the first admin page after a new installation, once.
     */
    public static function maybeOpenWizard(): void
    {
        if (get_option(self::STATE_OPTION) !== 'new' || wp_doing_ajax() || !current_user_can('manage_readscope_settings')) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only tells a bulk activation or a form submission apart.
        $isBulk = isset($_GET['activate-multi']) || (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST');
        if ($isBulk || is_network_admin()) {
            return;
        }

        update_option(self::STATE_OPTION, 'open');
        wp_safe_redirect(admin_url('admin.php?page=readscope-setup-wizard'));
        exit;
    }

    /**
     * Save settings from a wizard step and remember that the step was done.
     *
     * @param array<string, mixed> $settings
     */
    public static function saveStep(string $step, array $settings): void
    {
        $current = (array) get_option('readscope_settings', Config::getDefaults());
        $done    = (array) ($current['setup_steps'] ?? []);
        $done[]  = $step;

        update_option('readscope_settings', array_merge($current, $settings, ['setup_steps' => array_values(array_unique($done))]));
    }

    public static function isStepDone(string $step): bool
    {
        return in_array($step, (array) Config::get('setup_steps', []), true);
    }

    /**
     * Hide the menus of what the business does not sell. Anything that already has items stays, so nothing
     * becomes unreachable.
     */
    public static function hideUnusedMenus(): void
    {
        foreach (self::unusedTypes() as $type) {
            remove_submenu_page('readscope', 'edit.php?post_type=' . $type);
        }
    }

    /**
     * @return array<int, string> Post types without items that the business does not sell.
     */
    public static function unusedTypes(): array
    {
        $unused = [
            'tours'  => [HotelPostType::POST_TYPE, RoomPostType::POST_TYPE],
            'hotels' => [TourPostType::POST_TYPE],
        ][(string) Config::get('business_type', 'both')] ?? [];

        return array_values(array_filter($unused, static function (string $type): bool {
            $counts = (array) wp_count_posts($type);
            unset($counts['auto-draft']);

            return array_sum(array_map('intval', $counts)) === 0;
        }));
    }

    /**
     * Newest tour or hotel that can be booked, the site's own before demo content.
     *
     * @return array{own: bool, url: string}|null
     */
    private static function newestListing(): ?array
    {
        $types = array_diff([TourPostType::POST_TYPE, HotelPostType::POST_TYPE], self::unusedTypes());
        foreach ([true, false] as $own) {
            $ids = get_posts([
                'post_type'      => $types,
                'post_status'    => 'publish',
                'posts_per_page' => 1,
                'fields'         => 'ids',
                // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- One row, only on the dashboard and wizard.
                'meta_query'     => [['key' => '_readscope_demo', 'compare' => $own ? 'NOT EXISTS' : 'EXISTS']],
            ]);
            if ($ids) {
                return ['own' => $own, 'url' => (string) get_permalink($ids[0])];
            }
        }

        return null;
    }

    /**
     * Page to try a booking on, '' when nothing is published yet.
     */
    public static function testBookingUrl(): string
    {
        return self::newestListing()['url'] ?? '';
    }

    /**
     * Checklist on the dashboard: what is done and what is left, until all is done or it is closed.
     */
    public static function render(int $bookingsCount): void
    {
        if (get_option(self::STATE_OPTION) !== 'open' || !current_user_can('manage_readscope_settings')) {
            return;
        }

        $listing = self::newestListing();
        $wizard  = admin_url('admin.php?page=readscope-setup-wizard');
        $newType = Config::get('business_type', 'both') === 'hotels' ? HotelPostType::POST_TYPE : TourPostType::POST_TYPE;
        $page    = (int) Config::get('tours_page_id', 0) ?: (int) Config::get('hotels_page_id', 0);

        $items = [
            [self::isStepDone('business'), __('Tell us about your business', 'the-readscope-tour-and-accommodation-booking'), $wizard . '#2', __('Fill in', 'the-readscope-tour-and-accommodation-booking')],
            [$page > 0 && get_post_status($page) === 'publish', __('Create your booking pages', 'the-readscope-tour-and-accommodation-booking'), $wizard . '#3', __('Create', 'the-readscope-tour-and-accommodation-booking')],
            [self::isStepDone('payment'), __('Choose how travelers pay', 'the-readscope-tour-and-accommodation-booking'), $wizard . '#4', __('Choose', 'the-readscope-tour-and-accommodation-booking')],
            [$listing !== null && $listing['own'], __('Publish your first listing', 'the-readscope-tour-and-accommodation-booking'), $wizard . '#5', __('Add', 'the-readscope-tour-and-accommodation-booking')],
            [$bookingsCount > 0, __('Make a test booking', 'the-readscope-tour-and-accommodation-booking'), $listing['url'] ?? admin_url('post-new.php?post_type=' . $newType), __('Try it', 'the-readscope-tour-and-accommodation-booking')],
        ];
        $done = count(array_filter(array_column($items, 0)));
        if ($done === count($items)) {
            return;
        }
        ?>
        <section class="readscope-card-box readscope-setup-guide" aria-labelledby="readscope-setup-guide-title">
            <div class="box-header">
                <h2 id="readscope-setup-guide-title"><?php esc_html_e('Get ready for your first booking', 'the-readscope-tour-and-accommodation-booking'); ?></h2>
                <span class="readscope-muted">
                    <?php
                    /* translators: 1: finished steps, 2: all steps */
                    echo esc_html(sprintf(__('%1$d of %2$d done', 'the-readscope-tour-and-accommodation-booking'), $done, count($items)));
                    ?>
                </span>
                <a class="view-all-link" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=readscope_close_setup_guide'), 'readscope_close_setup_guide')); ?>"><?php esc_html_e('Hide', 'the-readscope-tour-and-accommodation-booking'); ?></a>
            </div>
            <progress max="<?php echo esc_attr((string) count($items)); ?>" value="<?php echo esc_attr((string) $done); ?>" aria-labelledby="readscope-setup-guide-title"></progress>
            <ul>
                <?php foreach ($items as [$isDone, $label, $url, $button]) : ?>
                    <li class="<?php echo $isDone ? 'is-done' : ''; ?>">
                        <span class="dashicons <?php echo $isDone ? 'dashicons-yes-alt' : 'dashicons-marker'; ?>" aria-hidden="true"></span>
                        <span><?php echo esc_html($label); ?><?php if ($isDone) : ?><span class="screen-reader-text"> (<?php esc_html_e('done', 'the-readscope-tour-and-accommodation-booking'); ?>)</span><?php endif; ?></span>
                        <?php if (!$isDone) : ?>
                            <a class="button" href="<?php echo esc_url($url); ?>"><?php echo esc_html($button); ?></a>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
        <?php
    }

    /**
     * admin-post handler: stop showing the checklist.
     */
    public static function handleClose(): void
    {
        check_admin_referer('readscope_close_setup_guide');

        if (!current_user_can('manage_readscope_settings')) {
            wp_die(esc_html__('Unauthorized access.', 'the-readscope-tour-and-accommodation-booking'));
        }

        update_option(self::STATE_OPTION, 'closed');
        wp_safe_redirect(admin_url('admin.php?page=readscope'));
        exit;
    }
}
