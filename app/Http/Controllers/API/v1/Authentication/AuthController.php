<?php

namespace App\Http\Controllers\API\v1\Authentication;

use App\Actions\v1\Authentication\LoginUserAction;
use App\Actions\v1\Authentication\UpdatePasswordAction;
use App\DTOs\v1\Authentication\LoginDto;
use App\DTOs\v1\Authentication\UpdatePasswordDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\v1\Authentication\LoginRequest;
use App\Http\Requests\API\v1\Authentication\UpdatePasswordRequest;
use App\Http\Resources\v1\UserResource;
use App\Models\User;
use App\Services\TwoFactorAuthentication;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        return (new LoginUserAction(new User))->execute(LoginDto::fromRequest($request));
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->load(['teacher', 'students']));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return ApiResponse::createResponse()->withMessage(trans('custom.message.logout.success'))->build();
    }

    public function sessions(Request $request): JsonResponse
    {
        $currentId = $request->user()->currentAccessToken()?->getKey();
        $sessions = $request->user()->tokens()->latest()->get()->map(fn ($token) => [
            'id' => $token->getKey(),
            'name' => $token->name,
            'current' => (int) $token->getKey() === (int) $currentId,
            'last_used_at' => $token->last_used_at?->toIso8601String(),
            'created_at' => $token->created_at?->toIso8601String(),
            'expires_at' => $token->expires_at?->toIso8601String(),
        ]);

        return response()->json(['data' => $sessions]);
    }

    public function revokeSession(Request $request, int $token): JsonResponse
    {
        abort_if((int) $request->user()->currentAccessToken()?->getKey() === $token, 422, 'Cierra la sesión actual usando la opción Salir.');

        $request->user()->tokens()->whereKey($token)->firstOrFail()->delete();

        return ApiResponse::createResponse()->withMessage('La sesión fue cerrada.')->build();
    }

    public function revokeOtherSessions(Request $request): JsonResponse
    {
        $currentId = $request->user()->currentAccessToken()?->getKey();
        $request->user()->tokens()->when($currentId, fn ($query) => $query->whereKeyNot($currentId))->delete();

        return ApiResponse::createResponse()->withMessage('Las demás sesiones fueron cerradas.')->build();
    }

    public function setupTwoFactor(Request $request, TwoFactorAuthentication $twoFactor): JsonResponse
    {
        $data = $request->validate(['current_password' => ['required', 'string']]);
        $user = $request->user();
        abort_if($user->two_factor_confirmed_at, 409, 'La verificación en dos pasos ya está activa.');
        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => trans('auth.password')]);
        }
        $user->forceFill([
            'two_factor_secret' => $twoFactor->newSecret(),
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return response()->json(['data' => [
            'secret' => $user->two_factor_secret,
            'provisioning_uri' => $twoFactor->provisioningUri($user),
        ]]);
    }

    public function confirmTwoFactor(Request $request, TwoFactorAuthentication $twoFactor): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $user = $request->user();
        abort_if($user->two_factor_confirmed_at, 409, 'La verificación en dos pasos ya está activa.');
        if (! $user->two_factor_secret || ! $twoFactor->verifyTotp($user, $data['code'])) {
            throw ValidationException::withMessages(['code' => 'El código de verificación no es válido.']);
        }

        $recoveryCodes = $twoFactor->generateRecoveryCodes();
        $user->forceFill([
            'two_factor_recovery_codes' => $twoFactor->hashRecoveryCodes($recoveryCodes),
            'two_factor_confirmed_at' => now(),
        ])->save();
        $currentId = $user->currentAccessToken()?->getKey();
        $user->tokens()->when($currentId, fn ($query) => $query->whereKeyNot($currentId))->delete();

        return response()->json(['message' => 'Verificación en dos pasos activada.', 'data' => ['recovery_codes' => $recoveryCodes]]);
    }

    public function disableTwoFactor(Request $request, TwoFactorAuthentication $twoFactor): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'code' => ['required', 'string', 'max:32'],
        ]);
        $user = $request->user();
        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => trans('auth.password')]);
        }
        if (! $user->two_factor_confirmed_at || ! $twoFactor->verifyOrConsume($user, $data['code'])) {
            throw ValidationException::withMessages(['code' => 'El código de verificación no es válido.']);
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
        $currentId = $user->currentAccessToken()?->getKey();
        $user->tokens()->when($currentId, fn ($query) => $query->whereKeyNot($currentId))->delete();

        return ApiResponse::createResponse()->withMessage('Verificación en dos pasos desactivada.')->build();
    }

    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        return (new UpdatePasswordAction($request->user()))->execute(UpdatePasswordDto::fromRequest($request));
    }
}
