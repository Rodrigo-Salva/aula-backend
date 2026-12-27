<?php

namespace App\Console\Commands;

use App\Services\SchoolBackup;
use Illuminate\Console\Command;

class BackupSchool extends Command
{
    protected $signature = 'school:backup';

    protected $description = 'Respalda PostgreSQL y los documentos del colegio con checksums';

    public function handle(SchoolBackup $backup): int
    {
        try {
            $path = $backup->create();
            $backup->verify($path);
            $this->info('Respaldo verificado: '.$path);

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}
