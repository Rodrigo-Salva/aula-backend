<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Enrollment;
use App\Services\EnrollmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PromotionController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['source_id' => ['nullable', 'integer', 'exists:classrooms,id'], 'target_id' => ['nullable', 'integer', 'exists:classrooms,id']]);
        $classrooms = Classroom::with('academicYear')->withCount(['enrollments as occupied' => fn ($query) => $query->where('status', 'active')])
            ->orderByDesc('academic_year_id')->orderBy('level')->orderBy('grade')->orderBy('section')->get();
        $source = isset($data['source_id']) ? $classrooms->firstWhere('id', (int) $data['source_id']) : null;
        $target = isset($data['target_id']) ? $classrooms->firstWhere('id', (int) $data['target_id']) : null;
        $students = $source ? $source->enrollments()->where('status', 'active')->with('student')->get()->sortBy('student.last_name') : collect();
        $compatible = $source ? $classrooms->filter(fn (Classroom $room) => $this->isNext($source, $room)) : collect();
        $available = $target ? max(0, $target->capacity - $target->occupied) : 0;

        return view('promotions.index', compact('classrooms', 'source', 'target', 'students', 'compatible', 'available'));
    }

    public function store(Request $request, EnrollmentService $service)
    {
        $data = $request->validate(['source_id' => ['required', 'integer', 'exists:classrooms,id'], 'target_id' => ['required', 'integer', 'exists:classrooms,id'], 'enrolled_on' => ['required', 'date_format:Y-m-d']]);
        $count = DB::transaction(function () use ($data, $request, $service) {
            $rooms = Classroom::with('academicYear')->whereIn('id', [$data['source_id'], $data['target_id']])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $source = $rooms->get($data['source_id']);
            $target = $rooms->get($data['target_id']);
            if (! $source || ! $target || ! $this->isNext($source, $target)) {
                throw ValidationException::withMessages(['target_id' => 'El destino debe ser el siguiente grado en un año escolar posterior.']);
            }
            if (! $target->academicYear->is_open) {
                throw ValidationException::withMessages(['target_id' => 'El año de destino está cerrado para matrículas.']);
            }
            $enrollments = Enrollment::where('classroom_id', $source->id)->where('status', 'active')->orderBy('id')->lockForUpdate()->get();
            if ($enrollments->isEmpty()) {
                throw ValidationException::withMessages(['source_id' => 'La sección de origen no tiene matrículas activas.']);
            }
            $occupied = Enrollment::where('classroom_id', $target->id)->where('status', 'active')->count();
            if ($occupied + $enrollments->count() > $target->capacity) {
                throw ValidationException::withMessages(['target_id' => 'No hay vacantes para renovar a todo el grupo.']);
            }
            foreach ($enrollments as $enrollment) {
                $service->enroll(['student_id' => $enrollment->student_id, 'classroom_id' => $target->id, 'enrolled_on' => $data['enrolled_on'], 'notes' => 'Renovación desde '.$source->label], $request->user()->id);
            }

            return $enrollments->count();
        }, 3);

        return redirect()->route('promotions.index')->with('success', $count.' matrículas renovadas correctamente.');
    }

    private function isNext(Classroom $source, Classroom $target): bool
    {
        if ($source->academic_year_id === $target->academic_year_id || $target->academicYear->starts_on->lte($source->academicYear->starts_on)) {
            return false;
        }
        [$level, $grade] = match (true) {
            $source->level === 'Inicial' && $source->grade < 5 => ['Inicial', $source->grade + 1],
            $source->level === 'Inicial' && $source->grade === 5 => ['Primaria', 1],
            $source->level === 'Primaria' && $source->grade < 6 => ['Primaria', $source->grade + 1],
            $source->level === 'Primaria' && $source->grade === 6 => ['Secundaria', 1],
            $source->level === 'Secundaria' && $source->grade < 5 => ['Secundaria', $source->grade + 1],
            default => [null, null],
        };

        return $target->level === $level && $target->grade === $grade;
    }
}
