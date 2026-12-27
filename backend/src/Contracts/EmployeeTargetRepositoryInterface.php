<?php

namespace App\Contracts;

interface EmployeeTargetRepositoryInterface
{
    public function getAll(): array;

    public function findById(int $id): ?array;

    public function create(array $data): int;

    public function update(int $id, array $data): bool;

    public function delete(int $id): bool;
}