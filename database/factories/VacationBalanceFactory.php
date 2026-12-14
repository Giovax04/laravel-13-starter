<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Employee;
use App\Models\VacationBalance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VacationBalance>
 */
class VacationBalanceFactory extends Factory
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
            'employee_id' => Employee::factory(),
            'service_year' => 1,
            'period_start' => today()->subMonths(2)->format('Y-m-d'),
            'period_end' => today()->addMonths(10)->format('Y-m-d'),
            'entitled_days' => 12,
            'adjustment_days' => 0,
            'taken_days' => 0,
            'pending_days' => 0,
            'notes' => null,
        ];
    }
}
