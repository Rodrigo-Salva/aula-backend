<?php

declare(strict_types=1);

namespace App\Actions\v1\Billing;

use App\DTOs\v1\Billing\ReasonDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Resources\v1\PaymentResource;
use App\Models\Charge;
use App\Models\Payment;
use App\Services\CashClosingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class VoidPaymentAction
{
    protected $element;

    protected $cash;

    public function __construct(Payment $element, ?CashClosingService $cash = null)
    {
        $this->element = $element;
        $this->cash = $cash ?? app(CashClosingService::class);
    }

    public function execute(ReasonDto $dto): JsonResponse
    {
        return $this
            ->voidPayment($dto)
            ->buildResponse();
    }

    protected function voidPayment(ReasonDto $dto): self
    {
        DB::transaction(function () use ($dto) {
            $this->cash->assertOpen($this->element->paid_on->toDateString());
            Charge::lockForUpdate()->findOrFail($this->element->charge_id);
            $record = Payment::lockForUpdate()->findOrFail($this->element->id);
            if (! $record->voided_at) {
                $record->update(['voided_at' => now(), 'void_reason' => $dto->reason]);
            }
        }, 3);

        return $this;
    }

    protected function buildResponse(): JsonResponse
    {
        return ApiResponse::createResponse()
            ->withData(new PaymentResource($this->element->refresh()))
            ->withMessage(trans('custom.message.void.success', ['name' => trans('custom.attribute.payment')]))
            ->build();
    }
}
