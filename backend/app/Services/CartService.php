<?php

namespace App\Services;

use App\Models\Offer;
use Illuminate\Database\Eloquent\Builder;

/**
 * Prices a cart. The browser stores only offer ids and quantities; prices and stock always
 * come from here, both for the cart panel and for placing the order.
 */
class CartService
{
    /**
     * Offers that no longer exist are left out of the lines.
     *
     * @param  array<int, int>  $quantities  offer id => quantity
     * @param  int|null  $userId  whose unpaid reservation should count as available
     * @return array{lines: list<array{offer: Offer, quantity: int}>, total_cents: int, available: bool}
     */
    public function quote(array $quantities, ?int $userId = null): array
    {
        $offers = Offer::query()
            ->with(['seller', 'product' => fn ($query) => $query->withStock()])
            ->withCount(['keys as available_keys_count' => fn (Builder $query) => $query->availableTo($userId)])
            ->findMany(array_keys($quantities))
            ->keyBy('id');

        $lines = [];
        $total = 0;
        $available = true;

        // Follows the order in which the buyer added the items.
        foreach ($quantities as $offerId => $quantity) {
            if ($offer = $offers->get($offerId)) {
                $lines[] = ['offer' => $offer, 'quantity' => $quantity];
                $total += $offer->price_cents * $quantity;
                $available = $available && $offer->available_keys_count >= $quantity;
            }
        }

        return ['lines' => $lines, 'total_cents' => $total, 'available' => $available];
    }
}
