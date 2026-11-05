<?php

namespace App\DTOs\v1\Enrollment;

use Illuminate\Foundation\Http\FormRequest;

final readonly class TransferEnrollmentDto
{
    public function __construct(public int $targetClassroomId, public string $reason, public int $userId) {}

    public static function fromRequest(FormRequest $request): self
    {
        $data = $request->validated();

        return new self((int) $data['classroom_id'], $data['reason'], $request->user()->id);
    }
}
