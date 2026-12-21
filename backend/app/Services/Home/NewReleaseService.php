<?php

namespace App\Services\Home;

use App\Enums\ProductType;
use Illuminate\Database\Eloquent\Builder;

class NewReleaseService extends ProductRowService
{
    protected function choose(Builder $query): void
    {
        $query
            ->whereIn('products.type', [ProductType::Game, ProductType::Dlc])
            ->orderByDesc('products.released_on');
    }
}
