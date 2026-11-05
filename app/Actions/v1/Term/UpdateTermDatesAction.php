<?php

declare(strict_types=1);

namespace App\Actions\v1\Term;

use App\DTOs\v1\Term\UpdateTermDatesDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Resources\v1\AcademicTermResource;
use App\Models\AcademicTerm;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Cambia las fechas de un bimestre abierto, dentro del año escolar y sin cruzar otros bimestres. */
class UpdateTermDatesAction
{
    protected $element;

    public function __construct(AcademicTerm $element)
    {
        $this->element = $element;
    }

    public function execute(UpdateTermDatesDto $dto): JsonResponse
    {
        return $this
            ->updateDates($dto)
            ->buildResponse();
    }

    protected function updateDates(UpdateTermDatesDto $dto): self
    {
        DB::transaction(function () use ($dto) {
            $record = AcademicTerm::lockForUpdate()->findOrFail($this->element->id);
            if ($record->status !== 'open') {
                $this->fail('Reabre el bimestre antes de modificar sus fechas.');
            }
            $year = $record->academicYear;
            if ($dto->startsOn < $year->starts_on->toDateString() || $dto->endsOn > $year->ends_on->toDateString()) {
                $this->fail('El bimestre debe estar dentro del año escolar.');
            }
            $overlap = AcademicTerm::where('academic_year_id', $year->id)->whereKeyNot($record->id)
                ->where('starts_on', '<=', $dto->endsOn)->where('ends_on', '>=', $dto->startsOn)->exists();
            if ($overlap) {
                $this->fail('Las fechas se cruzan con otro bimestre.');
            }
            $record->update(['starts_on' => $dto->startsOn, 'ends_on' => $dto->endsOn]);
        }, 3);

        return $this;
    }

    protected function fail(string $message): never
    {
        throw ValidationException::withMessages(['starts_on' => $message]);
    }

    protected function buildResponse(): JsonResponse
    {
        return ApiResponse::createResponse()
            ->withData(new AcademicTermResource($this->element->refresh()))
            ->withMessage(trans('custom.message.update.success', ['name' => trans('custom.attribute.term')]))
            ->build();
    }
}
