<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

class ExportFactory extends Factory
{
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'ordered_on' => fake()->dateTimeBetween('-1 year', 'now'),
            'shipped_on' => fake()->dateTimeBetween('-1 year', 'now'),
            'po_number' => 'PO-'.fake()->unique()->numberBetween(1000, 9999),
            'coa_number' => 'COA-'.fake()->numberBetween(1000, 9999),
            'bol_number' => 'BOL-'.fake()->numberBetween(1000, 9999),
        ];
    }
}
