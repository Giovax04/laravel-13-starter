<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Solicitud {{ $folio }}</title>
    <style>
        @page {
            margin: 28px 34px;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #1f2937;
            line-height: 1.4;
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #4338ca;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .header-table td {
            vertical-align: middle;
        }
        .logo-box {
            width: 82px;
        }
        .logo-img {
            max-width: 74px;
            max-height: 64px;
        }
        .logo-fallback {
            width: 58px;
            height: 58px;
            background-color: #eef2ff;
            border: 1px solid #c7d2fe;
            border-radius: 8px;
            text-align: center;
            line-height: 56px;
            font-weight: bold;
            font-size: 16px;
            color: #4338ca;
        }
        .company-title {
            font-size: 15px;
            font-weight: bold;
            color: #111827;
            margin: 0;
        }
        .company-sub {
            font-size: 10px;
            color: #4b5563;
            margin: 2px 0 0 0;
        }
        .folio-card {
            text-align: right;
        }
        .folio-badge {
            display: inline-block;
            background-color: #eef2ff;
            border: 1px solid #c7d2fe;
            color: #3730a3;
            font-weight: bold;
            font-size: 12px;
            padding: 4px 10px;
            border-radius: 5px;
        }
        .doc-title {
            text-align: center;
            background-color: #f9fafb;
            border: 1px solid #e5e7eb;
            padding: 7px 10px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #111827;
            margin-bottom: 14px;
            border-radius: 4px;
        }
        .section-title {
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            color: #4338ca;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 3px;
            margin: 14px 0 8px 0;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
        }
        .info-table td {
            padding: 5px 7px;
            border: 1px solid #e5e7eb;
            vertical-align: top;
        }
        .label {
            font-size: 9px;
            color: #6b7280;
            text-transform: uppercase;
            display: block;
            margin-bottom: 1px;
        }
        .val {
            font-size: 11px;
            font-weight: bold;
            color: #111827;
        }
        .pill {
            display: inline-block;
            padding: 2px 6px;
            margin: 2px 3px 2px 0;
            border-radius: 3px;
            font-size: 9px;
        }
        .pill-work {
            background-color: #eef2ff;
            color: #3730a3;
            border: 1px solid #c7d2fe;
        }
        .pill-rest {
            background-color: #f3f4f6;
            color: #4b5563;
            border: 1px solid #d1d5db;
        }
        .pill-holiday {
            background-color: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
        }
        .status-box {
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: bold;
            display: inline-block;
        }
        .signatures-table {
            width: 100%;
            margin-top: 46px;
            border-collapse: collapse;
        }
        .signatures-table td {
            width: 33.33%;
            text-align: center;
            padding: 0 12px;
            vertical-align: top;
        }
        .sig-line {
            border-top: 1px solid #374151;
            padding-top: 6px;
            font-size: 10px;
            font-weight: bold;
            color: #111827;
        }
        .sig-sub {
            font-size: 9px;
            color: #6b7280;
            margin-top: 2px;
        }
        .footer {
            margin-top: 24px;
            border-top: 1px solid #e5e7eb;
            padding-top: 6px;
            font-size: 9px;
            color: #9ca3af;
            text-align: center;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td class="logo-box">
                @if ($logoDataUri)
                    <img src="{{ $logoDataUri }}" alt="Logo" class="logo-img">
                @else
                    <div class="logo-fallback">
                        {{ mb_substr($company->code, 0, 3) }}
                    </div>
                @endif
            </td>
            <td>
                <p class="company-title">{{ $company->trade_name }}</p>
                <p class="company-sub">{{ $company->legal_name }}</p>
                <p class="company-sub">
                    Clave ERP: <strong>{{ $company->code }}</strong>
                    @if ($company->tax_id)
                        &middot; RFC: <strong>{{ $company->tax_id }}</strong>
                    @endif
                    @if ($leave->branch)
                        &middot; Sucursal: <strong>{{ $leave->branch->name }}</strong>
                    @endif
                </p>
            </td>
            <td class="folio-card">
                <div class="folio-badge">{{ $folio }}</div>
                <p class="company-sub" style="margin-top: 5px;">
                    Emisión: {{ now()->format('d/m/Y H:i') }}
                </p>
            </td>
        </tr>
    </table>

    <div class="doc-title">
        Formato de Solicitud y Constancia de {{ $leave->type->label() }}
    </div>

    <div class="section-title">1. Datos del Colaborador</div>
    <table class="info-table">
        <tr>
            <td style="width: 24%;">
                <span class="label">Clave Personal (ERP)</span>
                <span class="val">{{ $leave->employee?->code ?? '—' }}</span>
            </td>
            <td style="width: 46%;">
                <span class="label">Nombre Completo</span>
                <span class="val">{{ $leave->employee?->full_name ?? '—' }}</span>
            </td>
            <td style="width: 30%;">
                <span class="label">Puesto</span>
                <span class="val">{{ $leave->employee?->position ?? 'Sin especificar' }}</span>
            </td>
        </tr>
        <tr>
            <td>
                <span class="label">Fecha Antigüedad / Ingreso</span>
                <span class="val">
                    {{ ($leave->employee?->seniority_date ?? $leave->employee?->hire_date)?->format('d/m/Y') ?? '—' }}
                </span>
            </td>
            <td>
                <span class="label">Departamento</span>
                <span class="val">{{ $leave->employee?->department?->name ?? 'General' }}</span>
            </td>
            <td>
                <span class="label">Esquema de Descanso</span>
                <span class="val">{{ $restDaysLabel }}</span>
            </td>
        </tr>
    </table>

    <div class="section-title">2. Detalle del Periodo Solicitado</div>
    <table class="info-table">
        <tr>
            <td style="width: 34%;">
                <span class="label">Tipo de Solicitud</span>
                <span class="val">{{ $leave->type->label() }}</span>
            </td>
            <td style="width: 42%;">
                <span class="label">Rango de Fechas (Inclusive)</span>
                <span class="val">{{ $leave->start_date->format('d/m/Y') }} al {{ $leave->end_date->format('d/m/Y') }}</span>
            </td>
            <td style="width: 24%;">
                <span class="label">Días Hábiles Computables</span>
                <span class="val">{{ number_format((float) $leave->days_count, 0) }} {{ (int) $leave->days_count === 1 ? 'día hábil' : 'días hábiles' }}</span>
            </td>
        </tr>

        @if ($leave->vacationBalance)
            <tr>
                <td>
                    <span class="label">Periodo LFT Aplicado</span>
                    <span class="val">{{ $leave->vacationBalance->periodLabel() }}</span>
                </td>
                <td>
                    <span class="label">Días Otorgados en el Periodo</span>
                    <span class="val">{{ number_format($leave->vacationBalance->grantedDays(), 2) }} días</span>
                </td>
                <td>
                    <span class="label">Saldo Disponible Actual</span>
                    <span class="val">{{ number_format($leave->vacationBalance->availableDays(), 2) }} días</span>
                </td>
            </tr>
        @endif

        @if ($breakdown !== [])
            <tr>
                <td colspan="3">
                    <span class="label">Desglose Día por Día del Rango</span>
                    <div style="margin-top: 3px;">
                        @foreach ($breakdown as $dayItem)
                            @php
                                $pillClass = match ($dayItem['state']) {
                                    'holiday' => 'pill pill-holiday',
                                    'rest' => 'pill pill-rest',
                                    default => 'pill pill-work',
                                };
                            @endphp
                            <span class="{{ $pillClass }}">
                                <strong>{{ $dayItem['label'] }}:</strong> {{ $dayItem['note'] }}
                            </span>
                        @endforeach
                    </div>
                </td>
            </tr>
        @endif

        <tr>
            <td colspan="3">
                <span class="label">Motivo / Observaciones del Solicitante</span>
                <span style="font-size: 10.5px;">{{ $leave->reason ?? 'Sin observaciones adicionales.' }}</span>
            </td>
        </tr>
    </table>

    <div class="section-title">3. Estado y Bitácora de Autorización</div>
    <table class="info-table">
        <tr>
            <td style="width: 25%;">
                <span class="label">Estatus Actual</span>
                <span class="val">{{ $leave->status->label() }}</span>
            </td>
            <td style="width: 37%;">
                <span class="label">Registrado por / Fecha</span>
                <span class="val">{{ $leave->requester?->name ?? '—' }}</span>
                <div style="font-size: 9.5px; color: #6b7280;">{{ $leave->created_at?->format('d/m/Y H:i') }}</div>
            </td>
            <td style="width: 38%;">
                <span class="label">Resuelto por / Fecha</span>
                <span class="val">{{ $leave->decider?->name ?? 'Pendiente de resolución' }}</span>
                @if ($leave->decided_at)
                    <div style="font-size: 9.5px; color: #6b7280;">{{ $leave->decided_at->format('d/m/Y H:i') }}</div>
                @endif
            </td>
        </tr>
        @if ($leave->approvalRequest?->decision_notes)
            <tr>
                <td colspan="3">
                    <span class="label">Comentarios de Resolución</span>
                    <span style="font-size: 10.5px;">{{ $leave->approvalRequest->decision_notes }}</span>
                </td>
            </tr>
        @endif
    </table>

    <table class="signatures-table">
        <tr>
            <td>
                <div class="sig-line">{{ $leave->employee?->full_name ?? 'Colaborador' }}</div>
                <div class="sig-sub">Firma del Colaborador</div>
            </td>
            <td>
                <div class="sig-line">{{ $leave->decider?->name ?? $leave->employee?->manager?->full_name ?? 'Jefe Directo' }}</div>
                <div class="sig-sub">Autorización Jefe Inmediato</div>
            </td>
            <td>
                <div class="sig-line">Recursos Humanos / Administración</div>
                <div class="sig-sub">Vo. Bo. y Control</div>
            </td>
        </tr>
    </table>

    <div class="footer">
        Documento generado por {{ config('app.name') }} (v{{ config('app.version') }}) &middot; Folio {{ $folio }} &middot; {{ $company->legal_name }}
    </div>
</body>
</html>
