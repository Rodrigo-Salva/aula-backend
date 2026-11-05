<?php

declare(strict_types=1);

namespace App\DTOs\v1\Enrollment;

use App\Http\Requests\API\v1\Enrollment\UpdateEnrollmentRequest;

class ChangeEnrollmentStatusDto
{
    public function __construct(public string $status, public ?string $reason = null) {}

    public static function fromRequest(UpdateEnrollmentRequest $request): self
    {
        $data = $request->validated();

        return new self($data['status'], $data['reason'] ?? null);
    }
}
