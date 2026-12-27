<?php

namespace App;

class Cors
{
    public static function handle(): void
    {
        $allowedOrigin = 'http://127.0.0.1:5500';
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';

        if ($origin === $allowedOrigin) {
            header("Access-Control-Allow-Origin: {$allowedOrigin}");
            header('Access-Control-Allow-Credentials: true');
            header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, Accept, Authorization');
            header('Vary: Origin');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }
}
