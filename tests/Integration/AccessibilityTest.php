<?php
/**
 * Accessibility (WCAG 2.2 AA) regression tests.
 *
 * Roadmap 1.2.0. axe-core was run on the tour, hotel, archive, destination, shortcode, block and lookup pages;
 * these tests pin the fixes so a template or stylesheet change cannot quietly bring the violations back.
 */

declare(strict_types=1);

namespace Readscope\Tests\Integration;

use Readscope\Support\Color;
use Readscope\Tests\TestCase;

class AccessibilityTest extends TestCase
{
    private function source(string $path): string
    {
        return (string) file_get_contents(dirname(__DIR__, 2) . '/' . $path);
    }

    public function test_contrast_ratio_matches_wcag_reference_values(): void
    {
        $this->assertEquals(21.0, round(Color::contrast('#000000', '#ffffff'), 2));
        $this->assertEquals(1.0, round(Color::contrast('#777', '#777777'), 2));
        // The 1.1 default teal behind white text was 3.74:1, below AA.
        $this->assertEquals(3.74, round(Color::contrast('#0d9488', '#ffffff'), 2));
        $this->assertEquals(0.0, Color::contrast('not-a-colour', '#ffffff'));
    }

    public function test_ensure_contrast_keeps_passing_colours_and_fixes_failing_ones(): void
    {
        $this->assertEquals('#0f766e', Color::ensureContrast('#0f766e', '#ffffff'));

        $fixed = Color::ensureContrast('#0d9488', '#ffffff');
        $this->assertTrue(Color::contrast($fixed, '#ffffff') >= Color::AA, 'darkened teal must reach 4.5:1');

        // Dark button text: the colour is lightened instead.
        $light = Color::ensureContrast('#334155', '#000000');
        $this->assertTrue(Color::contrast($light, '#000000') >= Color::AA);

        $this->assertEquals('bogus', Color::ensureContrast('bogus', '#ffffff'));
    }

    public function test_accessible_primary_is_readable_and_can_be_switched_off(): void
    {
        foreach (['#0d9488', '#f59e0b', '#22c55e', '#e11d48', '#38bdf8'] as $brand) {
            $out = Color::accessiblePrimary($brand);
            $this->assertTrue(Color::contrast($out, '#ffffff') >= Color::AA, "$brand: white button text");
            $this->assertTrue(Color::contrast($out, '#f1f5f9') >= Color::AA, "$brand: text on light panel");
        }

        global $readscope_mock_filters;
        $readscope_mock_filters['readscope/enforce_color_contrast'] = [static fn () => false];
        try {
            $this->assertEquals('#0d9488', Color::accessiblePrimary('#0d9488'));
        } finally {
            unset($readscope_mock_filters['readscope/enforce_color_contrast']);
        }
    }

    public function test_frontend_brand_colours_go_through_the_contrast_helper(): void
    {
        $provider = $this->source('app/Support/FrontendAssets.php');
        $this->assertStringContainsString('--trv-primary-text: {$primaryText}', $provider);
        $this->assertStringContainsString('Color::ensureContrast($primaryColor, $btnTextColor)', $provider);

        foreach (['app/Shortcodes/MyBookingsShortcode.php', 'app/Shortcodes/ThankYouShortcode.php'] as $file) {
            $this->assertStringContainsString('Color::accessiblePrimary(', $this->source($file), $file);
        }

        foreach (['assets/css/frontend.css', 'assets/css/readscope-my-bookings.css'] as $file) {
            $this->assertStringNotContainsString(' color: var(--trv-primary);', $this->source($file), "$file: brand text must use --trv-primary-text");
        }
    }

    public function test_search_bar_fields_have_labels(): void
    {
        $tpl = $this->source('templates/search-bar.php');
        foreach (['-dest', '-date', '-guests'] as $suffix) {
            $this->assertStringContainsString("<label for=\"<?php echo esc_attr(\$readscopeSid . '$suffix'); ?>\"", $tpl, "label for $suffix");
            $this->assertStringContainsString("id=\"<?php echo esc_attr(\$readscopeSid . '$suffix'); ?>\"", $tpl, "field id $suffix");
        }
    }

    public function test_booking_panel_controls_have_accessible_names(): void
    {
        $tpl = $this->source('templates/booking-panel.php');
        foreach (['adults', 'children', 'infants', 'rooms'] as $kind) {
            $this->assertStringContainsString("id=\"$kind-count\" aria-label=", $tpl, "$kind input");
            $this->assertEquals(2, substr_count($tpl, "data-target=\"$kind-count\" aria-controls=\"$kind-count\" aria-label="), "$kind buttons");
        }
        $this->assertStringContainsString('id="readscope-check-in" aria-label=', $tpl);
        $this->assertStringContainsString('role="dialog" aria-modal="true"', $tpl);
        $this->assertStringContainsString('class="close-inquiry-modal" aria-label=', $tpl);
        $this->assertStringContainsString('autocomplete="email"', $tpl);
        $this->assertEquals(0, preg_match('/placeholder="<\?php esc_attr_e\([^)]*\); \?>"(?! aria-label)/', $tpl), 'placeholder-only field');
    }

    public function test_card_image_links_are_not_unnamed_tab_stops(): void
    {
        foreach (['templates/cards/tour-card.php', 'templates/cards/hotel-card.php'] as $file) {
            $this->assertEquals(1, preg_match('/<div class="readscope-card-thumb">\s*<a href="[^"]*" tabindex="-1" aria-hidden="true">/', $this->source($file)), $file);
        }
    }

    public function test_modals_trap_focus_and_close_on_escape(): void
    {
        $js = $this->source('assets/js/readscope-panel.js');
        $this->assertStringContainsString('const inquiryKeys = function (e)', $js);
        $this->assertStringContainsString("openInquiryBtn.focus();", $js);
        $this->assertStringContainsString("closest('.readscope-cal-day')", $this->source('assets/js/frontend-booking.js'));

        $my = $this->source('assets/js/readscope-my-bookings.js');
        $this->assertStringContainsString("e.key === 'Escape'", $my);
        $this->assertStringContainsString('opener.focus();', $my);

        $tpl = $this->source('templates/my-bookings.php');
        $this->assertEquals(2, substr_count($tpl, 'role="dialog" aria-modal="true"'));
    }

    public function test_stylesheets_have_focus_ring_reduced_motion_and_target_size(): void
    {
        foreach (['frontend', 'readscope-my-bookings', 'readscope-booking-lookup', 'readscope-thank-you'] as $name) {
            $css = $this->source("assets/css/$name.css");
            $this->assertStringContainsString(':focus-visible', $css, $name);
            $this->assertStringContainsString('@media (prefers-reduced-motion: reduce)', $css, $name);
            $this->assertStringContainsString('min-height: 24px', $css, $name);
        }
        $css = $this->source('assets/css/frontend.css');
        $this->assertStringContainsString("background: #fff;\n    color: #0f172a;", str_replace("\r\n", "\n", $css), 'ribbon contrast');
    }
}
