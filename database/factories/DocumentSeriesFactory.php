<?php

namespace Database\Factories;

use App\Enums\DocumentType;
use App\Models\Company;
use App\Models\DocumentSeries;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DocumentSeries>
 */
class DocumentSeriesFactory extends Factory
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
            'document_type' => DocumentType::Approvals,
            'prefix' => 'APR',
            'separator' => '-',
            'year_format' => 'none',
            'padding' => 5,
            'current_number' => 0,
            'is_active' => true,
        ];
    }
}
