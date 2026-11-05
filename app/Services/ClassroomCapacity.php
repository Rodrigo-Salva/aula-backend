<?php

namespace App\Services;

use App\Models\Classroom;
use Illuminate\Validation\ValidationException;

class ClassroomCapacity
{
    /** Lanza una validación si la sección ya no tiene vacantes (se usa dentro de transacciones con la sección bloqueada). */
    public function assertHasVacancy(Classroom $classroom): void
    {
        if ($classroom->enrollments()->where('status', 'active')->count() >= $classroom->capacity) {
            throw ValidationException::withMessages(['classroom_id' => 'La sección ya no tiene vacantes disponibles.']);
        }
    }
}
