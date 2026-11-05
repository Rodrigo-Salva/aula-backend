<?php

namespace Tests\Feature;

use App\Actions\v1\Enrollment\EnrollStudentAction;
use App\DTOs\v1\Enrollment\EnrollStudentDto;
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

    public function test_secretary_cannot_manage_school_configuration_or_users(): void
    {
        $this->asUser(User::factory()->create(['role' => 'secretaria']));
        foreach (['/years', '/classrooms', '/courses', '/users'] as $url) {
            $this->getJson('/api/v1'.$url)->assertForbidden();
        }
        $this->postJson('/api/v1/years', [])->assertForbidden();
        $this->postJson('/api/v1/users', [])->assertForbidden();
        $this->getJson('/api/v1/students')->assertOk();
        $this->getJson('/api/v1/enrollments')->assertOk();
    }

    public function test_all_admin_endpoints_respond_with_data(): void
    {
        $user = $this->admin();
        $room = $this->room();
        $student = $this->student();
        $course = Course::create(['name' => 'Matemática']);
        $enrollment = $this->enroll($user, $student, $room);
        $this->asUser($user);
        foreach (['/dashboard', '/students', '/students/'.$student->id, '/years', '/years/'.$room->academic_year_id, '/courses', '/courses/'.$course->id, '/classrooms', '/classrooms/'.$room->id, '/enrollments', '/enrollments/'.$enrollment->id, '/users', '/auth/me'] as $url) {
            $this->getJson('/api/v1'.$url)->assertOk();
        }
    }

    public function test_student_creation_validation_and_update(): void
    {
        $this->asUser($this->admin());
        $data = ['document' => '12345678', 'first_name' => 'Lucía', 'last_name' => 'Rojas', 'birth_date' => '2015-04-12', 'guardian_name' => 'Rosa', 'guardian_phone' => '999123456', 'active' => 1];
        $this->postJson('/api/v1/students', $data)->assertSuccessful();
        $this->postJson('/api/v1/students', $data)->assertJsonValidationErrors('document');
        $student = Student::first();
        $this->putJson('/api/v1/students/'.$student->id, array_merge($data, ['first_name' => 'Ana']))->assertSuccessful();
        $this->assertDatabaseHas('students', ['id' => $student->id, 'first_name' => 'Ana']);
        $this->postJson('/api/v1/students', array_merge($data, ['document' => '87654321', 'birth_date' => '2999-01-01']))->assertJsonValidationErrors('birth_date');
    }

    public function test_enrollment_persists_and_duplicate_is_rejected(): void
    {
        $room = $this->room();
        $student = $this->student();
        $this->asUser($this->admin());
        $data = ['student_id' => $student->id, 'classroom_id' => $room->id];
        $this->postJson('/api/v1/enrollments', $data)->assertSuccessful();
        $this->assertDatabaseHas('enrollments', $data + ['academic_year_id' => $room->academic_year_id, 'status' => 'active']);
        $other = Classroom::create(['academic_year_id' => $room->academic_year_id, 'level' => 'Primaria', 'grade' => 2, 'section' => 'B', 'capacity' => 10]);
        $this->postJson('/api/v1/enrollments', ['student_id' => $student->id, 'classroom_id' => $other->id])->assertJsonValidationErrors('student_id');
        $this->assertDatabaseCount('enrollments', 1);
    }

    public function test_full_classroom_rejects_enrollment(): void
    {
        $user = $this->admin();
        $room = $this->room(['capacity' => 1]);
        $this->enroll($user, $this->student(), $room);
        $this->asUser($user)->postJson('/api/v1/enrollments', ['student_id' => $this->student()->id, 'classroom_id' => $room->id])->assertJsonValidationErrors('classroom_id');
        $this->assertDatabaseCount('enrollments', 1);
    }

    public function test_closed_year_and_inactive_student_are_rejected(): void
    {
        $room = $this->room();
        $student = $this->student(['active' => false]);
        $this->asUser($this->admin());
        $data = ['student_id' => $student->id, 'classroom_id' => $room->id];
        $this->postJson('/api/v1/enrollments', $data)->assertJsonValidationErrors('student_id');
        $student->update(['active' => true]);
        $room->academicYear->update(['is_open' => false]);
        $this->postJson('/api/v1/enrollments', $data)->assertJsonValidationErrors('classroom_id');
        $this->assertDatabaseCount('enrollments', 0);
    }

    public function test_cancellation_releases_seat_and_reactivation_checks_capacity(): void
    {
        $user = $this->admin();
        $room = $this->room(['capacity' => 1]);
        $item = $this->enroll($user, $this->student(), $room);
        $this->asUser($user);
        $this->patchJson('/api/v1/enrollments/'.$item->id.'/status', ['status' => 'cancelled'])->assertJsonValidationErrors('reason');
        $this->patchJson('/api/v1/enrollments/'.$item->id.'/status', ['status' => 'cancelled', 'reason' => 'Traslado'])->assertSuccessful();
        $this->assertDatabaseHas('enrollments', ['id' => $item->id, 'status' => 'cancelled']);
        $second = $this->enroll($user, $this->student(), $room);
        $this->patchJson('/api/v1/enrollments/'.$item->id.'/status', ['status' => 'active'])->assertJsonValidationErrors('classroom_id');
        $this->patchJson('/api/v1/enrollments/'.$second->id.'/status', ['status' => 'cancelled', 'reason' => 'Retiro'])->assertSuccessful();
        $this->patchJson('/api/v1/enrollments/'.$item->id.'/status', ['status' => 'active'])->assertSuccessful();
        $this->assertDatabaseHas('enrollments', ['id' => $item->id, 'status' => 'active', 'cancelled_at' => null]);
    }

    public function test_capacity_and_historical_section_cannot_be_invalidated(): void
    {
        $user = $this->admin();
        $room = $this->room();
        $this->enroll($user, $this->student(), $room);
        $this->enroll($user, $this->student(), $room);
        $this->asUser($user);
        $data = $room->only(['academic_year_id', 'level', 'grade', 'section', 'capacity']);
        $this->putJson('/api/v1/classrooms/'.$room->id, array_merge($data, ['capacity' => 1]))->assertJsonValidationErrors('capacity');
        $this->putJson('/api/v1/classrooms/'.$room->id, array_merge($data, ['grade' => 3]))->assertJsonValidationErrors('grade');
    }

    public function test_academic_setup_and_course_assignment(): void
    {
        $this->asUser($this->admin());
        $this->postJson('/api/v1/years', ['name' => '2027', 'starts_on' => '2027-03-01', 'ends_on' => '2027-12-20', 'is_open' => 1])->assertSuccessful();
        $this->postJson('/api/v1/courses', ['name' => 'Comunicación'])->assertSuccessful();
        $course = Course::first();
        $data = ['academic_year_id' => AcademicYear::first()->id, 'level' => 'Primaria', 'grade' => 1, 'section' => 'A', 'capacity' => 30, 'courses' => [$course->id]];
        $this->postJson('/api/v1/classrooms', $data)->assertSuccessful();
        $this->assertDatabaseHas('classroom_course', ['course_id' => $course->id]);
        $this->postJson('/api/v1/classrooms', $data)->assertJsonValidationErrors('section');
    }

    public function test_export_applies_filters_and_escapes_spreadsheet_formulas(): void
    {
        $user = $this->admin();
        $room = $this->room();
        $this->enroll($user, $this->student(['last_name' => '=SUM(1+1)']), $room);
        $this->asUser($user);
        $response = $this->getJson('/api/v1/enrollments/export?status=active');
        $response->assertOk()->assertDownload();
        $this->assertStringContainsString("'=SUM(1+1)", $response->streamedContent());
        $this->assertStringNotContainsString('MAT-', $this->getJson('/api/v1/enrollments/export?status=cancelled')->streamedContent());
    }

    public function test_admin_creates_secretary_and_password_is_hashed(): void
    {
        $this->asUser($this->admin())->postJson('/api/v1/users', ['name' => 'Secretaría', 'email' => 'secretaria@example.com', 'role' => 'secretaria', 'password' => 'Segura12345', 'password_confirmation' => 'Segura12345'])->assertSuccessful();
        $this->assertTrue(Hash::check('Segura12345', User::where('email', 'secretaria@example.com')->firstOrFail()->password));
    }

    public function test_school_levels_limit_grades_and_initial_ages(): void
    {
        $this->asUser($this->admin());
        $data = ['academic_year_id' => $this->year()->id, 'level' => 'Inicial', 'grade' => 6, 'section' => 'A', 'capacity' => 20];
        $this->postJson('/api/v1/classrooms', $data)->assertJsonValidationErrors('grade');
        $this->postJson('/api/v1/classrooms', array_merge($data, ['level' => 'Secundaria']))->assertJsonValidationErrors('grade');
        $this->postJson('/api/v1/classrooms', array_merge($data, ['grade' => 3]))->assertSuccessful();
        $this->assertSame('Inicial · 3 años A', Classroom::first()->label);
    }

    public function test_user_can_change_own_password(): void
    {
        $user = User::factory()->create(['password' => 'Anterior123']);
        $this->asUser($user)->putJson('/api/v1/auth/password', ['current_password' => 'Anterior123', 'password' => 'NuevaClave123', 'password_confirmation' => 'NuevaClave123'])->assertSuccessful();
        $this->assertTrue(Hash::check('NuevaClave123', $user->fresh()->password));
    }
}
