<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class SellerFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->unique()->company(), 'rating' => 9.5, 'reviews_count' => 1000];
    }
}
