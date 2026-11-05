<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolSetting extends Model
{
    protected $fillable = ['name', 'address', 'phone', 'accent', 'logo_path', 'document_policy', 'provisional_days'];
}
