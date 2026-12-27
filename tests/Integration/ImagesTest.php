<?php
/**
 * Roadmap 1.3.0: template images carry srcset sizes, the cover photo is fetched first, and nothing shifts.
 */

declare(strict_types=1);

namespace Readscope\Tests\Integration;

use Readscope\Models\Tour;
use Readscope\Support\Images;
use Readscope\Tests\TestCase;

class ImagesTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($GLOBALS['readscope_mock_thumbnails'], $GLOBALS['readscope_test_thumbnail']);
        parent::tearDown();
    }

    private function source(string $file): string
    {
        return (string) file_get_contents(dirname(__DIR__, 2) . '/' . $file);
    }

    public function test_cover_photo_is_eager_and_high_priority_with_a_full_size_for_the_lightbox(): void
    {
        $GLOBALS['readscope_mock_thumbnails'] = [7 => true];

        $attr = Images::coverAttributes(Images::TOUR_COVER_SIZES, 7);

        $this->assertEquals('eager', $attr['loading']);
        $this->assertEquals('high', $attr['fetchpriority']);
        $this->assertEquals('readscope-hero-img', $attr['class']);
        $this->assertEquals(Images::TOUR_COVER_SIZES, $attr['sizes']);
        $this->assertStringContainsString('photo-7-full', $attr['data-full-src']);
    }

    public function test_item_image_is_built_by_wordpress_with_the_title_as_alt(): void
    {
        $tour = new Tour(new \WP_Post(['ID' => 8, 'post_title' => 'Bali']));
        $this->assertEquals('', $tour->getThumbnailImage(), 'no photo, no tag');

        $GLOBALS['readscope_mock_thumbnails'] = [8 => true];
        $this->assertStringContainsString('<img', $tour->getThumbnailImage('readscope-card', ['sizes' => Images::CARD_SIZES]));
        $this->assertEquals('readscope-card', $GLOBALS['readscope_test_thumbnail']['size']);
        $this->assertEquals(Images::CARD_SIZES, $GLOBALS['readscope_test_thumbnail']['attr']['sizes']);
        $this->assertTrue(isset($GLOBALS['readscope_test_thumbnail']['attr']['alt']));
    }

    public function test_templates_do_not_build_photo_tags_by_hand(): void
    {
        foreach (['templates/cards/tour-card.php', 'templates/cards/hotel-card.php', 'templates/single-hotel.php', 'templates/single-tour.php'] as $file) {
            $this->assertFalse(str_contains($this->source($file), '<img src='), $file);
        }
        $this->assertStringContainsString('Images::coverAttributes(', $this->source('templates/gallery.php'));
        foreach (['templates/single-hotel.php', 'templates/single-tour.php'] as $file) {
            $this->assertStringContainsString("readscope_get_template('gallery.php'", $this->source($file), $file);
        }
    }

    public function test_image_boxes_keep_their_size_before_the_photo_arrives(): void
    {
        $css = str_replace("\r\n", "\n", $this->source('assets/css/frontend.css'));

        foreach (['.readscope-hero-img' => 'height:', '.readscope-card-thumb' => 'aspect-ratio:', '.room-thumb-col' => 'aspect-ratio:'] as $selector => $property) {
            $this->assertTrue(preg_match('/^' . preg_quote($selector, '/') . ' \{[^}]*\b' . $property . '/m', $css) === 1, $selector);
        }
    }
}
