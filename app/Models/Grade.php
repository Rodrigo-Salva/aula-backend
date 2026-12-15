<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class Grade extends Model
{
    use BelongsToSchool;

    public const MARKS = ['AD' => 'Logro destacado', 'A' => 'Logro esperado', 'B' => 'En proceso', 'C' => 'En inicio'];

    protected $fillable = ['enrollment_id', 'course_id', 'user_id', 'term', 'mark', 'comment'];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function enrollment()
    {
        return $this->belongsTo(Enrollment::class);
    }
}
