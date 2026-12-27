<?php

namespace App\Support\Tenancy;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/** La regla `exists:` consulta la tabla directamente, sin el filtro global de colegio. */
class SchoolRule
{
    public static function exists(string $table, string $column = 'id'): Exists
    {
        return Rule::exists($table, $column)->where('school_id', app(TenantContext::class)->id());
    }
}
