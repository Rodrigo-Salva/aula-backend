<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /** @var list<string> */
    private array $tenantTables = [
        'users', 'students', 'academic_years', 'classrooms', 'courses', 'classroom_course',
        'enrollments', 'audit_logs', 'guardian_student', 'charges', 'payments',
        'student_documents', 'enrollment_transfers', 'teachers', 'lessons', 'attendances',
        'grades', 'school_settings', 'academic_terms', 'document_requirements', 'cash_closings',
    ];

    public function up(): void
    {
        Schema::create('schools', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('slug', 80)->unique();
            $table->string('status', 20)->default('active');
            $table->string('timezone', 60)->default('America/Lima');
            $table->char('currency', 3)->default('PEN');
            $table->string('locale', 10)->default('es-PE');
            $table->string('accent', 7)->default('#176b52');
            $table->string('logo_path')->nullable();
            $table->json('limits')->nullable();
            $table->timestamps();
        });

        $settings = DB::table('school_settings')->orderBy('id')->first();
        DB::table('schools')->insert([
            'id' => 1,
            'name' => $settings?->name ?: 'Colegio Demo',
            'slug' => Str::slug((string) config('tenancy.default_school_slug')) ?: 'demo',
            'status' => 'active',
            'timezone' => 'America/Lima',
            'currency' => 'PEN',
            'locale' => 'es-PE',
            'accent' => $settings?->accent ?: '#176b52',
            'logo_path' => $settings?->logo_path,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::table('users', fn (Blueprint $table) => $table->dropUnique('users_email_unique'));
        Schema::table('students', fn (Blueprint $table) => $table->dropUnique('students_document_unique'));
        Schema::table('academic_years', fn (Blueprint $table) => $table->dropUnique('academic_years_name_unique'));
        Schema::table('courses', fn (Blueprint $table) => $table->dropUnique('courses_name_unique'));
        Schema::table('teachers', fn (Blueprint $table) => $table->dropUnique('teachers_document_unique'));
        Schema::table('cash_closings', fn (Blueprint $table) => $table->dropUnique('cash_closings_closed_on_unique'));

        foreach ($this->tenantTables as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->foreignId('school_id')->default(1)->index()->constrained('schools')->restrictOnDelete();
            });
        }

        Schema::table('users', fn (Blueprint $table) => $table->unique(['school_id', 'email']));
        Schema::table('students', fn (Blueprint $table) => $table->unique(['school_id', 'document']));
        Schema::table('academic_years', fn (Blueprint $table) => $table->unique(['school_id', 'name']));
        Schema::table('courses', fn (Blueprint $table) => $table->unique(['school_id', 'name']));
        Schema::table('teachers', fn (Blueprint $table) => $table->unique(['school_id', 'document']));
        Schema::table('cash_closings', fn (Blueprint $table) => $table->unique(['school_id', 'closed_on']));
        Schema::table('school_settings', fn (Blueprint $table) => $table->unique('school_id'));
    }

    public function down(): void
    {
        Schema::table('school_settings', fn (Blueprint $table) => $table->dropUnique(['school_id']));
        Schema::table('cash_closings', fn (Blueprint $table) => $table->dropUnique(['school_id', 'closed_on']));
        Schema::table('teachers', fn (Blueprint $table) => $table->dropUnique(['school_id', 'document']));
        Schema::table('courses', fn (Blueprint $table) => $table->dropUnique(['school_id', 'name']));
        Schema::table('academic_years', fn (Blueprint $table) => $table->dropUnique(['school_id', 'name']));
        Schema::table('students', fn (Blueprint $table) => $table->dropUnique(['school_id', 'document']));
        Schema::table('users', fn (Blueprint $table) => $table->dropUnique(['school_id', 'email']));

        foreach (array_reverse($this->tenantTables) as $tableName) {
            Schema::table($tableName, fn (Blueprint $table) => $table->dropConstrainedForeignId('school_id'));
        }

        Schema::table('users', fn (Blueprint $table) => $table->unique('email'));
        Schema::table('students', fn (Blueprint $table) => $table->unique('document'));
        Schema::table('academic_years', fn (Blueprint $table) => $table->unique('name'));
        Schema::table('courses', fn (Blueprint $table) => $table->unique('name'));
        Schema::table('teachers', fn (Blueprint $table) => $table->unique('document'));
        Schema::table('cash_closings', fn (Blueprint $table) => $table->unique('closed_on'));
        Schema::dropIfExists('schools');
    }
};
