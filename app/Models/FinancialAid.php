<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class FinancialAid extends Model
{
    use BelongsToSchool;

    protected $fillable = ['student_id', 'academic_year_id', 'approved_by', 'type', 'percentage', 'amount_cents', 'starts_on', 'ends_on', 'reason', 'revoked_at', 'revoked_by', 'revoke_reason'];

    protected function casts(): array
    {
        return ['percentage' => 'decimal:2', 'amount_cents' => 'integer', 'starts_on' => 'date', 'ends_on' => 'date', 'revoked_at' => 'datetime'];
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function discountCents(int $baseAmount): int
    {
        $discount = $this->percentage !== null ? (int) round($baseAmount * (float) $this->percentage / 100) : (int) $this->amount_cents;

        return min($baseAmount, max(0, $discount));
    }

    public static function bestFor(Enrollment $enrollment, string $date, int $baseAmount): ?self
    {
        return self::query()->where('student_id', $enrollment->student_id)->where('academic_year_id', $enrollment->academic_year_id)
            ->whereNull('revoked_at')->whereDate('starts_on', '<=', $date)->whereDate('ends_on', '>=', $date)->get()
            ->sortByDesc(fn (self $aid) => $aid->discountCents($baseAmount))->first();
    }
}
