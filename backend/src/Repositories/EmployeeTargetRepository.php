<?php

namespace App\Repositories;

use App\Contracts\EmployeeTargetRepositoryInterface;
use PDO;

class EmployeeTargetRepository implements EmployeeTargetRepositoryInterface
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    // Menampilkan seluruh target karyawan
    public function getAll(): array
    {
        $sql = "
            SELECT
                et.id,
                et.employee_id,
                employees.employee_code,
                employees.name AS employee_name,
                et.kpi_id,
                kpis.name AS kpi_name,
                et.period_id,
                periods.name AS period_name,
                et.target_value,
                et.actual_value,
                et.description,
                et.status,
                et.created_at,
                et.updated_at
            FROM employee_targets et
            INNER JOIN employees
                ON et.employee_id = employees.id
            INNER JOIN kpis
                ON et.kpi_id = kpis.id
            INNER JOIN periods
                ON et.period_id = periods.id
            ORDER BY et.id DESC
        ";

        return $this->connection
            ->query($sql)
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil detail target berdasarkan ID
    public function findById(int $id): ?array
    {
        $sql = "
            SELECT
                et.id,
                et.employee_id,
                employees.employee_code,
                employees.name AS employee_name,
                et.kpi_id,
                kpis.name AS kpi_name,
                et.period_id,
                periods.name AS period_name,
                et.target_value,
                et.actual_value,
                et.description,
                et.status,
                et.created_at,
                et.updated_at
            FROM employee_targets et
            INNER JOIN employees
                ON et.employee_id = employees.id
            INNER JOIN kpis
                ON et.kpi_id = kpis.id
            INNER JOIN periods
                ON et.period_id = periods.id
            WHERE et.id = :id
            LIMIT 1
        ";

        $statement = $this->connection->prepare($sql);
        $statement->execute(['id' => $id]);

        $result = $statement->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    // Menambahkan target karyawan
    public function create(array $data): int
    {
        $sql = "
            INSERT INTO employee_targets (
                employee_id,
                kpi_id,
                period_id,
                target_value,
                actual_value,
                description,
                status
            ) VALUES (
                :employee_id,
                :kpi_id,
                :period_id,
                :target_value,
                NULL,
                :description,
                'pending'
            )
        ";

        $statement = $this->connection->prepare($sql);

        $statement->execute([
            'employee_id' => $data['employee_id'],
            'kpi_id' => $data['kpi_id'],
            'period_id' => $data['period_id'],
            'target_value' => $data['target_value'],
            'description' => $data['description']
        ]);

        return (int) $this->connection->lastInsertId();
    }

    // Mengubah target karyawan
    public function update(int $id, array $data): bool
    {
        $sql = "
            UPDATE employee_targets
            SET
                employee_id = :employee_id,
                kpi_id = :kpi_id,
                period_id = :period_id,
                target_value = :target_value,
                description = :description
            WHERE id = :id
        ";

        $statement = $this->connection->prepare($sql);

        return $statement->execute([
            'id' => $id,
            'employee_id' => $data['employee_id'],
            'kpi_id' => $data['kpi_id'],
            'period_id' => $data['period_id'],
            'target_value' => $data['target_value'],
            'description' => $data['description']
        ]);
    }

    // Menghapus target karyawan
    public function delete(int $id): bool
    {
        $sql = "
            DELETE FROM employee_targets
            WHERE id = :id
        ";

        $statement = $this->connection->prepare($sql);
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }
}