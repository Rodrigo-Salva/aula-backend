<?php

namespace App\Http\Middleware;

use App\Models\PlatformAdmin;
use Closure;
use Illuminate\Http\Request;

class EnsurePlatformAdmin
{
    public function handle(Request $request, Closure $next)
    {
        $admin = $request->user();
        abort_unless($admin instanceof PlatformAdmin && $admin->active, 403, 'No tienes acceso a la plataforma central.');

        return $next($request);
    }
}
