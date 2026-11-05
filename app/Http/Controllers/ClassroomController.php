<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\EnrollmentTransfer;
use App\Services\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ClassroomController extends Controller
{
    public function index(Request $request)
    {
        $classrooms = Classroom::with(['academicYear', 'courses'])->withCount(['enrollments as occupied' => fn ($q) => $q->where('status', 'active')])->when($request->filled('year'), fn ($q) => $q->where('academic_year_id', $request->query('year')))->orderByDesc('academic_year_id')->orderBy('level')->orderBy('grade')->orderBy('section')->paginate(12)->withQueryString();

        return view('classrooms.index', ['classrooms' => $classrooms, 'years' => AcademicYear::orderByDesc('name')->get()]);
    }

    public function create()
    {
        return $this->form(new Classroom);
    }

    public function edit(Classroom $classroom)
    {
        return $this->form($classroom->load('courses'));
    }

    private function form(Classroom $classroom)
    {
        return view('classrooms.form', ['classroom' => $classroom, 'years' => AcademicYear::orderByDesc('name')->get(), 'courses' => Course::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($data) {
            $classroom = Classroom::create(collect($data)->except('courses')->all());
            $classroom->courses()->sync($data['courses'] ?? []);
            Audit::record('courses_linked', $classroom, [], ['course_ids' => $data['courses'] ?? []]);
        });

        return redirect()->route('classrooms.index')->with('success', 'Sección creada.');
    }

    public function update(Request $request, Classroom $classroom)
    {
        $data = $this->validated($request, $classroom);
        DB::transaction(function () use ($classroom, $data) {
            $record = Classroom::lockForUpdate()->findOrFail($classroom->id);
            if ($record->enrollments()->where('status', 'active')->count() > $data['capacity']) {
                throw ValidationException::withMessages(['capacity' => 'La capacidad no puede ser menor que las matrículas activas.']);
            }
            if ($record->enrollments()->exists() || EnrollmentTransfer::where('from_classroom_id', $record->id)->orWhere('to_classroom_id', $record->id)->exists() || $record->lessons()->exists()) {
                foreach (['academic_year_id', 'level', 'grade', 'section'] as $key) {
                    if ((string) $record->$key !== (string) $data[$key]) {
                        throw ValidationException::withMessages([$key => 'La sección tiene historial de matrículas. Conserva su año, nivel, grado y nombre.']);
                    }
                }
            }
            $before = $record->courses()->pluck('courses.id')->all();
            $removed = array_diff($before, $data['courses'] ?? []);
            if ($record->lessons()->whereIn('course_id', $removed)->exists()) {
                throw ValidationException::withMessages(['courses' => 'Retira primero las clases del horario de los cursos que deseas desasignar.']);
            }
            $record->update(collect($data)->except('courses')->all());
            $record->courses()->sync($data['courses'] ?? []);
            if ($removed || array_diff($data['courses'] ?? [], $before)) {
                Audit::record('courses_linked', $record, ['course_ids' => $before], ['course_ids' => $data['courses'] ?? []]);
            }
        }, 3);

        return redirect()->route('classrooms.index')->with('success', 'Sección actualizada.');
    }

    private function validated(Request $request, ?Classroom $classroom = null): array
    {
        $maxGrade = $request->input('level') === 'Primaria' ? 6 : 5;
        $minGrade = $request->input('level') === 'Inicial' ? 3 : 1;

        return $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'], 'level' => ['required', Rule::in(['Inicial', 'Primaria', 'Secundaria'])],
            'grade' => ['required', 'integer', 'min:'.$minGrade, 'max:'.$maxGrade],
            'section' => ['required', 'string', 'max:10', Rule::unique('classrooms')->where(fn ($q) => $q->where('academic_year_id', $request->input('academic_year_id'))->where('level', $request->input('level'))->where('grade', $request->input('grade')))->ignore($classroom)],
            'capacity' => ['required', 'integer', 'min:1', 'max:100'], 'tutor' => ['nullable', 'string', 'max:150'],
            'courses' => ['nullable', 'array'], 'courses.*' => ['integer', 'distinct', 'exists:courses,id'],
        ]);
    }
}
