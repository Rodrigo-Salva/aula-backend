<?php

namespace App\Actions\v1\Year;

use App\DTOs\v1\Year\AcademicYearDto;
use App\Models\AcademicYear;
use Illuminate\Support\Facades\DB;

/** Crea un año escolar; el modelo genera sus cuatro bimestres. */
class CreateAcademicYearAction
{
    public function execute(AcademicYearDto $dto): AcademicYear
    {
        return DB::transaction(fn () => AcademicYear::create($dto->attributes()));
    }
}
