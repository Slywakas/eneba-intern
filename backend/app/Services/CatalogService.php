<?php

namespace App\Services;

use App\Enums\Platform;
use App\Enums\ProductSort;
use App\Enums\ProductType;
use App\Enums\Region;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/** Filtering, sorting and filter counts of the store page. */
class CatalogService
{
    private const PER_PAGE = 20;

    private const FACETS = ['type', 'platform', 'region', 'genre'];

    public function __construct(private readonly SearchService $search) {}

    /** @param array<string, mixed> $filters validated by CatalogRequest */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = $this->filtered($filters);
        $this->sort($query, $this->sorting($filters), $filters['search'] ?? '');

        return $query->paginate(self::PER_PAGE);
    }

    /**
     * How many products each filter option would give. A facet ignores its own selection:
     * with "Steam" ticked, the other platforms still show what ticking them would add.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, list<array{value: string, label: string, count: int}>>
     */
    public function facets(array $filters): array
    {
        $facets = [];

        foreach (self::FACETS as $facet) {
            $counts = $this->filtered($filters, except: $facet)
                ->toBase()
                ->whereNotNull("products.$facet")
                ->groupBy("products.$facet")
                ->select("products.$facet as value")
                ->selectRaw('count(*) as total')
                ->pluck('total', 'value')
                ->all();

            // Keep a ticked option visible even at zero, otherwise it could not be unticked.
            $counts += array_fill_keys($filters[$facet] ?? [], 0);
            arsort($counts);

            $facets[$facet] = array_map(
                fn (string $value, int $count) => [
                    'value' => $value,
                    'label' => $this->label($facet, $value),
                    'count' => $count,
                ],
                array_map('strval', array_keys($counts)),
                array_values($counts),
            );
        }

        return $facets;
    }

    private function filtered(array $filters, ?string $except = null): Builder
    {
        $query = Product::query()->withStock();

        foreach (self::FACETS as $facet) {
            if ($facet !== $except && ! empty($filters[$facet])) {
                $query->whereIn("products.$facet", $filters[$facet]);
            }
        }

        if (isset($filters['price_min'])) {
            $query->where('stock.lowest_price_cents', '>=', (int) round($filters['price_min'] * 100));
        }
        if (isset($filters['price_max'])) {
            $query->where('stock.lowest_price_cents', '<=', (int) round($filters['price_max'] * 100));
        }

        if ($this->isSearching($filters)) {
            $query->whereIntegerInRaw('products.id', $this->search->productIds($filters['search']));
        }

        return $query;
    }

    private function isSearching(array $filters): bool
    {
        return trim($filters['search'] ?? '') !== '';
    }

    private function sorting(array $filters): ProductSort
    {
        $default = $this->isSearching($filters) ? ProductSort::Relevance : ProductSort::Popular;
        $chosen = ProductSort::tryFrom($filters['sort'] ?? '') ?? $default;

        // Relevance means nothing without a search, for example after clearing it.
        return $chosen === ProductSort::Relevance ? $default : $chosen;
    }

    private function sort(Builder $query, ProductSort $sort, string $search): void
    {
        // Sold-out products go last, whatever the order.
        $query->orderByRaw('stock.lowest_price_cents is null');

        match ($sort) {
            ProductSort::Relevance => $this->orderByRelevance($query, $search),
            ProductSort::Popular => $query->orderByDesc('products.popularity'),
            ProductSort::PriceAsc => $query->orderBy('stock.lowest_price_cents'),
            ProductSort::PriceDesc => $query->orderByDesc('stock.lowest_price_cents'),
            ProductSort::Discount => $query->orderByRaw('stock.lowest_price_cents * 1.0 / products.retail_price_cents'),
            ProductSort::Newest => $query->orderByDesc('products.released_on'),
        };

        // A unique last criterion keeps equal products from jumping between pages.
        $query->orderBy('products.id');
    }

    private function orderByRelevance(Builder $query, string $search): void
    {
        $ids = $this->search->productIds($search);
        if ($ids === []) {
            return;
        }

        // The ids are integers from our own database, so they are safe inside the expression.
        $cases = array_map(fn (int $id, int $rank) => "when $id then $rank", $ids, array_keys($ids));
        $query->orderByRaw('case products.id '.implode(' ', $cases).' end');
    }

    private function label(string $facet, string $value): string
    {
        return match ($facet) {
            'type' => ProductType::from($value)->label(),
            'platform' => Platform::from($value)->label(),
            'region' => Region::from($value)->label(),
            default => $value,
        };
    }
}
