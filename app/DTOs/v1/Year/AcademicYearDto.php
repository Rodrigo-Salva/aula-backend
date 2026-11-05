<?php

namespace App\DTOs\v1\Year;

use Illuminate\Foundation\Http\FormRequest;

final readonly class AcademicYearDto
{
    public function __construct(public string $name, public string $startsOn, public string $endsOn, public bool $isOpen) {}

    public static function fromRequest(FormRequest $request): self
    {
        $data = $request->validated();

        return new self($data['name'], $data['starts_on'], $data['ends_on'], (bool) $data['is_open']);
    }

    public function attributes(): array
    {
        return ['name' => $this->name, 'starts_on' => $this->startsOn, 'ends_on' => $this->endsOn, 'is_open' => $this->isOpen];
    }
}
