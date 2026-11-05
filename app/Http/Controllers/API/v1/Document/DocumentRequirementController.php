<?php

namespace App\Http\Controllers\API\v1\Document;

use App\Actions\Document\UpdateDocumentRequirementsAction;
use App\DTOs\Document\UpdateDocumentRequirementsDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Document\UpdateDocumentRequirementsRequest;
use App\Http\Resources\AcademicYearResource;
use App\Models\AcademicYear;

class DocumentRequirementController extends Controller
{
    public function update(UpdateDocumentRequirementsRequest $request, AcademicYear $year, UpdateDocumentRequirementsAction $action): AcademicYearResource
    {
        $action->execute($year, UpdateDocumentRequirementsDto::fromRequest($request));

        return new AcademicYearResource($year->refresh()->load('documentRequirements'));
    }
}
