<?php

declare(strict_types=1);

namespace App\DTOs\v1\User;

use App\Http\Requests\API\v1\User\UpdateUserRequest;
use App\Models\User;

class UpdateUserDto
{
    public function __construct(
        public User $actor,
        public string $name,
        public string $email,
        public string $role,
        public bool $active,
        public ?int $teacherId = null
    ) {}

    public static function fromRequest(UpdateUserRequest $request): UpdateUserDto
    {
        $data = $request->validated();
        $role = $data['role'];

        return new UpdateUserDto(
            actor: $request->user(),
            name: $data['name'],
            email: $data['email'],
            role: $role,
            active: (bool) $data['active'],
            teacherId: $role === 'docente' ? (int) $data['teacher_id'] : null
        );
    }
}
