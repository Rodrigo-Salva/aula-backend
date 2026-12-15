<?php

namespace App\Providers;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Policies\v1\AcademicYearPolicy;
use App\Policies\v1\ClassroomPolicy;
use App\Policies\v1\CoursePolicy;
use App\Policies\v1\EnrollmentPolicy;
use App\Policies\v1\StudentPolicy;
use App\Policies\v1\TeacherPolicy;
use App\Policies\v1\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/** Gates de rol y registro de las Policies por recurso (app/Policies/v1). */
class AuthorizationServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    protected array $policies = [
        AcademicYear::class => AcademicYearPolicy::class,
        Classroom::class => ClassroomPolicy::class,
        Course::class => CoursePolicy::class,
        Enrollment::class => EnrollmentPolicy::class,
        Student::class => StudentPolicy::class,
        Teacher::class => TeacherPolicy::class,
        User::class => UserPolicy::class,
    ];

    public function boot(): void
    {
        foreach ($this->policies as $model => $policy) {
            Gate::policy($model, $policy);
        }

        Gate::define('admin', fn (User $user) => $user->hasPermission('settings.manage'));
        Gate::define('staff', fn (User $user) => $user->isStaff());
        Gate::define('academic', fn (User $user) => $user->hasPermission('teaching.view'));
        Gate::define('family', fn (User $user) => $user->hasPermission('portal.view'));
    }
}
