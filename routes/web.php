<?php

use App\Http\Controllers\AcademicTermController;
use App\Http\Controllers\AcademicYearController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\BillingReportController;
use App\Http\Controllers\ClassroomController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DocumentRequirementController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\LessonController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentImportController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\TransferController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureActiveUser;
use Illuminate\Support\Facades\Route;

Route::get('/school-logo', [SettingController::class, 'logo'])->name('school.logo');

Route::middleware('guest')->group(function () {
    Route::get('/recuperar-contrasena', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/recuperar-contrasena', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/restablecer-contrasena/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/restablecer-contrasena', [PasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.reset.store');
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
});
Route::middleware(['auth', EnsureActiveUser::class, 'auth.session'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/mi-cuenta', [AuthController::class, 'password'])->name('password.edit');
    Route::put('/mi-cuenta', [AuthController::class, 'updatePassword'])->name('password.update');
    Route::get('/portal', [PortalController::class, 'index'])->middleware('can:family')->name('portal.index');
    Route::get('/portal/students/{student}', [PortalController::class, 'show'])->middleware('can:family')->name('portal.show');
    Route::get('/students/{student}/documents', [DocumentController::class, 'index'])->name('documents.index');
    Route::post('/students/{student}/documents', [DocumentController::class, 'store'])->name('documents.store');
    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
    Route::get('/payments/{payment}/receipt', [BillingController::class, 'receipt'])->name('payments.receipt');
    Route::get('/enrollments/{enrollment}/report', [GradeController::class, 'report'])->name('grades.report');
    Route::middleware('can:academic')->group(function () {
        Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/attendance', [AttendanceController::class, 'store'])->name('attendance.store');
        Route::get('/grades', [GradeController::class, 'index'])->name('grades.index');
        Route::post('/grades', [GradeController::class, 'store'])->name('grades.store');
        Route::get('/lessons', [LessonController::class, 'index'])->name('lessons.index');
    });
    Route::middleware('can:staff')->group(function () {
        Route::resource('students', StudentController::class)->except(['show', 'destroy']);
        Route::get('/enrollments/export', [EnrollmentController::class, 'export'])->name('enrollments.export');
        Route::resource('enrollments', EnrollmentController::class)->except(['edit', 'destroy']);
        Route::get('/enrollments/{enrollment}/transfer', [TransferController::class, 'create'])->name('transfers.create');
        Route::post('/enrollments/{enrollment}/transfer', [TransferController::class, 'store'])->name('transfers.store');
        Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
        Route::get('/billing-report', [BillingReportController::class, 'index'])->name('billing.report');
        Route::get('/billing-report/export', [BillingReportController::class, 'export'])->name('billing.report.export');
        Route::get('/billing/{enrollment}', [BillingController::class, 'show'])->name('billing.show');
        Route::post('/charges', [BillingController::class, 'store'])->name('charges.store');
        Route::post('/charges/{charge}/payments', [BillingController::class, 'pay'])->name('payments.store');
        Route::patch('/charges/{charge}/cancel', [BillingController::class, 'cancel'])->name('charges.cancel');
        Route::patch('/payments/{payment}/void', [BillingController::class, 'void'])->name('payments.void');
        Route::patch('/documents/{document}', [DocumentController::class, 'review'])->name('documents.review');
        Route::middleware('can:admin')->group(function () {
            Route::resource('years', AcademicYearController::class)->except(['show', 'destroy']);
            Route::get('/promotions', [PromotionController::class, 'index'])->name('promotions.index');
            Route::post('/promotions', [PromotionController::class, 'store'])->name('promotions.store');
            Route::get('/students-import', [StudentImportController::class, 'create'])->name('students.import');
            Route::post('/students-import', [StudentImportController::class, 'store'])->name('students.import.store');
            Route::get('/students-import/template', [StudentImportController::class, 'template'])->name('students.import.template');
            Route::get('/years/{year}/terms', [AcademicTermController::class, 'index'])->name('terms.index');
            Route::put('/terms/{term}/dates', [AcademicTermController::class, 'updateDates'])->name('terms.dates');
            Route::put('/terms/{term}/status', [AcademicTermController::class, 'status'])->name('terms.status');
            Route::put('/years/{year}/requirements', [DocumentRequirementController::class, 'update'])->name('requirements.update');
            Route::post('/cash-closing', [BillingReportController::class, 'close'])->name('cash.close');
            Route::patch('/cash-closing/{closing}/reopen', [BillingReportController::class, 'reopen'])->name('cash.reopen');
            Route::resource('classrooms', ClassroomController::class)->except(['show', 'destroy']);
            Route::resource('courses', CourseController::class)->except(['show', 'destroy']);
            Route::resource('users', UserController::class)->only(['index', 'store', 'edit', 'update']);
            Route::put('/users/{user}/students', [UserController::class, 'students'])->name('users.students');
            Route::resource('teachers', TeacherController::class)->except(['show', 'destroy']);
            Route::post('/lessons', [LessonController::class, 'store'])->name('lessons.store');
            Route::delete('/lessons/{lesson}', [LessonController::class, 'destroy'])->name('lessons.destroy');
            Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');
            Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
            Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
        });
    });
});
