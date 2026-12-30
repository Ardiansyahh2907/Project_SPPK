<?php

namespace App\Contracts;

interface UserRepositoryInterface
{
    public function findById(int $id): ?array;

    public function findByEmail(string $email): ?array;

    public function emailExists(string $email, int $excludeId): bool;

    public function getAll(): array;

    public function create(array $data): int;

    public function update(int $id, array $data): bool;

    public function delete(int $id): bool;

    public function updateLastLogin(int $id): bool;

    public function getProfileByUserId(int $userId): ?array;

    public function getRoles(): array;

    public function findAuthById(int $id): ?array;

    public function updatePassword(int $id, string $password): bool;

    public function updateProfile(int $id, string $name, string $email): bool;
}