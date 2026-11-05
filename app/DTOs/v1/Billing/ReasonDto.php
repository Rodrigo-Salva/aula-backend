<?php

declare(strict_types=1);

namespace App\DTOs\v1\Billing;

use App\Http\Requests\API\v1\Billing\ReasonRequest;

/** Motivo obligatorio para anular un pago o una cuota, o reabrir una caja. */
class ReasonDto
{
    public function __construct(public string $reason, public int $userId) {}

    public static function fromRequest(ReasonRequest $request): self
    {
        return new self($request->validated()['reason'], $request->user()->id);
    }
}
