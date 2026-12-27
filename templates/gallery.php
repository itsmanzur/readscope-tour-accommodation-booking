<?php
/**
 * Photos of a tour or hotel page: the cover photo with the gallery beside it, a swipe strip on phones.
 *
 * This template can be overridden by copying it to yourtheme/readscope/gallery.php.
 *
 * @package Readscope Booking
 * @var int    $readscopePostId     Tour or hotel.
 * @var string $readscopeCoverSizes `sizes` of the cover photo when it is the only one.
 */

if (!defined('ABSPATH')) {
    exit;
}

$readscopePhotos = \Readscope\Support\Gallery::photos($readscopePostId);
$readscopeTotal  = count($readscopePhotos);
if ($readscopeTotal === 0) {
    return;
}

// One photo keeps the full-width banner; the others show 2, 3 or 5 tiles and the rest in the viewer.
$readscopeTiles = $readscopeTotal >= 5 ? 5 : min(3, $readscopeTotal);
?>
<div class="readscope-featured-banner readscope-gallery readscope-gallery--<?php echo esc_attr((string) $readscopeTiles); ?>" data-readscope-gallery>
    <?php foreach ($readscopePhotos as $readscopeIndex => $readscopePhotoId) : ?>
        <button type="button" class="readscope-gallery-item<?php echo $readscopeIndex >= $readscopeTiles ? ' is-extra' : ''; ?>" aria-label="<?php
        /* translators: 1: number of this photo, 2: number of photos */
        echo esc_attr(sprintf(__('Open photo %1$d of %2$d', 'the-readscope-tour-and-accommodation-booking'), $readscopeIndex + 1, $readscopeTotal));
        ?>">
            <?php
            $readscopeAlt  = trim((string) get_post_meta($readscopePhotoId, '_wp_attachment_image_alt', true)) ?: get_the_title($readscopePostId);
            $readscopeAttr = $readscopeIndex === 0
                ? \Readscope\Support\Images::coverAttributes($readscopeCoverSizes, $readscopePostId)
                : ['class' => 'readscope-gallery-img', 'loading' => 'lazy', 'sizes' => \Readscope\Support\Images::GALLERY_SIZES];
            $readscopeAttr['alt']           = $readscopeAlt;
            $readscopeAttr['data-full-src'] = (string) wp_get_attachment_image_url($readscopePhotoId, 'full');
            echo wp_get_attachment_image($readscopePhotoId, $readscopeIndex === 0 ? 'large' : 'readscope-card', false, $readscopeAttr);
            ?>
        </button>
    <?php endforeach; ?>
    <?php if ($readscopeTotal > 1) : ?>
        <span class="readscope-gallery-count" aria-hidden="true"><span class="dashicons dashicons-format-gallery"></span> <?php echo esc_html(number_format_i18n($readscopeTotal)); ?></span>
    <?php endif; ?>
</div>
