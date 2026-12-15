<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class EnrollmentTransfer extends Model
{
    use BelongsToSchool;

    protected $fillable = ['enrollment_id', 'from_classroom_id', 'to_classroom_id', 'user_id', 'reason', 'occurred_on'];

    protected function casts(): array
    {
        return ['occurred_on' => 'date'];
    }

    public function fromClassroom()
    {
        return $this->belongsTo(Classroom::class, 'from_classroom_id');
    }

    public function toClassroom()
    {
        return $this->belongsTo(Classroom::class, 'to_classroom_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
