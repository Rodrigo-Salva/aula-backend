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
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach ([User::class, Student::class, AcademicYear::class, AcademicTerm::class, DocumentRequirement::class, Classroom::class, Course::class, Enrollment::class, Charge::class, Payment::class, CashClosing::class, StudentDocument::class, EnrollmentTransfer::class, Teacher::class, Lesson::class, Attendance::class, Grade::class, SchoolSetting::class] as $model) {
            $model::observe(AuditObserver::class);
        }
        // Límite general por usuario autenticado (o por IP si no hay sesión).
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)->by($request->user()?->id ?: $request->ip()));
    }
}
