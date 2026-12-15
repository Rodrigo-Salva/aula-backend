<?php

namespace App\Models\Concerns;

use App\Models\School;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

trait BelongsToSchool
{
    public static function bootBelongsToSchool(): void
    {
        static::addGlobalScope('school', function (Builder $builder): void {
            if ($schoolId = app(TenantContext::class)->id()) {
                $builder->where($builder->qualifyColumn('school_id'), $schoolId);
            }
        });

        static::creating(function ($model): void {
            $schoolId = app(TenantContext::class)->id();
            if ($schoolId && $model->school_id && (int) $model->school_id !== $schoolId) {
                throw new LogicException('No se puede crear un registro para otro colegio.');
            }

            // La instalación existente se migra como colegio 1. Los procesos HTTP y
            // trabajos en cola siempre deben establecer un contexto explícito.
            $model->school_id = $schoolId ?? 1;
        });
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
