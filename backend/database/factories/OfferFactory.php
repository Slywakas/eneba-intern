<?php

namespace Database\Factories;

use App\Models\Offer;
use App\Models\Product;
use App\Models\ProductKey;
use App\Models\Seller;
use Illuminate\Database\Eloquent\Factories\Factory;

class OfferFactory extends Factory
{
    public function definition(): array
    {
        return ['product_id' => Product::factory(), 'seller_id' => Seller::factory(), 'price_cents' => 2500];
    }

    public function withKeys(int $count = 1): static
    {
        return $this->afterCreating(
            fn (Offer $offer) => ProductKey::factory()->count($count)->for($offer)->create(),
        );
    }
}
