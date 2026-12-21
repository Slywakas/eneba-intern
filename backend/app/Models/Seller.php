<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Seller extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['rating' => 'float'];
    }

    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }
}
