<?php

namespace App\Repositories;

use App\Contracts\SelfAssessmentRepositoryInterface;
use PDO;

class SelfAssessmentRepository implements SelfAssessmentRepositoryInterface
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    public function getByUser(int $userId): array
    {
        $sql = "
            SELECT
                sa.id,
                sa.employee_id,
                sa.employee_target_id,
                sa.period_id,
                sa.rating,
                sa.notes,
                sa.created_at,
                sa.updated_at,
                k.name AS kpi_name,
                p.name AS period_name
            FROM self_assessments sa
            INNER JOIN employee_targets et
                ON sa.employee_target_id = et.id
            INNER JOIN employees e
                ON sa.employee_id = e.id
            INNER JOIN kpis k
                ON et.kpi_id = k.id
            INNER JOIN periods p
                ON sa.period_id = p.id
            WHERE e.user_id = :user_id
            ORDER BY sa.id DESC
        ";

        $statement = $this->connection->prepare($sql);
        $statement->execute(['user_id' => $userId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAll(): array
    {
        $sql = "
            SELECT
                sa.id,
                sa.employee_id,
                e.name AS employee_name,
                sa.employee_target_id,
                sa.period_id,
                sa.rating,
                sa.notes,
                sa.created_at,
                sa.updated_at,
                k.name AS kpi_name,
                p.name AS period_name
            FROM self_assessments sa
            INNER JOIN employee_targets et
                ON sa.employee_target_id = et.id
            INNER JOIN employees e
                ON sa.employee_id = e.id
            INNER JOIN kpis k
                ON et.kpi_id = k.id
            INNER JOIN periods p
                ON sa.period_id = p.id
            ORDER BY sa.id DESC
        ";

        return $this->connection->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findTargetForUser(int $targetId, int $userId): ?array
    {
        $sql = "
            SELECT
                employee_targets.id AS employee_target_id,
                employee_targets.employee_id,
                employee_targets.period_id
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

    public function create(array $data): int
    {
        $sql = "
            INSERT INTO self_assessments (
                employee_id,
                employee_target_id,
                period_id,
                rating,
                notes
            ) VALUES (
                :employee_id,
                :employee_target_id,
                :period_id,
                :rating,
                :notes
            )
        ";

        $statement = $this->connection->prepare($sql);
        $statement->execute([
            'employee_id' => $data['employee_id'],
            'employee_target_id' => $data['employee_target_id'],
            'period_id' => $data['period_id'],
            'rating' => $data['rating'],
            'notes' => $data['notes']
        ]);

        return (int) $this->connection->lastInsertId();
    }
}
