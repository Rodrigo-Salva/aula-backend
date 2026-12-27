<?php

declare(strict_types=1);

namespace App\Actions\v1\User;

use App\DTOs\v1\User\LinkGuardianStudentsDto;
use App\DTOs\v1\User\UpdateUserDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Resources\v1\UserResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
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
            $this->assertCanChange($dto->actor, $target, $users, $dto);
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
            // Solo al cambiar el perfil base se reemplazan los roles; editar otros datos conserva los personalizados.
            if ($target->wasChanged('role')) {
                $target->syncLegacyRole();
            }
            if ($oldEmail !== $dto->email || ! $target->active) {
                DB::table('password_reset_tokens')->whereIn('email', [$target->school_id.'|'.$oldEmail, $target->getEmailForPasswordReset()])->delete();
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

    protected function assertCanChange(User $actor, User $target, Collection $users, UpdateUserDto $dto): void
    {
        if ($target->id === $actor->id && ! $dto->active) {
            throw ValidationException::withMessages(['active' => 'No puedes desactivar tu propia cuenta.']);
        }
        if (! $target->active || ! $target->hasPermission('settings.manage')) {
            return;
        }
        $keepsAccess = $dto->role === $target->role
            || array_intersect(['*', 'settings.manage'], User::permissionKeysForRole($dto->role)) !== [];
        if ($dto->active && $keepsAccess) {
            return;
        }
        $hasOtherAdmin = $users->contains(fn (User $user) => $user->id !== $target->id && $user->active && $user->hasPermission('settings.manage'));
        if (! $hasOtherAdmin) {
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
