<?php

namespace App\Http\Controllers;

use App\Actions\Lesson\ScheduleLessonAction;
use App\DTOs\Lesson\ScheduleLessonDto;
use App\Http\Requests\Lesson\ScheduleLessonRequest;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Teacher;
use App\Services\TeachingAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LessonController extends Controller
{
    public function index(Request $request)
    {
        $lessons = Lesson::with(['teacher', 'course', 'classroom.academicYear'])->when($request->user()->role === 'docente', fn ($q) => $q->where('teacher_id', $request->user()->teacher_id))->when($request->filled('classroom_id'), fn ($q) => $q->where('classroom_id', $request->query('classroom_id')))->orderBy('weekday')->orderBy('starts_at')->paginate(30)->withQueryString();

        return view('lessons.index', ['lessons' => $lessons, 'classrooms' => TeachingAccess::classrooms($request->user())->orderByDesc('academic_year_id')->get(), 'teachers' => Teacher::where('active', true)->orderBy('name')->get(), 'courses' => Course::orderBy('name')->get()]);
    }

    public function store(ScheduleLessonRequest $request, ScheduleLessonAction $action)
    {
        $action->execute(ScheduleLessonDto::fromRequest($request));

        return back()->with('success', 'Clase agregada al horario.');
    }

    public function destroy(Lesson $lesson)
    {
        DB::transaction(fn () => $lesson->delete());

        return back()->with('success', 'Clase retirada del horario.');
    }
}
