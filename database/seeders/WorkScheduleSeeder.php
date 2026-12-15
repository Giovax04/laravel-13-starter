<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\WorkSchedule;
use Illuminate\Database\Seeder;

class WorkScheduleSeeder extends Seeder
{
    /**
     * Inicializa los esquemas de jornada estándar en empresas existentes que aún no tengan ninguno.
     */
    public function run(): void
    {
        foreach (Company::query()->orderBy('id')->get() as $company) {
            WorkSchedule::ensureDefaultsForCompany($company);
        }
    }
}
