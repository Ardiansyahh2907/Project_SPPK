<?php

namespace App\Controllers;

use App\Services\EmployeeService;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class EmployeeController
{
    private EmployeeService $employeeService;

    public function __construct(EmployeeService $employeeService)
    {
        $this->employeeService = $employeeService;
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

    // Menampilkan seluruh karyawan
    public function index(): array
    {
        try {
            return $this->response(
                200,
                'Data karyawan berhasil diambil.',
                $this->employeeService->getAllEmployees()
            );
        } catch (Throwable $e) {
            return $this->response(
                500,
                'Gagal mengambil data karyawan.'
            );
        }
    }

    // Menampilkan detail karyawan
    public function show(int $id): array
    {
        try {
            return $this->response(
                200,
                'Detail karyawan berhasil diambil.',
                $this->employeeService->getEmployeeById($id)
            );
        } catch (InvalidArgumentException $e) {
            return $this->response(422, $e->getMessage());
        } catch (RuntimeException $e) {
            return $this->response(404, $e->getMessage());
        } catch (Throwable $e) {
            return $this->response(
                500,
                'Gagal mengambil detail karyawan.'
            );
        }
    }

    // Menambahkan karyawan
    public function store(array $data): array
    {
        try {
            $id = $this->employeeService->createEmployee($data);

            return $this->response(
                201,
                'Karyawan berhasil ditambahkan.',
                ['id' => $id]
            );
        } catch (InvalidArgumentException $e) {
            return $this->response(422, $e->getMessage());
        } catch (RuntimeException $e) {
            return $this->response(409, $e->getMessage());
        } catch (Throwable $e) {
            return $this->response(
                500,
                'Gagal menambahkan karyawan.'
            );
        }
    }

    // Memperbarui karyawan
    public function update(int $id, array $data): array
    {
        try {
            $this->employeeService->updateEmployee($id, $data);

            return $this->response(
                200,
                'Data karyawan berhasil diperbarui.'
            );
        } catch (InvalidArgumentException $e) {
            return $this->response(422, $e->getMessage());
        } catch (RuntimeException $e) {
            $status = $e->getMessage() === 'Data karyawan tidak ditemukan.'
                ? 404
                : 409;

            return $this->response($status, $e->getMessage());
        } catch (Throwable $e) {
            return $this->response(
                500,
                'Gagal memperbarui data karyawan.'
            );
        }
    }

    // Menghapus karyawan
    public function destroy(int $id): array
    {
        try {
            $this->employeeService->deleteEmployee($id);

            return $this->response(
                200,
                'Data karyawan berhasil dihapus.'
            );
        } catch (InvalidArgumentException $e) {
            return $this->response(422, $e->getMessage());
        } catch (RuntimeException $e) {
            $status = $e->getMessage() === 'Data karyawan tidak ditemukan.'
                ? 404
                : 409;

            return $this->response($status, $e->getMessage());
        } catch (Throwable $e) {
            return $this->response(
                500,
                'Gagal menghapus data karyawan.'
            );
        }
    }
}
