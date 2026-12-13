<?php

namespace Tests\Feature;

use App\Enums\SystemModule;
use App\Enums\UserStatus;
use App\Models\Company;
use App\Models\User;
use Database\Seeders\CompanySeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CompanyAndModulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleAndPermissionSeeder::class,
            CompanySeeder::class,
        ]);

        Route::middleware(['web', 'module:hr'])->get('/_test/modulo-hr', fn () => response('HR_OK'));
        Route::middleware(['web', 'module:commercial'])->get('/_test/modulo-comercial', fn () => response('COMERCIAL_OK'));
        Route::middleware(['web', 'module:hr,erp_sync'])->get('/_test/modulo-combinado', fn () => response('COMBINADO_OK'));
    }

    #[Test]
    public function usuario_sin_permisos_recibe_403_y_solo_lectura_no_puede_crear_editar_ni_eliminar(): void
    {
        $company = Company::current();
        $this->assertNotNull($company);

        $sinPermisos = User::factory()->create([
            'username' => 'sinperm1',
            'status' => UserStatus::Activo,
        ]);

        $this->actingAs($sinPermisos)
            ->get(route('companies.index'))
            ->assertForbidden();

        $rolConsulta = Role::create(['name' => 'ConsultaEmpresas', 'guard_name' => 'web']);
        $rolConsulta->givePermissionTo(['companies.view']);

        $lector = User::factory()->create([
            'username' => 'lector01',
            'status' => UserStatus::Activo,
        ]);
        $lector->assignRole($rolConsulta);

        $this->actingAs($lector)
            ->get(route('companies.index'))
            ->assertOk()
            ->assertSee('Empresas')
            ->assertSee($company->code)
            ->assertDontSee('Nueva empresa')
            ->assertDontSee('openDelete(JSON.parse(', false);

        $this->actingAs($lector)
            ->get(route('companies.edit', $company))
            ->assertOk()
            ->assertDontSee('Guardar datos de empresa')
            ->assertDontSee('Guardar módulos activos');

        $this->actingAs($lector)
            ->post(route('companies.store'), [
                'code' => 'EMP02',
                'legal_name' => 'Nueva S.A.',
                'trade_name' => 'Nueva',
                'currency_code' => 'MXN',
                'timezone' => 'America/Mexico_City',
                'is_active' => '1',
            ])
            ->assertForbidden();

        $this->actingAs($lector)
            ->put(route('companies.update', $company), [
                'code' => 'EMP99',
                'legal_name' => 'Intento S.A.',
                'trade_name' => 'Intento',
                'currency_code' => 'MXN',
                'timezone' => 'America/Mexico_City',
                'is_active' => '1',
            ])
            ->assertForbidden();

        $this->actingAs($lector)
            ->put(route('companies.modules.update', $company), [
                'modules' => ['commercial'],
            ])
            ->assertForbidden();

        $this->actingAs($lector)
            ->delete(route('companies.destroy', $company))
            ->assertForbidden();
    }

    #[Test]
    public function permite_crear_buscar_editar_con_selector_de_forma_de_pago_y_eliminar_empresa_vacia(): void
    {
        $admin = User::factory()->create([
            'username' => 'adminemp',
            'status' => UserStatus::Activo,
        ]);
        $admin->assignRole('Administrador');

        // Crear segunda empresa desde el modal
        $this->actingAs($admin)
            ->post(route('companies.store'), [
                '_modal' => 'create-company',
                'code' => '  emp_norte02 ',
                'legal_name' => '  Distribuidora del Norte S.A. de C.V.  ',
                'trade_name' => '  Grupo Norte  ',
                'tax_id' => '  dno210510xy1 ',
                'currency_code' => 'usd',
                'timezone' => 'America/Monterrey',
                'default_payment_method' => 'Transferencia',
                'default_treasury_account_code' => ' cta_usd01 ',
                'is_active' => '1',
            ])
            ->assertRedirect(route('companies.index'))
            ->assertSessionHas('success', trans('companies.created'));

        $nueva = Company::query()->where('code', 'EMP_NORTE02')->first();
        $this->assertNotNull($nueva);
        $this->assertSame('DNO210510XY1', $nueva->tax_id);
        $this->assertSame('USD', $nueva->currency_code);
        $this->assertSame('Transferencia', $nueva->default_payment_method);
        $this->assertSame('CTA_USD01', $nueva->default_treasury_account_code);
        $this->assertSame($admin->id, $nueva->created_by);

        // Búsqueda insensible a mayúsculas en el listado
        $this->actingAs($admin)
            ->get(route('companies.index', ['search' => 'norte']))
            ->assertOk()
            ->assertDontSee('@js(', false)
            ->assertSee('EMP_NORTE02')
            ->assertSee('Grupo Norte')
            ->assertDontSee('EMP01');

        // Ficha de edición renderiza <select name="default_payment_method"> compatible con móvil (sin <datalist>)
        $this->actingAs($admin)
            ->get(route('companies.edit', $nueva))
            ->assertOk()
            ->assertSee('<select', false)
            ->assertSee('name="default_payment_method"', false)
            ->assertDontSee('<datalist', false);

        // Actualizar ficha completa y cambiar estatus a Inactiva
        $this->actingAs($admin)
            ->put(route('companies.update', $nueva), [
                'code' => 'EMP_NORTE02',
                'legal_name' => 'Distribuidora del Norte S.A. de C.V.',
                'trade_name' => 'Grupo Norte Editado',
                'tax_id' => 'DNO210510XY1',
                'email' => 'CONTACTO@NORTE.MX',
                'phone' => '8180000000',
                'address' => 'Av. Constitución 500, Monterrey',
                'currency_code' => 'MXN',
                'timezone' => 'America/Monterrey',
                'default_payment_method' => 'Efectivo',
                'default_treasury_account_code' => 'CAJA01',
                'is_active' => '0',
            ])
            ->assertRedirect(route('companies.edit', $nueva))
            ->assertSessionHas('success', trans('companies.updated'));

        $nueva->refresh();
        $this->assertFalse($nueva->is_active);
        $this->assertSame('Efectivo', $nueva->default_payment_method);
        $this->assertSame('contacto@norte.mx', $nueva->email);

        // Eliminar empresa vacía libera la clave ERP
        $this->actingAs($admin)
            ->delete(route('companies.destroy', $nueva))
            ->assertRedirect(route('companies.index'))
            ->assertSessionHas('success', trans('companies.deleted'));

        $this->assertDatabaseMissing('companies', ['id' => $nueva->id]);
    }

    #[Test]
    public function impide_eliminar_una_empresa_con_registros_hijos_vinculados_e_invita_a_desactivarla(): void
    {
        $admin = User::factory()->create([
            'username' => 'admindel',
            'status' => UserStatus::Activo,
        ]);
        $admin->assignRole('Administrador');

        $empresaConMovimientos = Company::factory()->create([
            'code' => 'EMP_LINK',
        ]);

        // Simulamos una tabla hija con llave foránea restrictOnDelete (como branches / movimientos)
        Schema::create('_test_company_links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
        });

        try {
            DB::table('_test_company_links')->insert(['company_id' => $empresaConMovimientos->id]);

            $this->actingAs($admin)
                ->delete(route('companies.destroy', $empresaConMovimientos))
                ->assertRedirect(route('companies.index'))
                ->assertSessionHas('error', trans('companies.cannot_delete_linked'));

            $this->assertDatabaseHas('companies', ['id' => $empresaConMovimientos->id]);
        } finally {
            Schema::dropIfExists('_test_company_links');
        }
    }

    #[Test]
    public function valida_formato_de_rfc_y_claves_erp_en_empresa(): void
    {
        $admin = User::factory()->create([
            'username' => 'adminval',
            'status' => UserStatus::Activo,
        ]);
        $admin->assignRole('Administrador');

        $company = Company::current();
        $this->assertNotNull($company);

        $this->actingAs($admin)
            ->from(route('companies.edit', $company))
            ->put(route('companies.update', $company), [
                'code' => 'CLAVE CON ESPACIOS',
                'legal_name' => 'Empresa Prueba',
                'trade_name' => 'Prueba',
                'tax_id' => 'RFC-INVALIDO',
                'currency_code' => 'MXN',
                'timezone' => 'America/Mexico_City',
                'default_payment_method' => 'FormaInexistente',
                'default_treasury_account_code' => 'CTA INVALIDA!',
                'is_active' => '1',
            ])
            ->assertRedirect(route('companies.edit', $company))
            ->assertSessionHasErrors(['code', 'tax_id', 'default_payment_method', 'default_treasury_account_code']);
    }

    #[Test]
    public function el_motor_de_modulos_controla_el_middleware_y_la_directiva_blade_en_caliente(): void
    {
        $admin = User::factory()->create([
            'username' => 'adminmod',
            'status' => UserStatus::Activo,
        ]);
        $admin->assignRole('Administrador');

        $company = Company::current();
        $this->assertNotNull($company);

        $this->get('/_test/modulo-hr')->assertOk()->assertSee('HR_OK');
        $this->get('/_test/modulo-comercial')->assertNotFound();
        $this->get('/_test/modulo-combinado')->assertNotFound();

        $this->assertSame('SI', trim(Blade::render("@module('hr') SI @else NO @endmodule")));
        $this->assertSame('NO', trim(Blade::render("@module('commercial') SI @else NO @endmodule")));

        $this->actingAs($admin)
            ->put(route('companies.modules.update', $company), [
                'modules' => [
                    SystemModule::Commercial->value,
                    SystemModule::ErpSync->value,
                ],
            ])
            ->assertRedirect(route('companies.edit', $company))
            ->assertSessionHas('success', trans('companies.modules_updated'));

        $this->get('/_test/modulo-hr')->assertNotFound();
        $this->get('/_test/modulo-comercial')->assertOk()->assertSee('COMERCIAL_OK');
        $this->get('/_test/modulo-combinado')->assertNotFound();

        $this->assertSame('NO', trim(Blade::render("@module('hr') SI @else NO @endmodule")));
        $this->assertSame('SI', trim(Blade::render("@module('commercial') SI @else NO @endmodule")));
    }

    #[Test]
    public function el_seeder_de_empresa_es_idempotente_y_protege_auditoria_ante_eliminacion_de_usuario(): void
    {
        $superAdmin = User::role('SuperAdmin')->firstOrFail();

        $editor = User::factory()->create([
            'username' => 'editoremp',
            'status' => UserStatus::Activo,
        ]);
        $editor->assignRole('Administrador');

        $company = Company::current();
        $this->assertNotNull($company);

        $this->actingAs($editor)
            ->put(route('companies.modules.update', $company), [
                'modules' => ['treasury'],
            ])
            ->assertRedirect(route('companies.edit', $company));

        $this->seed(CompanySeeder::class);

        $this->assertSame(1, Company::query()->count());
        $this->assertTrue(Company::isModuleActive(SystemModule::Treasury));
        $this->assertFalse(Company::isModuleActive(SystemModule::Hr));

        $this->actingAs($superAdmin)
            ->delete(route('users.destroy', $editor))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('error', trans('users.cannot_delete_linked'));

        $this->assertDatabaseHas('users', ['id' => $editor->id]);
    }
}
