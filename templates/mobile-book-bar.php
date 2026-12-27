<?php
/**
 * Price and booking button fixed to the bottom of the screen on phones and tablets.
 *
 * This template can be overridden by copying it to yourtheme/readscope/mobile-book-bar.php.
 *
 * @package Readscope Booking
 * @var string $readscopeTarget ID of the element the button jumps to.
 * @var float  $readscopePrice  Lowest price, 0 when there is none to show.
 * @var string $readscopeUnit   Text after the price, for example "/ night".
 * @var string $readscopeButton Button text.
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="readscope-book-bar" data-target="<?php echo esc_attr($readscopeTarget); ?>">
    <?php if ($readscopePrice > 0) : ?>
        <div class="readscope-book-bar__price">
            <span><?php esc_html_e('From', 'the-readscope-tour-and-accommodation-booking'); ?></span>
            <strong><?php echo esc_html(\Readscope\Support\Money::format($readscopePrice)); ?></strong>
            <span><?php echo esc_html($readscopeUnit); ?></span>
        </div>
    <?php endif; ?>
    <a class="readscope-btn readscope-btn-primary" href="#<?php echo esc_attr($readscopeTarget); ?>"><?php echo esc_html($readscopeButton); ?></a>
</div>
