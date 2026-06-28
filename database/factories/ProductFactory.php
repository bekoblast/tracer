<?php

namespace Database\Factories;

use App\Enums\ProductGrade;
use App\Enums\ProductSpecies;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'code' => strtoupper(Str::random(4)).fake()->unique()->numberBetween(100, 999),
            'species' => fake()->randomElement(ProductSpecies::cases()),
            'grade' => fake()->randomElement(ProductGrade::cases()),
        ];
    }
}
