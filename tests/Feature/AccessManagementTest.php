<?php

namespace Tests\Feature;

use App\Actions\Enrollment\EnrollStudentAction;
use App\DTOs\Enrollment\EnrollStudentDto;
use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AccessManagementTest extends TestCase
{
    use RefreshDatabase;

    private function accountData(User $user, array $overrides = []): array
    {
        return array_merge($user->only(['name', 'email', 'role', 'teacher_id']), ['active' => 1], $overrides);
    }

    public function test_admin_can_edit_disable_reactivate_and_change_roles_with_audit(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'secretaria']);
        $this->actingAs($admin)->get('/users/'.$user->id.'/edit')->assertOk();
        $this->put('/users/'.$user->id, $this->accountData($user, ['name' => 'Cuenta editada', 'role' => 'admin', 'active' => 0]))->assertSessionHasNoErrors()->assertRedirect('/users');
        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Cuenta editada', 'active' => false, 'role' => 'admin']);
        $this->assertTrue(AuditLog::where('subject_type', 'User')->where('subject_id', $user->id)->where('action', 'updated')->where('user_id', $admin->id)->exists());
        $this->put('/users/'.$user->id, $this->accountData($user))->assertSessionHasNoErrors();
        $this->assertTrue($user->fresh()->active);
    }

    public function test_last_admin_and_own_access_are_protected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->put('/users/'.$admin->id, $this->accountData($admin, ['role' => 'secretaria']))->assertSessionHasErrors('role');
        $this->put('/users/'.$admin->id, $this->accountData($admin, ['active' => 0]))->assertSessionHasErrors('active');
        User::factory()->create(['role' => 'admin']);
        $this->put('/users/'.$admin->id, $this->accountData($admin, ['role' => 'secretaria']))->assertSessionHasNoErrors()->assertRedirect('/');
        $this->assertSame('secretaria', $admin->fresh()->role);
    }

    public function test_non_admin_cannot_edit_accounts_or_escalate_privileges(): void
    {
        $user = User::factory()->create(['role' => 'secretaria']);
        $this->actingAs($user)->get('/users/'.$user->id.'/edit')->assertForbidden();
        $this->put('/users/'.$user->id, $this->accountData($user, ['role' => 'admin']))->assertForbidden();
        $this->assertSame('secretaria', $user->fresh()->role);
    }

    public function test_disabled_account_cannot_login_and_existing_session_is_rejected(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'password' => 'Correcta12345', 'active' => false]);
        $this->post('/login', ['email' => $user->email, 'password' => 'Correcta12345'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($user)->get('/')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_teacher_account_requires_an_active_unique_teacher_and_ignores_extra_fields(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $teacher = Teacher::create(['document' => 'D001', 'name' => 'Docente', 'active' => true]);
        $data = ['name' => 'Docente', 'email' => 'docente@test.local', 'role' => 'docente', 'password' => 'Docente12345', 'password_confirmation' => 'Docente12345'];
        $this->post('/users', $data)->assertSessionHasErrors('teacher_id');
        $this->post('/users', $data + ['teacher_id' => $teacher->id, 'active' => false])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => $data['email'], 'teacher_id' => $teacher->id, 'active' => true]);
        $data['email'] = 'otra@test.local';
        $this->post('/users', $data + ['teacher_id' => $teacher->id])->assertSessionHasErrors('teacher_id');
        $teacher->update(['active' => false]);
        $this->post('/users', $data + ['teacher_id' => $teacher->id])->assertSessionHasErrors('teacher_id');
    }

    public function test_email_change_invalidates_reset_link_and_role_change_removes_family_links(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $family = User::factory()->create(['role' => 'apoderado']);
        $student = Student::create(['document' => '12345678', 'first_name' => 'Ana', 'last_name' => 'Prueba', 'birth_date' => '2016-01-01', 'guardian_name' => 'Familia', 'guardian_phone' => '999999999', 'active' => true]);
        $family->students()->attach($student);
        Password::createToken($family);
        $this->actingAs($admin)->put('/users/'.$family->id, $this->accountData($family, ['email' => 'nueva@test.local', 'role' => 'secretaria']))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('guardian_student', 0);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $family->email]);
    }

    public function test_recovery_pages_and_email_use_configured_host_and_generic_response(): void
    {
        Notification::fake();
        config(['app.url' => 'https://colegio.example']);
        $user = User::factory()->create();
        $this->get('/login')->assertOk()->assertSee('Olvidé mi contraseña');
        $this->get('/recuperar-contrasena')->assertOk();
        $response = $this->post('/recuperar-contrasena', ['email' => $user->email])->assertSessionHasNoErrors();
        $message = session('success');
        Notification::assertSentTo($user, ResetPasswordNotification::class, function ($notification) use ($user) {
            $mail = $notification->toMail($user);
            $this->assertStringStartsWith('https://colegio.example/restablecer-contrasena/', $mail->actionUrl);
            $this->get('/restablecer-contrasena/'.$notification->token.'?email='.urlencode($user->email))->assertOk();

            return true;
        });
        $this->post('/recuperar-contrasena', ['email' => 'inexistente@test.local'])->assertSessionHas('success', $message);
        $disabled = User::factory()->create(['active' => false]);
        $this->post('/recuperar-contrasena', ['email' => $disabled->email])->assertSessionHas('success', $message);
        Notification::assertNotSentTo($disabled, ResetPasswordNotification::class);
    }

    public function test_reset_changes_password_once_and_rejects_expired_invalid_or_disabled_tokens(): void
    {
        $user = User::factory()->create();
        $data = ['email' => $user->email, 'token' => Password::createToken($user), 'password' => 'NuevaClave12345', 'password_confirmation' => 'NuevaClave12345'];
        $oldToken = $user->remember_token;
        $this->post('/restablecer-contrasena', $data)->assertSessionHasNoErrors()->assertRedirect('/login');
        $this->assertTrue(Hash::check($data['password'], $user->fresh()->password));
        $this->assertNotSame($oldToken, $user->fresh()->remember_token);
        $this->post('/restablecer-contrasena', $data)->assertSessionHasErrors('email');
        $data['token'] = Password::createToken($user);
        $this->travel(61)->minutes();
        $this->post('/restablecer-contrasena', $data)->assertSessionHasErrors('email');
        $data['token'] = Password::createToken($user);
        $user->update(['active' => false]);
        $this->post('/restablecer-contrasena', $data)->assertSessionHasErrors('email');
    }

    public function test_password_reset_rejects_old_session_and_throttles_requests(): void
    {
        Notification::fake();
        $user = User::factory()->create(['role' => 'admin']);
        $oldHash = $user->password;
        $user->update(['password' => 'NuevaClave12345']);
        $this->withSession(['password_hash_web' => $oldHash])->actingAs($user)->get('/')->assertRedirect('/login');
        $this->assertGuest();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/recuperar-contrasena', ['email' => $user->email])->assertRedirect();
        }
        $this->post('/recuperar-contrasena', ['email' => $user->email])->assertStatus(429);
    }

    public function test_teachers_only_read_and_write_assigned_classrooms_and_courses(): void
    {
        $this->travelTo(Carbon::parse('2026-11-04 10:00:00', 'America/Lima'));
        $teacher = Teacher::create(['document' => 'D001', 'name' => 'Docente', 'active' => true]);
        $user = User::factory()->create(['role' => 'docente', 'teacher_id' => $teacher->id]);
        $year = AcademicYear::create(['name' => '2026', 'starts_on' => '2026-03-01', 'ends_on' => '2026-12-20', 'is_open' => true]);
        $room = Classroom::create(['academic_year_id' => $year->id, 'level' => 'Primaria', 'grade' => 1, 'section' => 'A', 'capacity' => 30]);
        $other = Classroom::create(['academic_year_id' => $year->id, 'level' => 'Primaria', 'grade' => 2, 'section' => 'B', 'capacity' => 30]);
        $course = Course::create(['name' => 'Matemática']);
        $privateCourse = Course::create(['name' => 'Curso ajeno']);
        $room->courses()->attach([$course->id, $privateCourse->id]);
        $lesson = Lesson::create(['classroom_id' => $room->id, 'course_id' => $course->id, 'teacher_id' => $teacher->id, 'weekday' => 1, 'starts_at' => '08:00', 'ends_at' => '09:00']);
        $student = Student::create(['document' => '12345678', 'first_name' => 'Ana', 'last_name' => 'Prueba', 'birth_date' => '2016-01-01', 'guardian_name' => 'Familia', 'guardian_phone' => '999999999', 'active' => true]);
        $enrollment = app(EnrollStudentAction::class)->execute(EnrollStudentDto::fromArray(['student_id' => $student->id, 'classroom_id' => $room->id], $user->id));
        $this->actingAs($user)->get('/')->assertRedirect('/grades');
        $this->get('/grades?classroom_id='.$room->id)->assertOk()->assertSee('Matemática')->assertDontSee('Curso ajeno');
        $this->get('/lessons')->assertOk();
        $this->get('/attendance?classroom_id='.$room->id)->assertOk();
        $grades = ['classroom_id' => $room->id, 'course_id' => $course->id, 'term' => 1, 'rows' => [$enrollment->id => ['mark' => 'AD']]];
        $attendance = ['classroom_id' => $room->id, 'on_date' => '2026-11-04', 'rows' => [$enrollment->id => ['status' => 'present']]];
        $this->post('/grades', $grades)->assertSessionHasNoErrors();
        $this->post('/attendance', $attendance)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('grades', ['enrollment_id' => $enrollment->id, 'mark' => 'AD', 'user_id' => $user->id]);
        $this->assertDatabaseHas('attendances', ['enrollment_id' => $enrollment->id, 'user_id' => $user->id]);
        $this->get('/grades?classroom_id='.$other->id)->assertForbidden();
        $this->get('/attendance?classroom_id='.$other->id)->assertForbidden();
        $this->get('/grades?classroom_id='.$room->id.'&course_id='.$privateCourse->id)->assertForbidden();
        $this->post('/grades', array_replace($grades, ['course_id' => $privateCourse->id]))->assertForbidden();
        $this->post('/attendance', array_replace($attendance, ['classroom_id' => $other->id]))->assertForbidden();
        foreach (['/users', '/billing', '/students', '/audit', '/enrollments/'.$enrollment->id.'/report', '/students/'.$student->id.'/documents'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $lesson->delete();
        $this->post('/grades', $grades)->assertForbidden();
        $teacher->update(['active' => false]);
        $user->unsetRelation('teacher');
        $this->get('/attendance')->assertRedirect('/login');
    }
}
