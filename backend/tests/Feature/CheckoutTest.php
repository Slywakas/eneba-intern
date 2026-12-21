<?php

namespace Tests\Feature;

use App\Models\Offer;
use App\Models\Product;
use App\Models\ProductKey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function offer(int $priceCents, int $keys): Offer
    {
        return Offer::factory()->withKeys($keys)->create(['price_cents' => $priceCents]);
    }

    private function place(User $user, array $items, int $totalCents): TestResponse
    {
        return $this->actingAs($user)->postJson('/api/orders', ['items' => $items, 'total_cents' => $totalCents]);
    }

    private function pay(string $number, string $method = 'approved'): TestResponse
    {
        return $this->postJson("/api/orders/$number/payment", ['method' => $method]);
    }

    private function stock(Offer $offer): int
    {
        return $offer->availableKeys()->count();
    }

    public function test_buyer_pays_and_receives_keys(): void
    {
        $user = User::factory()->create();
        $first = $this->offer(1000, 3);
        $second = $this->offer(550, 1);

        $placed = $this->place($user, [$first->id => 2, $second->id => 1], 2550)->assertCreated();
        $placed->assertJsonPath('data.status', 'pending')->assertJsonPath('data.items.0.keys', []);
        $this->assertStringNotContainsString($second->keys()->first()->code, $placed->getContent());
        $this->assertSame(1, $this->stock($first));

        $paid = $this->pay($placed->json('data.number'))->assertOk()->assertJsonPath('data.status', 'paid');
        $this->assertCount(2, array_unique($paid->json('data.items.0.keys')));
        $this->assertSame([$second->keys()->first()->code], $paid->json('data.items.1.keys'));
        $this->assertSame(3, ProductKey::query()->whereNotNull('sold_at')->count());

        $this->getJson('/api/orders')->assertOk()->assertJsonCount(1, 'data')->assertJsonMissingPath('data.0.items.0.keys');
    }

    public function test_the_last_key_goes_to_one_buyer_only(): void
    {
        $offer = $this->offer(1000, 1);
        $order = $this->place(User::factory()->create(), [$offer->id => 1], 1000)->assertCreated();

        $this->place(User::factory()->create(), [$offer->id => 1], 1000)->assertConflict();

        $this->assertDatabaseCount('orders', 1);
        $this->assertNotNull($order->json('data.number'));
    }

    public function test_unpaid_reservation_runs_out(): void
    {
        $slow = User::factory()->create();
        $fast = User::factory()->create();
        $offer = $this->offer(1000, 1);
        $slowOrder = $this->place($slow, [$offer->id => 1], 1000)->json('data.number');

        $this->travel(16)->minutes();
        $fastOrder = $this->place($fast, [$offer->id => 1], 1000)->assertCreated()->json('data.number');
        $this->pay($fastOrder)->assertOk();

        $this->actingAs($slow);
        $this->pay($slowOrder)->assertConflict();
        $this->getJson("/api/orders/$slowOrder")
            ->assertJsonPath('data.status', 'expired')
            ->assertJsonPath('data.items.0.keys', []);
    }

    public function test_declined_payment_can_be_retried(): void
    {
        $offer = $this->offer(1000, 1);
        $number = $this->place(User::factory()->create(), [$offer->id => 1], 1000)->json('data.number');

        $this->pay($number, 'declined')->assertPaymentRequired()->assertJsonStructure(['message']);
        $this->getJson("/api/orders/$number")->assertJsonPath('data.status', 'pending');
        $this->pay($number)->assertOk();
    }

    public function test_paying_twice_does_not_sell_more_keys(): void
    {
        $offer = $this->offer(1000, 3);
        $number = $this->place(User::factory()->create(), [$offer->id => 1], 1000)->json('data.number');

        $keys = $this->pay($number)->json('data.items.0.keys');
        $this->assertSame($keys, $this->pay($number)->assertOk()->json('data.items.0.keys'));
        $this->assertSame(2, $this->stock($offer));
    }

    public function test_price_is_checked_on_the_server(): void
    {
        $offer = $this->offer(1000, 1);

        $this->place(User::factory()->create(), [$offer->id => 1], 1)->assertConflict();
        $this->assertSame(1, $this->stock($offer));
    }

    public function test_new_order_releases_the_previous_unpaid_one(): void
    {
        $user = User::factory()->create();
        $offer = $this->offer(1000, 1);
        $first = $this->place($user, [$offer->id => 1], 1000)->json('data.number');

        // The buyer's own reservation still counts as available in their cart, not in others'.
        $this->getJson("/api/cart?items[$offer->id]=1")->assertJsonPath('available', true);
        $this->actingAs(User::factory()->create())
            ->getJson("/api/cart?items[$offer->id]=1")->assertJsonPath('available', false);

        $this->place($user, [$offer->id => 1], 1000)->assertCreated();
        $this->getJson("/api/orders/$first")->assertJsonPath('data.status', 'cancelled');
        $this->pay($first)->assertConflict();
    }

    public function test_orders_are_private(): void
    {
        $offer = $this->offer(1000, 1);
        $this->getJson('/api/orders')->assertUnauthorized();
        $this->postJson('/api/orders', ['items' => [$offer->id => 1], 'total_cents' => 1000])->assertUnauthorized();

        $number = $this->place(User::factory()->create(), [$offer->id => 1], 1000)->json('data.number');

        $this->actingAs(User::factory()->create());
        $this->getJson("/api/orders/$number")->assertNotFound();
        $this->pay($number)->assertNotFound();
        $this->getJson('/api/orders')->assertJsonCount(0, 'data');
    }

    public function test_cart_shows_current_prices_to_guests(): void
    {
        $offer = $this->offer(1000, 2);

        $this->getJson("/api/cart?items[$offer->id]=3&items[999]=1")
            ->assertOk()
            ->assertJsonCount(1, 'lines')
            ->assertJsonPath('lines.0.stock', 2)
            ->assertJsonPath('available', false)
            ->assertJsonPath('total_cents', 3000);
        $this->getJson("/api/cart?items[$offer->id]=0")->assertUnprocessable();
        $this->getJson('/api/cart?items[abc]=1')->assertUnprocessable();
        $this->getJson('/api/cart')->assertOk()->assertJsonCount(0, 'lines');
    }

    public function test_order_keeps_the_price_it_was_placed_with(): void
    {
        $offer = $this->offer(1000, 1);
        $number = $this->place(User::factory()->create(), [$offer->id => 1], 1000)->json('data.number');
        $offer->update(['price_cents' => 9999]);
        Product::query()->update(['name' => 'Renamed']);

        $this->pay($number)
            ->assertJsonPath('data.total_cents', 1000)
            ->assertJsonPath('data.items.0.price_cents', 1000);
        $this->assertNotSame('Renamed', $this->getJson("/api/orders/$number")->json('data.items.0.product_name'));
    }
}
