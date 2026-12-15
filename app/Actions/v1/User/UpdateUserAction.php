<?php

declare(strict_types=1);

namespace App\Actions\v1\User;

use App\DTOs\v1\User\LinkGuardianStudentsDto;
use App\DTOs\v1\User\UpdateUserDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Resources\v1\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Edita una cuenta cuidando que siempre quede un administrador activo. */
class UpdateUserAction
{
    protected $element;

    public function __construct(User $element)
    {
        $this->element = $element;
    }

    public function execute(UpdateUserDto $dto): JsonResponse
    {
        return $this
            ->updateUser($dto)
            ->buildResponse();
    }

    protected function updateUser(UpdateUserDto $dto): self
    {
        DB::transaction(function () use ($dto) {
            // Bloqueo en orden constante para que cambios simultáneos no dejen sin administradores.
            $users = User::orderBy('id')->lockForUpdate()->get();
            $target = $users->firstWhere('id', $this->element->id);
            $this->assertCanChange($dto->actor, $target, $users->where('role', 'admin')->where('active', true)->count(), $dto);
            $oldEmail = $target->email;
            if ($oldEmail !== $dto->email) {
                $target->email_verified_at = null;
            }
            $target->name = $dto->name;
            $target->email = $dto->email;
            $target->role = $dto->role;
            $target->active = $dto->active;
            $target->teacher_id = $dto->teacherId;
            $target->save();
            $target->syncLegacyRole();
            if ($oldEmail !== $dto->email || ! $target->active) {
                DB::table('password_reset_tokens')->whereIn('email', [$oldEmail, $dto->email])->delete();
            }
            if (! $target->active) {
                $target->tokens()->delete();
            }
            if ($target->role !== 'apoderado') {
                (new LinkGuardianStudentsAction($target))->execute(new LinkGuardianStudentsDto([]));
            }
        }, 3);

        return $this;
    }

    protected function assertCanChange(User $actor, User $target, int $activeAdmins, UpdateUserDto $dto): void
    {
        if ($target->id === $actor->id && ! $dto->active) {
            throw ValidationException::withMessages(['active' => 'No puedes desactivar tu propia cuenta.']);
        }
        if ($target->role === 'admin' && $target->active && ($dto->role !== 'admin' || ! $dto->active) && $activeAdmins <= 1) {
            throw ValidationException::withMessages(['role' => 'Debe quedar al menos un administrador activo.']);
        }
    }

    protected function buildResponse(): JsonResponse
    {
        return ApiResponse::createResponse()
            ->withData(new UserResource($this->element->refresh()->load(['students', 'teacher'])))
            ->withMessage(trans('custom.message.update.success', ['name' => trans('custom.attribute.user')]))
            ->build();
    }
}
