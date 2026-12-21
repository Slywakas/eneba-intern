<?php

namespace Tests\Feature;

use App\Models\HomeBlock;
use App\Models\Offer;
use App\Models\Product;
use Database\Seeders\HomeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    private function product(string $title, int $priceCents, array $attributes = []): void
    {
        $product = Product::factory()->create(['title' => $title, ...$attributes]);
        Offer::factory()->for($product)->withKeys()->create(['price_cents' => $priceCents]);
    }

    private function titles(string $block): array
    {
        return $this->getJson("/api/home/$block")->assertOk()->json('data.*.cover.title');
    }

    public function test_layout_comes_from_the_database(): void
    {
        $this->seed(HomeSeeder::class);
        HomeBlock::query()->where('key', 'deals')->update(['position' => 0, 'title' => 'Changed']);
        HomeBlock::query()->where('key', 'banners')->delete();

        $this->getJson('/api/home')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('data.0', [
                'key' => 'deals',
                'layout' => 'products',
                'title' => 'Changed',
                'link' => '/store?type=game,dlc&sort=discount',
            ]);
    }

    public function test_every_seeded_block_has_a_working_service(): void
    {
        $this->seed(HomeSeeder::class);

        foreach (HomeBlock::query()->pluck('key') as $key) {
            $this->getJson("/api/home/$key")->assertOk()->assertJsonStructure(['data']);
        }
        $this->getJson('/api/home/unknown')->assertNotFound();
    }

    public function test_product_blocks_choose_their_own_products(): void
    {
        $this->product('Popular', 4900, ['popularity' => 9, 'released_on' => '2015-01-01']);
        $this->product('Popular', 4900, ['popularity' => 8, 'platform' => 'xbox', 'released_on' => '2015-01-01']);
        $this->product('Cheap', 500, ['popularity' => 1, 'released_on' => '2016-01-01']);
        $this->product('New', 5000, ['popularity' => 2, 'released_on' => '2026-01-01']);
        $this->product('Card', 1000, ['type' => 'gift_card', 'popularity' => 99]);
        Product::factory()->create(['title' => 'Sold out', 'popularity' => 100]);

        $this->assertSame(['Popular', 'New', 'Cheap'], $this->titles('best-sellers'));
        $this->assertSame(['Cheap', 'Popular'], $this->titles('deals'));
        $this->assertSame(['Card'], $this->titles('gift-cards'));
        $this->assertSame(['New', 'Cheap', 'Popular'], $this->titles('new-releases'));
    }

    public function test_categories_are_counted_from_products(): void
    {
        Product::factory()->count(2)->create();

        $this->getJson('/api/home/categories')->assertJsonPath('data', [
            ['id' => 'type-game', 'label' => 'Games', 'count' => 2, 'link' => '/store?type=game'],
            ['id' => 'platform-steam', 'label' => 'Steam', 'count' => 2, 'link' => '/store?platform=steam'],
        ]);
    }
}
