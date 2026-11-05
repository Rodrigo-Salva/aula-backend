<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Charge extends Model
{
    protected $fillable = ['enrollment_id', 'concept', 'due_on', 'amount_cents', 'cancelled_at', 'cancellation_reason'];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'cancelled_at' => 'datetime', 'amount_cents' => 'integer'];
    }

    public function enrollment()
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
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
