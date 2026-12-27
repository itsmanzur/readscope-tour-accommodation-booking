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

// WordPress changes its default theme between releases (7.2 ships Ipsum). Pin the theme the budgets and layout
// tests were written against, so a new WordPress release cannot move the numbers without a plugin change.
if (wp_get_theme('twentytwentyfive')->exists()) {
    switch_theme('twentytwentyfive');
    // WordPress hard-flushes the rewrite rules on the next request after a switch. The performance job's first request
    // runs with this plugin off, which would save rules without the tour and hotel URLs. The flush at the end of this
    // seed already writes the right rules.
    update_option('theme_switched', false);
}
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

// Demo items without a photo (photos stop after a while on slow servers) get one generated landscape picture.
$readscopeE2ePhoto = (int) get_option('readscope_e2e_photo', 0);
if (!$readscopeE2ePhoto || !get_post($readscopeE2ePhoto)) {
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $readscopeUpload = wp_upload_dir();
    $readscopeFile   = $readscopeUpload['path'] . '/readscope-e2e-photo.jpg';
    $readscopeCanvas = imagecreatetruecolor(1800, 1200);
    for ($readscopeY = 0; $readscopeY < 1200; $readscopeY += 40) {
        imagefilledrectangle($readscopeCanvas, 0, $readscopeY, 1800, $readscopeY + 40, imagecolorallocate($readscopeCanvas, 20, 90 + intdiv($readscopeY, 10), 140));
    }
    imagejpeg($readscopeCanvas, $readscopeFile, 80);
    $readscopeE2ePhoto = (int) wp_insert_attachment(
        ['post_mime_type' => 'image/jpeg', 'post_title' => 'E2E photo', 'post_status' => 'inherit'],
        $readscopeFile
    );
    wp_update_attachment_metadata($readscopeE2ePhoto, wp_generate_attachment_metadata($readscopeE2ePhoto, $readscopeFile));
    update_option('readscope_e2e_photo', $readscopeE2ePhoto);
}
foreach (get_posts(['post_type' => ['readscope_tour', 'readscope_hotel', 'readscope_room'], 'numberposts' => -1]) as $readscopeItem) {
    if (!has_post_thumbnail($readscopeItem)) {
        set_post_thumbnail($readscopeItem, $readscopeE2ePhoto);
    }
}

flush_rewrite_rules(false);
echo "E2E seed done\n";
