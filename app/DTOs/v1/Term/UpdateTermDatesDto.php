<?php

declare(strict_types=1);

namespace App\DTOs\v1\Term;

use App\Http\Requests\API\v1\Term\UpdateTermDatesRequest;

class UpdateTermDatesDto
{
    public function __construct(public string $startsOn, public string $endsOn) {}

    public static function fromRequest(UpdateTermDatesRequest $request): self
    {
        $data = $request->validated();

        return new self($data['starts_on'], $data['ends_on']);
    }
}
