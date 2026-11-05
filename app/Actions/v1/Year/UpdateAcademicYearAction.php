<?php

namespace App\Actions\v1\Year;

use App\DTOs\v1\Year\AcademicYearDto;
use App\Models\AcademicYear;
use Illuminate\Validation\ValidationException;

class UpdateAcademicYearAction
{
    public function execute(AcademicYear $year, AcademicYearDto $dto): AcademicYear
    {
        $outside = $year->terms()->where(fn ($q) => $q->whereDate('starts_on', '<', $dto->startsOn)->orWhereDate('ends_on', '>', $dto->endsOn))->exists();
        if ($outside) {
            throw ValidationException::withMessages(['starts_on' => 'Ajusta primero los bimestres para que queden dentro del nuevo calendario.']);
        }
        $year->update($dto->attributes());

        return $year;
    }
}
