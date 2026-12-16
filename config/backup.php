<?php

return [
    'directory' => storage_path('app/backups'),
    'restore_directory' => storage_path('app/restores'),
    'mysqldump' => env('MYSQLDUMP_BINARY', 'mysqldump'),
    'mysql' => env('MYSQL_BINARY', 'mysql'),
    'timeout' => 600,
    // Clave AES-256-GCM de 32 bytes codificada en base64.
    'encryption_key' => env('BACKUP_ENCRYPTION_KEY'),
];
