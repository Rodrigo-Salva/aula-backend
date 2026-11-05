<?php

declare(strict_types=1);

namespace App\Actions\v1\Year;

use App\DTOs\v1\Year\UpdateAcademicYearDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Resources\v1\AcademicYearResource;
use App\Models\AcademicYear;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class UpdateAcademicYearAction
{
    protected $element;

    public function __construct(AcademicYear $element)
    {
        $this->element = $element;
    }

    public function execute(UpdateAcademicYearDto $dto): JsonResponse
    {
        return $this
            ->updateYear($dto)
            ->buildResponse();
    }

    protected function updateYear(UpdateAcademicYearDto $dto): self
    {
        $outside = $this->element->terms()->where(fn ($q) => $q->whereDate('starts_on', '<', $dto->startsOn)->orWhereDate('ends_on', '>', $dto->endsOn))->exists();
        if ($outside) {
            throw ValidationException::withMessages(['starts_on' => 'Ajusta primero los bimestres para que queden dentro del nuevo calendario.']);
        }
        $this->element->name = $dto->name;
        $this->element->starts_on = $dto->startsOn;
        $this->element->ends_on = $dto->endsOn;
        $this->element->is_open = $dto->isOpen;
        $this->element->save();

        return $this;
    }

    protected function buildResponse(): JsonResponse
    {
        return ApiResponse::createResponse()
            ->withData(new AcademicYearResource($this->element->load('terms')))
            ->withMessage(trans('custom.message.update.success', ['name' => trans('custom.attribute.year')]))
            ->build();
    }
}
