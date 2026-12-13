<?php

namespace Tests\Feature;

use App\Enums\SystemModule;
use App\Enums\UserStatus;
use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Database\Seeders\CompanySeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BranchesAndContextTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleAndPermissionSeeder::class,
            CompanySeeder::class,
            BranchSeeder::class,
        ]);
    }

    #[Test]
    public function usuario_sin_permisos_recibe_403_en_sucursales(): void
    {
        $usuario = User::factory()->create([
            'username' => 'operbr01',
            'status' => UserStatus::Activo,
        ]);

        $this->actingAs($usuario)
            ->get(route('branches.index'))
            ->assertForbidden();
    }

    #[Test]
    public function permite_crud_de_sucursales_claves_erp_por_empresa_matriz_unica_y_borrado_protegido(): void
    {
        $admin = User::factory()->create([
            'username' => 'adminbr1',
            'status' => UserStatus::Activo,
        ]);
        $admin->assignRole('Administrador');

        $empresa1 = Company::current();
        $this->assertNotNull($empresa1);
        $matrizInicial = Branch::query()->where('company_id', $empresa1->id)->where('code', 'MATRIZ')->firstOrFail();

        $empresa2 = Company::factory()->create([
            'code' => 'EMP02',
            'trade_name' => 'Filial Sureste',
        ]);

        // Crear nueva sucursal en Empresa 1 marcándola como nueva Matriz
        $this->actingAs($admin)
            ->post(route('branches.store'), [
                '_modal' => 'create-branch',
                'company_id' => $empresa1->id,
                'code' => ' suc_centro ',
                'name' => ' Sucursal Centro ',
                'city' => 'Mérida',
                'state' => 'Yucatán',
                'is_main' => '1',
                'is_active' => '1',
            ])
            ->assertRedirect(route('branches.index'))
            ->assertSessionHas('success', trans('branches.created'));

        $nuevaMatriz = Branch::query()->where('company_id', $empresa1->id)->where('code', 'SUC_CENTRO')->firstOrFail();
        $this->assertTrue($nuevaMatriz->is_main);
        $this->assertFalse($matrizInicial->fresh()->is_main);

        // La misma clave ERP "MATRIZ" sí puede usarse en otra empresa (EMP02), pero no repetirse en EMP01
        $this->actingAs($admin)
            ->post(route('branches.store'), [
                'company_id' => $empresa2->id,
                'code' => 'MATRIZ',
                'name' => 'Matriz Filial',
                'is_main' => '1',
                'is_active' => '1',
            ])
            ->assertRedirect(route('branches.index'));

        $this->assertDatabaseHas('branches', [
            'company_id' => $empresa2->id,
            'code' => 'MATRIZ',
        ]);

        $this->actingAs($admin)
            ->from(route('branches.index'))
            ->post(route('branches.store'), [
                'company_id' => $empresa1->id,
                'code' => 'MATRIZ',
                'name' => 'Duplicada',
                'is_active' => '1',
            ])
            ->assertRedirect(route('branches.index'))
            ->assertSessionHasErrors(['code']);

        // Una empresa con sucursales no puede eliminarse físicamente
        $this->actingAs($admin)
            ->delete(route('companies.destroy', $empresa2))
            ->assertRedirect(route('companies.index'))
            ->assertSessionHas('error', trans('companies.cannot_delete_linked'));

        // Una sucursal con usuarios asignados no puede eliminarse físicamente
        $nuevaMatriz->users()->attach($admin->id, ['is_default' => true]);

        $this->actingAs($admin)
            ->delete(route('branches.destroy', $nuevaMatriz))
            ->assertRedirect(route('branches.index'))
            ->assertSessionHas('error', trans('branches.cannot_delete_linked'));

        // Una sucursal vacía sí puede eliminarse físicamente
        $sucursalFilial = Branch::query()->where('company_id', $empresa2->id)->firstOrFail();
        $this->actingAs($admin)
            ->delete(route('branches.destroy', $sucursalFilial))
            ->assertRedirect(route('branches.index'))
            ->assertSessionHas('success', trans('branches.deleted'));

        $this->assertDatabaseMissing('branches', ['id' => $sucursalFilial->id]);
    }

    #[Test]
    public function contexto_hibrido_en_topbar_muestra_etiqueta_con_una_sucursal_y_selector_con_varias(): void
    {
        $empresa1 = Company::current();
        $this->assertNotNull($empresa1);
        $sucursal1 = Branch::query()->where('company_id', $empresa1->id)->firstOrFail();

        $empresa2 = Company::factory()->create([
            'code' => 'EMP02',
            'trade_name' => 'Empresa Comercial',
            'enabled_modules' => [
                SystemModule::Hr->value => false,
                SystemModule::Commercial->value => true,
                SystemModule::Treasury->value => false,
                SystemModule::ErpSync->value => false,
            ],
        ]);
        $sucursal2 = Branch::factory()->create([
            'company_id' => $empresa2->id,
            'code' => 'SUC_NORTE',
            'name' => 'Sucursal Norte',
        ]);
        $sucursalNoAsignada = Branch::factory()->create([
            'company_id' => $empresa1->id,
            'code' => 'SUC_SUR',
            'name' => 'Sucursal Sur',
        ]);

        // Caso 1: Usuario con 1 sola sucursal ve etiqueta fija y NO ve botón desplegable
        $operadorUna = User::factory()->create([
            'username' => 'opuna01',
            'status' => UserStatus::Activo,
        ]);
        $operadorUna->branches()->attach($sucursal1->id, ['is_default' => true]);

        $this->actingAs($operadorUna)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee($sucursal1->name)
            ->assertDontSee('Cambiar sucursal activa')
            ->assertSessionHas('active_branch_id', $sucursal1->id);

        // No puede cambiarse por POST a una sucursal que no tiene asignada
        $this->actingAs($operadorUna)
            ->post(route('branch-context.switch'), ['branch_id' => $sucursalNoAsignada->id])
            ->assertForbidden();

        // Caso 2: Supervisora con 2 sucursales inicia en su predeterminada y ve el desplegable
        $supervisora = User::factory()->create([
            'username' => 'supdos01',
            'status' => UserStatus::Activo,
        ]);
        $supervisora->branches()->attach([
            $sucursal1->id => ['is_default' => false],
            $sucursal2->id => ['is_default' => true],
        ]);

        $this->actingAs($supervisora)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Cambiar sucursal activa')
            ->assertSee('hidden sm:inline', false)
            ->assertSee('Sucursal Norte')
            ->assertSessionHas('active_branch_id', $sucursal2->id)
            ->assertSessionHas('active_company_id', $empresa2->id);

        // Como su sucursal activa pertenece a EMP02, Company::current() sincroniza sus módulos activos
        $this->assertTrue(Company::isModuleActive(SystemModule::Commercial));
        $this->assertFalse(Company::isModuleActive(SystemModule::Hr));

        // Al cambiar de sucursal activa hacia Sucursal Matriz (EMP01), cambia también el contexto de empresa
        $this->actingAs($supervisora)
            ->from('/dashboard')
            ->post(route('branch-context.switch'), ['branch_id' => $sucursal1->id])
            ->assertRedirect('/dashboard')
            ->assertSessionHas('active_branch_id', $sucursal1->id)
            ->assertSessionHas('active_company_id', $empresa1->id);

        $this->assertTrue(Company::isModuleActive(SystemModule::Hr));
        $this->assertFalse(Company::isModuleActive(SystemModule::Commercial));
    }

    #[Test]
    public function modulo_usuarios_asigna_sucursales_y_respeta_alcance_de_supervisor_limitado(): void
    {
        $empresa = Company::current();
        $this->assertNotNull($empresa);

        $matriz = Branch::query()->where('company_id', $empresa->id)->firstOrFail();
        $norte = Branch::factory()->create([
            'company_id' => $empresa->id,
            'code' => 'NORTE',
            'name' => 'Sucursal Norte',
        ]);

        $rolSupervisor = Role::create(['name' => 'SupervisorSucursal', 'guard_name' => 'web']);
        $rolSupervisor->givePermissionTo(['users.view', 'users.create', 'users.edit']);

        $rolCajero = Role::create(['name' => 'CajeroSucursal', 'guard_name' => 'web']);
        $rolCajero->givePermissionTo(['users.view']);

        $supervisor = User::factory()->create([
            'username' => 'supnorte',
            'status' => UserStatus::Activo,
        ]);
        $supervisor->assignRole($rolSupervisor);
        $supervisor->branches()->attach($norte->id, ['is_default' => true]);

        // El supervisor NO tiene branches.edit ni acceso a Matriz -> no puede asignar Matriz
        $this->actingAs($supervisor)
            ->from(route('users.index'))
            ->post(route('users.store'), [
                'name' => 'Cajero Intento',
                'username' => 'cajint01',
                'email' => 'cajint01@prueba.local',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'status' => UserStatus::Activo->value,
                'role' => $rolCajero->name,
                'branches' => [$matriz->id],
                'default_branch_id' => $matriz->id,
            ])
            ->assertRedirect(route('users.index'))
            ->assertSessionHasErrors(['branches']);

        // Sí puede crear usuario asignándolo a su propia sucursal (Norte)
        $this->actingAs($supervisor)
            ->post(route('users.store'), [
                'name' => 'Cajero Norte',
                'username' => 'cajnor01',
                'email' => 'cajnor01@prueba.local',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'status' => UserStatus::Activo->value,
                'role' => $rolCajero->name,
                'branches' => [$norte->id],
                'default_branch_id' => $norte->id,
            ])
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success', trans('users.created'));

        $admin = User::factory()->create([
            'username' => 'adminusrb',
            'status' => UserStatus::Activo,
        ]);
        $admin->assignRole('Administrador');

        $this->actingAs($admin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertDontSee('@js(', false)
            ->assertSee('Sucursales con acceso (agrupadas por empresa)')
            ->assertSee('Marcar todas')
            ->assertSee('toggleCompany', false);

        $cajero = User::query()->where('username', 'cajnor01')->firstOrFail();
        $this->assertDatabaseHas('branch_user', [
            'user_id' => $cajero->id,
            'branch_id' => $norte->id,
            'is_default' => true,
        ]);
    }
}
