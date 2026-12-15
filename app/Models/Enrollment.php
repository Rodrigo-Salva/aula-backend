<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class Enrollment extends Model
{
    use BelongsToSchool;

    protected $fillable = ['student_id', 'academic_year_id', 'classroom_id', 'user_id', 'enrolled_on', 'status', 'admission_status', 'provisional_until', 'notes', 'cancellation_reason', 'cancelled_at'];

    protected function casts(): array
    {
        return ['enrolled_on' => 'date', 'provisional_until' => 'date', 'cancelled_at' => 'datetime'];
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function charges()
    {
        return $this->hasMany(Charge::class);
    }

    public function paymentAgreements()
    {
        return $this->hasMany(PaymentAgreement::class);
    }

    public function grades()
    {
        return $this->hasMany(Grade::class);
    }

    public function competencyScores()
    {
        return $this->hasMany(CompetencyScore::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function transfers()
    {
        return $this->hasMany(EnrollmentTransfer::class);
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function classroom()
    {
        return $this->belongsTo(Classroom::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getCodeAttribute(): string
    {
        return 'MAT-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }
}
