<?php

namespace App\Http\Controllers;

use App\Enums\ProductType;
use App\Http\Resources\ProductCardResource;
use App\Services\CatalogService;
use App\Services\OfferRecommender;
use App\Services\Pages\Guide;
use App\Services\Pages\Page;
use App\Services\Pages\PageRenderer;
use App\Support\Money;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** The first HTML of every page. After that React takes over and only uses the API. */
class PageController extends Controller
{
    public function __construct(private readonly PageRenderer $renderer) {}

    public function home(HomeController $home): Response
    {
        $blocks = $home->index()->getData(true);
        $preload = ['/home' => $blocks];
        $rows = [];
        foreach ($blocks['data'] as $block) {
            $content = $home->show($block['key'])->getData(true);
            $preload["/home/{$block['key']}"] = $content;
            if ($block['layout'] === 'products') {
                $rows[] = [...$block, 'products' => $content['data']];
            }
        }

        $heading = 'Game keys, gift cards and subscriptions';
        $description = 'Compare prices from several sellers and get the key right after payment. '
            .'A student demo of a digital marketplace: payments are simulated.';

        return $this->renderer->render(new Page(
            title: "Raktas | $heading",
            description: "$heading. $description",
            path: '/',
            markdownPath: '/llms.txt',
            content: view('pages.home', compact('heading', 'description', 'rows'))->render(),
            structuredData: [
                [
                    '@type' => 'WebSite',
                    'name' => 'Raktas',
                    'url' => config('app.url').'/',
                    'publisher' => [
                        '@type' => 'Organization',
                        'name' => 'Raktas',
                        'url' => config('app.url').'/',
                        'logo' => config('app.url').'/logo.png',
                    ],
                ],
            ],
            preload: $preload,
        ));
    }

    /**
     * Only the whole store and its product types are indexed. Other filters, sorting and search
     * can be combined endlessly and would only repeat the same products.
     */
    public function store(Request $request, CatalogService $catalog): Response
    {
        $type = ProductType::tryFrom((string) $request->string('type'));
        $page = max(1, $request->integer('page', 1));
        $query = array_filter(['type' => $type?->value, 'page' => $page > 1 ? (string) $page : null]);
        if ($query != $request->query()) {
            return $this->app();
        }

        $filters = $type ? ['type' => [$type->value]] : [];
        $products = $catalog->paginate($filters);
        if ($products->isEmpty()) {
            return $this->notFound();
        }

        $path = fn (int $number) => rtrim('/store?'.http_build_query(
            array_filter(['type' => $type?->value, 'page' => $number > 1 ? $number : null]),
        ), '?');
        $heading = $type ? $type->label() : 'Games, gift cards, top-ups and more';
        $cards = ProductCardResource::collection($products)
            ->additional(['facets' => $catalog->facets($filters)])
            ->response()->getData(true);

        return $this->renderer->render(new Page(
            title: ($type ? "{$type->label()}: compare prices" : 'All products').($page > 1 ? ", page $page" : '').' | Raktas',
            description: "$heading: {$products->total()} digital products with prices from several sellers, "
                .'for Steam, Xbox, PSN, Nintendo and other platforms. The key is shown right after payment.',
            path: $path($page),
            markdownPath: '/store.md',
            content: view('pages.store', [
                'heading' => $heading,
                'total' => $products->total(),
                'products' => $cards['data'],
                'pages' => collect(range(1, $products->lastPage()))->mapWithKeys(fn (int $number) => [$number => $path($number)]),
            ])->render(),
            preload: ['/products?'.http_build_query($query) => $cards],
        ));
    }

    public function product(string $slug, ProductController $products, OfferRecommender $recommender): Response
    {
        try {
            $response = $products->show($slug, $recommender)->getData(true);
        } catch (ModelNotFoundException) {
            return $this->notFound();
        }

        $product = $response['data'];
        $path = "/product/$slug";
        $prices = array_column($product['offers'], 'price_cents');
        $offers = count($prices);
        $summary = $offers > 0
            ? "$offers ".($offers === 1 ? 'offer' : 'offers').' from '.Money::format(min($prices)).'.'
            : 'Currently sold out.';

        return $this->renderer->render(new Page(
            title: "{$product['name']} | Raktas",
            description: "{$product['name']}: $summary {$product['description']}",
            path: $path,
            markdownPath: "$path.md",
            content: view('pages.product', ['product' => $product, 'facts' => self::facts($product)])->render(),
            structuredData: array_filter([
                [
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        self::crumb(1, 'Store', '/store'),
                        self::crumb(2, $product['type']['label'], "/store?type={$product['type']['value']}"),
                        self::crumb(3, $product['name'], $path),
                    ],
                ],
                // Google requires a price, so a sold-out product is described without this part.
                // Seller ratings are demo data and must not be presented as real reviews.
                $offers > 0 ? [
                    '@type' => 'Product',
                    'name' => $product['name'],
                    'description' => $product['description'],
                    'url' => config('app.url').$path,
                    'sku' => $slug,
                    'category' => $product['type']['label'],
                    'offers' => [
                        '@type' => 'AggregateOffer',
                        'priceCurrency' => 'EUR',
                        'lowPrice' => number_format(min($prices) / 100, 2, '.', ''),
                        'highPrice' => number_format(max($prices) / 100, 2, '.', ''),
                        'offerCount' => $offers,
                        'availability' => 'https://schema.org/InStock',
                    ],
                ] : null,
            ]),
            preload: ["/products/$slug" => $response],
        ));
    }

    public function guide(Guide $guide): Response
    {
        return $this->renderer->render(new Page(
            title: 'How Raktas works: keys, regions, payment and invitations',
            description: 'How offers are recommended, when you get your key, what regions mean and how long an order is reserved.',
            path: Guide::PATH,
            markdownPath: Guide::PATH.'.md',
            content: $guide->html(),
            preload: ['/guide' => ['data' => $guide->html()]],
        ));
    }

    /** Pages that only make sense for one visitor: the cart, sign-in, orders and the account. */
    public function app(): Response
    {
        return $this->renderer->render(new Page('Raktas | Game keys marketplace'));
    }

    public function notFound(): Response
    {
        // Unknown API addresses keep answering with JSON.
        if (request()->is('api/*')) {
            throw new NotFoundHttpException;
        }

        return $this->renderer->render(new Page('Page not found | Raktas', status: 404));
    }

    /** @return array<string, string> */
    public static function facts(array $product): array
    {
        return array_filter([
            'Platform' => $product['platform']['label'],
            'Region' => $product['region']['value'] === 'global'
                ? 'Global, can be activated in any country'
                : "{$product['region']['label']}, can only be activated in this region",
            'Genre' => $product['genre'],
            'Release date' => $product['released_on'],
            'Delivery' => 'Digital key, shown right after payment',
        ]);
    }

    private static function crumb(int $position, string $name, string $path): array
    {
        return ['@type' => 'ListItem', 'position' => $position, 'name' => $name, 'item' => config('app.url').$path];
    }
}
