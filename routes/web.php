<?php

declare(strict_types=1);

use App\Http\Controllers\HomeController;
use App\Http\Controllers\Module\AppSettingController;
use App\Http\Controllers\Module\AttendanceRegularizationsController;
use App\Http\Controllers\Module\AttendancesController;
use App\Http\Controllers\Module\BranchesController;
use App\Http\Controllers\Module\ComplianceController;
use App\Http\Controllers\Module\DepartmentsController;
use App\Http\Controllers\Module\DevicesController;
use App\Http\Controllers\Module\EssController;
use App\Http\Controllers\Module\HolidaysController;
use App\Http\Controllers\Module\LeaveRequestsController;
use App\Http\Controllers\Module\LeaveTypesController;
use App\Http\Controllers\Module\LevelsController;
use App\Http\Controllers\Module\NotificationsController;
use App\Http\Controllers\Module\PayrollSummaryController;
use App\Http\Controllers\Module\PeopleController;
use App\Http\Controllers\Module\PeopleCredentialsController;
use App\Http\Controllers\Module\PeopleImportController;
use App\Http\Controllers\Module\ReportsController;
use App\Http\Controllers\Module\ShiftAssignmentsController;
use App\Http\Controllers\Module\ShiftsController;
use App\Http\Controllers\Module\SystemHealthController;
use App\Http\Controllers\Module\UnitsController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\WelcomeController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', [WelcomeController::class, 'index'])->name('welcome');
Route::post('/', [WelcomeController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('welcome.store');

Auth::routes(['register' => false]);

Route::get('/auth/check', static fn (): bool => Auth::check());

Route::middleware(['web', 'auth'])->prefix('setup')->name('setup.')->group(static function (): void {
    Route::get('/', [SetupController::class, 'index'])->name('index');
    Route::post('/', [SetupController::class, 'store'])->name('store');
});

Route::middleware(['web', 'auth', 'setup.completed'])->group(static function (): void {
    Route::middleware('permission')->group(static function (): void {
        Route::get('/home', [HomeController::class, 'index'])->name('home');

        Route::prefix('attendances')->group(static function (): void {
            Route::get('/', [AttendancesController::class, 'index'])->name('attendances');
        });

        Route::prefix('people')->group(static function (): void {
            Route::get('/', [PeopleController::class, 'index'])->name('people');
            Route::post('/', [PeopleController::class, 'store'])->name('people.store');
            Route::get('/create', [PeopleController::class, 'create'])->name('people.create');
            Route::get('/{id}/edit', [PeopleController::class, 'edit'])->name('people.edit');
            Route::put('/{id}', [PeopleController::class, 'update'])->name('people.update');
            Route::get('/{id}/show', [PeopleController::class, 'show'])->name('people.show');
            Route::post('/{id}/anonymize', [ComplianceController::class, 'anonymize'])->name('people.anonymize');
            Route::get('/{id}/export-pii', [ComplianceController::class, 'exportPii'])->name('people.export_pii');
            Route::delete('/{id}', [PeopleController::class, 'destroy'])->name('people.delete');
        });

        Route::prefix('department')->group(static function (): void {
            Route::get('/', [DepartmentsController::class, 'index'])->name('department');
            Route::post('/', [DepartmentsController::class, 'store'])->name('department.store');
            Route::get('/create', [DepartmentsController::class, 'create'])->name('department.create');
            Route::get('/{id}/edit', [DepartmentsController::class, 'edit'])->name('department.edit');
            Route::put('/{id}', [DepartmentsController::class, 'update'])->name('department.update');
            Route::get('/{id}/show', [DepartmentsController::class, 'show'])->name('department.show');
            Route::delete('/{id}', [DepartmentsController::class, 'destroy'])->name('department.delete');
        });

        Route::prefix('units')->group(static function (): void {
            Route::get('/', [UnitsController::class, 'index'])->name('units');
            Route::post('/', [UnitsController::class, 'store'])->name('units.store');
            Route::get('/create', [UnitsController::class, 'create'])->name('units.create');
            Route::get('/{id}/edit', [UnitsController::class, 'edit'])->name('units.edit');
            Route::put('/{id}', [UnitsController::class, 'update'])->name('units.update');
            Route::get('/{id}/show', [UnitsController::class, 'show'])->name('units.show');
            Route::delete('/{id}', [UnitsController::class, 'destroy'])->name('units.delete');
        });

        Route::prefix('levels')->group(static function (): void {
            Route::get('/', [LevelsController::class, 'index'])->name('levels');
            Route::post('/', [LevelsController::class, 'store'])->name('levels.store');
            Route::get('/create', [LevelsController::class, 'create'])->name('levels.create');
            Route::get('/{id}/edit', [LevelsController::class, 'edit'])->name('levels.edit');
            Route::put('/{id}', [LevelsController::class, 'update'])->name('levels.update');
            Route::get('/{id}/show', [LevelsController::class, 'show'])->name('levels.show');
            Route::delete('/{id}', [LevelsController::class, 'destroy'])->name('levels.delete');
        });

        Route::prefix('app_setting')->group(static function (): void {
            Route::get('/', [AppSettingController::class, 'index'])->name('app_setting');
            Route::post('/', [AppSettingController::class, 'store'])->name('app_setting.store');
            Route::get('/create', [AppSettingController::class, 'create'])->name('app_setting.create');
            Route::get('/{id}/edit', [AppSettingController::class, 'edit'])->name('app_setting.edit');
            Route::put('/{id}', [AppSettingController::class, 'update'])->name('app_setting.update');
            Route::get('/{id}/show', [AppSettingController::class, 'show'])->name('app_setting.show');
            Route::delete('/{id}', [AppSettingController::class, 'destroy'])->name('app_setting.delete');
        });

        Route::prefix('reports')->group(static function (): void {
            Route::get('/', [ReportsController::class, 'index'])->name('reports');
            Route::post('/export', [ReportsController::class, 'export'])->name('reports.export');
        });

        Route::prefix('shifts')->group(static function (): void {
            Route::get('/', [ShiftsController::class, 'index'])->name('shifts');
            Route::post('/', [ShiftsController::class, 'store'])->name('shifts.store');
            Route::get('/create', [ShiftsController::class, 'create'])->name('shifts.create');
            Route::get('/{id}/edit', [ShiftsController::class, 'edit'])->name('shifts.edit');
            Route::put('/{id}', [ShiftsController::class, 'update'])->name('shifts.update');
            Route::get('/{id}/show', [ShiftsController::class, 'show'])->name('shifts.show');
            Route::delete('/{id}', [ShiftsController::class, 'destroy'])->name('shifts.delete');
        });

        Route::prefix('shift_assignments')->group(static function (): void {
            Route::get('/', [ShiftAssignmentsController::class, 'index'])->name('shift_assignments');
            Route::post('/', [ShiftAssignmentsController::class, 'store'])->name('shift_assignments.store');
            Route::get('/create', [ShiftAssignmentsController::class, 'create'])->name('shift_assignments.create');
            Route::get('/{id}/edit', [ShiftAssignmentsController::class, 'edit'])->name('shift_assignments.edit');
            Route::put('/{id}', [ShiftAssignmentsController::class, 'update'])->name('shift_assignments.update');
            Route::get('/{id}/show', [ShiftAssignmentsController::class, 'show'])->name('shift_assignments.show');
            Route::delete('/{id}', [ShiftAssignmentsController::class, 'destroy'])->name('shift_assignments.delete');
        });

        Route::prefix('holidays')->group(static function (): void {
            Route::get('/', [HolidaysController::class, 'index'])->name('holidays');
            Route::post('/', [HolidaysController::class, 'store'])->name('holidays.store');
            Route::get('/create', [HolidaysController::class, 'create'])->name('holidays.create');
            Route::get('/{id}/edit', [HolidaysController::class, 'edit'])->name('holidays.edit');
            Route::put('/{id}', [HolidaysController::class, 'update'])->name('holidays.update');
            Route::get('/{id}/show', [HolidaysController::class, 'show'])->name('holidays.show');
            Route::delete('/{id}', [HolidaysController::class, 'destroy'])->name('holidays.delete');
        });

        Route::prefix('leave_types')->group(static function (): void {
            Route::get('/', [LeaveTypesController::class, 'index'])->name('leave_types');
            Route::post('/', [LeaveTypesController::class, 'store'])->name('leave_types.store');
            Route::get('/create', [LeaveTypesController::class, 'create'])->name('leave_types.create');
            Route::get('/{id}/edit', [LeaveTypesController::class, 'edit'])->name('leave_types.edit');
            Route::put('/{id}', [LeaveTypesController::class, 'update'])->name('leave_types.update');
            Route::get('/{id}/show', [LeaveTypesController::class, 'show'])->name('leave_types.show');
            Route::delete('/{id}', [LeaveTypesController::class, 'destroy'])->name('leave_types.delete');
        });

        Route::prefix('leave_requests')->group(static function (): void {
            Route::get('/', [LeaveRequestsController::class, 'index'])->name('leave_requests');
            Route::post('/', [LeaveRequestsController::class, 'store'])->name('leave_requests.store');
            Route::get('/create', [LeaveRequestsController::class, 'create'])->name('leave_requests.create');
            Route::get('/{id}/show', [LeaveRequestsController::class, 'show'])->name('leave_requests.show');
            Route::post('/{id}/approve', [LeaveRequestsController::class, 'approve'])->name('leave_requests.approve');
            Route::post('/{id}/reject', [LeaveRequestsController::class, 'reject'])->name('leave_requests.reject');
            Route::post('/{id}/cancel', [LeaveRequestsController::class, 'cancel'])->name('leave_requests.cancel');
            Route::get('/{id}/attachment', [LeaveRequestsController::class, 'downloadAttachment'])->name('leave_requests.attachment');
            Route::delete('/{id}', [LeaveRequestsController::class, 'destroy'])->name('leave_requests.delete');
        });

        Route::prefix('regularizations')->group(static function (): void {
            Route::get('/', [AttendanceRegularizationsController::class, 'index'])->name('regularizations');
            Route::post('/', [AttendanceRegularizationsController::class, 'store'])->name('regularizations.store');
            Route::get('/create', [AttendanceRegularizationsController::class, 'create'])->name('regularizations.create');
            Route::get('/{id}/show', [AttendanceRegularizationsController::class, 'show'])->name('regularizations.show');
            Route::post('/{id}/approve', [AttendanceRegularizationsController::class, 'approve'])->name('regularizations.approve');
            Route::post('/{id}/reject', [AttendanceRegularizationsController::class, 'reject'])->name('regularizations.reject');
            Route::get('/{id}/attachment', [AttendanceRegularizationsController::class, 'downloadAttachment'])->name('regularizations.attachment');
            Route::delete('/{id}', [AttendanceRegularizationsController::class, 'destroy'])->name('regularizations.delete');
        });

        Route::prefix('devices')->group(static function (): void {
            Route::get('/', [DevicesController::class, 'index'])->name('devices');
            Route::post('/', [DevicesController::class, 'store'])->name('devices.store');
            Route::get('/create', [DevicesController::class, 'create'])->name('devices.create');
            Route::get('/{id}/edit', [DevicesController::class, 'edit'])->name('devices.edit');
            Route::put('/{id}', [DevicesController::class, 'update'])->name('devices.update');
            Route::get('/{id}/show', [DevicesController::class, 'show'])->name('devices.show');
            Route::post('/{id}/rotate-token', [DevicesController::class, 'rotateToken'])->name('devices.rotate_token');
            Route::delete('/{id}', [DevicesController::class, 'destroy'])->name('devices.delete');
        });

        Route::prefix('people_credentials')->group(static function (): void {
            Route::get('/', [PeopleCredentialsController::class, 'index'])->name('people_credentials');
            Route::post('/', [PeopleCredentialsController::class, 'store'])->name('people_credentials.store');
            Route::get('/create', [PeopleCredentialsController::class, 'create'])->name('people_credentials.create');
            Route::get('/{id}/show', [PeopleCredentialsController::class, 'show'])->name('people_credentials.show');
            Route::post('/{id}/revoke', [PeopleCredentialsController::class, 'revoke'])->name('people_credentials.revoke');
            Route::delete('/{id}', [PeopleCredentialsController::class, 'destroy'])->name('people_credentials.delete');
        });

        Route::prefix('branches')->group(static function (): void {
            Route::get('/', [BranchesController::class, 'index'])->name('branches');
            Route::post('/', [BranchesController::class, 'store'])->name('branches.store');
            Route::get('/create', [BranchesController::class, 'create'])->name('branches.create');
            Route::get('/{id}/edit', [BranchesController::class, 'edit'])->name('branches.edit');
            Route::put('/{id}', [BranchesController::class, 'update'])->name('branches.update');
            Route::get('/{id}/show', [BranchesController::class, 'show'])->name('branches.show');
            Route::delete('/{id}', [BranchesController::class, 'destroy'])->name('branches.delete');
        });

        Route::prefix('payroll_summary')->group(static function (): void {
            Route::get('/', [PayrollSummaryController::class, 'index'])->name('payroll_summary');
            Route::post('/export', [PayrollSummaryController::class, 'export'])->name('payroll_summary.export');
        });

        Route::prefix('people_import')->group(static function (): void {
            Route::get('/', [PeopleImportController::class, 'index'])->name('people_import');
            Route::get('/template', [PeopleImportController::class, 'template'])->name('people_import.template');
            Route::post('/', [PeopleImportController::class, 'store'])->name('people_import.store');
        });

        Route::get('/my-attendance', [EssController::class, 'attendance'])->name('ess.attendance');
        Route::get('/my-leaves', [EssController::class, 'leaves'])->name('ess.leaves');
        Route::post('/my-leaves', [EssController::class, 'storeLeave'])->name('ess.leaves.store');
        Route::get('/my-regularizations', [EssController::class, 'regularizations'])->name('ess.regularizations');
        Route::post('/my-regularizations', [EssController::class, 'storeRegularization'])->name('ess.regularizations.store');

        Route::get('/system/health', [SystemHealthController::class, 'index'])->name('system.health');
    });

    Route::prefix('notifications')->group(static function (): void {
        Route::get('/', [NotificationsController::class, 'index'])->name('notifications.index');
        Route::post('/read-all', [NotificationsController::class, 'markAllRead'])->name('notifications.read_all');
        Route::post('/{id}/read', [NotificationsController::class, 'markRead'])->name('notifications.read');
    });

    Route::prefix('home')->group(static function (): void {
        Route::post('/data', [HomeController::class, 'getData'])->name('home.data');
        Route::post('/chartdata', [HomeController::class, 'getChartData'])->name('home.chartdata');
    });
});
