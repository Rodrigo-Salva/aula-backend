<?php

namespace App\DTOs\v1\User;

use Illuminate\Foundation\Http\FormRequest;

final readonly class UpdateUserDto
{
    public function __construct(
        public string $name,
        public string $email,
        public string $role,
        public bool $active,
        public ?int $teacherId = null,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        $data = $request->validated();
        $role = $data['role'];

        return new self($data['name'], $data['email'], $role, (bool) $data['active'], $role === 'docente' ? (int) $data['teacher_id'] : null);
    }

    public function attributes(): array
    {
        return ['name' => $this->name, 'email' => $this->email, 'role' => $this->role, 'active' => $this->active, 'teacher_id' => $this->teacherId];
    }
}
