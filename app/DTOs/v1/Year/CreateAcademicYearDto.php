<?php

declare(strict_types=1);

namespace App\DTOs\v1\Year;

use App\Http\Requests\API\v1\Year\AcademicYearRequest;

class CreateAcademicYearDto
{
    public function __construct(public string $name, public string $startsOn, public string $endsOn, public bool $isOpen) {}

    public static function fromRequest(AcademicYearRequest $request): self
    {
        $data = $request->validated();

        return new self($data['name'], $data['starts_on'], $data['ends_on'], (bool) $data['is_open']);
    }
}
