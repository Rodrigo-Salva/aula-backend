<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class Applicant extends Model
{
    use BelongsToSchool;

    protected $fillable = ['document', 'first_name', 'last_name', 'birth_date', 'guardian_name', 'guardian_phone', 'guardian_email', 'address'];

    protected function casts(): array
    {
        return ['birth_date' => 'date'];
    }

    public function applications()
    {
        return $this->hasMany(AdmissionApplication::class);
    }

    public function getFullNameAttribute(): string
    {
        return $this->last_name.', '.$this->first_name;
    }
}
