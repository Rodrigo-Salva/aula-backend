<?php

declare(strict_types=1);

namespace App\DTOs\v1\Enrollment;

use App\Http\Requests\API\v1\Enrollment\StoreEnrollmentRequest;

class EnrollStudentDto
{
    public function __construct(
        public int $studentId,
        public int $classroomId,
        public int $userId,
        public string $enrolledOn,
        public ?string $notes = null,
    ) {}

    public static function fromRequest(StoreEnrollmentRequest $request): self
    {
        return self::fromArray($request->validated(), $request->user()->id);
    }

    /** @param array{student_id: int|string, classroom_id: int|string, enrolled_on?: ?string, notes?: ?string} $data */
    public static function fromArray(array $data, int $userId): self
    {
        return new self(
            (int) $data['student_id'],
            (int) $data['classroom_id'],
            $userId,
            $data['enrolled_on'] ?? now()->toDateString(),
            $data['notes'] ?? null,
        );
    }
}
