<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\Modules\Administration\Controllers\GroupController;
use App\Modules\Administration\Controllers\PermissionController;
use App\Modules\Administration\Controllers\SettingController;
use App\Modules\Administration\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/interne/administration')
    ->name('api.v1.interne.administration.')
    ->group(function () {
        Route::middleware(['auth:sanctum', EnsureUserIsActive::class])->group(function () {
            Route::apiResource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);

            Route::apiResource('groups', GroupController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::put('groups/{group}/permissions', [GroupController::class, 'syncPermissions'])
                ->name('groups.permissions.sync');

            Route::get('permissions', [PermissionController::class, 'index'])->name('permissions.index');

            Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
            Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
        });
    });
