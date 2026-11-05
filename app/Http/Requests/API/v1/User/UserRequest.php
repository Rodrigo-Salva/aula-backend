<?php

namespace App\Http\Requests\API\v1\User;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Reglas comunes de alta y edición de usuarios. */
abstract class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('admin');
    }

    /** Usuario editado, o null al crear. */
    protected function target(): ?User
    {
        $user = $this->route('user');

        return $user instanceof User ? $user : null;
    }

    protected function baseRules(): array
    {
        $user = $this->target();

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user?->id)],
            'role' => ['required', Rule::in(User::ROLES)],
            'teacher_id' => [
                'exclude_unless:role,docente', 'required', 'integer',
                Rule::exists('teachers', 'id')->where(fn ($q) => $q->where(fn ($q) => $q->where('active', true)->when($user?->teacher_id, fn ($q) => $q->orWhere('id', $user->teacher_id)))),
                Rule::unique('users', 'teacher_id')->ignore($user?->id),
            ],
        ];
    }
}
