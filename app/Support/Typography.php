<?php

declare(strict_types=1);

namespace Readscope\Support;

use Readscope\Config\Config;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Typography
 *
 * Which fonts Readscope Booking uses and how they are loaded.
 *
 * Text, forms, prices and buttons use Anek Bangla by default: its variable file carries every weight
 * Readscope Booking needs, so the booking panel looks the same on every theme (a theme's body font is often a reading
 * serif with one weight loaded, which turns small UI text muddy and fakes bold). Headings follow the theme's
 * heading font so pages still belong to the site; Bengali in them falls back to Anek Bangla.
 *
 * Modes (Settings -> Appearance -> Font):
 * - anek:     Anek Bangla for text, the theme's heading font for headings (default)
 * - anek_all: Anek Bangla for text and headings
 * - theme:    the theme's fonts for text and headings, Anek Bangla for Bengali
 *
 * @package Readscope\Support
 */
class Typography
{
    public const MODES  = ['anek', 'anek_all', 'theme'];
    public const HANDLE = 'readscope-fonts';

    /** The UI font stack WordPress admin uses. */
    public const SYSTEM_STACK = '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif';

    public static function mode(): string
    {
        $mode = (string) Config::get('font_family', 'anek');

        return in_array($mode, self::MODES, true) ? $mode : 'anek';
    }

    /**
     * font-family values for front-end text and headings.
     *
     * @return array{text: string, heading: string}
     */
    public static function frontendStacks(?string $mode = null): array
    {
        // The theme's families are read in the browser (themeFontScript()); the fallbacks cover the moment before.
        $themeText    = 'var(--trv-font-theme, ' . self::SYSTEM_STACK . ')';
        $themeHeading = 'var(--trv-font-theme-heading, ' . $themeText . ')';

        return match ($mode ?? self::mode()) {
            'anek_all' => ['text' => '"Readscope Anek", ' . self::SYSTEM_STACK, 'heading' => '"Readscope Anek", ' . self::SYSTEM_STACK],
            'theme'    => ['text' => '"Readscope Bangla", ' . $themeText, 'heading' => '"Readscope Bangla", ' . $themeHeading],
            default    => ['text' => '"Readscope Anek", ' . self::SYSTEM_STACK, 'heading' => '"Readscope Bangla", ' . $themeHeading],
        };
    }

    public static function adminStack(): string
    {
        return '"Readscope Bangla", ' . self::SYSTEM_STACK;
    }

    /**
     * Load the font faces and the --trv-font, --trv-font-heading and --trv-font-admin variables.
     */
    public static function enqueue(): void
    {
        if (wp_style_is(self::HANDLE, 'enqueued')) {
            return;
        }
        $file = READSCOPE_PLUGIN_DIR . 'assets/css/readscope-fonts.css';
        $stacks = self::frontendStacks();
        wp_enqueue_style(self::HANDLE, READSCOPE_PLUGIN_URL . 'assets/css/readscope-fonts.css', [], file_exists($file) ? (string) filemtime($file) : READSCOPE_VERSION);
        wp_add_inline_style(self::HANDLE, sprintf(
            ':root{--trv-font:%s;--trv-font-heading:%s;--trv-font-admin:%s;}',
            $stacks['text'],
            $stacks['heading'],
            self::adminStack()
        ));
    }

    /**
     * Font files worth fetching early on a page that uses them: the one that draws the site language's body text.
     * With the theme's own fonts, Readscope Booking only adds Bengali.
     *
     * @return string[] File names in assets/fonts.
     */
    public static function preloadFiles(?string $mode = null, ?bool $bengali = null): array
    {
        $mode    = $mode ?? self::mode();
        $bengali = $bengali ?? (function_exists('readscope_is_bengali') && readscope_is_bengali());

        if ($bengali) {
            $files = ['AnekBangla-bengali.woff2'];
        } else {
            $files = $mode === 'theme' ? [] : ['AnekBangla-latin.woff2'];
        }

        return array_values((array) apply_filters('readscope/fonts/preload', $files, $mode, $bengali));
    }

    /**
     * wp_preload_resources (WordPress 6.1+): only when the fonts are queued in the head.
     *
     * @param array<int, array<string, string>> $resources
     * @return array<int, array<string, string>>
     */
    public static function preloadResources(array $resources): array
    {
        if (is_admin() || !wp_style_is(self::HANDLE, 'enqueued')) {
            return $resources;
        }

        foreach (self::preloadFiles() as $file) {
            $resources[] = [
                // Same URL as in readscope-fonts.css (no version query), or the browser would fetch it twice.
                'href'        => READSCOPE_PLUGIN_URL . 'assets/fonts/' . basename((string) $file),
                'as'          => 'font',
                'type'        => 'font/woff2',
                'crossorigin' => 'anonymous',
            ];
        }

        return $resources;
    }

    /**
     * Hand the theme's text and heading families to Readscope Booking (--trv-font-theme, --trv-font-theme-heading).
     * CSS cannot put a fallback behind an inherited family, so the names are read once in the browser.
     */
    public static function registerThemeFontScript(): void
    {
        if (self::mode() === 'anek_all') {
            return;
        }
        add_action('wp_body_open', [self::class, 'printThemeFontScript'], 1);
        add_action('wp_footer', [self::class, 'printThemeFontScript'], 1); // themes without wp_body_open
    }

    public static function printThemeFontScript(): void
    {
        // Only on pages that load the fonts. Content that asks for them after the body opened (a widget shortcode)
        // is picked up by the second call, in the footer.
        static $printed = false;
        if ($printed || is_admin() || !wp_style_is(self::HANDLE, 'enqueued')) {
            return;
        }
        $printed = true;
        wp_print_inline_script_tag(self::themeFontScript(), ['id' => 'readscope-theme-font']);
    }

    public static function themeFontScript(): string
    {
        return "(function(){var r=document.documentElement,b=document.body;if(!b||r.style.getPropertyValue('--trv-font-theme')){return;}"
            . "var t=window.getComputedStyle(b).fontFamily;if(t){r.style.setProperty('--trv-font-theme',t);}"
            . "var h=document.createElement('h2');h.style.cssText='position:absolute;visibility:hidden;margin:0';b.appendChild(h);"
            . "var f=window.getComputedStyle(h).fontFamily;b.removeChild(h);if(f){r.style.setProperty('--trv-font-theme-heading',f);}})();";
    }
}
