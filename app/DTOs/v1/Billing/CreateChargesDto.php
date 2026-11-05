<?php

namespace App\DTOs\v1\Billing;

use Illuminate\Foundation\Http\FormRequest;

final readonly class CreateChargesDto
{
    public function __construct(
        public int $enrollmentId,
        public string $concept,
        public string $amount,
        public string $dueOn,
        public int $installments,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        $data = $request->validated();

        return new self((int) $data['enrollment_id'], $data['concept'], (string) $data['amount'], $data['due_on'], (int) $data['installments']);
    }
}
