<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ProcessFactory extends Factory
{
    public function definition(): array
    {
        $qty = fake()->randomFloat(2, 500, 25000);

        return [
            'code' => 'HC'.fake()->unique()->numberBetween(1, 9999).'/'.Str::random(2),
            'batch_id' => Batch::factory(),
            'product_id' => Product::factory(),
            'started_on' => fake()->dateTimeBetween('-1 year', '-6 months'),
            'ended_on' => fake()->dateTimeBetween('-6 months', 'now'),
            'quantity' => $qty,
            'current_quantity' => $qty,
        ];
    }
}
