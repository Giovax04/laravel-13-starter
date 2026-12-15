<?php

namespace Tests\Feature;

use App\Contracts\Approvable;
use App\Enums\ApprovalStatus;
use App\Enums\EmployeeStatus;
use App\Enums\EmployeeType;
use App\Enums\UserStatus;
use App\Models\ApprovalRequest;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Support\PrivilegeGuard;
use Database\Seeders\BranchSeeder;
use Database\Seeders\CompanySeeder;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

#[Fillable(['state', 'last_note'])]
class DummyApprovableDocument extends Model implements Approvable
{
    protected $table = 'dummy_approvable_documents';

    public function onApprovalApproved(ApprovalRequest $approvalRequest): void
    {
        $this->update([
            'state' => 'aprobado',
            'last_note' => $approvalRequest->decision_notes,
        ]);
    }

    public function onApprovalRejected(ApprovalRequest $approvalRequest): void
    {
        $this->update([
            'state' => 'rechazado',
            'last_note' => $approvalRequest->decision_notes,
        ]);
    }

    public function onApprovalCancelled(ApprovalRequest $approvalRequest): void
    {
        $this->update([
            'state' => 'cancelado',
            'last_note' => $approvalRequest->decision_notes,
        ]);
    }
}

class ApprovalRequestsTest extends TestCase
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
    public function usuario_sin_permisos_recibe_403_y_modulo_hr_desactivado_devuelve_404(): void
    {
        $sinPermiso = User::factory()->create([
            'username' => 'operapr1',
            'status' => UserStatus::Activo,
        ]);

        $this->actingAs($sinPermiso)
            ->get(route('approvals.index'))
            ->assertForbidden();

        $admin = User::factory()->create([
            'username' => 'adminapr',
            'status' => UserStatus::Activo,
        ]);
        $admin->assignRole('Administrador');

        $this->actingAs($admin)
            ->get(route('approvals.index'))
            ->assertOk()
            ->assertSee('Bandeja de Aprobaciones');

        // Al desactivar el módulo hr en la empresa activa, la ruta devuelve 404 y desaparece del menú
        $company = Company::current();
        $this->assertNotNull($company);
        $modules = $company->normalizedModules();
        $modules['hr'] = false;
        $company->update(['enabled_modules' => $modules]);

        $this->actingAs($admin)
            ->get(route('approvals.index'))
            ->assertNotFound();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Intranet y RH');
    }

    #[Test]
    public function permite_registrar_solicitud_canalizar_a_jefe_directo_aprobar_y_rechazar_con_motivo(): void
    {
        $company = Company::current();
        $this->assertNotNull($company);
        $branch = Branch::query()->where('company_id', $company->id)->firstOrFail();

        $usuarioJefe = User::factory()->create([
            'name' => 'Laura Directora',
            'username' => 'lauradir',
            'status' => UserStatus::Activo,
        ]);
        $usuarioJefe->assignRole('Administrador');

        $usuarioSolicitante = User::factory()->create([
            'name' => 'Pedro Analista',
            'username' => 'pedroana',
            'status' => UserStatus::Activo,
        ]);
        $rolSolicitante = Role::create(['name' => 'Colaborador', 'guard_name' => 'web']);
        $rolSolicitante->givePermissionTo(['approvals.view', 'approvals.create']);
        $usuarioSolicitante->assignRole($rolSolicitante);

        $empleadoJefe = Employee::factory()->create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'user_id' => $usuarioJefe->id,
            'code' => 'EMPJEF1',
            'type' => EmployeeType::Empleado,
            'status' => EmployeeStatus::Activo,
            'first_name' => 'LAURA',
            'paternal_surname' => 'GÓMEZ',
        ]);

        $empleadoSubordinado = Employee::factory()->create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'user_id' => $usuarioSolicitante->id,
            'manager_id' => $empleadoJefe->id,
            'code' => 'EMPSUB1',
            'type' => EmployeeType::Empleado,
            'status' => EmployeeStatus::Activo,
            'first_name' => 'PEDRO',
            'paternal_surname' => 'SÁNCHEZ',
        ]);

        // 1. El colaborador registra una solicitud sin elegir aprobador explícito; se canaliza a su jefe directo
        $this->actingAs($usuarioSolicitante)
            ->post(route('approvals.store'), [
                '_modal' => 'create-approval',
                'title' => '  Permiso para trámite escolar  ',
                'summary' => 'Salida a las 16:00 hrs del viernes.',
                'employee_id' => $empleadoSubordinado->id,
            ])
            ->assertRedirect(route('approvals.index'))
            ->assertSessionHas('success', trans('approvals.created'));

        $solicitud1 = ApprovalRequest::query()->where('company_id', $company->id)->where('folio', 'APR-00001')->firstOrFail();
        $this->assertSame('Permiso para trámite escolar', $solicitud1->title);
        $this->assertSame($usuarioJefe->id, $solicitud1->assigned_to);
        $this->assertSame($branch->id, $solicitud1->branch_id);
        $this->assertSame(ApprovalStatus::Pendiente, $solicitud1->status);

        // 2. Rechazar sin motivo falla validación
        $this->actingAs($usuarioJefe)
            ->from(route('approvals.index'))
            ->put(route('approvals.decide', $solicitud1), [
                '_modal' => 'decide-approval',
                'decision' => 'reject',
                'decision_notes' => '',
            ])
            ->assertRedirect(route('approvals.index'))
            ->assertSessionHasErrors('decision_notes');

        // 3. Rechazar con motivo actualiza estatus y bitácora
        $this->actingAs($usuarioJefe)
            ->put(route('approvals.decide', $solicitud1), [
                '_modal' => 'decide-approval',
                'decision' => 'reject',
                'decision_notes' => 'Cierre mensual programado ese viernes.',
            ])
            ->assertRedirect(route('approvals.index'))
            ->assertSessionHas('success', trans('approvals.rejected'));

        $solicitud1->refresh();
        $this->assertSame(ApprovalStatus::Rechazada, $solicitud1->status);
        $this->assertSame($usuarioJefe->id, $solicitud1->decided_by);
        $this->assertNotNull($solicitud1->decided_at);
        $this->assertSame('Cierre mensual programado ese viernes.', $solicitud1->decision_notes);

        // 4. Segunda solicitud con folio consecutivo APR-00002 y aprobación exitosa
        $this->actingAs($usuarioSolicitante)
            ->post(route('approvals.store'), [
                '_modal' => 'create-approval',
                'title' => 'Permiso lunes siguiente',
                'employee_id' => $empleadoSubordinado->id,
            ])
            ->assertRedirect(route('approvals.index'));

        $solicitud2 = ApprovalRequest::query()->where('company_id', $company->id)->where('folio', 'APR-00002')->firstOrFail();

        $this->actingAs($usuarioJefe)
            ->put(route('approvals.decide', $solicitud2), [
                '_modal' => 'decide-approval',
                'decision' => 'approve',
                'decision_notes' => 'Autorizado sin inconveniente.',
            ])
            ->assertRedirect(route('approvals.index'))
            ->assertSessionHas('success', trans('approvals.approved'));

        $solicitud2->refresh();
        $this->assertSame(ApprovalStatus::Aprobada, $solicitud2->status);

        // 5. Intentar volver a decidir una solicitud ya procesada devuelve aviso de error sin sobrescribirla
        $this->actingAs($usuarioJefe)
            ->put(route('approvals.decide', $solicitud2), [
                'decision' => 'reject',
                'decision_notes' => 'Intento tardío',
            ])
            ->assertRedirect(route('approvals.index'))
            ->assertSessionHas('error', trans('approvals.already_processed'));

        $this->assertSame(ApprovalStatus::Aprobada, $solicitud2->fresh()->status);
    }

    #[Test]
    public function impide_auto_aprobacion_oculta_superadmin_aisla_visibilidad_y_permite_cancelar_propia(): void
    {
        $company = Company::current();
        $this->assertNotNull($company);

        $superAdmin = User::role(PrivilegeGuard::SUPERADMIN_ROLE)->firstOrFail();

        $supervisor = User::factory()->create([
            'username' => 'supauto1',
            'status' => UserStatus::Activo,
        ]);
        $supervisor->assignRole('Administrador');

        // No permite asignar al SuperAdmin ni auto-asignarse como aprobador
        $this->actingAs($supervisor)
            ->from(route('approvals.index'))
            ->post(route('approvals.store'), [
                '_modal' => 'create-approval',
                'title' => 'Intento asignar superadmin',
                'assigned_to' => $superAdmin->id,
            ])
            ->assertSessionHasErrors('assigned_to');

        $this->actingAs($supervisor)
            ->from(route('approvals.index'))
            ->post(route('approvals.store'), [
                '_modal' => 'create-approval',
                'title' => 'Intento auto asignarme',
                'assigned_to' => $supervisor->id,
            ])
            ->assertSessionHasErrors('assigned_to');

        // Un supervisor con permiso approvals.approve NO puede auto-aprobar su propia solicitud
        $solicitudPropiaSupervisor = ApprovalRequest::factory()->create([
            'company_id' => $company->id,
            'folio' => 'APR-00100',
            'title' => 'Vacaciones propias del supervisor',
            'requested_by' => $supervisor->id,
        ]);

        $this->actingAs($supervisor)
            ->put(route('approvals.decide', $solicitudPropiaSupervisor), [
                'decision' => 'approve',
            ])
            ->assertForbidden();

        // Dos empleados regulares sin approvals.approve no ven ni pueden cancelar las solicitudes ajenas
        $rolBasico = Role::create(['name' => 'EmpleadoBasico', 'guard_name' => 'web']);
        $rolBasico->givePermissionTo(['approvals.view', 'approvals.create']);

        $empleadoA = User::factory()->create(['username' => 'empa001', 'status' => UserStatus::Activo]);
        $empleadoB = User::factory()->create(['username' => 'empb002', 'status' => UserStatus::Activo]);
        $empleadoA->assignRole($rolBasico);
        $empleadoB->assignRole($rolBasico);

        $solicitudA = ApprovalRequest::factory()->create([
            'company_id' => $company->id,
            'folio' => 'APR-00101',
            'title' => 'Solicitud confidencial de Empleado A',
            'requested_by' => $empleadoA->id,
        ]);

        $this->actingAs($empleadoB)
            ->get(route('approvals.index'))
            ->assertOk()
            ->assertDontSee('Solicitud confidencial de Empleado A');

        $this->actingAs($empleadoB)
            ->put(route('approvals.cancel', $solicitudA), [])
            ->assertForbidden();

        // El propio solicitante sí puede cancelar su solicitud mientras siga pendiente
        $this->actingAs($empleadoA)
            ->put(route('approvals.cancel', $solicitudA), [
                'decision_notes' => 'Ya no requiero el permiso.',
            ])
            ->assertRedirect(route('approvals.index'))
            ->assertSessionHas('success', trans('approvals.cancelled'));

        $this->assertSame(ApprovalStatus::Cancelada, $solicitudA->fresh()->status);
    }

    #[Test]
    public function sincroniza_modelos_polimorficos_que_implementan_contrato_approvable(): void
    {
        Schema::create('dummy_approvable_documents', function (Blueprint $table): void {
            $table->id();
            $table->string('state')->default('pendiente');
            $table->string('last_note')->nullable();
            $table->timestamps();
        });

        $company = Company::current();
        $this->assertNotNull($company);

        $solicitante = User::factory()->create(['username' => 'solpoli1', 'status' => UserStatus::Activo]);
        $aprobador = User::factory()->create(['username' => 'aprpoli1', 'status' => UserStatus::Activo]);
        $aprobador->assignRole('Administrador');

        $doc1 = DummyApprovableDocument::create(['state' => 'pendiente']);
        $req1 = ApprovalRequest::openForModel($doc1, [
            'company_id' => $company->id,
            'title' => 'Solicitud polimórfica 1',
            'requested_by' => $solicitante->id,
        ]);

        $req1->approve($aprobador, 'Visto bueno otorgado');
        $this->assertSame('aprobado', $doc1->fresh()->state);
        $this->assertSame('Visto bueno otorgado', $doc1->fresh()->last_note);

        $doc2 = DummyApprovableDocument::create(['state' => 'pendiente']);
        $req2 = ApprovalRequest::openForModel($doc2, [
            'company_id' => $company->id,
            'title' => 'Solicitud polimórfica 2',
            'requested_by' => $solicitante->id,
        ]);

        $req2->reject($aprobador, 'Sin saldo suficiente');
        $this->assertSame('rechazado', $doc2->fresh()->state);
        $this->assertSame('Sin saldo suficiente', $doc2->fresh()->last_note);

        $doc3 = DummyApprovableDocument::create(['state' => 'pendiente']);
        $req3 = ApprovalRequest::openForModel($doc3, [
            'company_id' => $company->id,
            'title' => 'Solicitud polimórfica 3',
            'requested_by' => $solicitante->id,
        ]);

        $req3->cancel($solicitante, 'Cancelado por usuario');
        $this->assertSame('cancelado', $doc3->fresh()->state);
        $this->assertSame('Cancelado por usuario', $doc3->fresh()->last_note);
    }
}
