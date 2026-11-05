<?php

namespace App\DTOs\v1\Lesson;

use Illuminate\Foundation\Http\FormRequest;

final readonly class ScheduleLessonDto
{
    public function __construct(
        public int $classroomId,
        public int $courseId,
        public int $teacherId,
        public int $weekday,
        public string $startsAt,
        public string $endsAt,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        $data = $request->validated();

        return new self((int) $data['classroom_id'], (int) $data['course_id'], (int) $data['teacher_id'], (int) $data['weekday'], $data['starts_at'], $data['ends_at']);
    }

    public function attributes(): array
    {
        return ['classroom_id' => $this->classroomId, 'course_id' => $this->courseId, 'teacher_id' => $this->teacherId,
            'weekday' => $this->weekday, 'starts_at' => $this->startsAt, 'ends_at' => $this->endsAt];
    }
}
