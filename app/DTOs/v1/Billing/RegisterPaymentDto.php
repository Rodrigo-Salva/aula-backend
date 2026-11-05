<?php

declare(strict_types=1);

namespace App\DTOs\v1\Billing;

use App\Http\Requests\API\v1\Billing\RegisterPaymentRequest;

class RegisterPaymentDto
{
    public function __construct(
        public string $amount,
        public string $paidOn,
        public string $method,
        public string $requestId,
        public int $userId,
        public ?string $reference = null,
    ) {}

    public static function fromRequest(RegisterPaymentRequest $request): self
    {
        return self::fromArray($request->validated(), $request->user()->id);
    }

    /** @param array{amount: string, paid_on: string, method: string, request_id: string, reference?: ?string} $data */
    public static function fromArray(array $data, int $userId): self
    {
        return new self((string) $data['amount'], $data['paid_on'], $data['method'], $data['request_id'], $userId, $data['reference'] ?? null);
    }
}
