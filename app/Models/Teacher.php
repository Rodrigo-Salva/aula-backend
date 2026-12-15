<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class Teacher extends Model
{
    use BelongsToSchool;

    protected $fillable = ['document', 'name', 'email', 'phone', 'specialty', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function lessons()
    {
        return $this->hasMany(Lesson::class);
    }
}
