<?php

// Creates only the configured database. Existing databases are never overwritten.
require __DIR__.'/../vendor/autoload.php';
Dotenv\Dotenv::createImmutable(dirname(__DIR__))->load();
$name = $_ENV['DB_DATABASE'] ?? '';
if (! preg_match('/^[a-zA-Z0-9_]+$/', $name)) {
    fwrite(STDERR, "Nombre de base inválido.\n");
    exit(1);
}
try {
    $pdo = new PDO('mysql:host='.($_ENV['DB_HOST'] ?? '127.0.0.1').';port='.($_ENV['DB_PORT'] ?? '3306').';charset=utf8mb4', $_ENV['DB_USERNAME'] ?? '', $_ENV['DB_PASSWORD'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('CREATE DATABASE `'.$name.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    echo "Base de datos creada: {$name}\n";
} catch (PDOException $e) {
    fwrite(STDERR, 'No se pudo crear la base. Código SQL: '.$e->getCode().'. Comprueba la conexión o si la base ya existe.'.PHP_EOL);
    exit(1);
}
