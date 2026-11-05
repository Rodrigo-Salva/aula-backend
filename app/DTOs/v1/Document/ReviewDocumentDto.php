<?php

namespace App\DTOs\v1\Document;

use Illuminate\Foundation\Http\FormRequest;

final readonly class ReviewDocumentDto
{
    public function __construct(public string $status, public int $reviewerId, public ?string $note = null) {}

    public static function fromRequest(FormRequest $request): self
    {
        $data = $request->validated();

        return new self($data['status'], $request->user()->id, $data['review_note'] ?? null);
    }
}
