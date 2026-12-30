<?php

namespace App;

class Cors
{
    public static function handle(): void
    {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';

        if ($origin !== '' && self::isAllowed($origin)) {
            header("Access-Control-Allow-Origin: {$origin}");
            header('Access-Control-Allow-Credentials: true');
            header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, Accept, Authorization, X-CSRF-Token');
            header('Access-Control-Max-Age: 600');
            header('Vary: Origin');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }

    public static function isAllowed(string $origin): bool
    {
        $normalized = rtrim(strtolower(trim($origin)), '/');

        if ($normalized === '') {
            return false;
        }

        // Origin dari CORS_ORIGIN selalu diizinkan (local maupun production).
        if (in_array($normalized, Env::corsOrigins(), true)) {
            return true;
        }

        // Di local/development, frontend lokal (localhost / 127.0.0.1) pada port apa pun.
        if (!Env::isProduction()) {
            return preg_match(
                '#^https?://(localhost|127\.0\.0\.1)(:\d+)?$#',
                $normalized
            ) === 1;
        }

        return false;
    }
}
