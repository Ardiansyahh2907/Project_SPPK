<?php

namespace App\Controllers;

use App\Services\DivisionService;
use InvalidArgumentException;
use PDOException;
use RuntimeException;
use Throwable;

class DivisionController
{
    private DivisionService $divisionService;

    public function __construct(DivisionService $divisionService)
    {
        $this->divisionService = $divisionService;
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
                'Data divisi berhasil diambil.',
                $this->divisionService->getAllDivisions()
            );
        } catch (Throwable $e) {
            return $this->response(
                500,
                'Gagal mengambil data divisi.'
            );
        }
    }

    public function show(int $id): array
    {
        try {
            return $this->response(
                200,
                'Detail divisi berhasil diambil.',
                $this->divisionService->getDivisionById($id)
            );
        } catch (InvalidArgumentException $e) {
            return $this->response(422, $e->getMessage());
        } catch (RuntimeException $e) {
            return $this->response(404, $e->getMessage());
        } catch (Throwable $e) {
            return $this->response(500, 'Gagal mengambil detail divisi.');
        }
    }

    public function store(array $input): array
    {
        try {
            $id = $this->divisionService->createDivision($input);

            return $this->response(
                201,
                'Divisi berhasil ditambahkan.',
                $this->divisionService->getDivisionById($id)
            );
        } catch (InvalidArgumentException $e) {
            return $this->response(422, $e->getMessage());
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return $this->response(
                    409,
                    'Nama divisi sudah digunakan.'
                );
            }

            return $this->response(500, 'Gagal menyimpan divisi.');
        } catch (Throwable $e) {
            return $this->response(500, 'Gagal menyimpan divisi.');
        }
    }

    public function update(int $id, array $input): array
    {
        try {
            $this->divisionService->updateDivision($id, $input);

            return $this->response(
                200,
                'Divisi berhasil diperbarui.',
                $this->divisionService->getDivisionById($id)
            );
        } catch (InvalidArgumentException $e) {
            return $this->response(422, $e->getMessage());
        } catch (RuntimeException $e) {
            return $this->response(404, $e->getMessage());
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return $this->response(409, 'Nama divisi sudah digunakan.');
            }

            return $this->response(500, 'Gagal memperbarui divisi.');
        } catch (Throwable $e) {
            return $this->response(500, 'Gagal memperbarui divisi.');
        }
    }

    public function destroy(int $id): array
    {
        try {
            $this->divisionService->deleteDivision($id);

            return $this->response(
                200,
                'Divisi berhasil dihapus.'
            );
        } catch (RuntimeException $e) {
            return $this->response(409, $e->getMessage());
        } catch (InvalidArgumentException $e) {
            return $this->response(422, $e->getMessage());
        } catch (Throwable $e) {
            return $this->response(500, 'Gagal menghapus divisi.');
        }
    }
}