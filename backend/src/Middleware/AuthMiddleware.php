<?php

namespace App\Middleware;

class AuthMiddleware
{
    /**
     * Memastikan pengguna sudah login.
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

        return [
            'status' => 200,
            'message' => 'Autentikasi berhasil.',
            'data' => $_SESSION['user']
        ];
    }
}