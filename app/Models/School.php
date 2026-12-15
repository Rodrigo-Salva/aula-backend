<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class School extends Model
{
    public const STATUSES = ['active', 'suspended'];

    protected $fillable = [
        'name', 'slug', 'status', 'timezone', 'currency', 'locale', 'accent', 'logo_path', 'limits',
    ];

    protected $attributes = [
        'status' => 'active',
        'timezone' => 'America/Lima',
        'currency' => 'PEN',
        'locale' => 'es-PE',
        'accent' => '#176b52',
    ];

    protected function casts(): array
    {
        return ['limits' => 'array'];
    }

    protected function active(): Attribute
    {
        return Attribute::get(fn (): bool => $this->status === 'active');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function settings(): HasOne
    {
        return $this->hasOne(SchoolSetting::class);
    }
}
