<?php

namespace App\DTOs\v1\Billing;

use Illuminate\Foundation\Http\FormRequest;

/** Motivo obligatorio para anular un pago o una cuota, o reabrir una caja. */
final readonly class ReasonDto
{
    public function __construct(public string $reason, public int $userId) {}

    public static function fromRequest(FormRequest $request): self
    {
        return new self($request->validated()['reason'], $request->user()->id);
    }
}
