<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What a product card needs. The product must be loaded with the withStock() scope.
 *
 * @mixin Product
 */
class ProductCardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'type' => ['value' => $this->type->value, 'label' => $this->type->label()],
            'platform' => ['value' => $this->platform->value, 'label' => $this->platform->label()],
            'region' => ['value' => $this->region->value, 'label' => $this->region->label()],
            'cover' => ['title' => $this->title, 'from' => $this->cover_from, 'to' => $this->cover_to],
            'retail_price_cents' => $this->retail_price_cents,
            'price_cents' => $this->lowest_price_cents,
            'discount_percent' => $this->discountPercent($this->lowest_price_cents),
            'offers_count' => $this->offers_count ?? 0,
        ];
    }
}
