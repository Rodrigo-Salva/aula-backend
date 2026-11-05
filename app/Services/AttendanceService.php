<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public function __construct(private EnrollmentTimeline $timeline) {}

    /**
     * Registra o corrige la asistencia de una sección en una fecha.
     *
     * @param  array<int, array{status: string, note?: ?string, correction_reason?: ?string}>  $rows  indexadas por id de matrícula
     */
    public function save(User $user, int $classroomId, string $date, array $rows): void
    {
        DB::transaction(function () use ($user, $classroomId, $date, $rows) {
            $room = Classroom::lockForUpdate()->findOrFail($classroomId);
            TeachingAccess::authorize($user, $room->id);
            $this->assertWithinYear($room, $date);
            $members = $this->timeline->enrollmentsFor($room, $date)->keyBy('id');
            foreach ($rows as $enrollmentId => $row) {
                if (! $members->has($enrollmentId)) {
                    $this->fail('Un alumno ya no pertenece a esta sección. Recarga la lista.');
                }
                $this->saveRow($user, $room, $date, (int) $enrollmentId, $row);
            }
        }, 3);
    }

    private function saveRow(User $user, Classroom $room, string $date, int $enrollmentId, array $row): void
    {
        if ($row['status'] === 'excused' && blank($row['note'] ?? null)) {
            $this->fail('Indica un motivo para cada falta justificada.');
        }
        $existing = Attendance::where('enrollment_id', $enrollmentId)->whereDate('on_date', $date)->first();
        if ($existing && $existing->classroom_id !== $room->id) {
            $this->fail('Existe asistencia de ese día en la sección anterior. Conserva ese registro.');
        }
        $values = ['classroom_id' => $room->id, 'user_id' => $user->id, 'status' => $row['status'], 'note' => $row['note'] ?? null];
        if (! $existing) {
            Attendance::create($values + ['enrollment_id' => $enrollmentId, 'on_date' => $date]);

            return;
        }
        $changed = $existing->status !== $row['status'] || (string) $existing->note !== (string) ($row['note'] ?? null);
        if ($changed && blank($row['correction_reason'] ?? null)) {
            $this->fail('Indica el motivo de la corrección de asistencia.');
        }
        if ($changed) {
            $values += ['correction_reason' => $row['correction_reason'], 'corrected_by' => $user->id, 'corrected_at' => now()];
        }
        $existing->update($values);
    }

    private function assertWithinYear(Classroom $room, string $date): void
    {
        $year = $room->academicYear;
        if ($date < $year->starts_on->format('Y-m-d') || $date > $year->ends_on->format('Y-m-d')) {
            throw ValidationException::withMessages(['on_date' => 'La fecha debe estar dentro del año escolar.']);
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['rows' => $message]);
    }
}
