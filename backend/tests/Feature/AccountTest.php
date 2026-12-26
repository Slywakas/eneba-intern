<?php

namespace Tests\Feature;

use App\Models\Offer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    /** The user factory's password. */
    private const PASSWORD = 'password';

    private function addSession(User $user, string $id, string $userAgent = ''): void
    {
        DB::table('sessions')->insert([
            'id' => $id, 'user_id' => $user->id, 'ip_address' => '10.0.0.1',
            'user_agent' => $userAgent, 'payload' => '', 'last_activity' => now()->timestamp,
        ]);
    }

    private function buy(User $buyer, int $priceCents, ?string $method = 'approved'): array
    {
        $offer = Offer::factory()->withKeys(1)->create(['price_cents' => $priceCents]);
        $order = $this->actingAs($buyer)
            ->postJson('/api/orders', ['items' => [$offer->id => 1], 'total_cents' => $priceCents])
            ->assertCreated()->json('data');
        $this->postJson("/api/orders/{$order['number']}/payment", array_filter(['method' => $method]))->assertOk();

        return $order;
    }

    private function credit(User $user): int
    {
        return $this->actingAs($user)->getJson('/api/account')->assertOk()->json('data.credit_cents');
    }

    public function test_guests_have_no_account_pages(): void
    {
        foreach (['/api/account', '/api/account/sessions', '/api/account/referrals'] as $path) {
            $this->getJson($path)->assertUnauthorized();
        }
        $this->patchJson('/api/account')->assertUnauthorized();
        $this->putJson('/api/account/password')->assertUnauthorized();
        $this->deleteJson('/api/account')->assertUnauthorized();
    }

    public function test_name_changes_freely_but_email_needs_the_password(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);
        User::factory()->create(['email' => 'taken@example.com']);
        $this->actingAs($user);

        $this->patchJson('/api/account', ['name' => 'Ana', 'email' => 'ana@example.com'])
            ->assertOk()->assertExactJson(['data' => ['name' => 'Ana', 'email' => 'ana@example.com']]);

        $change = ['name' => 'Ana', 'email' => 'New@example.com'];
        $this->patchJson('/api/account', $change)->assertJsonValidationErrors('current_password');
        $this->patchJson('/api/account', [...$change, 'current_password' => 'wrong'])->assertJsonValidationErrors('current_password');
        $this->patchJson('/api/account', [...$change, 'email' => 'taken@example.com', 'current_password' => self::PASSWORD])
            ->assertJsonValidationErrors('email');
        $this->assertSame('ana@example.com', $user->refresh()->email);

        $this->patchJson('/api/account', [...$change, 'current_password' => self::PASSWORD])->assertOk();
        $this->assertSame('new@example.com', $user->refresh()->email);
    }

    public function test_changing_the_password_ends_other_sessions(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->addSession($user, 'laptop');
        $this->addSession($other, 'somebody-else');
        $this->actingAs($user);

        $new = ['password' => 'new-password', 'password_confirmation' => 'new-password'];
        $this->putJson('/api/account/password', [...$new, 'current_password' => 'wrong'])->assertJsonValidationErrors('current_password');
        $this->putJson('/api/account/password', [...$new, 'current_password' => self::PASSWORD, 'password_confirmation' => 'typo'])
            ->assertJsonValidationErrors('password');
        $this->assertDatabaseHas('sessions', ['id' => 'laptop']);

        $this->putJson('/api/account/password', [...$new, 'current_password' => self::PASSWORD])->assertNoContent();
        $this->assertTrue(Hash::check('new-password', $user->refresh()->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'laptop']);
        $this->assertDatabaseHas('sessions', ['id' => 'somebody-else']);
    }

    public function test_sessions_are_listed_and_ended(): void
    {
        $user = User::factory()->create();
        $this->addSession($user, 'laptop', 'Mozilla/5.0 (Windows NT 10.0) AppleWebKit/537.36 Chrome/140.0 Safari/537.36 Edg/140.0');
        $this->addSession(User::factory()->create(), 'somebody-else');

        $this->actingAs($user)->getJson('/api/account/sessions')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.device', 'Edge on Windows')
            ->assertJsonPath('data.0.current', false);
        $this->deleteJson('/api/account/sessions')->assertNoContent();
        $this->assertSame(['somebody-else'], DB::table('sessions')->pluck('id')->all());
    }

    public function test_friend_joins_with_a_code_and_brings_credit_once(): void
    {
        $ana = User::factory()->create();
        $this->postJson('/api/register', [
            'name' => 'Bob Smith', 'email' => 'bob@example.com', 'password' => 'long-enough',
            'referral_code' => strtolower($ana->referral_code),
        ])->assertCreated();
        $bob = User::query()->where('email', 'bob@example.com')->first();
        $this->assertSame($ana->id, $bob->referred_by);

        $this->buy($bob, 2000);
        $this->buy($bob, 9000);

        $this->assertSame(100, $this->credit($ana)); // 5% of the first order only
        $this->assertSame(0, $this->credit($bob));
        $this->getJson('/api/account/referrals')->assertJsonCount(0, 'data.friends');
        $this->actingAs($ana)->getJson('/api/account/referrals')
            ->assertJsonPath('data.friends_count', 1)
            ->assertJsonPath('data.friends.0.name', 'Bob')
            ->assertJsonPath('data.friends.0.reward_cents', 100)
            ->assertJsonMissing(['bob@example.com']);
    }

    public function test_unknown_code_does_not_stop_registration(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Bob', 'email' => 'bob@example.com', 'password' => 'long-enough', 'referral_code' => 'NOPE',
        ])->assertCreated();
        $this->assertNull(User::query()->first()->referred_by);
    }

    public function test_credit_lowers_the_payment_and_is_spent_once(): void
    {
        $ana = User::factory()->create();
        $bob = User::factory()->create();
        $bob->forceFill(['referred_by' => $ana->id])->save();
        $this->buy($bob, 20000);
        $this->assertSame(1000, $this->credit($ana));

        // An unpaid order holds the credit, and gives it back when the reservation runs out.
        $offer = Offer::factory()->withKeys(1)->create(['price_cents' => 1500]);
        $this->postJson('/api/orders', ['items' => [$offer->id => 1], 'total_cents' => 1500])
            ->assertJsonPath('data.credit_cents', 1000)
            ->assertJsonPath('data.due_cents', 500);
        $this->assertSame(0, $this->credit($ana));
        $this->travel(16)->minutes();
        $this->assertSame(1000, $this->credit($ana));

        // Fully covered by credit: no card is needed.
        $order = $this->buy($ana, 600, method: null);
        $this->assertSame(0, $order['due_cents']);
        $this->assertSame(400, $this->credit($ana));
    }

    public function test_a_card_is_required_when_something_is_due(): void
    {
        $offer = Offer::factory()->withKeys(1)->create(['price_cents' => 1500]);
        $number = $this->actingAs(User::factory()->create())
            ->postJson('/api/orders', ['items' => [$offer->id => 1], 'total_cents' => 1500])->json('data.number');

        $this->postJson("/api/orders/$number/payment")->assertJsonValidationErrors('method');
    }

    public function test_deleting_removes_personal_data_but_keeps_the_inviters_credit(): void
    {
        $ana = User::factory()->create();
        $bob = User::factory()->create(['name' => 'Bob', 'email' => 'bob@example.com']);
        $bob->forceFill(['referred_by' => $ana->id])->save();
        $this->buy($bob, 2000);
        $offer = Offer::factory()->withKeys(1)->create(['price_cents' => 1500]);
        $this->postJson('/api/orders', ['items' => [$offer->id => 1], 'total_cents' => 1500])->assertCreated();

        $this->deleteJson('/api/account', ['password' => 'wrong'])->assertJsonValidationErrors('password');
        $this->deleteJson('/api/account', ['password' => self::PASSWORD])->assertNoContent();

        $this->assertGuest('web');
        $this->assertDatabaseMissing('users', ['email' => 'bob@example.com']);
        $this->assertDatabaseMissing('users', ['name' => 'Bob']);
        $this->assertSame(1, $offer->availableKeys()->count()); // the unpaid order was released
        $this->postJson('/api/login', ['email' => 'bob@example.com', 'password' => self::PASSWORD])->assertUnprocessable();
        $this->assertSame(100, $this->credit($ana));
    }
}
