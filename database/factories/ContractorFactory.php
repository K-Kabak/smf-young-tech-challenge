<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ContractorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'nip' => (string) fake()->numberBetween(1000000000, 9999999999),
            'address' => fake()->address(),
        ];
    }
}
