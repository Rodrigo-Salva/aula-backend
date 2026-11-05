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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        return (new UpdatePasswordAction($request->user()))->execute(UpdatePasswordDto::fromRequest($request));
    }
}
