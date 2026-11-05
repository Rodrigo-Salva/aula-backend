<?php

namespace App\Actions\v1\User;

use App\DTOs\v1\User\LinkGuardianStudentsDto;
use App\DTOs\v1\User\UpdateUserDto;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Edita una cuenta cuidando que siempre quede un administrador activo. */
class UpdateUserAction
{
    public function __construct(private LinkGuardianStudentsAction $link) {}

    public function execute(User $actor, User $user, UpdateUserDto $dto): void
    {
        DB::transaction(function () use ($actor, $user, $dto) {
            // Bloqueo en orden constante para que cambios simultáneos no dejen sin administradores.
            $users = User::orderBy('id')->lockForUpdate()->get();
            $target = $users->firstWhere('id', $user->id);
            $this->assertCanChange($actor, $target, $users->where('role', 'admin')->where('active', true)->count(), $dto);
            $oldEmail = $target->email;
            if ($oldEmail !== $dto->email) {
                $target->email_verified_at = null;
            }
            $target->fill($dto->attributes())->save();
            if ($oldEmail !== $dto->email || ! $target->active) {
                DB::table('password_reset_tokens')->whereIn('email', [$oldEmail, $dto->email])->delete();
            }
            if ($target->role !== 'apoderado') {
                $this->link->execute($target, new LinkGuardianStudentsDto([]));
            }
        }, 3);
    }

    private function assertCanChange(User $actor, User $target, int $activeAdmins, UpdateUserDto $dto): void
    {
        if ($target->id === $actor->id && ! $dto->active) {
            throw ValidationException::withMessages(['active' => 'No puedes desactivar tu propia cuenta.']);
        }
        if ($target->role === 'admin' && $target->active && ($dto->role !== 'admin' || ! $dto->active) && $activeAdmins <= 1) {
            throw ValidationException::withMessages(['role' => 'Debe quedar al menos un administrador activo.']);
        }
    }
}
