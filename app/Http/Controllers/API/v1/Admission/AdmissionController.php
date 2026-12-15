<?php

namespace App\Http\Controllers\API\v1\Admission;

use App\Http\Controllers\Controller;
use App\Http\Resources\v1\AdmissionApplicationResource;
use App\Models\AdmissionApplication;
use App\Models\AdmissionEvaluation;
use App\Models\Applicant;
use App\Models\Classroom;
use App\Services\AdmissionEnrollment;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdmissionController extends Controller
{
    public function index(Request $request)
    {
        $query = AdmissionApplication::with(['applicant', 'academicYear'])->latest();
        $query->when($request->string('status')->toString(), fn ($q, $status) => $q->where('status', $status));
        $query->when($request->integer('academic_year_id'), fn ($q, $year) => $q->where('academic_year_id', $year));
        $query->when($request->string('q')->toString(), fn ($q, $term) => $q->whereHas('applicant', fn ($a) => $a->where('document', 'like', "%$term%")->orWhere('first_name', 'like', "%$term%")->orWhere('last_name', 'like', "%$term%")));

        return AdmissionApplicationResource::collection($query->paginate(min(100, max(1, $request->integer('per_page', 20)))));
    }

    public function show(AdmissionApplication $admission): AdmissionApplicationResource
    {
        return new AdmissionApplicationResource($admission->load(['applicant', 'academicYear', 'evaluations.user', 'documents']));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateApplication($request);
        $application = DB::transaction(function () use ($data) {
            $applicant = Applicant::updateOrCreate(['document' => $data['document']], collect($data)->only(['first_name', 'last_name', 'birth_date', 'guardian_name', 'guardian_phone', 'guardian_email', 'address'])->all());

            return AdmissionApplication::create([
                'applicant_id' => $applicant->id, 'academic_year_id' => $data['academic_year_id'], 'level' => $data['level'],
                'grade' => $data['grade'], 'status' => $data['status'] ?? 'draft', 'notes' => $data['notes'] ?? null,
            ]);
        });

        return response()->json(['message' => 'Postulación registrada.', 'data' => new AdmissionApplicationResource($application->load(['applicant', 'academicYear']))], 201);
    }

    public function update(Request $request, AdmissionApplication $admission): JsonResponse
    {
        abort_if($admission->status === 'enrolled', 422, 'Una postulación matriculada ya no se puede editar.');
        $data = $this->validateApplication($request, $admission);
        DB::transaction(function () use ($admission, $data) {
            $admission->applicant->update(collect($data)->only(['document', 'first_name', 'last_name', 'birth_date', 'guardian_name', 'guardian_phone', 'guardian_email', 'address'])->all());
            $admission->update(collect($data)->only(['academic_year_id', 'level', 'grade', 'notes'])->all());
        });

        return response()->json(['message' => 'Postulación actualizada.', 'data' => new AdmissionApplicationResource($admission->refresh()->load(['applicant', 'academicYear']))]);
    }

    public function status(Request $request, AdmissionApplication $admission): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(AdmissionApplication::STATUSES)], 'notes' => ['nullable', 'string', 'max:2000']]);
        $allowed = ['draft' => ['submitted'], 'submitted' => ['under_review', 'rejected'], 'under_review' => ['accepted', 'rejected'], 'rejected' => ['submitted'], 'accepted' => ['under_review'], 'enrolled' => []];
        if (! in_array($data['status'], $allowed[$admission->status] ?? [], true)) {
            throw ValidationException::withMessages(['status' => 'El cambio de estado solicitado no está permitido.']);
        }
        $admission->update(['status' => $data['status'], 'notes' => $data['notes'] ?? $admission->notes, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);

        return response()->json(['message' => 'Estado actualizado.', 'data' => new AdmissionApplicationResource($admission->refresh()->load(['applicant', 'academicYear']))]);
    }

    public function evaluate(Request $request, AdmissionApplication $admission): JsonResponse
    {
        abort_if(in_array($admission->status, ['enrolled', 'draft'], true), 422, 'La postulación no está disponible para evaluación.');
        $data = $request->validate(['criterion' => ['required', 'string', 'max:120'], 'score' => ['required', 'numeric', 'min:0', 'lte:max_score'], 'max_score' => ['required', 'numeric', 'gt:0', 'max:9999'], 'note' => ['nullable', 'string', 'max:500']]);
        $evaluation = AdmissionEvaluation::create($data + ['admission_application_id' => $admission->id, 'user_id' => $request->user()->id]);

        return response()->json(['message' => 'Evaluación registrada.', 'data' => $evaluation], 201);
    }

    public function enroll(Request $request, AdmissionApplication $admission, AdmissionEnrollment $service): JsonResponse
    {
        $data = $request->validate(['classroom_id' => ['required', 'integer'], 'enrolled_on' => ['nullable', 'date']]);
        $enrollment = $service->execute($admission, Classroom::findOrFail($data['classroom_id']), $request->user(), $data['enrolled_on'] ?? null);

        return response()->json(['message' => 'Postulante convertido en estudiante y matriculado.', 'data' => ['enrollment_id' => $enrollment->id, 'student_id' => $enrollment->student_id]]);
    }

    private function validateApplication(Request $request, ?AdmissionApplication $application = null): array
    {
        $applicant = $application?->applicant;

        return $request->validate([
            'document' => ['required', 'regex:/^[A-Za-z0-9-]{6,20}$/', Rule::unique('applicants')->where('school_id', app(TenantContext::class)->id())->ignore($applicant)],
            'first_name' => ['required', 'string', 'max:100'], 'last_name' => ['required', 'string', 'max:100'],
            'birth_date' => ['required', 'date', 'before:today'], 'guardian_name' => ['required', 'string', 'max:150'],
            'guardian_phone' => ['required', 'string', 'max:30'], 'guardian_email' => ['nullable', 'email', 'max:255'], 'address' => ['nullable', 'string', 'max:255'],
            'academic_year_id' => ['required', Rule::exists('academic_years', 'id')->where('school_id', app(TenantContext::class)->id())],
            'level' => ['required', Rule::in(['Inicial', 'Primaria', 'Secundaria'])], 'grade' => ['required', 'integer', 'min:1', 'max:6'],
            'status' => ['nullable', Rule::in(['draft', 'submitted'])], 'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
