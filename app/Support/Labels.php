<?php
/**
 * Translated labels for stored status and method keys.
 *
 * @package Readscope\Support
 */

declare(strict_types=1);

namespace Readscope\Support;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Labels
 *
 * One place that turns a stored key ("partially_paid") into text a person reads, in the site language.
 */
class Labels
{
    /**
     * Booking status ("on_hold" -> "On Hold").
     */
    public static function bookingStatus(string $status): string
    {
        $labels = [
            'pending'   => __('Pending', 'the-readscope-tour-and-accommodation-booking'),
            'confirmed' => __('Confirmed', 'the-readscope-tour-and-accommodation-booking'),
            'on_hold'   => __('On Hold', 'the-readscope-tour-and-accommodation-booking'),
            'completed' => __('Completed', 'the-readscope-tour-and-accommodation-booking'),
            'cancelled' => __('Cancelled', 'the-readscope-tour-and-accommodation-booking'),
        ];

        return $labels[$status] ?? self::fallback($status);
    }

    /**
     * Payment status ("partially_paid" -> "Partially Paid").
     */
    public static function paymentStatus(string $status): string
    {
        $labels = [
            'pending'        => __('Pending', 'the-readscope-tour-and-accommodation-booking'),
            'paid'           => __('Paid', 'the-readscope-tour-and-accommodation-booking'),
            'partially_paid' => __('Partially Paid', 'the-readscope-tour-and-accommodation-booking'),
            'refunded'       => __('Refunded', 'the-readscope-tour-and-accommodation-booking'),
            'failed'         => __('Failed', 'the-readscope-tour-and-accommodation-booking'),
        ];

        return $labels[$status] ?? self::fallback($status);
    }

    /**
     * Payment method ("bank_transfer" -> "Bank Transfer"). Other plugins can name their own methods.
     */
    public static function paymentMethod(string $method): string
    {
        $labels = (array) apply_filters('readscope/payment_method_labels', [
            'bank_transfer'   => __('Bank Transfer', 'the-readscope-tour-and-accommodation-booking'),
            'cash_on_arrival' => __('Cash on Arrival', 'the-readscope-tour-and-accommodation-booking'),
            'offline'         => __('Offline', 'the-readscope-tour-and-accommodation-booking'),
            'cash'            => __('Cash', 'the-readscope-tour-and-accommodation-booking'),
            'manual_admin'    => __('Added by staff', 'the-readscope-tour-and-accommodation-booking'),
            'woocommerce'     => __('Online Payment', 'the-readscope-tour-and-accommodation-booking'),
            'bkash'           => 'bKash',
            'sslcommerz'      => 'SSLCommerz',
        ]);

        return isset($labels[$method]) ? (string) $labels[$method] : ucwords(str_replace('_', ' ', $method));
    }

    /**
     * Tour type ("multi_day" -> "Multi-Day Tour").
     */
    public static function tourType(string $type): string
    {
        $labels = [
            'single_day'      => __('Single Day Tour', 'the-readscope-tour-and-accommodation-booking'),
            'multi_day'       => __('Multi-Day Tour', 'the-readscope-tour-and-accommodation-booking'),
            'hourly'          => __('Hourly / Time Slot Activity', 'the-readscope-tour-and-accommodation-booking'),
            'fixed_departure' => __('Fixed Departure Tour', 'the-readscope-tour-and-accommodation-booking'),
        ];

        return $labels[$type] ?? ucwords(str_replace('_', ' ', $type));
    }

    private static function fallback(string $key): string
    {
        return ucfirst(str_replace('_', ' ', $key));
    }
}
