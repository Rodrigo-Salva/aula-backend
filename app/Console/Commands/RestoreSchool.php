<?php

namespace App\Console\Commands;

use App\Services\SchoolBackup;
use Illuminate\Console\Command;

class RestoreSchool extends Command
{
    protected $signature = 'school:restore {directory : Directorio de un respaldo propio} {--database= : Nombre nuevo para la base restaurada}';

    protected $description = 'Restaura un respaldo en una base nueva; conserva la base y los archivos activos';

    public function handle(SchoolBackup $backup): int
    {
        try {
            $uploads = $backup->restore($this->argument('directory'), (string) $this->option('database'));
            $this->info('Base restaurada y cantidades de registros verificadas: '.$this->option('database'));
            $this->info('Adjuntos restaurados y verificados: '.$uploads);

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            $this->warn('Si la importación comenzó, el destino puede contener datos parciales. La base activa no se reemplaza.');

            return self::FAILURE;
        }
    }
}
