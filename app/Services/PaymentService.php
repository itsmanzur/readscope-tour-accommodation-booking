<?php

declare(strict_types=1);

namespace Readscope\Services;

use Readscope\Common\Container;
use Readscope\Config\Config;
use Readscope\Shortcodes\BookingLookupShortcode;
use Readscope\Shortcodes\ThankYouShortcode;
use Readscope\Support\ClientIp;
use Readscope\Support\Money;
use Readscope\Support\RateLimiter;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class PaymentService
 *
 * Manages offline payment methods (Structured Bank Transfer, Cash on Arrival),
 * customer transaction reference submissions, and admin payment status updates.
 *
 * @package Readscope\Services
 */
class PaymentService
{
    /**
     * Retrieve all active offline payment methods and their display configuration.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getOfflinePaymentMethods(): array
    {
        $bankEnabled = (bool) Config::get('bank_transfer_enabled', true);
        $cashEnabled = (bool) Config::get('cash_on_arrival_enabled', true);

        $methods = [];

        if ($bankEnabled) {
            $methods['bank_transfer'] = [
                'id'          => 'bank_transfer',
                'enabled'     => true,
                'title'       => __('Direct Bank Transfer', 'the-readscope-tour-and-accommodation-booking'),
                'description' => __('Make your payment directly into our bank account. Please use your Booking Reference Code as the payment reference.', 'the-readscope-tour-and-accommodation-booking'),
                'details'     => $this->getBankDetails(),
            ];
        }

        if ($cashEnabled) {
            $methods['cash_on_arrival'] = [
                'id'           => 'cash_on_arrival',
                'enabled'      => true,
                'title'        => __('Cash on Arrival / Pay at Check-in', 'the-readscope-tour-and-accommodation-booking'),
                'description'  => __('Pay in cash or card at our welcome desk or tour guide upon arrival.', 'the-readscope-tour-and-accommodation-booking'),
                'instructions' => (string) Config::get('cash_on_arrival_instructions', ''),
            ];
        }

        // Generic fallback if neither specific method is configured
        if (empty($methods)) {
            $methods['offline'] = [
                'id'           => 'offline',
                'enabled'      => true,
                'title'        => __('Offline / Manual Payment', 'the-readscope-tour-and-accommodation-booking'),
                'description'  => __('Manual payment arrangement with tour operator.', 'the-readscope-tour-and-accommodation-booking'),
                'instructions' => (string) Config::get('offline_payment_instructions', ''),
            ];
        }

        return $methods;
    }

    /**
     * Get structured bank transfer account details from configuration.
     *
     * @return array{
     *     bank_name: string,
     *     account_name: string,
     *     account_number: string,
     *     iban: string,
     *     swift_routing: string,
     *     branch: string,
     *     instructions: string
     * }
     */
    public function getBankDetails(): array
    {
        return [
            'bank_name'      => (string) Config::get('bank_name', ''),
            'account_name'   => (string) Config::get('bank_account_name', ''),
            'account_number' => (string) Config::get('bank_account_number', ''),
            'iban'           => (string) Config::get('bank_iban', ''),
            'swift_routing'  => (string) Config::get('bank_swift_routing', ''),
            'branch'         => (string) Config::get('bank_branch', ''),
            'instructions'   => (string) Config::get('bank_instructions', ''),
        ];
    }

