<?php

namespace App\Services\Home;

use App\Http\Resources\ProductCardResource;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;

/** Base of the blocks that are a row of product cards; each one only chooses the products. */
abstract class ProductRowService implements BlockService
{
    private const LIMIT = 10;

    abstract protected function choose(Builder $query): void;

    public function items(): array
    {
        $query = Product::query()->withStock()->whereNotNull('stock.lowest_price_cents');
        $this->choose($query);

        // One edition per title, or a single game could fill the whole row.
        $products = $query->orderBy('products.id')->get()->unique('title')->take(self::LIMIT);

        return ProductCardResource::collection($products->values())->resolve();
    }
}
