<?php

namespace Tests\Feature;

use App\Services\SchoolBackup;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class BackupIntegrityTest extends TestCase
{
    private function backup(): string
    {
        Storage::fake('local');
        $disk = Storage::disk('local');
        $disk->put('backup/database.sql', 'SELECT 1;');
        $disk->put('backup/uploads/student-documents/1/example.pdf', 'test attachment');
        $disk->put('backup/manifest.json', json_encode(['version' => 1, 'sql_sha256' => hash('sha256', 'SELECT 1;'), 'tables' => ['students' => 1], 'files' => ['student-documents/1/example.pdf' => hash('sha256', 'test attachment')]]));

        return $disk->path('backup');
    }

    private function encryptedBackup(): string
    {
        $root = $this->backup();
        config(['backup.encryption_key' => base64_encode(str_repeat('k', 32))]);
        $backup = app(SchoolBackup::class);
        $backup->protectFile($root.'/database.sql', $root.'/database.sql.enc');
        $backup->protectFile($root.'/uploads/student-documents/1/example.pdf', $root.'/uploads/student-documents/1/example.pdf.enc');
        unlink($root.'/database.sql');
        unlink($root.'/uploads/student-documents/1/example.pdf');
        $manifest = json_decode(file_get_contents($root.'/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
        $manifest['version'] = 2;
        $manifest['encrypted'] = true;
        file_put_contents($root.'/manifest.json', json_encode($manifest, JSON_THROW_ON_ERROR));

        return $root;
    }

    public function test_verification_checks_database_and_attachments(): void
    {
        $root = $this->backup();
        $manifest = app(SchoolBackup::class)->verify($root);
        $this->assertSame(['students' => 1], $manifest['tables']);
        Storage::disk('local')->put('backup/uploads/student-documents/1/example.pdf', 'changed');
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('adjunto');
        app(SchoolBackup::class)->verify($root);
    }

    public function test_modified_sql_is_rejected(): void
    {
        $root = $this->backup();
        Storage::disk('local')->put('backup/database.sql', 'modified SQL');
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('SQL');
        app(SchoolBackup::class)->verify($root);
    }

    public function test_paths_outside_backup_are_rejected(): void
    {
        $root = $this->backup();
        $disk = Storage::disk('local');
        $manifest = json_decode($disk->get('backup/manifest.json'), true);
        $manifest['files'] = ['../outside.txt' => hash('sha256', 'secret')];
        $disk->put('backup/manifest.json', json_encode($manifest));
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Ruta no válida');
        app(SchoolBackup::class)->verify($root);
    }

    public function test_inventory_cannot_query_another_database(): void
    {
        $root = $this->backup();
        $disk = Storage::disk('local');
        $manifest = json_decode($disk->get('backup/manifest.json'), true);
        $manifest['tables'] = ['other.users' => 1];
        $disk->put('backup/manifest.json', json_encode($manifest));
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Inventario');
        app(SchoolBackup::class)->verify($root);
    }

    public function test_encrypted_backup_is_authenticated_and_requires_the_original_key(): void
    {
        $root = $this->encryptedBackup();
        $this->assertSame(['students' => 1], app(SchoolBackup::class)->verify($root)['tables']);
        $this->assertFileDoesNotExist($root.'/database.sql');

        config(['backup.encryption_key' => base64_encode(str_repeat('x', 32))]);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('autenticación');
        app(SchoolBackup::class)->verify($root);
    }

    public function test_truncated_encrypted_backup_is_rejected(): void
    {
        $root = $this->encryptedBackup();
        $path = $root.'/database.sql.enc';
        file_put_contents($path, substr(file_get_contents($path), 0, -5));

        $this->expectException(RuntimeException::class);
        app(SchoolBackup::class)->verify($root);
    }
}
