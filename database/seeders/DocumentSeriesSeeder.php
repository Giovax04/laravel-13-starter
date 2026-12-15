<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\DocumentSeries;
use Illuminate\Database\Seeder;

class DocumentSeriesSeeder extends Seeder
{
    /**
     * Inicializa las series de folios predeterminadas en todas las empresas registradas.
     */
    public function run(): void
    {
        foreach (Company::query()->orderBy('id')->get() as $company) {
            DocumentSeries::ensureDefaultsForCompany($company);
        }
    }
}
