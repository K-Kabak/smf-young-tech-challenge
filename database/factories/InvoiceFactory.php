<?php

namespace Database\Factories;

use App\Models\Contractor;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;

class InvoiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'contractor_id' => Contractor::factory(),
            'number' => 'FV/'.fake()->numberBetween(1, 999).'/2026',
            'issued_at' => fake()->date(),
            'status' => Invoice::STATUS_PROCESSED,
            'ocr_text' => null,
            'extracted_data' => [],
        ];
    }
}
