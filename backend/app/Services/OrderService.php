<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\CheckoutException;
use App\Models\Order;
use App\Models\ProductKey;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Turns a cart into an order and a payment into delivered keys.
 *
 * Placing an order reserves concrete keys for a limited time. Paying turns the reservation
 * into a sale. Both happen one at a time (see exclusively()), so two buyers can never be
 * given the same key.
 */
class OrderService
{
    public const RESERVATION_MINUTES = 15;

    public function __construct(
        private readonly CartService $cart,
        private readonly SimulatedPayment $payment,
    ) {}

    /**
     * @param  array<int, int>  $quantities  offer id => quantity
     * @param  int  $expectedTotalCents  the total the buyer saw and agreed to
     */
    public function place(User $user, array $quantities, int $expectedTotalCents): Order
    {
        return $this->exclusively(function () use ($user, $quantities, $expectedTotalCents) {
            // One unpaid order per buyer, otherwise anyone could hold the whole stock.
            $this->cancelUnpaid($user);

            $cart = $this->cart->quote($quantities);
            if (count($cart['lines']) !== count($quantities) || ! $cart['available']) {
                throw CheckoutException::conflict('Some items are no longer available in this quantity. Please review your cart.');
            }
            if ($cart['total_cents'] !== $expectedTotalCents) {
                throw CheckoutException::conflict('A price has changed. Please review your cart and try again.');
            }

            $order = $user->orders()->create([
                'number' => (string) Str::ulid(),
                'status' => OrderStatus::Pending,
                'total_cents' => $cart['total_cents'],
                'expires_at' => now()->addMinutes(self::RESERVATION_MINUTES)->startOfSecond(),
            ]);

            foreach ($cart['lines'] as $line) {
                $this->addItem($order, $line);
            }

            return $order;
        });
    }

    /** Paying an already paid order changes nothing, so a repeated click is harmless. */
    public function pay(Order $order, string $method): Order
    {
        return $this->exclusively(function () use ($order, $method) {
            $order->refresh(); // it may have changed before this transaction got the lock

            if ($order->status === OrderStatus::Paid) {
                return $order;
            }
            if ($order->currentStatus() !== OrderStatus::Pending) {
                throw CheckoutException::conflict('This order is no longer reserved. Please order again.');
            }

            // A real provider would be called outside the transaction, which locks the
            // database, and would confirm the payment with a webhook.
            $reference = $this->payment->charge($method, $order->total_cents);

            $order->update([
                'status' => OrderStatus::Paid,
                'paid_at' => now(),
                'payment_reference' => $reference,
            ]);
            $this->keysOf($order)->update(['sold_at' => now(), 'reserved_until' => null]);

            return $order;
        });
    }

    /**
     * Runs a transaction that holds the database's write lock from the very start.
     *
     * SQLite normally takes the lock at the first write. Checkout reads the stock before it
     * writes, so without this two buyers could read the same stock and one would get an error.
     */
    private function exclusively(Closure $work): Order
    {
        return DB::transaction(function () use ($work) {
            DB::update('update orders set id = id where 0'); // changes nothing, only takes the lock

            return $work();
        });
    }

    private function addItem(Order $order, array $line): void
    {
        $offer = $line['offer'];
        $item = $order->items()->create([
            'offer_id' => $offer->id,
            'product_name' => $offer->product->name,
            'seller_name' => $offer->seller->name,
            'price_cents' => $offer->price_cents,
            'quantity' => $line['quantity'],
        ]);

        $keyIds = $offer->availableKeys()->orderBy('id')->limit($line['quantity'])->pluck('id');
        ProductKey::query()->whereKey($keyIds)->update([
            'order_item_id' => $item->id,
            'reserved_until' => $order->expires_at,
        ]);
    }

    private function cancelUnpaid(User $user): void
    {
        foreach ($user->orders()->awaitingPayment()->get() as $order) {
            $this->keysOf($order)->update(['order_item_id' => null, 'reserved_until' => null]);
            $order->update(['status' => OrderStatus::Cancelled]);
        }
    }

    private function keysOf(Order $order): Builder
    {
        return ProductKey::query()->whereIn('order_item_id', $order->items()->select('id'));
    }
}
