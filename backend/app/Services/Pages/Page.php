<?php

namespace App\Services\Pages;

/** What search engines, AI assistants and link previews learn about one address. */
final readonly class Page
{
    /**
     * @param  string|null  $path  the one address to index; null keeps the page out of search results
     * @param  string  $content  HTML shown until React starts, and all that robots without JavaScript see
     * @param  list<array<string, mixed>>  $structuredData  schema.org objects
     * @param  array<string, mixed>  $preload  API path => its response, so that React does not ask again
     */
    public function __construct(
        public string $title,
        public string $description = '',
        public ?string $path = null,
        public ?string $markdownPath = null,
        public string $content = '',
        public array $structuredData = [],
        public array $preload = [],
        public int $status = 200,
    ) {}
}
