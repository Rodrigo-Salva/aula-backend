<?php

namespace App\Actions\v1\Authentication;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class UpdatePasswordAction
{
    /** Cambia la contraseña y revoca los demás tokens; conserva el token con el que se hizo el cambio. */
    public function execute(User $user, string $newPassword, ?PersonalAccessToken $current = null): void
    {
        $user->update(['password' => Hash::make($newPassword)]);
        $user->tokens()->when($current, fn ($q) => $q->whereKeyNot($current->getKey()))->delete();
    }
}
