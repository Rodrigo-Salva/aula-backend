<?php

namespace App\Actions\v1\Document;

use App\DTOs\v1\Document\ReviewDocumentDto;
use App\Models\StudentDocument;
use App\Services\DocumentCompliance;
use Illuminate\Support\Facades\DB;

/** Aprueba o rechaza un documento y recalcula el estado de admisión de las matrículas del alumno. */
class ReviewDocumentAction
{
    public function __construct(private DocumentCompliance $compliance) {}

    public function execute(StudentDocument $document, ReviewDocumentDto $dto): void
    {
        DB::transaction(function () use ($document, $dto) {
            $document->update(['status' => $dto->status, 'review_note' => $dto->note, 'reviewed_by' => $dto->reviewerId, 'reviewed_at' => now()]);
            $this->compliance->syncStudent($document->student);
        });
    }
}
