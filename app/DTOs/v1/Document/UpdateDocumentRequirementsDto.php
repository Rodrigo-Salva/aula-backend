<?php

namespace App\DTOs\v1\Document;

use Illuminate\Foundation\Http\FormRequest;

final readonly class UpdateDocumentRequirementsDto
{
    /** @param  array<string, string[]>  $requirements  tipos de documento exigidos, por nivel */
    public function __construct(public array $requirements) {}

    public static function fromRequest(FormRequest $request): self
    {
        return new self($request->validated()['requirements'] ?? []);
    }

    /** @return string[] */
    public function kindsFor(string $level): array
    {
        return array_values(array_unique($this->requirements[$level] ?? []));
    }
}
