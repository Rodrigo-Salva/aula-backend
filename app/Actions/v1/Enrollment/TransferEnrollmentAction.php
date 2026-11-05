<?php

namespace App\Actions\v1\Enrollment;

use App\DTOs\v1\Enrollment\TransferEnrollmentDto;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\EnrollmentTransfer;
use App\Models\Student;
use App\Services\ClassroomCapacity;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Traslada una matrícula activa a otra sección del mismo año, nivel y grado. */
class TransferEnrollmentAction
{
    public function __construct(private ClassroomCapacity $capacity) {}

    public function execute(Enrollment $enrollment, TransferEnrollmentDto $dto): void
    {
        DB::transaction(function () use ($enrollment, $dto) {
            Student::lockForUpdate()->findOrFail($enrollment->student_id);
            $record = Enrollment::lockForUpdate()->findOrFail($enrollment->id);
            $rooms = Classroom::whereIn('id', [$record->classroom_id, $dto->targetClassroomId])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $source = $rooms->get($record->classroom_id);
            $target = $rooms->get($dto->targetClassroomId);
            $year = AcademicYear::lockForUpdate()->findOrFail($record->academic_year_id);
            $this->assertCanTransfer($record, $year, $source, $target);
            $this->capacity->assertHasVacancy($target);
            EnrollmentTransfer::create(['enrollment_id' => $record->id, 'from_classroom_id' => $source->id, 'to_classroom_id' => $target->id, 'user_id' => $dto->userId, 'reason' => $dto->reason, 'occurred_on' => now()->toDateString()]);
            $record->update(['classroom_id' => $target->id]);
        }, 3);
    }

    private function assertCanTransfer(Enrollment $record, AcademicYear $year, Classroom $source, ?Classroom $target): void
    {
        if (! $target || $source->id === $target->id) {
            $this->fail('Selecciona otra sección.');
        }
        if ($record->status !== 'active' || ! $year->is_open) {
            $this->fail('Se requiere matrícula activa y año abierto.');
        }
        if (today()->lt($year->starts_on) || today()->gt($year->ends_on)) {
            $this->fail('El traslado debe realizarse dentro de las fechas del año escolar.');
        }
        if ($source->academic_year_id !== $target->academic_year_id || $source->level !== $target->level || $source->grade !== $target->grade) {
            $this->fail('El traslado debe ser dentro del mismo año, nivel y grado.');
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['classroom_id' => $message]);
    }
}
