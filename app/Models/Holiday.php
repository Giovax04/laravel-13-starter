<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\HolidayFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'company_id',
    'branch_id',
    'holiday_date',
    'name',
    'is_mandatory',
    'notes',
    'created_by',
    'updated_by',
])]
class Holiday extends Model
{
    /** @use HasFactory<HolidayFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'holiday_date' => 'date',
            'is_mandatory' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Devuelve el catálogo oficial de días de descanso obligatorio en México (Art. 74 LFT) para un año dado.
     *
     * @return list<array{date: string, name: string}>
     */
    public static function officialMexicanHolidaysForYear(int $year): array
    {
        $firstMondayFeb = CarbonImmutable::create($year, 2, 1)->nthOfMonth(1, CarbonImmutable::MONDAY);
        $thirdMondayMar = CarbonImmutable::create($year, 3, 1)->nthOfMonth(3, CarbonImmutable::MONDAY);
        $thirdMondayNov = CarbonImmutable::create($year, 11, 1)->nthOfMonth(3, CarbonImmutable::MONDAY);

        $holidays = [
            [
                'date' => sprintf('%04d-01-01', $year),
                'name' => 'Año Nuevo',
            ],
            [
                'date' => $firstMondayFeb->format('Y-m-d'),
                'name' => 'Aniversario de la Constitución Mexicana',
            ],
            [
                'date' => $thirdMondayMar->format('Y-m-d'),
                'name' => 'Natalicio de Benito Juárez',
            ],
            [
                'date' => sprintf('%04d-05-01', $year),
                'name' => 'Día del Trabajo',
            ],
            [
                'date' => sprintf('%04d-09-16', $year),
                'name' => 'Aniversario de la Independencia de México',
            ],
        ];

        // Transmisión del Poder Ejecutivo Federal cada 6 años (1 de octubre a partir de 2024).
        if ($year >= 2024 && ($year - 2024) % 6 === 0) {
            $holidays[] = [
                'date' => sprintf('%04d-10-01', $year),
                'name' => 'Transmisión del Poder Ejecutivo Federal',
            ];
        }

        $holidays[] = [
            'date' => $thirdMondayNov->format('Y-m-d'),
            'name' => 'Aniversario de la Revolución Mexicana',
        ];

        $holidays[] = [
            'date' => sprintf('%04d-12-25', $year),
            'name' => 'Navidad',
        ];

        return $holidays;
    }
}
