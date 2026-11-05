<?php

return [
    'directory' => storage_path('app/backups'),
    'restore_directory' => storage_path('app/restores'),
    'mysqldump' => env('MYSQLDUMP_BINARY', 'mysqldump'),
    'mysql' => env('MYSQL_BINARY', 'mysql'),
    'timeout' => 600,
];
