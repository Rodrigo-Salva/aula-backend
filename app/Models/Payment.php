<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use BelongsToSchool;

    protected $fillable = ['charge_id', 'user_id', 'request_id', 'amount_cents', 'paid_on', 'method', 'reference', 'voided_at', 'void_reason'];

    protected function casts(): array
    {
        return ['paid_on' => 'date', 'voided_at' => 'datetime', 'amount_cents' => 'integer'];
    }

    public function charge()
    {
        return $this->belongsTo(Charge::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getCodeAttribute(): string
    {
        return 'REC-'.str_pad((string) $this->id, 7, '0', STR_PAD_LEFT);
    }
}
