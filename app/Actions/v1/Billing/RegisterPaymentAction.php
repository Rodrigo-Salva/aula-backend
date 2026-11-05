<?php

declare(strict_types=1);

namespace App\Actions\v1\Billing;

use App\DTOs\v1\Billing\RegisterPaymentDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Resources\v1\PaymentResource;
use App\Models\Charge;
use App\Models\Payment;
use App\Services\CashClosingService;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Registra un pago parcial o total. Es idempotente por `request_id`. */
class RegisterPaymentAction
{
    protected $element;

    protected $cash;

    protected $payment;

    public function __construct(Charge $element, ?CashClosingService $cash = null)
    {
        $this->element = $element;
        $this->cash = $cash ?? app(CashClosingService::class);
    }

    public function execute(RegisterPaymentDto $dto): JsonResponse
    {
        return $this
            ->registerPayment($dto)
            ->buildResponse();
    }

    /** Pago registrado (útil fuera de HTTP: seeders, comandos y pruebas). */
    public function getPayment(): Payment
    {
        return $this->payment;
    }

    protected function registerPayment(RegisterPaymentDto $dto): self
    {
        $amount = Money::toCents($dto->amount);

        $this->payment = DB::transaction(function () use ($dto, $amount) {
            $this->cash->assertOpen($dto->paidOn);
            $record = Charge::lockForUpdate()->findOrFail($this->element->id);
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

        return $this;
    }

    /** Un reintento con el mismo `request_id` devuelve el pago original si los datos coinciden. */
    protected function replay(Payment $previous, Charge $charge, RegisterPaymentDto $dto, int $amount): Payment
    {
        $same = $previous->charge_id === $charge->id && $previous->amount_cents === $amount
            && $previous->paid_on->toDateString() === $dto->paidOn && $previous->method === $dto->method
            && $previous->reference === $dto->reference;
        if (! $same) {
            throw ValidationException::withMessages(['amount' => 'La solicitud ya fue utilizada. Recarga el formulario.']);
        }

        return $previous;
    }

    protected function buildResponse(): JsonResponse
    {
        return ApiResponse::createResponse()
            ->withData(new PaymentResource($this->payment))
            ->withMessage(trans('custom.message.create.success', ['name' => trans('custom.attribute.payment')]))
            ->build();
    }
}
