<?php

namespace App\Http\Controllers;

use App\Models\AcademicTerm;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Services\TeachingAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GradeController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'], 'course_id' => ['nullable', 'integer', 'exists:courses,id'], 'term' => ['nullable', 'integer', 'between:1,4']]);
        $classroom = isset($data['classroom_id']) ? Classroom::with(['academicYear', 'courses'])->find($data['classroom_id']) : null;
        $courseId = $data['course_id'] ?? null;
        $term = $data['term'] ?? 1;
        if ($classroom) {
            TeachingAccess::authorize($request->user(), $classroom->id, $courseId === null ? null : (int) $courseId);
            if ($request->user()->role === 'docente') {
                $assigned = TeachingAccess::lessons($request->user(), $classroom->id)->pluck('course_id');
                $classroom->setRelation('courses', $classroom->courses->whereIn('id', $assigned));
            }
        }
        if ($classroom && $courseId && ! $classroom->courses->contains('id', $courseId)) {
            throw ValidationException::withMessages(['course_id' => 'El curso no corresponde a la sección.']);
        }
        $enrollments = $classroom && $courseId ? $classroom->enrollments()->where('status', 'active')->with(['student', 'grades' => fn ($q) => $q->where('course_id', $courseId)->where('term', $term)])->get()->sortBy('student.last_name') : collect();
        $academicTerm = $classroom ? $classroom->academicYear->terms()->where('number', $term)->first() : null;

        return view('grades.index', ['classrooms' => TeachingAccess::classrooms($request->user())->get(), 'classroom' => $classroom, 'courseId' => $courseId, 'term' => $term, 'academicTerm' => $academicTerm, 'enrollments' => $enrollments]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['classroom_id' => ['required', 'integer', 'exists:classrooms,id'], 'course_id' => ['required', 'integer', 'exists:courses,id'], 'term' => ['required', 'integer', 'between:1,4'], 'rows' => ['required', 'array', 'max:100'], 'rows.*.mark' => ['nullable', Rule::in(array_keys(Grade::MARKS))], 'rows.*.comment' => ['nullable', 'string', 'max:500']]);
        DB::transaction(function () use ($data, $request) {
            $room = Classroom::lockForUpdate()->findOrFail($data['classroom_id']);
            $term = AcademicTerm::where('academic_year_id', $room->academic_year_id)->where('number', $data['term'])->lockForUpdate()->first();
            if (! $term || $term->status !== 'open') {
                throw ValidationException::withMessages(['term' => 'El bimestre está cerrado. Un administrador debe reabrirlo antes de editar notas.']);
            }
            TeachingAccess::authorize($request->user(), $room->id, (int) $data['course_id']);
            if (! $room->courses()->whereKey($data['course_id'])->exists()) {
                throw ValidationException::withMessages(['course_id' => 'El curso no está asignado a esta sección.']);
            }
            $members = $room->enrollments()->where('status', 'active')->pluck('id');
            foreach ($data['rows'] as $id => $row) {
                if (! $members->contains($id)) {
                    throw ValidationException::withMessages(['rows' => 'La lista de alumnos cambió. Recárgala.']);
                }
                // An empty selection leaves the previous mark unchanged.
                if (! empty($row['mark'])) {
                    Grade::updateOrCreate(['enrollment_id' => $id, 'course_id' => $data['course_id'], 'term' => $data['term']], ['mark' => $row['mark'], 'comment' => $row['comment'] ?? null, 'user_id' => $request->user()->id]);
                }
            }
        }, 3);

        return back()->with('success', 'Calificaciones guardadas.');
    }

    public function report(Enrollment $enrollment)
    {
        Gate::authorize('read-student', $enrollment->student);
        $enrollment->load(['student', 'academicYear.terms', 'classroom.courses', 'grades.course', 'attendances']);
        $visibleTerms = $enrollment->academicYear->terms;
        if (auth()->user()->role === 'apoderado') {
            $visibleTerms = $visibleTerms->where('status', 'published')->values();
            $enrollment->setRelation('grades', $enrollment->grades->whereIn('term', $visibleTerms->pluck('number'))->values());
        }

        return view('grades.report', compact('enrollment', 'visibleTerms'));
    }
}
