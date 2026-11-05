<?php

declare(strict_types=1);

namespace App\DTOs\v1\User;

use App\Http\Requests\API\v1\User\LinkGuardianStudentsRequest;

class LinkGuardianStudentsDto
{
    /** @param  int[]  $studentIds */
    public function __construct(public array $studentIds) {}

    public static function fromRequest(LinkGuardianStudentsRequest $request): self
    {
        return new self(array_map('intval', $request->validated()['student_ids'] ?? []));
    }
}
