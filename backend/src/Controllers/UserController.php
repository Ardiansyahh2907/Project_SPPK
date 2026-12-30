<?php

namespace App\Controllers;

use App\Contracts\UserRepositoryInterface;
use App\Services\UserService;
use InvalidArgumentException;

class UserController
{
    private UserService $userService;
    private UserRepositoryInterface $userRepository;

    public function __construct(
        UserService $userService,
        UserRepositoryInterface $userRepository
    ) {
        $this->userService = $userService;
        $this->userRepository = $userRepository;
    }

    public function login(array $data): array
    {
        $email = $data['email'] ?? '';
        $password = $data['password'] ?? '';

        if (!is_string($email) || !is_string($password)) {
            return [
                'status' => 422,
                'message' => 'Format data login tidak valid.',
                'data' => null
            ];
        }

        $user = $this->userService->authenticate($email, $password);

        if ($user === null) {
            return [
                'status' => 401,
                'message' => 'Email atau password salah.',
                'data' => null
            ];
        }

        return [
            'status' => 200,
            'message' => 'Login berhasil.',
            'data' => $user
        ];
    }

    public function index(): array
    {
        return [
            'status' => 200,
            'message' => 'Data pengguna berhasil diambil.',
            'data' => $this->userRepository->getAll()
        ];
    }

    public function roles(): array
    {
        return [
            'status' => 200,
            'message' => 'Data role berhasil diambil.',
            'data' => $this->userRepository->getRoles()
        ];
    }

    public function updateProfile(int $userId, array $data): array
    {
        try {
            $this->userService->updateProfile($userId, $data);

            return [
                'status' => 200,
                'message' => 'Profil berhasil diperbarui.',
                'data' => $this->userRepository->getProfileByUserId($userId)
            ];
        } catch (InvalidArgumentException $e) {
            return [
                'status' => 422,
                'message' => $e->getMessage(),
                'data' => null
            ];
        }
    }

    public function changePassword(int $userId, array $data): array
    {
        try {
            $this->userService->changePassword($userId, $data);

            return [
                'status' => 200,
                'message' => 'Password berhasil diubah.',
                'data' => null
            ];
        } catch (InvalidArgumentException $e) {
            return [
                'status' => 422,
                'message' => $e->getMessage(),
                'data' => null
            ];
        }
    }

    public function store(array $data): array
    {
        try {
            $userId = $this->userService->createUser($data);

            return [
                'status' => 201,
                'message' => 'Pengguna berhasil dibuat.',
                'data' => ['id' => $userId]
            ];
        } catch (InvalidArgumentException $e) {
            return [
                'status' => 422,
                'message' => $e->getMessage(),
                'data' => null
            ];
        }
    }

    public function update(int $id, array $data): array
    {
        try {
            $this->userService->updateUser($id, $data);

            return [
                'status' => 200,
                'message' => 'Data pengguna berhasil diperbarui.',
                'data' => $this->userRepository->findById($id)
            ];
        } catch (InvalidArgumentException $e) {
            $status = $e->getMessage() === 'Pengguna tidak ditemukan.'
                ? 404
                : 422;

            return [
                'status' => $status,
                'message' => $e->getMessage(),
                'data' => null
            ];
        }
    }

    public function destroy(int $id): array
    {
        try {
            if (
                $id < 1 ||
                $this->userRepository->findById($id) === null
            ) {
                return [
                    'status' => 404,
                    'message' => 'Pengguna tidak ditemukan.',
                    'data' => null
                ];
            }

            $this->userRepository->delete($id);

            return [
                'status' => 200,
                'message' => 'Pengguna berhasil dihapus.',
                'data' => null
            ];
        } catch (\PDOException $e) {
            return [
                'status' => 409,
                'message' => 'Pengguna tidak dapat dihapus karena masih memiliki data terkait.',
                'data' => null
            ];
        }
    }

    public function profile(int $userId): array
    {
        $profile = $this->userRepository->getProfileByUserId($userId);

        if ($profile === null) {
            return [
                'status' => 404,
                'message' => 'Profil pengguna tidak ditemukan.',
                'data' => null
            ];
        }

        return [
            'status' => 200,
            'message' => 'Profil pengguna berhasil diambil.',
            'data' => $profile
        ];
    }
}
