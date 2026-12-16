<?php

use App\Http\Controllers\API\HealthController;
use Illuminate\Support\Facades\Route;

Route::get('health/ready', HealthController::class)->middleware('throttle:30,1');

Route::prefix('platform/v1')->group(base_path('routes/platform.php'));

/*
|--------------------------------------------------------------------------
| Rutas de la API
|--------------------------------------------------------------------------
|
| Se organizan como en el CRM: un archivo por alcance dentro de routes/v1.
|
| - routes/v1/api.php   públicas y de cualquier usuario autenticado (token Sanctum).
| - routes/v1/admin.php administración y secretaría; incluye la zona solo de administración.
|
*/

Route::prefix('v1')->middleware('school')->group(function () {
    Route::group([], base_path('routes/v1/api.php'));

    Route::middleware(['auth:sanctum', 'active', 'can:staff'])->group(base_path('routes/v1/admin.php'));
});
