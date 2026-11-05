<?php

namespace Tests\Feature;

use App\Actions\Enrollment\EnrollStudentAction;
use App\DTOs\Enrollment\EnrollStudentDto;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SchoolTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function year(array $overrides = []): AcademicYear
    {
        return AcademicYear::create(array_merge(['name' => '2026', 'starts_on' => '2026-03-01', 'ends_on' => '2026-12-20', 'is_open' => true], $overrides));
    }

    private function room(array $overrides = []): Classroom
    {
        return Classroom::create(array_merge(['academic_year_id' => $this->year()->id, 'level' => 'Primaria', 'grade' => 1, 'section' => 'A', 'capacity' => 2], $overrides));
    }

    private function student(array $overrides = []): Student
    {
        return Student::create(array_merge(['document' => fake()->unique()->numerify('########'), 'first_name' => 'Ana', 'last_name' => 'Pérez', 'birth_date' => '2016-01-01', 'guardian_name' => 'María Pérez', 'guardian_phone' => '999123456', 'active' => true], $overrides));
    }

    private function enroll(User $user, Student $student, Classroom $room): Enrollment
    {
        return app(EnrollStudentAction::class)->execute(EnrollStudentDto::fromArray(['student_id' => $student->id, 'classroom_id' => $room->id], $user->id));
    }

    public function test_guest_cannot_access_private_routes(): void
    {
        foreach (['/', '/students', '/enrollments', '/enrollments/export', '/years', '/users'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_login_logout_and_invalid_credentials(): void
    {
        $user = User::factory()->create(['password' => 'Correcta1234']);
        $this->post('/login', ['email' => $user->email, 'password' => 'incorrecta'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $user->email, 'password' => 'Correcta1234'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_secretary_cannot_manage_school_configuration_or_users(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'secretaria']));
        foreach (['/years', '/classrooms', '/courses', '/users'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post('/years', [])->assertForbidden();
        $this->post('/users', [])->assertForbidden();
        $this->get('/students')->assertOk();
        $this->get('/enrollments/create')->assertOk();
    }

    public function test_all_admin_screens_render_with_data(): void
    {
        $user = $this->admin();
        $room = $this->room();
        $student = $this->student();
        $course = Course::create(['name' => 'Matemática']);
        $enrollment = $this->enroll($user, $student, $room);
        $this->actingAs($user);
        foreach (['/', '/students', '/students/create', '/students/'.$student->id.'/edit', '/years', '/years/create', '/years/'.$room->academic_year_id.'/edit', '/courses', '/courses/create', '/courses/'.$course->id.'/edit', '/classrooms', '/classrooms/create', '/classrooms/'.$room->id.'/edit', '/enrollments', '/enrollments/create', '/enrollments/'.$enrollment->id, '/users', '/mi-cuenta'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_student_creation_validation_and_update(): void
    {
        $this->actingAs($this->admin());
        $data = ['document' => '12345678', 'first_name' => 'Lucía', 'last_name' => 'Rojas', 'birth_date' => '2015-04-12', 'guardian_name' => 'Rosa', 'guardian_phone' => '999123456', 'active' => 1];
        $this->post('/students', $data)->assertRedirect('/students');
        $this->post('/students', $data)->assertSessionHasErrors('document');
        $student = Student::first();
        $this->put('/students/'.$student->id, array_merge($data, ['first_name' => 'Ana']))->assertRedirect('/students');
        $this->assertDatabaseHas('students', ['id' => $student->id, 'first_name' => 'Ana']);
        $this->post('/students', array_merge($data, ['document' => '87654321', 'birth_date' => '2999-01-01']))->assertSessionHasErrors('birth_date');
    }

    public function test_enrollment_persists_and_duplicate_is_rejected(): void
    {
        $room = $this->room();
        $student = $this->student();
        $this->actingAs($this->admin());
        $data = ['student_id' => $student->id, 'classroom_id' => $room->id];
        $this->post('/enrollments', $data)->assertRedirect();
        $this->assertDatabaseHas('enrollments', $data + ['academic_year_id' => $room->academic_year_id, 'status' => 'active']);
        $other = Classroom::create(['academic_year_id' => $room->academic_year_id, 'level' => 'Primaria', 'grade' => 2, 'section' => 'B', 'capacity' => 10]);
        $this->post('/enrollments', ['student_id' => $student->id, 'classroom_id' => $other->id])->assertSessionHasErrors('student_id');
        $this->assertDatabaseCount('enrollments', 1);
    }

    public function test_full_classroom_rejects_enrollment(): void
    {
        $user = $this->admin();
        $room = $this->room(['capacity' => 1]);
        $this->enroll($user, $this->student(), $room);
        $this->actingAs($user)->post('/enrollments', ['student_id' => $this->student()->id, 'classroom_id' => $room->id])->assertSessionHasErrors('classroom_id');
        $this->assertDatabaseCount('enrollments', 1);
    }

    public function test_closed_year_and_inactive_student_are_rejected(): void
    {
        $room = $this->room();
        $student = $this->student(['active' => false]);
        $this->actingAs($this->admin());
        $data = ['student_id' => $student->id, 'classroom_id' => $room->id];
        $this->post('/enrollments', $data)->assertSessionHasErrors('student_id');
        $student->update(['active' => true]);
        $room->academicYear->update(['is_open' => false]);
        $this->post('/enrollments', $data)->assertSessionHasErrors('classroom_id');
        $this->assertDatabaseCount('enrollments', 0);
    }

    public function test_cancellation_releases_seat_and_reactivation_checks_capacity(): void
    {
        $user = $this->admin();
        $room = $this->room(['capacity' => 1]);
        $item = $this->enroll($user, $this->student(), $room);
        $this->actingAs($user);
        $this->put('/enrollments/'.$item->id, ['status' => 'cancelled'])->assertSessionHasErrors('reason');
        $this->put('/enrollments/'.$item->id, ['status' => 'cancelled', 'reason' => 'Traslado'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('enrollments', ['id' => $item->id, 'status' => 'cancelled']);
        $second = $this->enroll($user, $this->student(), $room);
        $this->put('/enrollments/'.$item->id, ['status' => 'active'])->assertSessionHasErrors('classroom_id');
        $this->put('/enrollments/'.$second->id, ['status' => 'cancelled', 'reason' => 'Retiro'])->assertSessionHasNoErrors();
        $this->put('/enrollments/'.$item->id, ['status' => 'active'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('enrollments', ['id' => $item->id, 'status' => 'active', 'cancelled_at' => null]);
    }

    public function test_capacity_and_historical_section_cannot_be_invalidated(): void
    {
        $user = $this->admin();
        $room = $this->room();
        $this->enroll($user, $this->student(), $room);
        $this->enroll($user, $this->student(), $room);
        $this->actingAs($user);
        $data = $room->only(['academic_year_id', 'level', 'grade', 'section', 'capacity']);
        $this->put('/classrooms/'.$room->id, array_merge($data, ['capacity' => 1]))->assertSessionHasErrors('capacity');
        $this->put('/classrooms/'.$room->id, array_merge($data, ['grade' => 3]))->assertSessionHasErrors('grade');
    }

    public function test_academic_setup_and_course_assignment(): void
    {
        $this->actingAs($this->admin());
        $this->post('/years', ['name' => '2027', 'starts_on' => '2027-03-01', 'ends_on' => '2027-12-20', 'is_open' => 1])->assertSessionHasNoErrors();
        $this->post('/courses', ['name' => 'Comunicación'])->assertSessionHasNoErrors();
        $course = Course::first();
        $data = ['academic_year_id' => AcademicYear::first()->id, 'level' => 'Primaria', 'grade' => 1, 'section' => 'A', 'capacity' => 30, 'courses' => [$course->id]];
        $this->post('/classrooms', $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('classroom_course', ['course_id' => $course->id]);
        $this->post('/classrooms', $data)->assertSessionHasErrors('section');
    }

    public function test_export_applies_filters_and_escapes_spreadsheet_formulas(): void
    {
        $user = $this->admin();
        $room = $this->room();
        $this->enroll($user, $this->student(['last_name' => '=SUM(1+1)']), $room);
        $this->actingAs($user);
        $response = $this->get('/enrollments/export?status=active');
        $response->assertOk()->assertDownload();
        $this->assertStringContainsString("'=SUM(1+1)", $response->streamedContent());
        $this->assertStringNotContainsString('MAT-', $this->get('/enrollments/export?status=cancelled')->streamedContent());
    }

    public function test_admin_creates_secretary_and_password_is_hashed(): void
    {
        $this->actingAs($this->admin())->post('/users', ['name' => 'Secretaría', 'email' => 'secretaria@example.com', 'role' => 'secretaria', 'password' => 'Segura12345', 'password_confirmation' => 'Segura12345'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('Segura12345', User::where('email', 'secretaria@example.com')->firstOrFail()->password));
    }

    public function test_school_levels_limit_grades_and_initial_ages(): void
    {
        $this->actingAs($this->admin());
        $data = ['academic_year_id' => $this->year()->id, 'level' => 'Inicial', 'grade' => 6, 'section' => 'A', 'capacity' => 20];
        $this->post('/classrooms', $data)->assertSessionHasErrors('grade');
        $this->post('/classrooms', array_merge($data, ['level' => 'Secundaria']))->assertSessionHasErrors('grade');
        $this->post('/classrooms', array_merge($data, ['grade' => 3]))->assertSessionHasNoErrors();
        $this->assertSame('Inicial · 3 años A', Classroom::first()->label);
    }

    public function test_user_can_change_own_password(): void
    {
        $user = User::factory()->create(['password' => 'Anterior123']);
        $this->actingAs($user)->put('/mi-cuenta', ['current_password' => 'Anterior123', 'password' => 'NuevaClave123', 'password_confirmation' => 'NuevaClave123'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('NuevaClave123', $user->fresh()->password));
    }
}
