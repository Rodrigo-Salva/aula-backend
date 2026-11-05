<?php

declare(strict_types=1);

namespace App\DTOs\v1\Enrollment;

use App\Http\Requests\API\v1\Enrollment\TransferEnrollmentRequest;

class TransferEnrollmentDto
{
    public function __construct(public int $targetClassroomId, public string $reason, public int $userId) {}

    public static function fromRequest(TransferEnrollmentRequest $request): self
    {
        $data = $request->validated();

        return new self((int) $data['classroom_id'], $data['reason'], $request->user()->id);
    }
}
