<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class SchoolSetting extends Model
{
    use BelongsToSchool;

    protected $fillable = ['name', 'address', 'phone', 'accent', 'logo_path', 'document_policy', 'provisional_days'];
}
