<?php

declare(strict_types=1);

namespace Readscope\Templates;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Writes the markup of WordPress core blocks exactly as the block editor saves it, so every page of a design can
 * be edited there. Texts are escaped here.
 *
 * @package Readscope\Templates
 */
final class Blocks
{
    /**
     * A full-width part of the page.
     */
    public static function section(string $class, string ...$inner): string
    {
        return self::wrap('rs-tpl ' . $class, 'full', $inner);
    }

    public static function group(string $class, string ...$inner): string
    {
        return self::wrap($class, '', $inner);
    }

    public static function heading(int $level, string $text, string $class = ''): string
    {
        $attrs = $level === 2 ? [] : ['level' => $level];

        return self::block('heading', $attrs + self::className($class), sprintf(
            '<h%1$d class="%2$s">%3$s</h%1$d>',
            $level,
            esc_attr(trim('wp-block-heading ' . $class)),
            esc_html($text)
        ));
    }

    public static function text(string $text, string $class = ''): string
    {
        return self::block('paragraph', self::className($class), sprintf(
            '<p%s>%s</p>',
            $class !== '' ? ' class="' . esc_attr($class) . '"' : '',
            esc_html($text)
        ));
    }

    /**
     * @param array{id: int, url: string} $photo
     */
    public static function photo(array $photo, string $alt, string $class = ''): string
    {
        $id = $photo['id'];

        return self::block('image', ($id > 0 ? ['id' => $id] : []) + ['sizeSlug' => 'full', 'linkDestination' => 'none'] + self::className($class), sprintf(
            '<figure class="%s"><img src="%s" alt="%s"%s/></figure>',
            esc_attr(trim('wp-block-image size-full ' . $class)),
            esc_url($photo['url']),
            esc_attr($alt),
            $id > 0 ? ' class="wp-image-' . $id . '"' : ''
        ));
    }

    /**
     * Buttons side by side, the first one filled and the others quiet.
     *
     * @param array<string, string> $links Text => address.
     */
    public static function buttons(array $links): string
    {
        $buttons = [];
        foreach ($links as $text => $url) {
            $class     = $buttons === [] ? 'rs-tpl-button' : 'rs-tpl-button rs-tpl-button-quiet';
            $buttons[] = self::block('button', self::className($class), sprintf(
                '<div class="wp-block-button %s"><a class="wp-block-button__link wp-element-button" href="%s">%s</a></div>',
                esc_attr($class),
                esc_url($url),
                esc_html((string) $text)
            ));
        }

        return self::block('buttons', self::className('rs-tpl-buttons'), '<div class="wp-block-buttons rs-tpl-buttons">' . implode("\n\n", $buttons) . '</div>');
    }

    /**
     * A block of this plugin, drawn on the server.
     *
     * @param array<string, int|string> $attrs
     */
    public static function plugin(string $name, array $attrs = []): string
    {
        return '<!-- wp:readscope/' . $name . ' ' . ($attrs !== [] ? self::json($attrs) . ' ' : '') . '/-->';
    }

    /**
     * @param array<int, string> $inner
     */
    private static function wrap(string $class, string $align, array $inner): string
    {
        $attrs = ($align !== '' ? ['align' => $align] : []) + self::className($class);

        return self::block('group', $attrs, sprintf(
            '<div class="%s">%s</div>',
            esc_attr('wp-block-group' . ($align !== '' ? ' align' . $align : '') . ' ' . $class),
            implode("\n\n", array_filter($inner))
        ));
    }

    /**
     * @param array<string, int|string> $attrs
     */
    private static function block(string $name, array $attrs, string $html): string
    {
        return '<!-- wp:' . $name . ' ' . ($attrs !== [] ? self::json($attrs) . ' ' : '') . "-->\n" . $html . "\n<!-- /wp:" . $name . ' -->';
    }

    /**
     * @return array<string, string>
     */
    private static function className(string $class): array
    {
        return $class !== '' ? ['className' => $class] : [];
    }

    /**
     * @param array<string, int|string> $attrs
     */
    private static function json(array $attrs): string
    {
        return (string) wp_json_encode($attrs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
    }
}
