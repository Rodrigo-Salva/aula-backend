<?php

namespace App\DTOs\v1\Enrollment;

use Illuminate\Foundation\Http\FormRequest;

final readonly class ChangeEnrollmentStatusDto
{
    public function __construct(public string $status, public ?string $reason = null) {}

    public static function fromRequest(FormRequest $request): self
    {
        $data = $request->validated();

        return new self($data['status'], $data['reason'] ?? null);
    }
}
