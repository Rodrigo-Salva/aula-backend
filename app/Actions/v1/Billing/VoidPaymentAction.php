<?php

namespace App\Actions\v1\Billing;

use App\DTOs\v1\Billing\ReasonDto;
use App\Models\Charge;
use App\Models\Payment;
use App\Services\CashClosingService;
use Illuminate\Support\Facades\DB;

class VoidPaymentAction
{
    public function __construct(private CashClosingService $cash) {}

    public function execute(Payment $payment, ReasonDto $dto): void
    {
        DB::transaction(function () use ($payment, $dto) {
            $this->cash->assertOpen($payment->paid_on->toDateString());
            Charge::lockForUpdate()->findOrFail($payment->charge_id);
            $record = Payment::lockForUpdate()->findOrFail($payment->id);
            if (! $record->voided_at) {
                $record->update(['voided_at' => now(), 'void_reason' => $dto->reason]);
            }
        }, 3);
    }
}
