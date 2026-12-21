<?php

namespace App\Services\Home;

use App\Enums\Platform;
use App\Enums\ProductType;
use App\Models\Product;

/** Shortcuts to the product types and platforms that currently have products. */
class CategoryService implements BlockService
{
    public function items(): array
    {
        return [
            ...$this->shortcuts('type', fn (string $value) => ProductType::from($value)->label()),
            ...$this->shortcuts('platform', fn (string $value) => Platform::from($value)->label()),
        ];
    }

    private function shortcuts(string $filter, callable $label): array
    {
        return Product::query()
            ->toBase()
            ->groupBy($filter)
            ->select("$filter as value")
            ->selectRaw('count(*) as total')
            ->orderByDesc('total')
            ->get()
            ->map(fn (object $row) => [
                'id' => "$filter-$row->value",
                'label' => $label($row->value),
                'count' => (int) $row->total,
                'link' => "/store?$filter=$row->value",
            ])
            ->all();
    }
}
