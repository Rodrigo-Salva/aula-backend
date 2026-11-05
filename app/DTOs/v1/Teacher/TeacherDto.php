<?php

namespace App\DTOs\v1\Teacher;

use Illuminate\Foundation\Http\FormRequest;

final readonly class TeacherDto
{
    public function __construct(
        public string $document,
        public string $name,
        public bool $active,
        public ?string $email = null,
        public ?string $phone = null,
        public ?string $specialty = null,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        $data = $request->validated();

        return new self($data['document'], $data['name'], (bool) $data['active'], $data['email'] ?? null, $data['phone'] ?? null, $data['specialty'] ?? null);
    }

    public function attributes(): array
    {
        return ['document' => $this->document, 'name' => $this->name, 'email' => $this->email, 'phone' => $this->phone, 'specialty' => $this->specialty, 'active' => $this->active];
    }
}
