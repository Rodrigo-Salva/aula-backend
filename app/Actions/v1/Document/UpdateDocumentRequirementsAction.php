<?php

declare(strict_types=1);

namespace App\Actions\v1\Document;

use App\DTOs\v1\Document\UpdateDocumentRequirementsDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Resources\v1\AcademicYearResource;
use App\Models\AcademicYear;
use App\Models\DocumentRequirement;
use App\Services\DocumentCompliance;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/** Redefine los documentos obligatorios de un año y recalcula el estado de admisión de sus matrículas. */
class UpdateDocumentRequirementsAction
{
    private const LEVELS = ['Inicial', 'Primaria', 'Secundaria'];

    protected $element;

    protected $compliance;

    public function __construct(AcademicYear $element, ?DocumentCompliance $compliance = null)
    {
        $this->element = $element;
        $this->compliance = $compliance ?? app(DocumentCompliance::class);
    }

    public function execute(UpdateDocumentRequirementsDto $dto): JsonResponse
    {
        return $this
            ->updateRequirements($dto)
            ->buildResponse();
    }

    protected function updateRequirements(UpdateDocumentRequirementsDto $dto): self
    {
        DB::transaction(function () use ($dto) {
            $this->element->documentRequirements()->delete();
            foreach (self::LEVELS as $level) {
                foreach ($dto->kindsFor($level) as $kind) {
                    DocumentRequirement::create(['academic_year_id' => $this->element->id, 'level' => $level, 'kind' => $kind]);
                }
            }
            $this->element->load('documentRequirements');
            $this->element->classrooms()->with('enrollments.student')->get()->each(function ($classroom) {
                $classroom->enrollments->each(fn ($enrollment) => $this->compliance->apply($enrollment->load('student', 'academicYear', 'classroom')));
            });
        }, 3);

        return $this;
    }

    protected function buildResponse(): JsonResponse
    {
        return ApiResponse::createResponse()
            ->withData(new AcademicYearResource($this->element->refresh()->load('documentRequirements')))
            ->withMessage(trans('custom.message.update.success', ['name' => trans('custom.attribute.document_requirements')]))
            ->build();
    }
}
