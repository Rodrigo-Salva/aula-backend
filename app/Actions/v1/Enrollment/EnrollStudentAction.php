<?php

namespace App\Actions\v1\Enrollment;

use App\DTOs\v1\Enrollment\EnrollStudentDto;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Services\ClassroomCapacity;
use App\Services\DocumentCompliance;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EnrollStudentAction
{
    public function __construct(private ClassroomCapacity $capacity, private DocumentCompliance $compliance) {}

    public function execute(EnrollStudentDto $dto): Enrollment
    {
        return DB::transaction(function () use ($dto) {
            // El bloqueo del alumno serializa matrículas simultáneas en secciones distintas.
            $student = Student::lockForUpdate()->findOrFail($dto->studentId);
            $classroom = Classroom::lockForUpdate()->findOrFail($dto->classroomId);
            $year = AcademicYear::lockForUpdate()->findOrFail($classroom->academic_year_id);
            $this->assertCanEnroll($student, $classroom, $year, $dto->enrolledOn);

            $enrollment = Enrollment::create([
                'student_id' => $student->id, 'academic_year_id' => $year->id,
                'classroom_id' => $classroom->id, 'user_id' => $dto->userId,
                'enrolled_on' => $dto->enrolledOn, 'status' => 'active', 'notes' => $dto->notes,
            ]);
            $this->compliance->apply($enrollment);
            if ($enrollment->fresh()->admission_status === 'provisional' && (SchoolSetting::find(1)?->document_policy ?? 'provisional') === 'block') {
                $this->fail('student_id', 'El expediente no tiene todos los documentos obligatorios aprobados.');
            }

            return $enrollment->fresh();
        }, 3);
    }

    private function assertCanEnroll(Student $student, Classroom $classroom, AcademicYear $year, string $enrolledOn): void
    {
        if (! $student->active) {
            $this->fail('student_id', 'El alumno está inactivo.');
        }
        if (! $year->is_open) {
            $this->fail('classroom_id', 'El año escolar está cerrado para matrículas.');
        }
        if (Enrollment::where('student_id', $student->id)->where('academic_year_id', $year->id)->exists()) {
            $this->fail('student_id', 'El alumno ya tiene una matrícula en este año. Si fue anulada, reactívala desde su comprobante.');
        }
        $this->capacity->assertHasVacancy($classroom);
        if ($enrolledOn < $year->starts_on->toDateString()) {
            $this->fail('enrolled_on', 'La fecha efectiva no puede ser anterior al año escolar.');
        }
        if ($enrolledOn > $year->ends_on->toDateString()) {
            $this->fail('enrolled_on', 'La fecha efectiva no puede ser posterior al año escolar.');
        }
    }

    private function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
