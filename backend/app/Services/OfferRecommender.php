<?php

namespace App\Services;

use App\Models\Offer;
use Illuminate\Support\Collection;

/** Chooses the offer shown in the buy box at the top of the product page. */
class OfferRecommender
{
    /**
     * @param  Collection<int, Offer>  $offers  in stock, with the seller loaded
     */
    public function pick(Collection $offers): ?Offer
    {
        return $offers->sortBy('price_cents')->first();
    }
}
