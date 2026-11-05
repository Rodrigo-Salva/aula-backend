<?php

declare(strict_types=1);

namespace App\DTOs\v1\Setting;

use App\Http\Requests\API\v1\Setting\UpdateSchoolSettingsRequest;
use Illuminate\Http\UploadedFile;

class UpdateSchoolSettingsDto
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

    public static function fromRequest(UpdateSchoolSettingsRequest $request): self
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
