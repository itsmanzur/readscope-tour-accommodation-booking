<?php
/**
 * Contact Form Template
 *
 * @package Readscope Booking
 */

if (!defined('ABSPATH')) {
    exit;
}

$readscopeFormId = wp_unique_id('readscope-contact-');
?>
<form class="readscope-contact-form" method="post">
    <div style="display:none !important;" aria-hidden="true">
        <input type="text" name="readscope_inq_hp" value="" tabindex="-1" autocomplete="off">
    </div>
    <input type="hidden" name="action" value="readscope_submit_inquiry">
    <p>
        <label for="<?php echo esc_attr($readscopeFormId); ?>-name"><?php esc_html_e('Your name', 'the-readscope-tour-and-accommodation-booking'); ?></label>
        <input type="text" id="<?php echo esc_attr($readscopeFormId); ?>-name" name="customer_name" autocomplete="name" required>
    </p>
    <div class="readscope-contact-row">
        <p>
            <label for="<?php echo esc_attr($readscopeFormId); ?>-email"><?php esc_html_e('Your email', 'the-readscope-tour-and-accommodation-booking'); ?></label>
            <input type="email" id="<?php echo esc_attr($readscopeFormId); ?>-email" name="customer_email" autocomplete="email" required>
        </p>
        <p>
            <label for="<?php echo esc_attr($readscopeFormId); ?>-phone"><?php esc_html_e('Phone (optional)', 'the-readscope-tour-and-accommodation-booking'); ?></label>
            <input type="tel" id="<?php echo esc_attr($readscopeFormId); ?>-phone" name="customer_phone" autocomplete="tel">
        </p>
    </div>
    <p>
        <label for="<?php echo esc_attr($readscopeFormId); ?>-message"><?php esc_html_e('Your message', 'the-readscope-tour-and-accommodation-booking'); ?></label>
        <textarea id="<?php echo esc_attr($readscopeFormId); ?>-message" name="message" rows="5" required></textarea>
    </p>
    <?php if (\Readscope\Config\Config::get('require_consent', false)) : ?>
        <p class="readscope-consent-row">
            <input type="checkbox" name="consent" id="<?php echo esc_attr($readscopeFormId); ?>-consent" value="1" required>
            <label for="<?php echo esc_attr($readscopeFormId); ?>-consent"><?php echo wp_kses_post(\Readscope\Support\Privacy::getRenderedConsentLabel()); ?></label>
        </p>
    <?php endif; ?>
    <div class="inquiry-alert" role="status" hidden></div>
    <button type="submit" class="readscope-btn readscope-btn-primary"><?php esc_html_e('Send message', 'the-readscope-tour-and-accommodation-booking'); ?></button>
</form>
