<?php

namespace Tests\Feature;

use App\Enums\EmployeeStatus;
use App\Enums\EmployeeType;
use App\Enums\UserStatus;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Database\Seeders\CompanySeeder;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EmployeesCrudTest extends TestCase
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
    public function usuario_sin_permisos_recibe_403_en_empleados(): void
    {
        $usuario = User::factory()->create([
            'username' => 'operemp1',
            'status' => UserStatus::Activo,
        ]);

        $this->actingAs($usuario)
            ->get(route('employees.index'))
            ->assertForbidden();
    }

    #[Test]
    public function permite_registrar_aspirante_promover_a_empleado_con_campos_erp_jornada_periodo_y_vincular_usuario(): void
    {
        $admin = User::factory()->create([
            'username' => 'adminrh1',
            'status' => UserStatus::Activo,
        ]);
        $admin->assignRole('Administrador');

        $usuarioOperativo = User::factory()->create([
            'username' => 'juanop01',
            'name' => 'Juan Pérez López',
            'status' => UserStatus::Activo,
        ]);

        $empresa = Company::current();
        $this->assertNotNull($empresa);
        $sucursal = Branch::query()->where('company_id', $empresa->id)->firstOrFail();
        $depto = Department::query()->where('company_id', $empresa->id)->where('code', 'OPER')->firstOrFail();

        // 1. Alta rápida como Aspirante (sin RFC/CURP ni sueldos obligatorios)
        $response = $this->actingAs($admin)
            ->post(route('employees.store'), [
                '_modal' => 'create-employee',
                'company_id' => $empresa->id,
                'branch_id' => $sucursal->id,
                'department_id' => $depto->id,
                'code' => ' per_001 ',
                'type' => EmployeeType::Aspirante->value,
                'status' => EmployeeStatus::Activo->value,
                'first_name' => ' Juan Carlos ',
                'paternal_surname' => ' Pérez ',
                'maternal_surname' => ' López ',
                'position' => 'Chofer Repartidor',
            ]);

        $empleado = Employee::query()->where('company_id', $empresa->id)->where('code', 'PER_001')->firstOrFail();

        $response->assertRedirect(route('employees.edit', $empleado))
            ->assertSessionHas('success', trans('employees.created'));

        $this->assertSame(EmployeeType::Aspirante, $empleado->type);
        $this->assertSame('JUAN CARLOS PÉREZ LÓPEZ', $empleado->full_name);
        $this->assertSame('CHOFER REPARTIDOR', $empleado->position);

        // Verifica que el selector de usuarios vinculados muestre @username real y no código Blade escapado
        $this->actingAs($admin)
            ->get(route('employees.edit', $empleado))
            ->assertOk()
            ->assertSee('(@juanop01)')
            ->assertDontSee('$usr->username', false);

        // 2. Promover a Empleado completando RFC, CURP, NSS, Jornada, Periodo Diario/Quincenal, Salarios y Banco
        $jefe = Employee::factory()->create([
            'company_id' => $empresa->id,
            'branch_id' => $sucursal->id,
            'code' => 'PER_JEFE',
        ]);

        $this->actingAs($admin)
            ->put(route('employees.update', $empleado), [
                'company_id' => $empresa->id,
                'branch_id' => $sucursal->id,
                'department_id' => $depto->id,
                'manager_id' => $jefe->id,
                'user_id' => $usuarioOperativo->id,
                'code' => 'PER_001',
                'type' => EmployeeType::Empleado->value,
                'status' => EmployeeStatus::Activo->value,
                'first_name' => 'Juan Carlos',
                'paternal_surname' => 'Pérez',
                'maternal_surname' => 'López',
                'rfc' => ' pelj900515ab1 ',
                'curp' => ' pelj900515hyNRRN09 ',
                'nss' => '12345678901',
                'gender' => 'Masculino',
                'marital_status' => 'Casado',
                'birth_date' => '1990-05-15',
                'email' => 'JUAN@EMPRESA.MX',
                'phone' => '9991112233',
                'position' => 'Chofer Ejecutivo',
                'contract_type' => 'Planta',
                'workday_type' => 'Diurna',
                'period_type' => 'Diario',
                'hire_date' => '2026-01-15',
                'seniority_date' => '2025-06-01',
                'daily_salary' => '525.50',
                'sdi' => '551.3540',
                'payment_method' => 'Transferencia',
                'bank_name' => 'BBVA',
                'bank_account' => '012180001234567890',
                'treasury_account_code' => ' banco_nom01 ',
                'notes' => 'Reingreso con reconocimiento de antigüedad.',
            ])
            ->assertRedirect(route('employees.edit', $empleado))
            ->assertSessionHas('success', trans('employees.updated'));

        $empleado->refresh();
        $this->assertSame(EmployeeType::Empleado, $empleado->type);
        $this->assertSame('JUAN CARLOS', $empleado->first_name);
        $this->assertSame('PÉREZ', $empleado->paternal_surname);
        $this->assertSame('LÓPEZ', $empleado->maternal_surname);
        $this->assertSame('CHOFER EJECUTIVO', $empleado->position);
        $this->assertSame('PELJ900515AB1', $empleado->rfc);
        $this->assertSame('PELJ900515HYNRRN09', $empleado->curp);
        $this->assertSame('12345678901', $empleado->nss);
        $this->assertSame('Diurna', $empleado->workday_type);
        $this->assertSame('Diario', $empleado->period_type);
        $this->assertSame('525.50', $empleado->daily_salary);
        $this->assertSame('551.3540', $empleado->sdi);
        $this->assertSame('BANCO_NOM01', $empleado->treasury_account_code);
        $this->assertSame($usuarioOperativo->id, $empleado->user_id);
        $this->assertSame($jefe->id, $empleado->manager_id);

        // Rechaza texto no numérico en NSS, Teléfono y PersonalCuenta
        $this->actingAs($admin)
            ->from(route('employees.edit', $empleado))
            ->put(route('employees.update', $empleado), [
                'company_id' => $empresa->id,
                'branch_id' => $sucursal->id,
                'code' => 'PER_001',
                'type' => EmployeeType::Empleado->value,
                'status' => EmployeeStatus::Activo->value,
                'first_name' => 'Juan',
                'paternal_surname' => 'Pérez',
                'nss' => '12345ABCDEF',
                'phone' => 'telefono-texto',
                'bank_account' => 'CUENTA-CON-LETRAS',
            ])
            ->assertRedirect(route('employees.edit', $empleado))
            ->assertSessionHasErrors(['nss', 'phone', 'bank_account']);

        // Búsqueda en listado por RFC y visualización correcta de @username
        $this->actingAs($admin)
            ->get(route('employees.index', ['search' => 'pelj900515']))
            ->assertOk()
            ->assertDontSee('@js(', false)
            ->assertDontSee('$employee->user->username', false)
            ->assertSee('@juanop01')
            ->assertSee('PER_001')
            ->assertSee('JUAN CARLOS PÉREZ LÓPEZ');
    }

    #[Test]
    public function gestiona_beneficiarios_validando_suma_maxima_del_100_por_ciento(): void
    {
        $admin = User::factory()->create([
            'username' => 'adminben',
            'status' => UserStatus::Activo,
        ]);
        $admin->assignRole('Administrador');

        $empresa = Company::current();
        $this->assertNotNull($empresa);
        $sucursal = Branch::query()->where('company_id', $empresa->id)->firstOrFail();

        $empleado = Employee::factory()->create([
            'company_id' => $empresa->id,
            'branch_id' => $sucursal->id,
            'code' => 'PER_BEN1',
        ]);

        // Rechaza suma > 100%
        $this->actingAs($admin)
            ->from(route('employees.edit', $empleado))
            ->put(route('employees.beneficiaries.update', $empleado), [
                'beneficiaries' => [
                    ['name' => 'María Gómez', 'relationship' => 'Cónyuge', 'birth_date' => '1992-03-10', 'percentage' => '60'],
                    ['name' => 'Luis Pérez', 'relationship' => 'Hijo(a)', 'birth_date' => '2018-07-22', 'percentage' => '50'],
                ],
            ])
            ->assertRedirect(route('employees.edit', $empleado))
            ->assertSessionHasErrors(['beneficiaries']);

        // Guarda correctamente 2 beneficiarios que suman 100% y normaliza a MAYÚSCULAS
        $this->actingAs($admin)
            ->put(route('employees.beneficiaries.update', $empleado), [
                'beneficiaries' => [
                    ['name' => 'maría gómez', 'relationship' => 'cónyuge', 'birth_date' => '1992-03-10', 'percentage' => '60.50'],
                    ['name' => 'luis pérez', 'relationship' => 'hijo(a)', 'birth_date' => '2018-07-22', 'percentage' => '39.50'],
                ],
            ])
            ->assertRedirect(route('employees.edit', $empleado))
            ->assertSessionHas('success', trans('employees.beneficiaries_updated'));

        $this->assertCount(2, $empleado->beneficiaries()->get());
        $this->assertDatabaseHas('employee_beneficiaries', [
            'employee_id' => $empleado->id,
            'sequence' => 1,
            'name' => 'MARÍA GÓMEZ',
            'relationship' => 'CÓNYUGE',
            'percentage' => '60.50',
        ]);
    }

    #[Test]
    public function bloquea_vincular_superadmin_auto_jefatura_y_eliminacion_de_jefe_con_subordinados(): void
    {
        $admin = User::factory()->create([
            'username' => 'adminsec',
            'status' => UserStatus::Activo,
        ]);
        $admin->assignRole('Administrador');

        $superAdmin = User::role('SuperAdmin')->firstOrFail();
        $empresa = Company::current();
        $this->assertNotNull($empresa);
        $sucursal = Branch::query()->where('company_id', $empresa->id)->firstOrFail();
        $depto = Department::query()->where('company_id', $empresa->id)->firstOrFail();

        $jefe = Employee::factory()->create([
            'company_id' => $empresa->id,
            'branch_id' => $sucursal->id,
            'department_id' => $depto->id,
            'code' => 'PER_JEF1',
        ]);

        // Impide auto-asignarse como jefe o vincular al usuario SuperAdmin
        $this->actingAs($admin)
            ->from(route('employees.edit', $jefe))
            ->put(route('employees.update', $jefe), [
                'company_id' => $empresa->id,
                'branch_id' => $sucursal->id,
                'manager_id' => $jefe->id,
                'user_id' => $superAdmin->id,
                'code' => 'PER_JEF1',
                'type' => EmployeeType::Empleado->value,
                'status' => EmployeeStatus::Activo->value,
                'first_name' => $jefe->first_name,
                'paternal_surname' => $jefe->paternal_surname,
            ])
            ->assertRedirect(route('employees.edit', $jefe))
            ->assertSessionHasErrors(['manager_id', 'user_id']);

        $subordinado = Employee::factory()->create([
            'company_id' => $empresa->id,
            'branch_id' => $sucursal->id,
            'manager_id' => $jefe->id,
            'code' => 'PER_SUB1',
        ]);

        // Un departamento con empleados no puede eliminarse físicamente
        $this->actingAs($admin)
            ->delete(route('departments.destroy', $depto))
            ->assertRedirect(route('departments.index'))
            ->assertSessionHas('error', trans('departments.cannot_delete_linked'));

        // Un jefe con subordinados no puede eliminarse físicamente (restrictOnDelete)
        $this->actingAs($admin)
            ->delete(route('employees.destroy', $jefe))
            ->assertRedirect(route('employees.index'))
            ->assertSessionHas('error', trans('employees.cannot_delete_linked'));

        // El subordinado sin registros hijos sí puede eliminarse físicamente
        $this->actingAs($admin)
            ->delete(route('employees.destroy', $subordinado))
            ->assertRedirect(route('employees.index'))
            ->assertSessionHas('success', trans('employees.deleted'));

        $this->assertDatabaseMissing('employees', ['id' => $subordinado->id]);
    }
}
