<?php

namespace App\Services;

use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/** Consultas de lectura de notas y libretas. Guardar notas es la Action SaveGradesAction. */
class GradeSheet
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

    /** Bimestres que el usuario puede ver en la libreta (las familias solo los publicados). */
    public function visibleTerms(Enrollment $enrollment, User $viewer): Collection
    {
        $terms = $enrollment->academicYear->terms;
        if (! $viewer->hasPermission('students.view') && ! $viewer->hasPermission('teaching.view')) {
            $terms = $terms->where('status', 'published')->values();
            $enrollment->setRelation('grades', $enrollment->grades->whereIn('term', $terms->pluck('number'))->values());
            $enrollment->setRelation('competencyScores', $enrollment->competencyScores->whereIn('term', $terms->pluck('number'))->values());
        }

        return $terms;
    }
}
