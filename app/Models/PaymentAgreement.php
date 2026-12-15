<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class PaymentAgreement extends Model
{
    use BelongsToSchool;

    protected $fillable = ['enrollment_id', 'created_by', 'title', 'signed_on', 'status', 'notes'];

    protected function casts(): array
    {
        return ['signed_on' => 'date'];
    }

    public function enrollment()
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function charges()
    {
        return $this->hasMany(Charge::class);
    }
}
