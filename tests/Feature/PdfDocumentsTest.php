<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Charge;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PdfDocumentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_download_all_operational_pdfs(): void
    {
        [$admin, $enrollment, $payment] = $this->data();
        $this->asUser($admin);
        foreach ([
            "/api/v1/payments/{$payment->id}/receipt.pdf",
            "/api/v1/enrollments/{$enrollment->id}/statement.pdf",
            "/api/v1/enrollments/{$enrollment->id}/certificate.pdf",
            "/api/v1/enrollments/{$enrollment->id}/report-card.pdf",
        ] as $url) {
            $response = $this->get($url)->assertOk()->assertHeader('content-type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-1.4', $response->getContent());
            $this->assertStringEndsWith('%%EOF', $response->getContent());
        }
    }

    public function test_family_can_download_only_linked_student_documents(): void
    {
        [, $enrollment, $payment, $student] = $this->data();
        $family = User::factory()->create(['role' => 'apoderado']);
        $family->students()->attach($student);
        $this->asUser($family)->get("/api/v1/payments/{$payment->id}/receipt.pdf")->assertOk();
        $this->get("/api/v1/enrollments/{$enrollment->id}/certificate.pdf")->assertOk();

        $other = Student::create(['document' => 'PDF-999999', 'first_name' => 'Otro', 'last_name' => 'Alumno', 'birth_date' => '2016-01-01', 'guardian_name' => 'Tutor', 'guardian_phone' => '999000111', 'active' => true]);
        $otherEnrollment = Enrollment::create(['student_id' => $other->id, 'academic_year_id' => $enrollment->academic_year_id, 'classroom_id' => $enrollment->classroom_id, 'user_id' => $enrollment->user_id, 'enrolled_on' => '2026-03-01', 'status' => 'active']);
        $this->get("/api/v1/enrollments/{$otherEnrollment->id}/statement.pdf")->assertForbidden();
    }

    private function data(): array
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $year = AcademicYear::create(['name' => '2026', 'starts_on' => '2026-03-01', 'ends_on' => '2026-12-20', 'is_open' => true]);
        $room = Classroom::create(['academic_year_id' => $year->id, 'level' => 'Primaria', 'grade' => 2, 'section' => 'A', 'capacity' => 30]);
        $student = Student::create(['document' => 'PDF-123456', 'first_name' => 'Ana', 'last_name' => 'Ríos', 'birth_date' => '2016-01-01', 'guardian_name' => 'Marta', 'guardian_phone' => '999123456', 'active' => true]);
        $enrollment = Enrollment::create(['student_id' => $student->id, 'academic_year_id' => $year->id, 'classroom_id' => $room->id, 'user_id' => $admin->id, 'enrolled_on' => '2026-03-01', 'status' => 'active']);
        $charge = Charge::create(['enrollment_id' => $enrollment->id, 'concept' => 'Pensión abril', 'due_on' => '2026-04-10', 'amount_cents' => 10000, 'base_amount_cents' => 10000]);
        $payment = Payment::create(['charge_id' => $charge->id, 'user_id' => $admin->id, 'request_id' => (string) Str::uuid(), 'amount_cents' => 10000, 'paid_on' => '2026-04-05', 'method' => 'Efectivo']);
        $course = Course::create(['name' => 'Comunicación']);
        $room->courses()->attach($course);
        Grade::create(['enrollment_id' => $enrollment->id, 'course_id' => $course->id, 'user_id' => $admin->id, 'term' => 1, 'mark' => 'A']);
        $year->terms()->where('number', 1)->update(['status' => 'published']);

        return [$admin, $enrollment, $payment, $student];
    }
}
