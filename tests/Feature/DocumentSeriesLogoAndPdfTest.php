<?php

namespace Tests\Feature;

use App\Enums\DocumentType;
use App\Enums\EmployeeStatus;
use App\Enums\EmployeeType;
use App\Enums\LeaveType;
use App\Enums\UserStatus;
use App\Models\Branch;
use App\Models\Company;
use App\Models\DocumentSeries;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Database\Seeders\CompanySeeder;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\DocumentSeriesSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\WorkScheduleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DocumentSeriesLogoAndPdfTest extends TestCase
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
    public function permite_personalizar_series_y_folios_por_empresa_y_por_sucursal(): void
    {
        $sinPermiso = User::factory()->create(['username' => 'operser1', 'status' => UserStatus::Activo]);
        $this->actingAs($sinPermiso)->get(route('series.index'))->assertForbidden();

        $admin = User::factory()->create(['username' => 'admser01', 'status' => UserStatus::Activo]);
        $admin->assignRole('Administrador');

        $company = Company::current();
        $this->assertNotNull($company);
        $sucursalMatriz = Branch::query()->where('company_id', $company->id)->firstOrFail();
        $sucursalNorte = Branch::factory()->create([
            'company_id' => $company->id,
            'code' => 'NTE01',
            'name' => 'Sucursal Norte',
            'is_main' => false,
            'is_active' => true,
        ]);

        // Personalizar la serie general de Vacaciones y Permisos: SOL/YYYY/0451
        $serieGeneral = DocumentSeries::query()
            ->where('company_id', $company->id)
            ->whereNull('branch_id')
            ->where('document_type', DocumentType::Leaves->value)
            ->firstOrFail();

        $this->actingAs($admin)
            ->put(route('series.update', $serieGeneral), [
                '_modal' => 'edit-series',
                'company_id' => $company->id,
                'branch_id' => '',
                'document_type' => DocumentType::Leaves->value,
                'prefix' => ' sol ',
                'separator' => '/',
                'year_format' => '4',
                'padding' => 4,
                'current_number' => 450,
                'is_active' => '1',
            ])
            ->assertRedirect(route('series.index'))
            ->assertSessionHas('success', trans('series.updated'));

        // Crear serie independiente para Sucursal Norte: NTE-010
        $this->actingAs($admin)
            ->post(route('series.store'), [
                '_modal' => 'create-series',
                'company_id' => $company->id,
                'branch_id' => $sucursalNorte->id,
                'document_type' => DocumentType::Leaves->value,
                'prefix' => 'nte',
                'separator' => '-',
                'year_format' => 'none',
                'padding' => 3,
                'current_number' => 9,
                'is_active' => '1',
            ])
            ->assertRedirect(route('series.index'))
            ->assertSessionHas('success', trans('series.created'));

        $empMatriz = Employee::factory()->create([
            'company_id' => $company->id,
            'branch_id' => $sucursalMatriz->id,
            'code' => 'MTZ_EMP',
            'type' => EmployeeType::Empleado,
            'status' => EmployeeStatus::Activo,
        ]);

        $empNorte = Employee::factory()->create([
            'company_id' => $company->id,
            'branch_id' => $sucursalNorte->id,
            'code' => 'NTE_EMP',
            'type' => EmployeeType::Empleado,
            'status' => EmployeeStatus::Activo,
        ]);

        // Solicitud en Matriz usa la serie general personalizada
        $this->actingAs($admin)
            ->post(route('leaves.store'), [
                '_modal' => 'create-leave',
                'employee_id' => $empMatriz->id,
                'type' => LeaveType::PermisoConGoce->value,
                'start_date' => '2027-10-04',
                'end_date' => '2027-10-04',
            ])
            ->assertRedirect(route('leaves.index'));

        $leaveMatriz = LeaveRequest::query()->where('employee_id', $empMatriz->id)->firstOrFail();
        $expectedYear = today()->format('Y');
        $this->assertSame("SOL/{$expectedYear}/0451", $leaveMatriz->approvalRequest->folio);

        // Solicitud en Sucursal Norte usa su propia serie por sucursal
        $this->actingAs($admin)
            ->post(route('leaves.store'), [
                '_modal' => 'create-leave',
                'employee_id' => $empNorte->id,
                'type' => LeaveType::PermisoConGoce->value,
                'start_date' => '2027-10-05',
                'end_date' => '2027-10-05',
            ])
            ->assertRedirect(route('leaves.index'));

        $leaveNorte = LeaveRequest::query()->where('employee_id', $empNorte->id)->firstOrFail();
        $this->assertSame('NTE-010', $leaveNorte->approvalRequest->folio);
    }

    #[Test]
    public function permite_subir_reemplazar_y_eliminar_logotipo_en_empresa_usando_storage_public(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['username' => 'admlogo1', 'status' => UserStatus::Activo]);
        $admin->assignRole('Administrador');

        $logo1 = UploadedFile::fake()->image('logo_inicial.png', 160, 80);

        $this->actingAs($admin)
            ->post(route('companies.store'), [
                '_modal' => 'create-company',
                'code' => 'EMPLOGO',
                'legal_name' => 'Corporativo con Logo S.A. de C.V.',
                'trade_name' => 'CorpLogo',
                'currency_code' => 'MXN',
                'timezone' => 'America/Mexico_City',
                'is_active' => '1',
                'logo' => $logo1,
            ])
            ->assertRedirect(route('companies.index'))
            ->assertSessionHas('success', trans('companies.created'));

        $empresa = Company::query()->where('code', 'EMPLOGO')->firstOrFail();
        $primerPath = $empresa->logo_path;
        $this->assertNotNull($primerPath);
        Storage::disk('public')->assertExists($primerPath);

        // Reemplazar logo borra el anterior y guarda el nuevo
        $logo2 = UploadedFile::fake()->image('logo_nuevo.png', 200, 100);

        $this->actingAs($admin)
            ->put(route('companies.update', $empresa), [
                'code' => 'EMPLOGO',
                'legal_name' => 'Corporativo con Logo S.A. de C.V.',
                'trade_name' => 'CorpLogo',
                'currency_code' => 'MXN',
                'timezone' => 'America/Mexico_City',
                'is_active' => '1',
                'logo' => $logo2,
            ])
            ->assertRedirect(route('companies.edit', $empresa));

        $empresa->refresh();
        $segundoPath = $empresa->logo_path;
        $this->assertNotNull($segundoPath);
        $this->assertNotSame($primerPath, $segundoPath);
        Storage::disk('public')->assertMissing($primerPath);
        Storage::disk('public')->assertExists($segundoPath);
        $this->assertStringStartsWith('data:image/png;base64,', (string) $empresa->logoDataUri());

        // Marcar remove_logo elimina el archivo y limpia logo_path
        $this->actingAs($admin)
            ->put(route('companies.update', $empresa), [
                'code' => 'EMPLOGO',
                'legal_name' => 'Corporativo con Logo S.A. de C.V.',
                'trade_name' => 'CorpLogo',
                'currency_code' => 'MXN',
                'timezone' => 'America/Mexico_City',
                'is_active' => '1',
                'remove_logo' => '1',
            ])
            ->assertRedirect(route('companies.edit', $empresa));

        $empresa->refresh();
        $this->assertNull($empresa->logo_path);
        Storage::disk('public')->assertMissing($segundoPath);
    }

    #[Test]
    public function genera_pdf_con_logo_y_desglose_en_aprobaciones_y_restringe_descarga_ajena(): void
    {
        Storage::fake('public');

        $company = Company::current();
        $this->assertNotNull($company);
        $branch = Branch::query()->where('company_id', $company->id)->firstOrFail();

        $logoPath = UploadedFile::fake()->image('membrete.png', 140, 70)->store('companies/logos', 'public');
        $company->update(['logo_path' => $logoPath]);

        Holiday::factory()->create([
            'company_id' => $company->id,
            'branch_id' => null,
            'holiday_date' => '2027-11-15',
            'name' => 'Puente Revolución',
        ]);

        $admin = User::factory()->create(['username' => 'admpdf01', 'status' => UserStatus::Activo]);
        $admin->assignRole('Administrador');

        $rolBasico = Role::create(['name' => 'EmpleadoPdf', 'guard_name' => 'web']);
        $rolBasico->givePermissionTo(['leaves.view', 'leaves.create']);

        $userDuenoSolicitud = User::factory()->create(['username' => 'solpdf01', 'status' => UserStatus::Activo]);
        $userAjeno = User::factory()->create(['username' => 'ajepdf02', 'status' => UserStatus::Activo]);
        $userDuenoSolicitud->assignRole($rolBasico);
        $userAjeno->assignRole($rolBasico);

        $empleado = Employee::factory()->create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'user_id' => $userDuenoSolicitud->id,
            'code' => 'PDF001',
            'first_name' => 'ELENA',
            'paternal_surname' => 'TORRES',
            'type' => EmployeeType::Empleado,
            'status' => EmployeeStatus::Activo,
        ]);

        $this->actingAs($userDuenoSolicitud)
            ->post(route('leaves.store'), [
                '_modal' => 'create-leave',
                'employee_id' => $empleado->id,
                'type' => LeaveType::Vacaciones->value,
                'start_date' => '2027-11-15',
                'end_date' => '2027-11-17',
                'reason' => 'Viaje familiar',
            ])
            ->assertRedirect(route('leaves.index'));

        $leave = LeaveRequest::query()->where('employee_id', $empleado->id)->firstOrFail();

        // La bandeja de aprobaciones expone el desglose día por día al aprobador (incluyendo el festivo Puente Revolución)
        $this->actingAs($admin)
            ->get(route('approvals.index'))
            ->assertOk()
            ->assertSee('Puente Revolución');

        // El propio empleado y el administrador pueden generar el PDF válido (%PDF-)
        $pdfResponse = $this->actingAs($userDuenoSolicitud)
            ->get(route('leaves.pdf', $leave))
            ->assertOk();

        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', (string) $pdfResponse->getContent());

        // Otro empleado sin leaves.manage_all ni approvals.approve recibe 403 al intentar descargar el PDF ajeno
        $this->actingAs($userAjeno)
            ->get(route('leaves.pdf', $leave))
            ->assertForbidden();
    }
}
