<?php

namespace App\Contracts;

interface FeedbackRepositoryInterface
{
    public function getAll(): array;

    public function getForEmployee(int $userId): array;

    public function create(array $data): int;

    public function employeeExists(int $employeeId): bool;

    public function assessmentBelongsToEmployee(
        int $assessmentId,
        int $employeeId
    ): bool;
}
