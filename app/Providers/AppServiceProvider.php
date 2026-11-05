<?php

namespace App\Providers;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\CashClosing;
use App\Models\Charge;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\DocumentRequirement;
use App\Models\Enrollment;
use App\Models\EnrollmentTransfer;
use App\Models\Grade;
use App\Models\Lesson;
use App\Models\Payment;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\Teacher;
use App\Models\User;
use App\Observers\AuditObserver;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('admin', fn (User $user) => $user->role === 'admin');
        Gate::define('staff', fn (User $user) => in_array($user->role, ['admin', 'secretaria'], true));
        Gate::define('academic', fn (User $user) => in_array($user->role, ['admin', 'secretaria', 'docente'], true));
        Gate::define('family', fn (User $user) => $user->role === 'apoderado');
        Gate::define('read-student', fn (User $user, Student $student) => in_array($user->role, ['admin', 'secretaria'], true) || ($user->role === 'apoderado' && $user->students()->whereKey($student->id)->exists()));
        foreach ([User::class, Student::class, AcademicYear::class, AcademicTerm::class, DocumentRequirement::class, Classroom::class, Course::class, Enrollment::class, Charge::class, Payment::class, CashClosing::class, StudentDocument::class, EnrollmentTransfer::class, Teacher::class, Lesson::class, Attendance::class, Grade::class, SchoolSetting::class] as $model) {
            $model::observe(AuditObserver::class);
        }
        View::composer('*', function ($view) {
            if (! request()->attributes->has('aula.school')) {
                request()->attributes->set('aula.school', Schema::hasTable('school_settings') ? SchoolSetting::find(1) : null);
            }
            $view->with('school', request()->attributes->get('aula.school'));
        });
        Paginator::defaultView('pagination');
    }
}
