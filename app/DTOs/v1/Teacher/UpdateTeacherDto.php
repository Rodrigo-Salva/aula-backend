<?php

declare(strict_types=1);

namespace App\DTOs\v1\Teacher;

use App\Http\Requests\API\v1\Teacher\TeacherRequest;

class UpdateTeacherDto
{
    public function __construct(
        public string $document,
        public string $name,
        public bool $active,
        public ?string $email = null,
        public ?string $phone = null,
        public ?string $specialty = null,
    ) {}

    public static function fromRequest(TeacherRequest $request): self
    {
        $data = $request->validated();

        return new self($data['document'], $data['name'], (bool) $data['active'], $data['email'] ?? null, $data['phone'] ?? null, $data['specialty'] ?? null);
    }
}
