<?php

namespace App\Services;

use App\Actions\v1\Enrollment\EnrollStudentAction;
use App\DTOs\v1\Enrollment\EnrollStudentDto;
use App\Models\AdmissionApplication;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdmissionEnrollment
{
    public function execute(AdmissionApplication $application, Classroom $classroom, User $actor, ?string $enrolledOn = null): Enrollment
    {
        return DB::transaction(function () use ($application, $classroom, $actor, $enrolledOn) {
            $application = AdmissionApplication::lockForUpdate()->with(['applicant', 'documents'])->findOrFail($application->id);
            $classroom = Classroom::lockForUpdate()->findOrFail($classroom->id);
            if ($application->status !== 'accepted') {
                throw ValidationException::withMessages(['status' => 'La postulación debe estar aceptada antes de matricular.']);
            }
            if ($classroom->academic_year_id !== $application->academic_year_id || $classroom->level !== $application->level || (int) $classroom->grade !== (int) $application->grade) {
                throw ValidationException::withMessages(['classroom_id' => 'La sección no corresponde al año, nivel y grado solicitados.']);
            }
            $applicant = $application->applicant;
            $student = Student::firstOrCreate(['document' => $applicant->document], [
                'first_name' => $applicant->first_name, 'last_name' => $applicant->last_name,
                'birth_date' => $applicant->birth_date, 'guardian_name' => $applicant->guardian_name,
                'guardian_phone' => $applicant->guardian_phone, 'guardian_email' => $applicant->guardian_email,
                'address' => $applicant->address, 'active' => true,
            ]);
            foreach ($application->documents as $document) {
                StudentDocument::firstOrCreate(['student_id' => $student->id, 'path' => $document->path], [
                    'user_id' => $document->user_id, 'kind' => $document->kind, 'original_name' => $document->original_name,
                    'mime' => $document->mime, 'status' => $document->status, 'review_note' => $document->review_note,
                    'reviewed_by' => $document->reviewed_by, 'reviewed_at' => $document->reviewed_at,
                ]);
            }
            $action = new EnrollStudentAction(new Enrollment);
            $action->execute(EnrollStudentDto::fromArray([
                'student_id' => $student->id, 'classroom_id' => $classroom->id,
                'enrolled_on' => $enrolledOn ?? now()->toDateString(), 'notes' => 'Matrícula generada desde admisión.',
            ], $actor->id));
            $enrollment = $action->getElement();
            $application->update(['status' => 'enrolled', 'enrollment_id' => $enrollment->id, 'reviewed_by' => $actor->id, 'reviewed_at' => now()]);

            return $enrollment;
        }, 3);
    }
}
