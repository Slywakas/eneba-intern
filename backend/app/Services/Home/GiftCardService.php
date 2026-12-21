<?php

namespace App\Services\Home;

use App\Enums\ProductType;
use Illuminate\Database\Eloquent\Builder;

class GiftCardService extends ProductRowService
{
    protected function choose(Builder $query): void
    {
        $query
            ->where('products.type', ProductType::GiftCard)
            ->orderByDesc('products.popularity');
    }
}
