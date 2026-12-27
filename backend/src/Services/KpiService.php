<?php

namespace App\Services;

use App\Contracts\KpiRepositoryInterface;
use InvalidArgumentException;
use PDOException;
use RuntimeException;

class KpiService
{
    private KpiRepositoryInterface $kpiRepository;

    public function __construct(
        KpiRepositoryInterface $kpiRepository
    ) {
        $this->kpiRepository = $kpiRepository;
    }

    // =====================================================
    // EMPLOYEE: MENGAMBIL KPI DAN MENGHITUNG SKOR
    // =====================================================

    public function getEmployeeKpis(int $userId): array
    {
        $kpis = $this->kpiRepository->getEmployeeKpis($userId);

        $totalWeight = 0;
        $totalScore = 0;

        foreach ($kpis as &$kpi) {
            $target = (float) $kpi['target'];
            $actual = (float) ($kpi['capaian'] ?? 0);
            $weight = (float) $kpi['bobot'];

            $percentage = $target > 0
                ? min(($actual / $target) * 100, 100)
                : 0;

            $kpi['target'] = $target;
            $kpi['capaian'] = $actual;
            $kpi['bobot'] = $weight;
            $kpi['persentase'] = round($percentage, 2);

            $totalWeight += $weight;
            $totalScore += $percentage * $weight;
        }

        unset($kpi);

        $score = $totalWeight > 0
            ? round($totalScore / $totalWeight, 2)
            : 0;

        return [
            'skor' => $score,
            'total_kpi' => count($kpis),
            'kpi' => $kpis
        ];
    }

    // =====================================================
    // EMPLOYEE: UPDATE PROGRESS KPI
    // =====================================================

    public function updateProgress(
        int $targetId,
        int $userId,
        mixed $actualValue
    ): array {
        if (
            !is_numeric($actualValue) ||
            !is_finite((float) $actualValue) ||
            (float) $actualValue < 0
        ) {
            throw new InvalidArgumentException(
                'Capaian harus berupa angka dan tidak boleh negatif.'
            );
        }

        $target = $this->kpiRepository->getTargetById(
            $targetId,
            $userId
        );

        if ($target === null) {
            throw new InvalidArgumentException(
                'Target KPI tidak ditemukan.'
            );
        }

        $actualValue = (float) $actualValue;
        $targetValue = (float) $target['target_value'];

        $status = $actualValue >= $targetValue
            ? 'completed'
            : ($actualValue > 0 ? 'in_progress' : 'pending');

        $this->kpiRepository->updateProgress(
            $targetId,
            $userId,
            $actualValue,
            $status
        );

        return [
            'target_id' => $targetId,
            'target' => $targetValue,
            'capaian' => $actualValue,
            'persentase' => $targetValue > 0
                ? round(($actualValue / $targetValue) * 100, 2)
                : 0,
            'status' => $status
        ];
    }

    // =====================================================
    // CRUD KPI: MENAMPILKAN SEMUA KPI
    // =====================================================

    public function getAllKpis(): array
    {
        return $this->kpiRepository->getAll();
    }

    // =====================================================
    // CRUD KPI: DETAIL KPI
    // =====================================================

    public function getKpiById(int $id): array
    {
        if ($id <= 0) {
            throw new InvalidArgumentException(
                'ID KPI tidak valid.'
            );
        }

        $kpi = $this->kpiRepository->findById($id);

        if ($kpi === null) {
            throw new RuntimeException(
                'Data KPI tidak ditemukan.'
            );
        }

        return $kpi;
    }

    // =====================================================
    // CRUD KPI: TAMBAH KPI
    // =====================================================

    public function createKpi(array $data): int
    {
        $validatedData = $this->validateKpi($data);

        return $this->kpiRepository->create($validatedData);
    }

    // =====================================================
    // CRUD KPI: UPDATE KPI
    // =====================================================

    public function updateKpi(int $id, array $data): bool
    {
        $this->getKpiById($id);

        $validatedData = $this->validateKpi($data);

        return $this->kpiRepository->update(
            $id,
            $validatedData
        );
    }

    // =====================================================
    // CRUD KPI: HAPUS KPI
    // =====================================================

    public function deleteKpi(int $id): bool
    {
        $this->getKpiById($id);

        try {
            return $this->kpiRepository->delete($id);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException(
                    'KPI tidak dapat dihapus karena masih digunakan oleh target karyawan.'
                );
            }

            throw $e;
        }
    }

    // =====================================================
    // VALIDASI DATA KPI
    // =====================================================

    private function validateKpi(array $data): array
    {
        $name = trim($data['name'] ?? '');
        $description = trim($data['description'] ?? '');
        $measurementUnit = trim(
            $data['measurement_unit'] ?? ''
        );

        $divisionId = $data['division_id'] ?? null;
        $weight = $data['weight'] ?? null;

        if ($name === '') {
            throw new InvalidArgumentException(
                'Nama KPI wajib diisi.'
            );
        }

        if (strlen($name) > 150) {
            throw new InvalidArgumentException(
                'Nama KPI maksimal 150 karakter.'
            );
        }

        if (strlen($description) > 65535) {
            throw new InvalidArgumentException(
                'Deskripsi KPI terlalu panjang.'
            );
        }

        if (strlen($measurementUnit) > 50) {
            throw new InvalidArgumentException(
                'Satuan pengukuran maksimal 50 karakter.'
            );
        }

        if (
            $divisionId !== null &&
            $divisionId !== '' &&
            (
                !filter_var(
                    $divisionId,
                    FILTER_VALIDATE_INT
                ) ||
                (int) $divisionId <= 0
            )
        ) {
            throw new InvalidArgumentException(
                'ID divisi tidak valid.'
            );
        }

        if (
            $weight === null ||
            !is_numeric($weight) ||
            !is_finite((float) $weight) ||
            (float) $weight < 0 ||
            (float) $weight > 100
        ) {
            throw new InvalidArgumentException(
                'Bobot KPI harus berupa angka antara 0 sampai 100.'
            );
        }

        return [
            'division_id' => (
                $divisionId === null || $divisionId === ''
            ) ? null : (int) $divisionId,

            'name' => $name,

            'description' => $description !== ''
                ? $description
                : null,

            'measurement_unit' => $measurementUnit !== ''
                ? $measurementUnit
                : null,

            'weight' => (float) $weight
        ];
    }
}