    /**
     * Render structured, copy-friendly HTML card for Bank Transfer details.
     *
     * @return string
     */
    public function getBankDetailsHtml(): string
    {
        $b = $this->getBankDetails();

        if (empty($b['bank_name']) && empty($b['account_number'])) {
            $generic = (string) Config::get('offline_payment_instructions', '');
            return !empty($generic) ? '<div class="readscope-offline-text">' . nl2br(esc_html($generic)) . '</div>' : '';
        }

        ob_start();
        ?>
        <div class="readscope-bank-details-card">
            <div class="bank-card-header">
                <h4>🏦 <?php esc_html_e('Bank Account Details', 'the-readscope-tour-and-accommodation-booking'); ?></h4>
            </div>
            <table class="readscope-bank-table">
                <tbody>
                    <?php if (!empty($b['bank_name'])) : ?>
                        <tr>
                            <th><?php esc_html_e('Bank Name:', 'the-readscope-tour-and-accommodation-booking'); ?></th>
                            <td><strong><?php echo esc_html($b['bank_name']); ?></strong></td>
                        </tr>
                    <?php endif; ?>
                    <?php if (!empty($b['account_name'])) : ?>
                        <tr>
                            <th><?php esc_html_e('Account Name:', 'the-readscope-tour-and-accommodation-booking'); ?></th>
                            <td><?php echo esc_html($b['account_name']); ?></td>
                        </tr>
                    <?php endif; ?>
                    <?php if (!empty($b['account_number'])) : ?>
                        <tr>
                            <th><?php esc_html_e('Account Number:', 'the-readscope-tour-and-accommodation-booking'); ?></th>
                            <td>
                                <code class="copyable-account"><?php echo esc_html($b['account_number']); ?></code>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php if (!empty($b['iban'])) : ?>
                        <tr>
                            <th><?php esc_html_e('IBAN:', 'the-readscope-tour-and-accommodation-booking'); ?></th>
                            <td><code><?php echo esc_html($b['iban']); ?></code></td>
                        </tr>
                    <?php endif; ?>
                    <?php if (!empty($b['swift_routing'])) : ?>
                        <tr>
                            <th><?php esc_html_e('SWIFT / BIC / Routing:', 'the-readscope-tour-and-accommodation-booking'); ?></th>
                            <td><code><?php echo esc_html($b['swift_routing']); ?></code></td>
                        </tr>
                    <?php endif; ?>
                    <?php if (!empty($b['branch'])) : ?>
                        <tr>
                            <th><?php esc_html_e('Branch:', 'the-readscope-tour-and-accommodation-booking'); ?></th>
                            <td><?php echo esc_html($b['branch']); ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <?php if (!empty($b['instructions'])) : ?>
                <div class="bank-instructions-note">
                    <p>💡 <em><?php echo nl2br(esc_html($b['instructions'])); ?></em></p>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean() ?: '';
    }

