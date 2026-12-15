<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class DocumentRequirement extends Model
{
    use BelongsToSchool;

    protected $fillable = ['academic_year_id', 'level', 'kind'];

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }
}
