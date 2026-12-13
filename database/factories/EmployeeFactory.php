<?php

namespace Database\Factories;

use App\Enums\EmployeeStatus;
use App\Enums\EmployeeType;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $company = Company::factory();

        return [
            'company_id' => $company,
            'branch_id' => Branch::factory()->for($company),
            'department_id' => null,
            'user_id' => null,
            'manager_id' => null,
            'code' => strtoupper(fake()->unique()->bothify('PER###??')),
            'type' => EmployeeType::Empleado,
            'status' => EmployeeStatus::Activo,
            'first_name' => mb_strtoupper(fake()->firstName(), 'UTF-8'),
            'paternal_surname' => mb_strtoupper(fake()->lastName(), 'UTF-8'),
            'maternal_surname' => mb_strtoupper(fake()->lastName(), 'UTF-8'),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('999#######'),
            'position' => mb_strtoupper(fake()->jobTitle(), 'UTF-8'),
            'hire_date' => now()->subYear()->toDateString(),
            'seniority_date' => now()->subYear()->toDateString(),
            'daily_salary' => '450.00',
            'sdi' => '472.1500',
        ];
    }

    public function aspirante(): static
    {
        return $this->state(fn (): array => [
            'type' => EmployeeType::Aspirante,
            'hire_date' => null,
            'seniority_date' => null,
            'daily_salary' => null,
            'sdi' => null,
        ]);
    }
}
