<?php

$envPath = dirname(__DIR__) . '/.env';

if (!file_exists($envPath)) {
    throw new RuntimeException('File .env tidak ditemukan.');
}

$env = parse_ini_file($envPath);

if ($env === false) {
    throw new RuntimeException('File .env gagal dibaca.');
}

return [
    'host' => $env['DB_HOST'] ?? '127.0.0.1',
    'port' => $env['DB_PORT'] ?? '3306',
    'database' => $env['DB_NAME'] ?? 'sppk_db',
    'username' => $env['DB_USERNAME'] ?? 'root',
    'password' => $env['DB_PASSWORD'] ?? '',
    'charset' => 'utf8mb4'
];
