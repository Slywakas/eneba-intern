<?php

namespace App\Http\Resources;

use App\Models\Offer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Expects seller, product and available_keys_count to be loaded.
 *
 * @mixin Offer
 */
class OfferResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'price_cents' => $this->price_cents,
            'discount_percent' => $this->product->discountPercent($this->price_cents),
            'stock' => $this->available_keys_count,
            'seller' => [
                'name' => $this->seller->name,
                'rating' => $this->seller->rating,
                'reviews_count' => $this->seller->reviews_count,
            ],
        ];
    }
}
