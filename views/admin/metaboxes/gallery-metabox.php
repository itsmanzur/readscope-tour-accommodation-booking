<?php
/**
 * Photo gallery box (tours, hotels and rooms)
 *
 * @package Readscope Booking
 * @var array<int, int> $photoIds
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="readscope-gallery-field">
    <input type="hidden" name="<?php echo esc_attr(\Readscope\Support\Gallery::META); ?>" value="<?php echo esc_attr(implode(',', $photoIds)); ?>">

    <ul class="readscope-gallery-field__list" aria-label="<?php esc_attr_e('Gallery photos', 'the-readscope-tour-and-accommodation-booking'); ?>">
        <?php foreach ($photoIds as $readscopePhotoId) : ?>
            <li data-id="<?php echo esc_attr((string) $readscopePhotoId); ?>">
                <?php echo wp_get_attachment_image($readscopePhotoId, 'thumbnail'); ?>
            </li>
        <?php endforeach; ?>
    </ul>

    <button type="button" class="button readscope-gallery-field__add">
        <span class="dashicons dashicons-format-gallery" aria-hidden="true"></span>
        <?php esc_html_e('Add photos', 'the-readscope-tour-and-accommodation-booking'); ?>
    </button>
    <p class="description"><?php esc_html_e('Pick several photos at once. Drag them, or use the arrows, to change the order.', 'the-readscope-tour-and-accommodation-booking'); ?></p>
</div>
