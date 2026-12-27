<?php

use App\Http\Controllers\API\v1\Admin\SettingController;
use App\Http\Controllers\API\v1\Authentication\AuthController;
use App\Http\Controllers\API\v1\Authentication\PasswordResetController;
use App\Http\Controllers\API\v1\Billing\BillingController;
use App\Http\Controllers\API\v1\Communication\AnnouncementController;
use App\Http\Controllers\API\v1\Document\AcademicPdfController;
use App\Http\Controllers\API\v1\Document\DocumentController;
use App\Http\Controllers\API\v1\Portal\PortalController;
use App\Http\Controllers\API\v1\Teaching\AttendanceController;
use App\Http\Controllers\API\v1\Teaching\CompetencyController;
use App\Http\Controllers\API\v1\Teaching\CompetencyGradeController;
use App\Http\Controllers\API\v1\Teaching\GradeController;
use App\Http\Controllers\API\v1\Teaching\LessonController;
use Illuminate\Support\Facades\Route;

/*
| Públicas y de cualquier usuario autenticado. Prefijo: /api/v1
*/

// Identidad del colegio (para la pantalla de ingreso) y autenticación.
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
        Route::get('sessions', [AuthController::class, 'sessions']);
        Route::delete('sessions/{token}', [AuthController::class, 'revokeSession'])->whereNumber('token');
        Route::delete('sessions', [AuthController::class, 'revokeOtherSessions']);
        Route::middleware('throttle:6,1')->group(function () {
            Route::post('two-factor/setup', [AuthController::class, 'setupTwoFactor']);
            Route::post('two-factor/confirm', [AuthController::class, 'confirmTwoFactor']);
            Route::delete('two-factor', [AuthController::class, 'disableTwoFactor']);
            Route::put('password', [AuthController::class, 'updatePassword']);
        });
        Route::post('logout', [AuthController::class, 'logout']);
    });

    // Cada recurso se autoriza con su Policy (StudentPolicy::view para familias).
    Route::get('students/{student}/documents', [DocumentController::class, 'index']);
    Route::post('students/{student}/documents', [DocumentController::class, 'store']);
    Route::get('documents/{document}/download', [DocumentController::class, 'download']);
    Route::get('payments/{payment}/receipt', [BillingController::class, 'receipt']);
    Route::get('payments/{payment}/receipt.pdf', [AcademicPdfController::class, 'receipt']);
    Route::get('enrollments/{enrollment}/statement.pdf', [AcademicPdfController::class, 'statement']);
    Route::get('enrollments/{enrollment}/certificate.pdf', [AcademicPdfController::class, 'certificate']);
    Route::get('enrollments/{enrollment}/report-card.pdf', [AcademicPdfController::class, 'reportCard']);
    Route::middleware('permission:communications.view')->group(function () {
        Route::get('announcements/catalog/classrooms', [AnnouncementController::class, 'classrooms']);
        Route::get('announcements', [AnnouncementController::class, 'index']);
        Route::post('announcements/{announcement}/read', [AnnouncementController::class, 'read']);
    });
    Route::get('enrollments/{enrollment}/report-card', [GradeController::class, 'report']);

    // Portal de apoderados.
    Route::middleware('can:family')->prefix('portal')->group(function () {
        Route::get('students', [PortalController::class, 'index']);
        Route::get('students/{student}', [PortalController::class, 'show']);
    });

    // Administración, secretaría y docentes.
    Route::middleware('can:academic')->group(function () {
        Route::get('attendance', [AttendanceController::class, 'index']);
        Route::middleware('permission:teaching.manage')->post('attendance', [AttendanceController::class, 'store']);
        Route::get('grades', [GradeController::class, 'index']);
        Route::middleware('permission:teaching.manage')->post('grades', [GradeController::class, 'store']);
        Route::get('competencies', [CompetencyController::class, 'index']);
        Route::get('competency-grades', [CompetencyGradeController::class, 'index']);
        Route::middleware('permission:teaching.manage')->post('competency-grades', [CompetencyGradeController::class, 'store']);
        Route::get('lessons', [LessonController::class, 'index']);
    });
});
