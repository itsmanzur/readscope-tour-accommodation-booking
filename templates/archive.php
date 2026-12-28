<?php
/**
 * The list of tours, of hotels, or of everything in one destination or activity, with the plugin's own cards.
 * Classic themes only: in block themes the cards replace the list inside the theme's own template.
 *
 * Copy to yourtheme/readscope/archive.php to change it. A theme file made for one of these lists, such as
 * archive-readscope_tour.php, is used instead of this one.
 *
 * @package Readscope Booking
 */

if (!defined('ABSPATH')) {
    exit;
}

readscope_template_header();
?>
<div class="readscope-archive">
    <div class="readscope-container">
        <header class="readscope-header-section">
            <h1 class="readscope-title"><?php echo wp_kses_post(get_the_archive_title()); ?></h1>
            <?php the_archive_description('<div class="readscope-archive-intro">', '</div>'); ?>
        </header>
        <?php
        do_action('readscope/listing');
        the_posts_pagination([
            'mid_size'  => 1,
            'prev_text' => esc_html__('Previous', 'the-readscope-tour-and-accommodation-booking'),
            'next_text' => esc_html__('Next', 'the-readscope-tour-and-accommodation-booking'),
        ]);
        ?>
    </div>
</div>
<?php
readscope_template_footer();
