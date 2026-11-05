<?php

declare(strict_types=1);

namespace App\DTOs\v1\Course;

use App\Http\Requests\API\v1\Course\CourseRequest;

class CreateCourseDto
{
    public function __construct(public string $name, public ?string $description = null) {}

    public static function fromRequest(CourseRequest $request): self
    {
        $data = $request->validated();

        return new self($data['name'], $data['description'] ?? null);
    }
}
