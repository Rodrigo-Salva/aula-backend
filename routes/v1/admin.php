<?php

use App\Http\Controllers\API\v1\Academic\AcademicTermController;
use App\Http\Controllers\API\v1\Academic\AcademicYearController;
use App\Http\Controllers\API\v1\Academic\ClassroomController;
use App\Http\Controllers\API\v1\Academic\CourseController;
use App\Http\Controllers\API\v1\Admin\AuditController;
use App\Http\Controllers\API\v1\Admin\RoleController;
use App\Http\Controllers\API\v1\Admin\SettingController;
use App\Http\Controllers\API\v1\Admin\UserController;
use App\Http\Controllers\API\v1\Admission\AdmissionCatalogController;
use App\Http\Controllers\API\v1\Admission\AdmissionController;
use App\Http\Controllers\API\v1\Admission\AdmissionDocumentController;
use App\Http\Controllers\API\v1\Billing\AdvancedFinanceController;
use App\Http\Controllers\API\v1\Billing\BillingController;
use App\Http\Controllers\API\v1\Billing\BillingReportController;
use App\Http\Controllers\API\v1\Communication\AnnouncementController;
use App\Http\Controllers\API\v1\DashboardController;
use App\Http\Controllers\API\v1\Document\DocumentController;
use App\Http\Controllers\API\v1\Document\DocumentRequirementController;
use App\Http\Controllers\API\v1\Enrollment\EnrollmentController;
use App\Http\Controllers\API\v1\Enrollment\PromotionController;
use App\Http\Controllers\API\v1\Enrollment\TransferController;
use App\Http\Controllers\API\v1\Student\StudentController;
use App\Http\Controllers\API\v1\Student\StudentImportController;
use App\Http\Controllers\API\v1\Teaching\CompetencyController;
use App\Http\Controllers\API\v1\Teaching\LessonController;
use App\Http\Controllers\API\v1\Teaching\TeacherController;
use Illuminate\Support\Facades\Route;

/*
| Gestión del colegio (usuarios autenticados). Cada ruta exige su propio permiso, de modo que los
| roles personalizados funcionan sin depender de ser "administración". Prefijo: /api/v1
*/

Route::middleware('can:staff')->get('dashboard', DashboardController::class);

// Estudiantes (las escrituras las autoriza además StudentPolicy).
Route::middleware('permission:students.view')->group(function () {
    Route::apiResource('students', StudentController::class)->only(['index', 'show']);
});
Route::middleware('permission:students.manage')->group(function () {
    Route::apiResource('students', StudentController::class)->only(['store', 'update']);
});

// Matrículas.
Route::middleware('permission:enrollments.view')->group(function () {
    Route::get('enrollments/export', [EnrollmentController::class, 'export']);
    Route::get('enrollments/catalog', [EnrollmentController::class, 'catalog']);
    Route::apiResource('enrollments', EnrollmentController::class)->only(['index', 'show']);
});
Route::middleware('permission:enrollments.manage')->group(function () {
    Route::apiResource('enrollments', EnrollmentController::class)->only(['store']);
    Route::patch('enrollments/{enrollment}/status', [EnrollmentController::class, 'update']);
    Route::get('enrollments/{enrollment}/transfer-options', [TransferController::class, 'options']);
    Route::post('enrollments/{enrollment}/transfer', [TransferController::class, 'store']);
});
Route::middleware('permission:enrollments.promote')->group(function () {
    Route::get('promotions/preview', [PromotionController::class, 'preview']);
    Route::post('promotions', [PromotionController::class, 'store']);
});

// Finanzas.
Route::middleware('permission:billing.view')->group(function () {
    Route::get('billing', [BillingController::class, 'index']);
    Route::get('billing/{enrollment}', [BillingController::class, 'show']);
    Route::get('billing/{enrollment}/finance', [AdvancedFinanceController::class, 'show']);
    Route::get('billing-report', [BillingReportController::class, 'index']);
    Route::get('billing-report/export', [BillingReportController::class, 'export']);
});
Route::middleware('permission:billing.manage')->group(function () {
    Route::post('charges', [BillingController::class, 'store']);
    Route::post('charges/{charge}/payments', [BillingController::class, 'pay']);
    Route::patch('charges/{charge}/cancel', [BillingController::class, 'cancel']);
    Route::patch('payments/{payment}/void', [BillingController::class, 'void']);
    Route::post('financial-aids', [AdvancedFinanceController::class, 'storeAid']);
    Route::patch('financial-aids/{financialAid}/revoke', [AdvancedFinanceController::class, 'revokeAid']);
    Route::post('payment-agreements', [AdvancedFinanceController::class, 'storeAgreement']);
    Route::post('late-fees/apply', [AdvancedFinanceController::class, 'applyLateFees']);
});
Route::middleware('permission:billing.close')->group(function () {
    Route::post('cash-closing', [BillingReportController::class, 'close']);
    Route::patch('cash-closing/{closing}/reopen', [BillingReportController::class, 'reopen']);
});

