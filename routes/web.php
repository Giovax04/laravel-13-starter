<?php

use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\ApprovalRequestController;
use App\Http\Controllers\BranchContextController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DocumentSeriesController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\HolidayController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WorkScheduleController;
use App\Models\Announcement;
use App\Models\Company;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    $dashboardAnnouncements = collect();
    $activeCompany = Company::current();

    if ($activeCompany instanceof Company && $activeCompany->isModuleEnabled('hr')) {
        $dashboardAnnouncements = Announcement::visibleQueryForContext($activeCompany)
            ->limit(5)
            ->get();
    }

    return view('dashboard', compact('dashboardAnnouncements'));
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Cambio de sucursal activa en sesión (validado contra branch_user / SuperAdmin)
    Route::post('/branch-context', [BranchContextController::class, 'switch'])
        ->name('branch-context.switch');

    // Módulo de Usuarios
    Route::middleware('permission:users.view')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])
            ->middleware('permission:users.create')
            ->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])
            ->middleware('permission:users.edit')
            ->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])
            ->middleware('permission:users.delete')
            ->name('users.destroy');
    });

    // Módulo de Roles y Permisos
    Route::middleware('permission:roles.view')->group(function () {
        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
        Route::post('/roles', [RoleController::class, 'store'])
            ->middleware('permission:roles.create')
            ->name('roles.store');
        Route::put('/roles/{role}', [RoleController::class, 'update'])
            ->middleware('permission:roles.edit')
            ->name('roles.update');
        Route::delete('/roles/{role}', [RoleController::class, 'destroy'])
            ->middleware('permission:roles.delete')
            ->name('roles.destroy');
    });

    // Módulo de Empresas y Módulos Activables
    Route::middleware('permission:companies.view')->group(function () {
        Route::get('/companies', [CompanyController::class, 'index'])->name('companies.index');
        Route::post('/companies', [CompanyController::class, 'store'])
            ->middleware('permission:companies.create')
            ->name('companies.store');
        Route::get('/companies/{company}/edit', [CompanyController::class, 'edit'])
            ->name('companies.edit');
        Route::put('/companies/{company}', [CompanyController::class, 'update'])
            ->middleware('permission:companies.edit')
            ->name('companies.update');
        Route::put('/companies/{company}/modules', [CompanyController::class, 'updateModules'])
            ->middleware('permission:companies.modules')
            ->name('companies.modules.update');
        Route::delete('/companies/{company}', [CompanyController::class, 'destroy'])
            ->middleware('permission:companies.delete')
            ->name('companies.destroy');
    });

    // Módulo de Sucursales
    Route::middleware('permission:branches.view')->group(function () {
        Route::get('/branches', [BranchController::class, 'index'])->name('branches.index');
        Route::post('/branches', [BranchController::class, 'store'])
            ->middleware('permission:branches.create')
            ->name('branches.store');
        Route::put('/branches/{branch}', [BranchController::class, 'update'])
            ->middleware('permission:branches.edit')
            ->name('branches.update');
        Route::delete('/branches/{branch}', [BranchController::class, 'destroy'])
            ->middleware('permission:branches.delete')
            ->name('branches.destroy');
    });

    // Módulo de Departamentos
    Route::middleware('permission:departments.view')->group(function () {
        Route::get('/departments', [DepartmentController::class, 'index'])->name('departments.index');
        Route::post('/departments', [DepartmentController::class, 'store'])
            ->middleware('permission:departments.create')
            ->name('departments.store');
        Route::put('/departments/{department}', [DepartmentController::class, 'update'])
            ->middleware('permission:departments.edit')
            ->name('departments.update');
        Route::delete('/departments/{department}', [DepartmentController::class, 'destroy'])
            ->middleware('permission:departments.delete')
            ->name('departments.destroy');
    });

    // Módulo de Empleados y Aspirantes
    Route::middleware('permission:employees.view')->group(function () {
        Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
        Route::post('/employees', [EmployeeController::class, 'store'])
            ->middleware('permission:employees.create')
            ->name('employees.store');
        Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])
            ->name('employees.edit');
        Route::put('/employees/{employee}', [EmployeeController::class, 'update'])
            ->middleware('permission:employees.edit')
            ->name('employees.update');
        Route::put('/employees/{employee}/beneficiaries', [EmployeeController::class, 'updateBeneficiaries'])
            ->middleware('permission:employees.edit')
            ->name('employees.beneficiaries.update');
        Route::delete('/employees/{employee}', [EmployeeController::class, 'destroy'])
            ->middleware('permission:employees.delete')
            ->name('employees.destroy');
    });

    // Módulo de Series y Folios Personalizables
    Route::middleware('permission:series.view')->group(function () {
        Route::get('/document-series', [DocumentSeriesController::class, 'index'])->name('series.index');
        Route::post('/document-series', [DocumentSeriesController::class, 'store'])
            ->middleware('permission:series.create')
            ->name('series.store');
        Route::put('/document-series/{series}', [DocumentSeriesController::class, 'update'])
            ->middleware('permission:series.edit')
            ->name('series.update');
        Route::delete('/document-series/{series}', [DocumentSeriesController::class, 'destroy'])
            ->middleware('permission:series.delete')
            ->name('series.destroy');
    });

    // Suite Capital Humano e Intranet (module:hr)
    Route::middleware('module:hr')->group(function () {
        // Bandeja y Motor de Aprobaciones
        Route::middleware('permission:approvals.view')->group(function () {
            Route::get('/approvals', [ApprovalRequestController::class, 'index'])->name('approvals.index');
            Route::post('/approvals', [ApprovalRequestController::class, 'store'])
                ->middleware('permission:approvals.create')
                ->name('approvals.store');
            Route::put('/approvals/{approval}/decide', [ApprovalRequestController::class, 'decide'])
                ->middleware('permission:approvals.approve')
                ->name('approvals.decide');
            Route::put('/approvals/{approval}/cancel', [ApprovalRequestController::class, 'cancel'])
                ->name('approvals.cancel');
        });

        // Jornadas y Días de Descanso
        Route::middleware('permission:schedules.view')->group(function () {
            Route::get('/schedules', [WorkScheduleController::class, 'index'])->name('schedules.index');
            Route::post('/schedules', [WorkScheduleController::class, 'store'])
                ->middleware('permission:schedules.create')
                ->name('schedules.store');
            Route::put('/schedules/{schedule}', [WorkScheduleController::class, 'update'])
                ->middleware('permission:schedules.edit')
                ->name('schedules.update');
            Route::delete('/schedules/{schedule}', [WorkScheduleController::class, 'destroy'])
                ->middleware('permission:schedules.delete')
                ->name('schedules.destroy');
        });

        // Días Festivos
        Route::middleware('permission:holidays.view')->group(function () {
            Route::get('/holidays', [HolidayController::class, 'index'])->name('holidays.index');
            Route::post('/holidays/seed-official', [HolidayController::class, 'seedOfficial'])
                ->middleware('permission:holidays.create')
                ->name('holidays.seed-official');
            Route::post('/holidays', [HolidayController::class, 'store'])
                ->middleware('permission:holidays.create')
                ->name('holidays.store');
            Route::put('/holidays/{holiday}', [HolidayController::class, 'update'])
                ->middleware('permission:holidays.edit')
                ->name('holidays.update');
            Route::delete('/holidays/{holiday}', [HolidayController::class, 'destroy'])
                ->middleware('permission:holidays.delete')
                ->name('holidays.destroy');
        });

        // Vacaciones, Permisos y Saldos por Antigüedad
        Route::middleware('permission:leaves.view')->group(function () {
            Route::get('/leaves', [LeaveRequestController::class, 'index'])->name('leaves.index');
            Route::post('/leaves/balances/sync', [LeaveRequestController::class, 'syncBalances'])
                ->middleware('permission:leaves.adjust_balance')
                ->name('leaves.balances.sync');
            Route::put('/leaves/balances/{balance}', [LeaveRequestController::class, 'updateBalance'])
                ->middleware('permission:leaves.adjust_balance')
                ->name('leaves.balances.update');
            Route::post('/leaves', [LeaveRequestController::class, 'store'])
                ->middleware('permission:leaves.create')
                ->name('leaves.store');
            Route::get('/leaves/{leave}/pdf', [LeaveRequestController::class, 'downloadPdf'])
                ->name('leaves.pdf');
            Route::put('/leaves/{leave}/cancel', [LeaveRequestController::class, 'cancel'])
                ->name('leaves.cancel');
        });

        // Comunicados Internos
        Route::middleware('permission:announcements.view')->group(function () {
            Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
            Route::post('/announcements', [AnnouncementController::class, 'store'])
                ->middleware('permission:announcements.create')
                ->name('announcements.store');
            Route::put('/announcements/{announcement}', [AnnouncementController::class, 'update'])
                ->middleware('permission:announcements.edit')
                ->name('announcements.update');
            Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])
                ->middleware('permission:announcements.delete')
                ->name('announcements.destroy');
        });
    });
});

require __DIR__.'/auth.php';
