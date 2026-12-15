<?php

namespace App\Http\Middleware;

use App\Models\School;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveSchool
{
    public function __construct(private readonly TenantContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $slug = $this->slugFrom($request);
        $school = School::query()->where('slug', $slug)->first();

        abort_unless($school, 404, 'El colegio solicitado no existe.');
        abort_unless($school->active, 423, 'El acceso de este colegio está suspendido.');

        $this->context->set($school);

        try {
            return $next($request);
        } finally {
            $this->context->clear();
        }
    }

    private function slugFrom(Request $request): string
    {
        if (app()->environment(['local', 'testing']) && $request->headers->has('X-School')) {
            return (string) $request->header('X-School');
        }

        $host = strtolower($request->getHost());
        $baseDomain = strtolower((string) config('tenancy.base_domain'));
        if ($baseDomain && str_ends_with($host, '.'.$baseDomain)) {
            return substr($host, 0, -strlen('.'.$baseDomain));
        }

        return (string) config('tenancy.default_school_slug');
    }
}
