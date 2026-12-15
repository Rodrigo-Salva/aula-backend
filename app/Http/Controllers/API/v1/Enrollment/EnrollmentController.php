<?php

namespace App\Http\Controllers\API\v1\Enrollment;

use App\Actions\v1\Enrollment\ChangeEnrollmentStatusAction;
use App\Actions\v1\Enrollment\EnrollStudentAction;
use App\DTOs\v1\Enrollment\ChangeEnrollmentStatusDto;
use App\DTOs\v1\Enrollment\EnrollStudentDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\v1\Enrollment\StoreEnrollmentRequest;
use App\Http\Requests\API\v1\Enrollment\UpdateEnrollmentRequest;
use App\Http\Resources\v1\ClassroomResource;
use App\Http\Resources\v1\EnrollmentResource;
use App\Http\Resources\v1\StudentResource;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Student;
use App\Services\DocumentCompliance;
use App\Support\Csv;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;

class EnrollmentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return self::authorizeResource(Enrollment::class, 'enrollment');
    }

    private function query(Request $request)
    {
        $q = mb_substr((string) $request->query('q', ''), 0, 100);

        return Enrollment::with(['student', 'academicYear', 'classroom', 'user'])
            ->when($request->filled('year'), fn ($query) => $query->where('academic_year_id', $request->query('year')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->when($q !== '', fn ($query) => $query->whereHas('student', fn ($s) => $s->where(fn ($s) => $s->where('document', 'like', "%{$q}%")->orWhere('first_name', 'like', "%{$q}%")->orWhere('last_name', 'like', "%{$q}%"))))->latest();
    }

    public function index(Request $request)
    {
        return EnrollmentResource::collection($this->query($request)->paginate($this->perPage($request, 12))->withQueryString());
    }

    public function catalog(): JsonResponse
    {
        $classrooms = Classroom::query()->whereHas('academicYear', fn ($year) => $year->where('is_open', true))
            ->with('academicYear')->withCount(['enrollments as occupied' => fn ($query) => $query->where('status', 'active')])
            ->orderByDesc('academic_year_id')->orderBy('level')->orderBy('grade')->orderBy('section')->get();

        return response()->json(['data' => [
            'students' => StudentResource::collection(Student::query()->where('active', true)->orderBy('last_name')->orderBy('first_name')->get()),
            'classrooms' => ClassroomResource::collection($classrooms),
        ]]);
    }

    public function store(StoreEnrollmentRequest $request): JsonResponse
    {
        return (new EnrollStudentAction(new Enrollment))->execute(EnrollStudentDto::fromRequest($request));
    }

    /** Constancia de matrícula: incluye los documentos obligatorios que aún faltan. */
    public function show(Enrollment $enrollment, DocumentCompliance $compliance): JsonResponse
    {
        $enrollment->load(['student.documents', 'academicYear.documentRequirements', 'classroom.courses', 'user']);

        return response()->json(['data' => array_merge(
            (new EnrollmentResource($enrollment))->resolve(),
            ['missing_documents' => $compliance->missingKinds($enrollment)->all()],
        )]);
    }

    public function update(UpdateEnrollmentRequest $request, Enrollment $enrollment): JsonResponse
    {
        return (new ChangeEnrollmentStatusAction($enrollment))->execute(ChangeEnrollmentStatusDto::fromRequest($request));
    }

    public function export(Request $request)
    {
        return response()->streamDownload(function () use ($request) {
            $out = Csv::open();
            Csv::header($out, ['Código', 'Documento', 'Alumno', 'Año', 'Nivel', 'Grado', 'Sección', 'Estado', 'Fecha']);
            foreach ($this->query($request)->lazy(200) as $item) {
                Csv::row($out, [$item->code, $item->student->document, $item->student->full_name, $item->academicYear->name, $item->classroom->level, $item->classroom->grade, $item->classroom->section, $item->status === 'active' ? 'Activa' : 'Anulada', $item->enrolled_on?->format('d/m/Y')]);
            }
            fclose($out);
        }, 'matriculas-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
