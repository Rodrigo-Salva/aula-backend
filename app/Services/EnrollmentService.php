<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\EnrollmentTransfer;
use App\Models\SchoolSetting;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EnrollmentService
{
    public function enroll(array $data, int $userId): Enrollment
    {
        return DB::transaction(function () use ($data, $userId) {
            // The student lock serializes simultaneous enrollments in different sections.
            $student = Student::lockForUpdate()->findOrFail($data['student_id']);
            $classroom = Classroom::lockForUpdate()->findOrFail($data['classroom_id']);
            $year = AcademicYear::lockForUpdate()->findOrFail($classroom->academic_year_id);
            if (! $student->active) {
                $this->fail('student_id', 'El alumno está inactivo.');
            }
            if (! $year->is_open) {
                $this->fail('classroom_id', 'El año escolar está cerrado para matrículas.');
            }
            $existing = Enrollment::where('student_id', $student->id)->where('academic_year_id', $year->id)->first();
            if ($existing) {
                $this->fail('student_id', 'El alumno ya tiene una matrícula en este año. Si fue anulada, reactívala desde su comprobante.');
            }
            $this->checkCapacity($classroom);
            $enrolledOn = $data['enrolled_on'] ?? now()->toDateString();
            if ($enrolledOn < $year->starts_on->toDateString()) {
                $this->fail('enrolled_on', 'La fecha efectiva no puede ser anterior al año escolar.');
            }
            if ($enrolledOn > $year->ends_on->toDateString()) {
                $this->fail('enrolled_on', 'La fecha efectiva no puede ser posterior al año escolar.');
            }
            $enrollment = Enrollment::create([
                'student_id' => $student->id, 'academic_year_id' => $year->id,
                'classroom_id' => $classroom->id, 'user_id' => $userId,
                'enrolled_on' => $enrolledOn, 'status' => 'active', 'notes' => $data['notes'] ?? null,
            ]);
            app(DocumentCompliance::class)->apply($enrollment);
            if ($enrollment->fresh()->admission_status === 'provisional' && (SchoolSetting::find(1)?->document_policy ?? 'provisional') === 'block') {
                $this->fail('student_id', 'El expediente no tiene todos los documentos obligatorios aprobados.');
            }

            return $enrollment->fresh();
        }, 3);
    }

    public function changeStatus(Enrollment $enrollment, string $status, ?string $reason = null): void
    {
        DB::transaction(function () use ($enrollment, $status, $reason) {
            $student = Student::lockForUpdate()->findOrFail($enrollment->student_id);
            $current = Enrollment::findOrFail($enrollment->id);
            $classroom = Classroom::lockForUpdate()->findOrFail($current->classroom_id);
            $year = AcademicYear::lockForUpdate()->findOrFail($enrollment->academic_year_id);
            $record = Enrollment::lockForUpdate()->findOrFail($enrollment->id);
            if ($record->status === $status) {
                return;
            }
            if ($status === 'active') {
                if (! $student->active || ! $year->is_open) {
                    $this->fail('status', 'Para reactivar, el alumno debe estar activo y el año abierto.');
                }
                $this->checkCapacity($classroom);
            }
            $record->update(['status' => $status, 'cancelled_at' => $status === 'cancelled' ? now() : null, 'cancellation_reason' => $status === 'cancelled' ? $reason : null]);
        }, 3);
    }

    public function transfer(Enrollment $enrollment, int $targetId, string $reason, int $userId): void
    {
        DB::transaction(function () use ($enrollment, $targetId, $reason, $userId) {
            Student::lockForUpdate()->findOrFail($enrollment->student_id);
            $record = Enrollment::lockForUpdate()->findOrFail($enrollment->id);
            $rooms = Classroom::whereIn('id', [$record->classroom_id, $targetId])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $source = $rooms->get($record->classroom_id);
            $target = $rooms->get($targetId);
            $year = AcademicYear::lockForUpdate()->findOrFail($record->academic_year_id);
            if (! $target || $source->id === $target->id) {
                $this->fail('classroom_id', 'Selecciona otra sección.');
            }
            if ($record->status !== 'active' || ! $year->is_open) {
                $this->fail('classroom_id', 'Se requiere matrícula activa y año abierto.');
            }
            if (today()->lt($year->starts_on) || today()->gt($year->ends_on)) {
                $this->fail('classroom_id', 'El traslado debe realizarse dentro de las fechas del año escolar.');
            }
            if ($source->academic_year_id !== $target->academic_year_id || $source->level !== $target->level || $source->grade !== $target->grade) {
                $this->fail('classroom_id', 'El traslado debe ser dentro del mismo año, nivel y grado.');
            }
            $this->checkCapacity($target);
            EnrollmentTransfer::create(['enrollment_id' => $record->id, 'from_classroom_id' => $source->id, 'to_classroom_id' => $target->id, 'user_id' => $userId, 'reason' => $reason, 'occurred_on' => now()->toDateString()]);
            $record->update(['classroom_id' => $target->id]);
        }, 3);
    }

    private function checkCapacity(Classroom $classroom): void
    {
        if ($classroom->enrollments()->where('status', 'active')->count() >= $classroom->capacity) {
            $this->fail('classroom_id', 'La sección ya no tiene vacantes disponibles.');
        }
    }

    private function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
