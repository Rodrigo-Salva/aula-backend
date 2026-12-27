<?php

return [
    'directory' => storage_path('app/backups'),
    'restore_directory' => storage_path('app/restores'),
    'pg_dump' => env('PG_DUMP_BINARY', 'pg_dump'),
    'psql' => env('PSQL_BINARY', 'psql'),
    'timeout' => 600,
    // Clave AES-256-GCM de 32 bytes codificada en base64.
    'encryption_key' => env('BACKUP_ENCRYPTION_KEY'),
];
