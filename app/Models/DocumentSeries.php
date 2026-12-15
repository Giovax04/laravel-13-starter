<?php

namespace App\Models;

use App\Enums\DocumentType;
use Database\Factories\DocumentSeriesFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

#[Fillable([
    'company_id',
    'branch_id',
    'document_type',
    'prefix',
    'separator',
    'year_format',
    'padding',
    'current_number',
    'is_active',
    'created_by',
    'updated_by',
])]
class DocumentSeries extends Model
{
    /** @use HasFactory<DocumentSeriesFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'document_type' => DocumentType::class,
            'padding' => 'integer',
            'current_number' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function separators(): array
    {
        return [
            '-' => 'Guion (-)',
            '/' => 'Diagonal (/)',
            '_' => 'Guion bajo (_)',
            '' => 'Sin separador',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function yearFormats(): array
    {
        return [
            'none' => 'Sin año',
            '4' => 'Año 4 dígitos ('.today()->format('Y').')',
            '2' => 'Año 2 dígitos ('.today()->format('y').')',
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
     * Formatea un número consecutivo con la configuración de esta serie.
     */
    public function formatNumber(int $number, ?int $year = null): string
    {
        $segments = [];
        $cleanPrefix = $this->prefix !== null ? trim($this->prefix) : '';

        if ($cleanPrefix !== '') {
            $segments[] = $cleanPrefix;
        }

        $targetYear = (string) ($year ?? today()->year);

        if ($this->year_format === '4') {
            $segments[] = $targetYear;
        } elseif ($this->year_format === '2') {
            $segments[] = substr($targetYear, -2);
        }

        $digits = max(3, min(8, (int) $this->padding));
        $segments[] = str_pad((string) max(1, $number), $digits, '0', STR_PAD_LEFT);

        return implode((string) $this->separator, $segments);
    }

    /**
     * Devuelve el ejemplo del próximo folio que emitirá esta serie.
     */
    public function previewNext(): string
    {
        return $this->formatNumber(((int) $this->current_number) + 1);
    }

    /**
     * Inicializa de forma idempotente las series generales de la empresa si aún no existen.
     */
    public static function ensureDefaultsForCompany(Company $company, ?int $actorId = null): void
    {
        foreach (DocumentType::cases() as $type) {
            $exists = static::query()
                ->where('company_id', $company->id)
                ->whereNull('branch_id')
                ->where('document_type', $type->value)
                ->exists();

            if ($exists) {
                continue;
            }

            $initialCurrent = 0;
            if ($type === DocumentType::Approvals) {
                $lastFolio = ApprovalRequest::query()
                    ->where('company_id', $company->id)
                    ->orderByDesc('id')
                    ->value('folio');

                if (is_string($lastFolio) && preg_match('/^APR-(\d+)$/', $lastFolio, $matches) === 1) {
                    $initialCurrent = (int) $matches[1];
                }
            }

            static::create([
                'company_id' => $company->id,
                'branch_id' => null,
                'document_type' => $type,
                'prefix' => $type->defaultPrefix(),
                'separator' => '-',
                'year_format' => 'none',
                'padding' => 5,
                'current_number' => $initialCurrent,
                'is_active' => true,
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);
        }
    }

    /**
     * Genera y reserva atómicamente el siguiente folio para la empresa y sucursal indicadas.
     */
    public static function nextFolio(
        int $companyId,
        ?int $branchId = null,
        DocumentType $type = DocumentType::Approvals,
    ): string {
        return DB::transaction(static function () use ($companyId, $branchId, $type): string {
            $series = null;

            if ($branchId !== null) {
                $series = static::query()
                    ->where('company_id', $companyId)
                    ->where('branch_id', $branchId)
                    ->where('document_type', $type->value)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->first();
            }

            if (! $series instanceof self) {
                $series = static::query()
                    ->where('company_id', $companyId)
                    ->whereNull('branch_id')
                    ->where('document_type', $type->value)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->first();
            }

            if (! $series instanceof self) {
                $company = Company::query()->find($companyId);
                if ($company instanceof Company) {
                    static::ensureDefaultsForCompany($company);
                }

                $series = static::query()
                    ->where('company_id', $companyId)
                    ->whereNull('branch_id')
                    ->where('document_type', $type->value)
                    ->lockForUpdate()
                    ->first();
            }

            if ($series instanceof self) {
                $nextNumber = (int) $series->current_number;
                $attempts = 0;

                do {
                    $nextNumber++;
                    $attempts++;
                    $candidate = $series->formatNumber($nextNumber);
                    $alreadyUsed = ApprovalRequest::query()
                        ->where('company_id', $companyId)
                        ->where('folio', $candidate)
                        ->exists();
                } while ($alreadyUsed && $attempts < 500);

                $series->update(['current_number' => $nextNumber]);

                return $candidate;
            }

            // Respaldo si todas las series estuvieran desactivadas manualmente
            $fallbackNext = ApprovalRequest::query()->where('company_id', $companyId)->count() + 1;

            return sprintf('%s-%05d', $type->defaultPrefix(), $fallbackNext);
        });
    }
}
