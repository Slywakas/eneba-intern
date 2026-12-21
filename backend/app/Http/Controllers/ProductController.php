<?php

namespace App\Http\Controllers;

use App\Http\Requests\CatalogRequest;
use App\Http\Resources\OfferResource;
use App\Http\Resources\ProductCardResource;
use App\Models\Product;
use App\Services\CatalogService;
use App\Services\OfferRecommender;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    private const SIMILAR_LIMIT = 5;

    public function index(CatalogRequest $request, CatalogService $catalog): AnonymousResourceCollection
    {
        $filters = $request->validated();

        return ProductCardResource::collection($catalog->paginate($filters))
            ->additional(['facets' => $catalog->facets($filters)]);
    }

    public function show(string $slug, OfferRecommender $recommender): JsonResponse
    {
        $product = Product::query()->withStock()->where('slug', $slug)->firstOrFail();

        $offers = $product->offers()
            ->inStock()
            ->with('seller')
            ->withCount('availableKeys')
            ->orderBy('price_cents')
            ->orderBy('id')
            ->get()
            ->each->setRelation('product', $product);

        $similar = Product::query()
            ->withStock()
            ->whereKeyNot($product->id)
            ->where('products.title', '!=', $product->title)
            ->where('products.type', $product->type)
            ->when($product->genre, fn ($query, $genre) => $query->where('products.genre', $genre))
            ->whereNotNull('stock.lowest_price_cents')
            ->orderByDesc('products.popularity')
            ->limit(self::SIMILAR_LIMIT)
            ->get();

        return response()->json(['data' => [
            ...(new ProductCardResource($product))->resolve(),
            'genre' => $product->genre,
            'description' => $product->description,
            'released_on' => $product->released_on?->toDateString(),
            'recommended_offer_id' => $recommender->pick($offers)?->id,
            'offers' => OfferResource::collection($offers)->resolve(),
            'similar' => ProductCardResource::collection($similar)->resolve(),
        ]]);
    }
}
