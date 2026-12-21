<?php

namespace App\Models;

use App\Enums\Platform;
use App\Enums\ProductType;
use App\Enums\Region;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'type' => ProductType::class,
            'platform' => Platform::class,
            'region' => Region::class,
            'released_on' => 'date',
            'lowest_price_cents' => 'integer',
            'offers_count' => 'integer',
        ];
    }

    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }

    /**
     * Adds lowest_price_cents and offers_count, counting only offers that have keys left.
     * Both are null for a sold-out product.
     */
    public function scopeWithStock(Builder $query): void
    {
        $stock = Offer::query()
            ->inStock()
            ->selectRaw('product_id, min(price_cents) as lowest_price_cents, count(*) as offers_count')
            ->groupBy('product_id');

        $query->leftJoinSub($stock, 'stock', 'stock.product_id', '=', 'products.id')
            ->select('products.*', 'stock.lowest_price_cents', 'stock.offers_count');
    }

    /** Whole percent below the retail price, or null when the price is not lower. */
    public function discountPercent(?int $priceCents): ?int
    {
        if ($priceCents === null || $priceCents >= $this->retail_price_cents) {
            return null;
        }

        $percent = (int) round((1 - $priceCents / $this->retail_price_cents) * 100);

        return $percent > 0 ? $percent : null;
    }
}
