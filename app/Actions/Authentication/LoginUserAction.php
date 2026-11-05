<?php

namespace App\Actions\Authentication;

use App\DTOs\Authentication\LoginDto;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Inicia sesión solo con cuentas activas; un docente además necesita su ficha docente activa.
 * Debe llamarse con la sesión ya iniciada en la petición para regenerarla.
 */
class LoginUserAction
{
    public function execute(LoginDto $dto): void
    {
        $credentials = ['email' => $dto->email, 'password' => $dto->password, 'active' => true,
            fn ($query) => $query->where(fn ($q) => $q->where('role', '!=', 'docente')->orWhereHas('teacher', fn ($t) => $t->where('active', true))),
        ];
        if (! Auth::attempt($credentials)) {
            throw ValidationException::withMessages(['email' => 'Las credenciales no son correctas o el acceso está desactivado.']);
        }
        request()->session()->regenerate();
        request()->session()->put('password_hash_web', Auth::user()->getAuthPassword());
    }
}
