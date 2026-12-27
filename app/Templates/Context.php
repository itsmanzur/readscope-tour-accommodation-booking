<?php

declare(strict_types=1);

namespace Readscope\Templates;

use Closure;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * What a design needs to know about the site while its pages are built: where the other pages are, where the
 * photos are, and who the business is.
 *
 * @package Readscope\Templates
 */
final class Context
{
    /**
     * @param array<string, string>                        $urls  Page key => address.
     * @param Closure(string): array{id: int, url: string} $photo Finds a photo by its name in assets/demo.
     */
    public function __construct(
        private array $urls,
        private Closure $photo,
        public string $name,
        public string $phone = ''
    ) {
    }

    public function url(string $page): string
    {
        return $this->urls[$page] ?? '';
    }

    /**
     * @return array{id: int, url: string}
     */
    public function photo(string $name): array
    {
        return ($this->photo)($name);
    }
}
