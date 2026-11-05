<?php

namespace App\Actions\v1\Authentication;

use App\DTOs\v1\Authentication\LoginDto;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Valida las credenciales y emite un token de API.
 * Solo ingresan cuentas activas; un docente además necesita su ficha docente activa.
 */
class LoginUserAction
{
    /** @return array{user: User, token: string} */
    public function execute(LoginDto $dto): array
    {
        $user = User::with('teacher')->where('email', $dto->email)->first();
        $valid = $user && $user->active && Hash::check($dto->password, $user->password)
            && ($user->role !== 'docente' || $user->teacher?->active);
        if (! $valid) {
            throw ValidationException::withMessages(['email' => 'Las credenciales no son correctas o el acceso está desactivado.']);
        }

        return ['user' => $user, 'token' => $user->createToken($dto->deviceName ?? 'api')->plainTextToken];
    }
}
