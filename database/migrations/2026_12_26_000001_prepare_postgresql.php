<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Ajustes propios de PostgreSQL. MySQL comparaba textos sin distinguir mayúsculas y aceptaba ids
 * explícitos sin desajustar el autoincremento; aquí hay que declararlo.
 */
return new class extends Migration
{
    /** Columnas con las que se identifica algo: "A@x.com" y "a@x.com" son la misma cuenta. */
    private const CASE_INSENSITIVE = [
        'users' => ['email'],
        'platform_admins' => ['email'],
        'password_reset_tokens' => ['email'],
        'students' => ['document'],
        'teachers' => ['document'],
        'applicants' => ['document'],
        'schools' => ['slug'],
        'roles' => ['slug'],
        'courses' => ['name'],
        'classrooms' => ['section'],
        'competencies' => ['code'],
        'charges' => ['concept'],
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }
        DB::statement('CREATE EXTENSION IF NOT EXISTS citext');
        DB::statement('CREATE EXTENSION IF NOT EXISTS unaccent');
        foreach (self::CASE_INSENSITIVE as $table => $columns) {
            foreach ($columns as $column) {
                DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} TYPE citext");
            }
        }
        // El colegio 1 se inserta con id explícito en una migración anterior.
        DB::statement("SELECT setval(pg_get_serial_sequence('schools', 'id'), (SELECT MAX(id) FROM schools))");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }
        foreach (self::CASE_INSENSITIVE as $table => $columns) {
            foreach ($columns as $column) {
                DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} TYPE varchar(255)");
            }
        }
    }
};
