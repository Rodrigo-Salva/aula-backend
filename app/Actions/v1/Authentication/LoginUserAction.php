<?php

declare(strict_types=1);

namespace App\Actions\v1\Authentication;

use App\DTOs\v1\Authentication\LoginDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Resources\v1\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Valida las credenciales y emite un token de API.
 * Solo ingresan cuentas activas; un docente además necesita su ficha docente activa.
 */
class LoginUserAction
{
    protected $element;

    protected $token;

    public function __construct(User $element)
    {
        $this->element = $element;
    }

    public function execute(LoginDto $dto): JsonResponse
    {
        return $this
            ->login($dto)
            ->buildResponse();
    }

    protected function login(LoginDto $dto): self
    {
        $user = User::with('teacher')->where('email', $dto->email)->first();
        $valid = $user && $user->active && Hash::check($dto->password, $user->password)
            && ($user->role !== 'docente' || $user->teacher?->active);
        if (! $valid) {
            throw ValidationException::withMessages(['email' => trans('api.invalid_credentials')]);
        }
        $this->element = $user;
        $this->token = $user->createToken($dto->deviceName ?? 'api')->plainTextToken;

        return $this;
    }

    protected function buildResponse(): JsonResponse
    {
        return ApiResponse::createResponse()
            ->withData(['token' => $this->token, 'token_type' => 'Bearer', 'user' => (new UserResource($this->element))->resolve()])
            ->withMessage(trans('custom.message.login.success'))
            ->build();
    }
}
