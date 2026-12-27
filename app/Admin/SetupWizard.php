<?php

declare(strict_types=1);

namespace Readscope\Admin;

use Readscope\Admin\MetaBoxes\RoomMetaBox;
use Readscope\Config\Config;
use Readscope\Database\Seeder;
use Readscope\PostTypes\HotelPostType;
use Readscope\PostTypes\RoomPostType;
use Readscope\PostTypes\TourPostType;
use Readscope\Shortcodes\CurrencySwitcherShortcode;
use Readscope\Templates\Installer;
use Readscope\Templates\Library;
use Readscope\Templates\Preview;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class SetupWizard
 *
 * First-run setup in five short steps: what you sell, your business, the look and pages, payment, and the first
 * tour or room. Opens once by itself after a new installation (see SetupGuide).
 *
 * @package Readscope\Admin
 */
class SetupWizard
{
    /** Brand colours to pick from: button, button under the pointer, accent. */
    private const COLORS = [
        'teal'   => ['#0d9488', '#0f766e', '#f59e0b'],
        'ocean'  => ['#0369a1', '#075985', '#f97316'],
        'forest' => ['#15803d', '#166534', '#eab308'],
        'sunset' => ['#c2410c', '#9a3412', '#0891b2'],
        'berry'  => ['#be185d', '#9d174d', '#f59e0b'],
        'night'  => ['#1e293b', '#0f172a', '#d97706'],
        'earth'  => ['#7c5a2e', '#5f4421', '#b08d57'],
    ];

    /**
     * Enqueue the wizard stylesheet and script (wizard page only).
     *
     * @return void
     */
    public static function enqueueAssets(): void
    {
        wp_enqueue_media();
        \Readscope\Support\PortalAssets::enqueue(
            'setup-wizard',
            [
                'nonce'   => wp_create_nonce('readscope_wizard_nonce'),
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'i18n'    => [
                    'saving'          => __('Saving...', 'the-readscope-tour-and-accommodation-booking'),
                    'importing'       => __('Adding sample tours and photos. This can take a minute...', 'the-readscope-tour-and-accommodation-booking'),
                    'creating'        => __('Creating your pages...', 'the-readscope-tour-and-accommodation-booking'),
                    'failed'          => __('This step could not be saved. Please try again.', 'the-readscope-tour-and-accommodation-booking'),
                    'connectionError' => __('Connection problem. Please try again.', 'the-readscope-tour-and-accommodation-booking'),
                    'choosePhoto'     => __('Choose a photo', 'the-readscope-tour-and-accommodation-booking'),
                    'usePhoto'        => __('Use this photo', 'the-readscope-tour-and-accommodation-booking'),
                ],
            ]
        );
    }

