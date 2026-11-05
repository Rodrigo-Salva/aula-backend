<?php

namespace App\Actions\v1\Document;

use App\DTOs\v1\Document\UploadDocumentDto;
use App\Models\Student;
use App\Models\StudentDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Guarda un documento en el almacenamiento privado y lo deja pendiente de revisión. */
class UploadDocumentAction
{
    public function execute(Student $student, UploadDocumentDto $dto): StudentDocument
    {
        $file = $dto->file;
        $path = $file->store('student-documents/'.$student->id, 'local');
        abort_unless($path, 500, 'No se pudo guardar el documento.');
        try {
            return DB::transaction(fn () => StudentDocument::create([
                'student_id' => $student->id, 'user_id' => $dto->userId, 'kind' => $dto->kind,
                'original_name' => mb_substr(basename($file->getClientOriginalName()), 0, 255),
                'path' => $path, 'mime' => $file->getMimeType(), 'status' => 'pending',
            ]));
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }
    }
}
