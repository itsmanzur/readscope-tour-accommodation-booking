<?php

declare(strict_types=1);

namespace Readscope\Admin;

use Readscope\Config\Config;
use Readscope\Database\Seeder;
use Readscope\Shortcodes\CurrencySwitcherShortcode;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class SetupWizard
 *
 * Interactive Onboarding & Setup Wizard for Readscope Booking.
 * Guides site administrators through currency settings, core pages generation, and 1-click demo data import.
 *
 * @package Readscope\Admin
 */
class SetupWizard
{
    /**
     * Enqueue the wizard stylesheet and script (wizard page only).
     *
     * @return void
     */
    public static function enqueueAssets(): void
    {
        \Readscope\Support\PortalAssets::enqueue(
            'setup-wizard',
            [
                'nonce'   => wp_create_nonce('readscope_wizard_nonce'),
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'i18n'    => [
                    'saving' => __('Saving...', 'the-readscope-tour-and-accommodation-booking'),
                    'continueToPages' => __('Continue to Pages →', 'the-readscope-tour-and-accommodation-booking'),
                    'creatingPages' => __('Creating Pages...', 'the-readscope-tour-and-accommodation-booking'),
                    'saveFailed' => __('Your settings could not be saved. Please try again.', 'the-readscope-tour-and-accommodation-booking'),
                    'pagesFailed' => __('The pages could not be created. Please try again, or skip this step.', 'the-readscope-tour-and-accommodation-booking'),
                    'demoFailed' => __('The sample data could not be imported. Please try again, or skip this step.', 'the-readscope-tour-and-accommodation-booking'),
                    'connectionError' => __('Connection problem. Please try again.', 'the-readscope-tour-and-accommodation-booking'),
                    'checkFields' => __('Please enter your business name and a valid email address.', 'the-readscope-tour-and-accommodation-booking'),
                    'generatePagesNext' => __('Generate Pages & Next →', 'the-readscope-tour-and-accommodation-booking'),
                ],
            ]
        );
    }

