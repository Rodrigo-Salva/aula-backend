<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class StudentDocument extends Model
{
    use BelongsToSchool;

    public const KINDS = ['dni' => 'DNI / documento de identidad', 'birth' => 'Partida de nacimiento', 'certificate' => 'Certificado de estudios', 'photo' => 'Fotografía'];

    public const STATUSES = ['pending' => 'Por revisar', 'approved' => 'Aprobado', 'rejected' => 'Observado'];

    protected $fillable = ['student_id', 'user_id', 'kind', 'original_name', 'path', 'mime', 'status', 'review_note', 'reviewed_by', 'reviewed_at'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
