<?php

use App\Http\Controllers\API\v1\Academic\AcademicTermController;
use App\Http\Controllers\API\v1\Academic\AcademicYearController;
use App\Http\Controllers\API\v1\Academic\ClassroomController;
use App\Http\Controllers\API\v1\Academic\CourseController;
use App\Http\Controllers\API\v1\Admin\AuditController;
use App\Http\Controllers\API\v1\Admin\SettingController;
use App\Http\Controllers\API\v1\Admin\UserController;
use App\Http\Controllers\API\v1\Authentication\AuthController;
use App\Http\Controllers\API\v1\Authentication\PasswordResetController;
use App\Http\Controllers\API\v1\Billing\BillingController;
use App\Http\Controllers\API\v1\Billing\BillingReportController;
use App\Http\Controllers\API\v1\DashboardController;
use App\Http\Controllers\API\v1\Document\DocumentController;
use App\Http\Controllers\API\v1\Document\DocumentRequirementController;
use App\Http\Controllers\API\v1\Enrollment\EnrollmentController;
use App\Http\Controllers\API\v1\Enrollment\PromotionController;
use App\Http\Controllers\API\v1\Enrollment\TransferController;
use App\Http\Controllers\API\v1\Portal\PortalController;
use App\Http\Controllers\API\v1\Student\StudentController;
use App\Http\Controllers\API\v1\Student\StudentImportController;
use App\Http\Controllers\API\v1\Teaching\AttendanceController;
use App\Http\Controllers\API\v1\Teaching\GradeController;
use App\Http\Controllers\API\v1\Teaching\LessonController;
use App\Http\Controllers\API\v1\Teaching\TeacherController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Públicas: identidad del colegio (para la pantalla de ingreso) y autenticación.
    Route::get('school', [SettingController::class, 'branding']);
    Route::get('school/logo', [SettingController::class, 'logo']);
    Route::prefix('auth')->middleware('throttle:5,1')->group(function () {
        Route::post('login', [AuthController::class, 'login']);
        Route::post('forgot-password', [PasswordResetController::class, 'email']);
        Route::post('reset-password', [PasswordResetController::class, 'update']);
    });

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::prefix('auth')->group(function () {
            Route::get('me', [AuthController::class, 'me']);
            Route::post('logout', [AuthController::class, 'logout']);
            Route::put('password', [AuthController::class, 'updatePassword']);
        });

        // Cualquier usuario autenticado; cada recurso se autoriza con su Policy.
        Route::get('students/{student}/documents', [DocumentController::class, 'index']);
        Route::post('students/{student}/documents', [DocumentController::class, 'store']);
        Route::get('documents/{document}/download', [DocumentController::class, 'download']);
        Route::get('payments/{payment}/receipt', [BillingController::class, 'receipt']);
        Route::get('enrollments/{enrollment}/report-card', [GradeController::class, 'report']);

        Route::middleware('can:family')->prefix('portal')->group(function () {
            Route::get('students', [PortalController::class, 'index']);
            Route::get('students/{student}', [PortalController::class, 'show']);
        });

        // Administración, secretaría y docentes.
        Route::middleware('can:academic')->group(function () {
            Route::get('attendance', [AttendanceController::class, 'index']);
            Route::post('attendance', [AttendanceController::class, 'store']);
            Route::get('grades', [GradeController::class, 'index']);
            Route::post('grades', [GradeController::class, 'store']);
            Route::get('lessons', [LessonController::class, 'index']);
        });

        // Administración y secretaría.
        Route::middleware('can:staff')->group(function () {
            Route::get('dashboard', DashboardController::class);
            Route::apiResource('students', StudentController::class)->except('destroy');
            Route::get('enrollments/export', [EnrollmentController::class, 'export']);
            Route::apiResource('enrollments', EnrollmentController::class)->except(['update', 'destroy']);
            Route::patch('enrollments/{enrollment}/status', [EnrollmentController::class, 'update']);
            Route::get('enrollments/{enrollment}/transfer-options', [TransferController::class, 'options']);
            Route::post('enrollments/{enrollment}/transfer', [TransferController::class, 'store']);
            Route::get('billing', [BillingController::class, 'index']);
            Route::get('billing/{enrollment}', [BillingController::class, 'show']);
            Route::get('billing-report', [BillingReportController::class, 'index']);
            Route::get('billing-report/export', [BillingReportController::class, 'export']);
            Route::post('charges', [BillingController::class, 'store']);
            Route::post('charges/{charge}/payments', [BillingController::class, 'pay']);
            Route::patch('charges/{charge}/cancel', [BillingController::class, 'cancel']);
            Route::patch('payments/{payment}/void', [BillingController::class, 'void']);
            Route::patch('documents/{document}', [DocumentController::class, 'review']);

            // Solo administración.
            Route::middleware('can:admin')->group(function () {
                Route::apiResource('years', AcademicYearController::class)->except('destroy');
                Route::get('years/{year}/terms', [AcademicTermController::class, 'index']);
                Route::put('terms/{term}/dates', [AcademicTermController::class, 'updateDates']);
                Route::put('terms/{term}/status', [AcademicTermController::class, 'status']);
                Route::put('years/{year}/requirements', [DocumentRequirementController::class, 'update']);
                Route::get('promotions/preview', [PromotionController::class, 'preview']);
                Route::post('promotions', [PromotionController::class, 'store']);
                Route::get('students-import/template', [StudentImportController::class, 'template']);
                Route::post('students-import', [StudentImportController::class, 'store']);
                Route::post('cash-closing', [BillingReportController::class, 'close']);
                Route::patch('cash-closing/{closing}/reopen', [BillingReportController::class, 'reopen']);
                Route::apiResource('classrooms', ClassroomController::class)->except('destroy');
                Route::apiResource('courses', CourseController::class)->except('destroy');
                Route::apiResource('teachers', TeacherController::class)->except('destroy');
                Route::apiResource('users', UserController::class)->except('destroy');
                Route::put('users/{user}/students', [UserController::class, 'students']);
                Route::post('lessons', [LessonController::class, 'store']);
                Route::delete('lessons/{lesson}', [LessonController::class, 'destroy']);
                Route::get('audit', [AuditController::class, 'index']);
                Route::get('settings', [SettingController::class, 'show']);
                Route::post('settings', [SettingController::class, 'update']);
            });
        });
    });
});