    /**
     * Render the setup wizard page.
     *
     * @return void
     */
    public static function render(): void
    {
        if (!current_user_can('manage_readscope_settings')) {
            wp_die(esc_html__('You do not have permission to access the setup wizard.', 'the-readscope-tour-and-accommodation-booking'));
        }

        $currency       = Config::get('currency', 'USD');
        $currencySymbol = Config::get('currency_symbol', '$');
        $currencyPos    = Config::get('currency_position', 'left');
        $fromName       = Config::get('email_from_name', get_bloginfo('name'));
        $notifyEmail    = Config::get('email_notification_address', get_option('admin_email'));
        $currencies     = CurrencySwitcherShortcode::getCurrencies();
        $nonce          = wp_create_nonce('readscope_wizard_nonce');
        ?>
        <div class="readscope-wizard-body">
            <div class="readscope-wizard-container">
                <!-- Wizard Logo Header -->
                <div class="readscope-wizard-header">
                    <div class="readscope-wizard-brand">
                        <span class="brand-icon dashicons dashicons-palmtree" aria-hidden="true"></span>
                        <h1 class="brand-title">Readscope Booking</h1>
                    </div>
                    <p class="brand-tagline"><?php esc_html_e('Quick Setup & Configuration Wizard', 'the-readscope-tour-and-accommodation-booking'); ?></p>
                </div>

                <!-- Step Navigation Progress Bar -->
                <div class="readscope-wizard-steps">
                    <div class="wizard-step active" id="step-nav-1">
                        <span class="step-num">1</span>
                        <span class="step-label"><?php esc_html_e('Store & Currency', 'the-readscope-tour-and-accommodation-booking'); ?></span>
                    </div>
                    <div class="wizard-step" id="step-nav-2">
                        <span class="step-num">2</span>
                        <span class="step-label"><?php esc_html_e('Core Pages', 'the-readscope-tour-and-accommodation-booking'); ?></span>
                    </div>
                    <div class="wizard-step" id="step-nav-3">
                        <span class="step-num">3</span>
                        <span class="step-label"><?php esc_html_e('Demo Content', 'the-readscope-tour-and-accommodation-booking'); ?></span>
                    </div>
                    <div class="wizard-step" id="step-nav-4">
                        <span class="step-num">4</span>
                        <span class="step-label"><?php esc_html_e('Ready!', 'the-readscope-tour-and-accommodation-booking'); ?></span>
                    </div>
                </div>

                <!-- Step 1: Store & Currency -->
                <div class="wizard-content-card" id="wizard-card-1">
                    <div class="card-intro">
                        <h2><?php esc_html_e('Agency & Currency Setup', 'the-readscope-tour-and-accommodation-booking'); ?></h2>
                        <p><?php esc_html_e('Configure your business name and default pricing currency.', 'the-readscope-tour-and-accommodation-booking'); ?></p>
                    </div>

                    <form id="wizardFormStep1">
                        <input type="hidden" name="nonce" value="<?php echo esc_attr($nonce); ?>">

                        <div class="wizard-form-group">
                            <label for="wz_agency_name"><strong><?php esc_html_e('Agency / Site Name', 'the-readscope-tour-and-accommodation-booking'); ?></strong></label>
                            <input type="text" id="wz_agency_name" name="agency_name" class="wizard-input" value="<?php echo esc_attr($fromName); ?>" required>
                        </div>

                        <div class="wizard-form-group">
                            <label for="wz_notify_email"><strong><?php esc_html_e('Booking Notification Email', 'the-readscope-tour-and-accommodation-booking'); ?></strong></label>
                            <input type="email" id="wz_notify_email" name="notify_email" class="wizard-input" value="<?php echo esc_attr($notifyEmail); ?>" required>
                            <small class="wizard-hint"><?php esc_html_e('New booking alerts and customer inquiry notifications will be sent here.', 'the-readscope-tour-and-accommodation-booking'); ?></small>
                        </div>

                        <div class="wizard-form-row">
                            <div class="wizard-form-group">
                                <label for="wz_currency_code"><strong><?php esc_html_e('Base Currency', 'the-readscope-tour-and-accommodation-booking'); ?></strong></label>
                                <select id="wz_currency_code" name="currency_code" class="wizard-select">
                                    <?php foreach ($currencies as $code => $info) : ?>
                                        <option value="<?php echo esc_attr($code); ?>" data-symbol="<?php echo esc_attr($info['symbol']); ?>" <?php selected($currency, $code); ?>>
                                            <?php echo esc_html($code . ' (' . $info['symbol'] . ') — ' . $info['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="wizard-form-group">
                                <label for="wz_currency_symbol"><strong><?php esc_html_e('Currency Symbol', 'the-readscope-tour-and-accommodation-booking'); ?></strong></label>
                                <input type="text" id="wz_currency_symbol" name="currency_symbol" class="wizard-input" value="<?php echo esc_attr($currencySymbol); ?>" required>
                            </div>

                            <div class="wizard-form-group">
                                <label for="wz_currency_pos"><strong><?php esc_html_e('Symbol Position', 'the-readscope-tour-and-accommodation-booking'); ?></strong></label>
                                <select id="wz_currency_pos" name="currency_position" class="wizard-select">
                                    <option value="left" <?php selected($currencyPos, 'left'); ?>><?php esc_html_e('Left ($100)', 'the-readscope-tour-and-accommodation-booking'); ?></option>
                                    <option value="right" <?php selected($currencyPos, 'right'); ?>><?php esc_html_e('Right (100$)', 'the-readscope-tour-and-accommodation-booking'); ?></option>
                                    <option value="left_space" <?php selected($currencyPos, 'left_space'); ?>><?php esc_html_e('Left with space ($ 100)', 'the-readscope-tour-and-accommodation-booking'); ?></option>
                                    <option value="right_space" <?php selected($currencyPos, 'right_space'); ?>><?php esc_html_e('Right with space (100 $)', 'the-readscope-tour-and-accommodation-booking'); ?></option>
                                </select>
                            </div>
                        </div>

                        <div class="wizard-footer">
                            <a href="<?php echo esc_url(admin_url('admin.php?page=readscope')); ?>" class="wizard-skip-link"><?php esc_html_e('Skip Setup', 'the-readscope-tour-and-accommodation-booking'); ?></a>
                            <button type="button" class="wizard-btn wizard-btn-primary" id="btnSaveStep1">
                                <?php esc_html_e('Continue to Pages →', 'the-readscope-tour-and-accommodation-booking'); ?>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Step 2: Core Default Pages -->
                <div class="wizard-content-card" id="wizard-card-2" style="display:none;">
                    <div class="card-intro">
                        <h2><?php esc_html_e('Create Essential Pages', 'the-readscope-tour-and-accommodation-booking'); ?></h2>
                        <p><?php esc_html_e('Select the default pages you would like Readscope Booking to automatically generate on your website.', 'the-readscope-tour-and-accommodation-booking'); ?></p>
                    </div>

                    <form id="wizardFormStep2">
                        <div class="wizard-checklist">
                            <label class="wizard-check-item">
                                <input type="checkbox" name="pages[]" value="tours" checked>
                                <div class="check-text">
                                    <strong><?php esc_html_e('Tours Directory Page', 'the-readscope-tour-and-accommodation-booking'); ?></strong>
                                    <span><?php esc_html_e('Creates "/tours" displaying the interactive tour packages grid.', 'the-readscope-tour-and-accommodation-booking'); ?></span>
                                </div>
                            </label>

                            <label class="wizard-check-item">
                                <input type="checkbox" name="pages[]" value="hotels" checked>
                                <div class="check-text">
                                    <strong><?php esc_html_e('Hotels & Stays Page', 'the-readscope-tour-and-accommodation-booking'); ?></strong>
                                    <span><?php esc_html_e('Creates "/hotels" displaying boutique hotels, rooms, and resorts.', 'the-readscope-tour-and-accommodation-booking'); ?></span>
                                </div>
                            </label>

                            <label class="wizard-check-item">
                                <input type="checkbox" name="pages[]" value="search" checked>
                                <div class="check-text">
                                    <strong><?php esc_html_e('Search & Filter Portal', 'the-readscope-tour-and-accommodation-booking'); ?></strong>
                                    <span><?php esc_html_e('Creates "/search-trips" with live price sliders, destination & star filters.', 'the-readscope-tour-and-accommodation-booking'); ?></span>
                                </div>
                            </label>

                            <label class="wizard-check-item">
                                <input type="checkbox" name="pages[]" value="track" checked>
                                <div class="check-text">
                                    <strong><?php esc_html_e('Track My Booking & Voucher Portal', 'the-readscope-tour-and-accommodation-booking'); ?></strong>
                                    <span><?php esc_html_e('Creates "/track-booking" for travelers to track status & print vouchers.', 'the-readscope-tour-and-accommodation-booking'); ?></span>
                                </div>
                            </label>

                            <label class="wizard-check-item">
                                <input type="checkbox" name="pages[]" value="wishlist" checked>
                                <div class="check-text">
                                    <strong>❤️ <?php esc_html_e('Traveler Wishlist Page', 'the-readscope-tour-and-accommodation-booking'); ?></strong>
                                    <span><?php esc_html_e('Creates "/wishlist" allowing travelers to save favorite trips.', 'the-readscope-tour-and-accommodation-booking'); ?></span>
                                </div>
                            </label>

                            <label class="wizard-check-item">
                                <input type="checkbox" name="pages[]" value="thankyou" checked>
                                <div class="check-text">
                                    <strong><?php esc_html_e('Booking Confirmation / Thank You Page', 'the-readscope-tour-and-accommodation-booking'); ?></strong>
                                    <span><?php esc_html_e('Creates "/booking-confirmation" displaying booking summary, token-secured calendar .ics and vouchers.', 'the-readscope-tour-and-accommodation-booking'); ?></span>
                                </div>
                            </label>

                            <label class="wizard-check-item">
                                <input type="checkbox" name="pages[]" value="my_bookings" checked>
                                <div class="check-text">
                                    <strong><?php esc_html_e('Traveler Dashboard / My Bookings Page', 'the-readscope-tour-and-accommodation-booking'); ?></strong>
                                    <span><?php esc_html_e('Creates "/my-bookings" allowing registered travelers to view past and upcoming trips, download vouchers, and manage reservations.', 'the-readscope-tour-and-accommodation-booking'); ?></span>
                                </div>
                            </label>

                            <label class="wizard-check-item">
                                <input type="checkbox" name="pages[]" value="travel_homepage" <?php checked((bool) Config::get('travel_homepage', 0)); ?>>
                                <div class="check-text">
                                    <strong><?php esc_html_e('Travel Homepage Layout (optional)', 'the-readscope-tour-and-accommodation-booking'); ?></strong>
                                    <span><?php esc_html_e('Adds the search bar, destinations, tours and hotels to your homepage and hides its latest-posts list. Leave unticked if your theme already has its own homepage. You can change this later in Settings.', 'the-readscope-tour-and-accommodation-booking'); ?></span>
                                </div>
                            </label>
                        </div>

                        <div class="wizard-footer">
                            <button type="button" class="wizard-btn wizard-btn-secondary" data-wizard-step="1">← <?php esc_html_e('Back', 'the-readscope-tour-and-accommodation-booking'); ?></button>
                            <button type="button" class="wizard-btn wizard-btn-primary" id="btnCreatePages">
                                <?php esc_html_e('Generate Pages & Next →', 'the-readscope-tour-and-accommodation-booking'); ?>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Step 3: Demo Content Importer -->
                <div class="wizard-content-card" id="wizard-card-3" style="display:none;">
                    <div class="card-intro">
                        <h2><?php esc_html_e('Import Realistic Sample Trips & Hotels', 'the-readscope-tour-and-accommodation-booking'); ?></h2>
                        <p><?php esc_html_e('Populate sample data (Bali Beach, Swiss Alps, Kyoto Heritage, Grand Oceanfront Resort) to immediately test booking flows.', 'the-readscope-tour-and-accommodation-booking'); ?></p>
                    </div>

                    <div class="demo-import-box">
                        <div class="demo-preview-icons">
                            <span class="dashicons dashicons-palmtree" aria-hidden="true"></span>
                            <span class="dashicons dashicons-location-alt" aria-hidden="true"></span>
                            <span class="dashicons dashicons-building" aria-hidden="true"></span>
                            <span class="dashicons dashicons-admin-home" aria-hidden="true"></span>
                        </div>
                        <h4 style="margin: 0 0 6px; color:#0f172a; font-size: var(--trv-admin-text-lg);"><?php esc_html_e('Ready to install 3 Featured Tours, 2 Boutique Hotels & 4 Room Types.', 'the-readscope-tour-and-accommodation-booking'); ?></h4>
                        <p style="margin:0; font-size: var(--trv-admin-text-sm); color:#64748b;"><?php esc_html_e('Includes complete day-by-day itineraries, high-res photos, inclusions, FAQs, and realistic pricing.', 'the-readscope-tour-and-accommodation-booking'); ?></p>
                    </div>

                    <div id="demoImportProgress" style="display:none; text-align:center; padding: 20px;">
                        <span class="spinner is-active" style="float:none; margin:0 auto 10px;"></span>
                        <p style="margin:0; font-weight:600; color:#0d9488;"><?php esc_html_e('Importing sample tours, hotels, rooms, and destinations...', 'the-readscope-tour-and-accommodation-booking'); ?></p>
                    </div>

                    <div class="wizard-footer">
                        <button type="button" class="wizard-btn wizard-btn-secondary" data-wizard-step="4"><?php esc_html_e('Skip Demo Import', 'the-readscope-tour-and-accommodation-booking'); ?></button>
                        <button type="button" class="wizard-btn wizard-btn-success" id="btnImportDemo">
                            <?php esc_html_e('Import Demo Data Now', 'the-readscope-tour-and-accommodation-booking'); ?>
                        </button>
                    </div>
                </div>

                <!-- Step 4: Ready / Completion Screen -->
                <div class="wizard-content-card" id="wizard-card-4" style="display:none; text-align:center;">
                    <div class="wizard-done-icon"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span></div>
                    <h2 style="font-size: var(--trv-admin-text-3xl); font-weight: 700; color: #0f172a; margin: 0 0 10px;"><?php esc_html_e('Your Booking Engine is Ready!', 'the-readscope-tour-and-accommodation-booking'); ?></h2>
                    <p style="font-size: var(--trv-admin-text-lg); color: #64748b; max-width: 500px; margin: 0 auto 24px;">
                        <?php esc_html_e('Readscope Booking has been successfully configured. You are ready to accept bookings, manage travel itineraries, and publish hotel rooms.', 'the-readscope-tour-and-accommodation-booking'); ?>
                    </p>

                    <div class="wizard-quick-links-grid" id="wizardQuickLinks">
                        <a href="<?php echo esc_url(home_url('/tours')); ?>" data-wizard-page="tours" target="_blank" class="quick-link-box">
                            <span class="ql-icon dashicons dashicons-palmtree" aria-hidden="true"></span>
                            <strong><?php esc_html_e('View Tours Page', 'the-readscope-tour-and-accommodation-booking'); ?></strong>
                            <small><?php esc_html_e('Browse travel packages', 'the-readscope-tour-and-accommodation-booking'); ?></small>
                        </a>
                        <a href="<?php echo esc_url(home_url('/hotels')); ?>" data-wizard-page="hotels" target="_blank" class="quick-link-box">
                            <span class="ql-icon dashicons dashicons-building" aria-hidden="true"></span>
                            <strong><?php esc_html_e('View Hotels Page', 'the-readscope-tour-and-accommodation-booking'); ?></strong>
                            <small><?php esc_html_e('Browse rooms & stays', 'the-readscope-tour-and-accommodation-booking'); ?></small>
                        </a>
                        <a href="<?php echo esc_url(home_url('/track-booking')); ?>" data-wizard-page="track" target="_blank" class="quick-link-box">
                            <span class="ql-icon dashicons dashicons-tickets-alt" aria-hidden="true"></span>
                            <strong><?php esc_html_e('Track Booking Portal', 'the-readscope-tour-and-accommodation-booking'); ?></strong>
                            <small><?php esc_html_e('Customer self-service', 'the-readscope-tour-and-accommodation-booking'); ?></small>
                        </a>
                        <a href="<?php echo esc_url(admin_url('post-new.php?post_type=readscope_tour')); ?>" class="quick-link-box">
                            <span class="ql-icon dashicons dashicons-plus-alt2" aria-hidden="true"></span>
                            <strong><?php esc_html_e('Create First Tour', 'the-readscope-tour-and-accommodation-booking'); ?></strong>
                            <small><?php esc_html_e('Add your custom itinerary', 'the-readscope-tour-and-accommodation-booking'); ?></small>
                        </a>
                    </div>

                    <div style="margin-top: 32px; border-top: 1px solid #e2e8f0; padding-top: 24px;">
                        <a href="<?php echo esc_url(admin_url('admin.php?page=readscope')); ?>" class="wizard-btn wizard-btn-primary" style="padding: 12px 32px; font-size: var(--trv-admin-text-lg);">
                            <?php esc_html_e('Go to Readscope Booking Dashboard', 'the-readscope-tour-and-accommodation-booking'); ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <?php
    }

    /**
     * AJAX handler: Save step 1 settings.
     */
    public static function handleSaveStep1(): void
    {
        check_ajax_referer('readscope_wizard_nonce', 'nonce');

        if (!current_user_can('manage_readscope_settings')) {
            wp_send_json_error(['message' => __('Unauthorized access.', 'the-readscope-tour-and-accommodation-booking')], 403);
        }

        $agencyName     = isset($_POST['agency_name']) ? sanitize_text_field(wp_unslash((string) $_POST['agency_name'])) : get_bloginfo('name');
        $notifyEmail    = isset($_POST['notify_email']) ? sanitize_email(wp_unslash((string) $_POST['notify_email'])) : get_option('admin_email');
        
        $rawCurrency    = isset($_POST['currency']) ? strtoupper(sanitize_text_field(wp_unslash((string) $_POST['currency']))) : 'USD';
        $currency       = preg_match('/^[A-Z]{3}$/', $rawCurrency) ? $rawCurrency : 'USD';

        $currencySymbol = isset($_POST['currency_symbol']) ? sanitize_text_field(wp_unslash((string) $_POST['currency_symbol'])) : '$';

        $allowedPositions = ['left', 'right', 'left_space', 'right_space'];
        $rawPosition      = isset($_POST['currency_position']) ? sanitize_text_field(wp_unslash((string) $_POST['currency_position'])) : 'left';
        $currencyPos      = in_array($rawPosition, $allowedPositions, true) ? $rawPosition : 'left';

        $currentSettings = get_option('readscope_settings', Config::getDefaults());
        $merged = array_merge($currentSettings, [
            'email_from_name'            => $agencyName,
            'email_notification_address' => $notifyEmail,
            'currency'                   => $currency,
            'currency_symbol'            => $currencySymbol,
            'currency_position'          => $currencyPos,
        ]);

        update_option('readscope_settings', $merged);
        wp_send_json_success(['message' => __('Settings saved successfully.', 'the-readscope-tour-and-accommodation-booking')]);
    }

    /**
     * AJAX handler: Create default core pages.
     */
    public static function handleCreatePages(): void
    {
        check_ajax_referer('readscope_wizard_nonce', 'nonce');

        if (!current_user_can('manage_readscope_settings')) {
            wp_send_json_error(['message' => __('Unauthorized access.', 'the-readscope-tour-and-accommodation-booking')], 403);
        }

        $rawPages = isset($_POST['pages']) ? sanitize_text_field(wp_unslash((string) $_POST['pages'])) : '[]';
        $requested = json_decode($rawPages, true);
        if (!is_array($requested)) {
            $requested = ['tours', 'hotels', 'search', 'track', 'wishlist', 'thankyou', 'my_bookings'];
        }

        $pageDefinitions = [
            'tours'    => [
                'title'   => __('Tours & Trips', 'the-readscope-tour-and-accommodation-booking'),
                'slug'    => 'tours',
                'content' => '<!-- wp:shortcode -->[readscope_tours columns="3" count="9"]<!-- /wp:shortcode -->',
            ],
            'hotels'   => [
                'title'   => __('Hotels & Accommodations', 'the-readscope-tour-and-accommodation-booking'),
                'slug'    => 'hotels',
                'content' => '<!-- wp:shortcode -->[readscope_hotels columns="3" count="9"]<!-- /wp:shortcode -->',
            ],
            'search'   => [
                'title'   => __('Search Trips & Stays', 'the-readscope-tour-and-accommodation-booking'),
                'slug'    => 'search-trips',
                'content' => '<!-- wp:shortcode -->[readscope_filter_search type="tour"]<!-- /wp:shortcode -->',
            ],
            'track'    => [
                'title'   => __('Track My Booking', 'the-readscope-tour-and-accommodation-booking'),
                'slug'    => 'track-booking',
                'content' => '<!-- wp:shortcode -->[readscope_booking_lookup]<!-- /wp:shortcode -->',
            ],
            'wishlist' => [
                'title'   => __('My Wishlist', 'the-readscope-tour-and-accommodation-booking'),
                'slug'    => 'wishlist',
                'content' => '<!-- wp:shortcode -->[readscope_wishlist]<!-- /wp:shortcode -->',
            ],
            'thankyou' => [
                'title'   => __('Booking Confirmation', 'the-readscope-tour-and-accommodation-booking'),
                'slug'    => 'booking-confirmation',
                'content' => '<!-- wp:shortcode -->[readscope_thank_you]<!-- /wp:shortcode -->',
            ],
            'my_bookings' => [
                'title'   => __('My Bookings', 'the-readscope-tour-and-accommodation-booking'),
                'slug'    => 'my-bookings',
                'content' => '<!-- wp:shortcode -->[readscope_my_bookings]<!-- /wp:shortcode -->',
            ],
        ];

        $pageSettingMap = [
            'track'       => 'lookup_page_id',
            'wishlist'    => 'wishlist_page_id',
            'tours'       => 'tours_page_id',
            'hotels'      => 'hotels_page_id',
            'thankyou'    => 'thankyou_page_id',
            'my_bookings' => 'my_bookings_page_id',
        ];

        $currentSettings = get_option('readscope_settings', Config::getDefaults());
        $created = [];

        foreach ($requested as $key) {
            if (!isset($pageDefinitions[$key])) {
                continue;
            }

            $def = $pageDefinitions[$key];
            $existing = get_page_by_path($def['slug']);
            // A page that only happens to share the address does not show our content: leave it alone and make
            // our own (WordPress gives it a free address).
            $shortcode = (string) strtok(substr($def['content'], (int) strpos($def['content'], '[') + 1), ' ]');
            if ($existing && ($existing->post_status !== 'publish' || !str_contains((string) $existing->post_content, '[' . $shortcode))) {
                $savedId  = (int) ($currentSettings[$pageSettingMap[$key] ?? ''] ?? 0);
                $saved    = $savedId > 0 ? get_post($savedId) : null;
                $existing = $saved && $saved->post_status === 'publish' ? $saved : null;
            }

            if (!$existing) {
                $pageId = wp_insert_post([
                    'post_title'   => $def['title'],
                    'post_name'    => $def['slug'],
                    'post_content' => $def['content'],
                    'post_status'  => 'publish',
                    'post_type'    => 'page',
                ]);
                if ($pageId > 0) {
                    $created[$key] = get_permalink($pageId);
                    if (isset($pageSettingMap[$key])) {
                        $currentSettings[$pageSettingMap[$key]] = (int) $pageId;
                    }
                }
            } else {
                $created[$key] = get_permalink($existing->ID);
                if (isset($pageSettingMap[$key])) {
                    $currentSettings[$pageSettingMap[$key]] = (int) $existing->ID;
                }
            }
        }

        if (in_array('thankyou', $requested, true)) {
            $currentSettings['redirect_after_booking'] = 'thankyou';
        }
        $currentSettings['travel_homepage'] = in_array('travel_homepage', $requested, true) ? 1 : 0;

        update_option('readscope_settings', $currentSettings);
        wp_send_json_success(['pages' => $created]);
    }

    /**
     * AJAX handler: Run demo data seeder.
     */
    public static function handleImportDemo(): void
    {
        check_ajax_referer('readscope_wizard_nonce', 'nonce');

        if (!current_user_can('manage_readscope_settings')) {
            wp_send_json_error(['message' => __('Unauthorized access.', 'the-readscope-tour-and-accommodation-booking')], 403);
        }

        $result = Seeder::run();

        if (empty($result['success'])) {
            wp_send_json_error([
                'message' => $result['message'] ?? __('Failed to import demo data. Please check logs.', 'the-readscope-tour-and-accommodation-booking'),
            ], 500);
        }

        wp_send_json_success($result);
    }
}
