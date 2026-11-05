<?php

declare(strict_types=1);

namespace App\Actions\v1\Billing;

use App\DTOs\v1\Billing\ReasonDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Resources\v1\ChargeResource;
use App\Models\Charge;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelChargeAction
{
    protected $element;

    public function __construct(Charge $element)
    {
        $this->element = $element;
    }

    public function execute(ReasonDto $dto): JsonResponse
    {
        return $this
            ->cancelCharge($dto)
            ->buildResponse();
    }

    protected function cancelCharge(ReasonDto $dto): self
    {
        DB::transaction(function () use ($dto) {
            $record = Charge::lockForUpdate()->findOrFail($this->element->id);
            if ($record->payments()->whereNull('voided_at')->exists()) {
                throw ValidationException::withMessages(['reason' => 'Primero anula los pagos asociados a esta cuota.']);
            }
            if (! $record->cancelled_at) {
                $record->update(['cancelled_at' => now(), 'cancellation_reason' => $dto->reason]);
            }
        }, 3);

        return $this;
    }

    protected function buildResponse(): JsonResponse
    {
        return ApiResponse::createResponse()
            ->withData(new ChargeResource($this->element->refresh()->load('payments')))
            ->withMessage(trans('custom.message.cancel.success', ['name' => trans('custom.attribute.charge')]))
            ->build();
    }
}
