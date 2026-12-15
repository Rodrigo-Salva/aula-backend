<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $permissions = [
        'settings.manage' => ['Configuración', 'Administración'],
        'users.view' => ['Ver usuarios', 'Administración'],
        'users.manage' => ['Gestionar usuarios', 'Administración'],
        'audit.view' => ['Ver auditoría', 'Administración'],
        'students.view' => ['Ver estudiantes', 'Estudiantes'],
        'students.manage' => ['Gestionar estudiantes', 'Estudiantes'],
        'enrollments.view' => ['Ver matrículas', 'Matrículas'],
        'enrollments.manage' => ['Gestionar matrículas', 'Matrículas'],
        'enrollments.promote' => ['Promover estudiantes', 'Matrículas'],
        'billing.view' => ['Ver finanzas', 'Finanzas'],
        'billing.manage' => ['Gestionar cobros', 'Finanzas'],
        'billing.close' => ['Cerrar caja', 'Finanzas'],
        'academic.view' => ['Ver gestión académica', 'Académico'],
        'academic.manage' => ['Gestionar estructura académica', 'Académico'],
        'teaching.view' => ['Ver asistencia y notas', 'Enseñanza'],
        'teaching.manage' => ['Registrar asistencia y notas', 'Enseñanza'],
        'documents.view' => ['Ver documentos', 'Documentos'],
        'documents.review' => ['Revisar documentos', 'Documentos'],
        'portal.view' => ['Usar portal familiar', 'Portal'],
    ];

    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('slug', 80);
            $table->boolean('is_system')->default(false);
            $table->timestamps();
            $table->unique(['school_id', 'slug']);
        });
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->string('name', 100);
            $table->string('group', 80);
            $table->timestamps();
        });
        Schema::create('permission_role', function (Blueprint $table) {
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->primary(['permission_id', 'role_id']);
        });
        Schema::create('role_user', function (Blueprint $table) {
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['role_id', 'user_id']);
            $table->index(['school_id', 'user_id']);
        });

        $now = now();
        foreach ($this->permissions as $key => [$name, $group]) {
            DB::table('permissions')->insert(compact('key', 'name', 'group') + ['created_at' => $now, 'updated_at' => $now]);
        }
        $permissionIds = DB::table('permissions')->pluck('id', 'key');
        $templates = [
            'admin' => array_keys($this->permissions),
            'secretaria' => ['students.view', 'students.manage', 'enrollments.view', 'enrollments.manage', 'billing.view', 'billing.manage', 'academic.view', 'teaching.view', 'teaching.manage', 'documents.view', 'documents.review'],
            'docente' => ['academic.view', 'teaching.view', 'teaching.manage'],
            'apoderado' => ['portal.view', 'documents.view'],
        ];
        $names = ['admin' => 'Administrador', 'secretaria' => 'Secretaría', 'docente' => 'Docente', 'apoderado' => 'Apoderado'];

        foreach (DB::table('schools')->pluck('id') as $schoolId) {
            foreach ($templates as $slug => $keys) {
                $roleId = DB::table('roles')->insertGetId([
                    'school_id' => $schoolId, 'name' => $names[$slug], 'slug' => $slug,
                    'is_system' => true, 'created_at' => $now, 'updated_at' => $now,
                ]);
                foreach ($keys as $key) {
                    DB::table('permission_role')->insert(['permission_id' => $permissionIds[$key], 'role_id' => $roleId]);
                }
                foreach (DB::table('users')->where('school_id', $schoolId)->where('role', $slug)->pluck('id') as $userId) {
                    DB::table('role_user')->insert(['school_id' => $schoolId, 'role_id' => $roleId, 'user_id' => $userId]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
