<?php

declare(strict_types=1);

namespace App\Actions\v1\Document;

use App\DTOs\v1\Document\UploadDocumentDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Resources\v1\StudentDocumentResource;
use App\Models\StudentDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Guarda un documento en el almacenamiento privado y lo deja pendiente de revisión. */
class UploadDocumentAction
{
    protected $element;

    public function __construct(StudentDocument $element)
    {
        $this->element = $element;
    }

    public function execute(UploadDocumentDto $dto): JsonResponse
    {
        return $this
            ->uploadDocument($dto)
            ->buildResponse();
    }

    protected function uploadDocument(UploadDocumentDto $dto): self
    {
        $file = $dto->file;
        $path = $file->store('student-documents/'.$dto->student->id, 'local');
        abort_unless($path, 500, 'No se pudo guardar el documento.');
        try {
            DB::transaction(function () use ($dto, $file, $path) {
                $this->element->student_id = $dto->student->id;
                $this->element->user_id = $dto->userId;
                $this->element->kind = $dto->kind;
                $this->element->original_name = mb_substr(basename($file->getClientOriginalName()), 0, 255);
                $this->element->path = $path;
                $this->element->mime = $file->getMimeType();
                $this->element->status = 'pending';
                $this->element->save();
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        return $this;
    }

    protected function buildResponse(): JsonResponse
    {
        return ApiResponse::createResponse()
            ->withData(new StudentDocumentResource($this->element))
            ->withMessage(trans('custom.message.create.success', ['name' => trans('custom.attribute.document')]))
            ->build();
    }
}
