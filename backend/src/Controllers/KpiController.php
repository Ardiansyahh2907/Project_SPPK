<?php

namespace App\Controllers;

use App\Services\KpiService;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class KpiController
{
    private KpiService $kpiService;

    public function __construct(KpiService $kpiService)
    {
        $this->kpiService = $kpiService;
    }

    private function response(
        int $status,
        string $message,
        $data = null
    ): array {
        return [
            'status' => $status,
            'message' => $message,
            'data' => $data
        ];
    }

    // =====================================================
    // EMPLOYEE: KPI MILIK SENDIRI
    // =====================================================

    public function index(int $userId): array
    {
        try {
            $data = $this->kpiService->getEmployeeKpis($userId);

            return $this->response(
                200,
                count($data['kpi']) > 0
                    ? 'Data KPI berhasil diambil.'
                    : 'Belum ada KPI pada periode aktif.',
                $data
            );
        } catch (Throwable $e) {
            return $this->response(
                500,
                'Gagal mengambil data KPI.'
            );
        }
    }

    // =====================================================
    // EMPLOYEE: UPDATE PROGRESS KPI
    // =====================================================

    public function updateProgress(
        int $targetId,
        int $userId,
        array $data
    ): array {
        try {
            $result = $this->kpiService->updateProgress(
                $targetId,
                $userId,
                $data['actual_value'] ?? null
            );

            return $this->response(
                200,
                'Progres KPI berhasil diperbarui.',
                $result
            );
        } catch (InvalidArgumentException $e) {
            $status = $e->getMessage() === 'Target KPI tidak ditemukan.'
                ? 404
                : 422;

            return $this->response(
                $status,
                $e->getMessage()
            );
        } catch (Throwable $e) {
            return $this->response(
                500,
                'Gagal memperbarui progres KPI.'
            );
        }
    }

    // =====================================================
    // CRUD KPI: LIST
    // =====================================================

    public function manageIndex(): array
    {
        try {
            return $this->response(
                200,
                'Data KPI berhasil diambil.',
                $this->kpiService->getAllKpis()
            );
        } catch (Throwable $e) {
            return $this->response(
                500,
                'Gagal mengambil data KPI.'
            );
        }
    }

    // =====================================================
    // CRUD KPI: DETAIL
    // =====================================================

    public function show(int $id): array
    {
        try {
            return $this->response(
                200,
                'Detail KPI berhasil diambil.',
                $this->kpiService->getKpiById($id)
            );
        } catch (InvalidArgumentException $e) {
            return $this->response(422, $e->getMessage());
        } catch (RuntimeException $e) {
            return $this->response(404, $e->getMessage());
        } catch (Throwable $e) {
            return $this->response(
                500,
                'Gagal mengambil detail KPI.'
            );
        }
    }

    // =====================================================
    // CRUD KPI: CREATE
    // =====================================================

    public function store(array $data): array
    {
        try {
            $id = $this->kpiService->createKpi($data);

            return $this->response(
                201,
                'KPI berhasil ditambahkan.',
                ['id' => $id]
            );
        } catch (InvalidArgumentException $e) {
            return $this->response(422, $e->getMessage());
        } catch (Throwable $e) {
            return $this->response(
                500,
                'Gagal menambahkan KPI. Pastikan divisi yang dipilih tersedia.'
            );
        }
    }

    // =====================================================
    // CRUD KPI: UPDATE
    // =====================================================

    public function update(int $id, array $data): array
    {
        try {
            $this->kpiService->updateKpi($id, $data);

            return $this->response(
                200,
                'KPI berhasil diperbarui.'
            );
        } catch (InvalidArgumentException $e) {
            return $this->response(422, $e->getMessage());
        } catch (RuntimeException $e) {
            return $this->response(404, $e->getMessage());
        } catch (Throwable $e) {
            return $this->response(
                500,
                'Gagal memperbarui KPI. Pastikan divisi yang dipilih tersedia.'
            );
        }
    }

    // =====================================================
    // CRUD KPI: DELETE
    // =====================================================

    public function destroy(int $id): array
    {
        try {
            $this->kpiService->deleteKpi($id);

            return $this->response(
                200,
                'KPI berhasil dihapus.'
            );
        } catch (InvalidArgumentException $e) {
            return $this->response(422, $e->getMessage());
        } catch (RuntimeException $e) {
            $status = $e->getMessage() === 'Data KPI tidak ditemukan.'
                ? 404
                : 409;

            return $this->response(
                $status,
                $e->getMessage()
            );
        } catch (Throwable $e) {
            return $this->response(
                500,
                'Gagal menghapus KPI.'
            );
        }
    }
}