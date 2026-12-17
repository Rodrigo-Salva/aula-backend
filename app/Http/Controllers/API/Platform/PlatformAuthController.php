<?php

namespace App\Http\Controllers\API\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformAdmin;
use App\Services\TwoFactorAuthentication;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PlatformAuthController extends Controller
{
    public function login(Request $request, TwoFactorAuthentication $twoFactor): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
            'two_factor_code' => ['nullable', 'string', 'max:32'],
        ]);
        $admin = PlatformAdmin::where('email', $data['email'])->first();
        if (! $admin?->active || ! Hash::check($data['password'], $admin->password)) {
            throw ValidationException::withMessages(['email' => 'Las credenciales no son válidas.']);
        }
        if ($admin->two_factor_confirmed_at && (! isset($data['two_factor_code']) || ! $twoFactor->verifyOrConsume($admin, $data['two_factor_code']))) {
            throw ValidationException::withMessages(['two_factor_code' => 'Ingresa un código válido de tu aplicación o un código de recuperación.']);
        }

        return response()->json(['data' => ['token' => $admin->createToken($data['device_name'] ?? 'platform')->plainTextToken, 'user' => $this->accountData($admin)]]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->accountData($request->user())]);
    }

    public function setupTwoFactor(Request $request, TwoFactorAuthentication $twoFactor): JsonResponse
    {
        $data = $request->validate(['current_password' => ['required', 'string']]);

        return response()->json(['data' => $twoFactor->beginSetup($request->user(), $data['current_password'])]);
    }

    public function confirmTwoFactor(Request $request, TwoFactorAuthentication $twoFactor): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $codes = $twoFactor->confirmSetup($request->user(), $data['code']);

        return response()->json(['message' => 'Verificación en dos pasos activada.', 'data' => ['recovery_codes' => $codes]]);
    }

    public function disableTwoFactor(Request $request, TwoFactorAuthentication $twoFactor): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'code' => ['required', 'string', 'max:32'],
        ]);
        $twoFactor->disable($request->user(), $data['current_password'], $data['code']);

        return response()->json(['message' => 'Verificación en dos pasos desactivada.']);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Sesión cerrada.']);
    }

    private function accountData(PlatformAdmin $admin): array
    {
        return [
            'id' => $admin->id,
            'name' => $admin->name,
            'email' => $admin->email,
            'active' => $admin->active,
            'two_factor_enabled' => (bool) $admin->two_factor_confirmed_at,
        ];
    }
}
