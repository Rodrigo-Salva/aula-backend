<?php

namespace App\Http\Controllers\API\v1\Authentication;

use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\v1\Authentication\ForgotPasswordRequest;
use App\Http\Requests\API\v1\Authentication\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PasswordResetController extends Controller
{
    /** Responde igual exista o no la cuenta, para no revelar qué correos están registrados. */
    public function email(ForgotPasswordRequest $request): JsonResponse
    {
        Password::sendResetLink($request->validated() + ['active' => true]);

        return ApiResponse::createResponse()->withStatusCode(202)->withMessage('Si el correo corresponde a una cuenta activa, recibirás un enlace para restablecer tu contraseña.')->build();
    }

    public function update(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::reset($request->validated() + ['active' => true], function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            $user->tokens()->delete();
            event(new PasswordReset($user));
        });
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'El enlace no es válido o ha vencido. Solicita uno nuevo.']);
        }

        return ApiResponse::createResponse()->withMessage('Contraseña restablecida. Ya puedes iniciar sesión.')->build();
    }
}
