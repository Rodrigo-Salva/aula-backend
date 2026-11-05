<?php

namespace App\DTOs\v1\Grade;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

final readonly class SaveGradesDto
{
    /**
     * @param  array<int, array{mark?: ?string, comment?: ?string}>  $rows  indexadas por id de matrícula
     */
    public function __construct(
        public User $user,
        public int $classroomId,
        public int $courseId,
        public int $term,
        public array $rows,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        $data = $request->validated();

        return new self($request->user(), (int) $data['classroom_id'], (int) $data['course_id'], (int) $data['term'], $data['rows']);
    }
}
