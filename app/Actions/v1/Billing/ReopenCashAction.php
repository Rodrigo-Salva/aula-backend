<?php

namespace App\Actions\v1\Billing;

use App\DTOs\v1\Billing\ReasonDto;
use App\Models\CashClosing;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReopenCashAction
{
    public function execute(CashClosing $closing, ReasonDto $dto): void
    {
        DB::transaction(function () use ($closing, $dto) {
            $record = CashClosing::lockForUpdate()->findOrFail($closing->id);
            if (! $record->is_closed) {
                throw ValidationException::withMessages(['reason' => 'La caja ya está abierta.']);
            }
            $record->update(['reopened_by' => $dto->userId, 'reopened_at' => now(), 'reopen_reason' => $dto->reason]);
        }, 3);
    }
}
