<?php

namespace App\Services;

use App\Contracts\EmployeeRepositoryInterface;
use InvalidArgumentException;
use PDOException;
use RuntimeException;

class EmployeeService
{
    private EmployeeRepositoryInterface $employeeRepository;

    public function __construct(
        EmployeeRepositoryInterface $employeeRepository
    ) {
        $this->employeeRepository = $employeeRepository;
    }

    // Mengambil seluruh karyawan
    public function getAllEmployees(): array
    {
        return $this->employeeRepository->getAll();
    }

    // Mengambil detail karyawan
    public function getEmployeeById(int $id): array
    {
        if ($id <= 0) {
            throw new InvalidArgumentException(
                'ID karyawan tidak valid.'
            );
        }

        $employee = $this->employeeRepository->findById($id);

        if ($employee === null) {
            throw new RuntimeException(
                'Data karyawan tidak ditemukan.'
            );
        }

        return $employee;
    }

    // Menambahkan karyawan
    public function createEmployee(array $data): int
    {
        $validatedData = $this->validateEmployee($data);

        try {
            return $this->employeeRepository->create($validatedData);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException(
                    'Gagal menambahkan karyawan. Periksa kode karyawan, akun pengguna, divisi, atau email yang digunakan.'
                );
            }

            throw $e;
        }
    }

    // Mengubah karyawan
    public function updateEmployee(int $id, array $data): bool
    {
        $this->getEmployeeById($id);

        $validatedData = $this->validateEmployee($data);

        try {
            return $this->employeeRepository->update(
                $id,
                $validatedData
            );
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException(
                    'Gagal memperbarui karyawan. Periksa kode karyawan, akun pengguna, divisi, atau email yang digunakan.'
                );
            }

            throw $e;
        }
    }

    // Menghapus karyawan
    public function deleteEmployee(int $id): bool
    {
        $this->getEmployeeById($id);

        try {
            return $this->employeeRepository->delete($id);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException(
                    'Karyawan tidak dapat dihapus karena masih memiliki target atau riwayat penilaian.'
                );
            }

            throw $e;
        }
    }

    // Validasi data karyawan
    private function validateEmployee(array $data): array
    {
        $employeeCode = trim($data['employee_code'] ?? '');
        $name = trim($data['name'] ?? '');
        $position = trim($data['position'] ?? '');

        $userId = $data['user_id'] ?? null;
        $divisionId = $data['division_id'] ?? null;

        $email = trim($data['email'] ?? '');
        $phone = trim($data['phone'] ?? '');
        $hireDate = trim($data['hire_date'] ?? '');
        $status = trim($data['status'] ?? 'active');

        // Validasi kode karyawan
        if ($employeeCode === '') {
            throw new InvalidArgumentException(
                'Kode karyawan wajib diisi.'
            );
        }

        if (strlen($employeeCode) > 30) {
            throw new InvalidArgumentException(
                'Kode karyawan maksimal 30 karakter.'
            );
        }

        // Validasi nama
        if ($name === '') {
            throw new InvalidArgumentException(
                'Nama karyawan wajib diisi.'
            );
        }

        if (strlen($name) > 100) {
            throw new InvalidArgumentException(
                'Nama karyawan maksimal 100 karakter.'
            );
        }

        // Validasi posisi
        if ($position === '') {
            throw new InvalidArgumentException(
                'Posisi karyawan wajib diisi.'
            );
        }

        if (strlen($position) > 100) {
            throw new InvalidArgumentException(
                'Posisi maksimal 100 karakter.'
            );
        }

        // Validasi user_id
        if (
            $userId !== null &&
            $userId !== '' &&
            (
                !filter_var($userId, FILTER_VALIDATE_INT) ||
                (int) $userId <= 0
            )
        ) {
            throw new InvalidArgumentException(
                'ID pengguna tidak valid.'
            );
        }

        // Validasi division_id
        if (
            $divisionId !== null &&
            $divisionId !== '' &&
            (
                !filter_var($divisionId, FILTER_VALIDATE_INT) ||
                (int) $divisionId <= 0
            )
        ) {
            throw new InvalidArgumentException(
                'ID divisi tidak valid.'
            );
        }

        // Validasi email
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException(
                'Format email tidak valid.'
            );
        }

        if (strlen($email) > 150) {
            throw new InvalidArgumentException(
                'Email maksimal 150 karakter.'
            );
        }

        // Validasi nomor telepon
        if (strlen($phone) > 25) {
            throw new InvalidArgumentException(
                'Nomor telepon maksimal 25 karakter.'
            );
        }

        // Validasi tanggal masuk
        if ($hireDate !== '') {
            $date = \DateTime::createFromFormat('!Y-m-d', $hireDate);

            if (!$date || $date->format('Y-m-d') !== $hireDate) {
                throw new InvalidArgumentException(
                    'Format tanggal masuk harus YYYY-MM-DD.'
                );
            }
        }

        // Validasi status
        if (!in_array($status, ['active', 'inactive'], true)) {
            throw new InvalidArgumentException(
                'Status karyawan harus active atau inactive.'
            );
        }

        return [
            'user_id' => (
                $userId === null || $userId === ''
            ) ? null : (int) $userId,

            'division_id' => (
                $divisionId === null || $divisionId === ''
            ) ? null : (int) $divisionId,

            'employee_code' => $employeeCode,
            'name' => $name,
            'position' => $position,
            'email' => $email !== '' ? $email : null,
            'phone' => $phone !== '' ? $phone : null,
            'hire_date' => $hireDate !== '' ? $hireDate : null,
            'status' => $status
        ];
    }
}
