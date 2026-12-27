<?php

namespace App\Services;

use App\Contracts\ActivityLogRepositoryInterface;
use InvalidArgumentException;

class ActivityLogService
{
    private ActivityLogRepositoryInterface $repository;

    public function __construct(
        ActivityLogRepositoryInterface $repository
    ) {
        $this->repository = $repository;
    }

    public function getAll(int $limit = 100): array
    {
        return $this->repository->getAll($limit);
    }

    public function record(
        ?int $userId,
        string $activity,
        ?string $details = null,
        ?string $ipAddress = null
    ): int {
        $activity = trim($activity);

        if ($activity === '') {
            throw new InvalidArgumentException(
                'Nama aktivitas wajib diisi.'
            );
        }

        if (strlen($activity) > 255) {
            throw new InvalidArgumentException(
                'Nama aktivitas maksimal 255 karakter.'
            );
        }

        if ($details !== null && strlen($details) > 65535) {
            throw new InvalidArgumentException(
                'Detail aktivitas terlalu panjang.'
            );
        }

        if (
            $ipAddress !== null &&
            filter_var($ipAddress, FILTER_VALIDATE_IP) === false
        ) {
            throw new InvalidArgumentException(
                'Alamat IP tidak valid.'
            );
        }

        return $this->repository->create([
            'user_id' => $userId,
            'activity' => $activity,
            'details' => $details,
            'ip_address' => $ipAddress
        ]);
    }
}
