<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class AdmissionDocument extends Model
{
    use BelongsToSchool;

    public const STATUSES = ['pending', 'approved', 'rejected'];

    protected $fillable = ['admission_application_id', 'user_id', 'kind', 'original_name', 'path', 'mime', 'status', 'review_note', 'reviewed_by', 'reviewed_at'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function application()
    {
        return $this->belongsTo(AdmissionApplication::class, 'admission_application_id');
    }
}
