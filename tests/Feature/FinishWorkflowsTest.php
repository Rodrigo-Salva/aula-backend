<?php

namespace Tests\Feature;

use App\Actions\v1\Billing\RegisterPaymentAction;
use App\Actions\v1\Enrollment\EnrollStudentAction;
use App\DTOs\v1\Billing\RegisterPaymentDto;
use App\DTOs\v1\Enrollment\EnrollStudentDto;
use App\Models\AcademicYear;
use App\Models\CashClosing;
use App\Models\Charge;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\DocumentRequirement;
use App\Models\Enrollment;
use App\Models\EnrollmentTransfer;
use App\Models\Grade;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\User;
use App\Services\DocumentCompliance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FinishWorkflowsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private AcademicYear $year;

    private Classroom $room;

    private Student $student;

    private Enrollment $enrollment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-04 10:00:00');
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->year = AcademicYear::create(['name' => '2026', 'starts_on' => '2026-03-01', 'ends_on' => '2026-12-20', 'is_open' => true]);
        $this->room = Classroom::create(['academic_year_id' => $this->year->id, 'level' => 'Primaria', 'grade' => 1, 'section' => 'A', 'capacity' => 5]);
        $this->student = $this->student('81000001');
        $this->enrollment = app(EnrollStudentAction::class)->execute(EnrollStudentDto::fromArray(['student_id' => $this->student->id, 'classroom_id' => $this->room->id, 'enrolled_on' => '2026-03-15'], $this->admin->id));
        $this->asUser($this->admin);
    }

    public function test_year_has_terms_and_family_only_sees_published_grades(): void
    {
        $this->assertCount(4, $this->year->terms);
        $course = Course::create(['name' => 'Comunicación']);
        $this->room->courses()->attach($course);
        Grade::create(['enrollment_id' => $this->enrollment->id, 'course_id' => $course->id, 'term' => 1, 'mark' => 'A', 'user_id' => $this->admin->id]);
        Grade::create(['enrollment_id' => $this->enrollment->id, 'course_id' => $course->id, 'term' => 2, 'mark' => 'B', 'user_id' => $this->admin->id]);
        $term = $this->year->terms()->where('number', 1)->firstOrFail();
        $this->putJson("/api/v1/terms/{$term->id}/status", ['status' => 'published'])->assertJsonValidationErrors('status');
        $this->putJson("/api/v1/terms/{$term->id}/status", ['status' => 'closed'])->assertSuccessful();
        $this->putJson("/api/v1/terms/{$term->id}/status", ['status' => 'published'])->assertSuccessful();
        $family = User::factory()->create(['role' => 'apoderado']);
        $family->students()->attach($this->student);
        $this->asUser($family)->getJson("/api/v1/enrollments/{$this->enrollment->id}/report-card")->assertOk();
        $card = $this->getJson("/api/v1/enrollments/{$this->enrollment->id}/report-card");
        $this->assertSame([1], collect($card->json('data.visible_terms'))->pluck('number')->all());
        $this->assertSame(['A'], collect($card->json('data.enrollment.grades'))->pluck('mark')->all());
    }

    public function test_attendance_respects_effective_enrollment_and_transfer_history(): void
    {
        $target = Classroom::create(['academic_year_id' => $this->year->id, 'level' => 'Primaria', 'grade' => 1, 'section' => 'B', 'capacity' => 5]);
        EnrollmentTransfer::create(['enrollment_id' => $this->enrollment->id, 'from_classroom_id' => $this->room->id, 'to_classroom_id' => $target->id, 'user_id' => $this->admin->id, 'reason' => 'Cambio', 'occurred_on' => '2026-08-01']);
        $this->enrollment->update(['classroom_id' => $target->id]);
        $this->assertNotContains($this->student->document, $this->listed("/api/v1/attendance?classroom_id={$this->room->id}&on_date=2026-03-01"));
        $this->assertContains($this->student->document, $this->listed("/api/v1/attendance?classroom_id={$this->room->id}&on_date=2026-07-31"));
        $this->assertContains($this->student->document, $this->listed("/api/v1/attendance?classroom_id={$target->id}&on_date=2026-08-01"));
        $data = ['classroom_id' => $this->room->id, 'on_date' => '2026-07-31', 'rows' => [$this->enrollment->id => ['status' => 'present']]];
        $this->postJson('/api/v1/attendance', $data)->assertSuccessful();
        $data['rows'][$this->enrollment->id] = ['status' => 'late', 'correction_reason' => 'Rectificación del docente'];
        $this->postJson('/api/v1/attendance', $data)->assertSuccessful();
        $this->assertDatabaseHas('attendances', ['enrollment_id' => $this->enrollment->id, 'classroom_id' => $this->room->id, 'status' => 'late', 'correction_reason' => 'Rectificación del docente']);
    }

    public function test_document_requirements_create_provisional_enrollment_and_block_policy_rolls_back(): void
    {
        DocumentRequirement::create(['academic_year_id' => $this->year->id, 'level' => 'Primaria', 'kind' => 'dni']);
        SchoolSetting::create(['id' => 1, 'name' => 'Colegio', 'accent' => '#25765b', 'document_policy' => 'provisional', 'provisional_days' => 15]);
        $student = $this->student('81000002');
        $enrollment = app(EnrollStudentAction::class)->execute(EnrollStudentDto::fromArray(['student_id' => $student->id, 'classroom_id' => $this->room->id], $this->admin->id));
        $this->assertSame('provisional', $enrollment->admission_status);
        StudentDocument::create(['student_id' => $student->id, 'user_id' => $this->admin->id, 'kind' => 'dni', 'original_name' => 'dni.pdf', 'path' => 'documents/dni.pdf', 'mime' => 'application/pdf', 'size' => 100, 'status' => 'approved']);
        app(DocumentCompliance::class)->syncStudent($student);
        $this->assertSame('complete', $enrollment->fresh()->admission_status);
        SchoolSetting::find(1)->update(['document_policy' => 'block']);
        $blocked = $this->student('81000003');
        try {
            app(EnrollStudentAction::class)->execute(EnrollStudentDto::fromArray(['student_id' => $blocked->id, 'classroom_id' => $this->room->id], $this->admin->id));
        } catch (ValidationException) {
        }
        $this->assertFalse(Enrollment::where('student_id', $blocked->id)->exists());
    }

    public function test_cash_closing_blocks_new_and_voided_payments_until_reopened(): void
    {
        $charge = Charge::create(['enrollment_id' => $this->enrollment->id, 'concept' => 'Pensión', 'due_on' => '2026-11-10', 'amount_cents' => 10000]);
        $data = ['amount' => '30.00', 'paid_on' => '2026-11-04', 'method' => 'Efectivo', 'request_id' => (string) Str::uuid()];
        $payment = app(RegisterPaymentAction::class)->execute($charge, RegisterPaymentDto::fromArray($data, $this->admin->id));
        $this->postJson('/api/v1/cash-closing', ['closed_on' => '2026-11-04'])->assertSuccessful();
        $this->postJson("/api/v1/charges/{$charge->id}/payments", array_merge($data, ['request_id' => (string) Str::uuid()]))->assertJsonValidationErrors('paid_on');
        $this->patchJson("/api/v1/payments/{$payment->id}/void", ['reason' => 'Error'])->assertJsonValidationErrors('paid_on');
        $closing = CashClosing::firstOrFail();
        $this->patchJson("/api/v1/cash-closing/{$closing->id}/reopen", ['reason' => 'Corrección autorizada'])->assertSuccessful();
        $this->patchJson("/api/v1/payments/{$payment->id}/void", ['reason' => 'Error'])->assertSuccessful();
    }

    public function test_promotion_creates_next_year_enrollments_atomically(): void
    {
        $second = $this->student('81000002');
        app(EnrollStudentAction::class)->execute(EnrollStudentDto::fromArray(['student_id' => $second->id, 'classroom_id' => $this->room->id], $this->admin->id));
        $nextYear = AcademicYear::create(['name' => '2027', 'starts_on' => '2027-03-01', 'ends_on' => '2027-12-20', 'is_open' => true]);
        $target = Classroom::create(['academic_year_id' => $nextYear->id, 'level' => 'Primaria', 'grade' => 2, 'section' => 'A', 'capacity' => 2]);
        $this->postJson('/api/v1/promotions', ['source_id' => $this->room->id, 'target_id' => $target->id, 'enrolled_on' => '2027-03-01'])->assertSuccessful();
        $this->assertSame(2, Enrollment::where('academic_year_id', $nextYear->id)->count());
    }

    public function test_csv_import_is_transactional_and_rejects_duplicates(): void
    {
        $csv = "documento;nombres;apellidos;fecha_nacimiento;apoderado;telefono;email;direccion\n82000001;Luis;Rojas;2015-04-01;Marta Rojas;999111222;;Lima\n82000002;Eva;Díaz;2015-05-02;Juan Díaz;999333444;familia@example.com;Lima\n";
        $this->postJson('/api/v1/students-import', ['file' => UploadedFile::fake()->createWithContent('alumnos.csv', $csv)])->assertSuccessful();
        $this->assertDatabaseHas('students', ['document' => '82000002']);
        $bad = "documento;nombres;apellidos;fecha_nacimiento;apoderado;telefono;email;direccion\n83000001;Uno;Prueba;2015-01-01;Tutor;999999999;;Lima\n82000002;Dos;Prueba;2015-01-01;Tutor;999999999;;Lima\n";
        $this->postJson('/api/v1/students-import', ['file' => UploadedFile::fake()->createWithContent('mal.csv', $bad)])->assertJsonValidationErrors('file');
        $this->assertDatabaseMissing('students', ['document' => '83000001']);
    }

    public function test_csv_import_accepts_excel_windows_1252_encoding(): void
    {
        $utf8 = 'documento;nombres;apellidos;fecha_nacimiento;apoderado;telefono;email;direccion
84000001;Íñigo;Muñoz Peña;2015-04-01;José Peña;999111222;;Lima
';
        $ansi = mb_convert_encoding($utf8, 'Windows-1252', 'UTF-8');
        $this->postJson('/api/v1/students-import', ['file' => UploadedFile::fake()->createWithContent('excel.csv', $ansi)])->assertSuccessful();
        $this->assertDatabaseHas('students', ['document' => '84000001', 'first_name' => 'Íñigo', 'last_name' => 'Muñoz Peña']);
    }

    /** Documentos de los alumnos que figuran en la lista de asistencia de una URL. */
    private function listed(string $url): array
    {
        return $this->getJson($url)->assertOk()->json('data.enrollments.*.student.document') ?? [];
    }

    private function student(string $document): Student
    {
        return Student::create(['document' => $document, 'first_name' => 'Ana', 'last_name' => 'Prueba', 'birth_date' => '2015-01-01', 'guardian_name' => 'Tutor', 'guardian_phone' => '999123456', 'active' => true]);
    }
}
