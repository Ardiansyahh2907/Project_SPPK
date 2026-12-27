<?php

namespace App\Controllers;

use App\Services\ActivityLogService;

class ActivityLogController
{
    private ActivityLogService $service;

    public function __construct(ActivityLogService $service)
    {
        $this->service = $service;
    }

    public function index(int $limit = 100): array
    {
        return [
            'status' => 200,
            'message' => 'Data aktivitas berhasil diambil.',
            'data' => $this->service->getAll($limit)
        ];
    }

    public function record(
        ?int $userId,
        string $activity,
        ?string $details = null,
        ?string $ipAddress = null
    ): int {
        return $this->service->record(
            $userId,
            $activity,
            $details,
            $ipAddress
        );
    }
}
