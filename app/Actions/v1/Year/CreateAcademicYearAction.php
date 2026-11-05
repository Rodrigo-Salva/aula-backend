<?php

declare(strict_types=1);

namespace App\Actions\v1\Year;

use App\DTOs\v1\Year\CreateAcademicYearDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Resources\v1\AcademicYearResource;
use App\Models\AcademicYear;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/** Crea un año escolar; el modelo genera sus cuatro bimestres. */
class CreateAcademicYearAction
{
    protected $element;

    public function __construct(AcademicYear $element)
    {
        $this->element = $element;
    }

    public function execute(CreateAcademicYearDto $dto): JsonResponse
    {
        return $this
            ->createYear($dto)
            ->buildResponse();
    }

    protected function createYear(CreateAcademicYearDto $dto): self
    {
        $this->element->name = $dto->name;
        $this->element->starts_on = $dto->startsOn;
        $this->element->ends_on = $dto->endsOn;
        $this->element->is_open = $dto->isOpen;
        DB::transaction(fn () => $this->element->save());

        return $this;
    }

    protected function buildResponse(): JsonResponse
    {
        return ApiResponse::createResponse()
            ->withData(new AcademicYearResource($this->element->load('terms')))
            ->withMessage(trans('custom.message.create.success', ['name' => trans('custom.attribute.year')]))
            ->build();
    }
}
