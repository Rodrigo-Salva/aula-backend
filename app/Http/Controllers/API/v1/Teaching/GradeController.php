<?php

namespace App\Http\Controllers\API\v1\Teaching;

use App\Actions\v1\Grade\SaveGradesAction;
use App\DTOs\v1\Grade\SaveGradesDto;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\v1\Grade\SaveGradesRequest;
use App\Http\Resources\v1\AcademicTermResource;
use App\Http\Resources\v1\ClassroomResource;
use App\Http\Resources\v1\EnrollmentResource;
use App\Models\Enrollment;
use App\Services\GradeSheet;
use App\Services\TeachingAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class GradeController extends Controller
{
    public function __construct(private GradeSheet $grades) {}

    /** Secciones accesibles y, si se indica sección y curso, el registro de notas del bimestre. */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'], 'course_id' => ['nullable', 'integer', 'exists:courses,id'], 'term' => ['nullable', 'integer', 'between:1,4']]);
        $courseId = isset($data['course_id']) ? (int) $data['course_id'] : null;
        $term = (int) ($data['term'] ?? 1);
        $classroom = isset($data['classroom_id']) ? $this->grades->classroomFor($request->user(), (int) $data['classroom_id'], $courseId) : null;
        $enrollments = $classroom && $courseId ? $this->grades->sheet($classroom, $courseId, $term) : collect();
        $academicTerm = $classroom?->academicYear->terms()->where('number', $term)->first();

        return response()->json(['data' => [
            'term' => $term,
            'classrooms' => ClassroomResource::collection(TeachingAccess::classrooms($request->user())->get()),
            'classroom' => $classroom ? new ClassroomResource($classroom) : null,
            'academic_term' => $academicTerm ? new AcademicTermResource($academicTerm) : null,
            'enrollments' => EnrollmentResource::collection($enrollments->values()),
        ]]);
    }

    public function store(SaveGradesRequest $request, SaveGradesAction $action): JsonResponse
    {
        $action->execute(SaveGradesDto::fromRequest($request));

        return ApiResponse::createResponse()->withMessage('Calificaciones guardadas.')->build();
    }

    /** Libreta: las familias solo ven los bimestres publicados. */
    public function report(Request $request, Enrollment $enrollment): JsonResponse
    {
        Gate::authorize('view', $enrollment->student);
        $enrollment->load(['student', 'academicYear.terms', 'classroom.courses', 'grades.course', 'attendances']);
        $visibleTerms = $this->grades->visibleTerms($enrollment, $request->user());

        return response()->json(['data' => [
            'enrollment' => new EnrollmentResource($enrollment),
            'visible_terms' => AcademicTermResource::collection($visibleTerms),
        ]]);
    }
}
