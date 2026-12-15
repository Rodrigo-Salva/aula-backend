<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class Charge extends Model
{
    use BelongsToSchool;

    protected $fillable = ['enrollment_id', 'concept', 'due_on', 'amount_cents', 'base_amount_cents', 'late_fee_cents', 'financial_aid_id', 'payment_agreement_id', 'cancelled_at', 'cancellation_reason'];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'cancelled_at' => 'datetime', 'amount_cents' => 'integer', 'base_amount_cents' => 'integer', 'late_fee_cents' => 'integer'];
    }

    public function enrollment()
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function adjustments()
    {
        return $this->hasMany(ChargeAdjustment::class);
    }

    public function financialAid()
    {
        return $this->belongsTo(FinancialAid::class);
    }

    public function paymentAgreement()
    {
        return $this->belongsTo(PaymentAgreement::class);
    }

    public function getPaidCentsAttribute(): int
    {
        return (int) $this->payments->whereNull('voided_at')->sum('amount_cents');
    }

    public function getBalanceCentsAttribute(): int
    {
        return $this->cancelled_at ? 0 : max(0, $this->amount_cents - $this->paid_cents);
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->cancelled_at ? 'Anulada' : ($this->balance_cents === 0 ? 'Pagada' : ($this->due_on->lt(today()) ? 'Vencida' : 'Pendiente'));
    }
}
