<?php

namespace App\DTOs\v1\Promotion;

use Illuminate\Foundation\Http\FormRequest;

final readonly class RenewEnrollmentsDto
{
    public function __construct(
        public int $sourceClassroomId,
        public int $targetClassroomId,
        public string $enrolledOn,
        public int $userId,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        $data = $request->validated();

        return new self((int) $data['source_id'], (int) $data['target_id'], $data['enrolled_on'], $request->user()->id);
    }
}
