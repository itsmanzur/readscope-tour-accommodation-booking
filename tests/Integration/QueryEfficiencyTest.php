<?php
/**
 * Roadmap 1.3.0: availability and pricing read the inventory table once, and hotel lists look rooms up together.
 */

declare(strict_types=1);

namespace Readscope\Tests\Integration;

use Readscope\Models\Hotel;
use Readscope\Providers\PostTypeServiceProvider;
use Readscope\Common\Container;
use Readscope\Repositories\InventoryRepository;
use Readscope\Services\InventoryService;
use Readscope\Tests\TestCase;

/** Counts the inventory reads. */
class CountingInventoryRepository extends InventoryRepository
{
    public int $single = 0;
    public int $range = 0;

    public function getRecord(int $itemId, string $itemType, string $date, string $timeSlot = 'all_day'): ?object
    {
        $this->single++;
        return parent::getRecord($itemId, $itemType, $date, $timeSlot);
    }

    public function getRecordsInRange(int $itemId, string $itemType, string $startDate, string $endDate, string $timeSlot = 'all_day'): array
    {
        $this->range++;
        return parent::getRecordsInRange($itemId, $itemType, $startDate, $endDate, $timeSlot);
    }
}

class QueryEfficiencyTest extends TestCase
{
    private CountingInventoryRepository $repo;
    private InventoryService $inventory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cleanDatabaseTables();
        $this->cleanTransients();
        $this->repo      = new CountingInventoryRepository();
        $this->inventory = new InventoryService($this->repo);
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['readscope_test_wp_queries'], $GLOBALS['readscope_test_last_changed']);
        $this->cleanDatabaseTables();
        parent::tearDown();
    }

    private function reset(): void
    {
        $this->repo->single = 0;
        $this->repo->range  = 0;
    }

    public function test_month_calendar_reads_the_inventory_once(): void
    {
        $tourId = $this->createTour(120.0, 10);
        $next   = strtotime('first day of next month');

        $calendar = $this->inventory->getCalendarAvailability($tourId, 'tour', (int) gmdate('Y', $next), (int) gmdate('n', $next));

        $this->assertTrue(count($calendar) >= 28);
        $this->assertEquals(1, $this->repo->range);
        $this->assertEquals(0, $this->repo->single, 'no query per day');
    }

    public function test_a_stay_of_several_nights_reads_the_inventory_once_and_keeps_date_prices(): void
    {
        $ids    = $this->createHotelWithRooms(5, 100.0);
        $roomId = $ids['room_id'];
        $first  = gmdate('Y-m-d', strtotime('+10 days'));
        $second = gmdate('Y-m-d', strtotime('+11 days'));
        $third  = gmdate('Y-m-d', strtotime('+12 days'));
        $this->inventory->updateAvailability($roomId, 'room', $second, $second, ['status' => 'available', 'price_override' => 250.0]);
        $this->reset();

        $result = $this->inventory->checkAvailability($roomId, 'room', $first, $third);

        $this->assertEquals(1, $this->repo->range);
        $this->assertEquals(0, $this->repo->single);

        $prices = $this->inventory->getUnitPrices($roomId, 'room', $result['dates_checked']);
        $this->assertEquals(250.0, $prices[$second]);
        $this->assertEquals(100.0, $prices[$first]);
        $this->assertEquals(array_sum($prices), $result['total_price']);
        foreach ($prices as $date => $price) {
            $this->assertEquals($this->inventory->getUnitPrice($roomId, 'room', $date), $price, $date);
        }
    }

    public function test_rooms_of_many_hotels_come_from_one_query_and_follow_changes(): void
    {
        $one = $this->createHotelWithRooms(5, 90.0);
        $two = $this->createHotelWithRooms(5, 140.0);
        $GLOBALS['readscope_test_last_changed'] = 'a';
        $GLOBALS['readscope_test_wp_queries']   = 0;

        Hotel::primeRooms([$one['hotel_id'], $two['hotel_id']]);
        $this->assertCount(1, (new Hotel($one['hotel_id']))->getRooms());
        $this->assertEquals(140.0, (new Hotel($two['hotel_id']))->getMinPrice());
        $this->assertEquals(1, $GLOBALS['readscope_test_wp_queries']);

        update_post_meta($two['room_id'], '_readscope_parent_hotel_id', $one['hotel_id']);
        $GLOBALS['readscope_test_last_changed'] = 'b'; // WordPress bumps this when post meta changes.
        $this->assertCount(2, (new Hotel($one['hotel_id']))->getRooms());
    }

    public function test_the_rewrite_flag_stays_stored_so_checking_it_costs_nothing(): void
    {
        global $readscope_mock_options;
        $provider = new PostTypeServiceProvider(Container::getInstance());

        unset($readscope_mock_options['readscope_flush_rewrite']);
        $provider->maybeFlushRewriteRules();
        $this->assertEquals(0, $readscope_mock_options['readscope_flush_rewrite']);

        $readscope_mock_options['readscope_flush_rewrite'] = 1;
        $provider->maybeFlushRewriteRules();
        $this->assertEquals(0, $readscope_mock_options['readscope_flush_rewrite']);
    }
}
