<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class AdmissionEvaluation extends Model
{
    use BelongsToSchool;

    protected $fillable = ['admission_application_id', 'user_id', 'criterion', 'score', 'max_score', 'note'];

    protected function casts(): array
    {
        return ['score' => 'decimal:2', 'max_score' => 'decimal:2'];
    }

    public function application()
    {
        return $this->belongsTo(AdmissionApplication::class, 'admission_application_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
