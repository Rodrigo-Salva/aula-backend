<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 50);
            $t->string('subject_type', 100);
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->json('before')->nullable();
            $t->json('after')->nullable();
            $t->timestamp('created_at');
            $t->index(['subject_type', 'subject_id']);
        });
        Schema::create('guardian_student', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->primary(['user_id', 'student_id']);
        });
        Schema::create('charges', function (Blueprint $t) {
            $t->id();
            $t->foreignId('enrollment_id')->constrained()->restrictOnDelete();
            $t->string('concept', 100);
            $t->date('due_on');
            $t->unsignedInteger('amount_cents');
            $t->timestamp('cancelled_at')->nullable();
            $t->string('cancellation_reason', 500)->nullable();
            $t->timestamps();
            $t->unique(['enrollment_id', 'concept', 'due_on']);
        });
        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('charge_id')->constrained()->restrictOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->uuid('request_id')->unique();
            $t->unsignedInteger('amount_cents');
            $t->date('paid_on');
            $t->string('method', 30);
            $t->string('reference', 120)->nullable();
            $t->timestamp('voided_at')->nullable();
            $t->string('void_reason', 500)->nullable();
            $t->timestamps();
        });
        Schema::create('student_documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_id')->constrained()->restrictOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('kind', 30);
            $t->string('original_name');
            $t->string('path');
            $t->string('mime', 100);
            $t->string('status', 20)->default('pending');
            $t->string('review_note', 500)->nullable();
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->timestamps();
        });
        Schema::create('enrollment_transfers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('enrollment_id')->constrained()->restrictOnDelete();
            $t->foreignId('from_classroom_id')->constrained('classrooms')->restrictOnDelete();
            $t->foreignId('to_classroom_id')->constrained('classrooms')->restrictOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('reason', 500);
            $t->timestamps();
        });
        Schema::create('teachers', function (Blueprint $t) {
            $t->id();
            $t->string('document', 20)->unique();
            $t->string('name', 150);
            $t->string('email')->nullable();
            $t->string('phone', 30)->nullable();
            $t->string('specialty', 150)->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::create('lessons', function (Blueprint $t) {
            $t->id();
            $t->foreignId('classroom_id')->constrained()->restrictOnDelete();
            $t->foreignId('course_id')->constrained()->restrictOnDelete();
            $t->foreignId('teacher_id')->constrained()->restrictOnDelete();
            $t->unsignedTinyInteger('weekday');
            $t->time('starts_at');
            $t->time('ends_at');
            $t->timestamps();
        });
        Schema::create('attendances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('enrollment_id')->constrained()->restrictOnDelete();
            $t->foreignId('classroom_id')->constrained()->restrictOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->date('on_date');
            $t->string('status', 20);
            $t->string('note', 500)->nullable();
            $t->timestamps();
            $t->unique(['enrollment_id', 'on_date']);
        });
        Schema::create('grades', function (Blueprint $t) {
            $t->id();
            $t->foreignId('enrollment_id')->constrained()->restrictOnDelete();
            $t->foreignId('course_id')->constrained()->restrictOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->unsignedTinyInteger('term');
            $t->string('mark', 2);
            $t->string('comment', 500)->nullable();
            $t->timestamps();
            $t->unique(['enrollment_id', 'course_id', 'term']);
        });
        Schema::create('school_settings', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100)->default('Colegio');
            $t->string('address')->nullable();
            $t->string('phone', 30)->nullable();
            $t->string('accent', 7)->default('#25765b');
            $t->string('logo_path')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['school_settings', 'grades', 'attendances', 'lessons', 'teachers', 'enrollment_transfers', 'student_documents', 'payments', 'charges', 'guardian_student', 'audit_logs'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
