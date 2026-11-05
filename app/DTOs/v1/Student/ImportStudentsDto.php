<?php

declare(strict_types=1);

namespace App\DTOs\v1\Student;

use App\Http\Requests\API\v1\Student\ImportStudentsRequest;

class ImportStudentsDto
{
    public function __construct(public string $path) {}

    public static function fromRequest(ImportStudentsRequest $request): self
    {
        return new self($request->file('file')->getRealPath());
    }
}
