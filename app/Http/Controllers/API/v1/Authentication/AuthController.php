<?php

namespace App\Http\Controllers\API\v1\Authentication;

use App\Actions\Authentication\LoginUserAction;
use App\Actions\Authentication\UpdatePasswordAction;
use App\DTOs\Authentication\LoginDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Authentication\LoginRequest;
use App\Http\Requests\Authentication\UpdatePasswordRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function login(LoginRequest $request, LoginUserAction $action): JsonResponse
    {
        $result = $action->execute(LoginDto::fromRequest($request));

        return response()->json(['token' => $result['token'], 'token_type' => 'Bearer', 'user' => new UserResource($result['user'])]);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->load(['teacher', 'students']));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Sesión cerrada.']);
    }

    public function updatePassword(UpdatePasswordRequest $request, UpdatePasswordAction $action): JsonResponse
    {
        $action->execute($request->user(), $request->validated()['password'], $request->user()->currentAccessToken());

        return response()->json(['message' => 'Contraseña actualizada. Se cerraron tus demás sesiones.']);
    }
}
