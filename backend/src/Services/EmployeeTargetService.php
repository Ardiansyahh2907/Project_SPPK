<?php

namespace App\Services;

use App\Contracts\EmployeeTargetRepositoryInterface;
use InvalidArgumentException;
use PDOException;
use RuntimeException;

class EmployeeTargetService
{
    private EmployeeTargetRepositoryInterface $targetRepository;

    public function __construct(
        EmployeeTargetRepositoryInterface $targetRepository
    ) {
        $this->targetRepository = $targetRepository;
    }

    // Mengambil seluruh target
    public function getAllTargets(): array
    {
        return $this->targetRepository->getAll();
    }

    // Mengambil detail target
    public function getTargetById(int $id): array
    {
        if ($id <= 0) {
            throw new InvalidArgumentException(
                'ID target tidak valid.'
            );
        }

        $target = $this->targetRepository->findById($id);

        if ($target === null) {
            throw new RuntimeException(
                'Target karyawan tidak ditemukan.'
            );
        }

        return $target;
    }

    // Membuat target baru
    public function createTarget(array $data): int
    {
        $validatedData = $this->validateTarget($data);

        try {
            return $this->targetRepository->create($validatedData);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException(
                    'Target gagal dibuat. Periksa karyawan, KPI, periode, atau kemungkinan target duplikat.'
                );
            }

            throw $e;
        }
    }

    // Memperbarui target
    public function updateTarget(int $id, array $data): bool
    {
        $this->getTargetById($id);

        $validatedData = $this->validateTarget($data);

        try {
            return $this->targetRepository->update(
                $id,
                $validatedData
            );
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException(
                    'Target gagal diperbarui. Periksa relasi atau kemungkinan target duplikat.'
                );
            }

            throw $e;
        }
    }

    // Menghapus target
    public function deleteTarget(int $id): bool
    {
        $this->getTargetById($id);

        try {
            return $this->targetRepository->delete($id);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException(
                    'Target tidak dapat dihapus karena sudah digunakan dalam rincian penilaian.'
                );
            }

            throw $e;
        }
    }

    // Validasi input target
    private function validateTarget(array $data): array
    {
        $employeeId = $data['employee_id'] ?? null;
        $kpiId = $data['kpi_id'] ?? null;
        $periodId = $data['period_id'] ?? null;
        $targetValue = $data['target_value'] ?? null;
        $description = trim($data['description'] ?? '');

        if (
            !filter_var($employeeId, FILTER_VALIDATE_INT) ||
            (int) $employeeId <= 0
        ) {
            throw new InvalidArgumentException(
                'ID karyawan wajib berupa angka positif.'
            );
        }

        if (
            !filter_var($kpiId, FILTER_VALIDATE_INT) ||
            (int) $kpiId <= 0
        ) {
            throw new InvalidArgumentException(
                'ID KPI wajib berupa angka positif.'
            );
        }

        if (
            !filter_var($periodId, FILTER_VALIDATE_INT) ||
            (int) $periodId <= 0
        ) {
            throw new InvalidArgumentException(
                'ID periode wajib berupa angka positif.'
            );
        }

        if (
            $targetValue === null ||
            !is_numeric($targetValue) ||
            !is_finite((float) $targetValue) ||
            (float) $targetValue < 0
        ) {
            throw new InvalidArgumentException(
                'Nilai target harus berupa angka dan tidak boleh negatif.'
            );
        }

        if (strlen($description) > 65535) {
            throw new InvalidArgumentException(
                'Keterangan target terlalu panjang.'
            );
        }

        return [
            'employee_id' => (int) $employeeId,
            'kpi_id' => (int) $kpiId,
            'period_id' => (int) $periodId,
            'target_value' => (float) $targetValue,
            'description' => $description !== ''
                ? $description
                : null
        ];
    }
}