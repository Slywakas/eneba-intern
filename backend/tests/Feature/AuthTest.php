<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private const ACCOUNT = ['name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'long-enough'];

    public function test_register_sign_out_and_sign_in(): void
    {
        $this->getJson('/api/user')->assertOk()->assertJsonPath('data', null);

        $this->postJson('/api/register', [...self::ACCOUNT, 'email' => ' Ana@Example.com '])
            ->assertCreated()
            ->assertExactJson(['data' => ['name' => 'Ana', 'email' => 'ana@example.com']]);
        $this->assertAuthenticated();
        $this->assertNotSame('long-enough', User::query()->first()->password);

        $this->postJson('/api/logout')->assertNoContent();
        $this->assertGuest('web');

        $this->postJson('/api/login', ['email' => 'ANA@example.com', 'password' => 'long-enough'])->assertOk();
        $this->assertAuthenticated();
    }

    public function test_invalid_registration(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        $this->postJson('/api/register', [...self::ACCOUNT, 'password' => 'short'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_wrong_password_and_unknown_email_look_the_same(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        $wrong = $this->postJson('/api/login', ['email' => 'ana@example.com', 'password' => 'nope']);
        $unknown = $this->postJson('/api/login', ['email' => 'bob@example.com', 'password' => 'nope']);

        $wrong->assertUnprocessable();
        $this->assertSame($wrong->getContent(), $unknown->getContent());
        $this->assertGuest();
    }

    public function test_password_guessing_is_slowed_down(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/login', ['email' => 'ana@example.com', 'password' => "guess$i"])->assertUnprocessable();
        }

        $this->postJson('/api/login', ['email' => 'ana@example.com', 'password' => 'guess'])->assertTooManyRequests();
    }
}
