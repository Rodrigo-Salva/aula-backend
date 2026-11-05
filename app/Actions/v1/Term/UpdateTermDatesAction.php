<?php

namespace App\Actions\v1\Term;

use App\DTOs\v1\Term\UpdateTermDatesDto;
use App\Models\AcademicTerm;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Cambia las fechas de un bimestre abierto, dentro del año escolar y sin cruzar otros bimestres. */
class UpdateTermDatesAction
{
    public function execute(AcademicTerm $term, UpdateTermDatesDto $dto): void
    {
        DB::transaction(function () use ($term, $dto) {
            $record = AcademicTerm::lockForUpdate()->findOrFail($term->id);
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
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['starts_on' => $message]);
    }
}
