<?php
/**
 * Room Card Template
 *
 * @package Readscope Booking
 * @var array{link: string, title: string, image: string, guests: int, bed: string, size: string, price: string} $room
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!isset($room) || !is_array($room)) {
    return;
}
?>
<div class="readscope-card readscope-room-tile">
    <div class="readscope-card-thumb">
        <a href="<?php echo esc_url($room['link']); ?>" tabindex="-1" aria-hidden="true">
            <?php if ($room['image'] !== '') : ?>
                <?php echo $room['image']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- <img> built and escaped by WordPress. ?>
            <?php else : ?>
                <div class="readscope-placeholder-img"><span class="dashicons dashicons-building"></span></div>
            <?php endif; ?>
        </a>
    </div>

    <div class="readscope-card-body">
        <div class="readscope-card-meta">
            <span class="meta-item"><span class="dashicons dashicons-groups"></span> <?php
            /* translators: %d: guests who fit in the room */
            echo esc_html(sprintf(__('Up to %d Guests', 'the-readscope-tour-and-accommodation-booking'), $room['guests']));
            ?></span>
            <?php if ($room['bed'] !== '') : ?>
                <span class="meta-item"><span class="dashicons dashicons-admin-home"></span> <?php echo esc_html($room['bed']); ?></span>
            <?php endif; ?>
            <?php if ($room['size'] !== '') : ?>
                <span class="meta-item"><span class="dashicons dashicons-editor-expand"></span> <?php echo esc_html($room['size']); ?></span>
            <?php endif; ?>
        </div>

        <h3 class="readscope-card-title">
            <a href="<?php echo esc_url($room['link']); ?>"><?php echo esc_html($room['title']); ?></a>
        </h3>

        <div class="readscope-card-footer">
            <div class="readscope-price-box">
                <span class="price-val"><?php echo esc_html($room['price']); ?></span>
                <span class="price-unit">/ <?php esc_html_e('night', 'the-readscope-tour-and-accommodation-booking'); ?></span>
            </div>
            <a href="<?php echo esc_url($room['link']); ?>" class="readscope-btn readscope-btn-sm"><?php esc_html_e('View room', 'the-readscope-tour-and-accommodation-booking'); ?> &rarr;</a>
        </div>
    </div>
</div>
