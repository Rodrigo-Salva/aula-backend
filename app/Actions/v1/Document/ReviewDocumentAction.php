<?php

declare(strict_types=1);

namespace App\Actions\v1\Document;

use App\DTOs\v1\Document\ReviewDocumentDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Resources\v1\StudentDocumentResource;
use App\Models\StudentDocument;
use App\Services\DocumentCompliance;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/** Aprueba o rechaza un documento y recalcula el estado de admisión de las matrículas del alumno. */
class ReviewDocumentAction
{
    protected $element;

    protected $compliance;

    public function __construct(StudentDocument $element, ?DocumentCompliance $compliance = null)
    {
        $this->element = $element;
        $this->compliance = $compliance ?? app(DocumentCompliance::class);
    }

    public function execute(ReviewDocumentDto $dto): JsonResponse
    {
        return $this
            ->reviewDocument($dto)
            ->buildResponse();
    }

    protected function reviewDocument(ReviewDocumentDto $dto): self
    {
        DB::transaction(function () use ($dto) {
            $this->element->update(['status' => $dto->status, 'review_note' => $dto->note, 'reviewed_by' => $dto->reviewerId, 'reviewed_at' => now()]);
            $this->compliance->syncStudent($this->element->student);
        });

        return $this;
    }

    protected function buildResponse(): JsonResponse
    {
        return ApiResponse::createResponse()
            ->withData(new StudentDocumentResource($this->element->refresh()->load('reviewer')))
            ->withMessage(trans('custom.message.update.success', ['name' => trans('custom.attribute.document')]))
            ->build();
    }
}
