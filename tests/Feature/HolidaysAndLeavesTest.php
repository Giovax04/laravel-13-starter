<?php

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Enums\EmployeeStatus;
use App\Enums\EmployeeType;
use App\Enums\LeaveType;
use App\Enums\UserStatus;
use App\Models\ApprovalRequest;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Models\VacationBalance;
use Database\Seeders\BranchSeeder;
use Database\Seeders\CompanySeeder;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HolidaysAndLeavesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleAndPermissionSeeder::class,
            CompanySeeder::class,
            BranchSeeder::class,
            DepartmentSeeder::class,
        ]);
    }

    #[Test]
    public function usuario_sin_permisos_recibe_403_y_modulo_hr_controla_acceso_a_festivos_y_vacaciones(): void
    {
        $sinPermiso = User::factory()->create([
            'username' => 'opervac1',
            'status' => UserStatus::Activo,
        ]);

        $this->actingAs($sinPermiso)->get(route('holidays.index'))->assertForbidden();
        $this->actingAs($sinPermiso)->get(route('leaves.index'))->assertForbidden();

        $admin = User::factory()->create([
            'username' => 'adminvac',
            'status' => UserStatus::Activo,
        ]);
        $admin->assignRole('Administrador');

        $this->actingAs($admin)->get(route('holidays.index'))->assertOk();
        $this->actingAs($admin)->get(route('leaves.index'))->assertOk();

        $company = Company::current();
        $this->assertNotNull($company);
        $modules = $company->normalizedModules();
        $modules['hr'] = false;
        $company->update(['enabled_modules' => $modules]);

        $this->actingAs($admin)->get(route('holidays.index'))->assertNotFound();
        $this->actingAs($admin)->get(route('leaves.index'))->assertNotFound();
    }

    #[Test]
    public function permite_crud_de_dias_festivos_carga_idempotente_oficial_mx_y_evita_duplicados(): void
    {
        $admin = User::factory()->create([
            'username' => 'admhol01',
            'status' => UserStatus::Activo,
        ]);
        $admin->assignRole('Administrador');

        $company = Company::current();
        $this->assertNotNull($company);
        $branch = Branch::query()->where('company_id', $company->id)->firstOrFail();

        // Carga idempotente de días oficiales de México (2027 tiene 7 festivos oficiales)
        $this->actingAs($admin)
            ->post(route('holidays.seed-official'), ['year' => 2027])
            ->assertRedirect(route('holidays.index', ['year' => 2027]))
            ->assertSessionHas('success', trans('holidays.official_seeded', ['year' => 2027]));

        $countAfterFirstSeed = Holiday::query()->where('company_id', $company->id)->count();
        $this->assertSame(7, $countAfterFirstSeed);

        // Ejecutar de nuevo no duplica registros
        $this->actingAs($admin)
            ->post(route('holidays.seed-official'), ['year' => 2027])
            ->assertRedirect(route('holidays.index', ['year' => 2027]));

        $this->assertSame(7, Holiday::query()->where('company_id', $company->id)->count());

        // Duplicar Navidad a nivel general falla validación
        $this->actingAs($admin)
            ->from(route('holidays.index'))
            ->post(route('holidays.store'), [
                '_modal' => 'create-holiday',
                'holiday_date' => '2027-12-25',
                'name' => 'Navidad duplicada',
                'is_mandatory' => '1',
            ])
            ->assertSessionHasErrors('holiday_date');

        // Crear festivo local para una sucursal específica, editarlo y eliminarlo
        $this->actingAs($admin)
            ->post(route('holidays.store'), [
                '_modal' => 'create-holiday',
                'holiday_date' => '2027-05-10',
                'name' => 'Día de las Madres',
                'branch_id' => $branch->id,
                'is_mandatory' => '0',
                'notes' => 'Medio turno / otorgado',
            ])
            ->assertRedirect(route('holidays.index'))
            ->assertSessionHas('success', trans('holidays.created'));

        $festivoLocal = Holiday::query()
            ->where('company_id', $company->id)
            ->whereDate('holiday_date', '2027-05-10')
            ->firstOrFail();

        $this->assertFalse($festivoLocal->is_mandatory);
        $this->assertSame($branch->id, $festivoLocal->branch_id);

        $this->actingAs($admin)
            ->put(route('holidays.update', $festivoLocal), [
                '_modal' => 'edit-holiday',
                'holiday_date' => '2027-05-10',
                'name' => 'Día de las Madres (Completo)',
                'branch_id' => $branch->id,
                'is_mandatory' => '0',
                'notes' => 'Día completo otorgado',
            ])
            ->assertRedirect(route('holidays.index'))
            ->assertSessionHas('success', trans('holidays.updated'));

        $this->assertSame('Día de las Madres (Completo)', $festivoLocal->fresh()->name);

        $this->actingAs($admin)
            ->delete(route('holidays.destroy', $festivoLocal))
            ->assertRedirect(route('holidays.index'))
            ->assertSessionHas('success', trans('holidays.deleted'));
    }

    #[Test]
    public function calcula_vacaciones_lft_descuenta_domingos_y_festivos_y_sincroniza_con_aprobaciones(): void
    {
        // Verificación de tabla oficial Art. 76 LFT (Vacaciones Dignas)
        $this->assertSame(12, VacationBalance::entitledDaysForYear(1));
        $this->assertSame(14, VacationBalance::entitledDaysForYear(2));
        $this->assertSame(16, VacationBalance::entitledDaysForYear(3));
        $this->assertSame(20, VacationBalance::entitledDaysForYear(5));
        $this->assertSame(22, VacationBalance::entitledDaysForYear(6));
        $this->assertSame(22, VacationBalance::entitledDaysForYear(10));
        $this->assertSame(24, VacationBalance::entitledDaysForYear(11));

        $company = Company::current();
        $this->assertNotNull($company);
        $branch = Branch::query()->where('company_id', $company->id)->firstOrFail();

        $jefeUser = User::factory()->create([
            'name' => 'Roberto Gerente',
            'username' => 'robger01',
            'status' => UserStatus::Activo,
        ]);
        $jefeUser->assignRole('Administrador');

        $empleadoUser = User::factory()->create([
            'name' => 'Ana Contadora',
            'username' => 'anacont1',
            'status' => UserStatus::Activo,
        ]);
        $rolColaborador = Role::create(['name' => 'AutoservicioRH', 'guard_name' => 'web']);
        $rolColaborador->givePermissionTo(['leaves.view', 'leaves.create', 'approvals.view']);
        $empleadoUser->assignRole($rolColaborador);

        $jefeEmpleado = Employee::factory()->create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'user_id' => $jefeUser->id,
            'code' => 'JEF001',
            'type' => EmployeeType::Empleado,
            'status' => EmployeeStatus::Activo,
        ]);

        // Empleada con 3 años cumplidos de antigüedad => 16 días por ley
        $empleada = Employee::factory()->create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'user_id' => $empleadoUser->id,
            'manager_id' => $jefeEmpleado->id,
            'code' => 'ANA003',
            'type' => EmployeeType::Empleado,
            'status' => EmployeeStatus::Activo,
            'first_name' => 'ANA',
            'paternal_surname' => 'MARTÍNEZ',
            'seniority_date' => today()->subYears(3)->subMonths(1)->format('Y-m-d'),
        ]);

        // Registrar un festivo el miércoles 2027-07-14
        // Rango: Lunes 2027-07-12 al Lunes 2027-07-19 (8 días naturales - 1 domingo [18 jul] - 1 festivo [14 jul] = 6 días hábiles)
        Holiday::factory()->create([
            'company_id' => $company->id,
            'branch_id' => null,
            'holiday_date' => '2027-07-14',
            'name' => 'Aniversario Corporativo',
        ]);

        // Al sincronizar se generan los 3 periodos anuales devengados (Año 1 = 12, Año 2 = 14, Año 3 = 16)
        $periodos = VacationBalance::syncPeriodsForEmployee($empleada);
        $this->assertCount(3, $periodos);
        $balance = $periodos->firstWhere('service_year', 3);
        $this->assertInstanceOf(VacationBalance::class, $balance);

        $this->actingAs($empleadoUser)
            ->post(route('leaves.store'), [
                '_modal' => 'create-leave',
                'employee_id' => $empleada->id,
                'vacation_balance_id' => $balance->id,
                'type' => LeaveType::Vacaciones->value,
                'start_date' => '2027-07-12',
                'end_date' => '2027-07-19',
                'reason' => 'Vacaciones de verano familiares',
            ])
            ->assertRedirect(route('leaves.index'));

        $balance->refresh();
        $this->assertSame(3, $balance->service_year);
        $this->assertSame(16.0, (float) $balance->entitled_days);
        $this->assertSame(6.0, (float) $balance->pending_days);
        $this->assertSame(0.0, (float) $balance->taken_days);
        $this->assertSame(10.0, $balance->availableDays());

        $leave1 = LeaveRequest::query()->where('employee_id', $empleada->id)->firstOrFail();
        $this->assertSame(6.0, (float) $leave1->days_count);
        $approval1 = $leave1->approvalRequest;
        $this->assertInstanceOf(ApprovalRequest::class, $approval1);
        $this->assertSame($jefeUser->id, $approval1->assigned_to);

        // No permite traslape de fechas con solicitud activa
        $this->actingAs($empleadoUser)
            ->from(route('leaves.index'))
            ->post(route('leaves.store'), [
                '_modal' => 'create-leave',
                'employee_id' => $empleada->id,
                'type' => LeaveType::PermisoConGoce->value,
                'start_date' => '2027-07-15',
                'end_date' => '2027-07-16',
            ])
            ->assertSessionHasErrors('start_date');

        // No permite pedir más días de los 10 disponibles restantes en el Periodo Año 3 (ej. 12 días hábiles del 2 al 14 de agosto 2027)
        $this->actingAs($empleadoUser)
            ->from(route('leaves.index'))
            ->post(route('leaves.store'), [
                '_modal' => 'create-leave',
                'employee_id' => $empleada->id,
                'vacation_balance_id' => $balance->id,
                'type' => LeaveType::Vacaciones->value,
                'start_date' => '2027-08-02',
                'end_date' => '2027-08-14',
            ])
            ->assertSessionHasErrors('end_date');

        // 1. El jefe aprueba APR-00001 desde /approvals => pasa de pending_days (6) a taken_days (6)
        $this->actingAs($jefeUser)
            ->put(route('approvals.decide', $approval1), [
                'decision' => 'approve',
                'decision_notes' => 'Buen viaje',
            ])
            ->assertRedirect(route('approvals.index'));

        $balance->refresh();
        $leave1->refresh();
        $this->assertSame(ApprovalStatus::Aprobada, $leave1->status);
        $this->assertSame(0.0, (float) $balance->pending_days);
        $this->assertSame(6.0, (float) $balance->taken_days);
        $this->assertSame(10.0, $balance->availableDays());

        // 2. Segunda solicitud de 3 días (Lun 2 al Mié 4 Ago 2027) sobre Año 3 que es RECHAZADA => libera los 3 días reservados
        $this->actingAs($empleadoUser)
            ->post(route('leaves.store'), [
                '_modal' => 'create-leave',
                'employee_id' => $empleada->id,
                'vacation_balance_id' => $balance->id,
                'type' => LeaveType::Vacaciones->value,
                'start_date' => '2027-08-02',
                'end_date' => '2027-08-04',
            ])
            ->assertRedirect(route('leaves.index'));

        $leave2 = LeaveRequest::query()->where('id', '!=', $leave1->id)->firstOrFail();
        $this->assertSame(3.0, (float) $balance->fresh()->pending_days);

        $this->actingAs($jefeUser)
            ->put(route('approvals.decide', $leave2->approvalRequest), [
                'decision' => 'reject',
                'decision_notes' => 'Auditoría programada esa semana.',
            ])
            ->assertRedirect(route('approvals.index'));

        $balance->refresh();
        $this->assertSame(ApprovalStatus::Rechazada, $leave2->fresh()->status);
        $this->assertSame(0.0, (float) $balance->pending_days);
        $this->assertSame(6.0, (float) $balance->taken_days);
        $this->assertSame(10.0, $balance->availableDays());

        // 3. Tercera solicitud de 2 días (Lun 9 al Mar 10 Ago 2027) sobre Año 3 CANCELADA por la propia empleada => sincroniza aprobación y libera saldo
        $this->actingAs($empleadoUser)
            ->post(route('leaves.store'), [
                '_modal' => 'create-leave',
                'employee_id' => $empleada->id,
                'vacation_balance_id' => $balance->id,
                'type' => LeaveType::Vacaciones->value,
                'start_date' => '2027-08-09',
                'end_date' => '2027-08-10',
            ])
            ->assertRedirect(route('leaves.index'));

        $leave3 = LeaveRequest::query()->orderByDesc('id')->firstOrFail();
        $this->assertSame(2.0, (float) $balance->fresh()->pending_days);

        $this->actingAs($empleadoUser)
            ->put(route('leaves.cancel', $leave3), [
                'decision_notes' => 'Cambio de fechas',
            ])
            ->assertRedirect(route('leaves.index'))
            ->assertSessionHas('success', trans('leaves.cancelled'));

        $balance->refresh();
        $this->assertSame(ApprovalStatus::Cancelada, $leave3->fresh()->status);
        $this->assertSame(ApprovalStatus::Cancelada, $leave3->approvalRequest->fresh()->status);
        $this->assertSame(0.0, (float) $balance->pending_days);
        $this->assertSame(10.0, $balance->availableDays());
    }

    #[Test]
    public function permite_ajustar_saldo_impide_bajar_de_dias_comprometidos_y_restringe_autoservicio_y_aspirantes(): void
    {
        $company = Company::current();
        $this->assertNotNull($company);

        $admin = User::factory()->create(['username' => 'admbal01', 'status' => UserStatus::Activo]);
        $admin->assignRole('Administrador');

        $rolAuto = Role::create(['name' => 'SoloPropio', 'guard_name' => 'web']);
        $rolAuto->givePermissionTo(['leaves.view', 'leaves.create']);
        $userPropio = User::factory()->create(['username' => 'usrprop1', 'status' => UserStatus::Activo]);
        $userPropio->assignRole($rolAuto);

        $empPropio = Employee::factory()->create([
            'company_id' => $company->id,
            'user_id' => $userPropio->id,
            'code' => 'EMPPRO1',
            'type' => EmployeeType::Empleado,
            'status' => EmployeeStatus::Activo,
        ]);

        $empAjeno = Employee::factory()->create([
            'company_id' => $company->id,
            'code' => 'EMPAJE2',
            'type' => EmployeeType::Empleado,
            'status' => EmployeeStatus::Activo,
        ]);

        $aspirante = Employee::factory()->create([
            'company_id' => $company->id,
            'code' => 'ASP001',
            'type' => EmployeeType::Aspirante,
            'status' => EmployeeStatus::Activo,
        ]);

        // Un colaborador sin leaves.edit no puede registrar solicitud para otro empleado
        $this->actingAs($userPropio)
            ->from(route('leaves.index'))
            ->post(route('leaves.store'), [
                '_modal' => 'create-leave',
                'employee_id' => $empAjeno->id,
                'type' => LeaveType::PermisoSinGoce->value,
                'start_date' => '2027-09-06',
                'end_date' => '2027-09-06',
            ])
            ->assertSessionHasErrors('employee_id');

        // Un aspirante no puede solicitar vacaciones ni permisos aunque lo intente un administrador
        $this->actingAs($admin)
            ->from(route('leaves.index'))
            ->post(route('leaves.store'), [
                '_modal' => 'create-leave',
                'employee_id' => $aspirante->id,
                'type' => LeaveType::PermisoConGoce->value,
                'start_date' => '2027-09-06',
                'end_date' => '2027-09-06',
            ])
            ->assertSessionHasErrors('employee_id');

        // Sincronizar saldos y probar ajuste manual de RH
        $this->actingAs($admin)
            ->post(route('leaves.balances.sync'))
            ->assertRedirect(route('leaves.index', ['tab' => 'balances']))
            ->assertSessionHas('success', trans('leaves.balances_synced'));

        $balance = VacationBalance::query()->where('employee_id', $empPropio->id)->firstOrFail();
        $balance->update(['taken_days' => 5]);

        // Intentar descontar -10 sobre 12 de ley (quedaría en 2 < 5 tomados) falla validación
        $this->actingAs($admin)
            ->from(route('leaves.index', ['tab' => 'balances']))
            ->put(route('leaves.balances.update', $balance), [
                '_modal' => 'edit-balance',
                'adjustment_days' => -10,
                'notes' => 'Intento de reducción por debajo de tomados',
            ])
            ->assertSessionHasErrors('adjustment_days');

        // Ajuste válido (+2 días otorgados) actualiza correctamente
        $this->actingAs($admin)
            ->put(route('leaves.balances.update', $balance), [
                '_modal' => 'edit-balance',
                'adjustment_days' => 2,
                'notes' => 'Bono de 2 días adicionales',
            ])
            ->assertRedirect(route('leaves.index', ['tab' => 'balances']))
            ->assertSessionHas('success', trans('leaves.balance_updated'));

        $balance->refresh();
        $this->assertSame(14.0, $balance->grantedDays());
        $this->assertSame(9.0, $balance->availableDays());
    }
}