    /**
     * Submit customer transaction / bank deposit reference number.
     *
     * @param string      $bookingCode
     * @param string      $transactionId
     * @param string|null $token
     * @param string|null $customerEmail
     * @param string|null $notes
     * @return array{success: bool, message: string}
     */
    public function submitTransactionReference(
        string $bookingCode,
        string $transactionId,
        ?string $token = null,
        ?string $customerEmail = null,
        ?string $notes = null
    ): array {
        global $wpdb;

        $cleanCode = strtoupper(sanitize_text_field(trim($bookingCode)));
        $cleanTxn  = sanitize_text_field(trim($transactionId));

        if (empty($cleanCode) || empty($cleanTxn)) {
            return [
                'success' => false,
                'message' => __('Please provide a valid booking code and transaction reference.', 'the-readscope-tour-and-accommodation-booking'),
            ];
        }

        // Public endpoint: limit attempts per visitor so booking codes cannot be probed.
        if (!RateLimiter::hit('readscope_rl_payref_' . md5(ClientIp::get()), 10, 600)) {
            return [
                'success' => false,
                'message' => __('Too many attempts. Please wait a few minutes before trying again.', 'the-readscope-tour-and-accommodation-booking'),
            ];
        }

        $bookingsTable = $wpdb->prefix . 'readscope_bookings';

        // phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $booking = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$bookingsTable} WHERE booking_code = %s LIMIT 1",
            $cleanCode
        ));
        // phpcs:enable WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

        if (!$booking) {
            return [
                'success' => false,
                'message' => __('No reservation was found matching this reference code.', 'the-readscope-tour-and-accommodation-booking'),
            ];
        }

        // Booking code plus email is not a write credential. The argument stays so older forms can keep posting it.
        if (is_string($customerEmail)) {
            $customerEmail = trim($customerEmail);
        }

        // Security Authentication
        $isAuthorized = false;

        // 1. HMAC Thank You token verification
        if (!empty($token) && ThankYouShortcode::verifyThankYouToken((int) $booking->id, $token)) {
            $isAuthorized = true;
        }

        // 2. Voucher token verification
        if (!$isAuthorized && !empty($token)) {
            if (BookingLookupShortcode::verifyVoucherToken((int) $booking->id, (string) $booking->customer_email, $booking->access_key ?? null, (string) $token)) {
                $isAuthorized = true;
            }
        }

        // 3. The account the booking is already tied to
        if (!$isAuthorized && is_user_logged_in()) {
            $currentUser = wp_get_current_user();
            if ((int) $currentUser->ID > 0 && (int) $booking->customer_id === (int) $currentUser->ID) {
                $isAuthorized = true;
            }
        }

        // 4. Admin check
        if (!$isAuthorized && current_user_can('manage_readscope_bookings')) {
            $isAuthorized = true;
        }

        if (!$isAuthorized) {
            return [
                'success' => false,
                'message' => __('Unauthorized access. Could not verify booking authorization.', 'the-readscope-tour-and-accommodation-booking'),
            ];
        }

        $now     = current_time('mysql');
        $oldNote = (string) ($booking->admin_notes ?? '');
        $noteMsg = sprintf('[%s] %s: %s', $now, __('Customer submitted payment reference', 'the-readscope-tour-and-accommodation-booking'), $cleanTxn);
        if (!empty($notes)) {
            $noteMsg .= ' (' . sanitize_text_field($notes) . ')';
        }
        $newNotes = trim($oldNote . "\n" . $noteMsg);

        // phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $updated = $wpdb->update(
            $bookingsTable,
            [
                'transaction_id' => $cleanTxn,
                'admin_notes'    => $newNotes,
                'updated_at'     => current_time('mysql', true),
            ],
            ['id' => (int) $booking->id]
        );
        // phpcs:enable WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

        if ($updated === false) {
            return [
                'success' => false,
                'message' => __('Could not save the payment reference. Please try again.', 'the-readscope-tour-and-accommodation-booking'),
            ];
        }

        LogService::log(
            (int) $booking->id,
            'payment_reference_submitted',
            sprintf(/* translators: 1: transaction reference, 2: booking code */ __('Customer submitted transaction reference %1$s for booking #%2$s', 'the-readscope-tour-and-accommodation-booking'), $cleanTxn, $cleanCode)
        );

        do_action('readscope/payment_reference_submitted', (int) $booking->id, $cleanTxn);

        return [
            'success' => true,
            'message' => __('Payment reference submitted successfully. Our accounts team will review and confirm your booking.', 'the-readscope-tour-and-accommodation-booking'),
        ];
    }

    /**
     * Admin action: Record received payment, adjust paid/due amounts, and update status.
     *
     * @param int                  $bookingId
     * @param array<string, mixed> $data
     * @return array{success: bool, message: string, booking?: array<string, mixed>}
     */
    public function recordPayment(int $bookingId, array $data): array
    {
        if (!current_user_can('manage_readscope_bookings')) {
            return [
                'success' => false,
                'message' => __('Unauthorized access. You do not have permission to record payments.', 'the-readscope-tour-and-accommodation-booking'),
            ];
        }

        if ($bookingId <= 0) {
            return [
                'success' => false,
                'message' => __('Invalid booking ID.', 'the-readscope-tour-and-accommodation-booking'),
            ];
        }

        global $wpdb;
        $bookingsTable = $wpdb->prefix . 'readscope_bookings';

        // phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $booking = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$bookingsTable} WHERE id = %d LIMIT 1", $bookingId));
        // phpcs:enable WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

        if (!$booking) {
            return [
                'success' => false,
                'message' => __('Booking record not found.', 'the-readscope-tour-and-accommodation-booking'),
            ];
        }

        $totalAmount   = (float) ($booking->total_amount ?? 0.0);
        $alreadyPaid   = max(0.0, (float) ($booking->paid_amount ?? 0.0));
        $paymentStatus = in_array($data['payment_status'] ?? '', ['paid', 'partially_paid', 'pending', 'refunded'], true)
            ? (string) $data['payment_status']
            : '';
        // Without an amount, a payment covers what is still due and a refund returns what was paid.
        $fullAmount    = $paymentStatus === 'refunded' ? $alreadyPaid : max(0.0, $totalAmount - $alreadyPaid);
        $incoming      = isset($data['amount']) ? max(0.0, (float) $data['amount']) : $fullAmount;

        if ($paymentStatus === 'refunded') {
            $paidAmount = max(0.0, round($alreadyPaid - $incoming, 2));
        } else {
            $paidAmount = min($totalAmount, round($alreadyPaid + $incoming, 2));
        }

        // The status follows the money: "paid" with a balance left, or "pending" after a deposit, would
        // hide the balance from the reports and the payment links.
        if ($paymentStatus !== 'refunded') {
            $paymentStatus = $paidAmount + 0.009 >= $totalAmount ? 'paid' : ($paidAmount > 0 ? 'partially_paid' : 'pending');
        }

        $dueAmount     = max(0.0, round($totalAmount - $paidAmount, 2));
        $paymentMethod = sanitize_text_field((string) ($data['payment_method'] ?? ($booking->payment_method ?: 'bank_transfer')));
        $transactionId = sanitize_text_field((string) ($data['transaction_id'] ?? ($booking->transaction_id ?: '')));
        $autoConfirm   = !empty($data['auto_confirm']);
        $note          = sanitize_textarea_field((string) ($data['note'] ?? ''));
        $now           = current_time('mysql');

        $oldNotes = (string) ($booking->admin_notes ?? '');
        $noteText = sprintf(
            '[%s] %s: %s (%s) via %s. %s',
            $now,
            __('Payment Recorded', 'the-readscope-tour-and-accommodation-booking'),
            Money::format($incoming),
            \Readscope\Support\Labels::paymentStatus($paymentStatus),
            \Readscope\Support\Labels::paymentMethod($paymentMethod),
            $note
        );
        $newNotes = trim($oldNotes . "\n" . trim($noteText));

        // Update database record
        // phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $updated = $wpdb->update(
            $bookingsTable,
            [
                'paid_amount'    => $paidAmount,
                'due_amount'     => $dueAmount,
                'payment_status' => $paymentStatus,
                'payment_method' => $paymentMethod,
                'transaction_id' => $transactionId,
                'admin_notes'    => $newNotes,
                'updated_at'     => current_time('mysql', true),
            ],
            ['id' => $bookingId]
        );
        // phpcs:enable WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

        if ($updated === false) {
            return [
                'success' => false,
                'message' => __('Could not save the payment record. Please try again.', 'the-readscope-tour-and-accommodation-booking'),
            ];
        }

        LogService::log(
            $bookingId,
            'payment_recorded',
            sprintf(
                /* translators: 1: Amount formatted, 2: Payment status, 3: Method */
                __('Admin recorded payment of %1$s (%2$s) via %3$s.', 'the-readscope-tour-and-accommodation-booking'),
                Money::format($incoming),
                \Readscope\Support\Labels::paymentStatus($paymentStatus),
                \Readscope\Support\Labels::paymentMethod($paymentMethod)
            )
        );

        // Auto-confirm booking status if pending
        if ($autoConfirm && $booking->booking_status === 'pending') {
            /** @var BookingService $bookingService */
            $bookingService = Container::getInstance()->get(BookingService::class);
            $bookingService->changeStatus($bookingId, 'confirmed', ['source' => 'admin_payment']);
        }

        do_action('readscope/payment_recorded', $bookingId, [
            'amount'         => $incoming,
            'payment_status' => $paymentStatus,
            'payment_method' => $paymentMethod,
            'transaction_id' => $transactionId,
        ]);

        return [
            'success' => true,
            'message' => __('Payment record updated successfully.', 'the-readscope-tour-and-accommodation-booking'),
            'booking' => [
                'id'             => $bookingId,
                'paid_amount'    => $paidAmount,
                'due_amount'     => $dueAmount,
                'payment_status' => $paymentStatus,
                'payment_method' => $paymentMethod,
                'transaction_id' => $transactionId,
            ],
        ];
    }
}
