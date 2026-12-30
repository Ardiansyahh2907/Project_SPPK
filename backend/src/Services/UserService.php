<?php

namespace App\Services;

use App\Contracts\UserRepositoryInterface;
use InvalidArgumentException;

class UserService
{
    private UserRepositoryInterface $userRepository;

    public function __construct(UserRepositoryInterface $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    public function createUser(array $data): int
    {
        $name = trim($data['name'] ?? '');
        $email = strtolower(trim($data['email'] ?? ''));
        $password = $data['password'] ?? '';
        $roleId = filter_var($data['role_id'] ?? null, FILTER_VALIDATE_INT);

        if ($name === '') {
            throw new InvalidArgumentException('Nama wajib diisi.');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Format email tidak valid.');
        }

        if (!is_string($password) || strlen($password) < 8) {
            throw new InvalidArgumentException('Password minimal 8 karakter.');
        }

        if ($roleId === false || $roleId < 1) {
            throw new InvalidArgumentException('Role tidak valid.');
        }

        if ($this->userRepository->findByEmail($email) !== null) {
            throw new InvalidArgumentException('Email sudah digunakan.');
        }

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        if ($hashedPassword === false) {
            throw new \RuntimeException('Gagal mengamankan password.');
        }

        return $this->userRepository->create([
            'role_id' => $roleId,
            'name' => $name,
            'email' => $email,
            'password' => $hashedPassword,
            'status' => 'active'
        ]);
    }

    public function updateUser(int $id, array $data): bool
    {
        if ($id < 1 || $this->userRepository->findById($id) === null) {
            throw new InvalidArgumentException('Pengguna tidak ditemukan.');
        }

        $name = trim($data['name'] ?? '');
        $email = strtolower(trim($data['email'] ?? ''));
        $status = $data['status'] ?? '';
        $roleId = filter_var($data['role_id'] ?? null, FILTER_VALIDATE_INT);

        if ($name === '') {
            throw new InvalidArgumentException('Nama wajib diisi.');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Format email tidak valid.');
        }

        if (!in_array($status, ['active', 'inactive'], true)) {
            throw new InvalidArgumentException('Status pengguna tidak valid.');
        }

        if ($roleId === false || $roleId < 1) {
            throw new InvalidArgumentException('Role tidak valid.');
        }

        if ($this->userRepository->emailExists($email, $id)) {
            throw new InvalidArgumentException('Email sudah digunakan pengguna lain.');
        }

        return $this->userRepository->update($id, [
            'role_id' => $roleId,
            'name' => $name,
            'email' => $email,
            'status' => $status
        ]);
    }

    public function updateProfile(int $id, array $data): bool
    {
        if ($id < 1 || $this->userRepository->findById($id) === null) {
            throw new InvalidArgumentException('Pengguna tidak ditemukan.');
        }

        $name = trim($data['name'] ?? '');
        $email = strtolower(trim($data['email'] ?? ''));

        if ($name === '') {
            throw new InvalidArgumentException('Nama wajib diisi.');
        }

        if (strlen($name) > 100) {
            throw new InvalidArgumentException('Nama maksimal 100 karakter.');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Format email tidak valid.');
        }

        if ($this->userRepository->emailExists($email, $id)) {
            throw new InvalidArgumentException('Email sudah digunakan pengguna lain.');
        }

        return $this->userRepository->updateProfile($id, $name, $email);
    }

    public function changePassword(int $id, array $data): bool
    {
        $currentPassword = $data['current_password'] ?? '';
        $newPassword = $data['new_password'] ?? '';

        $user = $this->userRepository->findAuthById($id);

        if ($user === null) {
            throw new InvalidArgumentException('Pengguna tidak ditemukan.');
        }

        if (!is_string($currentPassword) || $currentPassword === '') {
            throw new InvalidArgumentException('Password saat ini wajib diisi.');
        }

        if (!password_verify($currentPassword, $user['password'])) {
            throw new InvalidArgumentException('Password saat ini salah.');
        }

        if (!is_string($newPassword) || strlen($newPassword) < 8) {
            throw new InvalidArgumentException('Password baru minimal 8 karakter.');
        }

        if (strlen($newPassword) > 72) {
            throw new InvalidArgumentException('Password baru maksimal 72 karakter.');
        }

        if (password_verify($newPassword, $user['password'])) {
            throw new InvalidArgumentException('Password baru tidak boleh sama dengan password lama.');
        }

        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

        if ($hashedPassword === false) {
            throw new \RuntimeException('Gagal mengamankan password.');
        }

        return $this->userRepository->updatePassword($id, $hashedPassword);
    }

    public function authenticate(string $email, string $password): ?array
    {
        $email = strtolower(trim($email));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            return null;
        }

        $user = $this->userRepository->findByEmail($email);

        if ($user === null || $user['status'] !== 'active') {
            return null;
        }

        if (!password_verify($password, $user['password'])) {
            return null;
        }

        $this->userRepository->updateLastLogin((int) $user['id']);

        unset($user['password']);

        return $user;
    }
}
