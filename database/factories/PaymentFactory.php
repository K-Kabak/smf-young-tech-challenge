<?php

namespace Database\Factories;

use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;

class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory(),
            'amount' => fake()->randomFloat(2, 10, 1000),
            'currency' => 'PLN',
            'method' => 'bank_transfer',
            'paid_at' => fake()->date(),
        ];
    }
}
