<?php
/**
 * Page across the full width of the window, between the theme's header and footer.
 *
 * @package Readscope Booking
 */

if (!defined('ABSPATH')) {
    exit;
}

// Before the header: blocks add their styles to the head while they render.
$readscopeContent = \Readscope\Templates\PageView::content();

readscope_template_header();
?>
<div class="rs-tpl-page"<?php echo readscope_is_bengali() ? ' lang="bn"' : ''; ?>>
    <?php echo $readscopeContent; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Result of the_content(). ?>
</div>
<?php
readscope_template_footer();
