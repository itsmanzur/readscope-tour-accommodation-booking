<?php

declare(strict_types=1);

namespace Readscope\Admin\MetaBoxes;

use Readscope\Common\Abstracts\MetaBox;
use Readscope\PostTypes\HotelPostType;
use Readscope\PostTypes\RoomPostType;
use Readscope\PostTypes\TourPostType;
use Readscope\Support\Gallery;
use WP_Post;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Photo gallery box beside the cover image of tours, hotels and rooms.
 *
 * @package Readscope\Admin\MetaBoxes
 */
class GalleryMetaBox extends MetaBox
{
    protected string $id = 'readscope_gallery';
    protected string $title = 'Photo Gallery';
    protected string|array $postTypes = [TourPostType::POST_TYPE, HotelPostType::POST_TYPE, RoomPostType::POST_TYPE];
    protected string $context = 'side';
    protected string $priority = 'low';

    public function getTitle(): string
    {
        return __('Photo Gallery', 'the-readscope-tour-and-accommodation-booking');
    }

    public function render(WP_Post $post): void
    {
        $this->loadView('admin/metaboxes/gallery-metabox.php', ['photoIds' => Gallery::ids($post->ID)]);
    }

    public function save(int $postId, WP_Post $post): void
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- MetaBox::handleSave() verifies the nonce and edit_post capability before save() runs.
        if (!isset($_POST[Gallery::META])) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- See above.
        $ids = Gallery::sanitize(sanitize_text_field(wp_unslash((string) $_POST[Gallery::META])));
        if ($ids === '') {
            delete_post_meta($postId, Gallery::META);
            return;
        }

        update_post_meta($postId, Gallery::META, $ids);

        // Cards and search results show the cover photo. Someone who only filled the gallery still gets one.
        if (!has_post_thumbnail($postId)) {
            set_post_thumbnail($postId, (int) strtok($ids, ','));
        }
    }
}
