<?php

namespace App\Http\Requests\API\v1\User;

use App\Models\User;
use App\Support\Tenancy\SchoolRule;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Reglas comunes de alta y edición de usuarios. */
abstract class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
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
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->where('school_id', app(TenantContext::class)->id())->ignore($user?->id)],
            'role' => ['required', Rule::in(User::ROLES), function (string $attribute, mixed $value, \Closure $fail) use ($user): void {
                if ($value !== $user?->role && is_string($value) && ! $this->user()->canGrant(User::permissionKeysForRole($value))) {
                    $fail('No puedes asignar un perfil con más permisos que los tuyos.');
                }
            }],
            'teacher_id' => [
                'exclude_unless:role,docente', 'required', 'integer',
                SchoolRule::exists('teachers')->where(fn ($q) => $q->where(fn ($q) => $q->where('active', true)->when($user?->teacher_id, fn ($q) => $q->orWhere('id', $user->teacher_id)))),
                Rule::unique('users', 'teacher_id')->where('school_id', app(TenantContext::class)->id())->ignore($user?->id),
            ],
        ];
    }
}
