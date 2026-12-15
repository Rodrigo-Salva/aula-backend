<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class CompetencyScore extends Model
{
    use BelongsToSchool;

    protected $fillable = ['competency_id', 'enrollment_id', 'user_id', 'term', 'mark', 'feedback'];

    public function competency()
    {
        return $this->belongsTo(Competency::class);
    }

    public function enrollment()
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
