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
}
