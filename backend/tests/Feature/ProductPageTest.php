<?php

namespace Tests\Feature;

use App\Models\Offer;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_in_stock_offers_from_cheapest_without_leaking_keys(): void
    {
        $product = Product::factory()->create();
        Offer::factory()->for($product)->withKeys(1)->create(['price_cents' => 3000]);
        $cheapest = Offer::factory()->for($product)->withKeys(3)->create(['price_cents' => 2000]);
        Offer::factory()->for($product)->create(['price_cents' => 1000]); // no keys

        $response = $this->getJson("/api/products/{$product->slug}")
            ->assertOk()
            ->assertJsonCount(2, 'data.offers')
            ->assertJsonPath('data.offers.0.id', $cheapest->id)
            ->assertJsonPath('data.offers.0.stock', 3)
            ->assertJsonPath('data.price_cents', 2000);

        $this->assertContains($response->json('data.recommended_offer_id'), $response->json('data.offers.*.id'));
        $this->assertStringNotContainsString($cheapest->availableKeys()->first()->code, $response->getContent());
    }

    public function test_sold_out_product_is_still_viewable(): void
    {
        $product = Product::factory()->create();

        $this->getJson("/api/products/{$product->slug}")
            ->assertOk()
            ->assertJsonPath('data.price_cents', null)
            ->assertJsonPath('data.recommended_offer_id', null)
            ->assertJsonCount(0, 'data.offers');
    }

    public function test_unknown_product_is_not_found(): void
    {
        $this->getJson('/api/products/missing')->assertNotFound();
    }
}
