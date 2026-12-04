<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\AuthTokenController;
use App\Http\Controllers\Api\V1\DeviceApiController;
use App\Http\Controllers\Api\V1\MobileApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::prefix('v1')->name('api.v1.')->group(static function (): void {
    // Hardware Terminal & Biometric/NFC Device Endpoints
    Route::prefix('devices')
        ->middleware(['device.auth', 'throttle:api'])
        ->name('devices.')
        ->group(static function (): void {
            Route::post('/heartbeat', [DeviceApiController::class, 'heartbeat'])->name('heartbeat');
            Route::post('/clock', [DeviceApiController::class, 'clock'])->name('clock');
            Route::post('/sync', [DeviceApiController::class, 'sync'])->name('sync');
        });

    // Mobile App Token Issuance
    Route::post('/auth/token', [AuthTokenController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('auth.token');

    // Mobile App Authenticated Endpoints
    Route::prefix('mobile')
        ->middleware(['auth:sanctum', 'throttle:api'])
        ->name('mobile.')
        ->group(static function (): void {
            Route::post('/clock', [MobileApiController::class, 'clock'])->name('clock');
            Route::get('/attendance', [MobileApiController::class, 'attendance'])->name('attendance');
            Route::post('/regularizations', [MobileApiController::class, 'storeRegularization'])->name('regularizations.store');
            Route::post('/leaves', [MobileApiController::class, 'storeLeave'])->name('leaves.store');
        });
});
