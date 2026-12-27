<?php

namespace App\Repositories;

use App\Contracts\KpiRepositoryInterface;
use PDO;

class KpiRepository implements KpiRepositoryInterface
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    // =====================================================
    // EMPLOYEE: MENAMPILKAN KPI MILIK SENDIRI
    // =====================================================

    public function getEmployeeKpis(int $userId): array
    {
        $sql = "
            SELECT
                employee_targets.id AS target_id,
                kpis.id AS kpi_id,
                kpis.name AS nama,
                kpis.description AS deskripsi,
                kpis.measurement_unit AS satuan,
                kpis.weight AS bobot,
                employee_targets.target_value AS target,
                employee_targets.actual_value AS capaian,
                employee_targets.description AS keterangan,
                employee_targets.status,
                periods.id AS period_id,
                periods.name AS periode,
                periods.start_date,
                periods.end_date
            FROM employees
            INNER JOIN employee_targets
                ON employees.id = employee_targets.employee_id
            INNER JOIN kpis
                ON employee_targets.kpi_id = kpis.id
            INNER JOIN periods
                ON employee_targets.period_id = periods.id
            WHERE employees.user_id = :user_id
              AND periods.status = 'active'
            ORDER BY employee_targets.id DESC
        ";

        $statement = $this->connection->prepare($sql);
        $statement->execute(['user_id' => $userId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    // =====================================================
    // EMPLOYEE: MENGAMBIL TARGET KPI BERDASARKAN USER
    // =====================================================

    public function getTargetById(
        int $targetId,
        int $userId
    ): ?array {
        $sql = "
            SELECT
                employee_targets.id,
                employee_targets.target_value,
                employee_targets.actual_value
            FROM employee_targets
            INNER JOIN employees
                ON employee_targets.employee_id = employees.id
            WHERE employee_targets.id = :target_id
              AND employees.user_id = :user_id
            LIMIT 1
        ";

        $statement = $this->connection->prepare($sql);

        $statement->execute([
            'target_id' => $targetId,
            'user_id' => $userId
        ]);

        $result = $statement->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    // =====================================================
    // EMPLOYEE: UPDATE PROGRESS KPI
    // =====================================================

    public function updateProgress(
        int $targetId,
        int $userId,
        float $actualValue,
        string $status
    ): bool {
        $sql = "
            UPDATE employee_targets
            INNER JOIN employees
                ON employee_targets.employee_id = employees.id
            SET
                employee_targets.actual_value = :actual_value,
                employee_targets.status = :status
            WHERE employee_targets.id = :target_id
              AND employees.user_id = :user_id
        ";

        $statement = $this->connection->prepare($sql);

        return $statement->execute([
            'actual_value' => $actualValue,
            'status' => $status,
            'target_id' => $targetId,
            'user_id' => $userId
        ]);
    }

    // =====================================================
    // CRUD KPI: MENAMPILKAN SEMUA KPI
    // =====================================================

    public function getAll(): array
    {
        $sql = "
            SELECT
                kpis.id,
                kpis.division_id,
                divisions.name AS division_name,
                kpis.name,
                kpis.description,
                kpis.measurement_unit,
                kpis.weight,
                kpis.created_at,
                kpis.updated_at
            FROM kpis
            LEFT JOIN divisions
                ON kpis.division_id = divisions.id
            ORDER BY kpis.id DESC
        ";

        return $this->connection
            ->query($sql)
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    // =====================================================
    // CRUD KPI: DETAIL KPI
    // =====================================================

    public function findById(int $id): ?array
    {
        $sql = "
            SELECT
                kpis.id,
                kpis.division_id,
                divisions.name AS division_name,
                kpis.name,
                kpis.description,
                kpis.measurement_unit,
                kpis.weight,
                kpis.created_at,
                kpis.updated_at
            FROM kpis
            LEFT JOIN divisions
                ON kpis.division_id = divisions.id
            WHERE kpis.id = :id
            LIMIT 1
        ";

        $statement = $this->connection->prepare($sql);
        $statement->execute(['id' => $id]);

        $result = $statement->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    // =====================================================
    // CRUD KPI: TAMBAH KPI
    // =====================================================

    public function create(array $data): int
    {
        $sql = "
            INSERT INTO kpis (
                division_id,
                name,
                description,
                measurement_unit,
                weight
            ) VALUES (
                :division_id,
                :name,
                :description,
                :measurement_unit,
                :weight
            )
        ";

        $statement = $this->connection->prepare($sql);

        $statement->execute([
            'division_id' => $data['division_id'],
            'name' => $data['name'],
            'description' => $data['description'],
            'measurement_unit' => $data['measurement_unit'],
            'weight' => $data['weight']
        ]);

        return (int) $this->connection->lastInsertId();
    }

    // =====================================================
    // CRUD KPI: UPDATE KPI
    // =====================================================

    public function update(int $id, array $data): bool
    {
        $sql = "
            UPDATE kpis
            SET
                division_id = :division_id,
                name = :name,
                description = :description,
                measurement_unit = :measurement_unit,
                weight = :weight
            WHERE id = :id
        ";

        $statement = $this->connection->prepare($sql);

        return $statement->execute([
            'id' => $id,
            'division_id' => $data['division_id'],
            'name' => $data['name'],
            'description' => $data['description'],
            'measurement_unit' => $data['measurement_unit'],
            'weight' => $data['weight']
        ]);
    }

    // =====================================================
    // CRUD KPI: HAPUS KPI
    // =====================================================

    public function delete(int $id): bool
    {
        $sql = "
            DELETE FROM kpis
            WHERE id = :id
        ";

        $statement = $this->connection->prepare($sql);
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }
}