<?php

declare(strict_types=1);

namespace App\DTOs\v1\Term;

use App\Http\Requests\API\v1\Term\ChangeTermStatusRequest;

class ChangeTermStatusDto
{
    public function __construct(public string $status, public int $userId, public ?string $reason = null) {}

    public static function fromRequest(ChangeTermStatusRequest $request): self
    {
        $data = $request->validated();

        return new self($data['status'], $request->user()->id, $data['reason'] ?? null);
    }
}
