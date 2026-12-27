<?php

declare(strict_types=1);

namespace Readscope\Admin;

use Readscope\PostTypes\HotelPostType;
use Readscope\PostTypes\RoomPostType;
use Readscope\PostTypes\TourPostType;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class AdminDashboard
 *
 * Renders the main Readscope Booking admin dashboard with KPI stats, recent bookings, and seeder.
 *
 * @package Readscope\Admin
 */
class AdminDashboard
{
    /**
     * Render the admin dashboard view.
     *
     * @return void
     */
    public static function render(): void
    {
        global $wpdb;

        $unusedTypes = SetupGuide::unusedTypes();

        // 1. KPI Counts
        $toursCount  = (int) (wp_count_posts(TourPostType::POST_TYPE)->publish ?? 0);
        $hotelsCount = (int) (wp_count_posts(HotelPostType::POST_TYPE)->publish ?? 0);
        $roomsCount  = (int) (wp_count_posts(RoomPostType::POST_TYPE)->publish ?? 0);

        $bookingsTable = $wpdb->prefix . 'readscope_bookings';
        $bookingsCount = 0;
        $totalRevenue  = 0.0;
        $recentBookings = [];

        // phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $bookingsTable)) === $bookingsTable) {
            $bookingsCount  = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$bookingsTable}");
            $totalRevenue   = (float) ($wpdb->get_var("SELECT SUM(total_amount) FROM {$bookingsTable} WHERE booking_status != 'cancelled'") ?: 0.0);
            $recentBookings = (array) $wpdb->get_results("SELECT * FROM {$bookingsTable} ORDER BY id DESC LIMIT 5");
        }
        // phpcs:enable WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

        $currencySymbol = (string) apply_filters('readscope/currency_symbol', (string) \Readscope\Config\Config::get('currency_symbol', '$'));
        ?>
        <div class="wrap readscope-admin-wrap">
            <div class="readscope-page-header">
                <div class="readscope-page-header__text">
                    <h1><?php esc_html_e('Readscope Booking Dashboard', 'the-readscope-tour-and-accommodation-booking'); ?></h1>
                    <p class="readscope-subtitle"><?php esc_html_e('Welcome back! Overview of your travel packages, hotel rooms, and live booking activity.', 'the-readscope-tour-and-accommodation-booking'); ?></p>
                </div>
                <div class="header-actions">
                    <a href="<?php echo esc_url(admin_url('admin.php?page=readscope-reports')); ?>" class="button"><span class="dashicons dashicons-chart-bar" aria-hidden="true"></span><?php esc_html_e('Reports', 'the-readscope-tour-and-accommodation-booking'); ?></a>
                    <button type="button" class="button readscope-open-export-modal-btn"><span class="dashicons dashicons-download" aria-hidden="true"></span><?php esc_html_e('Export Bookings', 'the-readscope-tour-and-accommodation-booking'); ?></button>
                    <?php if (!in_array(HotelPostType::POST_TYPE, $unusedTypes, true)) : ?>
                        <a href="<?php echo esc_url(admin_url('post-new.php?post_type=readscope_hotel')); ?>" class="button"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><?php esc_html_e('New Hotel', 'the-readscope-tour-and-accommodation-booking'); ?></a>
                    <?php endif; ?>
                    <?php if (!in_array(TourPostType::POST_TYPE, $unusedTypes, true)) : ?>
                        <a href="<?php echo esc_url(admin_url('post-new.php?post_type=readscope_tour')); ?>" class="button button-primary"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><?php esc_html_e('New Tour', 'the-readscope-tour-and-accommodation-booking'); ?></a>
                    <?php endif; ?>
                </div>
            </div>
            <hr class="wp-header-end">

            <?php SetupGuide::render($bookingsCount); ?>

            <!-- KPI Metric Tiles -->
            <div class="readscope-kpi-grid">
                <div class="kpi-card">
                    <div class="kpi-icon icon-tours"><span class="dashicons dashicons-palmtree"></span></div>
                    <div class="kpi-info">
                        <span class="kpi-title"><?php esc_html_e('Active Tours', 'the-readscope-tour-and-accommodation-booking'); ?></span>
                        <span class="kpi-number"><?php echo esc_html((string)$toursCount); ?></span>
                    </div>
                </div>

                <div class="kpi-card">
                    <div class="kpi-icon icon-hotels"><span class="dashicons dashicons-building"></span></div>
                    <div class="kpi-info">
                        <span class="kpi-title"><?php esc_html_e('Hotels & Stays', 'the-readscope-tour-and-accommodation-booking'); ?></span>
                        <span class="kpi-number"><?php echo esc_html((string)$hotelsCount); ?></span>
                    </div>
                </div>

                <div class="kpi-card">
                    <div class="kpi-icon icon-rooms"><span class="dashicons dashicons-admin-home"></span></div>
                    <div class="kpi-info">
                        <span class="kpi-title"><?php esc_html_e('Room Types', 'the-readscope-tour-and-accommodation-booking'); ?></span>
                        <span class="kpi-number"><?php echo esc_html((string)$roomsCount); ?></span>
                    </div>
                </div>

                <div class="kpi-card">
                    <div class="kpi-icon icon-bookings"><span class="dashicons dashicons-calendar-alt"></span></div>
                    <div class="kpi-info">
                        <span class="kpi-title"><?php esc_html_e('Total Bookings', 'the-readscope-tour-and-accommodation-booking'); ?></span>
                        <span class="kpi-number"><?php echo esc_html((string)$bookingsCount); ?></span>
                    </div>
                </div>

                <div class="kpi-card">
                    <div class="kpi-icon icon-revenue"><span class="dashicons dashicons-money-alt"></span></div>
                    <div class="kpi-info">
                        <span class="kpi-title"><?php esc_html_e('Total Revenue', 'the-readscope-tour-and-accommodation-booking'); ?></span>
                        <span class="kpi-number"><?php echo esc_html(\Readscope\Support\Money::format($totalRevenue)); ?></span>
                    </div>
                </div>
            </div>

            <!-- Main Dashboard Split: Recent Bookings & Quick Actions / Seeder -->
            <div class="readscope-dashboard-layout">
                <!-- Recent Bookings Table -->
                <div class="dashboard-main-col">
                    <div class="readscope-card-box">
                        <div class="box-header">
                            <h2><?php esc_html_e('Recent Bookings', 'the-readscope-tour-and-accommodation-booking'); ?></h2>
                            <a href="<?php echo esc_url(admin_url('admin.php?page=readscope-bookings')); ?>" class="view-all-link"><?php esc_html_e('View All Bookings &rarr;', 'the-readscope-tour-and-accommodation-booking'); ?></a>
                        </div>
                        <?php if (!empty($recentBookings)) : ?>
                            <table class="wp-list-table widefat fixed striped">
                                <thead>
                                    <tr>
                                        <th><?php esc_html_e('Code', 'the-readscope-tour-and-accommodation-booking'); ?></th>
                                        <th><?php esc_html_e('Customer', 'the-readscope-tour-and-accommodation-booking'); ?></th>
                                        <th><?php esc_html_e('Amount', 'the-readscope-tour-and-accommodation-booking'); ?></th>
                                        <th><?php esc_html_e('Status', 'the-readscope-tour-and-accommodation-booking'); ?></th>
                                        <th><?php esc_html_e('Date', 'the-readscope-tour-and-accommodation-booking'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentBookings as $bk) : ?>
                                        <tr>
                                            <td><strong>#<?php echo esc_html($bk->booking_code); ?></strong></td>
                                            <td><?php echo esc_html($bk->customer_name); ?><br><small class="readscope-muted"><?php echo esc_html($bk->customer_email); ?></small></td>
                                            <td><strong><?php echo esc_html(\Readscope\Support\Money::format((float)$bk->total_amount)); ?></strong></td>
                                            <td>
                                                <span class="readscope-badge readscope-badge-<?php echo esc_attr($bk->booking_status); ?>">
                                                    <?php echo esc_html(\Readscope\Support\Labels::bookingStatus((string) $bk->booking_status)); ?>
                                                </span>
                                            </td>
                                            <td><?php echo esc_html(\Readscope\Support\SiteTime::formatGmt((string) $bk->created_at, 'M d, Y')); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else : ?>
                            <div class="readscope-empty">
                                <span class="dashicons dashicons-calendar-alt" aria-hidden="true"></span>
                                <h3><?php esc_html_e('No bookings yet', 'the-readscope-tour-and-accommodation-booking'); ?></h3>
                                <p><?php esc_html_e('No bookings recorded yet. Start sharing your tours and hotels with travelers!', 'the-readscope-tour-and-accommodation-booking'); ?></p>
                                <div class="readscope-empty__actions">
                                    <a href="<?php echo esc_url(admin_url('edit.php?post_type=readscope_tour')); ?>" class="button"><?php esc_html_e('View tours', 'the-readscope-tour-and-accommodation-booking'); ?></a>
                                    <a href="<?php echo esc_url(admin_url('admin.php?page=readscope-setup-wizard')); ?>" class="button"><?php esc_html_e('Setup Wizard', 'the-readscope-tour-and-accommodation-booking'); ?></a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Right Side: 1-Click Demo Data & Shortcodes Helper -->
                <div class="dashboard-side-col">
                    <div class="readscope-card-box seeder-card">
                        <h3><span class="dashicons dashicons-database-import" aria-hidden="true"></span> <?php esc_html_e('1-Click Demo Travel & Hotel Data', 'the-readscope-tour-and-accommodation-booking'); ?></h3>
                        <p><?php esc_html_e('See how your site looks with ready-made tours, hotels and rooms, priced in your currency.', 'the-readscope-tour-and-accommodation-booking'); ?></p>
                        <button type="button" id="readscope-import-sample-btn" class="button readscope-import-sample-btn" data-nonce="<?php echo esc_attr(wp_create_nonce('readscope_admin_nonce')); ?>">
                            <span class="dashicons dashicons-cloud-upload"></span> <?php esc_html_e('Import Demo Data', 'the-readscope-tour-and-accommodation-booking'); ?>
                        </button>
                        <div id="readscope-seeder-notice" class="readscope-seeder-notice" style="display:none; margin-top:10px;"></div>
                    </div>

                    <div class="readscope-card-box readscope-shortcodes-card">
                        <h3><span class="dashicons dashicons-shortcode" aria-hidden="true"></span> <?php esc_html_e('Useful Shortcodes', 'the-readscope-tour-and-accommodation-booking'); ?></h3>
                        <ul class="shortcode-tips">
                            <li><code>[readscope_search_bar]</code> – <?php esc_html_e('Search filter bar', 'the-readscope-tour-and-accommodation-booking'); ?></li>
                            <li><code>[readscope_tours columns="3"]</code> – <?php esc_html_e('Tours grid', 'the-readscope-tour-and-accommodation-booking'); ?></li>
                            <li><code>[readscope_hotels columns="3"]</code> – <?php esc_html_e('Hotels grid', 'the-readscope-tour-and-accommodation-booking'); ?></li>
                        </ul>
                    </div>
                </div>
            </div>

            <?php
            $tours = get_posts(['post_type' => 'readscope_tour', 'post_status' => 'publish', 'posts_per_page' => -1]);
            $rooms = get_posts(['post_type' => 'readscope_room', 'post_status' => 'publish', 'posts_per_page' => -1]);
            BookingsTable::renderExportModal($tours, $rooms);
            ?>
        </div>
        <?php
    }
}
