<?php

namespace App\DTOs\v1\Document;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

final readonly class UploadDocumentDto
{
    public function __construct(public string $kind, public UploadedFile $file, public int $userId) {}

    public static function fromRequest(FormRequest $request): self
    {
        return new self($request->validated()['kind'], $request->file('file'), $request->user()->id);
    }
}
