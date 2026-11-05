<?php

namespace App\Http\Controllers\API\v1\Document;

use App\Actions\v1\Document\UpdateDocumentRequirementsAction;
use App\DTOs\v1\Document\UpdateDocumentRequirementsDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\v1\Document\UpdateDocumentRequirementsRequest;
use App\Models\AcademicYear;
use Illuminate\Http\JsonResponse;

class DocumentRequirementController extends Controller
{
    public function update(UpdateDocumentRequirementsRequest $request, AcademicYear $year): JsonResponse
    {
        return (new UpdateDocumentRequirementsAction($year))->execute(UpdateDocumentRequirementsDto::fromRequest($request));
    }
}
