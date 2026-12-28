<?php
/**
 * The automatic tour, hotel and destination lists use the plugin's cards in classic themes.
 */

declare(strict_types=1);

namespace Readscope\Tests\Integration;

use Readscope\Providers\TemplateServiceProvider;
use Readscope\Tests\TestCase;

class CardListTemplateTest extends TestCase
{
    private function template(array $query, string $themeFile = '/theme/archive.php'): string
    {
        $before = $GLOBALS['readscope_test_query'] ?? null;
        $GLOBALS['readscope_test_query'] = $query;
        try {
            $provider = (new \ReflectionClass(TemplateServiceProvider::class))->newInstanceWithoutConstructor();

            return $provider->loadPostTemplates($themeFile);
        } finally {
            $GLOBALS['readscope_test_query'] = $before;
        }
    }

    public function test_lists_use_the_card_template(): void
    {
        foreach ([['archive' => 'readscope_tour'], ['archive' => 'readscope_hotel'], ['tax' => 'readscope_destination'], ['tax' => 'readscope_activity_type']] as $query) {
            $file = $this->template($query);
            $this->assertTrue(str_ends_with($file, '/templates/archive.php'), 'Got ' . $file);
            $this->assertTrue(file_exists($file), $file . ' is missing');
        }
    }

    public function test_other_lists_and_made_to_measure_theme_files_are_left_alone(): void
    {
        $this->assertEquals('/theme/archive.php', $this->template([]));
        $this->assertEquals('/theme/archive.php', $this->template(['tax' => 'category']));
        $this->assertEquals('/theme/archive-readscope_tour.php', $this->template(['archive' => 'readscope_tour'], '/theme/archive-readscope_tour.php'));
    }
}
