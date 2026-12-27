<?php

namespace App\Controllers;

use App\Services\EmployeeTargetService;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class EmployeeTargetController
{
    private EmployeeTargetService $targetService;

    public function __construct(EmployeeTargetService $targetService)
    {
        $this->targetService = $targetService;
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

    // Menampilkan seluruh target
    public function index(): array
    {
        try {
            return $this->response(
                200,
                'Data target karyawan berhasil diambil.',
                $this->targetService->getAllTargets()
            );
        } catch (Throwable $e) {
            return $this->response(
                500,
                'Gagal mengambil data target.'
            );
        }
    }

    // Menampilkan detail target
    public function show(int $id): array
    {
        try {
            return $this->response(
                200,
                'Detail target berhasil diambil.',
                $this->targetService->getTargetById($id)
            );
        } catch (InvalidArgumentException $e) {
            return $this->response(422, $e->getMessage());
        } catch (RuntimeException $e) {
            return $this->response(404, $e->getMessage());
        } catch (Throwable $e) {
            return $this->response(
                500,
                'Gagal mengambil detail target.'
            );
        }
    }

    // Menambahkan target
    public function store(array $data): array
    {
        try {
            $id = $this->targetService->createTarget($data);

            return $this->response(
                201,
                'Target karyawan berhasil ditambahkan.',
                ['id' => $id]
            );
        } catch (InvalidArgumentException $e) {
            return $this->response(422, $e->getMessage());
        } catch (RuntimeException $e) {
            return $this->response(409, $e->getMessage());
        } catch (Throwable $e) {
            return $this->response(
                500,
                'Gagal menambahkan target karyawan.'
            );
        }
    }

    // Memperbarui target
    public function update(int $id, array $data): array
    {
        try {
            $this->targetService->updateTarget($id, $data);

            return $this->response(
                200,
                'Target karyawan berhasil diperbarui.'
            );
        } catch (InvalidArgumentException $e) {
            return $this->response(422, $e->getMessage());
        } catch (RuntimeException $e) {
            $status = $e->getMessage() === 'Target karyawan tidak ditemukan.'
                ? 404
                : 409;

            return $this->response($status, $e->getMessage());
        } catch (Throwable $e) {
            return $this->response(
                500,
                'Gagal memperbarui target karyawan.'
            );
        }
    }

    // Menghapus target
    public function destroy(int $id): array
    {
        try {
            $this->targetService->deleteTarget($id);

            return $this->response(
                200,
                'Target karyawan berhasil dihapus.'
            );
        } catch (InvalidArgumentException $e) {
            return $this->response(422, $e->getMessage());
        } catch (RuntimeException $e) {
            $status = $e->getMessage() === 'Target karyawan tidak ditemukan.'
                ? 404
                : 409;

            return $this->response($status, $e->getMessage());
        } catch (Throwable $e) {
            return $this->response(
                500,
                'Gagal menghapus target karyawan.'
            );
        }
    }
}