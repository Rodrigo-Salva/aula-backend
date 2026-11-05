<?php

declare(strict_types=1);

namespace App\DTOs\v1\Grade;

use App\Http\Requests\API\v1\Grade\SaveGradesRequest;
use App\Models\User;

class SaveGradesDto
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

    public static function fromRequest(SaveGradesRequest $request): self
    {
        $data = $request->validated();

        return new self($request->user(), (int) $data['classroom_id'], (int) $data['course_id'], (int) $data['term'], $data['rows']);
    }
}
