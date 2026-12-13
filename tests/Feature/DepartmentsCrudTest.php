<?php

namespace Tests\Feature;

use App\Enums\UserStatus;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Department;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Database\Seeders\CompanySeeder;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DepartmentsCrudTest extends TestCase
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
    public function usuario_sin_permisos_recibe_403_en_departamentos(): void
    {
        $usuario = User::factory()->create([
            'username' => 'operdep1',
            'status' => UserStatus::Activo,
        ]);

        $this->actingAs($usuario)
            ->get(route('departments.index'))
            ->assertForbidden();
    }

    #[Test]
    public function permite_crud_de_departamentos_generales_y_por_sucursal_validando_empresa(): void
    {
        $admin = User::factory()->create([
            'username' => 'admindep',
            'status' => UserStatus::Activo,
        ]);
        $admin->assignRole('Administrador');

        $empresa1 = Company::current();
        $this->assertNotNull($empresa1);
        $sucursal1 = Branch::query()->where('company_id', $empresa1->id)->firstOrFail();

        $empresa2 = Company::factory()->create([
            'code' => 'EMP02',
            'trade_name' => 'Filial Norte',
        ]);
        $sucursal2 = Branch::factory()->create([
            'company_id' => $empresa2->id,
            'code' => 'SUC_N2',
            'name' => 'Sucursal Filial',
        ]);

        // Crear departamento vinculado a sucursal de la misma empresa
        $this->actingAs($admin)
            ->post(route('departments.store'), [
                '_modal' => 'create-department',
                'company_id' => $empresa1->id,
                'branch_id' => $sucursal1->id,
                'code' => ' alm_mat ',
                'name' => ' Almacén Matriz ',
                'description' => 'Bodega central',
                'is_active' => '1',
            ])
            ->assertRedirect(route('departments.index'))
            ->assertSessionHas('success', trans('departments.created'));

        $depto = Department::query()->where('company_id', $empresa1->id)->where('code', 'ALM_MAT')->firstOrFail();
        $this->assertSame($sucursal1->id, $depto->branch_id);

        // Rechaza vincular un departamento de EMP01 con una sucursal que pertenece a EMP02
        $this->actingAs($admin)
            ->from(route('departments.index'))
            ->post(route('departments.store'), [
                'company_id' => $empresa1->id,
                'branch_id' => $sucursal2->id,
                'code' => 'INVALIDO',
                'name' => 'Cruce Inválido',
                'is_active' => '1',
            ])
            ->assertRedirect(route('departments.index'))
            ->assertSessionHasErrors(['branch_id']);

        // Permite usar la misma clave ERP "ADM" en EMP02, pero impide duplicarla en EMP01
        $this->actingAs($admin)
            ->post(route('departments.store'), [
                'company_id' => $empresa2->id,
                'branch_id' => '',
                'code' => 'ADM',
                'name' => 'Administración Filial',
                'is_active' => '1',
            ])
            ->assertRedirect(route('departments.index'));

        $this->assertDatabaseHas('departments', [
            'company_id' => $empresa2->id,
            'code' => 'ADM',
            'branch_id' => null,
        ]);

        // Búsqueda insensible a mayúsculas
        $this->actingAs($admin)
            ->get(route('departments.index', ['search' => 'bodega']))
            ->assertOk()
            ->assertDontSee('@js(', false)
            ->assertSee('ALM_MAT')
            ->assertSee('Almacén Matriz');

        // Una sucursal que ya tiene departamentos vinculados no puede eliminarse físicamente
        $this->actingAs($admin)
            ->delete(route('branches.destroy', $sucursal1))
            ->assertRedirect(route('branches.index'))
            ->assertSessionHas('error', trans('branches.cannot_delete_linked'));

        // Actualizar departamento para volverlo general de toda la empresa (branch_id null)
        $this->actingAs($admin)
            ->put(route('departments.update', $depto), [
                'company_id' => $empresa1->id,
                'branch_id' => '',
                'code' => 'ALM_GEN',
                'name' => 'Almacén General',
                'description' => 'Cobertura global',
                'is_active' => '0',
            ])
            ->assertRedirect(route('departments.index'))
            ->assertSessionHas('success', trans('departments.updated'));

        $depto->refresh();
        $this->assertNull($depto->branch_id);
        $this->assertSame('ALM_GEN', $depto->code);
        $this->assertFalse($depto->is_active);

        // Eliminar departamento vacío funciona
        $this->actingAs($admin)
            ->delete(route('departments.destroy', $depto))
            ->assertRedirect(route('departments.index'))
            ->assertSessionHas('success', trans('departments.deleted'));

        $this->assertDatabaseMissing('departments', ['id' => $depto->id]);
    }

    #[Test]
    public function impide_eliminar_departamento_con_registros_hijos_y_seeder_es_idempotente(): void
    {
        $admin = User::factory()->create([
            'username' => 'admindp2',
            'status' => UserStatus::Activo,
        ]);
        $admin->assignRole('Administrador');

        $conteoInicial = Department::query()->count();
        $this->seed(DepartmentSeeder::class);
        $this->assertSame($conteoInicial, Department::query()->count());

        $depto = Department::query()->firstOrFail();

        Schema::create('_test_dept_links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('department_id')->constrained('departments')->restrictOnDelete();
        });

        try {
            DB::table('_test_dept_links')->insert(['department_id' => $depto->id]);

            $this->actingAs($admin)
                ->delete(route('departments.destroy', $depto))
                ->assertRedirect(route('departments.index'))
                ->assertSessionHas('error', trans('departments.cannot_delete_linked'));

            $this->assertDatabaseHas('departments', ['id' => $depto->id]);
        } finally {
            Schema::dropIfExists('_test_dept_links');
        }
    }
}
