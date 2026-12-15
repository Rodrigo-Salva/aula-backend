<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class AssessmentCriterion extends Model
{
    use BelongsToSchool;

    protected $fillable = ['competency_id', 'name', 'description', 'position'];

    public function competency()
    {
        return $this->belongsTo(Competency::class);
    }
}
