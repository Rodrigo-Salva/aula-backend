<?php

declare(strict_types=1);

namespace App\Actions\v1\Billing;

use App\DTOs\v1\Billing\ReasonDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Resources\v1\CashClosingResource;
use App\Models\CashClosing;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReopenCashAction
{
    protected $element;

    public function __construct(CashClosing $element)
    {
        $this->element = $element;
    }

    public function execute(ReasonDto $dto): JsonResponse
    {
        return $this
            ->reopenCash($dto)
            ->buildResponse();
    }

    protected function reopenCash(ReasonDto $dto): self
    {
        DB::transaction(function () use ($dto) {
            $record = CashClosing::lockForUpdate()->findOrFail($this->element->id);
            if (! $record->is_closed) {
                throw ValidationException::withMessages(['reason' => 'La caja ya está abierta.']);
            }
            $record->update(['reopened_by' => $dto->userId, 'reopened_at' => now(), 'reopen_reason' => $dto->reason]);
        }, 3);

        return $this;
    }

    protected function buildResponse(): JsonResponse
    {
        return ApiResponse::createResponse()
            ->withData(new CashClosingResource($this->element->refresh()))
            ->withMessage(trans('custom.message.reopen.success', ['name' => trans('custom.attribute.cash_closing')]))
            ->build();
    }
}
