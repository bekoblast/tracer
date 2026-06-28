<?php

namespace Database\Factories;

use App\Enums\BatchStatus;
use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class BatchFactory extends Factory
{
    public function definition(): array
    {
        $qty = fake()->randomFloat(2, 1000, 50000);

        return [
            'code' => 'HR'.fake()->unique()->numberBetween(1, 9999).'/'.Str::random(2),
            'product_id' => Product::factory(),
            'vendor_id' => Vendor::factory(),
            'harvest_date' => fake()->dateTimeBetween('-2 years', '-1 year'),
            'received_date' => fake()->dateTimeBetween('-1 year', 'now'),
            'truck_no' => (string) fake()->numberBetween(100, 99999),
            'quantity' => $qty,
            'current_quantity' => $qty,
            'status' => BatchStatus::Raw,
        ];
    }
}
