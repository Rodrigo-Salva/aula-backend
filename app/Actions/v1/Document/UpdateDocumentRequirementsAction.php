<?php

namespace App\Actions\v1\Document;

use App\DTOs\v1\Document\UpdateDocumentRequirementsDto;
use App\Models\AcademicYear;
use App\Models\DocumentRequirement;
use App\Services\DocumentCompliance;
use Illuminate\Support\Facades\DB;

/** Redefine los documentos obligatorios de un año y recalcula el estado de admisión de sus matrículas. */
class UpdateDocumentRequirementsAction
{
    private const LEVELS = ['Inicial', 'Primaria', 'Secundaria'];

    public function __construct(private DocumentCompliance $compliance) {}

    public function execute(AcademicYear $year, UpdateDocumentRequirementsDto $dto): void
    {
        DB::transaction(function () use ($year, $dto) {
            $year->documentRequirements()->delete();
            foreach (self::LEVELS as $level) {
                foreach ($dto->kindsFor($level) as $kind) {
                    DocumentRequirement::create(['academic_year_id' => $year->id, 'level' => $level, 'kind' => $kind]);
                }
            }
            $year->load('documentRequirements');
            $year->classrooms()->with('enrollments.student')->get()->each(function ($classroom) {
                $classroom->enrollments->each(fn ($enrollment) => $this->compliance->apply($enrollment->load('student', 'academicYear', 'classroom')));
            });
        }, 3);
    }
}
