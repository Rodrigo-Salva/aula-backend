<?php

namespace App\DTOs\v1\Authentication;

use Illuminate\Foundation\Http\FormRequest;

final readonly class LoginDto
{
    public function __construct(public string $email, public string $password, public ?string $deviceName = null) {}

    public static function fromRequest(FormRequest $request): self
    {
        $data = $request->validated();

        return new self($data['email'], $data['password'], $data['device_name'] ?? null);
    }
}
