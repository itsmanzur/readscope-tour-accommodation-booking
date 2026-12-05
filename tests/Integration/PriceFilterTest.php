<?php
/**
 * The live filter's budget slider must reach the dearest listed trip, so that filtering never hides it by itself.
 */

declare(strict_types=1);

namespace Readscope\Tests\Integration;

use Readscope\Shortcodes\FilterSearchShortcode;
use Readscope\Tests\TestCase;

class PriceFilterTest extends TestCase
{
    /** @var array<int, mixed> */
    private array $posts = [];

    protected function setUp(): void
    {
        parent::setUp();
        global $readscope_mock_posts;
        $this->posts          = (array) $readscope_mock_posts;
        $readscope_mock_posts = [];
    }

    protected function tearDown(): void
    {
        global $readscope_mock_posts;
        $readscope_mock_posts = $this->posts;
        parent::tearDown();
    }

    public function test_the_ceiling_reaches_the_dearest_tour(): void
    {
        $this->createTour(140.0);
        $this->createTour(9500.0);
        $this->createTour(299.0);

        $this->assertEquals(9500, FilterSearchShortcode::priceCeiling('tour'));
    }

    public function test_the_ceiling_is_rounded_up_to_the_slider_step(): void
    {
        $this->createTour(9501.5);

        $this->assertEquals(9550, FilterSearchShortcode::priceCeiling('tour'));
    }

    public function test_hotels_use_their_lowest_room_price(): void
    {
        $this->createTour(90000.0);
        $hotel = $this->createHotelWithRooms()['hotel_id'];
        update_post_meta($hotel, '_readscope_min_price', 12000.0);

        $this->assertEquals(12000, FilterSearchShortcode::priceCeiling('hotel'));
    }

    public function test_a_list_without_prices_keeps_the_default_ceiling(): void
    {
        $this->assertEquals(5000, FilterSearchShortcode::priceCeiling('tour'));
    }
}
