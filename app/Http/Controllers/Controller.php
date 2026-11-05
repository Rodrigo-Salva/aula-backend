<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\Middleware;

abstract class Controller
{
    /**
     * Autoriza las acciones de un controlador de recurso con su Policy (equivalente a `authorizeResource`,
     * que Laravel 13 ya no incluye en el controlador base). Úsese desde `HasMiddleware::middleware()`.
     *
     * @param  class-string  $model  modelo con Policy
     * @param  string  $parameter  nombre del parámetro de ruta (p. ej. `student`)
     * @return Middleware[]
     */
    protected static function authorizeResource(string $model, string $parameter): array
    {
        return [
            new Middleware("can:viewAny,{$model}", only: ['index']),
            new Middleware("can:create,{$model}", only: ['create', 'store']),
            new Middleware("can:view,{$parameter}", only: ['show']),
            new Middleware("can:update,{$parameter}", only: ['edit', 'update']),
            new Middleware("can:delete,{$parameter}", only: ['destroy']),
        ];
    }

    /** Tamaño de página pedido por el cliente (`per_page`), acotado a 100. */
    protected function perPage(Request $request, int $default = 15): int
    {
        return max(1, min(100, (int) $request->query('per_page', $default)));
    }
}
