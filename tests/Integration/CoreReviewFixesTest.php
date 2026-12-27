<?php

declare(strict_types=1);

namespace Readscope\Tests\Integration;

use Readscope\Blocks\BlockManager;
use Readscope\Common\Container;
use Readscope\Repositories\InventoryRepository;
use Readscope\Services\BookingService;
use Readscope\Services\EmailService;
use Readscope\Services\InventoryService;
use Readscope\Services\PaymentService;
use Readscope\Services\PricingService;
use Readscope\Services\ReportingService;
use Readscope\Support\Labels;
use Readscope\Tests\TestCase;

/**
 * Class CoreReviewFixesTest
 *
 * Regression tests for the December 2026 review: money and seats first, then what the owner sees.
 */
class CoreReviewFixesTest extends TestCase
{
    protected InventoryService $inventory;
    protected PricingService $pricing;
    protected BookingService $bookings;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cleanDatabaseTables();
        $GLOBALS['readscope_mock_filters'] = [];
        update_option('readscope_settings', []);
        update_option('timezone_string', '');

        $this->inventory = new InventoryService(new InventoryRepository());
        $this->pricing   = new PricingService($this->inventory);
        $email           = new EmailService();
        $this->bookings  = new BookingService($this->inventory, $email, $this->pricing);

