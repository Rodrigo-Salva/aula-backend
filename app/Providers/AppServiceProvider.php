<?php

namespace App\Providers;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Models\AdmissionEvaluation;
use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\Applicant;
use App\Models\AssessmentCriterion;
use App\Models\Attendance;
use App\Models\CashClosing;
use App\Models\Charge;
use App\Models\ChargeAdjustment;
use App\Models\Classroom;
use App\Models\Competency;
use App\Models\CompetencyScore;
use App\Models\Course;
use App\Models\DocumentRequirement;
use App\Models\Enrollment;
use App\Models\EnrollmentTransfer;
use App\Models\FinancialAid;
use App\Models\Grade;
use App\Models\Lesson;
use App\Models\NotificationDelivery;
use App\Models\Payment;
use App\Models\PaymentAgreement;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\Teacher;
use App\Models\User;
use App\Observers\AuditObserver;
use App\Support\Tenancy\TenantContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TenantContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach ([User::class, Student::class, Applicant::class, AdmissionApplication::class, AdmissionEvaluation::class, AdmissionDocument::class, Announcement::class, AnnouncementRead::class, NotificationDelivery::class, AcademicYear::class, AcademicTerm::class, DocumentRequirement::class, Classroom::class, Course::class, Competency::class, AssessmentCriterion::class, CompetencyScore::class, Enrollment::class, FinancialAid::class, PaymentAgreement::class, Charge::class, ChargeAdjustment::class, Payment::class, CashClosing::class, StudentDocument::class, EnrollmentTransfer::class, Teacher::class, Lesson::class, Attendance::class, Grade::class, SchoolSetting::class] as $model) {
            $model::observe(AuditObserver::class);
        }
        // Un id no numérico es "no encontrado"; PostgreSQL fallaría al compararlo con un entero.
        foreach (['admission', 'announcement', 'charge', 'closing', 'competency', 'document', 'enrollment', 'financialAid', 'lesson', 'payment', 'school', 'student', 'term', 'token', 'user', 'year', 'role'] as $parameter) {
            Route::pattern($parameter, '[0-9]+');
        }
        // Límite general por usuario autenticado (o por IP si no hay sesión).
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)->by(
            implode(':', [app(TenantContext::class)->id() ?? 'central', $request->user()?->id ?: $request->ip()])
        ));
    }
}
