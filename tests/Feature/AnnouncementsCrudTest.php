<?php

namespace Tests\Feature;

use App\Enums\AnnouncementLevel;
use App\Enums\UserStatus;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Database\Seeders\CompanySeeder;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\DocumentSeriesSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\WorkScheduleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AnnouncementsCrudTest extends TestCase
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
            DocumentSeriesSeeder::class,
        ]);
    }

    #[Test]
    public function usuario_sin_permisos_recibe_403_y_modulo_hr_controla_acceso_a_comunicados(): void
    {
        $sinPermiso = User::factory()->create(['username' => 'opercom1', 'status' => UserStatus::Activo]);
        $this->actingAs($sinPermiso)->get(route('announcements.index'))->assertForbidden();

        $admin = User::factory()->create(['username' => 'admcom01', 'status' => UserStatus::Activo]);
        $admin->assignRole('Administrador');

        $company = Company::current();
        $this->assertNotNull($company);

        Announcement::factory()->create([
            'company_id' => $company->id,
            'title' => 'Aviso Corporativo Visible',
            'published_at' => today()->format('Y-m-d'),
        ]);

        $this->actingAs($admin)
            ->get(route('announcements.index'))
            ->assertOk()
            ->assertSee('Aviso Corporativo Visible');

        // El Dashboard permanece limpio sin incrustar comunicados
        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Aviso Corporativo Visible');

        // Desactivar hr bloquea /announcements con 404 y lo oculta del menú
        $modules = $company->normalizedModules();
        $modules['hr'] = false;
        $company->update(['enabled_modules' => $modules]);

        $this->actingAs($admin)->get(route('announcements.index'))->assertNotFound();
    }

    #[Test]
    public function permite_crud_de_comunicados_y_filtra_vigencia_y_sucursal_para_colaboradores(): void
    {
        $company = Company::current();
        $this->assertNotNull($company);
        $sucursalMatriz = Branch::query()->where('company_id', $company->id)->firstOrFail();
        $sucursalNorte = Branch::factory()->create([
            'company_id' => $company->id,
            'code' => 'NTE_COM',
            'name' => 'Sucursal Norte Comunicados',
            'is_main' => false,
            'is_active' => true,
        ]);

        $admin = User::factory()->create(['username' => 'admcom02', 'status' => UserStatus::Activo]);
        $admin->assignRole('Administrador');

        // Publicar comunicado general urgente fijado
        $this->actingAs($admin)
            ->post(route('announcements.store'), [
                '_modal' => 'create-announcement',
                'title' => '  Mantenimiento General de Red  ',
                'body' => 'El sábado a las 20:00 hrs habrá ventana de mantenimiento.',
                'level' => AnnouncementLevel::Urgente->value,
                'branch_id' => '',
                'published_at' => today()->format('Y-m-d'),
                'expires_at' => today()->addDays(5)->format('Y-m-d'),
                'is_pinned' => '1',
                'is_active' => '1',
            ])
            ->assertRedirect(route('announcements.index'))
            ->assertSessionHas('success', trans('announcements.created'));

        $avisoGeneral = Announcement::query()->where('title', 'Mantenimiento General de Red')->firstOrFail();
        $this->assertTrue($avisoGeneral->is_pinned);

        // Comunicado vencido, comunicado programado a futuro y comunicado exclusivo de Sucursal Norte
        Announcement::factory()->create([
            'company_id' => $company->id,
            'title' => 'Aviso Ya Vencido',
            'published_at' => today()->subDays(10)->format('Y-m-d'),
            'expires_at' => today()->subDay()->format('Y-m-d'),
        ]);

        Announcement::factory()->create([
            'company_id' => $company->id,
            'title' => 'Aviso Programado Futuro',
            'published_at' => today()->addDays(3)->format('Y-m-d'),
        ]);

        Announcement::factory()->create([
            'company_id' => $company->id,
            'branch_id' => $sucursalNorte->id,
            'title' => 'Inventario Exclusivo Sucursal Norte',
            'published_at' => today()->format('Y-m-d'),
        ]);

        // Un colaborador con solo announcements.view asignado a Matriz solo ve el vigente general
        $rolLector = Role::create(['name' => 'LectorComunicados', 'guard_name' => 'web']);
        $rolLector->givePermissionTo(['announcements.view']);

        $lectorMatriz = User::factory()->create(['username' => 'lecmat01', 'status' => UserStatus::Activo]);
        $lectorMatriz->assignRole($rolLector);
        $lectorMatriz->branches()->attach($sucursalMatriz->id, ['is_default' => true]);

        $this->actingAs($lectorMatriz)
            ->get(route('announcements.index'))
            ->assertOk()
            ->assertSee('Mantenimiento General de Red')
            ->assertDontSee('Aviso Ya Vencido')
            ->assertDontSee('Aviso Programado Futuro')
            ->assertDontSee('Inventario Exclusivo Sucursal Norte');

        // Un colaborador asignado a Sucursal Norte sí ve tanto el general como el de su sucursal
        $lectorNorte = User::factory()->create(['username' => 'lecnt02', 'status' => UserStatus::Activo]);
        $lectorNorte->assignRole($rolLector);
        $lectorNorte->branches()->attach($sucursalNorte->id, ['is_default' => true]);

        $this->actingAs($lectorNorte)
            ->get(route('announcements.index'))
            ->assertOk()
            ->assertSee('Mantenimiento General de Red')
            ->assertSee('Inventario Exclusivo Sucursal Norte')
            ->assertDontSee('Aviso Ya Vencido');

        // El administrador puede editar y eliminar
        $this->actingAs($admin)
            ->put(route('announcements.update', $avisoGeneral), [
                '_modal' => 'edit-announcement',
                'title' => 'Mantenimiento General Actualizado',
                'body' => 'Nuevo horario 22:00 hrs.',
                'level' => AnnouncementLevel::Importante->value,
                'branch_id' => '',
                'published_at' => today()->format('Y-m-d'),
                'expires_at' => '',
                'is_pinned' => '0',
                'is_active' => '1',
            ])
            ->assertRedirect(route('announcements.index'))
            ->assertSessionHas('success', trans('announcements.updated'));

        $this->assertSame('Mantenimiento General Actualizado', $avisoGeneral->fresh()->title);

        $this->actingAs($admin)
            ->delete(route('announcements.destroy', $avisoGeneral))
            ->assertRedirect(route('announcements.index'))
            ->assertSessionHas('success', trans('announcements.deleted'));
    }
}
