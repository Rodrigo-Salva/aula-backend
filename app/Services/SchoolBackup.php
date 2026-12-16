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
    private const ENCRYPTION_MAGIC = 'AULAENC1';

    private const CHUNK_SIZE = 1048576;

    private const SALT_BYTES = 16;

    private const NONCE_BYTES = 12;

    private const TAG_BYTES = 16;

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
        $key = $this->encryptionKey();
        if (app()->environment('production') && $key === null) {
            throw new RuntimeException('Configura BACKUP_ENCRYPTION_KEY antes de respaldar en producción.');
        }
        if (app()->environment('production') && ! app()->isDownForMaintenance()) {
            throw new RuntimeException('Activa mantenimiento antes de respaldar en producción.');
        }
        $directory = config('backup.directory').'/'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(4));
        File::makeDirectory($directory.'/uploads', 0700, true);
        $counts = [];
        foreach (Schema::getTableListing($config['database'], false) as $table) {
            $counts[$table] = DB::table($table)->count();
        }
        $databasePath = $directory.'/database.sql';
        $this->client(config('backup.mysqldump'), ['--single-transaction', '--skip-lock-tables', '--no-tablespaces', '--set-gtid-purged=OFF', '--skip-add-drop-table', '--hex-blob', '--result-file='.$databasePath, $config['database']]);
        $databaseHash = hash_file('sha256', $databasePath);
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

        if ($key !== null) {
            $this->encryptFile($databasePath, $databasePath.'.enc', $key);
            File::delete($databasePath);
            foreach (array_keys($files) as $path) {
                $plainPath = $directory.'/uploads/'.$path;
                $this->encryptFile($plainPath, $plainPath.'.enc', $key);
                File::delete($plainPath);
            }
        }

        $manifest = ['version' => $key === null ? 1 : 2, 'encrypted' => $key !== null, 'created_at' => now()->toIso8601String(), 'database' => $config['database'], 'sql_sha256' => $databaseHash, 'tables' => $counts, 'files' => $files];
        File::put($directory.'/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return $directory;
    }

    public function verify(string $directory): array
    {
        $manifest = json_decode(File::get($this->safeFile($directory, 'manifest.json')), true, 512, JSON_THROW_ON_ERROR);
        $version = $manifest['version'] ?? null;
        if (! in_array($version, [1, 2], true) || ! is_array($manifest['files'] ?? null) || ! is_array($manifest['tables'] ?? null)) {
            throw new RuntimeException('Formato de respaldo no válido.');
        }
        foreach ($manifest['tables'] as $table => $count) {
            if (! preg_match('/^[a-zA-Z0-9_]+$/D', $table) || ! is_int($count) || $count < 0) {
                throw new RuntimeException('Inventario de tablas no válido.');
            }
        }
        $databaseHash = $version === 2
            ? $this->decryptFile($this->safeFile($directory, 'database.sql.enc'), null, $this->requiredEncryptionKey())
            : hash_file('sha256', $this->safeFile($directory, 'database.sql'));
        if ($databaseHash !== ($manifest['sql_sha256'] ?? null)) {
            throw new RuntimeException('El archivo SQL no coincide con su checksum.');
        }
        foreach ($manifest['files'] as $path => $hash) {
            $actualHash = $version === 2
                ? $this->decryptFile($this->safeFile($directory.'/uploads', $path.'.enc'), null, $this->requiredEncryptionKey())
                : hash_file('sha256', $this->safeFile($directory.'/uploads', $path));
            if ($actualHash !== $hash) {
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
        $stream = ($manifest['version'] ?? 1) === 2 ? tmpfile() : fopen($this->safeFile($directory, 'database.sql'), 'rb');
        if ($stream === false) {
            throw new RuntimeException('No se pudo abrir el SQL del respaldo.');
        }
        try {
            if (($manifest['version'] ?? 1) === 2) {
                $this->decryptFile($this->safeFile($directory, 'database.sql.enc'), $stream, $this->requiredEncryptionKey());
                rewind($stream);
            }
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
            $destination = $uploads.'/'.$path;
            File::ensureDirectoryExists(dirname($destination), 0700);
            if (($manifest['version'] ?? 1) === 2) {
                $output = fopen($destination, 'xb');
                if ($output === false) {
                    throw new RuntimeException('No se pudo crear un adjunto restaurado.');
                }
                try {
                    $actualHash = $this->decryptFile($this->safeFile($directory.'/uploads', $path.'.enc'), $output, $this->requiredEncryptionKey());
                } finally {
                    fclose($output);
                }
            } else {
                $actualHash = copy($this->safeFile($directory.'/uploads', $path), $destination) ? hash_file('sha256', $destination) : false;
            }
            if ($actualHash !== $hash) {
                throw new RuntimeException('No se pudo restaurar un adjunto.');
            }
        }

        return $uploads;
    }

    public function protectFile(string $source, string $destination): void
    {
        $this->encryptFile($source, $destination, $this->requiredEncryptionKey());
    }

    private function encryptionKey(): ?string
    {
        $encoded = config('backup.encryption_key');
        if (! is_string($encoded) || trim($encoded) === '') {
            return null;
        }
        $key = base64_decode($encoded, true);
        if ($key === false || strlen($key) !== 32) {
            throw new RuntimeException('BACKUP_ENCRYPTION_KEY debe contener 32 bytes codificados en base64.');
        }

        return $key;
    }

    private function requiredEncryptionKey(): string
    {
        return $this->encryptionKey() ?? throw new RuntimeException('Este respaldo está cifrado. Configura su BACKUP_ENCRYPTION_KEY.');
    }

    private function encryptFile(string $source, string $destination, string $key): void
    {
        $input = fopen($source, 'rb');
        $output = fopen($destination, 'xb');
        if ($input === false || $output === false) {
            if (is_resource($input)) {
                fclose($input);
            }
            throw new RuntimeException('No se pudo preparar el cifrado del respaldo.');
        }

        try {
            $salt = random_bytes(self::SALT_BYTES);
            $derivedKey = hash_hkdf('sha256', $key, 32, 'aula-backup-v1', $salt);
            fwrite($output, self::ENCRYPTION_MAGIC.$salt);
            $chunk = fread($input, self::CHUNK_SIZE);
            if ($chunk === false) {
                throw new RuntimeException('No se pudo leer un archivo del respaldo.');
            }
            $index = 0;
            do {
                $next = fread($input, self::CHUNK_SIZE);
                if ($next === false) {
                    throw new RuntimeException('No se pudo leer un archivo del respaldo.');
                }
                $final = $next === '' ? 1 : 0;
                $nonce = random_bytes(self::NONCE_BYTES);
                $aad = self::ENCRYPTION_MAGIC.$salt.pack('N', $index).chr($final);
                $tag = '';
                $ciphertext = openssl_encrypt($chunk, 'aes-256-gcm', $derivedKey, OPENSSL_RAW_DATA, $nonce, $tag, $aad, self::TAG_BYTES);
                if ($ciphertext === false || strlen($tag) !== self::TAG_BYTES) {
                    throw new RuntimeException('No se pudo cifrar un archivo del respaldo.');
                }
                fwrite($output, chr($final).pack('N', strlen($ciphertext)).$nonce.$tag.$ciphertext);
                $chunk = $next;
                $index++;
            } while ($chunk !== '');
        } finally {
            fclose($input);
            fclose($output);
        }
    }

    private function decryptFile(string $source, $output, string $key): string
    {
        $input = fopen($source, 'rb');
        if ($input === false) {
            throw new RuntimeException('No se pudo abrir un archivo cifrado.');
        }

        $hash = hash_init('sha256');
        $final = false;
        try {
            $magic = $this->readExact($input, strlen(self::ENCRYPTION_MAGIC));
            if ($magic !== self::ENCRYPTION_MAGIC) {
                throw new RuntimeException('Formato de cifrado no válido.');
            }
            $salt = $this->readExact($input, self::SALT_BYTES);
            $derivedKey = hash_hkdf('sha256', $key, 32, 'aula-backup-v1', $salt);
            $index = 0;
            while (! feof($input)) {
                $flagBytes = fread($input, 1);
                if ($flagBytes === '' && feof($input)) {
                    break;
                }
                if ($flagBytes === false || strlen($flagBytes) !== 1 || $final) {
                    throw new RuntimeException('El respaldo cifrado está truncado.');
                }
                $flag = ord($flagBytes);
                if (! in_array($flag, [0, 1], true)) {
                    throw new RuntimeException('El respaldo cifrado tiene un bloque no válido.');
                }
                $lengthBytes = $this->readExact($input, 4);
                $length = unpack('Nlength', $lengthBytes)['length'];
                if ($length > self::CHUNK_SIZE) {
                    throw new RuntimeException('El respaldo cifrado tiene un bloque no válido.');
                }
                $nonce = $this->readExact($input, self::NONCE_BYTES);
                $tag = $this->readExact($input, self::TAG_BYTES);
                $aad = self::ENCRYPTION_MAGIC.$salt.pack('N', $index).$flagBytes;
                $plaintext = openssl_decrypt($this->readExact($input, $length), 'aes-256-gcm', $derivedKey, OPENSSL_RAW_DATA, $nonce, $tag, $aad);
                if ($plaintext === false) {
                    throw new RuntimeException('Falló la autenticación del respaldo cifrado.');
                }
                hash_update($hash, $plaintext);
                if (is_resource($output) && fwrite($output, $plaintext) !== strlen($plaintext)) {
                    throw new RuntimeException('No se pudo escribir un archivo descifrado.');
                }
                $final = $flag === 1;
                $index++;
            }
        } finally {
            fclose($input);
        }
        if (! $final) {
            throw new RuntimeException('El respaldo cifrado está incompleto.');
        }

        return hash_final($hash);
    }

    private function readExact($stream, int $length): string
    {
        $value = '';
        while (strlen($value) < $length && ! feof($stream)) {
            $part = fread($stream, $length - strlen($value));
            if ($part === false) {
                break;
            }
            $value .= $part;
        }
        if (strlen($value) !== $length) {
            throw new RuntimeException('El respaldo cifrado está truncado.');
        }

        return $value;
    }
}
