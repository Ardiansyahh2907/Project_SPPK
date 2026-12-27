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
