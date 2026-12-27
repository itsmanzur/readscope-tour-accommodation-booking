<?php
/**
 * The ready-made websites: complete, consistent and free of anything loaded from elsewhere.
 */

declare(strict_types=1);

namespace Readscope\Tests\Integration;

use Readscope\Templates\Context;
use Readscope\Templates\Library;
use Readscope\Templates\PageView;
use Readscope\Tests\TestCase;

class TemplateLibraryTest extends TestCase
{
    private function site(string $phone = '01700 000000'): Context
    {
        $urls = [];
        foreach (['home', 'tours', 'rooms', 'destinations', 'about', 'contact', 'faq', 'bookings'] as $page) {
            $urls[$page] = 'http://localhost/page-' . $page . '/';
        }

        return new Context($urls, static fn (string $name): array => Library::bundledPhoto($name), 'Sea & Sky', $phone);
    }

    public function test_three_designs_come_with_the_plugin(): void
    {
        $this->assertEquals(['operator', 'hotel', 'daytours'], array_keys(Library::all()));
        $this->assertTrue(Library::find('nothing') === null);
    }

    public function test_every_page_has_balanced_blocks_and_one_main_heading(): void
    {
        foreach (Library::all() as $slug => $design) {
            foreach (array_keys($design->pages()) as $page) {
                $html = $design->content($page, $this->site());
                $this->assertTrue($html !== '', "$slug/$page is empty");
                $this->assertEquals(1, preg_match_all('/<h1[ >]/', $html), "$slug/$page: main headings");

                $open = [];
                preg_match_all('~<!-- (/?)wp:([a-z/-]+)(?: \{.*?\})? (/?)-->~', $html, $tags, PREG_SET_ORDER);
                foreach ($tags as $tag) {
                    if ($tag[1] === '/') {
                        $this->assertEquals(array_pop($open), $tag[2], "$slug/$page: block closed in the wrong order");
                    } elseif ($tag[3] === '') {
                        $open[] = $tag[2];
                    }
                }
                $this->assertEquals([], $open, "$slug/$page: blocks left open");
                $this->assertEquals(substr_count($html, '<div'), substr_count($html, '</div>'), "$slug/$page: div");
            }
        }
    }

    public function test_photos_ship_with_the_plugin_and_links_stay_on_the_site(): void
    {
        foreach (Library::all() as $slug => $design) {
            foreach (array_keys($design->pages()) as $page) {
                $html = $design->content($page, $this->site());
                preg_match_all('~(?:src|href)="([^"]*)"~', $html, $found);
                foreach ($found[1] as $url) {
                    if (str_starts_with($url, READSCOPE_PLUGIN_URL)) {
                        $file = READSCOPE_PLUGIN_DIR . substr($url, strlen(READSCOPE_PLUGIN_URL));
                        $this->assertTrue(is_file($file), "$slug/$page: missing photo $url");
                        continue;
                    }
                    $this->assertTrue(preg_match('~^(http://localhost/page-[a-z]+/|tel:[0-9+]+|#[a-z-]+)$~', $url) === 1, "$slug/$page: $url");
                }
                preg_match_all('~<img [^>]*>~', $html, $images);
                foreach ($images[0] as $image) {
                    $this->assertTrue(preg_match('~alt="[^"]+"~', $image) === 1, "$slug/$page: photo without a description");
                }
            }
        }
    }

    public function test_links_lead_to_pages_the_design_has(): void
    {
        foreach (Library::all() as $slug => $design) {
            $pages = array_keys($design->pages());
            foreach ($pages as $page) {
                preg_match_all('~http://localhost/page-([a-z]+)/~', $design->content($page, $this->site()), $links);
                $this->assertEquals([], array_values(array_diff($links[1], $pages)), "$slug/$page");
            }
        }
    }

    public function test_no_page_uses_the_address_of_the_automatic_lists(): void
    {
        foreach (Library::all() as $slug => $design) {
            $slugs = array_column($design->pages(), 'slug');
            $this->assertEquals([], array_values(array_intersect($slugs, ['tours', 'hotels'])), $slug);
            $this->assertEquals(count($slugs), count(array_unique($slugs)), $slug);
        }
    }

    public function test_the_name_is_escaped_and_the_phone_button_needs_a_number(): void
    {
        $about = Library::all()['operator']->content('about', $this->site());
        $this->assertStringContainsString('Sea &amp; Sky', $about);

        $this->assertStringContainsString('tel:01700000000', $about);
        $this->assertStringNotContainsString('tel:', Library::all()['operator']->content('about', $this->site('')));
    }

    public function test_the_extra_box_of_classic_themes_is_taken_out_of_our_groups_only(): void
    {
        $html  = '<div class="wp-block-group rs-tpl-head"><div class="wp-block-group__inner-container is-layout-flow"><p>A</p><div>B</div></div></div>';
        $clean = '<div class="wp-block-group rs-tpl-head"><p>A</p><div>B</div></div>';

        $this->assertEquals($clean, PageView::unwrapGroup($html, ['attrs' => ['className' => 'rs-tpl-head']]));
        $this->assertEquals($clean, PageView::unwrapGroup($clean, ['attrs' => ['className' => 'rs-tpl-head']]));
        $this->assertEquals($html, PageView::unwrapGroup($html, ['attrs' => ['className' => 'other']]));
    }
}