    /**
     * Countries to pick from with their currency. Any other country picks the currency by hand.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    private static function countries(): array
    {
        return [
            'AU' => [__('Australia', 'the-readscope-tour-and-accommodation-booking'), 'AUD'],
            'AT' => [__('Austria', 'the-readscope-tour-and-accommodation-booking'), 'EUR'],
            'BD' => [__('Bangladesh', 'the-readscope-tour-and-accommodation-booking'), 'BDT'],
            'BE' => [__('Belgium', 'the-readscope-tour-and-accommodation-booking'), 'EUR'],
            'CA' => [__('Canada', 'the-readscope-tour-and-accommodation-booking'), 'CAD'],
            'FI' => [__('Finland', 'the-readscope-tour-and-accommodation-booking'), 'EUR'],
            'FR' => [__('France', 'the-readscope-tour-and-accommodation-booking'), 'EUR'],
            'DE' => [__('Germany', 'the-readscope-tour-and-accommodation-booking'), 'EUR'],
            'GR' => [__('Greece', 'the-readscope-tour-and-accommodation-booking'), 'EUR'],
            'IN' => [__('India', 'the-readscope-tour-and-accommodation-booking'), 'INR'],
            'IE' => [__('Ireland', 'the-readscope-tour-and-accommodation-booking'), 'EUR'],
            'IT' => [__('Italy', 'the-readscope-tour-and-accommodation-booking'), 'EUR'],
            'NL' => [__('Netherlands', 'the-readscope-tour-and-accommodation-booking'), 'EUR'],
            'PT' => [__('Portugal', 'the-readscope-tour-and-accommodation-booking'), 'EUR'],
            'ES' => [__('Spain', 'the-readscope-tour-and-accommodation-booking'), 'EUR'],
            'AE' => [__('United Arab Emirates', 'the-readscope-tour-and-accommodation-booking'), 'AED'],
            'GB' => [__('United Kingdom', 'the-readscope-tour-and-accommodation-booking'), 'GBP'],
            'US' => [__('United States', 'the-readscope-tour-and-accommodation-booking'), 'USD'],
        ];
    }

    /**
     * Country suggested by the timezone or language of the site, '' when neither tells.
     */
    private static function guessCountry(): string
    {
        $zones = ['Asia/Dhaka' => 'BD', 'Asia/Kolkata' => 'IN', 'Asia/Dubai' => 'AE', 'Europe/London' => 'GB'];
        $zone  = (string) get_option('timezone_string', '');
        if (isset($zones[$zone])) {
            return $zones[$zone];
        }

        $region = substr((string) get_locale(), 3, 2);
        // en_US is the default of every site, so it says nothing about the country.
        return $region !== 'US' && isset(self::countries()[$region]) ? $region : '';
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

        $currencies = CurrencySwitcherShortcode::getCurrencies();
        $countries  = self::countries();
        $country    = (string) Config::get('business_country', '');
        $currency   = (string) Config::get('currency', 'USD');
        $symbol     = (string) Config::get('currency_symbol', '$');
        $position   = (string) Config::get('currency_position', 'left');
        if ($country === '' && !SetupGuide::isStepDone('business')) {
            $country = self::guessCountry();
            $guess   = $countries[$country][1] ?? '';
            if ($currency === 'USD' && isset($currencies[$guess])) {
                $currency = $guess;
                $symbol   = $currencies[$guess]['symbol'];
                $position = $currencies[$guess]['position'];
            }
        }

        $sells       = (string) Config::get('business_type', 'both');
        $color       = strtolower((string) Config::get('primary_color', '#0d9488'));
        $isOwnColor  = !in_array($color, array_column(self::COLORS, 0), true);
        $hasDemo     = Seeder::hasExistingDemoData();
        $activeDesign = Installer::activeSlug();
        $bankEnabled = (bool) Config::get('bank_transfer_enabled', true);
        $cashEnabled = (bool) Config::get('cash_on_arrival_enabled', true);
        $dashboard   = admin_url('admin.php?page=readscope');

        $steps = [
            1 => __('What you sell', 'the-readscope-tour-and-accommodation-booking'),
            2 => __('Your business', 'the-readscope-tour-and-accommodation-booking'),
            3 => __('Look & pages', 'the-readscope-tour-and-accommodation-booking'),
            4 => __('Payment', 'the-readscope-tour-and-accommodation-booking'),
            5 => __('First listing', 'the-readscope-tour-and-accommodation-booking'),
        ];
        $types = [
            'tours'  => ['dashicons-palmtree', __('Tours', 'the-readscope-tour-and-accommodation-booking'), __('Day trips, packages and activities', 'the-readscope-tour-and-accommodation-booking')],
            'hotels' => ['dashicons-building', __('Hotels & rooms', 'the-readscope-tour-and-accommodation-booking'), __('Hotels, resorts, cottages and homestays', 'the-readscope-tour-and-accommodation-booking')],
            'both'   => ['dashicons-airplane', __('Both', 'the-readscope-tour-and-accommodation-booking'), __('Tours and places to stay', 'the-readscope-tour-and-accommodation-booking')],
        ];
        $colorNames = [
            'teal'   => __('Teal', 'the-readscope-tour-and-accommodation-booking'),
            'ocean'  => __('Ocean', 'the-readscope-tour-and-accommodation-booking'),
            'forest' => __('Forest', 'the-readscope-tour-and-accommodation-booking'),
            'sunset' => __('Sunset', 'the-readscope-tour-and-accommodation-booking'),
            'berry'  => __('Berry', 'the-readscope-tour-and-accommodation-booking'),
            'night'  => __('Night', 'the-readscope-tour-and-accommodation-booking'),
            'earth'  => __('Earth', 'the-readscope-tour-and-accommodation-booking'),
        ];
        $pages = [
            'tours'       => [__('Tours', 'the-readscope-tour-and-accommodation-booking'), 'tours'],
            'hotels'      => [__('Hotels', 'the-readscope-tour-and-accommodation-booking'), 'hotels'],
            'search'      => [__('Search with filters', 'the-readscope-tour-and-accommodation-booking'), 'both'],
            'track'       => [__('Track my booking', 'the-readscope-tour-and-accommodation-booking'), 'both'],
            'thankyou'    => [__('Booking confirmation', 'the-readscope-tour-and-accommodation-booking'), 'both'],
            'my_bookings' => [__('My bookings', 'the-readscope-tour-and-accommodation-booking'), 'both'],
            'wishlist'    => [__('Wishlist', 'the-readscope-tour-and-accommodation-booking'), 'both'],
        ];
        ?>
        <div class="readscope-wizard-body" data-sells="<?php echo esc_attr($sells); ?>">
            <div class="readscope-wizard-header">
                <span class="brand-icon dashicons dashicons-palmtree" aria-hidden="true"></span>
                <h1 class="brand-title"><?php esc_html_e('Set up your booking website', 'the-readscope-tour-and-accommodation-booking'); ?></h1>
                <p class="brand-tagline"><?php esc_html_e('Five short steps. You can change everything later in Settings.', 'the-readscope-tour-and-accommodation-booking'); ?></p>
            </div>

            <ol class="readscope-wizard-steps">
                <?php foreach ($steps as $number => $label) : ?>
                    <li class="wizard-step<?php echo $number === 1 ? ' active' : ''; ?>" data-step-nav="<?php echo esc_attr((string) $number); ?>">
                        <span class="step-num"><?php echo esc_html(number_format_i18n($number)); ?></span>
                        <span class="step-label"><?php echo esc_html($label); ?></span>
                    </li>
                <?php endforeach; ?>
            </ol>

            <!-- 1. What you sell -->
            <form class="wizard-content-card" data-step="1" data-action="readscope_wizard_save_step">
                <input type="hidden" name="step" value="type">
                <div class="card-intro">
                    <h2 tabindex="-1"><?php esc_html_e('What do you sell?', 'the-readscope-tour-and-accommodation-booking'); ?></h2>
                    <p><?php esc_html_e('Menus you do not need are hidden.', 'the-readscope-tour-and-accommodation-booking'); ?></p>
                </div>
                <div class="wizard-choices wizard-choices--3">
                    <?php foreach ($types as $value => [$icon, $label, $hint]) : ?>
                        <label class="wizard-choice">
                            <input type="radio" name="business_type" value="<?php echo esc_attr($value); ?>" <?php checked($sells, $value); ?>>
                            <span class="dashicons <?php echo esc_attr($icon); ?>" aria-hidden="true"></span>
                            <strong><?php echo esc_html($label); ?></strong>
                            <small><?php echo esc_html($hint); ?></small>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?php self::footer(1, __('Continue', 'the-readscope-tour-and-accommodation-booking'), '', $dashboard); ?>
            </form>

            <!-- 2. Your business -->
            <form class="wizard-content-card" data-step="2" data-action="readscope_wizard_save_step1" hidden>
                <div class="card-intro">
                    <h2 tabindex="-1"><?php esc_html_e('Your business', 'the-readscope-tour-and-accommodation-booking'); ?></h2>
                    <p><?php esc_html_e('Shown to travelers in booking emails.', 'the-readscope-tour-and-accommodation-booking'); ?></p>
                </div>
                <div class="wizard-form-group">
                    <label for="wz_agency_name"><?php esc_html_e('Business name', 'the-readscope-tour-and-accommodation-booking'); ?></label>
                    <input type="text" id="wz_agency_name" name="agency_name" class="wizard-input" value="<?php echo esc_attr((string) Config::get('email_from_name', get_bloginfo('name'))); ?>" autocomplete="organization" required>
                </div>
                <div class="wizard-form-row">
                    <div class="wizard-form-group">
                        <label for="wz_notify_email"><?php esc_html_e('Email for new bookings', 'the-readscope-tour-and-accommodation-booking'); ?></label>
                        <input type="email" id="wz_notify_email" name="notify_email" class="wizard-input" value="<?php echo esc_attr((string) Config::get('email_notification_address', get_option('admin_email'))); ?>" autocomplete="email" required>
                    </div>
                    <div class="wizard-form-group">
                        <label for="wz_phone"><?php esc_html_e('Phone (optional)', 'the-readscope-tour-and-accommodation-booking'); ?></label>
                        <input type="tel" id="wz_phone" name="phone" class="wizard-input" value="<?php echo esc_attr((string) Config::get('business_phone', '')); ?>" autocomplete="tel">
                    </div>
                </div>
                <div class="wizard-form-row">
                    <div class="wizard-form-group">
                        <label for="wz_country"><?php esc_html_e('Country', 'the-readscope-tour-and-accommodation-booking'); ?></label>
                        <select id="wz_country" name="country" class="wizard-select">
                            <option value=""><?php esc_html_e('Another country', 'the-readscope-tour-and-accommodation-booking'); ?></option>
                            <?php foreach ($countries as $code => [$name, $itsCurrency]) : ?>
                                <option value="<?php echo esc_attr($code); ?>" data-currency="<?php echo esc_attr($itsCurrency); ?>" <?php selected($country, $code); ?>><?php echo esc_html($name); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="wizard-form-group">
                        <label for="wz_currency_code"><?php esc_html_e('Currency', 'the-readscope-tour-and-accommodation-booking'); ?></label>
                        <select id="wz_currency_code" name="currency" class="wizard-select">
                            <?php if (!isset($currencies[$currency])) : ?>
                                <option value="<?php echo esc_attr($currency); ?>" data-symbol="<?php echo esc_attr($symbol); ?>" data-position="<?php echo esc_attr($position); ?>" selected><?php echo esc_html($currency); ?></option>
                            <?php endif; ?>
                            <?php foreach ($currencies as $code => $info) : ?>
                                <option value="<?php echo esc_attr($code); ?>" data-symbol="<?php echo esc_attr($info['symbol']); ?>" data-position="<?php echo esc_attr($info['position']); ?>" <?php selected($currency, $code); ?>><?php echo esc_html($info['name'] . ' (' . trim($info['symbol']) . ')'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <details class="wizard-details">
                    <summary><?php esc_html_e('Prices look like', 'the-readscope-tour-and-accommodation-booking'); ?> <strong id="wz_price_example"></strong> <span class="wizard-details-link"><?php esc_html_e('Change', 'the-readscope-tour-and-accommodation-booking'); ?></span></summary>
                    <div class="wizard-form-row">
                        <div class="wizard-form-group">
                            <label for="wz_currency_symbol"><?php esc_html_e('Currency symbol', 'the-readscope-tour-and-accommodation-booking'); ?></label>
                            <input type="text" id="wz_currency_symbol" name="currency_symbol" class="wizard-input" value="<?php echo esc_attr($symbol); ?>">
                        </div>
                        <div class="wizard-form-group">
                            <label for="wz_currency_pos"><?php esc_html_e('Symbol position', 'the-readscope-tour-and-accommodation-booking'); ?></label>
                            <select id="wz_currency_pos" name="currency_position" class="wizard-select">
                                <option value="left" <?php selected($position, 'left'); ?>><?php esc_html_e('Before the amount', 'the-readscope-tour-and-accommodation-booking'); ?></option>
                                <option value="right" <?php selected($position, 'right'); ?>><?php esc_html_e('After the amount', 'the-readscope-tour-and-accommodation-booking'); ?></option>
                                <option value="left_space" <?php selected($position, 'left_space'); ?>><?php esc_html_e('Before the amount, with a space', 'the-readscope-tour-and-accommodation-booking'); ?></option>
                                <option value="right_space" <?php selected($position, 'right_space'); ?>><?php esc_html_e('After the amount, with a space', 'the-readscope-tour-and-accommodation-booking'); ?></option>
                            </select>
                        </div>
                    </div>
                </details>
                <?php self::footer(2, __('Continue', 'the-readscope-tour-and-accommodation-booking')); ?>
            </form>

            <!-- 3. Look & pages -->
            <form class="wizard-content-card" data-step="3" data-action="readscope_wizard_create_pages" hidden>
                <div class="card-intro">
                    <h2 tabindex="-1"><?php esc_html_e('Look & pages', 'the-readscope-tour-and-accommodation-booking'); ?></h2>
                    <p><?php esc_html_e('Start with a ready-made website or keep your own, and pick a colour for buttons and links.', 'the-readscope-tour-and-accommodation-booking'); ?></p>
                </div>
                <fieldset class="wizard-designs">
                    <legend><?php esc_html_e('Start with a complete website', 'the-readscope-tour-and-accommodation-booking'); ?></legend>
                    <?php foreach (Library::all() as $slug => $design) : ?>
                        <div class="wizard-design">
                            <label for="wz_design_<?php echo esc_attr($slug); ?>"><?php TemplatesPage::frame($slug); ?></label>
                            <label><input type="radio" id="wz_design_<?php echo esc_attr($slug); ?>" name="design" value="<?php echo esc_attr($slug); ?>" data-color="<?php echo esc_attr((string) array_search($design->colors()[0], array_map('current', self::COLORS), true)); ?>" <?php checked($activeDesign, $slug); ?>> <?php echo esc_html($design->name()); ?></label>
                            <a href="<?php echo esc_url(Preview::url($slug)); ?>" target="_blank" rel="noopener"><?php esc_html_e('Preview', 'the-readscope-tour-and-accommodation-booking'); ?><span class="screen-reader-text"> <?php echo esc_html($design->name()); ?></span></a>
                        </div>
                    <?php endforeach; ?>
                    <div class="wizard-design wizard-design--none">
                        <label><input type="radio" name="design" value="" <?php checked($activeDesign, ''); ?>> <?php esc_html_e('Keep my own homepage and only add the booking pages', 'the-readscope-tour-and-accommodation-booking'); ?></label>
                    </div>
                </fieldset>
                <fieldset class="wizard-colors">
                    <legend class="screen-reader-text"><?php esc_html_e('Colour', 'the-readscope-tour-and-accommodation-booking'); ?></legend>
                    <?php if ($isOwnColor) : ?>
                        <label class="wizard-color"><input type="radio" name="color" value="" checked><span style="background: <?php echo esc_attr($color); ?>"></span><?php esc_html_e('Current', 'the-readscope-tour-and-accommodation-booking'); ?></label>
                    <?php endif; ?>
                    <?php foreach (self::COLORS as $key => $set) : ?>
                        <label class="wizard-color"><input type="radio" name="color" value="<?php echo esc_attr($key); ?>" <?php checked($color, $set[0]); ?>><span style="background: linear-gradient(135deg, <?php echo esc_attr($set[0]); ?> 65%, <?php echo esc_attr($set[2]); ?> 65%)"></span><?php echo esc_html($colorNames[$key]); ?></label>
                    <?php endforeach; ?>
                </fieldset>

                <div class="wizard-checklist">
                    <?php if ($hasDemo) : ?>
                        <p class="wizard-hint"><?php esc_html_e('Sample content is already on this site.', 'the-readscope-tour-and-accommodation-booking'); ?></p>
                    <?php else : ?>
                        <label class="wizard-check-item">
                            <input type="checkbox" name="demo" value="1">
                            <span class="check-text">
                                <strong><?php esc_html_e('Add sample content', 'the-readscope-tour-and-accommodation-booking'); ?></strong>
                                <span><?php esc_html_e('Ready-made listings with descriptions, prices and day plans, so you can see how your site will look. Delete them whenever you like.', 'the-readscope-tour-and-accommodation-booking'); ?></span>
                            </span>
                        </label>
                    <?php endif; ?>
                    <label class="wizard-check-item" data-without-design>
                        <input type="checkbox" name="pages[]" value="travel_homepage" <?php checked((bool) Config::get('travel_homepage', 0)); ?>>
                        <span class="check-text">
                            <strong><?php esc_html_e('Turn my homepage into a travel homepage', 'the-readscope-tour-and-accommodation-booking'); ?></strong>
                            <span><?php esc_html_e('Shows the search bar, destinations, tours and hotels instead of the latest posts. Leave it off if your theme already has a homepage you like.', 'the-readscope-tour-and-accommodation-booking'); ?></span>
                        </span>
                    </label>
                </div>

                <details class="wizard-details">
                    <summary><?php esc_html_e('The pages your website needs are created for you.', 'the-readscope-tour-and-accommodation-booking'); ?> <span class="wizard-details-link"><?php esc_html_e('Choose pages', 'the-readscope-tour-and-accommodation-booking'); ?></span></summary>
                    <div class="wizard-pages">
                        <?php foreach ($pages as $key => [$label, $for]) : ?>
                            <label data-for="<?php echo esc_attr($for); ?>"><input type="checkbox" name="pages[]" value="<?php echo esc_attr($key); ?>" checked> <?php echo esc_html($label); ?></label>
                        <?php endforeach; ?>
                    </div>
                </details>
                <?php self::footer(3, __('Create my pages', 'the-readscope-tour-and-accommodation-booking')); ?>
            </form>

            <!-- 4. Payment -->
            <form class="wizard-content-card" data-step="4" data-action="readscope_wizard_save_step" hidden>
                <input type="hidden" name="step" value="payment">
                <div class="card-intro">
                    <h2 tabindex="-1"><?php esc_html_e('How will travelers pay?', 'the-readscope-tour-and-accommodation-booking'); ?></h2>
                    <p><?php esc_html_e('Travelers see this after they book.', 'the-readscope-tour-and-accommodation-booking'); ?></p>
                </div>
                <div class="wizard-checklist">
                    <div class="wizard-check-item">
                        <input type="checkbox" id="wz_cash" name="cash" value="1" <?php checked($cashEnabled); ?>>
                        <label class="check-text" for="wz_cash">
                            <strong><?php esc_html_e('Cash when they arrive', 'the-readscope-tour-and-accommodation-booking'); ?></strong>
                            <span><?php esc_html_e('Nothing to set up.', 'the-readscope-tour-and-accommodation-booking'); ?></span>
                        </label>
                    </div>
                    <div class="wizard-check-item">
                        <input type="checkbox" id="wz_bank" name="bank" value="1" <?php checked($bankEnabled); ?>>
                        <div class="check-text">
                            <label for="wz_bank">
                                <strong><?php esc_html_e('Bank transfer or mobile wallet', 'the-readscope-tour-and-accommodation-booking'); ?></strong>
                                <span><?php esc_html_e('Travelers pay to your account and send you the transaction number.', 'the-readscope-tour-and-accommodation-booking'); ?></span>
                            </label>
                            <div class="wizard-bank" id="wz_bank_fields">
                                <div class="wizard-form-row">
                                    <div class="wizard-form-group">
                                        <label for="wz_bank_name"><?php esc_html_e('Bank or wallet name', 'the-readscope-tour-and-accommodation-booking'); ?></label>
                                        <input type="text" id="wz_bank_name" name="bank_name" class="wizard-input" value="<?php echo esc_attr((string) Config::get('bank_name', '')); ?>" autocomplete="off">
                                    </div>
                                    <div class="wizard-form-group">
                                        <label for="wz_bank_holder"><?php esc_html_e('Account holder', 'the-readscope-tour-and-accommodation-booking'); ?></label>
                                        <input type="text" id="wz_bank_holder" name="bank_account_name" class="wizard-input" value="<?php echo esc_attr((string) Config::get('bank_account_name', '')); ?>" autocomplete="off">
                                    </div>
                                </div>
                                <div class="wizard-form-group">
                                    <label for="wz_bank_number"><?php esc_html_e('Account number', 'the-readscope-tour-and-accommodation-booking'); ?></label>
                                    <input type="text" id="wz_bank_number" name="bank_account_number" class="wizard-input" value="<?php echo esc_attr((string) Config::get('bank_account_number', '')); ?>" autocomplete="off">
                                    <small class="wizard-hint"><?php esc_html_e('You can fill this in later under Settings. Branch, IBAN and SWIFT are there too.', 'the-readscope-tour-and-accommodation-booking'); ?></small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <p class="wizard-hint"><?php esc_html_e('Card and online payment can be added later.', 'the-readscope-tour-and-accommodation-booking'); ?></p>
                <?php self::footer(4, __('Continue', 'the-readscope-tour-and-accommodation-booking')); ?>
            </form>

            <!-- 5. First listing -->
            <form class="wizard-content-card" data-step="5" data-action="readscope_wizard_create_first" hidden>
                <div class="card-intro">
                    <h2 tabindex="-1"><?php esc_html_e('Add your first listing', 'the-readscope-tour-and-accommodation-booking'); ?></h2>
                    <p><?php esc_html_e('Only the basics. Add the description, day plan and more photos afterwards.', 'the-readscope-tour-and-accommodation-booking'); ?></p>
                </div>
                <div class="wizard-choices wizard-choices--2" data-kind-choice>
                    <label class="wizard-choice wizard-choice--small"><input type="radio" name="kind" value="tour" checked><strong><?php esc_html_e('A tour', 'the-readscope-tour-and-accommodation-booking'); ?></strong></label>
                    <label class="wizard-choice wizard-choice--small"><input type="radio" name="kind" value="room"><strong><?php esc_html_e('A hotel room', 'the-readscope-tour-and-accommodation-booking'); ?></strong></label>
                </div>
                <div class="wizard-first">
                    <div>
                        <input type="hidden" name="photo" value="">
                        <button type="button" class="wizard-photo" id="wz_photo"><span class="dashicons dashicons-camera" aria-hidden="true"></span><span><?php esc_html_e('Choose a photo', 'the-readscope-tour-and-accommodation-booking'); ?></span></button>
                    </div>
                    <div>
                        <div class="wizard-form-group" data-kind="tour">
                            <label for="wz_tour_name"><?php esc_html_e('Tour name', 'the-readscope-tour-and-accommodation-booking'); ?></label>
                            <input type="text" id="wz_tour_name" name="tour_name" class="wizard-input" required>
                        </div>
                        <div class="wizard-form-group" data-kind="room">
                            <label for="wz_hotel_name"><?php esc_html_e('Hotel name', 'the-readscope-tour-and-accommodation-booking'); ?></label>
                            <input type="text" id="wz_hotel_name" name="hotel_name" class="wizard-input" required>
                        </div>
                        <div class="wizard-form-group" data-kind="room">
                            <label for="wz_room_name"><?php esc_html_e('Room name', 'the-readscope-tour-and-accommodation-booking'); ?></label>
                            <input type="text" id="wz_room_name" name="room_name" class="wizard-input" placeholder="<?php esc_attr_e('Deluxe double room', 'the-readscope-tour-and-accommodation-booking'); ?>" required>
                        </div>
                        <div class="wizard-form-row">
                            <div class="wizard-form-group">
                                <label for="wz_price"><span data-kind="tour"><?php esc_html_e('Price per person', 'the-readscope-tour-and-accommodation-booking'); ?></span><span data-kind="room"><?php esc_html_e('Price per night', 'the-readscope-tour-and-accommodation-booking'); ?></span> (<span data-currency-symbol><?php echo esc_html(trim($symbol)); ?></span>)</label>
                                <input type="number" id="wz_price" name="price" class="wizard-input" min="0.01" step="0.01" inputmode="decimal" required>
                            </div>
                            <div class="wizard-form-group" data-kind="tour">
                                <label for="wz_days"><?php esc_html_e('Days', 'the-readscope-tour-and-accommodation-booking'); ?></label>
                                <input type="number" id="wz_days" name="days" class="wizard-input" min="1" max="365" value="1" required>
                            </div>
                            <div class="wizard-form-group" data-kind="room">
                                <label for="wz_guests"><?php esc_html_e('Guests per room', 'the-readscope-tour-and-accommodation-booking'); ?></label>
                                <input type="number" id="wz_guests" name="guests" class="wizard-input" min="1" max="50" value="2" required>
                            </div>
                        </div>
                    </div>
                </div>
                <?php self::footer(5, __('Publish', 'the-readscope-tour-and-accommodation-booking'), __('Skip for now', 'the-readscope-tour-and-accommodation-booking')); ?>
            </form>

            <!-- Done -->
            <div class="wizard-content-card wizard-done" data-step="6" hidden>
                <span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
                <h2 tabindex="-1"><?php esc_html_e('Your booking website is ready', 'the-readscope-tour-and-accommodation-booking'); ?></h2>
                <p><?php esc_html_e('Make a test booking to see what travelers see. You can delete it afterwards.', 'the-readscope-tour-and-accommodation-booking'); ?></p>
                <div class="wizard-done-actions">
                    <a class="wizard-btn wizard-btn-primary" data-done-link href="<?php echo esc_url(SetupGuide::testBookingUrl() ?: home_url('/')); ?>" target="_blank" rel="noopener"><?php esc_html_e('Make a test booking', 'the-readscope-tour-and-accommodation-booking'); ?></a>
                    <a class="wizard-btn wizard-btn-secondary" data-site-link href="<?php echo esc_url(home_url('/')); ?>" target="_blank" rel="noopener" hidden><?php esc_html_e('See the website', 'the-readscope-tour-and-accommodation-booking'); ?></a>
                    <a class="wizard-btn wizard-btn-secondary" data-edit-link href="#" hidden><?php esc_html_e('Add details to my listing', 'the-readscope-tour-and-accommodation-booking'); ?></a>
                    <a class="wizard-btn wizard-btn-secondary" href="<?php echo esc_url($dashboard); ?>"><?php esc_html_e('Go to the dashboard', 'the-readscope-tour-and-accommodation-booking'); ?></a>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Buttons below a step.
     *
     * @param string $skip    Text of the button that moves on without saving, '' for none.
     * @param string $leaveTo Where the link out of the wizard leads (first step), '' for none.
     */
    private static function footer(int $step, string $next, string $skip = '', string $leaveTo = ''): void
    {
        ?>
        <p class="wizard-error" role="alert" hidden></p>
        <div class="wizard-footer">
            <?php if ($leaveTo !== '') : ?>
                <a href="<?php echo esc_url($leaveTo); ?>" class="wizard-skip-link"><?php esc_html_e('Set up later', 'the-readscope-tour-and-accommodation-booking'); ?></a>
            <?php else : ?>
                <button type="button" class="wizard-btn wizard-btn-secondary" data-go="<?php echo esc_attr((string) ($step - 1)); ?>"><?php esc_html_e('Back', 'the-readscope-tour-and-accommodation-booking'); ?></button>
            <?php endif; ?>
            <span class="wizard-footer-end">
                <?php if ($skip !== '') : ?>
                    <button type="button" class="wizard-skip-link" data-go="<?php echo esc_attr((string) ($step + 1)); ?>"><?php echo esc_html($skip); ?></button>
                <?php endif; ?>
                <button type="submit" class="wizard-btn wizard-btn-primary"><?php echo esc_html($next); ?></button>
            </span>
        </div>
        <?php
    }

    /**
     * AJAX handler: save what the business sells, or how travelers pay.
     */
    public static function handleSaveStep(): void
    {
        check_ajax_referer('readscope_wizard_nonce', 'nonce');

        if (!current_user_can('manage_readscope_settings')) {
            wp_send_json_error(['message' => __('Unauthorized access.', 'the-readscope-tour-and-accommodation-booking')], 403);
        }

        $step = isset($_POST['step']) ? sanitize_key(wp_unslash((string) $_POST['step'])) : '';
        if ($step === 'type') {
            $type = isset($_POST['business_type']) ? sanitize_key(wp_unslash((string) $_POST['business_type'])) : '';
            SetupGuide::saveStep('type', ['business_type' => in_array($type, ['tours', 'hotels'], true) ? $type : 'both']);
        } elseif ($step === 'payment') {
            $settings = [
                'cash_on_arrival_enabled' => isset($_POST['cash']) ? 1 : 0,
                'bank_transfer_enabled'   => isset($_POST['bank']) ? 1 : 0,
            ];
            foreach (['bank_name', 'bank_account_name', 'bank_account_number'] as $field) {
                if (isset($_POST['bank'], $_POST[$field])) {
                    $settings[$field] = sanitize_text_field(wp_unslash((string) $_POST[$field]));
                }
            }
            SetupGuide::saveStep('payment', $settings);
        } else {
            wp_send_json_error(['message' => __('Unknown step.', 'the-readscope-tour-and-accommodation-booking')], 400);
        }

        wp_send_json_success();
    }

    /**
     * AJAX handler: save the business details.
     */
    public static function handleSaveStep1(): void
    {
        check_ajax_referer('readscope_wizard_nonce', 'nonce');

        if (!current_user_can('manage_readscope_settings')) {
            wp_send_json_error(['message' => __('Unauthorized access.', 'the-readscope-tour-and-accommodation-booking')], 403);
        }

        $agencyName  = isset($_POST['agency_name']) ? sanitize_text_field(wp_unslash((string) $_POST['agency_name'])) : get_bloginfo('name');
        $notifyEmail = isset($_POST['notify_email']) ? sanitize_email(wp_unslash((string) $_POST['notify_email'])) : get_option('admin_email');
        if ($agencyName === '' || !is_email($notifyEmail)) {
            wp_send_json_error(['message' => __('Please enter your business name and a valid email address.', 'the-readscope-tour-and-accommodation-booking')], 400);
        }

        $rawCurrency    = isset($_POST['currency']) ? strtoupper(sanitize_text_field(wp_unslash((string) $_POST['currency']))) : 'USD';
        $currency       = preg_match('/^[A-Z]{3}$/', $rawCurrency) ? $rawCurrency : 'USD';
        $currencySymbol = isset($_POST['currency_symbol']) ? sanitize_text_field(wp_unslash((string) $_POST['currency_symbol'])) : '$';
        $rawPosition    = isset($_POST['currency_position']) ? sanitize_text_field(wp_unslash((string) $_POST['currency_position'])) : 'left';
        $country        = isset($_POST['country']) ? sanitize_text_field(wp_unslash((string) $_POST['country'])) : '';

        SetupGuide::saveStep('business', [
            'email_from_name'            => $agencyName,
            'email_notification_address' => $notifyEmail,
            'business_phone'             => isset($_POST['phone']) ? sanitize_text_field(wp_unslash((string) $_POST['phone'])) : '',
            'business_country'           => isset(self::countries()[$country]) ? $country : '',
            'currency'                   => $currency,
            'currency_symbol'            => $currencySymbol !== '' ? $currencySymbol : $currency,
            'currency_position'          => in_array($rawPosition, ['left', 'right', 'left_space', 'right_space'], true) ? $rawPosition : 'left',
        ]);

        wp_send_json_success(['message' => __('Settings saved successfully.', 'the-readscope-tour-and-accommodation-booking')]);
    }

    /**
     * AJAX handler: publish the first tour, or the first hotel with one room.
     */
    public static function handleCreateFirst(): void
    {
        check_ajax_referer('readscope_wizard_nonce', 'nonce');

        if (!current_user_can('manage_readscope_settings') || !current_user_can('publish_posts')) {
            wp_send_json_error(['message' => __('Unauthorized access.', 'the-readscope-tour-and-accommodation-booking')], 403);
        }

        $text = static function (string $field): string {
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified at the top of handleCreateFirst().
            return isset($_POST[$field]) ? sanitize_text_field(wp_unslash((string) $_POST[$field])) : '';
        };
        $isRoom = $text('kind') === 'room';
        $name   = $isRoom ? $text('hotel_name') : $text('tour_name');
        $room   = $isRoom ? $text('room_name') : '';
        $price  = round((float) $text('price'), 2);

        if ($name === '' || ($isRoom && $room === '') || $price <= 0) {
            wp_send_json_error(['message' => __('Please enter a name and a price above zero.', 'the-readscope-tour-and-accommodation-booking')], 400);
        } else {
            self::publishFirst($name, $room, $price, absint($text('photo')), absint($text($isRoom ? 'guests' : 'days')));
        }
    }

    /**
     * Publish the first listing and answer the request.
     *
     * @param string $room  Room name; '' publishes a tour, otherwise $name is the hotel.
     * @param int    $count Guests of the room, or days of the tour.
     */
    private static function publishFirst(string $name, string $room, float $price, int $photo, int $count): void
    {
        $isRoom = $room !== '';
        $itemId = self::publish($isRoom ? HotelPostType::POST_TYPE : TourPostType::POST_TYPE, $name, $photo);
        $roomId = $itemId > 0 && $isRoom ? self::publish(RoomPostType::POST_TYPE, $room, $photo) : 0;
        if ($itemId === 0 || ($isRoom && $roomId === 0)) {
            if ($itemId > 0) {
                wp_delete_post($itemId, true);
            }
            wp_send_json_error(['message' => __('Your listing could not be published. Please try again.', 'the-readscope-tour-and-accommodation-booking')], 500);
        }

        if ($isRoom) {
            $guests = min(50, max(1, $count));
            $meta   = [
                '_readscope_parent_hotel_id' => $itemId,
                '_readscope_nightly_price'   => number_format($price, 2, '.', ''),
                '_readscope_max_adults'      => $guests,
                '_readscope_max_children'    => 0,
                '_readscope_max_guests'      => $guests,
                '_readscope_room_quantity'   => 1,
            ];
            foreach ($meta as $key => $value) {
                update_post_meta($roomId, $key, $value);
            }
            RoomMetaBox::updateHotelMinPrice($itemId);
        } else {
            $days = min(365, max(1, $count));
            $meta = [
                '_readscope_tour_type'     => $days > 1 ? 'multi_day' : 'single_day',
                '_readscope_base_price'    => number_format($price, 2, '.', ''),
                '_readscope_duration'      => $days > 1
                    /* translators: 1: number of days, 2: number of nights */
                    ? sprintf(__('%1$d Days / %2$d Nights', 'the-readscope-tour-and-accommodation-booking'), $days, $days - 1)
                    : __('1 Day', 'the-readscope-tour-and-accommodation-booking'),
                '_readscope_duration_days' => $days,
                '_readscope_min_guests'    => 1,
                '_readscope_max_guests'    => 20,
            ];
            foreach ($meta as $key => $value) {
                update_post_meta($itemId, $key, $value);
            }
        }

        wp_send_json_success([
            'viewUrl' => get_permalink($itemId),
            'editUrl' => admin_url('post.php?action=edit&post=' . $itemId),
        ]);
    }

    /**
     * @return int Post ID, 0 on failure.
     */
    private static function publish(string $postType, string $title, int $photoId): int
    {
        $id = (int) wp_insert_post(wp_slash(['post_title' => $title, 'post_type' => $postType, 'post_status' => 'publish']));
        if ($id > 0 && $photoId > 0 && wp_attachment_is_image($photoId)) {
            set_post_thumbnail($id, $photoId);
        }

        return $id;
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

        $color = isset($_POST['color']) ? sanitize_key(wp_unslash((string) $_POST['color'])) : '';
        if (isset(self::COLORS[$color])) {
            [$currentSettings['primary_color'], $currentSettings['primary_hover'], $currentSettings['accent_color']] = self::COLORS[$color];
        }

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
