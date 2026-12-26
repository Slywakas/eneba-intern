<?php

namespace App\Http\Resources;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\SimulatedPayment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Without the items' keys loaded this is a list entry; with them, the full order page.
 *
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $status = $this->currentStatus();

        return [
            'number' => $this->number,
            'status' => $status->value,
            'total_cents' => $this->total_cents,
            'credit_cents' => $this->credit_cents,
            'due_cents' => $this->dueCents(),
            'created_at' => $this->created_at->toIso8601String(),
            'seconds_left' => $this->when($status === OrderStatus::Pending, fn () => $this->secondsLeft()),
            'payment_methods' => $this->when(
                $status === OrderStatus::Pending && $this->dueCents() > 0,
                fn () => app(SimulatedPayment::class)->methods(),
            ),
            'items' => $this->items->map(fn (OrderItem $item) => [
                'offer_id' => $item->offer_id,
                'product_name' => $item->product_name,
                'product_slug' => $item->offer?->product->slug,
                'platform' => $item->offer?->product->platform->label(),
                'seller_name' => $item->seller_name,
                'price_cents' => $item->price_cents,
                'quantity' => $item->quantity,
                // The one place where key codes leave the server: only for a paid order.
                ...($item->relationLoaded('keys')
                    ? ['keys' => $status === OrderStatus::Paid ? $item->keys->pluck('code')->all() : []]
                    : []),
            ])->all(),
        ];
    }
}
