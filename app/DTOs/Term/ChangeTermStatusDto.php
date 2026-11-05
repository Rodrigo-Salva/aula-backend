<?php

namespace App\DTOs\Term;

use Illuminate\Foundation\Http\FormRequest;

final readonly class ChangeTermStatusDto
{
    public function __construct(public string $status, public int $userId, public ?string $reason = null) {}

    public static function fromRequest(FormRequest $request): self
    {
        $data = $request->validated();

        return new self($data['status'], $request->user()->id, $data['reason'] ?? null);
    }
}
