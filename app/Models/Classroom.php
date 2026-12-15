<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;

class Classroom extends Model
{
    use BelongsToSchool;

    protected $fillable = ['academic_year_id', 'level', 'grade', 'section', 'capacity', 'tutor'];

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function courses()
    {
        return $this->belongsToMany(Course::class)
            ->withPivotValue('school_id', app(TenantContext::class)->id() ?? $this->school_id ?? 1);
    }

    public function lessons()
    {
        return $this->hasMany(Lesson::class);
    }

    public function getLabelAttribute(): string
    {
        return $this->level.' · '.$this->grade.($this->level === 'Inicial' ? ' años ' : '° ').$this->section;
    }
}
