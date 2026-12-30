<?php

namespace Tests\Feature;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Charge;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Grade;
use App\Models\Lesson;
use App\Models\Permission;
use App\Models\Role;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\Teacher;
use App\Models\User;
use App\Services\SchoolProvisioner;
use App\Support\Tenancy\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_records_of_another_school_are_not_reachable_by_id(): void
    {
        Storage::fake('local');
        $foreign = $this->inSecondSchool(function () {
            $year = $this->year();
            $student = $this->student('90000001');
            Storage::disk('local')->put('private/doc.pdf', 'contenido ajeno');
            $document = StudentDocument::forceCreate(['user_id' => User::where('email', 'dos@test.local')->value('id'), 'student_id' => $student->id, 'kind' => 'dni', 'path' => 'private/doc.pdf', 'original_name' => 'doc.pdf', 'mime' => 'application/pdf', 'status' => 'pending']);

            return ['student' => $student, 'year' => $year, 'document' => $document, 'teacher' => Teacher::create(['document' => 'D9', 'name' => 'Ajeno', 'active' => true])];
        });
        $this->asUser(User::factory()->create(['role' => 'admin']));

        $this->getJson('/api/v1/students/'.$foreign['student']->id)->assertNotFound();
        $this->putJson('/api/v1/students/'.$foreign['student']->id, [])->assertNotFound();
        $this->getJson('/api/v1/years/'.$foreign['year']->id)->assertNotFound();
        $this->getJson('/api/v1/teachers/'.$foreign['teacher']->id)->assertNotFound();
        $this->getJson('/api/v1/documents/'.$foreign['document']->id.'/download')->assertNotFound();
    }

    public function test_validation_rejects_identifiers_of_another_school(): void
    {
        [$year, $course, $student] = $this->inSecondSchool(fn () => [$this->year(), Course::create(['name' => 'Ajeno']), $this->student('90000002')]);
        $this->asUser(User::factory()->create(['role' => 'admin']));

        $this->postJson('/api/v1/classrooms', ['academic_year_id' => $year->id, 'level' => 'Primaria', 'grade' => 1, 'section' => 'A', 'capacity' => 30, 'courses' => [$course->id]])
            ->assertJsonValidationErrors(['academic_year_id', 'courses.0']);
        $this->postJson('/api/v1/enrollments', ['student_id' => $student->id])->assertJsonValidationErrors('student_id');
        $this->assertDatabaseCount('classrooms', 0);
    }

    public function test_billing_requires_billing_permissions(): void
    {
        $charge = $this->charge();
        $reader = $this->userWith(['students.view', 'enrollments.view']);
        $this->asUser($reader);

        $this->getJson('/api/v1/billing')->assertForbidden();
        $this->getJson('/api/v1/billing-report')->assertForbidden();
        $this->postJson('/api/v1/charges', [])->assertForbidden();
        $this->postJson('/api/v1/charges/'.$charge->id.'/payments', [])->assertForbidden();
        $this->patchJson('/api/v1/charges/'.$charge->id.'/cancel', ['reason' => 'x'])->assertForbidden();
    }

    public function test_a_custom_role_reaches_its_own_module_without_being_staff(): void
    {
        $this->charge();
        $this->asUser($this->userWith(['billing.view']));

        $this->getJson('/api/v1/billing')->assertOk();
        $this->getJson('/api/v1/billing-report')->assertOk()->assertJsonCount(1, 'data.debts');
        $this->getJson('/api/v1/students')->assertForbidden();
        $this->getJson('/api/v1/settings')->assertForbidden();
    }

    public function test_family_portal_hides_unpublished_grades(): void
    {
        $charge = $this->charge();
        $enrollment = $charge->enrollment;
        $course = Course::create(['name' => 'Matemática']);
        $teacher = User::factory()->create(['role' => 'admin']);
        foreach ([1 => 'PUBLICADA', 2 => 'BORRADOR'] as $term => $comment) {
            Grade::create(['enrollment_id' => $enrollment->id, 'course_id' => $course->id, 'term' => $term, 'mark' => 'A', 'comment' => $comment, 'user_id' => $teacher->id]);
        }
        AcademicTerm::where('academic_year_id', $enrollment->academic_year_id)->where('number', 1)->update(['status' => 'published']);
        $family = User::factory()->create(['role' => 'apoderado']);
        $family->students()->attach($enrollment->student_id);

        $response = $this->asUser($family)->getJson('/api/v1/portal/students/'.$enrollment->student_id)->assertOk();

        $this->assertStringContainsString('PUBLICADA', $response->getContent());
        $this->assertStringNotContainsString('BORRADOR', $response->getContent());
    }

    public function test_family_portal_does_not_expose_staff_data(): void
    {
        $enrollment = $this->charge()->enrollment;
        $admin = User::factory()->create(['role' => 'admin']);
        $teacher = Teacher::create(['document' => '45454545', 'name' => 'Profe Reservado', 'email' => 'privado@colegio.test', 'phone' => '999888777']);
        $course = Course::create(['name' => 'Arte']);
        Lesson::create(['classroom_id' => $enrollment->classroom_id, 'course_id' => $course->id, 'teacher_id' => $teacher->id, 'weekday' => 1, 'starts_at' => '08:00', 'ends_at' => '09:00']);
        Attendance::create(['enrollment_id' => $enrollment->id, 'classroom_id' => $enrollment->classroom_id, 'user_id' => $admin->id, 'on_date' => '2026-11-19', 'status' => 'late', 'correction_reason' => 'MOTIVO-INTERNO', 'corrected_by' => $admin->id, 'corrected_at' => now()]);
        StudentDocument::create(['student_id' => $enrollment->student_id, 'user_id' => $admin->id, 'kind' => 'dni', 'original_name' => 'dni.pdf', 'path' => 'x/dni.pdf', 'mime' => 'application/pdf', 'status' => 'approved', 'reviewed_by' => $admin->id, 'reviewed_at' => now()]);
        $family = User::factory()->create(['role' => 'apoderado']);
        $family->students()->attach($enrollment->student_id);

        $portal = $this->asUser($family)->getJson('/api/v1/portal/students/'.$enrollment->student_id)->assertOk()->getContent();
        $documents = $this->getJson('/api/v1/students/'.$enrollment->student_id.'/documents')->assertOk()->getContent();

        $this->assertStringContainsString('Profe Reservado', $portal);
        foreach (['45454545', 'privado@colegio.test', '999888777', 'MOTIVO-INTERNO'] as $secret) {
            $this->assertStringNotContainsString($secret, $portal);
        }
        $this->assertStringNotContainsString($admin->email, $documents);
        $this->assertStringContainsString($admin->email, $this->asUser($admin)->getJson('/api/v1/students/'.$enrollment->student_id.'/documents')->getContent());
    }

    public function test_editing_a_user_keeps_custom_roles_and_assigning_a_base_role_updates_the_profile(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = $this->userWith(['billing.view']);
        $custom = $user->roles()->firstOrFail();
        $this->asUser($admin);

        $this->putJson('/api/v1/users/'.$user->id, ['name' => 'Otro nombre', 'email' => $user->email, 'role' => $user->role, 'active' => true])->assertSuccessful();
        $this->assertSame([$custom->id], $user->roles()->pluck('roles.id')->all());

        $teacherRole = Role::where('slug', 'docente')->firstOrFail();
        $this->putJson('/api/v1/users/'.$user->id.'/roles', ['role_ids' => [$teacherRole->id]])->assertJsonValidationErrors('role_ids');
        $familyRole = Role::where('slug', 'apoderado')->firstOrFail();
        $this->putJson('/api/v1/users/'.$user->id.'/roles', ['role_ids' => [$familyRole->id, $custom->id]])->assertOk();
        $this->assertSame('apoderado', $user->fresh()->role);
    }

    public function test_managing_users_does_not_allow_privilege_escalation(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $manager = $this->userWith(['users.view', 'users.manage']);
        $this->asUser($manager);

        $this->getJson('/api/v1/users')->assertOk();
        $this->putJson('/api/v1/users/'.$admin->id, ['name' => 'X', 'email' => 'robo@test.local', 'role' => 'admin', 'active' => true])->assertForbidden();
        $this->postJson('/api/v1/users', ['name' => 'Nuevo', 'email' => 'nuevo@test.local', 'role' => 'admin', 'password' => 'Password12345', 'password_confirmation' => 'Password12345'])
            ->assertJsonValidationErrors('role');
        $this->postJson('/api/v1/roles', ['name' => 'Todo', 'slug' => 'todo', 'permission_ids' => Permission::pluck('id')->all()])->assertForbidden();
        $this->putJson('/api/v1/users/'.$manager->id.'/roles', ['role_ids' => [1]])->assertForbidden();
    }

    public function test_deactivating_an_account_deletes_its_reset_token(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'secretaria']);
        Password::createToken($user);
        $this->assertDatabaseCount('password_reset_tokens', 1);

        $this->asUser($admin)->putJson('/api/v1/users/'.$user->id, ['name' => $user->name, 'email' => $user->email, 'role' => 'secretaria', 'active' => false])->assertSuccessful();

        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_cancelled_enrollments_get_no_certificate_and_voided_receipts_say_so(): void
    {
        $charge = $this->charge();
        $admin = User::factory()->create(['role' => 'admin']);
        $payment = $this->registerPayment($charge, ['amount' => '10.00', 'paid_on' => '2026-11-20', 'method' => 'Efectivo', 'request_id' => '11111111-1111-4111-8111-111111111111'], $admin->id);
        $payment->update(['voided_at' => now(), 'void_reason' => 'Error de caja']);
        $charge->enrollment->update(['status' => 'cancelled']);
        $this->asUser($admin);

        $this->get('/api/v1/enrollments/'.$charge->enrollment_id.'/certificate.pdf')->assertStatus(422);
        $pdf = $this->get('/api/v1/payments/'.$payment->id.'/receipt.pdf')->assertOk()->getContent();
        $this->assertStringContainsString('ANULADO', $pdf);
    }

    public function test_demo_data_can_be_seeded_after_the_school_year_has_ended(): void
    {
        $this->travelTo('2027-12-27 09:00:00');

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('academic_years', ['name' => '2027']);
        $this->assertDatabaseCount('enrollments', 6);
    }

    private function inSecondSchool(callable $callback): mixed
    {
        $school = app(SchoolProvisioner::class)->create(['name' => 'Segundo', 'slug' => 'segundo'], ['name' => 'Admin Dos', 'email' => 'dos@test.local', 'password' => 'Password12345']);
        $context = app(TenantContext::class);
        $context->set($school);
        try {
            return $callback();
        } finally {
            $context->clear();
        }
    }

    /** Usuario con un rol personalizado que solo tiene los permisos indicados. */
    private function userWith(array $permissions): User
    {
        app(TenantContext::class)->set(School::findOrFail(1));
        $role = Role::create(['name' => 'Personalizado', 'slug' => 'custom-'.count($permissions), 'is_system' => false]);
        $role->permissions()->sync(Permission::whereIn('key', $permissions)->pluck('id'));
        $user = User::factory()->create(['role' => 'secretaria']);
        $user->roles()->sync([$role->id => ['school_id' => 1]]);
        app(TenantContext::class)->clear();

        return $user;
    }

    private function year(): AcademicYear
    {
        return AcademicYear::create(['name' => '2026', 'starts_on' => '2026-03-01', 'ends_on' => '2026-12-20', 'is_open' => true]);
    }

    private function student(string $document): Student
    {
        return Student::create(['document' => $document, 'first_name' => 'Ana', 'last_name' => 'Prueba', 'birth_date' => '2016-01-01', 'guardian_name' => 'Familia', 'guardian_phone' => '999999999', 'active' => true]);
    }

    private function charge(): Charge
    {
        $year = $this->year();
        $room = Classroom::create(['academic_year_id' => $year->id, 'level' => 'Primaria', 'grade' => 1, 'section' => 'A', 'capacity' => 30]);
        $enrollment = $this->enrollStudent(['student_id' => $this->student('10000001')->id, 'classroom_id' => $room->id], User::factory()->create(['role' => 'admin'])->id);

        return Charge::create(['enrollment_id' => $enrollment->id, 'concept' => 'Pensión', 'due_on' => '2026-11-10', 'amount_cents' => 25000]);
    }
}
