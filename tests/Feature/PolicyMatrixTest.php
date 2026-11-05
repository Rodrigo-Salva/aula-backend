<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Las Policies deciden por sí solas, sin depender del middleware de ruta. */
class PolicyMatrixTest extends TestCase
{
    public static function matrix(): array
    {
        return [
            'admin' => ['admin', ['course' => true, 'teacher' => true, 'year' => true, 'classroom' => true, 'user' => true, 'student' => true, 'enrollment' => true]],
            'secretaria' => ['secretaria', ['course' => false, 'teacher' => false, 'year' => false, 'classroom' => false, 'user' => false, 'student' => true, 'enrollment' => true]],
            'docente' => ['docente', ['course' => false, 'teacher' => false, 'year' => false, 'classroom' => false, 'user' => false, 'student' => false, 'enrollment' => false]],
            'apoderado' => ['apoderado', ['course' => false, 'teacher' => false, 'year' => false, 'classroom' => false, 'user' => false, 'student' => false, 'enrollment' => false]],
        ];
    }

    #[DataProvider('matrix')]
    public function test_policies_follow_the_role_matrix(string $role, array $expected): void
    {
        $user = new User(['role' => $role, 'active' => true]);
        $models = [
            'course' => Course::class, 'teacher' => Teacher::class, 'year' => AcademicYear::class, 'classroom' => Classroom::class,
            'user' => User::class, 'student' => Student::class, 'enrollment' => Enrollment::class,
        ];
        foreach ($models as $key => $model) {
            foreach (['viewAny', 'create'] as $ability) {
                $this->assertSame($expected[$key], Gate::forUser($user)->allows($ability, $model), "$role / $ability / $key");
            }
        }
    }
}
