<?php

namespace App\Services;

use App\Models\Charge;
use App\Models\Enrollment;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BillingService
{
    public static function cents(string $amount): int
    {
        if (! preg_match('/^\d{1,6}(\.\d{1,2})?$/', $amount)) {
            throw ValidationException::withMessages(['amount' => 'Ingresa un importe válido con hasta dos decimales.']);
        }
        [$whole, $decimal] = array_pad(explode('.', $amount), 2, '');
        $cents = ((int) $whole * 100) + (int) str_pad($decimal, 2, '0');
        if ($cents < 1) {
            throw ValidationException::withMessages(['amount' => 'El importe debe ser mayor a cero.']);
        }

        return $cents;
    }

    public function createCharges(array $data): void
    {
        $amount = self::cents((string) $data['amount']);
        DB::transaction(function () use ($data, $amount) {
            $enrollment = Enrollment::lockForUpdate()->findOrFail($data['enrollment_id']);
            if ($enrollment->status !== 'active') {
                throw ValidationException::withMessages(['enrollment_id' => 'La matrícula debe estar activa.']);
            }
            for ($i = 0; $i < (int) $data['installments']; $i++) {
                $due = Carbon::parse($data['due_on'])->addMonthsNoOverflow($i)->format('Y-m-d');
                $concept = $data['concept'];
                if (Charge::where('enrollment_id', $enrollment->id)->where('concept', $concept)->whereDate('due_on', $due)->exists()) {
                    throw ValidationException::withMessages(['concept' => 'Ya existe una cuota con ese concepto y vencimiento. No se creó ninguna cuota.']);
                }
                Charge::create(['enrollment_id' => $enrollment->id, 'concept' => $concept, 'due_on' => $due, 'amount_cents' => $amount]);
            }
        }, 3);
    }

    public function pay(Charge $charge, array $data, int $userId): Payment
    {
        $amount = self::cents((string) $data['amount']);

        return DB::transaction(function () use ($charge, $data, $userId, $amount) {
            app(CashClosingService::class)->assertOpen($data['paid_on']);
            $record = Charge::lockForUpdate()->findOrFail($charge->id);
            $previous = Payment::where('request_id', $data['request_id'])->first();
            if ($previous) {
                if ($previous->charge_id !== $record->id || $previous->amount_cents !== $amount || $previous->paid_on->toDateString() !== $data['paid_on'] || $previous->method !== $data['method'] || $previous->reference !== ($data['reference'] ?? null)) {
                    throw ValidationException::withMessages(['amount' => 'La solicitud ya fue utilizada. Recarga el formulario.']);
                }

                return $previous;
            }
            $paid = (int) $record->payments()->whereNull('voided_at')->sum('amount_cents');
            if ($record->cancelled_at || $amount > $record->amount_cents - $paid) {
                throw ValidationException::withMessages(['amount' => 'La cuota está anulada o el importe supera el saldo pendiente.']);
            }

            return Payment::create(['charge_id' => $record->id, 'user_id' => $userId, 'amount_cents' => $amount,
                'request_id' => $data['request_id'], 'paid_on' => $data['paid_on'], 'method' => $data['method'], 'reference' => $data['reference'] ?? null]);
        }, 3);
    }

    public function voidPayment(Payment $payment, string $reason): void
    {
        DB::transaction(function () use ($payment, $reason) {
            app(CashClosingService::class)->assertOpen($payment->paid_on->toDateString());
            Charge::lockForUpdate()->findOrFail($payment->charge_id);
            $record = Payment::lockForUpdate()->findOrFail($payment->id);
            if (! $record->voided_at) {
                $record->update(['voided_at' => now(), 'void_reason' => $reason]);
            }
        }, 3);
    }

    public function cancelCharge(Charge $charge, string $reason): void
    {
        DB::transaction(function () use ($charge, $reason) {
            $record = Charge::lockForUpdate()->findOrFail($charge->id);
            if ($record->payments()->whereNull('voided_at')->exists()) {
                throw ValidationException::withMessages(['reason' => 'Primero anula los pagos asociados a esta cuota.']);
            }
            if (! $record->cancelled_at) {
                $record->update(['cancelled_at' => now(), 'cancellation_reason' => $reason]);
            }
        }, 3);
    }
}
