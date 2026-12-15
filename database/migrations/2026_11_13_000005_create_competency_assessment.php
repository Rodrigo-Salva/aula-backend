<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('competencies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('code', 30);
            $table->string('name', 180);
            $table->string('description', 500)->nullable();
            $table->decimal('weight', 6, 2)->default(1);
            $table->unsignedSmallInteger('position')->default(1);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['school_id', 'academic_year_id', 'course_id', 'code'], 'competencies_school_year_course_code_unique');
        });
        Schema::create('assessment_criteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('competency_id')->constrained()->cascadeOnDelete();
            $table->string('name', 220);
            $table->string('description', 500)->nullable();
            $table->unsignedSmallInteger('position')->default(1);
            $table->timestamps();
        });
        Schema::create('competency_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('competency_id')->constrained()->restrictOnDelete();
            $table->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('term');
            $table->string('mark', 2);
            $table->string('feedback', 500)->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'competency_id', 'enrollment_id', 'term'], 'competency_scores_scope_unique');
            $table->index(['school_id', 'enrollment_id', 'term'], 'competency_scores_report_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('competency_scores');
        Schema::dropIfExists('assessment_criteria');
        Schema::dropIfExists('competencies');
    }
};
