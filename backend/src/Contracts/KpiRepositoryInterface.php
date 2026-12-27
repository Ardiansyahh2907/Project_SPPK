<?php

namespace App\Contracts;

interface KpiRepositoryInterface
{
    // KPI milik Employee
    public function getEmployeeKpis(int $userId): array;

    public function getTargetById(int $targetId, int $userId): ?array;

    public function updateProgress(
        int $targetId,
        int $userId,
        float $actualValue,
        string $status
    ): bool;

    // CRUD KPI untuk HR dan Super Admin
    public function getAll(): array;

    public function findById(int $id): ?array;

    public function create(array $data): int;

    public function update(int $id, array $data): bool;

    public function delete(int $id): bool;
}