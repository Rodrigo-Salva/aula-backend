<?php

declare(strict_types=1);

namespace App\DTOs\v1\Document;

use App\Http\Requests\API\v1\Document\ReviewDocumentRequest;

class ReviewDocumentDto
{
    public function __construct(public string $status, public int $reviewerId, public ?string $note = null) {}

    public static function fromRequest(ReviewDocumentRequest $request): self
    {
        $data = $request->validated();

        return new self($data['status'], $request->user()->id, $data['review_note'] ?? null);
    }
}
