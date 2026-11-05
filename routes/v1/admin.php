<?php

use App\Http\Controllers\API\v1\Academic\AcademicTermController;
use App\Http\Controllers\API\v1\Academic\AcademicYearController;
use App\Http\Controllers\API\v1\Academic\ClassroomController;
use App\Http\Controllers\API\v1\Academic\CourseController;
use App\Http\Controllers\API\v1\Admin\AuditController;
use App\Http\Controllers\API\v1\Admin\SettingController;
use App\Http\Controllers\API\v1\Admin\UserController;
use App\Http\Controllers\API\v1\Billing\BillingController;
use App\Http\Controllers\API\v1\Billing\BillingReportController;
use App\Http\Controllers\API\v1\DashboardController;
use App\Http\Controllers\API\v1\Document\DocumentController;
use App\Http\Controllers\API\v1\Document\DocumentRequirementController;
use App\Http\Controllers\API\v1\Enrollment\EnrollmentController;
use App\Http\Controllers\API\v1\Enrollment\PromotionController;
use App\Http\Controllers\API\v1\Enrollment\TransferController;
use App\Http\Controllers\API\v1\Student\StudentController;
use App\Http\Controllers\API\v1\Student\StudentImportController;
use App\Http\Controllers\API\v1\Teaching\LessonController;
use App\Http\Controllers\API\v1\Teaching\TeacherController;
use Illuminate\Support\Facades\Route;

/*
| Administración y secretaría (ya autenticadas y con `can:staff`). Prefijo: /api/v1
*/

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
