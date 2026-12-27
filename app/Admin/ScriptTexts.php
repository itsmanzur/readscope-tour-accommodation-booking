<?php
/**
 * Translated texts for the admin scripts.
 *
 * @package Readscope\Admin
 */

declare(strict_types=1);

namespace Readscope\Admin;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class ScriptTexts
 *
 * Each script looks a text up by its English wording, and shows the English wording when a text is missing here.
 */
class ScriptTexts
{
    /**
     * Texts of assets/js/admin.js.
     *
     * @return array<string, string>
     */
    public static function admin(): array
    {
        return [
            'Copied!' => __('Copied!', 'the-readscope-tour-and-accommodation-booking'),
            'Copy this shortcode manually:' => __('Copy this shortcode manually:', 'the-readscope-tour-and-accommodation-booking'),
            'Are you sure you want to import sample tours, hotels, and rooms data? This will add starter packages.' => __('Are you sure you want to import sample tours, hotels, and rooms data? This will add starter packages.', 'the-readscope-tour-and-accommodation-booking'),
            'Importing Starter Packages...' => __('Importing Starter Packages...', 'the-readscope-tour-and-accommodation-booking'),
            'Imported Successfully!' => __('Imported Successfully!', 'the-readscope-tour-and-accommodation-booking'),
            'Sample data imported successfully!' => __('Sample data imported successfully!', 'the-readscope-tour-and-accommodation-booking'),
            'An error occurred while importing sample data.' => __('An error occurred while importing sample data.', 'the-readscope-tour-and-accommodation-booking'),
            /* translators: placeholders are filled in by the script: numbers, codes or labels */
            'Change status of booking #%1$s to "%2$s"?' => __('Change status of booking #%1$s to "%2$s"?', 'the-readscope-tour-and-accommodation-booking'),
            'Could not update status.' => __('Could not update status.', 'the-readscope-tour-and-accommodation-booking'),
            'Network error while updating booking status.' => __('Network error while updating booking status.', 'the-readscope-tour-and-accommodation-booking'),
            /* translators: placeholders are filled in by the script: numbers, codes or labels */
            'Revoke all voucher and calendar links already shared for booking #%s?' => __('Revoke all voucher and calendar links already shared for booking #%s?', 'the-readscope-tour-and-accommodation-booking'),
            'Request finished.' => __('Request finished.', 'the-readscope-tour-and-accommodation-booking'),
            'Network error while revoking links.' => __('Network error while revoking links.', 'the-readscope-tour-and-accommodation-booking'),
            'Creating Booking...' => __('Creating Booking...', 'the-readscope-tour-and-accommodation-booking'),
            'Booking created successfully!' => __('Booking created successfully!', 'the-readscope-tour-and-accommodation-booking'),
            'Error creating manual booking.' => __('Error creating manual booking.', 'the-readscope-tour-and-accommodation-booking'),
            'Network error creating booking.' => __('Network error creating booking.', 'the-readscope-tour-and-accommodation-booking'),
            'Error updating inquiry.' => __('Error updating inquiry.', 'the-readscope-tour-and-accommodation-booking'),
            'Are you sure you want to permanently delete this inquiry?' => __('Are you sure you want to permanently delete this inquiry?', 'the-readscope-tour-and-accommodation-booking'),
            'Error deleting inquiry.' => __('Error deleting inquiry.', 'the-readscope-tour-and-accommodation-booking'),
            'Please enter an email address.' => __('Please enter an email address.', 'the-readscope-tour-and-accommodation-booking'),
            'Sending...' => __('Sending...', 'the-readscope-tour-and-accommodation-booking'),
            'Test email sent!' => __('Test email sent!', 'the-readscope-tour-and-accommodation-booking'),
            'Failed to send.' => __('Failed to send.', 'the-readscope-tour-and-accommodation-booking'),
            'Network error while sending test email.' => __('Network error while sending test email.', 'the-readscope-tour-and-accommodation-booking'),
            'Please enter a Webhook Target URL first.' => __('Please enter a Webhook Target URL first.', 'the-readscope-tour-and-accommodation-booking'),
            'Testing...' => __('Testing...', 'the-readscope-tour-and-accommodation-booking'),
            'Webhook test successful!' => __('Webhook test successful!', 'the-readscope-tour-and-accommodation-booking'),
            'Webhook ping failed.' => __('Webhook ping failed.', 'the-readscope-tour-and-accommodation-booking'),
            'Network error while contacting test endpoint.' => __('Network error while contacting test endpoint.', 'the-readscope-tour-and-accommodation-booking'),
            /* translators: placeholders are filled in by the script: numbers, codes or labels */
            'Booking #%s' => __('Booking #%s', 'the-readscope-tour-and-accommodation-booking'),
            'Loading activity logs...' => __('Loading activity logs...', 'the-readscope-tour-and-accommodation-booking'),
            'Failed to load logs.' => __('Failed to load logs.', 'the-readscope-tour-and-accommodation-booking'),
            'Adding...' => __('Adding...', 'the-readscope-tour-and-accommodation-booking'),
            'Error recording note.' => __('Error recording note.', 'the-readscope-tour-and-accommodation-booking'),
            'Network error while adding note.' => __('Network error while adding note.', 'the-readscope-tour-and-accommodation-booking'),
            'Calculating...' => __('Calculating...', 'the-readscope-tour-and-accommodation-booking'),
            'Dry-Run Scan Results:' => __('Dry-Run Scan Results:', 'the-readscope-tour-and-accommodation-booking'),
            /* translators: placeholders are filled in by the script: numbers, codes or labels */
            '%1$s completed or cancelled booking(s) can be anonymized, and %2$s inquiries can be deleted.' => __('%1$s completed or cancelled booking(s) can be anonymized, and %2$s inquiries can be deleted.', 'the-readscope-tour-and-accommodation-booking'),
            'Failed to calculate retention counts.' => __('Failed to calculate retention counts.', 'the-readscope-tour-and-accommodation-booking'),
            'Network error during dry-run scan.' => __('Network error during dry-run scan.', 'the-readscope-tour-and-accommodation-booking'),
            'Saving...' => __('Saving...', 'the-readscope-tour-and-accommodation-booking'),
            'Payment updated successfully!' => __('Payment updated successfully!', 'the-readscope-tour-and-accommodation-booking'),
            'Failed to update payment.' => __('Failed to update payment.', 'the-readscope-tour-and-accommodation-booking'),
            'Connection error. Please try again.' => __('Connection error. Please try again.', 'the-readscope-tour-and-accommodation-booking'),
        ];
    }

