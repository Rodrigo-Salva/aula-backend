<?php

namespace App\Services;

use App\Models\AcademicTerm;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GradeService
{
    /** Sección con los cursos que el usuario puede ver (un docente solo ve los suyos). */
    public function classroomFor(User $user, int $classroomId, ?int $courseId): Classroom
    {
        $classroom = Classroom::with(['academicYear', 'courses'])->findOrFail($classroomId);
        TeachingAccess::authorize($user, $classroom->id, $courseId);
        if ($user->role === 'docente') {
            $assigned = TeachingAccess::lessons($user, $classroom->id)->pluck('course_id');
            $classroom->setRelation('courses', $classroom->courses->whereIn('id', $assigned));
        }
        if ($courseId && ! $classroom->courses->contains('id', $courseId)) {
            throw ValidationException::withMessages(['course_id' => 'El curso no corresponde a la sección.']);
        }

        return $classroom;
    }

    /** Matrículas activas de la sección con sus notas del curso y bimestre. */
    public function sheet(Classroom $classroom, int $courseId, int $term): Collection
    {
        return $classroom->enrollments()->where('status', 'active')
            ->with(['student', 'grades' => fn ($q) => $q->where('course_id', $courseId)->where('term', $term)])
            ->get()->sortBy('student.last_name');
    }

    /**
     * @param  array<int, array{mark?: ?string, comment?: ?string}>  $rows  indexadas por id de matrícula
     */
    public function save(User $user, int $classroomId, int $courseId, int $term, array $rows): void
    {
        DB::transaction(function () use ($user, $classroomId, $courseId, $term, $rows) {
            $room = Classroom::lockForUpdate()->findOrFail($classroomId);
            $academicTerm = AcademicTerm::where('academic_year_id', $room->academic_year_id)->where('number', $term)->lockForUpdate()->first();
            if (! $academicTerm || $academicTerm->status !== 'open') {
                throw ValidationException::withMessages(['term' => 'El bimestre está cerrado. Un administrador debe reabrirlo antes de editar notas.']);
            }
            TeachingAccess::authorize($user, $room->id, $courseId);
            if (! $room->courses()->whereKey($courseId)->exists()) {
                throw ValidationException::withMessages(['course_id' => 'El curso no está asignado a esta sección.']);
            }
            $members = $room->enrollments()->where('status', 'active')->pluck('id');
            foreach ($rows as $enrollmentId => $row) {
                if (! $members->contains($enrollmentId)) {
                    throw ValidationException::withMessages(['rows' => 'La lista de alumnos cambió. Recárgala.']);
                }
                // Una selección vacía conserva la nota anterior.
                if (! empty($row['mark'])) {
                    Grade::updateOrCreate(
                        ['enrollment_id' => $enrollmentId, 'course_id' => $courseId, 'term' => $term],
                        ['mark' => $row['mark'], 'comment' => $row['comment'] ?? null, 'user_id' => $user->id],
                    );
                }
            }
        }, 3);
    }

    /** Bimestres que el usuario puede ver en la libreta (las familias solo los publicados). */
    public function applyVisibility(Enrollment $enrollment, User $viewer): Collection
    {
        $terms = $enrollment->academicYear->terms;
        if ($viewer->role === 'apoderado') {
            $terms = $terms->where('status', 'published')->values();
            $enrollment->setRelation('grades', $enrollment->grades->whereIn('term', $terms->pluck('number'))->values());
        }

        return $terms;
    }
}
