<?php

namespace App\Services;

use App\Models\Offer;
use Illuminate\Support\Collection;

/** Chooses the offer shown in the buy box at the top of the product page. */
class OfferRecommender
{
    private const TRUSTED_RATING = 9.0;

    /**
     * The cheapest offer from a well-rated seller. When there is no such seller, the
     * cheapest offer of all, so that an available product can always be bought.
     *
     * @param  Collection<int, Offer>  $offers  in stock, with the seller loaded
     */
    public function pick(Collection $offers): ?Offer
    {
        $trusted = $offers->filter(fn (Offer $offer) => $offer->seller->rating >= self::TRUSTED_RATING);

        return ($trusted->isNotEmpty() ? $trusted : $offers)->sortBy('price_cents')->first();
    }
}
