<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\CompetencyScore;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompetencyAssessmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_competencies_criteria_scores_and_consolidated_grade_work_together(): void
    {
        [$admin, $year, $room, $course, $enrollment] = $this->schoolData();
        $this->asUser($admin);
        $first = $this->postJson('/api/v1/competencies', $this->competency($year->id, $course->id, 'C1', 'Se comunica oralmente'))->assertCreated()->json('data.id');
        $second = $this->postJson('/api/v1/competencies', $this->competency($year->id, $course->id, 'C2', 'Lee diversos textos'))->assertCreated()->json('data.id');

        $this->getJson("/api/v1/competencies?academic_year_id={$year->id}&course_id={$course->id}")
            ->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.criteria.0.name', 'Expresa ideas con claridad');

        $payload = ['classroom_id' => $room->id, 'course_id' => $course->id, 'term' => 1, 'rows' => [
            $enrollment->id => ['scores' => [
                $first => ['mark' => 'AD', 'feedback' => 'Excelente desempeño'],
                $second => ['mark' => 'B', 'feedback' => 'Debe reforzar lectura'],
            ]],
        ]];
        $this->postJson('/api/v1/competency-grades', $payload)->assertOk();
        $this->assertDatabaseCount('competency_scores', 2);
        $this->assertDatabaseHas('grades', ['enrollment_id' => $enrollment->id, 'course_id' => $course->id, 'term' => 1, 'mark' => 'A']);
        $this->getJson("/api/v1/competency-grades?classroom_id={$room->id}&course_id={$course->id}&term=1")
            ->assertOk()->assertJsonPath('data.enrollments.0.competency_scores.0.feedback', 'Excelente desempeño');

        $year->terms()->where('number', 1)->update(['status' => 'closed']);
        $this->postJson('/api/v1/competency-grades', $payload)->assertJsonValidationErrors('term');
    }

    public function test_family_only_receives_competencies_from_published_terms(): void
    {
        [$admin, $year, , $course, $enrollment, $student] = $this->schoolData();
        $this->asUser($admin);
        $competency = $this->postJson('/api/v1/competencies', $this->competency($year->id, $course->id, 'C1', 'Resuelve problemas'))->assertCreated()->json('data.id');
        CompetencyScore::create(['competency_id' => $competency, 'enrollment_id' => $enrollment->id, 'user_id' => $admin->id, 'term' => 1, 'mark' => 'A']);
        CompetencyScore::create(['competency_id' => $competency, 'enrollment_id' => $enrollment->id, 'user_id' => $admin->id, 'term' => 2, 'mark' => 'B']);
        $year->terms()->where('number', 1)->update(['status' => 'published']);
        $family = User::factory()->create(['role' => 'apoderado']);
        $family->students()->attach($student);

        $response = $this->asUser($family)->getJson("/api/v1/enrollments/{$enrollment->id}/report-card")->assertOk();
        $this->assertSame([1], collect($response->json('data.enrollment.competency_scores'))->pluck('term')->all());
    }

    private function schoolData(): array
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $year = AcademicYear::create(['name' => '2026', 'starts_on' => '2026-03-01', 'ends_on' => '2026-12-20', 'is_open' => true]);
        $room = Classroom::create(['academic_year_id' => $year->id, 'level' => 'Primaria', 'grade' => 3, 'section' => 'A', 'capacity' => 30]);
        $course = Course::create(['name' => 'Comunicación']);
        $room->courses()->attach($course);
        $student = Student::create(['document' => 'CMP-123456', 'first_name' => 'Ana', 'last_name' => 'López', 'birth_date' => '2016-02-01', 'guardian_name' => 'Rosa', 'guardian_phone' => '999123456', 'active' => true]);
        $enrollment = Enrollment::create(['student_id' => $student->id, 'academic_year_id' => $year->id, 'classroom_id' => $room->id, 'user_id' => $admin->id, 'enrolled_on' => '2026-03-01', 'status' => 'active']);

        return [$admin, $year, $room, $course, $enrollment, $student];
    }

    private function competency(int $yearId, int $courseId, string $code, string $name): array
    {
        return ['academic_year_id' => $yearId, 'course_id' => $courseId, 'code' => $code, 'name' => $name, 'description' => 'Competencia curricular', 'weight' => 1, 'position' => $code === 'C1' ? 1 : 2, 'active' => true, 'criteria' => [['name' => 'Expresa ideas con claridad', 'description' => 'Criterio observable']]];
    }
}
