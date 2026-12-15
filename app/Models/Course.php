<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    use BelongsToSchool;

    protected $fillable = ['name', 'description'];

    public function classrooms()
    {
        return $this->belongsToMany(Classroom::class)
            ->withPivotValue('school_id', app(TenantContext::class)->id() ?? $this->school_id ?? 1);
    }
}
