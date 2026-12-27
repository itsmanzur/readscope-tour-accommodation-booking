<?php
/**
 * First-run setup, demo content that suits the site, and photo galleries.
 */

declare(strict_types=1);

namespace Readscope\Tests\Integration;

use Readscope\Admin\SetupGuide;
use Readscope\Admin\SetupWizard;
use Readscope\Config\Config;
use Readscope\Database\Seeder;
use Readscope\Support\Gallery;
use Readscope\Tests\TestCase;

class SetupAndDemoTest extends TestCase
{
    /** @var array<int, mixed> */
    private array $posts = [];

    /** @var array<int, mixed> */
    private array $meta = [];

    private mixed $settings;

    protected function setUp(): void
    {
        parent::setUp();
        global $readscope_mock_posts, $readscope_mock_postmeta;
        $this->posts             = (array) $readscope_mock_posts;
        $this->meta              = (array) $readscope_mock_postmeta;
        $this->settings          = get_option('readscope_settings');
        $readscope_mock_posts    = [];
        $readscope_mock_postmeta = [];
        update_option('readscope_settings', Config::getDefaults());
        $_POST = ['nonce' => wp_create_nonce('readscope_wizard_nonce')];
    }

    protected function tearDown(): void
    {
        global $readscope_mock_posts, $readscope_mock_postmeta;
        $readscope_mock_posts    = $this->posts;
        $readscope_mock_postmeta = $this->meta;
        update_option('readscope_settings', $this->settings);
        unset($GLOBALS['readscope_mock_locale']);
        $_POST = [];
        parent::tearDown();
    }

    /** @param array<string, mixed> $values */
    private function set(array $values): void
    {
        update_option('readscope_settings', array_merge((array) get_option('readscope_settings'), $values));
    }

    /** @return array<string, mixed> */
    private function response(): array
    {
        return (array) ($GLOBALS['readscope_last_ajax_response']['body'] ?? []);
    }

    private function idOf(string $titlePart): int
    {
        global $readscope_mock_posts;
        foreach ($readscope_mock_posts as $id => $post) {
            if (str_contains($post->post_title, $titlePart)) {
                return (int) $id;
            }
        }

        return 0;
    }

    public function test_demo_content_follows_language_currency_and_business(): void
    {
        $this->assertSame(['tours' => 3, 'hotels' => 2, 'rooms' => 4], Seeder::counts());

        $this->set(['currency' => 'BDT']);
        $this->assertSame(['tours' => 5, 'hotels' => 4, 'rooms' => 8], Seeder::counts());

        $this->set(['currency' => 'EUR', 'business_type' => 'tours']);
        $this->assertSame(['tours' => 3, 'hotels' => 0, 'rooms' => 0], Seeder::counts());

        $GLOBALS['readscope_mock_locale'] = 'bn_BD';
        $this->set(['business_type' => 'hotels']);
        $this->assertSame(['tours' => 0, 'hotels' => 4, 'rooms' => 8], Seeder::counts());
    }

    public function test_demo_prices_are_in_the_currency_of_the_site(): void
    {
        $this->set(['currency' => 'BDT']);
        $this->assertTrue(Seeder::run()['success']);

        $bali = $this->idOf('Bali');
        $this->assertSame('42000.00', get_post_meta($bali, '_readscope_base_price', true));
        $this->assertSame('36000.00', get_post_meta($bali, '_readscope_sale_price', true));
        // Written in taka already.
        $this->assertSame('9500.00', get_post_meta($this->idOf("Cox's Bazar Beach Tour"), '_readscope_base_price', true));
    }

    public function test_demo_prices_stay_as_written_in_dollars(): void
    {
        Seeder::run();
        $this->assertSame('349.00', get_post_meta($this->idOf('Bali'), '_readscope_base_price', true));
    }

    public function test_demo_hotels_under_their_old_names_are_recognised(): void
    {
        $id = wp_insert_post(['post_title' => 'মেঘপল্লী রিসোর্ট - সাজেক ভ্যালি (Meghpolli Resort Sajek)', 'post_type' => 'readscope_hotel']);
        update_post_meta($id, '_readscope_star_rating', 4);

        $this->assertSame(1, Seeder::backfillDemoMeta());
        $this->assertTrue(Seeder::run()['skipped'] ?? false);
    }

    public function test_wizard_publishes_a_tour_that_can_be_booked(): void
    {
        $_POST += ['kind' => 'tour', 'tour_name' => 'River Trip', 'price' => '1250.5', 'days' => '3'];
        SetupWizard::handleCreateFirst();

        $this->assertTrue($this->response()['success']);
        $id = $this->idOf('River Trip');
        $this->assertSame('1250.50', get_post_meta($id, '_readscope_base_price', true));
        $this->assertSame('multi_day', get_post_meta($id, '_readscope_tour_type', true));
        $this->assertSame('3 Days / 2 Nights', get_post_meta($id, '_readscope_duration', true));
    }

    public function test_wizard_publishes_a_hotel_with_its_room(): void
    {
        $_POST += ['kind' => 'room', 'hotel_name' => 'Hill House', 'room_name' => 'Double', 'price' => '90', 'guests' => '2'];
        SetupWizard::handleCreateFirst();

        $this->assertTrue($this->response()['success']);
        $room = $this->idOf('Double');
        $this->assertSame($this->idOf('Hill House'), get_post_meta($room, '_readscope_parent_hotel_id', true));
        $this->assertSame('90.00', get_post_meta($room, '_readscope_nightly_price', true));
    }

    public function test_wizard_refuses_a_listing_without_a_price(): void
    {
        global $readscope_mock_posts;
        foreach (['0', '-5', 'abc'] as $price) {
            $_POST = ['nonce' => wp_create_nonce('readscope_wizard_nonce'), 'kind' => 'tour', 'tour_name' => 'Free?', 'price' => $price];
            SetupWizard::handleCreateFirst();
            $this->assertFalse($this->response()['success']);
        }
        $this->assertCount(0, $readscope_mock_posts);
    }

    public function test_wizard_steps_save_only_known_values(): void
    {
        $_POST += ['step' => 'type', 'business_type' => 'spaceships'];
        SetupWizard::handleSaveStep();
        $this->assertSame('both', Config::get('business_type'));
        $this->assertTrue(SetupGuide::isStepDone('type'));

        // Unticking the bank keeps the account details for later.
        $this->set(['bank_name' => 'City Bank']);
        $_POST = ['nonce' => wp_create_nonce('readscope_wizard_nonce'), 'step' => 'payment', 'cash' => '1', 'bank_name' => ''];
        SetupWizard::handleSaveStep();
        $this->assertSame(0, Config::get('bank_transfer_enabled'));
        $this->assertSame('City Bank', Config::get('bank_name'));
    }

    public function test_gallery_keeps_order_and_drops_everything_else(): void
    {
        $this->assertSame('12,5,9', Gallery::sanitize('12,5, 9,12,0,abc'));
        $this->assertSame('', Gallery::sanitize('<script>'));
    }

    public function test_menus_with_items_stay_visible(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2) . '/app/Admin/SetupGuide.php');
        $this->assertStringContainsString("array_sum(array_map('intval', \$counts)) === 0", $source);
    }

    public function test_an_empty_rating_summary_is_not_printed(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2) . '/templates/reviews-section.php');
        $guard  = strpos($source, "if (\$readscopeBreakdown['total'] > 0)");
        $this->assertTrue($guard !== false && $guard < strpos($source, 'readscope-rating-overview'));
    }
}
