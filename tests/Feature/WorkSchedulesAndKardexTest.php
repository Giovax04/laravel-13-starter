<?php

namespace Tests\Feature;

use App\Enums\EmployeeStatus;
use App\Enums\EmployeeType;
use App\Enums\LeaveType;
use App\Enums\UserStatus;
use App\Enums\VacationMovementType;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Models\VacationBalance;
use App\Models\VacationBalanceMovement;
use App\Models\WorkSchedule;
use Database\Seeders\BranchSeeder;
use Database\Seeders\CompanySeeder;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\WorkScheduleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WorkSchedulesAndKardexTest extends TestCase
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
            WorkScheduleSeeder::class,
        ]);
    }

    #[Test]
    public function permite_crud_de_jornadas_protege_borrado_con_empleados_y_descuenta_descansos_personalizados(): void
    {
        $sinPermiso = User::factory()->create(['username' => 'operjor1', 'status' => UserStatus::Activo]);
        $this->actingAs($sinPermiso)->get(route('schedules.index'))->assertForbidden();

        $admin = User::factory()->create(['username' => 'adminjor', 'status' => UserStatus::Activo]);
        $admin->assignRole('Administrador');

        $company = Company::current();
        $this->assertNotNull($company);
        $branch = Branch::query()->where('company_id', $company->id)->firstOrFail();

        // Verifica que existan las 2 jornadas estándar iniciales (LUN-SAB y LUN-VIE)
        $lunVie = WorkSchedule::query()->where('company_id', $company->id)->where('code', 'LUN-VIE')->firstOrFail();
        $this->assertSame([6, 0], $lunVie->normalizedRestDays());

        // Crear jornada personalizada para restaurante (descansa Martes = 2)
        $this->actingAs($admin)
            ->post(route('schedules.store'), [
                '_modal' => 'create-schedule',
                'code' => ' mie-lun ',
                'name' => 'Miércoles a Lunes (Descansa Martes)',
                'rest_days' => [2],
                'entry_time' => '10:00',
                'exit_time' => '18:00',
                'is_default' => '0',
                'is_active' => '1',
            ])
            ->assertRedirect(route('schedules.index'))
            ->assertSessionHas('success', trans('schedules.created'));

        $jornadaMartes = WorkSchedule::query()->where('company_id', $company->id)->where('code', 'MIE-LUN')->firstOrFail();
        $this->assertSame([2], $jornadaMartes->normalizedRestDays());

        // Empleado oficina (Lun-Vie, descansa Sáb y Dom): Lunes 2027-06-07 al Domingo 2027-06-13 = 5 días hábiles (no 6)
        $empOficina = Employee::factory()->create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'work_schedule_id' => $lunVie->id,
            'code' => 'OFI001',
            'type' => EmployeeType::Empleado,
            'status' => EmployeeStatus::Activo,
        ]);

        $this->actingAs($admin)
            ->post(route('leaves.store'), [
                '_modal' => 'create-leave',
                'employee_id' => $empOficina->id,
                'type' => LeaveType::Vacaciones->value,
                'start_date' => '2027-06-07',
                'end_date' => '2027-06-13',
            ])
            ->assertRedirect(route('leaves.index'));

        $solicitudOficina = LeaveRequest::query()->where('employee_id', $empOficina->id)->firstOrFail();
        $this->assertSame(5.0, (float) $solicitudOficina->days_count);

        // Empleado restaurante (descansa Martes): Lunes 2027-06-07 al Miércoles 2027-06-09 = 2 días hábiles (salta Martes 8)
        $empRestaurante = Employee::factory()->create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'work_schedule_id' => $jornadaMartes->id,
            'code' => 'RES001',
            'type' => EmployeeType::Empleado,
            'status' => EmployeeStatus::Activo,
        ]);

        $this->actingAs($admin)
            ->post(route('leaves.store'), [
                '_modal' => 'create-leave',
                'employee_id' => $empRestaurante->id,
                'type' => LeaveType::Vacaciones->value,
                'start_date' => '2027-06-07',
                'end_date' => '2027-06-09',
            ])
            ->assertRedirect(route('leaves.index'));

        $solicitudRestaurante = LeaveRequest::query()->where('employee_id', $empRestaurante->id)->firstOrFail();
        $this->assertSame(2.0, (float) $solicitudRestaurante->days_count);

        // Impide eliminar una jornada asignada a un empleado
        $this->actingAs($admin)
            ->delete(route('schedules.destroy', $jornadaMartes))
            ->assertRedirect(route('schedules.index'))
            ->assertSessionHas('error', trans('schedules.cannot_delete_linked'));
    }

    #[Test]
    public function separa_permisos_autoservicio_genera_periodos_limpia_sobrantes_y_registra_kardex_inmutable(): void
    {
        $company = Company::current();
        $this->assertNotNull($company);
        $branch = Branch::query()->where('company_id', $company->id)->firstOrFail();

        $admin = User::factory()->create(['name' => 'Dueño Empresa', 'username' => 'dueno001', 'status' => UserStatus::Activo]);
        $admin->assignRole('Administrador');

        // Rol Empleado estricto (solo autoservicio: view, create, cancel; sin manage_all ni adjust_balance)
        $rolEmpleado = Role::create(['name' => 'EmpleadoAutoservicio', 'guard_name' => 'web']);
        $rolEmpleado->givePermissionTo(['leaves.view', 'leaves.create', 'leaves.cancel']);

        $userEmp1 = User::factory()->create(['username' => 'empaut01', 'status' => UserStatus::Activo]);
        $userEmp1->assignRole($rolEmpleado);

        $emp1 = Employee::factory()->create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'user_id' => $userEmp1->id,
            'code' => 'EMP_MIO',
            'first_name' => 'CARLOS',
            'paternal_surname' => 'PROPIO',
            'type' => EmployeeType::Empleado,
            'status' => EmployeeStatus::Activo,
            'hire_date' => today()->subYears(4)->subDays(10)->format('Y-m-d'),
            'seniority_date' => today()->subYears(4)->subDays(10)->format('Y-m-d'),
        ]);

        $empOtro = Employee::factory()->create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'code' => 'EMP_OTRO',
            'first_name' => 'MARIO',
            'paternal_surname' => 'AJENO',
            'type' => EmployeeType::Empleado,
            'status' => EmployeeStatus::Activo,
        ]);

        // 1. El rol Empleado NO ve a MARIO AJENO en la vista ni en el calendario, y recibe 403 si intenta ajustar un saldo
        $this->actingAs($userEmp1)
            ->get(route('leaves.index'))
            ->assertOk()
            ->assertSee('CARLOS PROPIO')
            ->assertDontSee('MARIO AJENO');

        $this->actingAs($userEmp1)
            ->get(route('leaves.index', ['tab' => 'calendar']))
            ->assertOk()
            ->assertSee('CARLOS PROPIO')
            ->assertDontSee('MARIO AJENO');

        $periodosIniciales = VacationBalance::query()->where('employee_id', $emp1->id)->orderBy('service_year')->get();
        $this->assertCount(4, $periodosIniciales); // Años 1, 2, 3 y 4

        $periodoAno1 = $periodosIniciales->firstWhere('service_year', 1);
        $this->assertInstanceOf(VacationBalance::class, $periodoAno1);

        $this->actingAs($userEmp1)
            ->put(route('leaves.balances.update', $periodoAno1), [
                'adjustment_days' => -9,
                'notes' => 'Intento sin permiso',
            ])
            ->assertForbidden();

        // 2. El dueño ajusta Año 1 (12 días de ley - 9 gozados antes de tener sistema = 3 días disponibles)
        //    Primero verifica que sin motivo rechaza el ajuste
        $this->actingAs($admin)
            ->from(route('leaves.index', ['tab' => 'balances']))
            ->put(route('leaves.balances.update', $periodoAno1), [
                '_modal' => 'edit-balance',
                'adjustment_days' => -9,
                'notes' => '',
            ])
            ->assertSessionHasErrors('notes');

        $this->actingAs($admin)
            ->put(route('leaves.balances.update', $periodoAno1), [
                '_modal' => 'edit-balance',
                'adjustment_days' => -9,
                'notes' => 'Días tomados en papel antes de iniciar sistema',
            ])
            ->assertRedirect(route('leaves.index', ['tab' => 'balances']))
            ->assertSessionHas('success', trans('leaves.balance_updated'));

        $periodoAno1->refresh();
        $this->assertSame(3.0, $periodoAno1->availableDays());

        // Verifica registro en Kardex inmutable con autor y saldo resultante
        $movAjuste = VacationBalanceMovement::query()
            ->where('vacation_balance_id', $periodoAno1->id)
            ->where('movement_type', VacationMovementType::AjusteManual->value)
            ->firstOrFail();

        $this->assertSame(-9.0, (float) $movAjuste->days_delta);
        $this->assertSame(3.0, (float) $movAjuste->available_after);
        $this->assertSame($admin->id, $movAjuste->created_by);
        $this->assertStringContainsString('Días tomados en papel', $movAjuste->description);

        // 3. Si RH corrige la fecha de antigüedad en Empleados de 4 años a 2 años:
        //    limpia automáticamente los periodos sobrantes intactos (Años 3 y 4) y conserva Año 1 (con su ajuste) y Año 2
        $nuevaAntiguedad = today()->subYears(2)->subDays(10)->format('Y-m-d');

        $this->actingAs($admin)
            ->put(route('employees.update', $emp1), [
                'company_id' => $company->id,
                'branch_id' => $branch->id,
                'code' => $emp1->code,
                'type' => EmployeeType::Empleado->value,
                'status' => EmployeeStatus::Activo->value,
                'first_name' => $emp1->first_name,
                'paternal_surname' => $emp1->paternal_surname,
                'hire_date' => $nuevaAntiguedad,
                'seniority_date' => $nuevaAntiguedad,
            ])
            ->assertRedirect(route('employees.edit', $emp1));

        $periodosTrasCorreccion = VacationBalance::query()->where('employee_id', $emp1->id)->orderBy('service_year')->get();
        $this->assertCount(2, $periodosTrasCorreccion);
        $this->assertSame(3.0, $periodosTrasCorreccion->firstWhere('service_year', 1)->availableDays());
        $this->assertSame(14.0, $periodosTrasCorreccion->firstWhere('service_year', 2)->availableDays());
    }
}
