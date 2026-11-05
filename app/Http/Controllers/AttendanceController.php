<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Classroom;
use App\Services\EnrollmentTimeline;
use App\Services\TeachingAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'], 'on_date' => ['nullable', 'date_format:Y-m-d']]);
        $date = $data['on_date'] ?? now()->toDateString();
        $classroom = isset($data['classroom_id']) ? Classroom::with('academicYear')->find($data['classroom_id']) : null;
        if ($classroom) {
            TeachingAccess::authorize($request->user(), $classroom->id);
        }
        $enrollments = $classroom ? app(EnrollmentTimeline::class)->enrollmentsFor($classroom, $date) : collect();

        return view('attendance.index', ['classrooms' => TeachingAccess::classrooms($request->user())->get(), 'classroom' => $classroom, 'enrollments' => $enrollments, 'date' => $date]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['classroom_id' => ['required', 'integer', 'exists:classrooms,id'], 'on_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'], 'rows' => ['required', 'array', 'max:100'], 'rows.*.status' => ['required', Rule::in(array_keys(Attendance::STATUSES))], 'rows.*.note' => ['nullable', 'string', 'max:500'], 'rows.*.correction_reason' => ['nullable', 'string', 'max:500']]);
        DB::transaction(function () use ($data, $request) {
            $room = Classroom::lockForUpdate()->findOrFail($data['classroom_id']);
            TeachingAccess::authorize($request->user(), $room->id);
            $year = $room->academicYear;
            if ($data['on_date'] < $year->starts_on->format('Y-m-d') || $data['on_date'] > $year->ends_on->format('Y-m-d')) {
                throw ValidationException::withMessages(['on_date' => 'La fecha debe estar dentro del año escolar.']);
            }
            $members = app(EnrollmentTimeline::class)->enrollmentsFor($room, $data['on_date'])->keyBy('id');
            foreach ($data['rows'] as $id => $row) {
                if (! $members->has($id)) {
                    throw ValidationException::withMessages(['rows' => 'Un alumno ya no pertenece a esta sección. Recarga la lista.']);
                }
                if ($row['status'] === 'excused' && blank($row['note'] ?? null)) {
                    throw ValidationException::withMessages(['rows' => 'Indica un motivo para cada falta justificada.']);
                }
                $existing = Attendance::where('enrollment_id', $id)->whereDate('on_date', $data['on_date'])->first();
                if ($existing && $existing->classroom_id !== $room->id) {
                    throw ValidationException::withMessages(['rows' => 'Existe asistencia de ese día en la sección anterior. Conserva ese registro.']);
                }
                $values = ['classroom_id' => $room->id, 'user_id' => $request->user()->id, 'status' => $row['status'], 'note' => $row['note'] ?? null];
                if ($existing) {
                    $changed = $existing->status !== $row['status'] || (string) $existing->note !== (string) ($row['note'] ?? null);
                    if ($changed && blank($row['correction_reason'] ?? null)) {
                        throw ValidationException::withMessages(['rows' => 'Indica el motivo de la corrección de asistencia.']);
                    }
                    if ($changed) {
                        $values += ['correction_reason' => $row['correction_reason'], 'corrected_by' => $request->user()->id, 'corrected_at' => now()];
                    }
                    $existing->update($values);
                } else {
                    Attendance::create($values + ['enrollment_id' => $id, 'on_date' => $data['on_date']]);
                }
            }
        }, 3);

        return back()->with('success', 'Asistencia guardada.');
    }
}
