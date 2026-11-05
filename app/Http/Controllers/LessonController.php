<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Teacher;
use App\Services\TeachingAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LessonController extends Controller
{
    public function index(Request $request)
    {
        $lessons = Lesson::with(['teacher', 'course', 'classroom.academicYear'])->when($request->user()->role === 'docente', fn ($q) => $q->where('teacher_id', $request->user()->teacher_id))->when($request->filled('classroom_id'), fn ($q) => $q->where('classroom_id', $request->query('classroom_id')))->orderBy('weekday')->orderBy('starts_at')->paginate(30)->withQueryString();

        return view('lessons.index', ['lessons' => $lessons, 'classrooms' => TeachingAccess::classrooms($request->user())->orderByDesc('academic_year_id')->get(), 'teachers' => Teacher::where('active', true)->orderBy('name')->get(), 'courses' => Course::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['classroom_id' => ['required', 'integer', 'exists:classrooms,id'], 'course_id' => ['required', 'integer', 'exists:courses,id'], 'teacher_id' => ['required', 'integer', 'exists:teachers,id'], 'weekday' => ['required', 'integer', 'between:1,6'], 'starts_at' => ['required', 'date_format:H:i'], 'ends_at' => ['required', 'date_format:H:i', 'after:starts_at']]);
        DB::transaction(function () use ($data) {
            $room = Classroom::lockForUpdate()->findOrFail($data['classroom_id']);
            $teacher = Teacher::lockForUpdate()->findOrFail($data['teacher_id']);
            if (! $teacher->active) {
                throw ValidationException::withMessages(['teacher_id' => 'El docente está inactivo.']);
            }
            if (! $room->courses()->whereKey($data['course_id'])->exists()) {
                throw ValidationException::withMessages(['course_id' => 'El curso no está asignado a esta sección.']);
            }
            $year = $room->academicYear;
            $conflict = Lesson::where('weekday', $data['weekday'])->where('starts_at', '<', $data['ends_at'])->where('ends_at', '>', $data['starts_at'])
                ->whereHas('classroom.academicYear', fn ($q) => $q->where('starts_on', '<=', $year->ends_on)->where('ends_on', '>=', $year->starts_on))
                ->where(fn ($q) => $q->where('classroom_id', $room->id)->orWhere('teacher_id', $teacher->id))->exists();
            if ($conflict) {
                throw ValidationException::withMessages(['starts_at' => 'El horario se cruza con otra clase del aula o del docente.']);
            }
            Lesson::create($data);
        }, 3);

        return back()->with('success', 'Clase agregada al horario.');
    }

    public function destroy(Lesson $lesson)
    {
        DB::transaction(fn () => $lesson->delete());

        return back()->with('success', 'Clase retirada del horario.');
    }
}
