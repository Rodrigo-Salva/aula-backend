<?php

declare(strict_types=1);

namespace App\DTOs\v1\Billing;

use App\Http\Requests\API\v1\Billing\CloseCashRequest;

class CloseCashDto
{
    public function __construct(public string $closedOn, public int $userId, public ?string $note = null) {}

    public static function fromRequest(CloseCashRequest $request): self
    {
        $data = $request->validated();

        return new self($data['closed_on'], $request->user()->id, $data['note'] ?? null);
    }
}
