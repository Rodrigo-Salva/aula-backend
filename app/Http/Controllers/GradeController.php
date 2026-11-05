<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGradesRequest;
use App\Models\Enrollment;
use App\Services\GradeService;
use App\Services\TeachingAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class GradeController extends Controller
{
    public function __construct(private GradeService $grades) {}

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

    public function store(StoreGradesRequest $request)
    {
        $data = $request->validated();
        $this->grades->save($request->user(), $data['classroom_id'], $data['course_id'], $data['term'], $data['rows']);

        return back()->with('success', 'Calificaciones guardadas.');
    }

    public function report(Request $request, Enrollment $enrollment)
    {
        Gate::authorize('read-student', $enrollment->student);
        $enrollment->load(['student', 'academicYear.terms', 'classroom.courses', 'grades.course', 'attendances']);
        $visibleTerms = $this->grades->applyVisibility($enrollment, $request->user());

        return view('grades.report', compact('enrollment', 'visibleTerms'));
    }
}
