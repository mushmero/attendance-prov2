<?php

declare(strict_types=1);

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\User\PermissionsController;
use App\Http\Controllers\User\RolesController;
use App\Http\Controllers\User\UsersController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'setup.completed', 'permission'])->group(static function (): void {
    Route::prefix('/user_access')->group(static function (): void {
        Route::get('/', [ActivityLogController::class, 'index'])->name('user_access');
        Route::get('/{id}/show', [ActivityLogController::class, 'show'])->name('user_access.show');
    });

    Route::prefix('/settings_users')->group(static function (): void {
        Route::get('/', [UsersController::class, 'index'])->name('users');
        Route::post('/', [UsersController::class, 'store'])->name('users.store');
        Route::get('/create', [UsersController::class, 'create'])->name('users.create');
        Route::get('/{id}/edit', [UsersController::class, 'edit'])->name('users.edit');
        Route::put('/{id}', [UsersController::class, 'update'])->name('users.update');
        Route::get('/{id}/show', [UsersController::class, 'show'])->name('users.show');
        Route::delete('/{id}', [UsersController::class, 'destroy'])->name('users.delete');
        Route::post('/{id}/restore', [UsersController::class, 'restore'])->name('users.restore');
    });

    Route::prefix('/settings_roles')->group(static function (): void {
        Route::get('/', [RolesController::class, 'index'])->name('roles');
        Route::post('/', [RolesController::class, 'store'])->name('roles.store');
        Route::get('/create', [RolesController::class, 'create'])->name('roles.create');
        Route::get('/{id}/edit', [RolesController::class, 'edit'])->name('roles.edit');
        Route::put('/{id}', [RolesController::class, 'update'])->name('roles.update');
        Route::get('/{id}/show', [RolesController::class, 'show'])->name('roles.show');
        Route::delete('/{id}', [RolesController::class, 'destroy'])->name('roles.delete');
    });

    Route::prefix('/settings_permissions')->group(static function (): void {
        Route::get('/', [PermissionsController::class, 'index'])->name('permissions');
        Route::post('/', [PermissionsController::class, 'store'])->name('permissions.store');
        Route::post('/sync', [PermissionsController::class, 'sync'])->name('permissions.sync');
        Route::get('/create', [PermissionsController::class, 'create'])->name('permissions.create');
        Route::get('/{id}/edit', [PermissionsController::class, 'edit'])->name('permissions.edit');
        Route::put('/{id}', [PermissionsController::class, 'update'])->name('permissions.update');
        Route::get('/{id}/show', [PermissionsController::class, 'show'])->name('permissions.show');
        Route::delete('/{id}', [PermissionsController::class, 'destroy'])->name('permissions.delete');
    });
});
