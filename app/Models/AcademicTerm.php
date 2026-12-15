<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class AcademicTerm extends Model
{
    use BelongsToSchool;

    public const STATUSES = ['open' => 'Abierto', 'closed' => 'Cerrado', 'published' => 'Publicado'];

    protected $fillable = ['academic_year_id', 'number', 'name', 'starts_on', 'ends_on', 'status', 'closed_by', 'closed_at', 'published_by', 'published_at', 'change_reason'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'closed_at' => 'datetime', 'published_at' => 'datetime'];
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function getEditableAttribute(): bool
    {
        return $this->status === 'open';
    }
}
