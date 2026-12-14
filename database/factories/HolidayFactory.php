<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Holiday;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Holiday>
 */
class HolidayFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'branch_id' => null,
            'holiday_date' => fake()->dateTimeBetween('now', '+6 months')->format('Y-m-d'),
            'name' => 'Día festivo '.fake()->word(),
            'is_mandatory' => true,
            'notes' => null,
        ];
    }
}
