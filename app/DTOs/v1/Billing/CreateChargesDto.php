<?php

declare(strict_types=1);

namespace App\DTOs\v1\Billing;

use App\Http\Requests\API\v1\Billing\CreateChargesRequest;

class CreateChargesDto
{
    public function __construct(
        public int $enrollmentId,
        public string $concept,
        public string $amount,
        public string $dueOn,
        public int $installments,
        public int $userId,
    ) {}

    public static function fromRequest(CreateChargesRequest $request): self
    {
        $data = $request->validated();

        return new self((int) $data['enrollment_id'], $data['concept'], (string) $data['amount'], $data['due_on'], (int) $data['installments'], $request->user()->id);
    }
}
