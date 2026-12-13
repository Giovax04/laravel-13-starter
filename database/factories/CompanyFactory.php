<?php

namespace Database\Factories;

use App\Enums\SystemModule;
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
        $companyName = fake()->company();

        return [
            'code' => fake()->unique()->bothify('EMP##??'),
            'legal_name' => $companyName.' S.A. de C.V.',
            'trade_name' => $companyName,
            'tax_id' => strtoupper(fake()->bothify('???######???')),
            'email' => fake()->companyEmail(),
            'phone' => fake()->numerify('999#######'),
            'address' => fake()->address(),
            'currency_code' => 'MXN',
            'timezone' => 'America/Mexico_City',
            'default_payment_method' => 'Transferencia',
            'default_treasury_account_code' => 'BANCO01',
            'is_active' => true,
            'enabled_modules' => SystemModule::defaultEnabledMap(),
        ];
    }
}
