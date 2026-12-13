<?php

namespace Database\Factories;

use App\Enums\ApprovalStatus;
use App\Models\ApprovalRequest;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApprovalRequest>
 */
class ApprovalRequestFactory extends Factory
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
            'employee_id' => null,
            'approvable_type' => null,
            'approvable_id' => null,
            'module_key' => 'hr',
            'folio' => sprintf('APR-%05d', fake()->unique()->numberBetween(1, 99999)),
            'title' => 'Solicitud de autorización: '.fake()->sentence(3),
            'summary' => fake()->sentence(10),
            'metadata' => null,
            'status' => ApprovalStatus::Pendiente,
            'requested_by' => User::factory(),
            'assigned_to' => null,
            'decided_by' => null,
            'decided_at' => null,
            'decision_notes' => null,
        ];
    }
}
