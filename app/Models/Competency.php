<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class Competency extends Model
{
    use BelongsToSchool;

    protected $fillable = ['academic_year_id', 'course_id', 'code', 'name', 'description', 'weight', 'position', 'active'];

    protected function casts(): array
    {
        return ['weight' => 'decimal:2', 'active' => 'boolean'];
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function criteria()
    {
        return $this->hasMany(AssessmentCriterion::class)->orderBy('position');
    }

    public function scores()
    {
        return $this->hasMany(CompetencyScore::class);
    }
}
