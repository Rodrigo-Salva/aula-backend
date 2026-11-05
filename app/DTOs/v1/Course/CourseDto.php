<?php

namespace App\DTOs\v1\Course;

use Illuminate\Foundation\Http\FormRequest;

final readonly class CourseDto
{
    public function __construct(public string $name, public ?string $description = null) {}

    public static function fromRequest(FormRequest $request): self
    {
        $data = $request->validated();

        return new self($data['name'], $data['description'] ?? null);
    }

    public function attributes(): array
    {
        return ['name' => $this->name, 'description' => $this->description];
    }
}