    /**
     * Texts of assets/js/admin-metabox.js.
     *
     * @return array<string, string>
     */
    public static function metabox(): array
    {
        return [
            'Failed to load availability calendar.' => __('Failed to load availability calendar.', 'the-readscope-tour-and-accommodation-booking'),
            'Error loading calendar.' => __('Error loading calendar.', 'the-readscope-tour-and-accommodation-booking'),
            'Network error while loading availability.' => __('Network error while loading availability.', 'the-readscope-tour-and-accommodation-booking'),
            'Network connection error.' => __('Network connection error.', 'the-readscope-tour-and-accommodation-booking'),
            'Failed to update availability.' => __('Failed to update availability.', 'the-readscope-tour-and-accommodation-booking'),
            'Availability updated successfully!' => __('Availability updated successfully!', 'the-readscope-tour-and-accommodation-booking'),
            'Network request failed.' => __('Network request failed.', 'the-readscope-tour-and-accommodation-booking'),
            /* translators: placeholders are filled in by the script: numbers, codes or labels */
            '%1$s of %2$s available, price %3$s' => __('%1$s of %2$s available, price %3$s', 'the-readscope-tour-and-accommodation-booking'),
            'Custom Price Override' => __('Custom Price Override', 'the-readscope-tour-and-accommodation-booking'),
            'Capacity:' => __('Capacity:', 'the-readscope-tour-and-accommodation-booking'),
            'Booked:' => __('Booked:', 'the-readscope-tour-and-accommodation-booking'),
            /* translators: placeholders are filled in by the script: numbers, codes or labels */
            'Day / Stage: %s' => __('Day / Stage: %s', 'the-readscope-tour-and-accommodation-booking'),
            'Day #' => __('Day #', 'the-readscope-tour-and-accommodation-booking'),
            'Day Title' => __('Day Title', 'the-readscope-tour-and-accommodation-booking'),
            'e.g. City Tour & Sunset Cruise' => __('e.g. City Tour & Sunset Cruise', 'the-readscope-tour-and-accommodation-booking'),
            'Included Meals' => __('Included Meals', 'the-readscope-tour-and-accommodation-booking'),
            'Breakfast, Lunch' => __('Breakfast, Lunch', 'the-readscope-tour-and-accommodation-booking'),
            'Description & Details' => __('Description & Details', 'the-readscope-tour-and-accommodation-booking'),
            'e.g. Hotel Pickup and Drop-off' => __('e.g. Hotel Pickup and Drop-off', 'the-readscope-tour-and-accommodation-booking'),
            'e.g. Personal Expenses & Tips' => __('e.g. Personal Expenses & Tips', 'the-readscope-tour-and-accommodation-booking'),
            'Question & Answer' => __('Question & Answer', 'the-readscope-tour-and-accommodation-booking'),
            'Question' => __('Question', 'the-readscope-tour-and-accommodation-booking'),
            'e.g. Is lunch provided?' => __('e.g. Is lunch provided?', 'the-readscope-tour-and-accommodation-booking'),
            'Answer' => __('Answer', 'the-readscope-tour-and-accommodation-booking'),
        ];
    }
}
