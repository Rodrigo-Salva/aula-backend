<?php

namespace App\Actions\v1\Billing;

use App\DTOs\v1\Billing\ReasonDto;
use App\Models\Charge;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelChargeAction
{
    public function execute(Charge $charge, ReasonDto $dto): void
    {
        DB::transaction(function () use ($charge, $dto) {
            $record = Charge::lockForUpdate()->findOrFail($charge->id);
            if ($record->payments()->whereNull('voided_at')->exists()) {
                throw ValidationException::withMessages(['reason' => 'Primero anula los pagos asociados a esta cuota.']);
            }
            if (! $record->cancelled_at) {
                $record->update(['cancelled_at' => now(), 'cancellation_reason' => $dto->reason]);
            }
        }, 3);
    }
}
