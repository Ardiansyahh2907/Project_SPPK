<?php

namespace App\Repositories;

use App\Contracts\EmployeeRepositoryInterface;
use PDO;

class EmployeeRepository implements EmployeeRepositoryInterface
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    // Menampilkan seluruh karyawan
    public function getAll(): array
    {
        $sql = "
            SELECT
                employees.id,
                employees.user_id,
                employees.division_id,
                employees.employee_code,
                employees.name,
                employees.position,
                employees.email,
                employees.phone,
                employees.hire_date,
                employees.status,
                divisions.name AS division_name
            FROM employees
            LEFT JOIN divisions
                ON employees.division_id = divisions.id
            ORDER BY employees.id DESC
        ";

        return $this->connection
            ->query($sql)
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil detail karyawan
    public function findById(int $id): ?array
    {
        $sql = "
            SELECT
                employees.id,
                employees.user_id,
                employees.division_id,
                employees.employee_code,
                employees.name,
                employees.position,
                employees.email,
                employees.phone,
                employees.hire_date,
                employees.status,
                divisions.name AS division_name,
                employees.created_at,
                employees.updated_at
            FROM employees
            LEFT JOIN divisions
                ON employees.division_id = divisions.id
            WHERE employees.id = :id
            LIMIT 1
        ";

        $statement = $this->connection->prepare($sql);
        $statement->execute(['id' => $id]);

        $result = $statement->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    // Menambahkan karyawan
    public function create(array $data): int
    {
        $sql = "
            INSERT INTO employees (
                user_id,
                division_id,
                employee_code,
                name,
                position,
                email,
                phone,
                hire_date,
                status
            ) VALUES (
                :user_id,
                :division_id,
                :employee_code,
                :name,
                :position,
                :email,
                :phone,
                :hire_date,
                :status
            )
        ";

        $statement = $this->connection->prepare($sql);

        $statement->execute([
            'user_id' => $data['user_id'],
            'division_id' => $data['division_id'],
            'employee_code' => $data['employee_code'],
            'name' => $data['name'],
            'position' => $data['position'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'hire_date' => $data['hire_date'],
            'status' => $data['status']
        ]);

        return (int) $this->connection->lastInsertId();
    }

    // Mengubah data karyawan
    public function update(int $id, array $data): bool
    {
        $sql = "
            UPDATE employees
            SET
                user_id = :user_id,
                division_id = :division_id,
                employee_code = :employee_code,
                name = :name,
                position = :position,
                email = :email,
                phone = :phone,
                hire_date = :hire_date,
                status = :status
            WHERE id = :id
        ";

        $statement = $this->connection->prepare($sql);

        return $statement->execute([
            'id' => $id,
            'user_id' => $data['user_id'],
            'division_id' => $data['division_id'],
            'employee_code' => $data['employee_code'],
            'name' => $data['name'],
            'position' => $data['position'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'hire_date' => $data['hire_date'],
            'status' => $data['status']
        ]);
    }

    // Menghapus karyawan
    public function delete(int $id): bool
    {
        $sql = "
            DELETE FROM employees
            WHERE id = :id
        ";

        $statement = $this->connection->prepare($sql);
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }
}
