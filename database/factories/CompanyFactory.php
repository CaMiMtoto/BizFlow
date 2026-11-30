<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'legal_name' => fake()->company(),
            'tin' => fake()->unique()->numerify('#########'),
            'registration_number' => fake()->unique()->bothify('REG-########'),
            'email' => fake()->companyEmail(),
            'phone' => fake()->numerify('+25078#######'),
            'address' => fake()->address(),
            'country_code' => 'RW',
            'base_currency' => 'RWF',
            'status' => 'active',
        ];
    }

    /**
     * Indicate that the company is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'inactive',
        ]);
    }
}
