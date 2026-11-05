<?php

namespace App\Actions\v1\Lesson;

use App\DTOs\v1\Lesson\ScheduleLessonDto;
use App\Models\Classroom;
use App\Models\Lesson;
use App\Models\Teacher;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Agrega una clase al horario verificando docente activo, curso de la sección y cruces. */
class ScheduleLessonAction
{
    public function execute(ScheduleLessonDto $dto): Lesson
    {
        return DB::transaction(function () use ($dto) {
            $room = Classroom::lockForUpdate()->findOrFail($dto->classroomId);
            $teacher = Teacher::lockForUpdate()->findOrFail($dto->teacherId);
            if (! $teacher->active) {
                throw ValidationException::withMessages(['teacher_id' => 'El docente está inactivo.']);
            }
            if (! $room->courses()->whereKey($dto->courseId)->exists()) {
                throw ValidationException::withMessages(['course_id' => 'El curso no está asignado a esta sección.']);
            }
            if ($this->hasConflict($room, $teacher, $dto)) {
                throw ValidationException::withMessages(['starts_at' => 'El horario se cruza con otra clase del aula o del docente.']);
            }

            return Lesson::create($dto->attributes());
        }, 3);
    }

    /** ¿Se cruza con otra clase del aula o del docente en años escolares que se solapan? */
    private function hasConflict(Classroom $room, Teacher $teacher, ScheduleLessonDto $dto): bool
    {
        $year = $room->academicYear;

        return Lesson::where('weekday', $dto->weekday)->where('starts_at', '<', $dto->endsAt)->where('ends_at', '>', $dto->startsAt)
            ->whereHas('classroom.academicYear', fn ($q) => $q->where('starts_on', '<=', $year->ends_on)->where('ends_on', '>=', $year->starts_on))
            ->where(fn ($q) => $q->where('classroom_id', $room->id)->orWhere('teacher_id', $teacher->id))->exists();
    }
}
