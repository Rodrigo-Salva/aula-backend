<?php

use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\RequestId;
use App\Http\Middleware\ResolveSchool;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append([RequestId::class, SecurityHeaders::class]);
        $middleware->alias(['active' => EnsureActiveUser::class, 'school' => ResolveSchool::class, 'platform' => EnsurePlatformAdmin::class, 'permission' => EnsurePermission::class]);
        $middleware->throttleApi();
        // No hay pantalla de login en el servidor: un visitante sin token recibe 401 JSON, nunca una redirección.
        $middleware->redirectGuestsTo(fn () => null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Esta aplicación es solo API: todos los errores se devuelven como JSON.
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => true);
    })->create();
