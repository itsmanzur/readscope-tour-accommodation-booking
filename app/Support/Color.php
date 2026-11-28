<?php

declare(strict_types=1);

namespace Readscope\Support;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * WCAG colour contrast helpers.
 *
 * Used to keep the admin's brand colours readable: a colour is nudged toward black or white only as far as
 * needed to reach the required contrast ratio, so the brand hue is kept.
 */
final class Color
{
    /** WCAG 2.2 AA minimum for normal-size text. */
    public const AA = 4.5;

    /**
     * Relative luminance (WCAG 2.x) of a #rgb / #rrggbb colour, or null if it cannot be parsed.
     */
    public static function luminance(string $hex): ?float
    {
        $rgb = self::toRgb($hex);
        if ($rgb === null) {
            return null;
        }
        $lin = array_map(static function (int $c): float {
            $s = $c / 255;
            return $s <= 0.03928 ? $s / 12.92 : (($s + 0.055) / 1.055) ** 2.4;
        }, $rgb);

        return 0.2126 * $lin[0] + 0.7152 * $lin[1] + 0.0722 * $lin[2];
    }

    /**
     * Contrast ratio between two colours (1 to 21), or 0 if either cannot be parsed.
     */
    public static function contrast(string $a, string $b): float
    {
        $la = self::luminance($a);
        $lb = self::luminance($b);
        if ($la === null || $lb === null) {
            return 0.0;
        }

        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    /**
     * Return $color, darkened or lightened in small steps until it reaches $ratio against $against.
     * Moves toward black when $against is light and toward white when it is dark. Unparseable input is
     * returned unchanged.
     */
    public static function ensureContrast(string $color, string $against, float $ratio = self::AA): string
    {
        $rgb = self::toRgb($color);
        $lAgainst = self::luminance($against);
        if ($rgb === null || $lAgainst === null) {
            return $color;
        }
        if (self::contrast($color, $against) >= $ratio) {
            return self::toHex($rgb);
        }

        $target = $lAgainst > 0.179 ? 0 : 255;
        for ($step = 1; $step <= 20; $step++) {
            $t = $step / 20;
            $mixed = array_map(static fn (int $c): int => (int) round($c + ($target - $c) * $t), $rgb);
            $hex = self::toHex($mixed);
            if (self::contrast($hex, $against) >= $ratio) {
                return $hex;
            }
        }

        return $target === 0 ? '#000000' : '#ffffff';
    }

    /**
     * The brand colour as used behind button text and as link colour on white or light grey panels, made AA-readable
     * unless a site turns that off with the `readscope/enforce_color_contrast` filter.
     */
    public static function accessiblePrimary(string $color, string $buttonText = '#ffffff'): string
    {
        if (!apply_filters('readscope/enforce_color_contrast', true)) {
            return $color;
        }

        return self::ensureContrast(self::ensureContrast($color, $buttonText), '#f1f5f9');
    }

    /**
     * @return array{0:int,1:int,2:int}|null
     */
    private static function toRgb(string $hex): ?array
    {
        $hex = ltrim(trim($hex), '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (strlen($hex) !== 6 || !ctype_xdigit($hex)) {
            return null;
        }

        return [(int) hexdec(substr($hex, 0, 2)), (int) hexdec(substr($hex, 2, 2)), (int) hexdec(substr($hex, 4, 2))];
    }

    /**
     * @param array<int, int> $rgb
     */
    private static function toHex(array $rgb): string
    {
        return sprintf('#%02x%02x%02x', $rgb[0], $rgb[1], $rgb[2]);
    }
}
