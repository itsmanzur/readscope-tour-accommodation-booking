<?php

declare(strict_types=1);

namespace Readscope\Providers;

use Readscope\Common\Abstracts\ServiceProvider;
use Readscope\PostTypes\HotelPostType;
use Readscope\PostTypes\TourPostType;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class TemplateServiceProvider
 *
 * Handles template overrides for single Tour & Hotel posts, and enqueues frontend styles & scripts.
 *
 * @package Readscope\Providers
 */
class TemplateServiceProvider extends ServiceProvider
{
    /** Largest wishlist stored for one account. */
    public const WISHLIST_MAX = 200;

    /**
     * How many footer template parts or patterns are currently rendering.
     */
    private int $footerScope = 0;

    public function register(): void
    {
        // Bindings
    }

    public function boot(): void
    {
        // Initialize SEO Service (Schema.org JSON-LD and OpenGraph)
        new \Readscope\Services\SeoService();

        // Public search filters (date, guests, destination) are WordPress query vars read from the parsed request.
        \Readscope\Support\PublicSearch::register();

        \Readscope\Templates\Preview::register();
        \Readscope\Templates\PageView::register();

        // Template loader hooks
        $this->addFilter('template_include', [$this, 'loadPostTemplates']);
        $this->addFilter('get_the_archive_title', [$this, 'cleanArchiveTitle'], 10, 3);
        $this->addFilter('document_title_parts', [$this, 'cleanArchiveDocumentTitle']);

        // Frontend assets and Readscope Booking's own listing pages
        // After the theme (10): the general button and field styles of many themes would win over ours otherwise.
        $this->addAction('wp_enqueue_scripts', [$this, 'enqueueFrontendAssets'], 15);
        add_action('readscope/assets/enqueue', [\Readscope\Support\FrontendAssets::class, 'need']);
        \Readscope\Support\PortalAssets::boot();
        \Readscope\Support\Typography::registerThemeFontScript();
        add_filter('wp_preload_resources', [\Readscope\Support\Typography::class, 'preloadResources']);
        $this->addAction('pre_get_posts', [$this, 'filterTourSearch']);
        $this->addFilter('render_block', [$this, 'prependSearchSummary'], 10, 2);
        $this->addFilter('render_block', [$this, 'appendDestinationChips'], 10, 2);
        $this->addAction('readscope/place_search', [$this, 'printListingSearch']);
        $this->addAction('readscope/related_place', [$this, 'printRelatedPlace']);
        $this->addAction('readscope/listing', [$this, 'printListing']);
        $this->addAction('loop_start', [$this, 'renderTourSearchSummary']);
        // Kadence starts the loop inside a <ul>, where only list items may stand: print above that list instead.
        $this->addAction('kadence_before_main_content', [$this, 'renderTourSearchSummary']);

        // The site's homepage, footer and menus belong to the owner: change them only when they opt in.
        $travelHomepage = (bool) apply_filters('readscope/travel_homepage', (bool) \Readscope\Config\Config::get('travel_homepage', false));
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Preview::start() checks who asks.
        if ($travelHomepage || \Readscope\Templates\Installer::activeSlug() !== '' || isset($_GET['readscope_template'])) {
            $this->addFilter('block_core_navigation_render_fallback', [$this, 'guestNavigationFallback']);
            $this->addFilter('block_core_navigation_render_inner_blocks', [$this, 'guestFooterNavigation']);
            $this->addFilter('pre_render_block', [$this, 'watchFooterScope'], 20, 2);
            $this->addFilter('render_block', [$this, 'replaceThemeFooterCredit'], 12, 2);
            $this->addFilter('render_block', [$this, 'fillFooterTagline'], 13, 2);
        }
        if ($travelHomepage) {
            $this->addFilter('render_block', [$this, 'prependHomeSearch'], 9, 2);
            $this->addFilter('render_block', [$this, 'hideHomeBlog'], 11, 2);
            $this->addAction('pre_get_posts', [$this, 'hideClassicHomePosts']);
            $this->addFilter('the_content', [$this, 'prependHomeSearchToContent']);
            $this->addAction('loop_start', [$this, 'renderHomeSearch']);
        }

        // Live Filter AJAX
        $this->addAction('wp_ajax_readscope_filter_items', [$this, 'handleFilterItems']);
        $this->addAction('wp_ajax_nopriv_readscope_filter_items', [$this, 'handleFilterItems']);

        // Wishlist AJAX
        $this->addAction('wp_ajax_readscope_get_wishlist_items', [$this, 'handleGetWishlistItems']);
        $this->addAction('wp_ajax_nopriv_readscope_get_wishlist_items', [$this, 'handleGetWishlistItems']);
        $this->addAction('wp_ajax_readscope_refresh_tokens', [$this, 'handleRefreshTokens']);
        $this->addAction('wp_ajax_nopriv_readscope_refresh_tokens', [$this, 'handleRefreshTokens']);
        $this->addAction('wp_ajax_readscope_sync_wishlist', [$this, 'handleSyncWishlist']);
        $this->addAction('wp_ajax_nopriv_readscope_sync_wishlist', [$this, 'handleSyncWishlist']);
    }

    /**
     * Replace "Archives: Tours & Packages" with a short public heading.
     *
     * @param string $title
     * @param string $originalTitle
     * @param string $prefix
     */
    public function cleanArchiveTitle(string $title, string $originalTitle = '', string $prefix = ''): string
    {
        $name = $this->archivePublicName();

        return $name === null ? $title : esc_html($name);
    }

    /**
     * Keep the browser tab title in step with the archive heading.
     *
     * @param array<string, string> $parts
     * @return array<string, string>
     */
    public function cleanArchiveDocumentTitle(array $parts): array
    {
        $name = $this->archivePublicName();
        if ($name !== null) {
            $parts['title'] = $name;
        }

        return $parts;
    }

    /**
     * Short public heading for tour, hotel, and destination archives.
     */
    private function archivePublicName(): ?string
    {
        if (is_admin()) {
            return null;
        }
        if (is_tax('readscope_destination')) {
            $name = single_term_title('', false);

            return is_string($name) && $name !== '' ? $name : null;
        }
        if (!is_post_type_archive(['readscope_tour', 'readscope_hotel'])) {
            return null;
        }
        if (function_exists('readscope_load_plugin_textdomain')) {
            readscope_load_plugin_textdomain();
        }
        if (is_post_type_archive('readscope_tour')) {
            return _x('Tours', 'public archive title', 'the-readscope-tour-and-accommodation-booking');
        }

        return _x('Hotels', 'public archive title', 'the-readscope-tour-and-accommodation-booking');
    }

    /**
     * Replace the automatic list of every page with the guest links.
     * A menu the owner has already built is left as they saved it.
     *
     * @param array<int, array<string, mixed>> $blocks
     * @return array<int, array<string, mixed>>
     */
    public function guestNavigationFallback(array $blocks): array
    {
        if (!$this->isAutomaticPageList($blocks)) {
            return $blocks;
        }

        return $this->guestNavigationLinks();
    }

