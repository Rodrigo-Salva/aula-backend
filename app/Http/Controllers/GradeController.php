<?php

namespace App\Http\Controllers;

use App\Actions\Grade\SaveGradesAction;
use App\DTOs\Grade\SaveGradesDto;
use App\Http\Requests\Grade\SaveGradesRequest;
use App\Models\Enrollment;
use App\Services\GradeSheet;
use App\Services\TeachingAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class GradeController extends Controller
{
    public function __construct(private GradeSheet $grades) {}

    public function index(Request $request)
    {
        $data = $request->validate(['classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'], 'course_id' => ['nullable', 'integer', 'exists:courses,id'], 'term' => ['nullable', 'integer', 'between:1,4']]);
        $courseId = isset($data['course_id']) ? (int) $data['course_id'] : null;
        $term = (int) ($data['term'] ?? 1);
        $classroom = isset($data['classroom_id']) ? $this->grades->classroomFor($request->user(), (int) $data['classroom_id'], $courseId) : null;
        $enrollments = $classroom && $courseId ? $this->grades->sheet($classroom, $courseId, $term) : collect();
        $academicTerm = $classroom?->academicYear->terms()->where('number', $term)->first();

        return view('grades.index', ['classrooms' => TeachingAccess::classrooms($request->user())->get(), 'classroom' => $classroom, 'courseId' => $courseId, 'term' => $term, 'academicTerm' => $academicTerm, 'enrollments' => $enrollments]);
    }

    public function store(SaveGradesRequest $request, SaveGradesAction $action)
    {
        $action->execute(SaveGradesDto::fromRequest($request));

        return back()->with('success', 'Calificaciones guardadas.');
    }

    public function report(Request $request, Enrollment $enrollment)
    {
        Gate::authorize('view', $enrollment->student);
        $enrollment->load(['student', 'academicYear.terms', 'classroom.courses', 'grades.course', 'attendances']);
        $visibleTerms = $this->grades->visibleTerms($enrollment, $request->user());

        return view('grades.report', compact('enrollment', 'visibleTerms'));
    }
}
