<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductKey extends Model
{
    use HasFactory;

    protected $guarded = [];

    // The code is what the buyer pays for, so it must never leak through serialization.
    protected $hidden = ['code'];

    protected function casts(): array
    {
        return ['sold_at' => 'datetime', 'reserved_until' => 'datetime'];
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }

    /** Neither sold nor held for somebody's payment. A reservation simply runs out by itself. */
    public function scopeAvailable(Builder $query): void
    {
        $query->whereNull('sold_at')->where(
            fn (Builder $query) => $query->whereNull('reserved_until')->orWhere('reserved_until', '<=', now()),
        );
    }

    /** Available, or already held by this user's own unpaid order. */
    public function scopeAvailableTo(Builder $query, ?int $userId): void
    {
        $query->where(fn (Builder $query) => $query
            ->available()
            ->when($userId, fn (Builder $query) => $query->orWhere(fn (Builder $query) => $query
                ->whereNull('sold_at')
                ->whereHas('orderItem.order', fn (Builder $query) => $query->where('user_id', $userId)->awaitingPayment()))));
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }
}
