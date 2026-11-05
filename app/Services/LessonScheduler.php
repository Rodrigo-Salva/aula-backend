<?php

namespace App\Services;

use App\Models\Classroom;
use App\Models\Lesson;
use App\Models\Teacher;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LessonScheduler
{
    /** Agrega una clase al horario verificando docente activo, curso de la sección y cruces. */
    public function schedule(array $data): Lesson
    {
        return DB::transaction(function () use ($data) {
            $room = Classroom::lockForUpdate()->findOrFail($data['classroom_id']);
            $teacher = Teacher::lockForUpdate()->findOrFail($data['teacher_id']);
            if (! $teacher->active) {
                throw ValidationException::withMessages(['teacher_id' => 'El docente está inactivo.']);
            }
            if (! $room->courses()->whereKey($data['course_id'])->exists()) {
                throw ValidationException::withMessages(['course_id' => 'El curso no está asignado a esta sección.']);
            }
            if ($this->hasConflict($room, $teacher, $data)) {
                throw ValidationException::withMessages(['starts_at' => 'El horario se cruza con otra clase del aula o del docente.']);
            }

            return Lesson::create($data);
        }, 3);
    }

    /** ¿Se cruza con otra clase del aula o del docente en años escolares que se solapan? */
    private function hasConflict(Classroom $room, Teacher $teacher, array $data): bool
    {
        $year = $room->academicYear;

        return Lesson::where('weekday', $data['weekday'])->where('starts_at', '<', $data['ends_at'])->where('ends_at', '>', $data['starts_at'])
            ->whereHas('classroom.academicYear', fn ($q) => $q->where('starts_on', '<=', $year->ends_on)->where('ends_on', '>=', $year->starts_on))
            ->where(fn ($q) => $q->where('classroom_id', $room->id)->orWhere('teacher_id', $teacher->id))->exists();
    }
}
