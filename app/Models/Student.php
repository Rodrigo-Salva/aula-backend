<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    use BelongsToSchool;

    protected $fillable = ['document', 'first_name', 'last_name', 'birth_date', 'guardian_name', 'guardian_phone', 'guardian_email', 'address', 'active'];

    protected function casts(): array
    {
        return ['birth_date' => 'date', 'active' => 'boolean'];
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function guardians()
    {
        return $this->belongsToMany(User::class, 'guardian_student')
            ->withPivotValue('school_id', app(TenantContext::class)->id() ?? $this->school_id ?? 1);
    }

    public function documents()
    {
        return $this->hasMany(StudentDocument::class);
    }

    public function financialAids()
    {
        return $this->hasMany(FinancialAid::class);
    }

    public function getFullNameAttribute(): string
    {
        return $this->last_name.', '.$this->first_name;
    }
}
