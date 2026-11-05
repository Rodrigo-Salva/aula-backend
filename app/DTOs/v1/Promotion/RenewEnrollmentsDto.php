<?php

declare(strict_types=1);

namespace App\DTOs\v1\Promotion;

use App\Http\Requests\API\v1\Promotion\RenewEnrollmentsRequest;

class RenewEnrollmentsDto
{
    public function __construct(
        public int $sourceClassroomId,
        public int $targetClassroomId,
        public string $enrolledOn,
        public int $userId,
    ) {}

    public static function fromRequest(RenewEnrollmentsRequest $request): self
    {
        $data = $request->validated();

        return new self((int) $data['source_id'], (int) $data['target_id'], $data['enrolled_on'], $request->user()->id);
    }
}
