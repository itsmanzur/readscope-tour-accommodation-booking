<?php
/**
 * E2E fixture data. Run inside WordPress: `wp eval-file tests/e2e/seed.php`.
 * Idempotent: the demo importer skips itself when demo content exists, pages are matched by slug, and page
 * settings are only filled in when the site has none.
 */

if (!defined('ABSPATH')) {
    exit(1);
}

update_option('permalink_structure', '/%postname%/');
\Readscope\Database\Seeder::run();

$readscopeE2ePages = [
    'e2e-listing'   => ['E2E Listing', '[readscope_search_bar] [readscope_tours limit="3"] [readscope_hotels limit="2"]'],
    'e2e-thank-you' => ['E2E Thank You', '[readscope_thank_you]'],
    'e2e-lookup'    => ['E2E Booking Lookup', '[readscope_booking_lookup]'],
    'e2e-plain'     => ['E2E Plain Page', 'A page with no booking content.'],
    'e2e-filter'    => ['E2E Filter', '[readscope_filter_search]'],
];
$readscopeE2eIds = [];
foreach ($readscopeE2ePages as $readscopeSlug => [$readscopeTitle, $readscopeContent]) {
    $readscopeExisting = get_page_by_path($readscopeSlug);
    $readscopeE2eIds[$readscopeSlug] = $readscopeExisting ? (int) $readscopeExisting->ID : (int) wp_insert_post([
        'post_type'    => 'page',
        'post_status'  => 'publish',
        'post_name'    => $readscopeSlug,
        'post_title'   => $readscopeTitle,
        'post_content' => $readscopeContent,
    ]);
}

$readscopeSettings = get_option('readscope_settings', []);
$readscopeSettings = is_array($readscopeSettings) ? $readscopeSettings : [];
if (empty($readscopeSettings['thankyou_page_id'])) {
    $readscopeSettings['thankyou_page_id']       = $readscopeE2eIds['e2e-thank-you'];
    $readscopeSettings['redirect_after_booking'] = 'thankyou';
}
if (empty($readscopeSettings['lookup_page_id'])) {
    $readscopeSettings['lookup_page_id'] = $readscopeE2eIds['e2e-lookup'];
}
update_option('readscope_settings', $readscopeSettings);

flush_rewrite_rules(false);
echo "E2E seed done\n";
