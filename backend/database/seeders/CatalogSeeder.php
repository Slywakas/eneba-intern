<?php

namespace Database\Seeders;

use App\Enums\Platform;
use App\Enums\ProductType;
use App\Enums\Region;
use App\Models\Offer;
use App\Models\Product;
use App\Models\ProductKey;
use App\Models\Seller;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Random\Engine\Mt19937;
use Random\Randomizer;

/** Builds the demo catalogue. The fixed random seed gives everyone the same data. */
class CatalogSeeder extends Seeder
{
    private const SELLERS = [
        ['QuestVault', 9.91, 48210],
        ['PixelHarbor', 9.84, 31877],
        ['Loot Lantern', 9.72, 22054],
        ['KeyForge Market', 9.58, 15430],
        ['SavePoint', 9.36, 9812],
        ['NorthByte', 9.05, 4376],
        ['Bargain Goblin', 8.41, 2690],
        ['FreshSpawn', 7.88, 143],
    ];

    /** Sold out on purpose, to show that state in the store. */
    private const SOLD_OUT = ['halo-infinite-xbox-united-states', 'alan-wake-2-epic-global'];

    private Randomizer $random;

    public function run(): void
    {
        $this->random = new Randomizer(new Mt19937(2027));

        $sellerIds = array_map(fn (array $seller) => Seller::create([
            'name' => $seller[0],
            'rating' => $seller[1],
            'reviews_count' => $seller[2],
        ])->id, self::SELLERS);

        foreach (require __DIR__.'/data/titles.php' as $row) {
            [$title, $type, $genre, $retail, $popularity, $releasedOn, $from, $to, $editions, $description] = $row;

            foreach ($editions as $position => $edition) {
                [$platform, $region] = explode(':', $edition);

                $product = Product::create([
                    'slug' => Str::slug("$title $platform $region"),
                    'name' => $this->name($title, ProductType::from($type), Platform::from($platform), Region::from($region)),
                    'title' => $title,
                    'type' => $type,
                    'platform' => $platform,
                    'region' => $region,
                    'genre' => $genre,
                    'description' => $description,
                    'retail_price_cents' => $retail,
                    // The first edition of a title is the best-selling one.
                    'popularity' => $popularity * 100 - $position * 900 + $this->random->getInt(0, 99),
                    'released_on' => $releasedOn,
                    'cover_from' => $from,
                    'cover_to' => $to,
                ]);

                if (! in_array($product->slug, self::SOLD_OUT, true)) {
                    $this->addOffers($product, $sellerIds);
                }
            }
        }
    }

    private function name(string $title, ProductType $type, Platform $platform, Region $region): string
    {
        $kind = match ($type) {
            ProductType::GiftCard => 'Gift Card',
            ProductType::Dlc => "(DLC) {$platform->label()} Key",
            default => "{$platform->label()} Key",
        };

        return "$title $kind ".Str::upper($region->label());
    }

    private function addOffers(Product $product, array $sellerIds): void
    {
        // Gift cards sell near face value; everything else is discounted.
        [$low, $high] = match ($product->type) {
            ProductType::GiftCard => [96, 104],
            ProductType::Software => [6, 14],
            ProductType::Subscription => [60, 90],
            default => [18, 85],
        };
        $basePercent = $this->random->getInt($low, $high);

        $count = $this->random->getInt(2, count($sellerIds));
        foreach ($this->random->pickArrayKeys($sellerIds, $count) as $index) {
            $markup = $this->random->getInt(0, $product->type === ProductType::GiftCard ? 5 : 22);
            $offer = Offer::create([
                'product_id' => $product->id,
                'seller_id' => $sellerIds[$index],
                'price_cents' => (int) round($product->retail_price_cents * $basePercent * (100 + $markup) / 10000),
            ]);

            $now = now();
            $keys = [];
            for ($i = $this->random->getInt(1, 9); $i > 0; $i--) {
                $keys[] = ['offer_id' => $offer->id, 'code' => $this->code(), 'created_at' => $now, 'updated_at' => $now];
            }
            ProductKey::insert($keys);
        }
    }

    /** The DEMO prefix makes it obvious that these keys activate nothing. */
    private function code(): string
    {
        $part = fn () => $this->random->getBytesFromString('ABCDEFGHJKLMNPQRSTUVWXYZ23456789', 5);

        return "DEMO-{$part()}-{$part()}-{$part()}";
    }
}
