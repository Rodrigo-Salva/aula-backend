<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use BelongsToSchool;

    public const STATUSES = ['present' => 'Presente', 'absent' => 'Falta', 'late' => 'Tardanza', 'excused' => 'Justificada'];

    protected $fillable = ['enrollment_id', 'classroom_id', 'user_id', 'on_date', 'status', 'note', 'correction_reason', 'corrected_by', 'corrected_at'];

    protected function casts(): array
    {
        return ['on_date' => 'date', 'corrected_at' => 'datetime'];
    }

    public function enrollment()
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function classroom()
    {
        return $this->belongsTo(Classroom::class);
    }
}
