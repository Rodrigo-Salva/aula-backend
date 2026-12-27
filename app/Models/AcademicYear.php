<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class AcademicYear extends Model
{
    use BelongsToSchool;

    protected $fillable = ['name', 'starts_on', 'ends_on', 'is_open'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'is_open' => 'boolean'];
    }

    public function classrooms()
    {
        return $this->hasMany(Classroom::class);
    }

    public function terms()
    {
        return $this->hasMany(AcademicTerm::class)->orderBy('number');
    }

    public function documentRequirements()
    {
        return $this->hasMany(DocumentRequirement::class);
    }

    protected static function booted(): void
    {
        static::created(fn (AcademicYear $year) => $year->createDefaultTerms());
    }

    /** Divide el año en cuatro bimestres consecutivos. */
    public function createDefaultTerms(): void
    {
        $start = Carbon::parse($this->starts_on);
        $end = Carbon::parse($this->ends_on);
        $days = max(4, $start->diffInDays($end) + 1);
        for ($number = 1; $number <= 4; $number++) {
            $this->terms()->create([
                'number' => $number,
                'name' => $number.'.º bimestre',
                'starts_on' => $start->copy()->addDays((int) floor(($number - 1) * $days / 4)),
                'ends_on' => $number === 4 ? $end : $start->copy()->addDays((int) floor($number * $days / 4) - 1),
            ]);
        }
    }
}