        $container = Container::getInstance();
        $container->instance(InventoryService::class, $this->inventory);
        $container->instance(EmailService::class, $email);
        $container->instance(BookingService::class, $this->bookings);
    }

    protected function tearDown(): void
    {
        $GLOBALS['readscope_mock_filters'] = [];
        update_option('readscope_settings', []);
        update_option('timezone_string', '');
        parent::tearDown();
    }

    private function day(int $offset): string
    {
        return gmdate('Y-m-d', strtotime("+{$offset} days"));
    }

    /**
     * @param array<string, mixed> $data
     */
    private function book(array $data, bool $trusted = false): array
    {
        return $this->bookings->createBooking($this->createBookingPayload($data), $trusted);
    }

    public function test_public_tour_booking_takes_seats_on_the_departure_date_only(): void
    {
        global $wpdb;
        $tour = $this->createTour(100.0, 5);

        $result = $this->book(['item_id' => $tour, 'item_type' => 'tour', 'check_in' => $this->day(10), 'check_out' => $this->day(40), 'adults' => 1]);

        $this->assertTrue($result['success'], $result['message'] ?? '');
        $this->assertEquals(1, (int) $wpdb->inventories["{$tour}_" . $this->day(10)]['booked_count']);
        $this->assertFalse(isset($wpdb->inventories["{$tour}_" . $this->day(11)]), 'The days after the departure must stay free.');
    }

    public function test_deposit_paid_booking_never_expires(): void
    {
        global $wpdb;
        $tour = $this->createTour(100.0, 5);
        $id   = (int) $this->book(['item_id' => $tour, 'item_type' => 'tour', 'check_in' => $this->day(10), 'payment_status' => 'partially_paid', 'booking_status' => 'pending'], true)['booking_id'];
        $wpdb->bookings[$id]['created_at'] = gmdate('Y-m-d H:i:s', time() - 100 * 3600);

        update_option('readscope_settings', ['pending_expiry_hours' => 1]);

        $this->assertEquals(0, $this->bookings->expireStaleBookings()['pending']);
        $this->assertEquals('pending', $wpdb->bookings[$id]['booking_status']);
    }

    public function test_room_quote_without_a_valid_stay_is_an_error(): void
    {
        $room = $this->createHotelWithRooms(3, 80.0)['room_id'];

        foreach ([[$this->day(10), $this->day(10)], [$this->day(12), $this->day(10)], [$this->day(10), $this->day(900)]] as [$in, $out]) {
            $quote = $this->pricing->quote(['item_id' => $room, 'item_type' => 'room', 'check_in' => $in, 'check_out' => $out, 'adults' => 1, 'rooms' => 1]);
            $this->assertFalse($quote['success'], "{$in} to {$out} must not be quoted as free.");
        }
    }

    public function test_calendar_changes_only_the_picked_days(): void
    {
        $tour   = $this->createTour(100.0, 5);
        $result = $this->inventory->updateAvailability($tour, 'tour', $this->day(10), $this->day(14), [
            'status' => 'blocked',
            'dates'  => [$this->day(10), $this->day(14), 'not-a-date'],
        ]);

        global $wpdb;
        $this->assertTrue($result['success']);
        $this->assertEquals('blocked', $wpdb->inventories["{$tour}_" . $this->day(10)]['status']);
        $this->assertEquals('blocked', $wpdb->inventories["{$tour}_" . $this->day(14)]['status']);
        $this->assertFalse(isset($wpdb->inventories["{$tour}_" . $this->day(12)]), 'A day between the picked ones was not selected.');
    }

    public function test_recorded_payment_status_follows_the_amount(): void
    {
        global $wpdb;
        $tour = $this->createTour(100.0, 5);
        $id   = (int) $this->book(['item_id' => $tour, 'item_type' => 'tour', 'check_in' => $this->day(10), 'adults' => 2, 'total_amount' => 200, 'payment_status' => 'pending'], true)['booking_id'];

        wp_set_current_user(1)->allcaps['manage_readscope_bookings'] = true;
        $payments = new PaymentService();
        $payments->recordPayment($id, ['amount' => 50.0, 'payment_status' => 'paid']);
        $this->assertEquals('partially_paid', $wpdb->bookings[$id]['payment_status'], 'Half paid is not paid.');
        $this->assertEquals(150.0, (float) $wpdb->bookings[$id]['due_amount']);

        $payments->recordPayment($id, ['payment_status' => 'paid']);
        $this->assertEquals('paid', $wpdb->bookings[$id]['payment_status']);
        $this->assertEquals(0.0, (float) $wpdb->bookings[$id]['due_amount']);

        $payments->recordPayment($id, ['payment_status' => 'refunded']);
        $this->assertEquals('refunded', $wpdb->bookings[$id]['payment_status']);
        $this->assertEquals(0.0, (float) $wpdb->bookings[$id]['paid_amount'], 'A refund without an amount returns everything paid.');
    }

    public function test_report_days_follow_the_site_timezone(): void
    {
        global $wpdb;
        update_option('timezone_string', 'Asia/Dhaka');
        $tour = $this->createTour(100.0, 5);
        $id   = (int) $this->book(['item_id' => $tour, 'item_type' => 'tour', 'check_in' => $this->day(10)], true)['booking_id'];
        // 01:00 on 5 March in Dhaka is still 4 March in UTC.
        $wpdb->bookings[$id]['created_at'] = '2026-03-04 19:00:00';

        $reports = new ReportingService();
        $this->assertEquals(1, $reports->getKpiMetrics('2026-03-05 00:00:00', '2026-03-05 23:59:59')['total_bookings']);
        $this->assertEquals(['2026-03-05'], array_keys($reports->getTimelineData('2026-03-05 00:00:00', '2026-03-05 23:59:59')));
    }

    public function test_configured_currency_symbol_reaches_the_quote_endpoints(): void
    {
        update_option('readscope_settings', ['currency' => 'BDT', 'currency_symbol' => '৳']);
        \Readscope\Config\Config::flushDefaults();
        $tour  = $this->createTour(100.0, 5);
        $quote = $this->pricing->quote(['item_id' => $tour, 'item_type' => 'tour', 'check_in' => $this->day(10), 'adults' => 1]);

        $this->assertEquals('৳', $quote['currency_symbol']);
    }

    public function test_no_invented_admin_address(): void
    {
        $previous = get_option('admin_email');
        update_option('admin_email', '');
        \Readscope\Config\Config::flushDefaults();
        $this->assertEquals('', (new EmailService())->getAdminEmail());
        update_option('admin_email', $previous);
        \Readscope\Config\Config::flushDefaults();
    }

    public function test_labels_are_readable(): void
    {
        $this->assertEquals('On Hold', Labels::bookingStatus('on_hold'));
        $this->assertEquals('Partially Paid', Labels::paymentStatus('partially_paid'));
        $this->assertEquals('Cash on Arrival', Labels::paymentMethod('cash_on_arrival'));
        $this->assertEquals('Fixed Departure Tour', Labels::tourType('fixed_departure'));
        $this->assertEquals('Some new method', ucfirst(strtolower(Labels::paymentMethod('some_new_method'))));
    }

    public function test_every_block_has_an_editor_side(): void
    {
        BlockManager::registerBlocks();
        $script = (string) file_get_contents(READSCOPE_PLUGIN_DIR . 'assets/js/readscope-blocks.js');
        $php    = (string) file_get_contents(READSCOPE_PLUGIN_DIR . 'app/Blocks/BlockManager.php');

        preg_match_all("/register_block_type\('([^']+)'/", $php, $matches);
        $this->assertNotEmpty($matches[1]);
        foreach ($matches[1] as $name) {
            $this->assertStringContainsString("'{$name}'", $script, "{$name} cannot be inserted from the editor.");
        }
        $this->assertEquals(count($matches[1]), substr_count($php, "'editor_script'   => self::EDITOR_HANDLE"));
    }
}
