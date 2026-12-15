<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class AdmissionApplication extends Model
{
    use BelongsToSchool;

    public const STATUSES = ['draft', 'submitted', 'under_review', 'accepted', 'rejected', 'enrolled'];

    protected $fillable = ['applicant_id', 'academic_year_id', 'level', 'grade', 'status', 'notes', 'reviewed_by', 'reviewed_at', 'enrollment_id'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function applicant()
    {
        return $this->belongsTo(Applicant::class);
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function evaluations()
    {
        return $this->hasMany(AdmissionEvaluation::class);
    }

    public function documents()
    {
        return $this->hasMany(AdmissionDocument::class);
    }

    public function enrollment()
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
