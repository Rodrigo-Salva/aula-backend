<?php

namespace App\DTOs\v1\Enrollment;

use Illuminate\Foundation\Http\FormRequest;

final readonly class EnrollStudentDto
{
    public function __construct(
        public int $studentId,
        public int $classroomId,
        public int $userId,
        public string $enrolledOn,
        public ?string $notes = null,
    ) {}

    public static function fromRequest(FormRequest $request): self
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
