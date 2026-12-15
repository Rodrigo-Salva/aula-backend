<?php

namespace App\Http\Controllers\API\v1\Teaching;

use App\Http\Controllers\Controller;
use App\Http\Resources\v1\ClassroomResource;
use App\Http\Resources\v1\CompetencyResource;
use App\Http\Resources\v1\EnrollmentResource;
use App\Models\AcademicTerm;
use App\Models\Classroom;
use App\Models\Competency;
use App\Models\CompetencyScore;
use App\Models\Grade;
use App\Services\GradeSheet;
use App\Services\TeachingAccess;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CompetencyGradeController extends Controller
{
    public function __construct(private GradeSheet $grades) {}

    public function index(Request $request): JsonResponse
    {
        $data = $this->scope($request);
        $classroom = $this->grades->classroomFor($request->user(), $data['classroom_id'], $data['course_id']);
        $competencies = Competency::query()->with('criteria')->where('academic_year_id', $classroom->academic_year_id)->where('course_id', $data['course_id'])->where('active', true)->orderBy('position')->get();
        $enrollments = $classroom->enrollments()->where('status', 'active')->with(['student', 'competencyScores' => fn ($query) => $query->where('term', $data['term'])->whereIn('competency_id', $competencies->pluck('id'))])->get()->sortBy('student.last_name')->values();
        $term = $classroom->academicYear->terms()->where('number', $data['term'])->first();

        return response()->json(['data' => [
            'term' => $data['term'], 'editable' => $term?->status === 'open',
            'classroom' => new ClassroomResource($classroom),
            'competencies' => CompetencyResource::collection($competencies),
            'enrollments' => EnrollmentResource::collection($enrollments),
        ]]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->scope($request) + $request->validate([
            'rows' => ['required', 'array', 'max:100'], 'rows.*.scores' => ['required', 'array', 'max:30'],
            'rows.*.scores.*.mark' => ['nullable', Rule::in(array_keys(Grade::MARKS))],
            'rows.*.scores.*.feedback' => ['nullable', 'string', 'max:500'],
        ]);
        $classroom = Classroom::with('academicYear')->findOrFail($data['classroom_id']);
        TeachingAccess::authorize($request->user(), $classroom->id, $data['course_id']);
        $term = AcademicTerm::where('academic_year_id', $classroom->academic_year_id)->where('number', $data['term'])->first();
        if (! $term || $term->status !== 'open') {
            throw ValidationException::withMessages(['term' => 'El bimestre está cerrado.']);
        }
        $competencies = Competency::where('academic_year_id', $classroom->academic_year_id)->where('course_id', $data['course_id'])->where('active', true)->get()->keyBy('id');
        $members = $classroom->enrollments()->where('status', 'active')->pluck('id');

        DB::transaction(function () use ($data, $request, $competencies, $members) {
            foreach ($data['rows'] as $enrollmentId => $row) {
                if (! $members->contains((int) $enrollmentId)) {
                    throw ValidationException::withMessages(['rows' => 'La lista de estudiantes cambió. Recárgala.']);
                }
                foreach ($row['scores'] as $competencyId => $score) {
                    if (! $competencies->has((int) $competencyId)) {
                        throw ValidationException::withMessages(['rows' => 'Se recibió una competencia que no corresponde al curso.']);
                    }
                    if (empty($score['mark'])) {
                        CompetencyScore::where(['enrollment_id' => $enrollmentId, 'competency_id' => $competencyId, 'term' => $data['term']])->delete();
                    } else {
                        CompetencyScore::updateOrCreate(
                            ['enrollment_id' => $enrollmentId, 'competency_id' => $competencyId, 'term' => $data['term']],
                            ['mark' => $score['mark'], 'feedback' => $score['feedback'] ?? null, 'user_id' => $request->user()->id],
                        );
                    }
                }
                $this->consolidate((int) $enrollmentId, $data['course_id'], $data['term'], $competencies, $request->user()->id);
            }
        }, 3);

        return response()->json(['message' => 'Calificaciones por competencia guardadas.']);
    }

    private function consolidate(int $enrollmentId, int $courseId, int $term, $competencies, int $userId): void
    {
        $values = ['AD' => 4, 'A' => 3, 'B' => 2, 'C' => 1];
        $scores = CompetencyScore::where('enrollment_id', $enrollmentId)->where('term', $term)->whereIn('competency_id', $competencies->keys())->get();
        if ($scores->isEmpty()) {
            Grade::where(['enrollment_id' => $enrollmentId, 'course_id' => $courseId, 'term' => $term])->delete();

            return;
        }
        $weight = $scores->sum(fn ($score) => (float) $competencies[$score->competency_id]->weight);
        $average = $scores->sum(fn ($score) => $values[$score->mark] * (float) $competencies[$score->competency_id]->weight) / max($weight, 0.01);
        $mark = $average >= 3.5 ? 'AD' : ($average >= 2.5 ? 'A' : ($average >= 1.5 ? 'B' : 'C'));
        Grade::updateOrCreate(['enrollment_id' => $enrollmentId, 'course_id' => $courseId, 'term' => $term], ['mark' => $mark, 'comment' => 'Consolidado automático por competencias.', 'user_id' => $userId]);
    }

    private function scope(Request $request): array
    {
        $schoolId = app(TenantContext::class)->id();

        return $request->validate([
            'classroom_id' => ['required', Rule::exists('classrooms', 'id')->where('school_id', $schoolId)],
            'course_id' => ['required', Rule::exists('courses', 'id')->where('school_id', $schoolId)],
            'term' => ['required', 'integer', 'between:1,4'],
        ]);
    }
}
