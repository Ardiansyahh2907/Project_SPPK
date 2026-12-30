<?php

namespace App\Contracts;

interface SelfAssessmentRepositoryInterface
{
    public function getByUser(int $userId): array;

    public function getAll(): array;

    public function findTargetForUser(int $targetId, int $userId): ?array;

    public function create(array $data): int;
}
