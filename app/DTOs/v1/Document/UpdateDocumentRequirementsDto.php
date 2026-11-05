<?php

declare(strict_types=1);

namespace App\DTOs\v1\Document;

use App\Http\Requests\API\v1\Document\UpdateDocumentRequirementsRequest;

class UpdateDocumentRequirementsDto
{
    /** @param  array<string, string[]>  $requirements  tipos de documento exigidos, por nivel */
    public function __construct(public array $requirements) {}

    public static function fromRequest(UpdateDocumentRequirementsRequest $request): self
    {
        return new self($request->validated()['requirements'] ?? []);
    }

    /** @return string[] */
    public function kindsFor(string $level): array
    {
        return array_values(array_unique($this->requirements[$level] ?? []));
    }
}
