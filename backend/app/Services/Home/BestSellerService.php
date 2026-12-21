<?php

namespace App\Services\Home;

use App\Enums\ProductType;
use Illuminate\Database\Eloquent\Builder;

class BestSellerService extends ProductRowService
{
    protected function choose(Builder $query): void
    {
        $query
            ->where('products.type', ProductType::Game)
            ->orderByDesc('products.popularity');
    }
}
