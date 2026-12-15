<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applicants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->string('document', 20);
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->date('birth_date');
            $table->string('guardian_name', 150);
            $table->string('guardian_phone', 30);
            $table->string('guardian_email')->nullable();
            $table->string('address')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'document']);
        });
        Schema::create('admission_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('applicant_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->string('level', 20);
            $table->unsignedTinyInteger('grade');
            $table->string('status', 20)->default('draft');
            $table->text('notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('enrollment_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['school_id', 'applicant_id', 'academic_year_id'], 'admissions_school_applicant_year_unique');
            $table->index(['school_id', 'status']);
        });
        Schema::create('admission_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('admission_application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('criterion', 120);
            $table->decimal('score', 6, 2);
            $table->decimal('max_score', 6, 2);
            $table->string('note', 500)->nullable();
            $table->timestamps();
        });
        Schema::create('admission_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('admission_application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('kind', 50);
            $table->string('original_name');
            $table->string('path');
            $table->string('mime', 100);
            $table->string('status', 20)->default('pending');
            $table->string('review_note', 500)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        $now = now();
        foreach ([
            'admissions.view' => ['Ver admisiones', 'Admisión'],
            'admissions.manage' => ['Gestionar admisiones', 'Admisión'],
        ] as $key => [$name, $group]) {
            DB::table('permissions')->updateOrInsert(['key' => $key], ['name' => $name, 'group' => $group, 'created_at' => $now, 'updated_at' => $now]);
            $permissionId = DB::table('permissions')->where('key', $key)->value('id');
            foreach (DB::table('roles')->whereIn('slug', ['admin', 'secretaria'])->pluck('id') as $roleId) {
                DB::table('permission_role')->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]);
            }
        }
    }

    public function down(): void
    {
        $ids = DB::table('permissions')->whereIn('key', ['admissions.view', 'admissions.manage'])->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
        Schema::dropIfExists('admission_documents');
        Schema::dropIfExists('admission_evaluations');
        Schema::dropIfExists('admission_applications');
        Schema::dropIfExists('applicants');
    }
};
