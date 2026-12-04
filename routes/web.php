<?php

declare(strict_types=1);

use App\Http\Controllers\HomeController;
use App\Http\Controllers\Module\AppSettingController;
use App\Http\Controllers\Module\AttendancesController;
use App\Http\Controllers\Module\DepartmentsController;
use App\Http\Controllers\Module\LevelsController;
use App\Http\Controllers\Module\PeopleController;
use App\Http\Controllers\Module\ReportsController;
use App\Http\Controllers\Module\UnitsController;
use App\Http\Controllers\WelcomeController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', [WelcomeController::class, 'index'])->name('welcome');
Route::post('/', [WelcomeController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('welcome.store');

Auth::routes(['register' => false]);

Route::get('/auth/check', static fn (): bool => Auth::check());

Route::middleware(['web', 'auth'])->group(static function (): void {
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
    });

    Route::prefix('home')->group(static function (): void {
        Route::post('/data', [HomeController::class, 'getData'])->name('home.data');
        Route::post('/chartdata', [HomeController::class, 'getChartData'])->name('home.chartdata');
    });
});
