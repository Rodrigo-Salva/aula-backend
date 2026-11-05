<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Classroom extends Model
{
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
        return $this->belongsToMany(Course::class);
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
