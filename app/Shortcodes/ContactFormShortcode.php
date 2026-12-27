<?php

declare(strict_types=1);

namespace Readscope\Shortcodes;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Shortcode: [readscope_contact_form]
 *
 * A question to the business that is not about one tour or room. Messages arrive under Readscope > Inquiries.
 *
 * @package Readscope\Shortcodes
 */
class ContactFormShortcode
{
    public static function register(): void
    {
        add_shortcode('readscope_contact_form', [self::class, 'render']);
    }

    /**
     * @param array<string, mixed>|string $atts
     */
    public static function render(array|string $atts = []): string
    {
        \Readscope\Support\FrontendAssets::need('contact');

        ob_start();
        readscope_get_template('contact-form.php');

        return ob_get_clean() ?: '';
    }
}
