<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CheckSchool extends Command
{
    protected $signature = 'school:check {--production : Comprobar también requisitos de publicación}';

    protected $description = 'Comprueba base de datos, migraciones, almacenamiento y configuración sin mostrar secretos';

    public function handle(): int
    {
        $checks = ['Clave de aplicación configurada' => filled(config('app.key'))];
        try {
            DB::connection()->getPdo();
            $checks['Conexión PostgreSQL'] = DB::connection()->getDriverName() === 'pgsql';
            $migrator = app('migrator');
            $pending = array_diff(array_keys($migrator->getMigrationFiles(database_path('migrations'))), $migrator->getRepository()->getRan());
            $checks['Migraciones al día'] = count($pending) === 0;
            $checks['Administrador activo'] = User::where('role', 'admin')->where('active', true)->exists();
        } catch (\Throwable) {
            $checks['Base de datos y esquema disponibles'] = false;
        }
        $checks['Almacenamiento escribible'] = is_writable(storage_path('app/private')) && is_writable(storage_path('framework')) && is_writable(base_path('bootstrap/cache'));
        if ($this->option('production')) {
            $checks['Entorno de producción'] = app()->environment('production');
            $checks['Depuración desactivada'] = ! config('app.debug');
            $checks['URL pública HTTPS'] = str_starts_with(config('app.url'), 'https://');
            $checks['Frontend HTTPS configurado (FRONTEND_URL)'] = str_starts_with((string) config('app.frontend_url'), 'https://');
            $checks['CORS limitado al frontend'] = config('cors.allowed_origins') !== [] && ! in_array('*', config('cors.allowed_origins'), true);
            $checks['Correo de salida configurado'] = ! in_array(config('mail.default'), ['log', 'array'], true) && filled(config('mail.from.address'));
            $checks['Cuenta de base sin superusuario'] = ! in_array(config('database.connections.'.config('database.default').'.username'), ['root', 'postgres'], true);
            $checks['Cola asíncrona configurada'] = ! in_array(config('queue.default'), ['sync', 'null'], true);
            $backupKey = base64_decode((string) config('backup.encryption_key'), true);
            $checks['Respaldos cifrados configurados'] = $backupKey !== false && strlen($backupKey) === 32;
        }
        foreach ($checks as $label => $ok) {
            $this->line(($ok ? 'OK   ' : 'FALTA ').$label);
        }

        return in_array(false, $checks, true) ? self::FAILURE : self::SUCCESS;
    }
}
