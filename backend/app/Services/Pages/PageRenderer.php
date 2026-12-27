<?php

namespace App\Services\Pages;

use Illuminate\Http\Response;

/**
 * Fills the HTML file of the React app with the content of one page.
 *
 * The built file is the same empty shell for every address. Google can run the app, but most
 * AI crawlers and link previews cannot, and an unknown address must answer 404.
 */
class PageRenderer
{
    public function render(Page $page): Response
    {
        $head = view('pages.head', ['page' => $page])->render();
        $content = $page->content === '' ? '' : view('pages.layout', ['content' => $page->content])->render();

        $html = strtr($this->shell(), [
            '<title>Raktas | Game keys marketplace</title>' => trim($head),
            '<div id="root"></div>' => '<div id="root">'.trim($content).'</div>',
        ]);

        return response($html, $page->status);
    }

    /** JSON for a script element: HEX_TAG stops a "</script>" in the data from ending it. */
    public static function json(mixed $data): string
    {
        return json_encode($data, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private function shell(): string
    {
        // A release keeps the built file in "frontend"; the repository in "frontend/dist".
        $built = base_path('../frontend/dist/index.html');

        return file_get_contents(is_file($built) ? $built : base_path('../frontend/index.html'));
    }
}
