<?php

namespace App\Services;

use App\Models\SchoolSetting;
use App\Models\StudentDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;

class SchoolBackup
{
    private function connection(): array
    {
        $config = DB::connection()->getConfig();
        if ($config['driver'] !== 'mysql') {
            throw new RuntimeException('Esta herramienta requiere MySQL.');
        }
        if (! empty($config['read']) || ! empty($config['write'])) {
            throw new RuntimeException('Usa una conexión MySQL única para respaldar y restaurar.');
        }

        return $config;
    }

    private function client(string $binary, array $arguments, $input = null): void
    {
        $config = $this->connection();
        $connection = ! empty($config['unix_socket'])
            ? ['--socket='.$config['unix_socket']]
            : ['--protocol=TCP', '--host='.$config['host'], '--port='.$config['port']];
        $sslCa = $config['options'][\PDO::MYSQL_ATTR_SSL_CA] ?? null;
        if ($sslCa) {
            $connection = array_merge($connection, ['--ssl-ca='.$sslCa, '--ssl-mode=VERIFY_IDENTITY']);
        }
        // Password is passed only to the child environment, never as a command-line argument.
        $process = new Process(array_merge([$binary, '--no-defaults'], $connection, ['--user='.$config['username'], '--default-character-set=utf8mb4'], $arguments), null, ['MYSQL_PWD' => $config['password']], $input, config('backup.timeout'));
        $process->run();
        if (! $process->isSuccessful()) {
            throw new RuntimeException('Falló el cliente MySQL: '.trim($process->getErrorOutput()));
        }
    }

    public function create(): string
    {
        $config = $this->connection();
        if (app()->environment('production') && ! app()->isDownForMaintenance()) {
            throw new RuntimeException('Activa mantenimiento antes de respaldar en producción.');
        }
        $directory = config('backup.directory').'/'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(4));
        File::makeDirectory($directory.'/uploads', 0700, true);
        $counts = [];
        foreach (Schema::getTableListing($config['database'], false) as $table) {
            $counts[$table] = DB::table($table)->count();
        }
        $this->client(config('backup.mysqldump'), ['--single-transaction', '--skip-lock-tables', '--no-tablespaces', '--set-gtid-purged=OFF', '--skip-add-drop-table', '--hex-blob', '--result-file='.$directory.'/database.sql', $config['database']]);
        $files = [];
        $paths = StudentDocument::pluck('path')->merge(SchoolSetting::whereNotNull('logo_path')->pluck('logo_path'))->unique();
        foreach ($paths as $path) {
            $source = $this->safeFile(Storage::disk('local')->path(''), $path);
            $destination = $directory.'/uploads/'.$path;
            File::ensureDirectoryExists(dirname($destination), 0700);
            if (! copy($source, $destination)) {
                throw new RuntimeException('No se pudo copiar un archivo adjunto.');
            }
            $files[$path] = hash_file('sha256', $destination);
        }
        $manifest = ['version' => 1, 'created_at' => now()->toIso8601String(), 'database' => $config['database'], 'sql_sha256' => hash_file('sha256', $directory.'/database.sql'), 'tables' => $counts, 'files' => $files];
        File::put($directory.'/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return $directory;
    }

    public function verify(string $directory): array
    {
        $manifest = json_decode(File::get($this->safeFile($directory, 'manifest.json')), true, 512, JSON_THROW_ON_ERROR);
        if (($manifest['version'] ?? null) !== 1 || ! is_array($manifest['files'] ?? null) || ! is_array($manifest['tables'] ?? null)) {
            throw new RuntimeException('Formato de respaldo no válido.');
        }
        foreach ($manifest['tables'] as $table => $count) {
            if (! preg_match('/^[a-zA-Z0-9_]+$/D', $table) || ! is_int($count) || $count < 0) {
                throw new RuntimeException('Inventario de tablas no válido.');
            }
        }
        if (hash_file('sha256', $this->safeFile($directory, 'database.sql')) !== ($manifest['sql_sha256'] ?? null)) {
            throw new RuntimeException('El archivo SQL no coincide con su checksum.');
        }
        foreach ($manifest['files'] as $path => $hash) {
            if (hash_file('sha256', $this->safeFile($directory.'/uploads', $path)) !== $hash) {
                throw new RuntimeException('Un adjunto no coincide con su checksum.');
            }
        }

        return $manifest;
    }

    private function safeFile(string $root, string $path): string
    {
        if (! preg_match('~^[a-zA-Z0-9][a-zA-Z0-9_./-]*$~D', $path) || in_array('..', explode('/', $path), true)) {
            throw new RuntimeException('Ruta no válida en el respaldo.');
        }
        $base = realpath($root);
        $resolved = realpath($root.'/'.$path);
        if (! $base || ! $resolved || ! str_starts_with($resolved, $base.DIRECTORY_SEPARATOR) || ! is_file($resolved)) {
            throw new RuntimeException('Falta un archivo o está fuera del directorio de respaldo.');
        }

        return $resolved;
    }

    public function restore(string $directory, string $database): string
    {
        $config = $this->connection();
        if (! preg_match('/^[a-zA-Z][a-zA-Z0-9_]{0,63}$/D', $database) || strcasecmp($database, $config['database']) === 0 || in_array(strtolower($database), ['mysql', 'sys', 'information_schema', 'performance_schema'], true)) {
            throw new RuntimeException('El destino debe ser una base nueva, distinta de la base activa.');
        }
        $manifest = $this->verify($directory);
        // Never overwrite a database, even if it currently has no tables.
        if (DB::select('SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?', [$database])) {
            throw new RuntimeException('La base destino ya existe. Elige un nombre nuevo.');
        }
        DB::statement('CREATE DATABASE `'.$database.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $stream = fopen($this->safeFile($directory, 'database.sql'), 'rb');
        try {
            $this->client(config('backup.mysql'), ['--binary-mode', $database], $stream);
        } finally {
            fclose($stream);
        }
        $restoreConfig = $config;
        $restoreConfig['database'] = $database;
        $restoreConfig['url'] = null;
        config(['database.connections.backup_restore' => $restoreConfig]);
        DB::purge('backup_restore');
        try {
            foreach ($manifest['tables'] as $table => $count) {
                if (DB::connection('backup_restore')->table($table)->count() !== $count) {
                    throw new RuntimeException('La cantidad de registros restaurados no coincide en '.$table.'.');
                }
            }
        } finally {
            DB::disconnect('backup_restore');
        }
        $uploads = config('backup.restore_directory').'/'.$database.'-'.bin2hex(random_bytes(4));
        File::makeDirectory($uploads, 0700, true);
        foreach ($manifest['files'] as $path => $hash) {
            File::ensureDirectoryExists(dirname($uploads.'/'.$path), 0700);
            if (! copy($this->safeFile($directory.'/uploads', $path), $uploads.'/'.$path) || hash_file('sha256', $uploads.'/'.$path) !== $hash) {
                throw new RuntimeException('No se pudo restaurar un adjunto.');
            }
        }

        return $uploads;
    }
}
