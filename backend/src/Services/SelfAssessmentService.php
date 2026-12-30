<?php

namespace App\Services;

use App\Contracts\SelfAssessmentRepositoryInterface;
use InvalidArgumentException;

class SelfAssessmentService
{
    private SelfAssessmentRepositoryInterface $repository;

    public function __construct(SelfAssessmentRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function getForUser(int $userId): array
    {
        return $this->repository->getByUser($userId);
    }

    public function getAll(): array
    {
        return $this->repository->getAll();
    }

    public function create(array $data, int $userId): int
    {
        $targetId = filter_var(
            $data['employee_target_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $rating = filter_var($data['rating'] ?? null, FILTER_VALIDATE_INT);

        $notes = $data['notes'] ?? '';

        if (!$targetId || $targetId <= 0) {
            throw new InvalidArgumentException(
                'Target KPI wajib dipilih.'
            );
        }

        if ($rating === false || $rating < 1 || $rating > 5) {
            throw new InvalidArgumentException(
                'Penilaian diri harus bernilai 1 sampai 5.'
            );
        }

        if (!is_string($notes)) {
            throw new InvalidArgumentException(
                'Catatan evaluasi tidak valid.'
            );
        }

        $notes = trim($notes);

        if ($notes === '') {
            throw new InvalidArgumentException(
                'Catatan evaluasi wajib diisi.'
            );
        }

        if (strlen($notes) > 5000) {
            throw new InvalidArgumentException(
                'Catatan evaluasi maksimal 5000 karakter.'
            );
        }

        $target = $this->repository->findTargetForUser($targetId, $userId);

        if ($target === null) {
            throw new InvalidArgumentException(
                'Target KPI tidak ditemukan untuk akun Anda.'
            );
        }

        return $this->repository->create([
            'employee_id' => (int) $target['employee_id'],
            'employee_target_id' => (int) $target['employee_target_id'],
            'period_id' => (int) $target['period_id'],
            'rating' => $rating,
            'notes' => $notes
        ]);
    }
}
