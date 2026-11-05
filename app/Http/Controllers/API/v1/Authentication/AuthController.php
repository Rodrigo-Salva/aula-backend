<?php

namespace App\Http\Controllers\API\v1\Authentication;

use App\Actions\v1\Authentication\LoginUserAction;
use App\Actions\v1\Authentication\UpdatePasswordAction;
use App\DTOs\v1\Authentication\LoginDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\v1\Authentication\LoginRequest;
use App\Http\Requests\API\v1\Authentication\UpdatePasswordRequest;
use App\Http\Resources\v1\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function login(LoginRequest $request, LoginUserAction $action): JsonResponse
    {
        $result = $action->execute(LoginDto::fromRequest($request));

        return ApiResponse::createResponse()->withMessage('Sesión iniciada.')
            ->withData(['token' => $result['token'], 'token_type' => 'Bearer', 'user' => (new UserResource($result['user']))->resolve()])->build();
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->load(['teacher', 'students']));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return ApiResponse::createResponse()->withMessage('Sesión cerrada.')->build();
    }

    public function updatePassword(UpdatePasswordRequest $request, UpdatePasswordAction $action): JsonResponse
    {
        $action->execute($request->user(), $request->validated()['password'], $request->user()->currentAccessToken());

        return ApiResponse::createResponse()->withMessage('Contraseña actualizada. Se cerraron tus demás sesiones.')->build();
    }
}
