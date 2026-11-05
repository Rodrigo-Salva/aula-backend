<?php

namespace App\DTOs\v1\User;

use Illuminate\Foundation\Http\FormRequest;

final readonly class LinkGuardianStudentsDto
{
    /** @param  int[]  $studentIds */
    public function __construct(public array $studentIds) {}

    public static function fromRequest(FormRequest $request): self
    {
        return new self(array_map('intval', $request->validated()['student_ids'] ?? []));
    }
}
