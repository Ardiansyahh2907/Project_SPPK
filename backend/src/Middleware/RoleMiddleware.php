<?php

namespace App\Middleware;

class RoleMiddleware
{
    /**
     * Memastikan role pengguna sesuai dengan izin akses.
     */
    public function handle(array $allowedRoles): array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $userRole = $_SESSION['user']['role'] ?? null;

        if ($userRole === null) {
            return [
                'status' => 401,
                'message' => 'Silakan login terlebih dahulu.',
                'data' => null
            ];
        }

        if (!in_array($userRole, $allowedRoles, true)) {
            return [
                'status' => 403,
                'message' => 'Anda tidak memiliki izin untuk mengakses fitur ini.',
                'data' => null
            ];
        }

        return [
            'status' => 200,
            'message' => 'Otorisasi berhasil.',
            'data' => $_SESSION['user']
        ];
    }
}