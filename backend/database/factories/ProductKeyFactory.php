<?php

namespace Database\Factories;

use App\Models\Offer;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductKeyFactory extends Factory
{
    public function definition(): array
    {
        return ['offer_id' => Offer::factory(), 'code' => fake()->unique()->uuid(), 'sold_at' => null];
    }
}
