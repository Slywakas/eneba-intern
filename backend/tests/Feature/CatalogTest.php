<?php

namespace Tests\Feature;

use App\Models\Offer;
use App\Models\Product;
use App\Models\ProductKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    private function product(string $name, ?int $priceCents, array $attributes = []): Product
    {
        $product = Product::factory()->create(['name' => $name, ...$attributes]);
        if ($priceCents !== null) {
            Offer::factory()->for($product)->withKeys()->create(['price_cents' => $priceCents]);
        }

        return $product;
    }

    private function names(string $query = ''): array
    {
        return $this->getJson("/api/products?$query")->assertOk()->json('data.*.name');
    }

    public function test_price_is_the_cheapest_offer_that_still_has_unsold_keys(): void
    {
        $product = $this->product('Game', 3000);
        Offer::factory()->for($product)->withKeys()->create(['price_cents' => 2000]);
        $soldOut = Offer::factory()->for($product)->create(['price_cents' => 1000]);
        ProductKey::factory()->for($soldOut)->create(['sold_at' => now()]);

        $this->getJson('/api/products')
            ->assertJsonPath('data.0.price_cents', 2000)
            ->assertJsonPath('data.0.offers_count', 2)
            ->assertJsonPath('data.0.discount_percent', 60);
    }

    public function test_sorting_keeps_sold_out_products_last(): void
    {
        $this->product('Sold out', null, ['popularity' => 100]);
        $this->product('Cheap', 1000, ['popularity' => 1]);
        $this->product('Expensive', 4000, ['popularity' => 2]);

        $this->assertSame(['Expensive', 'Cheap', 'Sold out'], $this->names());
        $this->assertSame(['Cheap', 'Expensive', 'Sold out'], $this->names('sort=price_asc'));
        $this->assertSame(['Expensive', 'Cheap', 'Sold out'], $this->names('sort=price_desc'));
        $this->assertSame(['Cheap', 'Expensive', 'Sold out'], $this->names('sort=discount'));
    }

    public function test_filters_combine(): void
    {
        $this->product('Steam cheap', 1000);
        $this->product('Steam expensive', 4000);
        $this->product('Xbox cheap', 1000, ['platform' => 'xbox']);
        $this->product('Epic cheap', 1000, ['platform' => 'epic']);

        $this->assertEqualsCanonicalizing(['Steam cheap', 'Xbox cheap'], $this->names('platform=steam,xbox&price_max=10'));
        $this->assertSame(['Steam expensive'], $this->names('price_min=10.01'));
    }

    public function test_search_matches_parts_of_words_in_any_order(): void
    {
        $this->product('Elden Ring Steam Key', 1000);
        $this->product('100% Orange', 1000);

        $this->assertSame(['Elden Ring Steam Key'], $this->names('search=ring+eld'));
        // "%" is an ordinary character, not a wildcard.
        $this->assertSame(['100% Orange'], $this->names('search='.urlencode('%')));
    }

    public function test_facet_counts_ignore_their_own_selection_only(): void
    {
        $this->product('A', 1000, ['platform' => 'steam', 'region' => 'global']);
        $this->product('B', 1000, ['platform' => 'xbox', 'region' => 'global']);
        $this->product('C', 1000, ['platform' => 'xbox', 'region' => 'europe']);

        $facets = $this->getJson('/api/products?platform=steam')->json('facets');
        $this->assertSame(['xbox' => 2, 'steam' => 1], array_column($facets['platform'], 'count', 'value'));
        $this->assertSame(['global' => 1], array_column($facets['region'], 'count', 'value'));

        // A ticked option stays listed at zero so that it can be unticked.
        $facets = $this->getJson('/api/products?platform=steam&genre=Missing')->json('facets');
        $this->assertSame([['value' => 'steam', 'label' => 'Steam', 'count' => 0]], $facets['platform']);
    }

    public function test_invalid_filters_are_rejected(): void
    {
        $this->getJson('/api/products?platform=atari')->assertUnprocessable();
        $this->getJson('/api/products?sort=random')->assertUnprocessable();
        $this->getJson('/api/products?price_min=-1')->assertUnprocessable();
    }
}
