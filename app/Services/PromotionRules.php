<?php

namespace App\Services;

use App\Models\Classroom;

/** Reglas de la escalera de grados: qué sección es la siguiente de otra. */
class PromotionRules
{
    /** ¿Es $target la sección del siguiente grado, en un año escolar posterior? */
    public function isNext(Classroom $source, Classroom $target): bool
    {
        if ($source->academic_year_id === $target->academic_year_id || $target->academicYear->starts_on->lte($source->academicYear->starts_on)) {
            return false;
        }
        [$level, $grade] = match (true) {
            $source->level === 'Inicial' && $source->grade < 5 => ['Inicial', $source->grade + 1],
            $source->level === 'Inicial' && $source->grade === 5 => ['Primaria', 1],
            $source->level === 'Primaria' && $source->grade < 6 => ['Primaria', $source->grade + 1],
            $source->level === 'Primaria' && $source->grade === 6 => ['Secundaria', 1],
            $source->level === 'Secundaria' && $source->grade < 5 => ['Secundaria', $source->grade + 1],
            default => [null, null],
        };

        return $target->level === $level && $target->grade === $grade;
    }
}
