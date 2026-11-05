<?php

namespace App\Http\Controllers;

use App\Actions\Document\UpdateDocumentRequirementsAction;
use App\DTOs\Document\UpdateDocumentRequirementsDto;
use App\Http\Requests\Document\UpdateDocumentRequirementsRequest;
use App\Models\AcademicYear;

class DocumentRequirementController extends Controller
{
    public function update(UpdateDocumentRequirementsRequest $request, AcademicYear $year, UpdateDocumentRequirementsAction $action)
    {
        $action->execute($year, UpdateDocumentRequirementsDto::fromRequest($request));

        return back()->with('success', 'Requisitos documentales actualizados.');
    }
}
