<?php

namespace App\Actions\v1\Enrollment;

use App\DTOs\v1\Enrollment\ChangeEnrollmentStatusDto;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Student;
use App\Services\ClassroomCapacity;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Anula o reactiva una matrícula conservando su historial. */
class ChangeEnrollmentStatusAction
{
    public function __construct(private ClassroomCapacity $capacity) {}

    public function execute(Enrollment $enrollment, ChangeEnrollmentStatusDto $dto): void
    {
        DB::transaction(function () use ($enrollment, $dto) {
            $student = Student::lockForUpdate()->findOrFail($enrollment->student_id);
            $current = Enrollment::findOrFail($enrollment->id);
            $classroom = Classroom::lockForUpdate()->findOrFail($current->classroom_id);
            $year = AcademicYear::lockForUpdate()->findOrFail($enrollment->academic_year_id);
            $record = Enrollment::lockForUpdate()->findOrFail($enrollment->id);
            if ($record->status === $dto->status) {
                return;
            }
            if ($dto->status === 'active') {
                if (! $student->active || ! $year->is_open) {
                    throw ValidationException::withMessages(['status' => 'Para reactivar, el alumno debe estar activo y el año abierto.']);
                }
                $this->capacity->assertHasVacancy($classroom);
            }
            $cancelled = $dto->status === 'cancelled';
            $record->update(['status' => $dto->status, 'cancelled_at' => $cancelled ? now() : null, 'cancellation_reason' => $cancelled ? $dto->reason : null]);
        }, 3);
    }
}
