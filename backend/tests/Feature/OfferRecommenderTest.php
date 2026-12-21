<?php

namespace Tests\Feature;

use App\Models\Offer;
use App\Models\Product;
use App\Models\Seller;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfferRecommenderTest extends TestCase
{
    use RefreshDatabase;

    private function offer(Product $product, int $priceCents, float $rating): Offer
    {
        return Offer::factory()
            ->for($product)
            ->for(Seller::factory()->create(['rating' => $rating]))
            ->withKeys()
            ->create(['price_cents' => $priceCents]);
    }

    private function recommendedId(Product $product): int
    {
        return $this->getJson("/api/products/{$product->slug}")->json('data.recommended_offer_id');
    }

    public function test_prefers_the_cheapest_trusted_seller(): void
    {
        $product = Product::factory()->create();
        $this->offer($product, 1000, 8.99);
        $this->offer($product, 3000, 9.9);
        $expected = $this->offer($product, 2000, 9.0);

        $this->assertSame($expected->id, $this->recommendedId($product));
    }

    public function test_falls_back_to_the_cheapest_when_nobody_is_trusted(): void
    {
        $product = Product::factory()->create();
        $this->offer($product, 2000, 8.5);
        $expected = $this->offer($product, 1000, 7.0);

        $this->assertSame($expected->id, $this->recommendedId($product));
    }
}
