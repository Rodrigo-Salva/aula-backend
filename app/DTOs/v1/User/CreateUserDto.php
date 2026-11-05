<?php

declare(strict_types=1);

namespace App\DTOs\v1\User;

use App\Http\Requests\API\v1\User\StoreUserRequest;

class CreateUserDto
{
    /** @param  int[]  $studentIds  alumnos vinculados (solo para apoderados) */
    public function __construct(
        public string $name,
        public string $email,
        public string $password,
        public string $role,
        public ?int $teacherId = null,
        public array $studentIds = [],
    ) {}

    public static function fromRequest(StoreUserRequest $request): self
    {
        $data = $request->validated();
        $role = $data['role'];

        return new self(
            $data['name'],
            $data['email'],
            $data['password'],
            $role,
            $role === 'docente' ? (int) $data['teacher_id'] : null,
            $role === 'apoderado' ? array_map('intval', $data['student_ids'] ?? []) : [],
        );
    }

    /** Atributos persistibles del usuario. */
    public function attributes(): array
    {
        return ['name' => $this->name, 'email' => $this->email, 'password' => $this->password, 'role' => $this->role, 'teacher_id' => $this->teacherId];
    }
}
