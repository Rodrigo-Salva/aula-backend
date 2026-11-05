<?php

declare(strict_types=1);

namespace App\Actions\v1\Authentication;

use App\DTOs\v1\Authentication\UpdatePasswordDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

class UpdatePasswordAction
{
    protected $element;

    public function __construct(User $element)
    {
        $this->element = $element;
    }

    public function execute(UpdatePasswordDto $dto): JsonResponse
    {
        return $this
            ->updatePassword($dto)
            ->buildResponse();
    }

    /** Cambia la contraseña y revoca los demás tokens; conserva el token con el que se hizo el cambio. */
    protected function updatePassword(UpdatePasswordDto $dto): self
    {
        $this->element->update(['password' => Hash::make($dto->password)]);
        $this->element->tokens()->when($dto->currentToken, fn ($q) => $q->whereKeyNot($dto->currentToken->getKey()))->delete();

        return $this;
    }

    protected function buildResponse(): JsonResponse
    {
        return ApiResponse::createResponse()
            ->withMessage(trans('custom.message.password.success'))
            ->build();
    }
}
