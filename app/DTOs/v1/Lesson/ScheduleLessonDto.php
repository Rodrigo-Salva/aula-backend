<?php

declare(strict_types=1);

namespace App\DTOs\v1\Lesson;

use App\Http\Requests\API\v1\Lesson\ScheduleLessonRequest;

class ScheduleLessonDto
{
    public function __construct(
        public int $classroomId,
        public int $courseId,
        public int $teacherId,
        public int $weekday,
        public string $startsAt,
        public string $endsAt,
    ) {}

    public static function fromRequest(ScheduleLessonRequest $request): self
    {
        $data = $request->validated();

        return new self((int) $data['classroom_id'], (int) $data['course_id'], (int) $data['teacher_id'], (int) $data['weekday'], $data['starts_at'], $data['ends_at']);
    }
}
