<?php

namespace Tests\Feature;

use App\Enums\UserStatus;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AppShellLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    #[Test]
    public function el_sidebar_muestra_el_subnivel_de_seguridad_y_soporta_modo_riel_de_iconos(): void
    {
        $usuarioBasico = User::factory()->create([
            'username' => 'operador1',
            'status' => UserStatus::Activo,
        ]);

        $this->actingAs($usuarioBasico)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Seguridad y Acceso')
            ->assertDontSee(route('users.index'))
            ->assertDontSee(route('roles.index'));

        $admin = User::factory()->create([
            'username' => 'adminlay',
            'status' => UserStatus::Activo,
        ]);
        $admin->assignRole('Administrador');

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('lg:w-[4.5rem]', false)
            ->assertSee('Seguridad y Acceso')
            ->assertSee(route('users.index'))
            ->assertSee(route('roles.index'));
    }

    #[Test]
    public function las_vistas_renderizan_breadcrumbs_con_vinculos_iconos_de_accion_y_toast_global(): void
    {
        $admin = User::factory()->create([
            'username' => 'admintst',
            'status' => UserStatus::Activo,
        ]);
        $admin->assignRole('Administrador');

        $otroUsuario = User::factory()->create([
            'username' => 'emplead01',
            'name' => 'Empleado Prueba',
            'status' => UserStatus::Activo,
        ]);

        $this->actingAs($admin)
            ->withSession(['success' => 'Operación completada correctamente.'])
            ->get('/users?search=Empleado')
            ->assertOk()
            ->assertDontSee('@js(', false)
            ->assertSee('aria-label="Breadcrumb"', false)
            ->assertSee('href="'.route('dashboard').'"', false)
            ->assertSee('href="'.route('users.index').'"', false)
            ->assertSee('aria-label="Editar usuario"', false)
            ->assertSee('aria-label="Eliminar usuario"', false)
            ->assertSee('openEdit(JSON.parse(', false)
            ->assertSee('openDelete(JSON.parse(', false)
            ->assertSee('Operación completada correctamente.');

        $this->actingAs($admin)
            ->get('/roles')
            ->assertOk()
            ->assertDontSee('@js(', false)
            ->assertSee('openEdit(JSON.parse(', false)
            ->assertSee('openDelete(JSON.parse(', false);

        $this->assertNotNull($otroUsuario->id);
    }

    #[Test]
    public function los_listados_incluyen_table_skeleton_spinners_de_carga_y_empty_state_contextual(): void
    {
        $admin = User::factory()->create([
            'username' => 'adminux1',
            'status' => UserStatus::Activo,
        ]);
        $admin->assignRole('Administrador');

        $this->actingAs($admin)
            ->get('/users?search=TerminoInexistente999')
            ->assertOk()
            ->assertSee('aria-label="Cargando registros..."', false)
            ->assertSee('tableLoading', false)
            ->assertSee('group-data-[loading=true]:inline-block', false)
            ->assertSee('Sin resultados para tu búsqueda')
            ->assertSee('Limpiar búsqueda');

        $this->actingAs($admin)
            ->get('/roles?search=RolInexistente999')
            ->assertOk()
            ->assertSee('aria-label="Cargando registros..."', false)
            ->assertSee('tableLoading', false)
            ->assertSee('group-data-[loading=true]:inline-block', false)
            ->assertSee('Sin resultados para tu búsqueda')
            ->assertSee('Limpiar búsqueda');
    }

    #[Test]
    public function los_layouts_incluyen_inicializacion_sin_parpadeo_y_selector_de_modo_oscuro(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee("localStorage.getItem('theme')", false)
            ->assertSee('Cambiar a modo oscuro')
            ->assertSee('dark:bg-gray-950', false);

        $usuario = User::factory()->create([
            'username' => 'operdark1',
            'status' => UserStatus::Activo,
        ]);

        $this->actingAs($usuario)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee("localStorage.getItem('theme')", false)
            ->assertSee('Cambiar a modo oscuro')
            ->assertSee('theme-changed', false)
            ->assertSee('dark:bg-gray-900', false);
    }
}
