<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProductCardResource;
use App\Models\Product;
use App\Services\SearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    private const PHRASES = 5;

    private const PRODUCTS = 6;

    /** What the search field shows while typing; popular titles while it is still empty. */
    public function suggestions(Request $request, SearchService $search): JsonResponse
    {
        $query = trim($request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? '');

        if ($query === '') {
            return response()->json(['phrases' => $this->popularTitles(), 'products' => []]);
        }

        $ids = $search->productIds($query);
        $rank = array_flip($ids);
        $products = Product::query()
            ->withStock()
            ->whereIntegerInRaw('products.id', $ids)
            ->get()
            ->sortBy(fn (Product $product) => $rank[$product->id])
            ->values();

        return response()->json([
            'phrases' => $products->pluck('title')->unique()->take(self::PHRASES)->values(),
            'products' => ProductCardResource::collection($products->take(self::PRODUCTS))->resolve(),
        ]);
    }

    private function popularTitles(): array
    {
        return Product::query()
            ->groupBy('title')
            ->orderByRaw('max(popularity) desc')
            ->limit(self::PHRASES)
            ->pluck('title')
            ->all();
    }
}
