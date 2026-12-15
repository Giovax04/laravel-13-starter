<?php

namespace Database\Factories;

use App\Enums\ApprovalStatus;
use App\Enums\LeaveType;
use App\Models\Company;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeaveRequest>
 */
class LeaveRequestFactory extends Factory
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
            'employee_id' => Employee::factory(),
            'vacation_balance_id' => null,
            'type' => LeaveType::PermisoConGoce,
            'start_date' => today()->addDays(3)->format('Y-m-d'),
            'end_date' => today()->addDays(4)->format('Y-m-d'),
            'days_count' => 2,
            'reason' => fake()->sentence(),
            'status' => ApprovalStatus::Pendiente,
            'requested_by' => User::factory(),
            'decided_by' => null,
            'decided_at' => null,
        ];
    }
}
