<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class VendorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'origin' => fake()->randomElement(['El Obeid', 'Nuhood', 'Omdurman', 'Al Rahad', 'Abu Gibaiha']),
        ];
    }
}
