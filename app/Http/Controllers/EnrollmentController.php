<?php

namespace App\Http\Controllers;

use App\Actions\Enrollment\ChangeEnrollmentStatusAction;
use App\Actions\Enrollment\EnrollStudentAction;
use App\DTOs\Enrollment\ChangeEnrollmentStatusDto;
use App\DTOs\Enrollment\EnrollStudentDto;
use App\Http\Requests\Enrollment\StoreEnrollmentRequest;
use App\Http\Requests\Enrollment\UpdateEnrollmentRequest;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Student;
use App\Services\DocumentCompliance;
use App\Support\Csv;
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
        return view('enrollments.index', ['enrollments' => $this->query($request)->paginate(12)->withQueryString(), 'years' => AcademicYear::orderByDesc('name')->get()]);
    }

    public function create()
    {
        return view('enrollments.form', ['students' => Student::where('active', true)->orderBy('last_name')->get(), 'classrooms' => Classroom::with('academicYear')->withCount(['enrollments as occupied' => fn ($q) => $q->where('status', 'active')])->whereHas('academicYear', fn ($q) => $q->where('is_open', true))->orderBy('level')->orderBy('grade')->get()]);
    }

    public function store(StoreEnrollmentRequest $request, EnrollStudentAction $action)
    {
        $enrollment = $action->execute(EnrollStudentDto::fromRequest($request));

        return redirect()->route('enrollments.show', $enrollment)->with('success', 'Matrícula registrada correctamente.');
    }

    public function show(Enrollment $enrollment)
    {
        return view('enrollments.show', ['enrollment' => $enrollment->load(['student', 'student.documents', 'academicYear.documentRequirements', 'classroom.courses', 'user']), 'missingDocuments' => app(DocumentCompliance::class)->missingKinds($enrollment)]);
    }

    public function update(UpdateEnrollmentRequest $request, Enrollment $enrollment, ChangeEnrollmentStatusAction $action)
    {
        $action->execute($enrollment, ChangeEnrollmentStatusDto::fromRequest($request));

        return back()->with('success', 'Estado de matrícula actualizado.');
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
