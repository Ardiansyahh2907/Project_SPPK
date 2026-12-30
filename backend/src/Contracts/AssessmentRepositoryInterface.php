<?php

namespace App\Contracts;

interface AssessmentRepositoryInterface
{
    public function getAll(): array;

    public function getForEmployee(int $userId): array;

    public function findById(int $id): ?array;

    public function findForEmployee(int $assessmentId, int $userId): ?array;

    public function getDetails(int $assessmentId): array;

    public function create(array $data): int;

    public function employeeExists(int $employeeId): bool;

    public function periodExists(int $periodId): bool;

    public function targetsBelongToEmployee(
        array $targetIds,
        int $employeeId,
        int $periodId
    ): bool;

    public function saveDetails(int $assessmentId, array $details): float;

    public function updateStatus(int $id, string $status): bool;

    public function updateNotes(int $id, ?string $notes): bool;

    public function delete(int $id): bool;
}