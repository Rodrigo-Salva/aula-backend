<?php

namespace App\DTOs\v1\Setting;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

final readonly class UpdateSchoolSettingsDto
{
    public function __construct(
        public string $name,
        public string $accent,
        public ?string $address = null,
        public ?string $phone = null,
        public ?string $documentPolicy = null,
        public ?int $provisionalDays = null,
        public ?UploadedFile $logo = null,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        $data = $request->validated();

        return new self(
            $data['name'], $data['accent'], $data['address'] ?? null, $data['phone'] ?? null,
            $data['document_policy'] ?? null,
            isset($data['provisional_days']) ? (int) $data['provisional_days'] : null,
            $request->file('logo'),
        );
    }
}
