<?php

namespace App\Controllers;

use App\Services\PeriodService;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class PeriodController
{
    private PeriodService $periodService;

    public function __construct(PeriodService $periodService)
    {
        $this->periodService = $periodService;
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

    public function index(): array
    {
        try {
            return $this->response(
                200,
                'Data periode berhasil diambil.',
                $this->periodService->getAllPeriods()
            );
        } catch (Throwable $e) {
            return $this->response(500, 'Gagal mengambil data periode.');
        }
    }

    public function show(int $id): array
    {
        try {
            return $this->response(
                200,
                'Detail periode berhasil diambil.',
                $this->periodService->getPeriodById($id)
            );
        } catch (InvalidArgumentException $e) {
            return $this->response(422, $e->getMessage());
        } catch (RuntimeException $e) {
            return $this->response(404, $e->getMessage());
        } catch (Throwable $e) {
            return $this->response(500, 'Gagal mengambil detail periode.');
        }
    }

    public function store(array $data): array
    {
        try {
            $id = $this->periodService->createPeriod($data);

            return $this->response(
                201,
                'Periode berhasil ditambahkan.',
                ['id' => $id]
            );
        } catch (InvalidArgumentException $e) {
            return $this->response(422, $e->getMessage());
        } catch (Throwable $e) {
            return $this->response(500, 'Gagal menambahkan periode.');
        }
    }

    public function update(int $id, array $data): array
    {
        try {
            $this->periodService->updatePeriod($id, $data);

            return $this->response(
                200,
                'Periode berhasil diperbarui.'
            );
        } catch (InvalidArgumentException $e) {
            return $this->response(422, $e->getMessage());
        } catch (RuntimeException $e) {
            return $this->response(404, $e->getMessage());
        } catch (Throwable $e) {
            return $this->response(500, 'Gagal memperbarui periode.');
        }
    }

    public function destroy(int $id): array
    {
        try {
            $this->periodService->deletePeriod($id);

            return $this->response(
                200,
                'Periode berhasil dihapus.'
            );
        } catch (InvalidArgumentException $e) {
            return $this->response(422, $e->getMessage());
        } catch (RuntimeException $e) {
            return $this->response(409, $e->getMessage());
        } catch (Throwable $e) {
            return $this->response(500, 'Gagal menghapus periode.');
        }
    }
}