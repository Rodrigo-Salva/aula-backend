<?php

declare(strict_types=1);

namespace App\DTOs\v1\Authentication;

use App\Http\Requests\API\v1\Authentication\UpdatePasswordRequest;
use Laravel\Sanctum\PersonalAccessToken;

class UpdatePasswordDto
{
    public function __construct(
        public string $password,
        public ?PersonalAccessToken $currentToken = null
    ) {}

    public static function fromRequest(UpdatePasswordRequest $request): UpdatePasswordDto
    {
        $token = $request->user()->currentAccessToken();

        return new UpdatePasswordDto(
            password: $request->validated('password'),
            currentToken: $token instanceof PersonalAccessToken ? $token : null
        );
    }
}
