<?php

use App\Http\Controllers\API\Platform\PlatformAuthController;
use App\Http\Controllers\API\Platform\SchoolController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('login', [PlatformAuthController::class, 'login'])->middleware('throttle:5,1');
    Route::middleware(['auth:sanctum', 'platform'])->group(function () {
        Route::get('me', [PlatformAuthController::class, 'me']);
        Route::post('logout', [PlatformAuthController::class, 'logout']);
        Route::middleware('throttle:6,1')->group(function () {
            Route::post('two-factor/setup', [PlatformAuthController::class, 'setupTwoFactor']);
            Route::post('two-factor/confirm', [PlatformAuthController::class, 'confirmTwoFactor']);
            Route::delete('two-factor', [PlatformAuthController::class, 'disableTwoFactor']);
        });
    });
});

Route::middleware(['auth:sanctum', 'platform'])->group(function () {
    Route::get('schools', [SchoolController::class, 'index']);
    Route::post('schools', [SchoolController::class, 'store']);
    Route::get('schools/{school}', [SchoolController::class, 'show']);
    Route::put('schools/{school}', [SchoolController::class, 'update']);
    Route::patch('schools/{school}/status', [SchoolController::class, 'status']);
});
