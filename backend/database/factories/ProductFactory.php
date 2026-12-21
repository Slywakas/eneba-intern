<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'slug' => fake()->unique()->slug(),
            'name' => fake()->words(3, true),
            'title' => fake()->unique()->sentence(3),
            'type' => 'game',
            'platform' => 'steam',
            'region' => 'global',
            'genre' => 'Action',
            'description' => fake()->sentence(),
            'retail_price_cents' => 5000,
            'popularity' => 0,
            'released_on' => '2020-01-01',
            'cover_from' => '#000000',
            'cover_to' => '#ffffff',
        ];
    }
}
