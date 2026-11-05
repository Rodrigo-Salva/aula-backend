<?php

namespace App\DTOs\v1\Term;

use Illuminate\Foundation\Http\FormRequest;

final readonly class UpdateTermDatesDto
{
    public function __construct(public string $startsOn, public string $endsOn) {}

    public static function fromRequest(FormRequest $request): self
    {
        $data = $request->validated();

        return new self($data['starts_on'], $data['ends_on']);
    }
}
