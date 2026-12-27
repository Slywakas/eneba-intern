<?php

namespace App\Http\Controllers;

use App\Enums\ProductType;
use App\Models\Product;
use App\Services\OfferRecommender;
use App\Services\Pages\Guide;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

/** Files for robots: robots.txt and sitemap.xml for search engines, Markdown for AI assistants. */
class CrawlerController extends Controller
{
    private const POPULAR_LIMIT = 15;

    public function robots(): Response
    {
        return $this->text('markdown.robots', ['url' => config('app.url')], 'text/plain');
    }

    public function sitemap(): Response
    {
        // The date of the last real change: Google ignores it when it is not accurate.
        $products = Product::query()
            ->withMax('offers', 'updated_at')
            ->orderBy('id')
            ->get(['id', 'slug', 'updated_at'])
            ->map(fn (Product $product) => [
                'path' => "/product/$product->slug",
                'changed' => $product->updated_at->max($product->offers_max_updated_at)->toAtomString(),
            ]);
        $pages = collect(['/', '/store', Guide::PATH])
            ->concat(array_map(fn (ProductType $type) => "/store?type=$type->value", ProductType::cases()))
            ->map(fn (string $path) => ['path' => $path, 'changed' => null]);

        return $this->text('pages.sitemap', [
            'url' => config('app.url'),
            'pages' => $pages->concat($products),
        ], 'application/xml');
    }

    public function llms(): Response
    {
        return $this->text('markdown.llms', [
            'url' => config('app.url'),
            'total' => Product::query()->count(),
            'popular' => $this->products()->take(self::POPULAR_LIMIT),
        ]);
    }

    public function store(): Response
    {
        return $this->text('markdown.store', [
            'types' => $this->products()->groupBy(fn (Product $product) => $product->type->label()),
        ]);
    }

    public function product(string $slug, ProductController $products, OfferRecommender $recommender): Response
    {
        $product = $products->show($slug, $recommender)->getData(true)['data'];

        return $this->text('markdown.product', ['product' => $product, 'facts' => PageController::facts($product)]);
    }

    public function guide(Guide $guide): Response
    {
        return response($guide->markdown())->header('Content-Type', 'text/markdown; charset=utf-8');
    }

    /** @return Collection<int, Product> the most popular first */
    private function products(): Collection
    {
        return Product::query()->withStock()->orderByDesc('products.popularity')->orderBy('products.id')->get();
    }

    private function text(string $view, array $data, string $type = 'text/markdown'): Response
    {
        return response(view($view, $data)->render())->header('Content-Type', "$type; charset=utf-8");
    }
}
