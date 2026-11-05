<?php

namespace App\Actions\v1\Billing;

use App\DTOs\v1\Billing\RegisterPaymentDto;
use App\Models\Charge;
use App\Models\Payment;
use App\Services\CashClosingService;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Registra un pago parcial o total. Es idempotente por `request_id`. */
class RegisterPaymentAction
{
    public function __construct(private CashClosingService $cash) {}

    public function execute(Charge $charge, RegisterPaymentDto $dto): Payment
    {
        $amount = Money::toCents($dto->amount);

        return DB::transaction(function () use ($charge, $dto, $amount) {
            $this->cash->assertOpen($dto->paidOn);
            $record = Charge::lockForUpdate()->findOrFail($charge->id);
            $previous = Payment::where('request_id', $dto->requestId)->first();
            if ($previous) {
                return $this->replay($previous, $record, $dto, $amount);
            }
            $paid = (int) $record->payments()->whereNull('voided_at')->sum('amount_cents');
            if ($record->cancelled_at || $amount > $record->amount_cents - $paid) {
                throw ValidationException::withMessages(['amount' => 'La cuota está anulada o el importe supera el saldo pendiente.']);
            }

            return Payment::create([
                'charge_id' => $record->id, 'user_id' => $dto->userId, 'amount_cents' => $amount,
                'request_id' => $dto->requestId, 'paid_on' => $dto->paidOn, 'method' => $dto->method, 'reference' => $dto->reference,
            ]);
        }, 3);
    }

    /** Un reintento con el mismo `request_id` devuelve el pago original si los datos coinciden. */
    private function replay(Payment $previous, Charge $charge, RegisterPaymentDto $dto, int $amount): Payment
    {
        $same = $previous->charge_id === $charge->id && $previous->amount_cents === $amount
            && $previous->paid_on->toDateString() === $dto->paidOn && $previous->method === $dto->method
            && $previous->reference === $dto->reference;
        if (! $same) {
            throw ValidationException::withMessages(['amount' => 'La solicitud ya fue utilizada. Recarga el formulario.']);
        }

        return $previous;
    }
}
