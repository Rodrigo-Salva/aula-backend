<?php

declare(strict_types=1);

namespace App\Actions\v1\Term;

use App\DTOs\v1\Term\ChangeTermStatusDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Resources\v1\AcademicTermResource;
use App\Models\AcademicTerm;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Abre, cierra o publica un bimestre. Reabrir exige un motivo y publicar exige haberlo cerrado. */
class ChangeTermStatusAction
{
    protected $element;

    public function __construct(AcademicTerm $element)
    {
        $this->element = $element;
    }

    public function execute(ChangeTermStatusDto $dto): JsonResponse
    {
        return $this
            ->changeStatus($dto)
            ->buildResponse();
    }

    protected function changeStatus(ChangeTermStatusDto $dto): self
    {
        DB::transaction(function () use ($dto) {
            $record = AcademicTerm::lockForUpdate()->findOrFail($this->element->id);
            if ($record->status === $dto->status) {
                return;
            }
            if ($dto->status === 'published' && $record->status !== 'closed') {
                throw ValidationException::withMessages(['status' => 'Cierra el bimestre antes de publicarlo.']);
            }
            if ($dto->status === 'open' && blank($dto->reason)) {
                throw ValidationException::withMessages(['reason' => 'Indica por qué se reabre el bimestre.']);
            }
            $closing = in_array($dto->status, ['closed', 'published'], true);
            $publishing = $dto->status === 'published';
            $record->update([
                'status' => $dto->status,
                'closed_by' => $closing ? ($record->closed_by ?: $dto->userId) : null,
                'closed_at' => $closing ? ($record->closed_at ?: now()) : null,
                'published_by' => $publishing ? $dto->userId : null,
                'published_at' => $publishing ? now() : null,
                'change_reason' => $dto->reason,
            ]);
        }, 3);

        return $this;
    }

    protected function buildResponse(): JsonResponse
    {
        return ApiResponse::createResponse()
            ->withData(new AcademicTermResource($this->element->refresh()))
            ->withMessage(trans('custom.message.update.success', ['name' => trans('custom.attribute.term')]))
            ->build();
    }
}
