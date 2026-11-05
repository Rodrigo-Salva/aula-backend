<?php

declare(strict_types=1);

namespace App\DTOs\v1\Document;

use App\Http\Requests\API\v1\Document\UploadDocumentRequest;
use App\Models\Student;
use Illuminate\Http\UploadedFile;

class UploadDocumentDto
{
    public function __construct(
        public Student $student,
        public string $kind,
        public UploadedFile $file,
        public int $userId
    ) {}

    public static function fromRequest(UploadDocumentRequest $request): UploadDocumentDto
    {
        return new UploadDocumentDto(
            student: $request->route('student'),
            kind: $request->validated('kind'),
            file: $request->file('file'),
            userId: $request->user()->id
        );
    }
}
