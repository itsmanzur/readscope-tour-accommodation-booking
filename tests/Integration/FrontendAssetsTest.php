<?php
/**
 * Roadmap 1.3.0: the booking stylesheet, script and fonts load only on pages that show Readscope markup.
 */

declare(strict_types=1);

namespace Readscope\Tests\Integration;

use Readscope\Shortcodes\CurrencySwitcherShortcode;
use Readscope\Support\FrontendAssets;
use Readscope\Tests\TestCase;

class FrontendAssetsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->clean();
        wp_register_style(FrontendAssets::HANDLE, 'frontend.css');
        wp_register_script(FrontendAssets::HANDLE, 'frontend-booking.js');
    }

    protected function tearDown(): void
    {
        $this->clean();
        parent::tearDown();
    }

    private function clean(): void
    {
        $GLOBALS['readscope_test_assets'] = ['registered' => [], 'enqueued' => [], 'inline' => []];
        unset($GLOBALS['readscope_test_query'], $GLOBALS['readscope_test_did_action']);
        FrontendAssets::reset();
    }

    private function loaded(): bool
    {
        return wp_style_is(FrontendAssets::HANDLE) && wp_script_is(FrontendAssets::HANDLE);
    }

    public function test_an_unrelated_page_loads_nothing(): void
    {
        FrontendAssets::enqueueIfNeeded();

        $this->assertFalse(wp_style_is(FrontendAssets::HANDLE));
        $this->assertFalse(wp_script_is(FrontendAssets::HANDLE));
        $this->assertFalse(wp_style_is('readscope-fonts'));
    }

    public function test_tour_pages_and_archives_load_in_the_head(): void
    {
        foreach (['singular' => 'readscope_tour', 'archive' => 'readscope_hotel', 'tax' => 'readscope_destination'] as $kind => $name) {
            $this->clean();
            wp_register_style(FrontendAssets::HANDLE, 'frontend.css');
            wp_register_script(FrontendAssets::HANDLE, 'frontend-booking.js');
            $GLOBALS['readscope_test_query'] = [$kind => $name];

            FrontendAssets::enqueueIfNeeded();

            $this->assertTrue($this->loaded(), $kind);
            $this->assertTrue(wp_style_is('readscope-fonts'), $kind . ' fonts');
        }
    }

    public function test_content_with_shortcodes_blocks_or_elementor_widgets_is_detected(): void
    {
        $this->assertTrue(FrontendAssets::contentUsesPlugin('Intro [readscope_tours count="3"]'));
        $this->assertTrue(FrontendAssets::contentUsesPlugin('[tourivo_search_bar]'));
        $this->assertTrue(FrontendAssets::contentUsesPlugin('<!-- wp:readscope/booking-panel {"item_id":3} /-->'));
        $this->assertTrue(FrontendAssets::contentUsesPlugin('', '[{"elType":"widget","widgetType":"readscope_tour_grid"}]'));
        $this->assertFalse(FrontendAssets::contentUsesPlugin('A post about readscope [gallery]', '[{"widgetType":"heading"}]'));
    }

    public function test_rendering_a_shortcode_before_the_head_waits_for_wp_enqueue_scripts(): void
    {
        CurrencySwitcherShortcode::render([]);
        $this->assertFalse($this->loaded(), 'not before wp_enqueue_scripts (block themes render content first)');

        FrontendAssets::enqueueIfNeeded();
        $this->assertTrue($this->loaded());
    }

    public function test_rendering_after_the_head_loads_straight_away(): void
    {
        FrontendAssets::enqueueIfNeeded();
        $GLOBALS['readscope_test_did_action'] = ['wp_enqueue_scripts'];

        CurrencySwitcherShortcode::render([]);

        $this->assertTrue($this->loaded());
    }

    public function test_filter_can_load_everywhere(): void
    {
        global $readscope_mock_filters;
        $readscope_mock_filters['readscope/assets/needed'] = [static fn (): bool => true];
        try {
            FrontendAssets::enqueueIfNeeded();
            $this->assertTrue($this->loaded());
        } finally {
            unset($readscope_mock_filters['readscope/assets/needed']);
        }
    }

    public function test_every_shortcode_reports_that_it_renders_markup(): void
    {
        $files = glob(dirname(__DIR__, 2) . '/app/Shortcodes/*.php') ?: [];
        $this->assertTrue(count($files) >= 10);
        foreach ($files as $file) {
            $this->assertStringContainsString('FrontendAssets::need();', (string) file_get_contents($file), basename($file));
        }
    }
}
