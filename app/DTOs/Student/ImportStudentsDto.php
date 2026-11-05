<?php

namespace App\DTOs\Student;

use Illuminate\Foundation\Http\FormRequest;

final readonly class ImportStudentsDto
{
    public function __construct(public string $path) {}

    public static function fromRequest(FormRequest $request): self
    {
        return new self($request->file('file')->getRealPath());
    }
}
