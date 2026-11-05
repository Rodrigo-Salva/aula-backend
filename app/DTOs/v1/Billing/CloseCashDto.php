<?php

namespace App\DTOs\v1\Billing;

use Illuminate\Foundation\Http\FormRequest;

final readonly class CloseCashDto
{
    public function __construct(public string $closedOn, public int $userId, public ?string $note = null) {}

    public static function fromRequest(FormRequest $request): self
    {
        $data = $request->validated();

        return new self($data['closed_on'], $request->user()->id, $data['note'] ?? null);
    }
}
