<?php

namespace App\Services;

use App\Models\Classroom;
use App\Models\EnrollmentTransfer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClassroomService
{
    /** Campos que no pueden cambiar cuando la sección ya tiene historial. */
    private const IDENTITY = ['academic_year_id', 'level', 'grade', 'section'];

    public function create(array $data): Classroom
    {
        return DB::transaction(function () use ($data) {
            $classroom = Classroom::create(collect($data)->except('courses')->all());
            $classroom->courses()->sync($data['courses'] ?? []);
            Audit::record('courses_linked', $classroom, [], ['course_ids' => $data['courses'] ?? []]);

            return $classroom;
        });
    }

    public function update(Classroom $classroom, array $data): void
    {
        DB::transaction(function () use ($classroom, $data) {
            $record = Classroom::lockForUpdate()->findOrFail($classroom->id);
            if ($record->enrollments()->where('status', 'active')->count() > $data['capacity']) {
                throw ValidationException::withMessages(['capacity' => 'La capacidad no puede ser menor que las matrículas activas.']);
            }
            $this->assertIdentityUnchanged($record, $data);
            $newCourses = $data['courses'] ?? [];
            $before = $record->courses()->pluck('courses.id')->all();
            $removed = array_diff($before, $newCourses);
            if ($record->lessons()->whereIn('course_id', $removed)->exists()) {
                throw ValidationException::withMessages(['courses' => 'Retira primero las clases del horario de los cursos que deseas desasignar.']);
            }
            $record->update(collect($data)->except('courses')->all());
            $record->courses()->sync($newCourses);
            if ($removed || array_diff($newCourses, $before)) {
                Audit::record('courses_linked', $record, ['course_ids' => $before], ['course_ids' => $newCourses]);
            }
        }, 3);
    }

    private function hasHistory(Classroom $classroom): bool
    {
        return $classroom->enrollments()->exists()
            || EnrollmentTransfer::where('from_classroom_id', $classroom->id)->orWhere('to_classroom_id', $classroom->id)->exists()
            || $classroom->lessons()->exists();
    }

    private function assertIdentityUnchanged(Classroom $record, array $data): void
    {
        if (! $this->hasHistory($record)) {
            return;
        }
        foreach (self::IDENTITY as $key) {
            if ((string) $record->$key !== (string) $data[$key]) {
                throw ValidationException::withMessages([$key => 'La sección tiene historial de matrículas. Conserva su año, nivel, grado y nombre.']);
            }
        }
    }
}
