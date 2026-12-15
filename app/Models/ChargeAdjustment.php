<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class ChargeAdjustment extends Model
{
    use BelongsToSchool;

    protected $fillable = ['charge_id', 'user_id', 'type', 'amount_cents', 'reason'];

    protected function casts(): array
    {
        return ['amount_cents' => 'integer'];
    }

    public function charge()
    {
        return $this->belongsTo(Charge::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
