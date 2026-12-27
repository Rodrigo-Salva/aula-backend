<?php

namespace App\Services;

use App\Models\Classroom;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class TeachingAccess
{
    public static function classrooms(User $user): Builder
    {
        return Classroom::with('academicYear')->when($user->role === 'docente', fn ($q) => $q->whereHas('lessons', fn ($lesson) => $lesson->where('teacher_id', $user->teacher_id)->whereHas('teacher', fn ($teacher) => $teacher->where('active', true))));
    }

    public static function authorize(User $user, int $classroomId, ?int $courseId = null): void
    {
        if ($user->role !== 'docente' && $user->hasPermission('teaching.view')) {
            return;
        }
        abort_unless($user->active && $user->role === 'docente' && $user->teacher?->active && self::lessons($user, $classroomId)->when($courseId !== null, fn ($q) => $q->where('course_id', $courseId))->exists(), 403);
    }

    public static function lessons(User $user, int $classroomId): Builder
    {
        return Lesson::where('teacher_id', $user->teacher_id)->where('classroom_id', $classroomId);
    }
}
