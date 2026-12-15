<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\WorkSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkSchedule>
 */
class WorkScheduleFactory extends Factory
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
            'code' => strtoupper(fake()->unique()->bothify('JOR##??')),
            'name' => 'Jornada '.fake()->word(),
            'rest_days' => [0],
            'entry_time' => '09:00',
            'exit_time' => '18:00',
            'is_default' => false,
            'is_active' => true,
        ];
    }
}
