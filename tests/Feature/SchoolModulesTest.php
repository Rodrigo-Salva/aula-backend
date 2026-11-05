<?php

namespace Tests\Feature;

use App\Actions\v1\Billing\RegisterPaymentAction;
use App\Actions\v1\Enrollment\EnrollStudentAction;
use App\DTOs\v1\Billing\RegisterPaymentDto;
use App\DTOs\v1\Enrollment\EnrollStudentDto;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Charge;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Lesson;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class SchoolModulesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private AcademicYear $year;

    private Classroom $room;

    private Student $student;

    private Enrollment $enrollment;

    private Course $course;

    private Teacher $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-04 10:00:00', 'America/Lima'));
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->year = AcademicYear::create(['name' => '2026', 'starts_on' => '2026-03-01', 'ends_on' => '2026-12-20', 'is_open' => true]);
        $this->room = Classroom::create(['academic_year_id' => $this->year->id, 'level' => 'Primaria', 'grade' => 1, 'section' => 'A', 'capacity' => 3]);
        $this->course = Course::create(['name' => 'Matemática']);
        $this->room->courses()->attach($this->course);
        $this->student = $this->newStudent();
        $this->enrollment = app(EnrollStudentAction::class)->execute(EnrollStudentDto::fromArray(['student_id' => $this->student->id, 'classroom_id' => $this->room->id], $this->admin->id));
        $this->teacher = Teacher::create(['document' => '12345678', 'name' => 'Docente de prueba', 'active' => true]);
        $this->asUser($this->admin);
    }

    private function newStudent(): Student
    {
        return Student::create(['document' => fake()->unique()->numerify('########'), 'first_name' => 'Ana', 'last_name' => 'Prueba', 'birth_date' => '2016-01-01', 'guardian_name' => 'Apoderado', 'guardian_phone' => '999123456', 'active' => true]);
    }

    private function target(array $overrides = []): Classroom
    {
        return Classroom::create(array_merge(['academic_year_id' => $this->year->id, 'level' => 'Primaria', 'grade' => 1, 'section' => 'B', 'capacity' => 1], $overrides));
    }

    private function charge(): Charge
    {
        return Charge::create(['enrollment_id' => $this->enrollment->id, 'concept' => 'Pensión', 'due_on' => '2026-11-10', 'amount_cents' => 10000]);
    }

    private function paymentData(string $amount = '30.10'): array
    {
        return ['amount' => $amount, 'paid_on' => '2026-11-04', 'method' => 'Efectivo', 'request_id' => (string) Str::uuid()];
    }

    private function family(): User
    {
        $family = User::factory()->create(['role' => 'apoderado']);
        $family->students()->attach($this->student);

        return $family;
    }

    private function lessonData(array $overrides = []): array
    {
        return array_merge(['classroom_id' => $this->room->id, 'course_id' => $this->course->id, 'teacher_id' => $this->teacher->id, 'weekday' => 1, 'starts_at' => '08:00', 'ends_at' => '09:00'], $overrides);
    }

    public function test_new_staff_pages_render_with_real_relations(): void
    {
        $charge = $this->charge();
        $payment = app(RegisterPaymentAction::class)->execute($charge, RegisterPaymentDto::fromArray($this->paymentData(), $this->admin->id));
        Grade::create(['enrollment_id' => $this->enrollment->id, 'course_id' => $this->course->id, 'term' => 1, 'mark' => 'A', 'user_id' => $this->admin->id]);
        Lesson::create($this->lessonData());
        $this->family(); // exercises the user assignment form as well.
        foreach (['/billing', '/billing/'.$this->enrollment->id, '/payments/'.$payment->id.'/receipt', '/students/'.$this->student->id.'/documents', '/enrollments/'.$this->enrollment->id.'/transfer-options', '/teachers', '/lessons', '/attendance', '/attendance?classroom_id='.$this->room->id.'&on_date=2026-11-04', '/grades', '/grades?classroom_id='.$this->room->id.'&course_id='.$this->course->id, '/enrollments/'.$this->enrollment->id.'/report-card', '/audit', '/settings', '/users'] as $url) {
            $this->getJson('/api/v1'.$url)->assertOk();
        }
    }

    public function test_monthly_charges_handle_month_end_and_duplicate_batch_rolls_back(): void
    {
        $data = ['enrollment_id' => $this->enrollment->id, 'concept' => 'Pensión', 'amount' => '123.45', 'due_on' => '2026-01-31', 'installments' => 3];
        $this->postJson('/api/v1/charges', $data)->assertSuccessful();
        $this->assertSame(12345, Charge::whereDate('due_on', '2026-02-28')->firstOrFail()->amount_cents);
        $this->assertTrue(Charge::whereDate('due_on', '2026-03-31')->exists());
        $this->postJson('/api/v1/charges', $data)->assertJsonValidationErrors('concept');
        $this->assertDatabaseCount('charges', 3);
    }

    public function test_partial_payments_are_exact_idempotent_and_cannot_overpay(): void
    {
        $charge = $this->charge();
        $data = $this->paymentData();
        $this->postJson('/api/v1/charges/'.$charge->id.'/payments', $data)->assertSuccessful();
        $this->postJson('/api/v1/charges/'.$charge->id.'/payments', $data)->assertSuccessful();
        $this->assertDatabaseCount('payments', 1);
        $this->assertSame(6990, $charge->fresh()->balance_cents);
        $this->postJson('/api/v1/charges/'.$charge->id.'/payments', $this->paymentData('69.91'))->assertJsonValidationErrors('amount');
        $this->postJson('/api/v1/charges/'.$charge->id.'/payments', $this->paymentData('69.90'))->assertSuccessful();
        $this->assertSame(0, $charge->fresh()->balance_cents);
        $this->assertDatabaseCount('payments', 2);
    }

    public function test_invalid_amounts_and_future_payments_are_rejected(): void
    {
        $charge = $this->charge();
        foreach (['-1', '0', '1.234', '1e3', 'NaN'] as $amount) {
            $this->postJson('/api/v1/charges/'.$charge->id.'/payments', $this->paymentData($amount))->assertJsonValidationErrors('amount');
        }
        $this->postJson('/api/v1/charges/'.$charge->id.'/payments', array_merge($this->paymentData(), ['paid_on' => '2026-11-05']))->assertJsonValidationErrors('paid_on');
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_payment_void_restores_balance_and_paid_charge_cannot_be_cancelled(): void
    {
        $charge = $this->charge();
        $payment = app(RegisterPaymentAction::class)->execute($charge, RegisterPaymentDto::fromArray($this->paymentData(), $this->admin->id));
        $this->patchJson('/api/v1/charges/'.$charge->id.'/cancel', ['reason' => 'Corrección'])->assertJsonValidationErrors('reason');
        $this->patchJson('/api/v1/payments/'.$payment->id.'/void', ['reason' => 'Pago duplicado'])->assertSuccessful();
        $this->assertSame(10000, $charge->fresh()->balance_cents);
        $this->patchJson('/api/v1/charges/'.$charge->id.'/cancel', ['reason' => 'Concepto incorrecto'])->assertSuccessful();
        $this->assertSame(0, $charge->fresh()->balance_cents);
        $this->postJson('/api/v1/charges/'.$charge->id.'/payments', $this->paymentData())->assertJsonValidationErrors('amount');
    }

    public function test_transfer_preserves_enrollment_and_records_both_sections(): void
    {
        $target = $this->target();
        $charge = $this->charge();
        Attendance::create(['enrollment_id' => $this->enrollment->id, 'classroom_id' => $this->room->id, 'user_id' => $this->admin->id, 'on_date' => '2026-11-03', 'status' => 'present']);
        $this->postJson('/api/v1/enrollments/'.$this->enrollment->id.'/transfer', ['classroom_id' => $target->id, 'reason' => 'Solicitud familiar'])->assertSuccessful();
        $this->assertSame($target->id, $this->enrollment->fresh()->classroom_id);
        $this->assertDatabaseHas('enrollment_transfers', ['from_classroom_id' => $this->room->id, 'to_classroom_id' => $target->id, 'user_id' => $this->admin->id]);
        $this->assertDatabaseHas('charges', ['id' => $charge->id, 'enrollment_id' => $this->enrollment->id]);
        $this->assertDatabaseHas('attendances', ['classroom_id' => $this->room->id, 'enrollment_id' => $this->enrollment->id]);
        $this->assertDatabaseCount('enrollments', 1);
    }

    public function test_transfer_rejects_full_other_grade_and_closed_year(): void
    {
        $target = $this->target();
        app(EnrollStudentAction::class)->execute(EnrollStudentDto::fromArray(['student_id' => $this->newStudent()->id, 'classroom_id' => $target->id], $this->admin->id));
        $this->postJson('/api/v1/enrollments/'.$this->enrollment->id.'/transfer', ['classroom_id' => $target->id, 'reason' => 'Cambio'])->assertJsonValidationErrors('classroom_id');
        $other = $this->target(['section' => 'C', 'grade' => 2]);
        $this->postJson('/api/v1/enrollments/'.$this->enrollment->id.'/transfer', ['classroom_id' => $other->id, 'reason' => 'Cambio'])->assertJsonValidationErrors('classroom_id');
        $target->update(['capacity' => 2]);
        $this->year->update(['is_open' => false]);
        $this->postJson('/api/v1/enrollments/'.$this->enrollment->id.'/transfer', ['classroom_id' => $target->id, 'reason' => 'Cambio'])->assertJsonValidationErrors('classroom_id');
        $this->assertDatabaseCount('enrollment_transfers', 0);
    }

    public function test_document_upload_review_and_private_download(): void
    {
        Storage::fake('local');
        $this->postJson('/api/v1/students/'.$this->student->id.'/documents', ['kind' => 'dni', 'file' => UploadedFile::fake()->image('documento.jpg')])->assertSuccessful();
        $document = StudentDocument::firstOrFail();
        Storage::disk('local')->assertExists($document->path);
        $this->getJson('/api/v1/documents/'.$document->id.'/download')->assertOk()->assertDownload('documento.jpg');
        $this->patchJson('/api/v1/documents/'.$document->id, ['status' => 'rejected'])->assertJsonValidationErrors('review_note');
        $this->patchJson('/api/v1/documents/'.$document->id, ['status' => 'approved', 'review_note' => 'Legible'])->assertSuccessful();
        $this->assertDatabaseHas('student_documents', ['id' => $document->id, 'status' => 'approved', 'reviewed_by' => $this->admin->id]);
        $this->getJson('/api/v1/students/'.$this->student->id.'/documents')->assertOk()->assertJsonPath('data.0.review_note', 'Legible');
    }

    public function test_documents_reject_executable_and_oversized_uploads(): void
    {
        Storage::fake('local');
        $this->postJson('/api/v1/students/'.$this->student->id.'/documents', ['kind' => 'dni', 'file' => UploadedFile::fake()->create('archivo.php', 10, 'text/x-php')])->assertJsonValidationErrors('file');
        $this->postJson('/api/v1/students/'.$this->student->id.'/documents', ['kind' => 'dni', 'file' => UploadedFile::fake()->image('grande.jpg')->size(5121)])->assertJsonValidationErrors('file');
        $this->assertDatabaseCount('student_documents', 0);
    }

    public function test_family_can_only_access_linked_students_and_receipts(): void
    {
        Storage::fake('local');
        $document = StudentDocument::create(['student_id' => $this->student->id, 'user_id' => $this->admin->id, 'kind' => 'dni', 'original_name' => 'dni.pdf', 'path' => 'private/test.pdf', 'mime' => 'application/pdf']);
        Storage::disk('local')->put($document->path, '%PDF-1.4 test');
        $charge = $this->charge();
        $payment = app(RegisterPaymentAction::class)->execute($charge, RegisterPaymentDto::fromArray($this->paymentData(), $this->admin->id));
        $family = $this->family();
        $this->asUser($family);
        foreach (['/portal/students', '/portal/students/'.$this->student->id, '/payments/'.$payment->id.'/receipt', '/enrollments/'.$this->enrollment->id.'/report-card', '/students/'.$this->student->id.'/documents', '/documents/'.$document->id.'/download'] as $url) {
            $this->getJson('/api/v1'.$url)->assertOk();
        }
        foreach (['/students', '/billing', '/enrollments', '/audit', '/settings', '/grades', '/attendance', '/teachers', '/users', '/lessons'] as $url) {
            $this->getJson('/api/v1'.$url)->assertForbidden();
        }
        $this->postJson('/api/v1/charges/'.$charge->id.'/payments', $this->paymentData())->assertForbidden();
        $this->patchJson('/api/v1/documents/'.$document->id, ['status' => 'approved'])->assertForbidden();
        $family->students()->detach();
        foreach (['/portal/students/'.$this->student->id, '/payments/'.$payment->id.'/receipt', '/enrollments/'.$this->enrollment->id.'/report-card', '/students/'.$this->student->id.'/documents', '/documents/'.$document->id.'/download'] as $url) {
            $this->getJson('/api/v1'.$url)->assertForbidden();
        }
    }

    public function test_family_cannot_attach_documents_to_another_student(): void
    {
        Storage::fake('local');
        $other = $this->newStudent();
        $this->asUser($this->family())->postJson('/api/v1/students/'.$other->id.'/documents', ['kind' => 'dni', 'file' => UploadedFile::fake()->image('dni.jpg')])->assertForbidden();
        $this->assertDatabaseCount('student_documents', 0);
    }

    public function test_admin_can_create_link_and_revoke_family_access_with_audit(): void
    {
        $this->postJson('/api/v1/users', ['name' => 'Familia', 'email' => 'familia@test.local', 'role' => 'apoderado', 'password' => 'Familia12345', 'password_confirmation' => 'Familia12345', 'student_ids' => [$this->student->id]])->assertSuccessful();
        $family = User::where('email', 'familia@test.local')->firstOrFail();
        $this->assertTrue($family->students()->whereKey($this->student->id)->exists());
        $this->putJson('/api/v1/users/'.$family->id.'/students', [])->assertSuccessful();
        $this->assertSame(0, $family->students()->count());
        $this->assertDatabaseHas('audit_logs', ['subject_type' => 'User', 'subject_id' => $family->id, 'action' => 'students_linked', 'user_id' => $this->admin->id]);
    }

    public function test_schedule_rejects_teacher_and_classroom_conflicts_and_allows_adjacent_slots(): void
    {
        $this->postJson('/api/v1/lessons', $this->lessonData())->assertSuccessful();
        $this->postJson('/api/v1/lessons', $this->lessonData(['starts_at' => '08:30', 'ends_at' => '09:30']))->assertJsonValidationErrors('starts_at');
        $target = $this->target();
        $target->courses()->attach($this->course);
        $this->postJson('/api/v1/lessons', $this->lessonData(['classroom_id' => $target->id]))->assertJsonValidationErrors('starts_at');
        $this->postJson('/api/v1/lessons', $this->lessonData(['starts_at' => '09:00', 'ends_at' => '09:45']))->assertSuccessful();
        $this->assertDatabaseCount('lessons', 2);
    }

    public function test_schedule_rejects_unassigned_course_and_inactive_teacher(): void
    {
        $other = Course::create(['name' => 'Curso sin asignar']);
        $this->postJson('/api/v1/lessons', $this->lessonData(['course_id' => $other->id]))->assertJsonValidationErrors('course_id');
        $this->teacher->update(['active' => false]);
        $this->postJson('/api/v1/lessons', $this->lessonData())->assertJsonValidationErrors('teacher_id');
        $this->assertDatabaseCount('lessons', 0);
    }

    public function test_attendance_saves_corrects_and_validates_membership_dates_and_justification(): void
    {
        $data = ['classroom_id' => $this->room->id, 'on_date' => '2026-11-04', 'rows' => [$this->enrollment->id => ['status' => 'present']]];
        $this->postJson('/api/v1/attendance', $data)->assertSuccessful();
        $data['rows'][$this->enrollment->id] = ['status' => 'excused', 'note' => 'Cita médica', 'correction_reason' => 'Se recibió la justificación del apoderado'];
        $this->postJson('/api/v1/attendance', $data)->assertSuccessful();
        $this->assertDatabaseCount('attendances', 1);
        $this->assertDatabaseHas('attendances', ['status' => 'excused', 'note' => 'Cita médica']);
        $this->postJson('/api/v1/attendance', array_merge($data, ['on_date' => '2026-11-05']))->assertJsonValidationErrors('on_date');
        $this->postJson('/api/v1/attendance', array_merge($data, ['on_date' => '2026-01-01']))->assertJsonValidationErrors('on_date');
        $this->postJson('/api/v1/attendance', array_merge($data, ['rows' => [9999 => ['status' => 'present']]]))->assertJsonValidationErrors('rows');
        $this->postJson('/api/v1/attendance', array_merge($data, ['rows' => [$this->enrollment->id => ['status' => 'excused']]]))->assertJsonValidationErrors('rows');
    }

    public function test_grades_are_limited_to_assigned_course_members_and_qualitative_scale(): void
    {
        $data = ['classroom_id' => $this->room->id, 'course_id' => $this->course->id, 'term' => 1, 'rows' => [$this->enrollment->id => ['mark' => 'A', 'comment' => 'Buen progreso']]];
        $this->postJson('/api/v1/grades', $data)->assertSuccessful();
        $data['rows'][$this->enrollment->id]['mark'] = 'AD';
        $this->postJson('/api/v1/grades', $data)->assertSuccessful();
        $this->assertDatabaseCount('grades', 1);
        $this->getJson('/api/v1/enrollments/'.$this->enrollment->id.'/report-card')->assertOk()->assertJsonPath('data.enrollment.grades.0.mark', 'AD')->assertJsonPath('data.enrollment.grades.0.comment', 'Buen progreso');
        $data['rows'][$this->enrollment->id]['mark'] = '25';
        $this->postJson('/api/v1/grades', $data)->assertJsonValidationErrors('rows.'.$this->enrollment->id.'.mark');
        $data['rows'] = [9999 => ['mark' => 'A']];
        $this->postJson('/api/v1/grades', $data)->assertJsonValidationErrors('rows');
        $other = Course::create(['name' => 'No asignado']);
        $data['course_id'] = $other->id;
        $this->postJson('/api/v1/grades', $data)->assertJsonValidationErrors('course_id');
    }

    public function test_audit_tracks_actor_before_after_and_redacts_passwords(): void
    {
        $this->student->update(['first_name' => 'Lucía']);
        $log = AuditLog::where('subject_type', 'Student')->where('subject_id', $this->student->id)->where('action', 'updated')->latest('id')->firstOrFail();
        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertSame('Ana', $log->before['first_name']);
        $this->assertSame('Lucía', $log->after['first_name']);
        $this->admin->update(['password' => 'ClaveNueva12345']);
        $passwordLog = AuditLog::where('subject_type', 'User')->where('action', 'updated')->latest('id')->firstOrFail();
        $this->assertSame('[oculto]', $passwordLog->after['password']);
        $this->assertSame('[oculto]', $passwordLog->before['password']);
    }

    public function test_secretary_cannot_access_audit_settings_teacher_edits_or_schedule_writes(): void
    {
        $this->asUser(User::factory()->create(['role' => 'secretaria']));
        foreach (['/audit', '/settings', '/teachers'] as $url) {
            $this->getJson('/api/v1'.$url)->assertForbidden();
        }
        $this->postJson('/api/v1/lessons', $this->lessonData())->assertForbidden();
        $this->getJson('/api/v1/lessons')->assertOk();
        $this->getJson('/api/v1/billing')->assertOk();
    }

    public function test_branding_validates_color_and_serves_only_uploaded_logo(): void
    {
        Storage::fake('local');
        $this->postJson('/api/v1/settings', ['name' => 'Colegio Horizonte', 'accent' => '#336699', 'logo' => UploadedFile::fake()->image('logo.png')])->assertSuccessful();
        $this->assertDatabaseHas('school_settings', ['id' => 1, 'name' => 'Colegio Horizonte']);
        $this->getJson('/api/v1/school/logo')->assertOk();
        $this->getJson('/api/v1/school')->assertOk()->assertJsonPath('data.name', 'Colegio Horizonte');
        $this->postJson('/api/v1/settings', ['name' => 'Colegio', 'accent' => 'red;display:none'])->assertJsonValidationErrors('accent');
    }
}
