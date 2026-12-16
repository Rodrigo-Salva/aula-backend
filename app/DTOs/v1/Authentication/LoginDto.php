<?php

declare(strict_types=1);

namespace App\DTOs\v1\Authentication;

use App\Http\Requests\API\v1\Authentication\LoginRequest;

class LoginDto
{
    public function __construct(public string $email, public string $password, public ?string $deviceName = null, public ?string $twoFactorCode = null) {}

    public static function fromRequest(LoginRequest $request): self
    {
        $data = $request->validated();

        return new self($data['email'], $data['password'], $data['device_name'] ?? null, $data['two_factor_code'] ?? null);
    }
}
