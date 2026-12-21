<?php

namespace App\Services\Home;

use App\Enums\ProductType;
use Illuminate\Database\Eloquent\Builder;

class DealService extends ProductRowService
{
    protected function choose(Builder $query): void
    {
        $query
            ->whereIn('products.type', [ProductType::Game, ProductType::Dlc])
            ->whereColumn('stock.lowest_price_cents', '<', 'products.retail_price_cents')
            ->orderByRaw('stock.lowest_price_cents * 1.0 / products.retail_price_cents');
    }
}