Route::middleware('permission:documents.review')->patch('documents/{document}', [DocumentController::class, 'review']);

Route::middleware('permission:admissions.view')->group(function () {
    Route::get('admissions/catalog/years', [AdmissionCatalogController::class, 'years']);
    Route::get('admissions/catalog/classrooms', [AdmissionCatalogController::class, 'classrooms']);
    Route::get('admissions', [AdmissionController::class, 'index']);
    Route::get('admissions/{admission}', [AdmissionController::class, 'show']);
});
Route::middleware('permission:admissions.manage')->group(function () {
    Route::post('admissions', [AdmissionController::class, 'store']);
    Route::put('admissions/{admission}', [AdmissionController::class, 'update']);
    Route::patch('admissions/{admission}/status', [AdmissionController::class, 'status']);
    Route::post('admissions/{admission}/evaluations', [AdmissionController::class, 'evaluate']);
    Route::post('admissions/{admission}/documents', [AdmissionDocumentController::class, 'store']);
    Route::patch('admission-documents/{document}', [AdmissionDocumentController::class, 'review']);
    Route::get('admission-documents/{document}/download', [AdmissionDocumentController::class, 'download']);
    Route::post('admissions/{admission}/enroll', [AdmissionController::class, 'enroll']);
});
Route::middleware('permission:communications.manage')->group(function () {
    Route::post('announcements', [AnnouncementController::class, 'store']);
    Route::put('announcements/{announcement}', [AnnouncementController::class, 'update']);
    Route::post('announcements/{announcement}/publish', [AnnouncementController::class, 'publish']);
});

// Estructura académica.
Route::middleware('permission:academic.manage')->group(function () {
    Route::apiResource('years', AcademicYearController::class)->except('destroy');
    Route::get('years/{year}/terms', [AcademicTermController::class, 'index']);
    Route::put('terms/{term}/dates', [AcademicTermController::class, 'updateDates']);
    Route::put('terms/{term}/status', [AcademicTermController::class, 'status']);
    Route::put('years/{year}/requirements', [DocumentRequirementController::class, 'update']);
    Route::apiResource('classrooms', ClassroomController::class)->except('destroy');
    Route::apiResource('courses', CourseController::class)->except('destroy');
    Route::apiResource('teachers', TeacherController::class)->except('destroy');
    Route::post('lessons', [LessonController::class, 'store']);
    Route::delete('lessons/{lesson}', [LessonController::class, 'destroy']);
    Route::post('competencies', [CompetencyController::class, 'store']);
    Route::put('competencies/{competency}', [CompetencyController::class, 'update']);
    Route::delete('competencies/{competency}', [CompetencyController::class, 'destroy']);
});

// Cuentas (UserPolicy impide tocar cuentas con más permisos que los propios).
Route::middleware('permission:users.view')->group(function () {
    Route::apiResource('users', UserController::class)->only(['index', 'show']);
    Route::get('roles', [RoleController::class, 'index']);
});
Route::middleware('permission:users.manage')->group(function () {
    Route::apiResource('users', UserController::class)->only(['store', 'update']);
    Route::put('users/{user}/students', [UserController::class, 'students']);
});

Route::middleware('permission:audit.view')->get('audit', [AuditController::class, 'index']);

// Solo administración completa: definir roles equivale a repartir cualquier permiso.
Route::middleware('can:admin')->group(function () {
    Route::apiResource('roles', RoleController::class)->only(['store', 'update', 'destroy']);
    Route::put('users/{user}/roles', [RoleController::class, 'assign']);
    Route::get('students-import/template', [StudentImportController::class, 'template']);
    Route::post('students-import', [StudentImportController::class, 'store']);
    Route::get('settings', [SettingController::class, 'show']);
    Route::post('settings', [SettingController::class, 'update']);
});
