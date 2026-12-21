<?php

namespace App\Http\Controllers;

use App\Http\Requests\CartRequest;
use App\Http\Resources\ProductCardResource;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;

class CartController extends Controller
{
    public function show(CartRequest $request, CartService $cart): JsonResponse
    {
        $quote = $cart->quote($request->quantities(), $request->user()?->id);

        return response()->json([
            'lines' => array_map(fn (array $line) => [
                'offer_id' => $line['offer']->id,
                'quantity' => $line['quantity'],
                'price_cents' => $line['offer']->price_cents,
                'stock' => $line['offer']->available_keys_count,
                'seller' => $line['offer']->seller->name,
                'product' => (new ProductCardResource($line['offer']->product))->resolve(),
            ], $quote['lines']),
            'total_cents' => $quote['total_cents'],
            'available' => $quote['available'],
        ]);
    }
}
