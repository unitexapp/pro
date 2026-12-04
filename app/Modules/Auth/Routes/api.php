<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\Modules\Auth\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/auth')
    ->name('api.v1.auth.')
    ->group(function () {
        Route::post('login', [AuthController::class, 'login'])
            ->middleware('throttle:5,1')
            ->name('login');

        Route::post('password/forgot', [AuthController::class, 'forgotPassword'])
            ->middleware('throttle:5,1')
            ->name('password.forgot');

        Route::post('password/reset', [AuthController::class, 'resetPassword'])
            ->middleware('throttle:5,1')
            ->name('password.reset');

        Route::middleware(['auth:sanctum', EnsureUserIsActive::class])->group(function () {
            Route::post('logout', [AuthController::class, 'logout'])->name('logout');
            Route::get('me', [AuthController::class, 'me'])->name('me');
        });
    });
