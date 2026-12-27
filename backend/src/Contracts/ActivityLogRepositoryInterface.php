<?php

namespace App\Contracts;

interface ActivityLogRepositoryInterface
{
    public function getAll(int $limit = 100): array;

    public function create(array $data): int;
}
