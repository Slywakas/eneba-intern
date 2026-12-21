<?php

namespace Tests\Feature;

use App\Models\Offer;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The expansion is more popular on purpose: relevance must still win.
        $this->product('Elden Ring', ['popularity' => 10]);
        $this->product('Elden Ring: Shadow of the Erdtree', ['popularity' => 90]);
        $this->product('Grand Theft Auto V');
        $this->product("Marvel's Spider-Man Remastered");
        $this->product('The Witcher 3: Wild Hunt');
        $this->product('Rust');
        $this->product('God of War');
        $this->product('Bust Heroes');
        $this->product('Mario Kart 8 Deluxe', ['platform' => 'nintendo']);
    }

    private function product(string $title, array $attributes = []): void
    {
        $product = Product::factory()->create(['title' => $title, 'name' => "$title Key", ...$attributes]);
        Offer::factory()->for($product)->withKeys()->create();
    }

    private function search(string $query): array
    {
        return $this->getJson('/api/products?'.http_build_query(['search' => $query]))
            ->assertOk()
            ->json('data.*.cover.title');
    }

    public static function forgivingQueries(): array
    {
        return [
            'swapped letters, unfinished word' => ['eldne rin', 'Elden Ring'],
            'swapped letters in a short word' => ['god of wra', 'God of War'],
            'missing letter' => ['witchr', 'The Witcher 3: Wild Hunt'],
            'two typos in a long word' => ['remasetrde', "Marvel's Spider-Man Remastered"],
            'any order and case' => ['RING elden', 'Elden Ring'],
            'joined words' => ['spiderman', "Marvel's Spider-Man Remastered"],
            'initials' => ['gta', 'Grand Theft Auto V'],
            'arabic instead of roman numeral' => ['gta 5', 'Grand Theft Auto V'],
            'inside a word' => ['itcher', 'The Witcher 3: Wild Hunt'],
            'platform nickname' => ['mario switch', 'Mario Kart 8 Deluxe'],
        ];
    }

    #[DataProvider('forgivingQueries')]
    public function test_finds_the_product_first(string $query, string $expected): void
    {
        $this->assertSame($expected, $this->search($query)[0] ?? null);
    }

    public function test_correct_spelling_does_not_return_look_alikes(): void
    {
        $this->assertSame(['Rust'], $this->search('rust'));
    }

    public function test_every_word_must_match(): void
    {
        $this->assertSame([], $this->search('elden witcher'));
        $this->assertSame([], $this->search('qwertyuiop'));
        $this->assertSame([], $this->search('%'));
    }

    public function test_chosen_sorting_overrides_relevance(): void
    {
        $this->getJson('/api/products?search=elden&sort=popular')
            ->assertJsonPath('data.0.cover.title', 'Elden Ring: Shadow of the Erdtree');
    }

    public function test_suggestions(): void
    {
        $this->getJson('/api/search/suggestions?search=eldne')
            ->assertOk()
            ->assertJsonPath('phrases', ['Elden Ring', 'Elden Ring: Shadow of the Erdtree'])
            ->assertJsonCount(2, 'products');

        $this->getJson('/api/search/suggestions')
            ->assertOk()
            ->assertJsonPath('phrases.0', 'Elden Ring: Shadow of the Erdtree')
            ->assertJsonCount(0, 'products');
    }
}
