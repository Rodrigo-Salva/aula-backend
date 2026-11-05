<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Student;
use App\Services\DocumentCompliance;
use App\Services\EnrollmentService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EnrollmentController extends Controller
{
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
        return view('enrollments.index', ['enrollments' => $this->query($request)->paginate(12)->withQueryString(), 'years' => AcademicYear::orderByDesc('name')->get()]);
    }

    public function create()
    {
        return view('enrollments.form', ['students' => Student::where('active', true)->orderBy('last_name')->get(), 'classrooms' => Classroom::with('academicYear')->withCount(['enrollments as occupied' => fn ($q) => $q->where('status', 'active')])->whereHas('academicYear', fn ($q) => $q->where('is_open', true))->orderBy('level')->orderBy('grade')->get()]);
    }

    public function store(Request $request, EnrollmentService $service)
    {
        $data = $request->validate(['student_id' => ['required', 'integer', 'exists:students,id'], 'classroom_id' => ['required', 'integer', 'exists:classrooms,id'], 'enrolled_on' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'], 'notes' => ['nullable', 'string', 'max:2000']]);
        $data['enrolled_on'] ??= now()->toDateString();
        $enrollment = $service->enroll($data, $request->user()->id);

        return redirect()->route('enrollments.show', $enrollment)->with('success', 'Matrícula registrada correctamente.');
    }

    public function show(Enrollment $enrollment)
    {
        return view('enrollments.show', ['enrollment' => $enrollment->load(['student', 'student.documents', 'academicYear.documentRequirements', 'classroom.courses', 'user']), 'missingDocuments' => app(DocumentCompliance::class)->missingKinds($enrollment)]);
    }

    public function update(Request $request, Enrollment $enrollment, EnrollmentService $service)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'cancelled'])], 'reason' => ['required_if:status,cancelled', 'nullable', 'string', 'max:1000']]);
        $service->changeStatus($enrollment, $data['status'], $data['reason'] ?? null);

        return back()->with('success', 'Estado de matrícula actualizado.');
    }

    public function export(Request $request)
    {
        return response()->streamDownload(function () use ($request) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Código', 'Documento', 'Alumno', 'Año', 'Nivel', 'Grado', 'Sección', 'Estado', 'Fecha'], ';', '"', '');
            foreach ($this->query($request)->lazy(200) as $item) {
                $row = [$item->code, $item->student->document, $item->student->full_name, $item->academicYear->name, $item->classroom->level, $item->classroom->grade, $item->classroom->section, $item->status === 'active' ? 'Activa' : 'Anulada', $item->enrolled_on?->format('d/m/Y')];
                $row = array_map(fn ($cell) => preg_match('/^[\s]*[=+@-]/u', (string) $cell) ? "'".$cell : $cell, $row);
                fputcsv($out, $row, ';', '"', '');
            }
            fclose($out);
        }, 'matriculas-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