    /**
     * @param array<int, array<string, mixed>> $blocks
     */
    private function isAutomaticPageList(array $blocks): bool
    {
        $named = array_values(array_filter($blocks, static function ($block): bool {
            return is_array($block) && ($block['blockName'] ?? '') !== '';
        }));
        if ($named === []) {
            return false;
        }
        foreach ($named as $block) {
            if (($block['blockName'] ?? '') !== 'core/page-list') {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function guestNavigationLinks(): array
    {
        if (function_exists('readscope_load_plugin_textdomain')) {
            readscope_load_plugin_textdomain();
        }

        $tours = get_post_type_archive_link('readscope_tour');
        $hotels = get_post_type_archive_link('readscope_hotel');
        $track = get_page_by_path('track-booking');
        $trackUrl = $track instanceof \WP_Post ? get_permalink($track) : home_url('/track-booking/');
        // The pages of the design in use, when there is one.
        $items = \Readscope\Templates\PageView::menuLinks() ?: [
            [_x('Tours', 'public archive title', 'the-readscope-tour-and-accommodation-booking'), is_string($tours) && $tours !== '' ? $tours : home_url('/tours/')],
            [_x('Hotels', 'public archive title', 'the-readscope-tour-and-accommodation-booking'), is_string($hotels) && $hotels !== '' ? $hotels : home_url('/hotels/')],
            [__('Track My Booking', 'the-readscope-tour-and-accommodation-booking'), is_string($trackUrl) && $trackUrl !== '' ? $trackUrl : home_url('/track-booking/')],
        ];

        $blocks = [];
        foreach ($items as [$label, $url]) {
            $blocks[] = [
                'blockName'    => 'core/navigation-link',
                'attrs'        => [
                    'label'          => $label,
                    'url'            => $url,
                    'kind'           => 'custom',
                    'isTopLevelLink' => true,
                ],
                'innerBlocks'  => [],
                'innerHTML'    => '',
                'innerContent' => [],
            ];
        }

        return $blocks;
    }

    /**
     * Swap the theme's placeholder footer links for guest links.
     * A footer menu with real addresses is left as saved.
     */
    public function guestFooterNavigation(\WP_Block_List $innerBlocks): \WP_Block_List
    {
        if (is_admin()) {
            return $innerBlocks;
        }

        $labels = [];
        foreach ($innerBlocks as $block) {
            if (!$block instanceof \WP_Block || $block->name !== 'core/navigation-link') {
                return $innerBlocks;
            }
            $url = (string) ($block->attributes['url'] ?? '');
            if ($url !== '' && $url !== '#') {
                return $innerBlocks;
            }
            $labels[] = (string) ($block->attributes['label'] ?? '');
        }
        if ($labels === [] || !$this->isThemePlaceholderMenu($labels)) {
            return $innerBlocks;
        }

        $story = $this->themePlaceholderLabels(['Blog', 'About', 'FAQs', 'Authors']);
        $featured = $this->themePlaceholderLabels(['Events', 'Shop', 'Patterns', 'Themes']);
        $column = 'all';
        if (array_intersect($labels, $story) !== [] && array_intersect($labels, $featured) === []) {
            $column = 'places';
        } elseif (array_intersect($labels, $featured) !== [] && array_intersect($labels, $story) === []) {
            $column = 'plan';
        }

        return new \WP_Block_List($this->footerNavigationLinks($column));
    }

    /**
     * @param array<int, string> $labels
     */
    private function isThemePlaceholderMenu(array $labels): bool
    {
        $allowed = $this->themePlaceholderLabels(['Blog', 'About', 'FAQs', 'Authors', 'Events', 'Shop', 'Patterns', 'Themes']);
        foreach ($labels as $label) {
            if (!in_array($label, $allowed, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<int, string> $sources
     * @return array<int, string>
     */
    private function themePlaceholderLabels(array $sources): array
    {
        $labels = [];
        foreach ($sources as $source) {
            $labels[] = $source;
            $labels[] = $this->themeText($source);
        }

        return array_values(array_unique($labels));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function footerNavigationLinks(string $column): array
    {
        $links = $this->guestNavigationLinks();
        $search = [
            'blockName'    => 'core/navigation-link',
            'attrs'        => [
                'label'          => __('Search trips', 'the-readscope-tour-and-accommodation-booking'),
                'url'            => home_url('/'),
                'kind'           => 'custom',
                'isTopLevelLink' => true,
            ],
            'innerBlocks'  => [],
            'innerHTML'    => '',
            'innerContent' => [],
        ];

        if (\Readscope\Templates\PageView::menuLinks() !== []) {
            $half = intdiv(count($links) + 1, 2);
            return ['places' => array_slice($links, 0, $half), 'plan' => array_slice($links, $half)][$column] ?? $links;
        }
        if ($column === 'places') {
            return array_slice($links, 0, 2);
        }
        if ($column === 'plan') {
            return [$links[2] ?? $search, $search];
        }

        return array_merge($links, [$search]);
    }

    /**
     * Remember when a footer template part or footer pattern starts rendering.
     *
     * @param mixed $preRender
     * @param mixed $block
     * @return mixed
     */
    public function watchFooterScope($preRender, $block)
    {
        if (is_admin() || $preRender !== null || !is_array($block)) {
            return $preRender;
        }
        if ($this->isFooterScopeBlock($block)) {
            $this->footerScope++;
        }

        return $preRender;
    }

    /**
     * Show a short intro under the site name when the footer tagline is empty.
     *
     * @param array<string, mixed> $block
     */
    public function fillFooterTagline(string $content, array $block): string
    {
        $blockName = (string) ($block['blockName'] ?? '');
        if (!is_admin() && $blockName === 'core/site-tagline' && $this->footerScope > 0 && trim(wp_strip_all_tags($content)) === '') {
            $content = $this->footerIntroMarkup();
        }
        if ($this->footerScope > 0 && $this->isFooterScopeBlock($block)) {
            $this->footerScope--;
        }

        return $content;
    }

    /**
     * @param array<string, mixed> $block
     */
    private function isFooterScopeBlock(array $block): bool
    {
        $name = (string) ($block['blockName'] ?? '');
        $slug = (string) ($block['attrs']['slug'] ?? '');
        if ($name === 'core/template-part' && $slug === 'footer') {
            return true;
        }

        return $name === 'core/pattern' && str_contains($slug, 'footer');
    }

    private function footerIntroMarkup(): string
    {
        if (function_exists('readscope_load_plugin_textdomain')) {
            readscope_load_plugin_textdomain();
        }

        return '<p class="wp-block-site-tagline has-small-font-size">'
            . esc_html(__('Book tours and hotels', 'the-readscope-tour-and-accommodation-booking'))
            . '</p>';
    }

    /**
     * Replace the theme demo credit in the footer with the site name.
     *
     * @param array<string, mixed> $block
     */
    public function replaceThemeFooterCredit(string $content, array $block): string
    {
        if (is_admin()) {
            return $content;
        }

        $blockName = (string) ($block['blockName'] ?? '');
        $inFooterPart = $blockName === 'core/template-part'
            && (string) ($block['attrs']['slug'] ?? '') === 'footer';
        if ($blockName !== 'core/paragraph' && !$inFooterPart) {
            return $content;
        }

        return $this->swapFooterCreditHtml($content);
    }

    /**
     * Swap theme credit paragraphs inside already rendered footer HTML.
     */
    private function swapFooterCreditHtml(string $content): string
    {
        $name = get_bloginfo('name');
        if (!is_string($name) || trim($name) === '') {
            return $content;
        }

        $year = function_exists('wp_date') ? wp_date('Y') : gmdate('Y');
        $banglaDigits = (function_exists('readscope_is_bengali') && readscope_is_bengali())
            || (bool) \Readscope\Config\Config::get('use_bangla_digits', false);
        if ($banglaDigits && function_exists('readscope_bn_number')) {
            $year = readscope_bn_number($year);
        }

        $credit = '<p class="has-small-font-size">© ' . esc_html($year)
            . ' <a href="' . esc_url(home_url('/')) . '">' . esc_html($name) . '</a></p>';
        $updated = $content;
        foreach ($this->themeCreditNames() as $themeName) {
            $pattern = '/<p\b[^>]*>\s*' . preg_quote($themeName, '/') . '\s*<\/p>/u';
            // Callback so a "$" or "\" in the site name is never read as a backreference.
            $next = preg_replace_callback($pattern, static fn (): string => $credit, $updated, 1, $count);
            if (is_string($next) && $count > 0) {
                $updated = $next;
                break;
            }
        }

        $withoutWordPress = preg_replace_callback(
            '/<p\b[^>]*>.*?<\/p>/su',
            function (array $match): string {
                $text = trim(wp_strip_all_tags($match[0]));
                $text = preg_replace('/\s+/u', ' ', $text);
                if (!is_string($text) || !in_array($text, $this->themeWordPressCredits(), true)) {
                    return $match[0];
                }
                if (!str_contains($match[0], 'wordpress.org')) {
                    return $match[0];
                }

                return '';
            },
            $updated
        );

        return is_string($withoutWordPress) ? $withoutWordPress : $updated;
    }

    /**
     * @return array<int, string>
     */
    private function themeCreditNames(): array
    {
        return array_values(array_unique([
            'Twenty Twenty-Five',
            $this->themeText('Twenty Twenty-Five'),
        ]));
    }

    /**
     * @return array<int, string>
     */
    private function themeWordPressCredits(): array
    {
        return array_values(array_unique([
            'Designed with WordPress',
            sprintf($this->themeText('Designed with %s'), 'WordPress'),
        ]));
    }

    /**
     * The default theme's own translation of one of its strings, used only to recognise its placeholder text.
     * Read from the theme's loaded catalog so these strings are not added to Readscope Booking's.
     */
    private function themeText(string $text): string
    {
        $translated = get_translations_for_domain('twentytwentyfive')->translate($text);

        return is_string($translated) ? $translated : $text;
    }

    /**
     * Handle AJAX live filtering of tours and hotels.
     *
     * @return void
     */
    public function handleFilterItems(): void
    {
        check_ajax_referer('readscope_frontend_nonce', 'nonce');

        $params = [
            'type'        => isset($_GET['type']) ? sanitize_text_field(wp_unslash($_GET['type'])) : 'tour',
            's'           => isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '',
            'destination' => isset($_GET['destination']) ? sanitize_text_field(wp_unslash($_GET['destination'])) : '',
            'activity'    => isset($_GET['activity']) ? sanitize_text_field(wp_unslash($_GET['activity'])) : '',
            'duration'    => isset($_GET['duration']) ? sanitize_text_field(wp_unslash($_GET['duration'])) : '',
            'star_rating' => isset($_GET['star_rating']) ? absint(wp_unslash($_GET['star_rating'])) : 0,
            'max_price'   => isset($_GET['max_price']) ? (float) sanitize_text_field(wp_unslash($_GET['max_price'])) : 0.0,
            'orderby'     => isset($_GET['orderby']) ? sanitize_text_field(wp_unslash($_GET['orderby'])) : 'newest',
            'count'       => isset($_GET['count']) ? max(1, absint(wp_unslash($_GET['count']))) : 9,
            'columns'     => isset($_GET['columns']) ? max(1, min(4, absint(wp_unslash($_GET['columns'])))) : 3,
        ];

        $html = \Readscope\Shortcodes\FilterSearchShortcode::queryAndRender($params);

        wp_send_json_success([
            'html' => $html,
        ]);
    }

    /**
     * Hand out fresh security tokens.
     *
     * A page cache can serve a page long after its tokens expired, and every form on it would then fail. The
     * script asks here once and sends the form again. Only a script on this site can read the answer (no CORS
     * headers), which is exactly what the tokens prove.
     *
     * @return void
     */
    public function handleRefreshTokens(): void
    {
        nocache_headers();
        wp_send_json_success((array) apply_filters('readscope/frontend_tokens', [
            'nonce'         => wp_create_nonce('wp_rest'),
            'frontendNonce' => wp_create_nonce('readscope_frontend_nonce'),
        ]));
    }

    /**
     * Handle AJAX fetching of saved wishlist cards.
     *
     * @return void
     */
    public function handleGetWishlistItems(): void
    {
        check_ajax_referer('readscope_frontend_nonce', 'nonce');

        $rawIds = isset($_POST['ids']) && is_array($_POST['ids']) ? array_map('absint', wp_unslash($_POST['ids'])) : [];
        // Public endpoint: bounded like the sync below, so one request cannot ask for thousands of cards.
        $ids = array_slice(array_values(array_unique(array_filter($rawIds, fn($id) => $id > 0))), 0, self::WISHLIST_MAX);

        if (empty($ids)) {
            wp_send_json_success([
                'html'  => '',
                'count' => 0,
            ]);
        }

        $html = \Readscope\Shortcodes\WishlistShortcode::renderCardsHtml($ids);

        wp_send_json_success([
            'html'  => $html,
            'count' => count($ids),
        ]);
    }

    /**
     * Handle syncing wishlist to user account for logged-in users.
     *
     * @return void
     */
    public function handleSyncWishlist(): void
    {
        check_ajax_referer('readscope_frontend_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_success(['synced' => false]);
        }

        $userId = get_current_user_id();
        $rawIds = isset($_POST['ids']) && is_array($_POST['ids']) ? array_map('absint', wp_unslash($_POST['ids'])) : [];
        // Bounded so one request cannot store an arbitrarily large list in user meta.
        $ids = array_slice(array_values(array_unique(array_filter($rawIds, fn($id) => $id > 0))), 0, self::WISHLIST_MAX);

        update_user_meta($userId, '_readscope_wishlist', $ids);

        wp_send_json_success(['synced' => true, 'ids' => $ids]);
    }


    /**
     * Intercept template loader for custom post types.
     *
     * @param string $template
     * @return string
     */
    public function loadPostTemplates(string $template): string
    {
        if (is_singular(TourPostType::POST_TYPE)) {
            $themeTemplate = locate_template(['readscope/single-tour.php', 'tourivo/single-tour.php']);
            if (!empty($themeTemplate)) {
                return $themeTemplate;
            }
            $pluginTemplate = untrailingslashit(READSCOPE_PLUGIN_DIR) . '/templates/single-tour.php';
            if (file_exists($pluginTemplate)) {
                return $pluginTemplate;
            }
        }

        if (is_singular(HotelPostType::POST_TYPE)) {
            $themeTemplate = locate_template(['readscope/single-hotel.php', 'tourivo/single-hotel.php']);
            if (!empty($themeTemplate)) {
                return $themeTemplate;
            }
            $pluginTemplate = untrailingslashit(READSCOPE_PLUGIN_DIR) . '/templates/single-hotel.php';
            if (file_exists($pluginTemplate)) {
                return $pluginTemplate;
            }
        }

        return $this->isCardList() ? $this->archiveTemplate($template) : $template;
    }

    /**
     * The automatic lists that show tour and hotel cards.
     */
    private function isCardList(): bool
    {
        return is_post_type_archive([TourPostType::POST_TYPE, HotelPostType::POST_TYPE])
            || is_tax([TourPostType::TAX_DESTINATION, TourPostType::TAX_ACTIVITY, TourPostType::TAX_FEATURE]);
    }

    /**
     * Classic themes would list tours like blog posts, without a price: use the plugin's own list there.
     */
    private function archiveTemplate(string $template): string
    {
        if (function_exists('wp_is_block_theme') && wp_is_block_theme()) {
            return $template;
        }

        $themeTemplate = locate_template(['readscope/archive.php', 'tourivo/archive.php']);
        if ($themeTemplate !== '') {
            return $themeTemplate;
        }

        // A theme that has a file for exactly these lists knows what it is doing.
        if (preg_match('/^(archive|taxonomy)-readscope_/', basename($template)) === 1) {
            return $template;
        }

        /**
         * Return false to keep the theme's own post list.
         *
         * @param bool $use
         */
        if (!apply_filters('readscope/card_lists', true)) {
            return $template;
        }

        return untrailingslashit(READSCOPE_PLUGIN_DIR) . '/templates/archive.php';
    }

    /**
     * Search bar, search result line and cards of the list that is open.
     */
    public function printListing(): void
    {
        if (is_admin() || !$this->isCardList()) {
            return;
        }

        $hotels  = $this->isHotelListing();
        $search  = is_tax([TourPostType::TAX_ACTIVITY, TourPostType::TAX_FEATURE]) ? '' : $this->destinationSearchMarkup();
        $summary = $this->searchSummaryMarkup();
        $cards   = $hotels ? $this->archiveHotelCardsMarkup() : $this->searchTourCardsMarkup($this->isTourSearch());
        if ($cards === '' && $summary === '') {
            $cards = '<p class="readscope-archive-empty">' . esc_html(
                $hotels
                    ? __('No hotels found.', 'the-readscope-tour-and-accommodation-booking')
                    : __('No tours found.', 'the-readscope-tour-and-accommodation-booking')
            ) . '</p>';
        }

        \Readscope\Support\Html::print($search . $summary . $cards);
    }

    /**
     * Register frontend CSS and JavaScript with localized REST API config, and enqueue them when the page needs them.
     *
     * @return void
     */
    public function enqueueFrontendAssets(): void
    {
        if (function_exists('readscope_load_plugin_textdomain')) {
            readscope_load_plugin_textdomain();
        }

        $frontCss = READSCOPE_PLUGIN_DIR . 'assets/css/frontend.css';
        $frontJs  = READSCOPE_PLUGIN_DIR . 'assets/js/frontend-booking.js';
        $cssVer   = file_exists($frontCss) ? (string) filemtime($frontCss) : READSCOPE_VERSION;
        $jsVer    = file_exists($frontJs) ? (string) filemtime($frontJs) : READSCOPE_VERSION;

        wp_register_style(
            'readscope-frontend',
            READSCOPE_PLUGIN_URL . 'assets/css/frontend.css',
            ['dashicons'],
            $cssVer
        );

        wp_add_inline_style('readscope-frontend', \Readscope\Support\FrontendAssets::colorVariables());

        wp_register_script(
            'readscope-frontend',
            READSCOPE_PLUGIN_URL . 'assets/js/frontend-booking.js',
            [],
            $jsVer,
            true
        );

        if (function_exists('readscope_load_plugin_textdomain')) {
            readscope_load_plugin_textdomain();
        }

        wp_localize_script('readscope-frontend', 'readscopeData', [
            'restUrl'         => esc_url_raw(rest_url()),
            'ajaxUrl'         => esc_url_raw(admin_url('admin-ajax.php')),
            'nonce'           => wp_create_nonce('wp_rest'),
            'frontendNonce'   => wp_create_nonce('readscope_frontend_nonce'),
            'currencySymbol'  => (string) apply_filters('readscope/currency_symbol', (string) \Readscope\Config\Config::get('currency_symbol', '$')),
            'money'           => [
                'symbol'   => (string) apply_filters('readscope/currency_symbol', (string) \Readscope\Config\Config::get('currency_symbol', '$')),
                'position' => (string) apply_filters('readscope/currency_position', (string) \Readscope\Config\Config::get('currency_position', 'left')),
                'decimals' => (int) apply_filters('readscope/number_of_decimals', (int) \Readscope\Config\Config::get('number_of_decimals', 2)),
                'decimal'  => (string) apply_filters('readscope/decimal_separator', (string) \Readscope\Config\Config::get('decimal_separator', '.')),
                'thousand' => (string) apply_filters('readscope/thousand_separator', (string) \Readscope\Config\Config::get('thousand_separator', ',')),
                'bangla'   => (bool) apply_filters('readscope/use_bangla_digits', (bool) \Readscope\Config\Config::get('use_bangla_digits', false)),
            ],
            'currencies'      => \Readscope\Shortcodes\CurrencySwitcherShortcode::getCurrencies(),
            'modules'         => \Readscope\Support\FrontendAssets::moduleData(),
            'isBengali'       => function_exists('readscope_is_bengali') && readscope_is_bengali(),
            'useBanglaDigits' => (bool) \Readscope\Config\Config::get('use_bangla_digits', false),
            'i18n'            => [
                'processing'      => __('Processing...', 'the-readscope-tour-and-accommodation-booking'),
                'success'         => __('Booking successful!', 'the-readscope-tour-and-accommodation-booking'),
                'savedToWishlist' => __('Saved to wishlist', 'the-readscope-tour-and-accommodation-booking'),
                'saveToWishlist'  => __('Save to wishlist', 'the-readscope-tour-and-accommodation-booking'),
                'submitting'      => __('Submitting...', 'the-readscope-tour-and-accommodation-booking'),
                'night'           => __('night', 'the-readscope-tour-and-accommodation-booking'),
                'person'          => __('person', 'the-readscope-tour-and-accommodation-booking'),
                'calculating'     => __('Calculating the price...', 'the-readscope-tour-and-accommodation-booking'),
                'saved' => __('Saved', 'the-readscope-tour-and-accommodation-booking'),
                'save' => __('Save', 'the-readscope-tour-and-accommodation-booking'),
                'chooseDates' => __('Choose your travel dates before applying a code.', 'the-readscope-tour-and-accommodation-booking'),
                /* translators: 1: price per night, 2: number of rooms, 3: number of nights */
                'roomCalc' => __('%1$s × %2$s room(s) × %3$s night(s)', 'the-readscope-tour-and-accommodation-booking'),
                /* translators: 1: price per person, 2: number of guests */
                'guestCalc' => __('%1$s × %2$s guest(s)', 'the-readscope-tour-and-accommodation-booking'),
                'discount' => __('Discount', 'the-readscope-tour-and-accommodation-booking'),
                'available' => __('Available', 'the-readscope-tour-and-accommodation-booking'),
                'unavailable' => __('Sold out or unavailable', 'the-readscope-tour-and-accommodation-booking'),
                'notConfigured' => __('Booking is not available right now. Please contact us.', 'the-readscope-tour-and-accommodation-booking'),
                'processingBooking' => __('Processing your booking...', 'the-readscope-tour-and-accommodation-booking'),
                'bookingReceived' => __('Your booking has been received.', 'the-readscope-tour-and-accommodation-booking'),
                'checkInputs' => __('Please check your details and try again.', 'the-readscope-tour-and-accommodation-booking'),
                'networkError' => __('Connection problem. Please try again.', 'the-readscope-tour-and-accommodation-booking'),
                'sendingInquiry' => __('Sending your inquiry...', 'the-readscope-tour-and-accommodation-booking'),
                'inquirySent' => __('Inquiry sent successfully!', 'the-readscope-tour-and-accommodation-booking'),
                'inquiryFailed' => __('Your inquiry could not be sent. Please try again.', 'the-readscope-tour-and-accommodation-booking'),
                'close' => __('Close', 'the-readscope-tour-and-accommodation-booking'),
                'previous' => __('Previous', 'the-readscope-tour-and-accommodation-booking'),
                'photos' => __('Photos', 'the-readscope-tour-and-accommodation-booking'),
                'next' => __('Next', 'the-readscope-tour-and-accommodation-booking'),
            ],
            'calendar'        => [
                'weekdays'     => [
                    __('Sun', 'the-readscope-tour-and-accommodation-booking'),
                    __('Mon', 'the-readscope-tour-and-accommodation-booking'),
                    __('Tue', 'the-readscope-tour-and-accommodation-booking'),
                    __('Wed', 'the-readscope-tour-and-accommodation-booking'),
                    __('Thu', 'the-readscope-tour-and-accommodation-booking'),
                    __('Fri', 'the-readscope-tour-and-accommodation-booking'),
                    __('Sat', 'the-readscope-tour-and-accommodation-booking'),
                ],
                'months'       => [
                    __('January', 'the-readscope-tour-and-accommodation-booking'),
                    __('February', 'the-readscope-tour-and-accommodation-booking'),
                    __('March', 'the-readscope-tour-and-accommodation-booking'),
                    __('April', 'the-readscope-tour-and-accommodation-booking'),
                    __('May', 'the-readscope-tour-and-accommodation-booking'),
                    __('June', 'the-readscope-tour-and-accommodation-booking'),
                    __('July', 'the-readscope-tour-and-accommodation-booking'),
                    __('August', 'the-readscope-tour-and-accommodation-booking'),
                    __('September', 'the-readscope-tour-and-accommodation-booking'),
                    __('October', 'the-readscope-tour-and-accommodation-booking'),
                    __('November', 'the-readscope-tour-and-accommodation-booking'),
                    __('December', 'the-readscope-tour-and-accommodation-booking'),
                ],
                'soldOut'      => __('Sold out', 'the-readscope-tour-and-accommodation-booking'),
                /* translators: %d: seats left */
                'left'         => __('%d left', 'the-readscope-tour-and-accommodation-booking'),
                'anyDay'       => __('Any day', 'the-readscope-tour-and-accommodation-booking'),
                /* translators: %d: number of tours */
                'toursOpen'    => __('%d tours open', 'the-readscope-tour-and-accommodation-booking'),
                /* translators: %d: number of hotels */
                'hotelsOpen'   => __('%d hotels open', 'the-readscope-tour-and-accommodation-booking'),
                'datesHint'    => __('Each date shows open tours, then open hotels.', 'the-readscope-tour-and-accommodation-booking'),
                'loading'      => __('Loading dates...', 'the-readscope-tour-and-accommodation-booking'),
                'pickCheckout' => __('Now choose a check-out date.', 'the-readscope-tour-and-accommodation-booking'),
                'closedRange'  => __('Those nights are not fully open. Choose another check-out.', 'the-readscope-tour-and-accommodation-booking'),
                /* translators: 1: check-in date, 2: check-out date */
                'range'        => __('Check-in: %1$s | Check-out: %2$s', 'the-readscope-tour-and-accommodation-booking'),
            ],
        ]);

        \Readscope\Support\FrontendAssets::registerModules();
        \Readscope\Support\FrontendAssets::enqueueIfNeeded();
    }

    /**
     * Limit the tour archive to the destination and the day that still has seats.
     *
     * @param \WP_Query $query
     */
    public function filterTourSearch(\WP_Query $query): void
    {
        if (is_admin() || !$query->is_main_query()) {
            return;
        }

        $postType = $query->get('post_type');
        $isTourArchive = $postType === 'readscope_tour'
            || (is_array($postType) && in_array('readscope_tour', $postType, true))
            || $query->is_post_type_archive('readscope_tour');
        if (!$isTourArchive) {
            return;
        }

        // The destination is the taxonomy's query var on this query; date and guests come from the parsed request.
        $destination = $query->get(\Readscope\Support\PublicSearch::VAR_DESTINATION);
        $destination = is_string($destination) && $destination !== ''
            ? sanitize_title($destination)
            : \Readscope\Support\PublicSearch::destination();
        $date   = \Readscope\Support\PublicSearch::date();
        $guests = \Readscope\Support\PublicSearch::guests();

        if ($destination !== '') {
            $tax = $query->get('tax_query');
            $tax = is_array($tax) ? $tax : [];
            $tax[] = [
                'taxonomy' => 'readscope_destination',
                'field'    => 'slug',
                'terms'    => $destination,
            ];
            $query->set('tax_query', $tax);
        }

        if ($date === '') {
            return;
        }

        $today = wp_date('Y-m-d');
        if ($date < $today) {
            $query->set('post__in', [0]);
            return;
        }

        $service = \Readscope\Common\Container::getInstance()->get(\Readscope\Services\InventoryService::class);
        if (!$service instanceof \Readscope\Services\InventoryService) {
            return;
        }

        $ids = $service->openTourIds($date, $guests, $destination);
        $query->set('post__in', $ids !== [] ? $ids : [0]);
    }

    /**
     * Tell the visitor how many tours matched the date they picked.
     */
    public function renderTourSearchSummary(): void
    {
        if (function_exists('wp_is_block_theme') && wp_is_block_theme()) {
            return;
        }

        if (current_action() === 'loop_start' && did_action('kadence_before_main_content')) {
            return;
        }

        if (is_tax('readscope_destination') || is_post_type_archive(['readscope_tour', 'readscope_hotel'])) {
            \Readscope\Support\Html::print($this->destinationSearchMarkup());
        }
        \Readscope\Support\Html::print($this->searchSummaryMarkup());
    }

    /**
     * Drop the blog heading and post list when the homepage is the posts index.
     *
     * @param string               $content
     * @param array<string, mixed> $block
     */
    public function hideHomeBlog(string $content, array $block): string
    {
        if (is_admin() || !is_front_page() || !is_home()) {
            return $content;
        }

        $name = (string) ($block['blockName'] ?? '');
        if ($name === 'core/query' && $this->isHomePostQuery($block)) {
            return '';
        }
        if ($name === 'core/heading' && $this->isHomeBlogHeading($block)) {
            return '';
        }

        return $content;
    }

    /**
     * Classic themes print the post list from the main query. Leave block themes alone.
     */
    public function hideClassicHomePosts(\WP_Query $query): void
    {
        if (is_admin() || !$query->is_main_query()) {
            return;
        }
        if (function_exists('wp_is_block_theme') && wp_is_block_theme()) {
            return;
        }
        if (!$query->is_front_page() || !$query->is_home()) {
            return;
        }

        $query->set('post__in', [0]);
    }

    /**
     * @param array<string, mixed> $block
     */
    private function isHomePostQuery(array $block): bool
    {
        $attrs = isset($block['attrs']) && is_array($block['attrs']) ? $block['attrs'] : [];
        $query = isset($attrs['query']) && is_array($attrs['query']) ? $attrs['query'] : [];
        $postType = $query['postType'] ?? 'post';
        if (is_array($postType)) {
            return in_array('post', $postType, true);
        }

        return $postType === '' || $postType === 'post';
    }

    /**
     * @param array<string, mixed> $block
     */
    private function isHomeBlogHeading(array $block): bool
    {
        $attrs = isset($block['attrs']) && is_array($block['attrs']) ? $block['attrs'] : [];
        if ((int) ($attrs['level'] ?? 2) !== 1) {
            return false;
        }

        $text = trim(wp_strip_all_tags((string) ($block['innerHTML'] ?? '')));
        $label = $this->themeText('Blog');

        return $text !== '' && ($text === $label || $text === 'Blog');
    }

    /**
     * Place the search bar at the top of the homepage.
     *
     * @param string               $content
     * @param array<string, mixed> $block
     */
    public function prependHomeSearch(string $content, array $block): string
    {
        $tag = '';
        if (isset($block['attrs']) && is_array($block['attrs'])) {
            $tag = (string) ($block['attrs']['tagName'] ?? '');
        }
        if (($block['blockName'] ?? '') !== 'core/group' || $tag !== 'main') {
            return $content;
        }
        if (!is_front_page()) {
            return $content;
        }

        $markup = $this->homeSearchMarkup();
        if ($markup === '') {
            return $content;
        }

        // A callback, not a replacement string: the markup holds prices such as "$6,500.00", and in a
        // replacement string "$6" would be read as a backreference and eaten.
        $updated = preg_replace_callback(
            '/<main\b[^>]*>/',
            static fn (array $match): string => $match[0] . $markup,
            $content,
            1,
            $count
        );

        return ($count === 1 && is_string($updated)) ? $updated : $markup . $content;
    }

    /**
     * Place the search bar above a static homepage's content.
     */
    public function prependHomeSearchToContent(string $content): string
    {
        if (!is_front_page() || !is_singular() || !in_the_loop() || !is_main_query()) {
            return $content;
        }

        return $this->homeSearchMarkup() . $content;
    }

    /**
     * Place the search bar above the post list on a classic theme homepage.
     */
    public function renderHomeSearch(): void
    {
        if ((function_exists('wp_is_block_theme') && wp_is_block_theme()) || !is_front_page() || is_admin()) {
            return;
        }

        $query = $GLOBALS['wp_query'] ?? null;
        if (!$query instanceof \WP_Query || !$query->is_main_query()) {
            return;
        }

        \Readscope\Support\Html::print($this->homeSearchMarkup());
    }

    /**
     * @return string
     */
    private function homeSearchMarkup(): string
    {
        static $done = false;
        if ($done || is_admin()) {
            return '';
        }

        if (is_singular()) {
            $post = get_post();
            $content = $post instanceof \WP_Post ? (string) $post->post_content : '';
            if (str_contains($content, 'readscope_search_bar') || str_contains($content, 'readscope/search-bar')) {
                return '';
            }
        }

        $done = true;
        if (function_exists('readscope_load_plugin_textdomain')) {
            readscope_load_plugin_textdomain();
        }

        $html = \Readscope\Shortcodes\SearchBarShortcode::render();
        $tours = $this->homeOpenToursMarkup();
        $hotels = $this->homeHotelsMarkup();
        $welcome = '<p class="readscope-home-welcome">' . esc_html(__('Find your next tour or hotel.', 'the-readscope-tour-and-accommodation-booking')) . '</p>';
        $markup = '<div class="readscope-home-search">' . $welcome . $html . $this->homeDestinationMarkup() . '</div>' . $tours . $hotels;

        return $markup;
    }

    /**
     * Destination buttons under the homepage search bar.
     */
    private function homeDestinationMarkup(): string
    {
        $terms = get_terms([
            'taxonomy'   => 'readscope_destination',
            'hide_empty' => true,
            'number'     => 8,
            'orderby'    => 'count',
            'order'      => 'DESC',
        ]);
        if (!is_array($terms) || $terms === []) {
            return '';
        }

        $links = '';
        $currentId = 0;
        $queried = get_queried_object();
        if ($queried instanceof \WP_Term && $queried->taxonomy === 'readscope_destination') {
            $currentId = (int) $queried->term_id;
        } elseif (
            $queried instanceof \WP_Post
            && in_array($queried->post_type, ['readscope_tour', 'readscope_hotel'], true)
        ) {
            $placeTerms = get_the_terms($queried, 'readscope_destination');
            if (is_array($placeTerms) && isset($placeTerms[0]) && $placeTerms[0] instanceof \WP_Term) {
                $currentId = (int) $placeTerms[0]->term_id;
            }
        }
        $kept = ['post_type' => 'readscope_tour'];
        // Carry the visitor's day and party size over to the destination links.
        $date = \Readscope\Support\PublicSearch::date();
        if ($date !== '') {
            $kept['readscope_date'] = $date;
        }
        if (\Readscope\Support\PublicSearch::hasGuests()) {
            $kept['readscope_guests'] = (string) \Readscope\Support\PublicSearch::guests();
        }
        foreach ($terms as $term) {
            if (!$term instanceof \WP_Term || $term->name === '') {
                continue;
            }
            $url = get_term_link($term);
            if (!is_string($url) || $url === '') {
                continue;
            }
            $url = add_query_arg($kept, $url);
            $current = $currentId === (int) $term->term_id;
            $links .= '<a href="' . esc_url($url) . '"'
                . ($current ? ' class="is-current" aria-current="page"' : '')
                . '>' . esc_html($term->name) . '</a>';
        }
        if ($links === '') {
            return '';
        }

        return '<nav class="readscope-home-places" aria-label="' . esc_attr__('Destinations', 'the-readscope-tour-and-accommodation-booking') . '">' . $links . '</nav>';
    }

    /**
     * Cards for tours that still have a seat on an upcoming day.
     *
     * @return string
     */
    private function homeOpenToursMarkup(): string
    {
        $service = \Readscope\Common\Container::getInstance()->get(\Readscope\Services\InventoryService::class);
        if (!$service instanceof \Readscope\Services\InventoryService) {
            return '';
        }

        $ids = $service->upcomingOpenTourIds(45, 1);
        if ($ids === []) {
            return '';
        }

        $ids = get_posts([
            'post_type'      => 'readscope_tour',
            'post_status'    => 'publish',
            'post__in'       => $ids,
            'posts_per_page' => 6,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'fields'         => 'ids',
            'no_found_rows'  => true,
        ]);
        if (!is_array($ids) || $ids === []) {
            return '';
        }

        $archive = get_post_type_archive_link('readscope_tour');
        if (!is_string($archive) || $archive === '') {
            $archive = home_url('/?post_type=readscope_tour');
        }

        ob_start();
        echo '<section class="readscope-home-tours">';
        echo '<div class="readscope-home-tours-head">';
        echo '<h2>' . esc_html__('Tours you can book', 'the-readscope-tour-and-accommodation-booking') . '</h2>';
        echo '<a href="' . esc_url($archive) . '">' . esc_html__('See all tours', 'the-readscope-tour-and-accommodation-booking') . '</a>';
        echo '</div>';
        echo '<div class="readscope-grid" style="--trv-grid-cols: 3;">';
        \Readscope\Support\QueryPrimer::listing($ids);
        foreach ($ids as $id) {
            $tour = new \Readscope\Models\Tour((int) $id);
            if ($tour->getPost() === null) {
                continue;
            }
            readscope_get_template('cards/tour-card.php', ['tour' => $tour]);
        }
        echo '</div></section>';

        return ob_get_clean() ?: '';
    }

    /**
     * Recent hotels under the open tours on the homepage.
     *
     * @return string
     */
    private function homeHotelsMarkup(): string
    {
        $ids = get_posts([
            'post_type'      => 'readscope_hotel',
            'post_status'    => 'publish',
            'posts_per_page' => 6,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'fields'         => 'ids',
            'no_found_rows'  => true,
        ]);
        if (!is_array($ids) || $ids === []) {
            return '';
        }

        $archive = get_post_type_archive_link('readscope_hotel');
        if (!is_string($archive) || $archive === '') {
            $archive = home_url('/?post_type=readscope_hotel');
        }

        ob_start();
        echo '<section class="readscope-home-hotels">';
        echo '<div class="readscope-home-tours-head">';
        echo '<h2>' . esc_html__('Places to stay', 'the-readscope-tour-and-accommodation-booking') . '</h2>';
        echo '<a href="' . esc_url($archive) . '">' . esc_html__('See all hotels', 'the-readscope-tour-and-accommodation-booking') . '</a>';
        echo '</div>';
        echo '<div class="readscope-grid" style="--trv-grid-cols: 3;">';
        \Readscope\Support\QueryPrimer::listing($ids);
        foreach ($ids as $id) {
            $hotel = new \Readscope\Models\Hotel((int) $id);
            if ($hotel->getPost() === null) {
                continue;
            }
            readscope_get_template('cards/hotel-card.php', ['hotel' => $hotel]);
        }
        echo '</div></section>';

        return ob_get_clean() ?: '';
    }

    /**
     * Show the destination buttons under a destination archive title.
     *
     * @param array<string, mixed> $block
     */
    public function appendDestinationChips(string $content, array $block): string
    {
        if (is_admin() || ($block['blockName'] ?? '') !== 'core/query-title') {
            return $content;
        }
        if (!is_tax('readscope_destination') && !is_post_type_archive(['readscope_tour', 'readscope_hotel'])) {
            return $content;
        }
        $type = 'archive';
        if (isset($block['attrs']) && is_array($block['attrs'])) {
            $type = (string) ($block['attrs']['type'] ?? 'archive');
        }
        if ($type !== 'archive') {
            return $content;
        }

        return $content . $this->destinationSearchMarkup();
    }

    /**
     * Search bar and destination buttons for a destination archive.
     */
    private function destinationSearchMarkup(): string
    {
        $search = \Readscope\Shortcodes\SearchBarShortcode::render();
        $chips = $this->homeDestinationMarkup();
        if ($search === '' && $chips === '') {
            return '';
        }

        return '<div class="readscope-destination-search">' . $search . $chips . '</div>';
    }

    /**
     * Print the search bar above a single tour or hotel.
     */
    public function printListingSearch(): void
    {
        \Readscope\Support\Html::print($this->destinationSearchMarkup());
    }

    /**
     * Print other tours and hotels that share this listing's destination.
     */
    public function printRelatedPlace(): void
    {
        if (is_admin() || !is_singular(['readscope_tour', 'readscope_hotel'])) {
            return;
        }

        $post = get_queried_object();
        if (!$post instanceof \WP_Post) {
            return;
        }

        $terms = get_the_terms($post, 'readscope_destination');
        if (!is_array($terms) || !isset($terms[0]) || !$terms[0] instanceof \WP_Term) {
            return;
        }

        \Readscope\Support\Html::print($this->relatedPlaceCards($post, $terms[0]));
    }

    /**
     * Cards for the rest of one destination. The open listing's own type comes first.
     */
    private function relatedPlaceCards(\WP_Post $post, \WP_Term $term): string
    {
        $tourIds = $this->relatedIds('readscope_tour', (int) $post->ID, (int) $term->term_id);
        $hotelIds = $this->relatedIds('readscope_hotel', (int) $post->ID, (int) $term->term_id);
        if ($tourIds === [] && $hotelIds === []) {
            return '';
        }

        $url = get_term_link($term);
        if (!is_string($url) || $url === '') {
            $url = home_url('/');
        }
        $url = add_query_arg('post_type', 'readscope_tour', $url);

        $sections = $post->post_type === 'readscope_hotel'
            ? ['hotel' => $hotelIds, 'tour' => $tourIds]
            : ['tour' => $tourIds, 'hotel' => $hotelIds];

        \Readscope\Support\QueryPrimer::listing(array_merge($tourIds, $hotelIds));

        ob_start();
        echo '<div class="readscope-related-place">';
        foreach ($sections as $kind => $ids) {
            if ($ids === []) {
                continue;
            }
            $isTour = $kind === 'tour';
            $heading = $isTour
                ? sprintf(
                    /* translators: %s: destination name */
                    __('More tours in %s', 'the-readscope-tour-and-accommodation-booking'),
                    $term->name
                )
                : sprintf(
                    /* translators: %s: destination name */
                    __('Places to stay in %s', 'the-readscope-tour-and-accommodation-booking'),
                    $term->name
                );
            $seeAll = $isTour
                ? __('See all tours', 'the-readscope-tour-and-accommodation-booking')
                : __('See all hotels', 'the-readscope-tour-and-accommodation-booking');
            $sectionClass = $isTour ? 'readscope-home-tours' : 'readscope-home-hotels';
            echo '<section class="' . esc_attr($sectionClass) . '">';
            echo '<div class="readscope-home-tours-head">';
            echo '<h2>' . esc_html($heading) . '</h2>';
            echo '<a href="' . esc_url($url) . '">' . esc_html($seeAll) . '</a>';
            echo '</div>';
            echo '<div class="readscope-grid" style="--trv-grid-cols: 3;">';
            foreach ($ids as $id) {
                if ($isTour) {
                    $item = new \Readscope\Models\Tour((int) $id);
                    if ($item->getPost() === null) {
                        continue;
                    }
                    readscope_get_template('cards/tour-card.php', ['tour' => $item]);
                } else {
                    $item = new \Readscope\Models\Hotel((int) $id);
                    if ($item->getPost() === null) {
                        continue;
                    }
                    readscope_get_template('cards/hotel-card.php', ['hotel' => $item]);
                }
            }
            echo '</div></section>';
        }
        echo '</div>';

        return ob_get_clean() ?: '';
    }

    /**
     * Published listings in one destination, leaving out the page that is open.
     *
     * @return array<int, int>
     */
    private function relatedIds(string $postType, int $currentId, int $termId): array
    {
        $ids = get_posts([
            'post_type'        => $postType,
            'post_status'      => 'publish',
            'posts_per_page'   => 6,
            // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- Excludes only the current post from 6 related items.
            'post__not_in'     => [$currentId],
            'orderby'          => 'date',
            'order'            => 'DESC',
            'fields'           => 'ids',
            'no_found_rows'    => true,
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- One destination term, 6 ids, no_found_rows.
            'tax_query'        => [
                [
                    'taxonomy' => 'readscope_destination',
                    'field'    => 'term_id',
                    'terms'    => [$termId],
                ],
            ],
        ]);
        if (!is_array($ids)) {
            return [];
        }

        return array_map('intval', $ids);
    }

    /**
     * Place the same note above the archive list in a block theme.
     *
     * @param string               $content
     * @param array<string, mixed> $block
     */
    public function prependSearchSummary(string $content, array $block): string
    {
        if (($block['blockName'] ?? '') !== 'core/query') {
            return $content;
        }
        if (!function_exists('wp_is_block_theme') || !wp_is_block_theme()) {
            return $content;
        }

        if ($this->isMainListingQuery($block)) {
            $cards = '';
            if ($this->isTourListing() || is_tax([TourPostType::TAX_ACTIVITY, TourPostType::TAX_FEATURE])) {
                $cards = $this->searchTourCardsMarkup($this->isTourSearch());
            } elseif ($this->isHotelListing()) {
                $cards = $this->archiveHotelCardsMarkup();
            }
            if ($cards !== '') {
                $content = $this->replacePostTemplateList($content, $cards);
            }
        }

        return $this->searchSummaryMarkup() . $content;
    }

    /**
     * Replace the theme post list inside a search query with tour cards.
     */
    private function replacePostTemplateList(string $content, string $cards): string
    {
        $marker = strpos($content, 'wp-block-post-template');
        if ($marker === false) {
            return $content;
        }

        $ulStart = strrpos(substr($content, 0, $marker), '<ul');
        if ($ulStart === false) {
            return $content;
        }

        $offset = $ulStart;
        $depth = 0;
        $length = strlen($content);
        while ($offset < $length) {
            $nextUl = strpos($content, '<ul', $offset);
            $nextEnd = strpos($content, '</ul>', $offset);
            if ($nextEnd === false) {
                return $content;
            }
            if ($nextUl !== false && $nextUl < $nextEnd) {
                $depth++;
                $offset = $nextUl + 3;
                continue;
            }
            $depth--;
            $offset = $nextEnd + 5;
            if ($depth === 0) {
                return substr($content, 0, $ulStart) . $cards . substr($content, $offset);
            }
        }

        return $content;
    }

    /**
     * @return string
     */
    private function searchSummaryMarkup(): string
    {
        static $done = false;
        if ($done || is_admin()) {
            return '';
        }

        $postType = get_query_var('post_type');
        $isTour = $postType === 'readscope_tour'
            || (is_array($postType) && in_array('readscope_tour', $postType, true))
            || is_post_type_archive('readscope_tour');
        if (!$isTour) {
            return '';
        }

        $destination = $this->searchedDestination();
        $date     = \Readscope\Support\PublicSearch::date();
        $guests   = \Readscope\Support\PublicSearch::guests();
        $searched = $destination !== '' || \Readscope\Support\PublicSearch::hasDate() || \Readscope\Support\PublicSearch::hasGuests();
        if ($date === '' && $destination === '' && !$searched) {
            return '';
        }

        $done = true;
        if (function_exists('readscope_load_plugin_textdomain')) {
            readscope_load_plugin_textdomain();
        }

        $count = isset($GLOBALS['wp_query']) && $GLOBALS['wp_query'] instanceof \WP_Query
            ? (int) $GLOBALS['wp_query']->found_posts
            : 0;
        $place = '';
        if ($destination !== '') {
            $term = get_term_by('slug', $destination, 'readscope_destination');
            $place = ($term instanceof \WP_Term) ? $term->name : '';
        }

        $hotelIds = [];
        $service = \Readscope\Common\Container::getInstance()->get(\Readscope\Services\InventoryService::class);
        if ($service instanceof \Readscope\Services\InventoryService) {
            $hotelIds = $service->matchingHotelIds($date, $guests, $destination);
        }
        $hotelCount = count($hotelIds);

        if ($date !== '') {
            $stamp = strtotime($date . ' 12:00:00') ?: 0;
            $months = [
                __('January', 'the-readscope-tour-and-accommodation-booking'), __('February', 'the-readscope-tour-and-accommodation-booking'), __('March', 'the-readscope-tour-and-accommodation-booking'),
                __('April', 'the-readscope-tour-and-accommodation-booking'), __('May', 'the-readscope-tour-and-accommodation-booking'), __('June', 'the-readscope-tour-and-accommodation-booking'),
                __('July', 'the-readscope-tour-and-accommodation-booking'), __('August', 'the-readscope-tour-and-accommodation-booking'), __('September', 'the-readscope-tour-and-accommodation-booking'),
                __('October', 'the-readscope-tour-and-accommodation-booking'), __('November', 'the-readscope-tour-and-accommodation-booking'), __('December', 'the-readscope-tour-and-accommodation-booking'),
            ];
            $pretty = $stamp > 0
                ? ((int) wp_date('j', $stamp)) . ' ' . ($months[(int) wp_date('n', $stamp) - 1] ?? '')
                : $date;
            $tourBit = sprintf(/* translators: %d: number of tours */ _n('%d tour', '%d tours', $count, 'the-readscope-tour-and-accommodation-booking'), $count);
            $hotelBit = sprintf(/* translators: %d: number of hotels */ _n('%d hotel', '%d hotels', $hotelCount, 'the-readscope-tour-and-accommodation-booking'), $hotelCount);
            if ($count > 0 && $hotelCount > 0) {
                $message = sprintf(/* translators: 1: tour count text, 2: hotel count text, 3: date, 4: number of travelers */ __('%1$s and %2$s are open on %3$s for %4$d travelers.', 'the-readscope-tour-and-accommodation-booking'), $tourBit, $hotelBit, $pretty, $guests);
            } elseif ($count > 0) {
                $tourPattern = $guests === 1
                    ? /* translators: 1: number of tours, 2: date, 3: number of travelers */ _n('%1$d tour is open on %2$s for %3$d traveler.', '%1$d tours are open on %2$s for %3$d traveler.', $count, 'the-readscope-tour-and-accommodation-booking')
                    : /* translators: 1: number of tours, 2: date, 3: number of travelers */ _n('%1$d tour is open on %2$s for %3$d travelers.', '%1$d tours are open on %2$s for %3$d travelers.', $count, 'the-readscope-tour-and-accommodation-booking');
                $message = sprintf($tourPattern, $count, $pretty, $guests);
            } elseif ($hotelCount > 0) {
                $message = sprintf(/* translators: 1: hotel count text, 2: date, 3: number of travelers */ _n('%1$s is open on %2$s for %3$d travelers.', '%1$s are open on %2$s for %3$d travelers.', $hotelCount, 'the-readscope-tour-and-accommodation-booking'), $hotelBit, $pretty, $guests);
            } else {
                $message = __('No tours or hotels are open on that day. Try another date.', 'the-readscope-tour-and-accommodation-booking');
            }
            if ($place !== '') {
                $message .= ' ' . sprintf(/* translators: %s: destination */ __('Destination: %s', 'the-readscope-tour-and-accommodation-booking'), $place);
            }
        } elseif ($destination !== '') {
            $label = $place !== '' ? $place : $destination;
            $message = $hotelCount > 0
                ? sprintf(/* translators: %s: destination */ __('Tours and hotels in %s.', 'the-readscope-tour-and-accommodation-booking'), $label)
                : sprintf(/* translators: %s: destination */ __('Tours in %s.', 'the-readscope-tour-and-accommodation-booking'), $label);
        } else {
            $message = '';
        }

        if ($message !== '' && function_exists('readscope_bn_number')) {
            $banglaDigits = (function_exists('readscope_is_bengali') && readscope_is_bengali())
                || (bool) \Readscope\Config\Config::get('use_bangla_digits', false);
            if ($banglaDigits) {
                $message = readscope_bn_number($message);
            }
        }

        if ($message !== '') {
            \Readscope\Support\FrontendAssets::need();
        }

        $summary = $message === '' ? '' : '<div class="readscope-search-summary">' . esc_html($message) . '</div>';

        return $summary . $this->searchHotelCardsMarkup($hotelIds);
    }

    /**
     * True on the tour archive and on a destination or search that lists tours.
     */
    private function isTourListing(): bool
    {
        if (is_admin()) {
            return false;
        }

        $postType = get_query_var('post_type');

        return $postType === 'readscope_tour'
            || (is_array($postType) && in_array('readscope_tour', $postType, true))
            || is_post_type_archive('readscope_tour')
            || $this->searchedDestination() !== '';
    }

    /**
     * The archive query inherits the main loop. Leave other queries on the page alone.
     *
     * @param array<string, mixed> $block
     */
    private function isMainListingQuery(array $block): bool
    {
        $attrs = isset($block['attrs']) && is_array($block['attrs']) ? $block['attrs'] : [];
        $query = isset($attrs['query']) && is_array($attrs['query']) ? $attrs['query'] : [];
        if (!empty($query['inherit'])) {
            return true;
        }

        $postType = $query['postType'] ?? '';
        if (is_array($postType)) {
            return in_array('readscope_tour', $postType, true) || in_array('readscope_hotel', $postType, true);
        }

        return $postType === 'readscope_tour' || $postType === 'readscope_hotel';
    }

    /**
     * True on the hotel archive, when that page is not already a tour search.
     */
    private function isHotelListing(): bool
    {
        if (is_admin() || $this->isTourListing()) {
            return false;
        }

        $postType = get_query_var('post_type');

        return $postType === 'readscope_hotel'
            || (is_array($postType) && in_array('readscope_hotel', $postType, true))
            || is_post_type_archive('readscope_hotel');
    }

    /**
     * True when the tour archive is showing a search, not the plain tour list.
     */
    private function isTourSearch(): bool
    {
        if (is_admin()) {
            return false;
        }

        $postType = get_query_var('post_type');
        $isTour = $postType === 'readscope_tour'
            || (is_array($postType) && in_array('readscope_tour', $postType, true))
            || is_post_type_archive('readscope_tour');
        if (!$isTour) {
            return false;
        }

        return $this->searchedDestination() !== ''
            || \Readscope\Support\PublicSearch::hasDate()
            || \Readscope\Support\PublicSearch::hasGuests();
    }

    /**
     * Cards for the current page of the archive or search results. A destination can hold hotels as well.
     *
     * @param bool $withHeading Search pages name the list. The archive already has a title.
     */
    private function searchTourCardsMarkup(bool $withHeading = true): string
    {
        $query = $GLOBALS['wp_query'] ?? null;
        if (!$query instanceof \WP_Query || $query->posts === []) {
            return '';
        }

        $archive = get_post_type_archive_link('readscope_tour');
        if (!is_string($archive) || $archive === '') {
            $archive = home_url('/?post_type=readscope_tour');
        }

        ob_start();
        $sectionClass = $withHeading ? 'readscope-home-tours readscope-search-tours' : 'readscope-home-tours readscope-archive-tours';
        echo '<section class="' . esc_attr($sectionClass) . '">';
        if ($withHeading) {
            echo '<div class="readscope-home-tours-head">';
            echo '<h2>' . esc_html__('Tours you can book', 'the-readscope-tour-and-accommodation-booking') . '</h2>';
            echo '<a href="' . esc_url($archive) . '">' . esc_html__('See all tours', 'the-readscope-tour-and-accommodation-booking') . '</a>';
            echo '</div>';
        }
        echo '<div class="readscope-grid" style="--trv-grid-cols: 3;">';
        \Readscope\Support\QueryPrimer::listing($query->posts);
        foreach ($query->posts as $post) {
            if ($post instanceof \WP_Post && $post->post_type === 'readscope_hotel') {
                readscope_get_template('cards/hotel-card.php', ['hotel' => new \Readscope\Models\Hotel($post)]);
                continue;
            }
            if (!$post instanceof \WP_Post || $post->post_type !== 'readscope_tour') {
                continue;
            }
            $tour = new \Readscope\Models\Tour($post);
            readscope_get_template('cards/tour-card.php', ['tour' => $tour]);
        }
        echo '</div></section>';

        return ob_get_clean() ?: '';
    }

    /**
     * Hotel cards for the current page of the hotel archive.
     */
    private function archiveHotelCardsMarkup(): string
    {
        $query = $GLOBALS['wp_query'] ?? null;
        if (!$query instanceof \WP_Query || $query->posts === []) {
            return '';
        }

        ob_start();
        echo '<section class="readscope-home-hotels readscope-archive-hotels">';
        echo '<div class="readscope-grid" style="--trv-grid-cols: 3;">';
        $shown = 0;
        \Readscope\Support\QueryPrimer::listing($query->posts);
        foreach ($query->posts as $post) {
            if (!$post instanceof \WP_Post || $post->post_type !== 'readscope_hotel') {
                continue;
            }
            $hotel = new \Readscope\Models\Hotel($post);
            readscope_get_template('cards/hotel-card.php', ['hotel' => $hotel]);
            $shown++;
        }
        echo '</div></section>';
        $markup = ob_get_clean() ?: '';

        return $shown > 0 ? $markup : '';
    }

    /**
     * Destination from the search form, or from the destination archive the form redirects to.
     */
    private function searchedDestination(): string
    {
        $term = get_queried_object();
        if ($term instanceof \WP_Term && $term->taxonomy === 'readscope_destination') {
            return (string) $term->slug;
        }

        $fromQuery = get_query_var('readscope_destination');
        if (is_array($fromQuery)) {
            $fromQuery = reset($fromQuery);
        }
        if (is_string($fromQuery) && $fromQuery !== '') {
            return $fromQuery;
        }

        return \Readscope\Support\PublicSearch::destination();
    }

    /**
     * Hotel cards for a search. The tour list stays in the archive query below this.
     *
     * @param array<int> $ids
     */
    private function searchHotelCardsMarkup(array $ids): string
    {
        $ids = array_slice($ids, 0, 12);
        if ($ids === []) {
            return '';
        }

        $archive = get_post_type_archive_link('readscope_hotel');
        if (!is_string($archive) || $archive === '') {
            $archive = home_url('/?post_type=readscope_hotel');
        }

        ob_start();
        echo '<section class="readscope-home-hotels readscope-search-hotels">';
        echo '<div class="readscope-home-tours-head">';
        echo '<h2>' . esc_html__('Places to stay', 'the-readscope-tour-and-accommodation-booking') . '</h2>';
        echo '<a href="' . esc_url($archive) . '">' . esc_html__('See all hotels', 'the-readscope-tour-and-accommodation-booking') . '</a>';
        echo '</div>';
        echo '<div class="readscope-grid" style="--trv-grid-cols: 3;">';
        \Readscope\Support\QueryPrimer::listing($ids);
        foreach ($ids as $id) {
            $hotel = new \Readscope\Models\Hotel((int) $id);
            if ($hotel->getPost() === null) {
                continue;
            }
            readscope_get_template('cards/hotel-card.php', ['hotel' => $hotel]);
        }
        echo '</div></section>';

        return ob_get_clean() ?: '';
    }
}

