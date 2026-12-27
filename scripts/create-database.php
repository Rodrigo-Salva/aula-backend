<?php

// Creates only the configured database. Existing databases are never overwritten.
require __DIR__.'/../vendor/autoload.php';
Dotenv\Dotenv::createImmutable(dirname(__DIR__))->safeLoad();
// Las variables del entorno tienen prioridad sobre .env y no siempre aparecen en $_ENV.
$env = fn (string $key, string $default = ''): string => $_ENV[$key] ?? (getenv($key) !== false ? (string) getenv($key) : $default);
$name = $env('DB_DATABASE', '');
if (! preg_match('/^[a-zA-Z0-9_]+$/', $name)) {
    fwrite(STDERR, "Nombre de base inválido.\n");
    exit(1);
}
try {
    $pdo = new PDO('pgsql:host='.$env('DB_HOST', '127.0.0.1').';port='.$env('DB_PORT', '5432').';dbname=postgres', $env('DB_USERNAME', ''), $env('DB_PASSWORD', ''), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('CREATE DATABASE "'.$name.'" TEMPLATE template0 ENCODING \'UTF8\'');
    echo "Base de datos creada: {$name}\n";
} catch (PDOException $e) {
    fwrite(STDERR, 'No se pudo crear la base. Código SQL: '.$e->getCode().'. Comprueba la conexión o si la base ya existe.'.PHP_EOL);
    exit(1);
}
