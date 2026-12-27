<?php

namespace App\Services;

use App\Contracts\PeriodRepositoryInterface;
use InvalidArgumentException;
use PDOException;
use RuntimeException;

class PeriodService
{
    private PeriodRepositoryInterface $periodRepository;

    public function __construct(
        PeriodRepositoryInterface $periodRepository
    ) {
        $this->periodRepository = $periodRepository;
    }

    public function getAllPeriods(): array
    {
        return $this->periodRepository->getAll();
    }

    public function getPeriodById(int $id): array
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('ID periode tidak valid.');
        }

        $period = $this->periodRepository->findById($id);

        if ($period === null) {
            throw new RuntimeException('Periode tidak ditemukan.');
        }

        return $period;
    }

    public function createPeriod(array $data): int
    {
        $validatedData = $this->validatePeriod($data);

        return $this->periodRepository->create($validatedData);
    }

    public function updatePeriod(int $id, array $data): bool
    {
        $this->getPeriodById($id);

        $validatedData = $this->validatePeriod($data);

        return $this->periodRepository->update($id, $validatedData);
    }

    public function deletePeriod(int $id): bool
    {
        $this->getPeriodById($id);

        try {
            return $this->periodRepository->delete($id);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException(
                    'Periode tidak dapat dihapus karena masih digunakan dalam target atau penilaian.'
                );
            }

            throw $e;
        }
    }

    private function validatePeriod(array $data): array
    {
        $name = trim($data['name'] ?? '');
        $startDate = trim($data['start_date'] ?? '');
        $endDate = trim($data['end_date'] ?? '');
        $status = trim($data['status'] ?? 'planned');

        if ($name === '') {
            throw new InvalidArgumentException('Nama periode wajib diisi.');
        }

        if (strlen($name) > 100) {
            throw new InvalidArgumentException(
                'Nama periode maksimal 100 karakter.'
            );
        }

        $validStatuses = ['planned', 'active', 'completed'];

        if (!in_array($status, $validStatuses, true)) {
            throw new InvalidArgumentException('Status periode tidak valid.');
        }

        $start = \DateTime::createFromFormat('!Y-m-d', $startDate);
        $end = \DateTime::createFromFormat('!Y-m-d', $endDate);

        if (!$start || $start->format('Y-m-d') !== $startDate) {
            throw new InvalidArgumentException(
                'Format tanggal mulai harus YYYY-MM-DD.'
            );
        }

        if (!$end || $end->format('Y-m-d') !== $endDate) {
            throw new InvalidArgumentException(
                'Format tanggal selesai harus YYYY-MM-DD.'
            );
        }

        if ($end < $start) {
            throw new InvalidArgumentException(
                'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.'
            );
        }

        return [
            'name' => $name,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status' => $status
        ];
    }
}