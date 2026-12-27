<?php

namespace App\Services;

use App\Contracts\FeedbackRepositoryInterface;
use InvalidArgumentException;

class FeedbackService
{
    private FeedbackRepositoryInterface $repository;

    public function __construct(
        FeedbackRepositoryInterface $repository
    ) {
        $this->repository = $repository;
    }

    public function getAll(): array
    {
        return $this->repository->getAll();
    }

    public function getForEmployee(int $userId): array
    {
        return $this->repository->getForEmployee($userId);
    }

    public function create(array $data, int $senderId): int
    {
        $employeeId = filter_var(
            $data['employee_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $message = $data['message'] ?? '';

        if (!is_string($message)) {
            throw new InvalidArgumentException(
                'Format pesan feedback tidak valid.'
            );
        }

        $message = trim($message);

        $type = $data['feedback_type'] ?? 'general';

        $allowedTypes = [
            'positive',
            'improvement',
            'general'
        ];

        if (!$employeeId || $employeeId <= 0 || $message === '') {
            throw new InvalidArgumentException(
                'Karyawan dan pesan feedback wajib diisi.'
            );
        }

        if (strlen($message) > 5000) {
            throw new InvalidArgumentException(
                'Pesan feedback maksimal 5000 karakter.'
            );
        }

        if (!is_string($type) ||
            !in_array($type, $allowedTypes, true)
        ) {
            throw new InvalidArgumentException(
                'Jenis feedback tidak valid.'
            );
        }

        if (!$this->repository->employeeExists($employeeId)) {
            throw new InvalidArgumentException(
                'Karyawan tidak ditemukan.'
            );
        }

        $assessmentId = null;

        if (
            isset($data['assessment_id']) &&
            $data['assessment_id'] !== ''
        ) {
            $assessmentId = filter_var(
                $data['assessment_id'],
                FILTER_VALIDATE_INT
            );

            if (!$assessmentId || $assessmentId <= 0) {
                throw new InvalidArgumentException(
                    'ID penilaian tidak valid.'
                );
            }

            if (
                !$this->repository->assessmentBelongsToEmployee(
                    $assessmentId,
                    $employeeId
                )
            ) {
                throw new InvalidArgumentException(
                    'Penilaian final tidak ditemukan untuk karyawan tersebut.'
                );
            }
        }

        return $this->repository->create([
            'employee_id' => $employeeId,
            'sender_user_id' => $senderId,
            'assessment_id' => $assessmentId,
            'message' => $message,
            'feedback_type' => $type
        ]);
    }
}
