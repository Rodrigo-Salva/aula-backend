<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Teacher extends Model
{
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
