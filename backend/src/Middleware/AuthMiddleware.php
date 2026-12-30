<?php

namespace App\Middleware;

class AuthMiddleware
{
    private const IDLE_TIMEOUT = 1800; // 30 menit

    /**
     * Memastikan pengguna sudah login dan sesi masih aktif.
     */
    public function handle(): array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        if (
            !isset($_SESSION['user']) ||
            !isset($_SESSION['user']['id'])
        ) {
            return [
                'status' => 401,
                'message' => 'Silakan login terlebih dahulu.',
                'data' => null
            ];
        }

        if (
            isset($_SESSION['last_activity']) &&
            (time() - (int) $_SESSION['last_activity']) > self::IDLE_TIMEOUT
        ) {
            unset(
                $_SESSION['user'],
                $_SESSION['last_activity'],
                $_SESSION['csrf_token']
            );

            return [
                'status' => 401,
                'message' => 'Sesi Anda telah berakhir. Silakan login kembali.',
                'data' => null
            ];
        }

        $_SESSION['last_activity'] = time();

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return [
            'status' => 200,
            'message' => 'Autentikasi berhasil.',
            'data' => array_merge($_SESSION['user'], [
                'csrf_token' => $_SESSION['csrf_token']
            ])
        ];
    }
}
