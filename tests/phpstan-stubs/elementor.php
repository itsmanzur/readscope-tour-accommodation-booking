<?php
/**
 * Minimal Elementor stubs for PHPStan: only the API the plugin's widgets use.
 * Elementor is optional at runtime; ElementorManager only loads the widgets when it is active.
 */

namespace Elementor;

abstract class Widget_Base
{
    /** @param array<string, mixed> $args */
    public function start_controls_section(string $id, array $args = []): void {}

    public function end_controls_section(): void {}

    /** @param array<string, mixed> $args */
    public function add_control(string $id, array $args = []): bool { return true; }

    /** @return array<string, mixed> */
    public function get_settings_for_display(?string $key = null) { return []; }
}

class Controls_Manager
{
    public const TEXT = 'text';
    public const NUMBER = 'number';
    public const SELECT = 'select';
    public const RAW_HTML = 'raw_html';
}

class Widgets_Manager
{
    public function register(Widget_Base $widget): void {}
}

class Elements_Manager
{
    /** @param array<string, mixed> $args */
    public function add_category(string $name, array $args): void {}
}
