<?php

namespace App\Actions\v1\Classroom;

use App\DTOs\v1\Classroom\ClassroomDto;
use App\Models\Classroom;
use App\Models\EnrollmentTransfer;
use App\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Edita una sección sin romper su historial de matrículas, traslados y horarios. */
class UpdateClassroomAction
{
    /** Campos que no pueden cambiar cuando la sección ya tiene historial. */
    private const IDENTITY = ['academic_year_id', 'level', 'grade', 'section'];

    public function execute(Classroom $classroom, ClassroomDto $dto): void
    {
        DB::transaction(function () use ($classroom, $dto) {
            $record = Classroom::lockForUpdate()->findOrFail($classroom->id);
            if ($record->enrollments()->where('status', 'active')->count() > $dto->capacity) {
                throw ValidationException::withMessages(['capacity' => 'La capacidad no puede ser menor que las matrículas activas.']);
            }
            $attributes = $dto->attributes();
            $this->assertIdentityUnchanged($record, $attributes);
            $before = $record->courses()->pluck('courses.id')->all();
            $removed = array_diff($before, $dto->courseIds);
            if ($record->lessons()->whereIn('course_id', $removed)->exists()) {
                throw ValidationException::withMessages(['courses' => 'Retira primero las clases del horario de los cursos que deseas desasignar.']);
            }
            $record->update($attributes);
            $record->courses()->sync($dto->courseIds);
            if ($removed || array_diff($dto->courseIds, $before)) {
                Audit::record('courses_linked', $record, ['course_ids' => $before], ['course_ids' => $dto->courseIds]);
            }
        }, 3);
    }

    private function hasHistory(Classroom $classroom): bool
    {
        return $classroom->enrollments()->exists()
            || EnrollmentTransfer::where('from_classroom_id', $classroom->id)->orWhere('to_classroom_id', $classroom->id)->exists()
            || $classroom->lessons()->exists();
    }

    private function assertIdentityUnchanged(Classroom $record, array $attributes): void
    {
        if (! $this->hasHistory($record)) {
            return;
        }
        foreach (self::IDENTITY as $key) {
            if ((string) $record->$key !== (string) $attributes[$key]) {
                throw ValidationException::withMessages([$key => 'La sección tiene historial de matrículas. Conserva su año, nivel, grado y nombre.']);
            }
        }
    }
}
