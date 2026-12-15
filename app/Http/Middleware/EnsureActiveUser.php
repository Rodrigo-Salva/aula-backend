<?php

namespace App\Http\Middleware;

use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;

/** Rechaza (y revoca los tokens de) cuentas desactivadas, o de docentes cuya ficha está inactiva. */
class EnsureActiveUser
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user && (int) $user->school_id !== app(TenantContext::class)->id()) {
            return response()->json(['message' => 'La sesión no pertenece a este colegio.'], 403);
        }

        if ($user && (! $user->active || ($user->role === 'docente' && ! $user->teacher?->active))) {
            $user->tokens()->delete();

            return response()->json(['message' => 'Tu acceso está desactivado. Contacta al administrador.'], 403);
        }

        return $next($request);
    }
}
