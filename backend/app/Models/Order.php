<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** Orders that are still waiting for payment and hold their keys. */
    public function scopeAwaitingPayment(Builder $query): void
    {
        $query->where('status', OrderStatus::Pending)->where('expires_at', '>', now());
    }

    /** What is left to pay after store credit. */
    public function dueCents(): int
    {
        return $this->total_cents - $this->credit_cents;
    }

    /** Time left to pay, rounded up so that zero means the reservation is really over. */
    public function secondsLeft(): int
    {
        return max(0, (int) ceil(now()->diffInSeconds($this->expires_at)));
    }

    public function currentStatus(): OrderStatus
    {
        return $this->status === OrderStatus::Pending && $this->expires_at->lessThanOrEqualTo(now())
            ? OrderStatus::Expired
            : $this->status;
    }
}
