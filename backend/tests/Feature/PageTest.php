<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Models\Offer;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** What robots and link previews get: HTML with content, metadata and honest status codes. */
class PageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'https://shop.test']);
    }

    private function product(array $values = [], array $prices = [4181, 4500]): Product
    {
        $product = Product::factory()->create($values);
        foreach ($prices as $price) {
            Offer::factory()->withKeys(1)->for($product)->create(['price_cents' => $price]);
        }

        return $product;
    }

    /** @return list<array<string, mixed>> */
    private function structuredData(TestResponse $page): array
    {
        preg_match_all('~<script type="application/ld\+json"[^>]*>(.*?)</script>~s', $page->getContent(), $found);

        return array_map(fn (string $json) => json_decode($json, true, flags: JSON_THROW_ON_ERROR), $found[1]);
    }

    public function test_product_page_describes_the_product_without_javascript(): void
    {
        $this->product(['slug' => 'elden-ring', 'name' => 'Elden Ring Key']);

        $page = $this->get('/product/elden-ring')->assertOk()
            ->assertSee('<title>Elden Ring Key | Raktas</title>', false)
            ->assertSee('<link rel="canonical" href="https://shop.test/product/elden-ring" data-page />', false)
            ->assertSee('Elden Ring Key: 2 offers from €41.81.')
            ->assertSee('<h1>Elden Ring Key</h1>', false)
            ->assertDontSee('noindex');

        // The app must find its script and exactly the answer it would otherwise request.
        $page->assertSee('<script type="module"', false);
        preg_match('~id="preload">(.*?)</script>~s', $page->getContent(), $preload);
        $this->assertSame(
            $this->getJson('/api/products/elden-ring')->json(),
            json_decode($preload[1], true)['/products/elden-ring'],
        );

        [$breadcrumbs, $product] = $this->structuredData($page);
        $this->assertSame('BreadcrumbList', $breadcrumbs['@type']);
        $this->assertSame(['41.81', '45.00', 2, 'EUR'], [
            $product['offers']['lowPrice'], $product['offers']['highPrice'],
            $product['offers']['offerCount'], $product['offers']['priceCurrency'],
        ]);
        $this->assertArrayNotHasKey('aggregateRating', $product);
    }

    public function test_sold_out_product_has_no_price_for_search_engines(): void
    {
        $this->product(['slug' => 'gone'], []);

        $page = $this->get('/product/gone')->assertOk()->assertSee('Currently sold out.');
        $this->assertSame(['BreadcrumbList'], array_column($this->structuredData($page), '@type'));
    }

    public function test_text_from_the_database_cannot_break_out_of_the_page(): void
    {
        $this->product(['slug' => 'evil', 'description' => '</script><script>alert(1)</script>"><b>']);

        $page = $this->get('/product/evil')->assertOk()->assertDontSee('<script>alert(1)', false);
        $this->assertSame('</script><script>alert(1)</script>"><b>', $this->structuredData($page)[1]['description']);
    }

    public function test_unknown_addresses_answer_404(): void
    {
        foreach (['/product/nope', '/nope', '/account/nope', '/product/nope.md', '/store?page=99'] as $path) {
            $this->get($path)->assertNotFound();
        }
        $this->get('/nope')->assertSee('noindex')->assertSee('<div id="root"></div>', false);
        $this->getJson('/api/nope')->assertNotFound()->assertHeader('Content-Type', 'application/json');
    }

    public function test_store_pages_link_to_every_product(): void
    {
        Product::factory()->count(25)->create(['type' => ProductType::Game]);

        $first = $this->get('/store?type=game')->assertOk()
            ->assertSee('href="https://shop.test/store?type=game"', false)
            ->assertSee('/store?type=game&amp;page=2', false);
        $second = $this->get('/store?type=game&page=2')->assertOk()
            ->assertSee('href="https://shop.test/store?type=game&amp;page=2"', false);

        $links = substr_count($first->getContent(), '<a href="/product/') + substr_count($second->getContent(), '<a href="/product/');
        $this->assertSame(25, $links);
    }

    #[DataProvider('pagesForOneVisitor')]
    public function test_filters_and_personal_pages_stay_out_of_search_results(string $path): void
    {
        $this->product();
        $this->get($path)->assertOk()->assertSee('<meta name="robots" content="noindex"', false)->assertDontSee('canonical');
    }

    public static function pagesForOneVisitor(): array
    {
        return array_map(fn (string $path) => [$path], [
            '/store?search=elden', '/store?type=game&sort=discount', '/store?type=game,dlc', '/store?type=nope', '/store?page=1',
            '/cart', '/login', '/register?ref=ABC', '/account', '/account/orders', '/account/security', '/account/referrals',
            '/orders', '/orders/01ABC',
        ]);
    }

    public function test_robots_txt_allows_pages_and_the_api(): void
    {
        $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=utf-8')
            ->assertSee('Sitemap: https://shop.test/sitemap.xml')
            ->assertSee('Disallow: /*?*search=')
            ->assertDontSee("Disallow: /\n", false);
    }

    public function test_sitemap_lists_only_pages_that_can_be_indexed(): void
    {
        $product = $this->product(['slug' => 'elden-ring', 'updated_at' => '2026-01-01 00:00:00']);
        $product->offers()->first()->forceFill(['updated_at' => '2026-02-03 04:05:06'])->saveQuietly();
        $product->offers()->whereKeyNot($product->offers()->first()->id)->update(['updated_at' => '2026-01-15 00:00:00']);
        foreach (ProductType::cases() as $type) {
            $this->product(['type' => $type]);
        }

        $xml = simplexml_load_string($this->get('/sitemap.xml')->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=utf-8')->getContent());
        $pages = [];
        foreach ($xml->url as $url) {
            $pages[(string) $url->loc] = (string) $url->lastmod;
        }

        $this->assertCount(3 + count(ProductType::cases()) + Product::query()->count(), $pages);
        $this->assertSame('2026-02-03T04:05:06+00:00', $pages['https://shop.test/product/elden-ring']);
        foreach (array_keys($pages) as $address) {
            $this->get(substr($address, strlen('https://shop.test')))->assertOk()
                ->assertSee('<link rel="canonical" href="'.e($address).'"', false);
        }
    }

    public function test_llms_txt_leads_to_markdown_pages(): void
    {
        $this->product(['slug' => 'elden-ring', 'name' => 'Elden Ring Key']);

        $llms = $this->get('/llms.txt')->assertOk()->assertHeader('Content-Type', 'text/markdown; charset=utf-8')->getContent();
        $this->assertStringStartsWith("# Raktas\n\n> ", $llms);
        preg_match_all('~\]\(https://shop\.test(/[^)]+)\)~', $llms, $links);
        $this->assertCount(3, $links[1]);
        foreach ($links[1] as $path) {
            $this->get($path)->assertOk()->assertHeader('Content-Type', 'text/markdown; charset=utf-8');
        }

        $this->get('/product/elden-ring.md')->assertSee('€41.81')->assertSee('payments are simulated');
        $this->get('/llm.txt')->assertRedirect('/llms.txt');
    }

    public function test_guide_states_the_rules_the_code_applies(): void
    {
        $this->get('/how-it-works')->assertOk()->assertSee('<h1>How Raktas works</h1>', false)
            ->assertSee('15 minutes from the moment');
        $this->get('/how-it-works.md')->assertOk()->assertDontSee('{');
    }

    public function test_robots_do_not_start_sessions(): void
    {
        $this->assertSame([], $this->get('/')->assertOk()->headers->getCookies());
    }
}
