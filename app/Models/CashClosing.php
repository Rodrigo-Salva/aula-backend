<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashClosing extends Model
{
    protected $fillable = ['closed_on', 'closed_by', 'closed_at', 'totals', 'note', 'reopened_by', 'reopened_at', 'reopen_reason'];

    protected function casts(): array
    {
        return ['closed_on' => 'date', 'closed_at' => 'datetime', 'reopened_at' => 'datetime', 'totals' => 'array'];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function getIsClosedAttribute(): bool
    {
        return $this->closed_at !== null && ($this->reopened_at === null || $this->closed_at->gt($this->reopened_at));
    }
}
