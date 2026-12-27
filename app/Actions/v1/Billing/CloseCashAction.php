<?php

declare(strict_types=1);

namespace App\Actions\v1\Billing;

use App\DTOs\v1\Billing\CloseCashDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Resources\v1\CashClosingResource;
use App\Models\CashClosing;
use App\Models\Payment;
use App\Services\CashClosingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Cierra la caja de una fecha y guarda los totales por medio de pago. */
class CloseCashAction
{
    protected $element;

    public function __construct(CashClosing $element)
    {
        $this->element = $element;
    }

    public function execute(CloseCashDto $dto): JsonResponse
    {
        return $this
            ->closeCash($dto)
            ->buildResponse();
    }

    protected function closeCash(CloseCashDto $dto): self
    {
        $this->element = DB::transaction(function () use ($dto) {
            app(CashClosingService::class)->lockDate($dto->closedOn);
            $record = CashClosing::whereDate('closed_on', $dto->closedOn)->lockForUpdate()->first();
            if ($record?->is_closed) {
                throw ValidationException::withMessages(['closed_on' => 'La caja de esa fecha ya está cerrada.']);
            }

            return CashClosing::updateOrCreate(['closed_on' => $dto->closedOn], [
                'closed_by' => $dto->userId, 'closed_at' => now(), 'totals' => $this->totals($dto->closedOn), 'note' => $dto->note,
                'reopened_by' => null, 'reopened_at' => null, 'reopen_reason' => null,
            ]);
        }, 3);

        return $this;
    }

    protected function totals(string $date): array
    {
        return Payment::whereDate('paid_on', $date)->whereNull('voided_at')
            ->selectRaw('method, SUM(amount_cents) AS amount_cents, COUNT(*) AS payments_count')
            ->groupBy('method')->get()
            ->mapWithKeys(fn ($row) => [$row->method => ['amount_cents' => (int) $row->amount_cents, 'payments_count' => (int) $row->payments_count]])->all();
    }

    protected function buildResponse(): JsonResponse
    {
        return ApiResponse::createResponse()
            ->withData(new CashClosingResource($this->element))
            ->withMessage(trans('custom.message.close.success', ['name' => trans('custom.attribute.cash_closing')]))
            ->build();
    }
}
