<?php

namespace App\Services;

use App\Actions\Enrollment\EnrollStudentAction;
use App\DTOs\Enrollment\EnrollStudentDto;
use App\Models\Classroom;
use App\Models\Enrollment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PromotionService
{
    public function __construct(private EnrollStudentAction $enroll) {}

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

    /**
     * Renueva todas las matrículas activas de una sección en la del siguiente grado.
     * Todo o nada: si una falla, no se renueva ninguna.
     *
     * @return int cantidad de matrículas renovadas
     */
    public function renew(int $sourceId, int $targetId, string $enrolledOn, int $userId): int
    {
        return DB::transaction(function () use ($sourceId, $targetId, $enrolledOn, $userId) {
            $rooms = Classroom::with('academicYear')->whereIn('id', [$sourceId, $targetId])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $source = $rooms->get($sourceId);
            $target = $rooms->get($targetId);
            if (! $source || ! $target || ! $this->isNext($source, $target)) {
                throw ValidationException::withMessages(['target_id' => 'El destino debe ser el siguiente grado en un año escolar posterior.']);
            }
            if (! $target->academicYear->is_open) {
                throw ValidationException::withMessages(['target_id' => 'El año de destino está cerrado para matrículas.']);
            }
            $enrollments = Enrollment::where('classroom_id', $source->id)->where('status', 'active')->orderBy('id')->lockForUpdate()->get();
            if ($enrollments->isEmpty()) {
                throw ValidationException::withMessages(['source_id' => 'La sección de origen no tiene matrículas activas.']);
            }
            $occupied = Enrollment::where('classroom_id', $target->id)->where('status', 'active')->count();
            if ($occupied + $enrollments->count() > $target->capacity) {
                throw ValidationException::withMessages(['target_id' => 'No hay vacantes para renovar a todo el grupo.']);
            }
            foreach ($enrollments as $enrollment) {
                $this->enroll->execute(EnrollStudentDto::fromArray([
                    'student_id' => $enrollment->student_id, 'classroom_id' => $target->id,
                    'enrolled_on' => $enrolledOn, 'notes' => 'Renovación desde '.$source->label,
                ], $userId));
            }

            return $enrollments->count();
        }, 3);
    }
}
