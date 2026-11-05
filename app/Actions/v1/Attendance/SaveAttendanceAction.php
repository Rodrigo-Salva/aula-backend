<?php

namespace App\Actions\v1\Attendance;

use App\DTOs\v1\Attendance\SaveAttendanceDto;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Services\EnrollmentTimeline;
use App\Services\TeachingAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Registra o corrige la asistencia de una sección en una fecha. */
class SaveAttendanceAction
{
    public function __construct(private EnrollmentTimeline $timeline) {}

    public function execute(SaveAttendanceDto $dto): void
    {
        DB::transaction(function () use ($dto) {
            $room = Classroom::lockForUpdate()->findOrFail($dto->classroomId);
            TeachingAccess::authorize($dto->user, $room->id);
            $this->assertWithinYear($room, $dto->date);
            $members = $this->timeline->enrollmentsFor($room, $dto->date)->keyBy('id');
            foreach ($dto->rows as $enrollmentId => $row) {
                if (! $members->has($enrollmentId)) {
                    $this->fail('Un alumno ya no pertenece a esta sección. Recarga la lista.');
                }
                $this->saveRow($dto, $room, (int) $enrollmentId, $row);
            }
        }, 3);
    }

    private function saveRow(SaveAttendanceDto $dto, Classroom $room, int $enrollmentId, array $row): void
    {
        if ($row['status'] === 'excused' && blank($row['note'] ?? null)) {
            $this->fail('Indica un motivo para cada falta justificada.');
        }
        $existing = Attendance::where('enrollment_id', $enrollmentId)->whereDate('on_date', $dto->date)->first();
        if ($existing && $existing->classroom_id !== $room->id) {
            $this->fail('Existe asistencia de ese día en la sección anterior. Conserva ese registro.');
        }
        $values = ['classroom_id' => $room->id, 'user_id' => $dto->user->id, 'status' => $row['status'], 'note' => $row['note'] ?? null];
        if (! $existing) {
            Attendance::create($values + ['enrollment_id' => $enrollmentId, 'on_date' => $dto->date]);

            return;
        }
        $changed = $existing->status !== $row['status'] || (string) $existing->note !== (string) ($row['note'] ?? null);
        if ($changed && blank($row['correction_reason'] ?? null)) {
            $this->fail('Indica el motivo de la corrección de asistencia.');
        }
        if ($changed) {
            $values += ['correction_reason' => $row['correction_reason'], 'corrected_by' => $dto->user->id, 'corrected_at' => now()];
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
