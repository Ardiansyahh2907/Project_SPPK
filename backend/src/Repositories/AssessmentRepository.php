<?php

namespace App\Repositories;

use PDO;
use App\Contracts\AssessmentRepositoryInterface;

class AssessmentRepository implements AssessmentRepositoryInterface
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    public function getAll(): array
    {
        $sql = "
            SELECT
                a.id,
                a.employee_id,
                e.employee_code,
                e.name AS employee_name,
                a.period_id,
                p.name AS period_name,
                a.assessor_user_id,
                u.name AS assessor_name,
                a.total_score,
                a.notes,
                a.status,
                a.assessed_at,
                a.created_at
            FROM assessments a
            INNER JOIN employees e ON a.employee_id = e.id
            INNER JOIN periods p ON a.period_id = p.id
            INNER JOIN users u ON a.assessor_user_id = u.id
            ORDER BY a.id DESC
        ";

        return $this->connection->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getForEmployee(int $userId): array
    {
        $sql = "
            SELECT
                a.id,
                a.employee_id,
                e.employee_code,
                e.name AS employee_name,
                a.period_id,
                p.name AS period_name,
                a.assessor_user_id,
                u.name AS assessor_name,
                a.total_score,
                a.notes,
                a.status,
                a.assessed_at,
                a.created_at
            FROM assessments a
            INNER JOIN employees e ON a.employee_id = e.id
            INNER JOIN periods p ON a.period_id = p.id
            INNER JOIN users u ON a.assessor_user_id = u.id
            WHERE e.user_id = :user_id
              AND a.status IN ('submitted', 'finalized')
            ORDER BY a.id DESC
        ";

        $statement = $this->connection->prepare($sql);
        $statement->execute(['user_id' => $userId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(int $id): ?array
    {
        $sql = "
            SELECT
                a.*,
                e.name AS employee_name,
                e.employee_code,
                p.name AS period_name,
                u.name AS assessor_name
            FROM assessments a
            INNER JOIN employees e ON a.employee_id = e.id
            INNER JOIN periods p ON a.period_id = p.id
            INNER JOIN users u ON a.assessor_user_id = u.id
            WHERE a.id = :id
            LIMIT 1
        ";

        $statement = $this->connection->prepare($sql);
        $statement->execute(['id' => $id]);

        $result = $statement->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    public function findForEmployee(int $assessmentId, int $userId): ?array
    {
        $sql = "
            SELECT
                a.*,
                e.name AS employee_name,
                e.employee_code,
                p.name AS period_name,
                u.name AS assessor_name
            FROM assessments a
            INNER JOIN employees e ON a.employee_id = e.id
            INNER JOIN periods p ON a.period_id = p.id
            INNER JOIN users u ON a.assessor_user_id = u.id
            WHERE a.id = :assessment_id
              AND e.user_id = :user_id
            LIMIT 1
        ";

        $statement = $this->connection->prepare($sql);
        $statement->execute([
            'assessment_id' => $assessmentId,
            'user_id' => $userId
        ]);

        $result = $statement->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    public function getDetails(int $assessmentId): array
    {
        $sql = "
            SELECT
                ad.id,
                ad.assessment_id,
                ad.employee_target_id,
                ad.score,
                ad.notes,
                k.name AS kpi_name,
                et.target_value,
                et.actual_value,
                k.weight
            FROM assessment_details ad
            INNER JOIN employee_targets et
                ON ad.employee_target_id = et.id
            INNER JOIN kpis k
                ON et.kpi_id = k.id
            WHERE ad.assessment_id = :assessment_id
            ORDER BY ad.id ASC
        ";

        $statement = $this->connection->prepare($sql);
        $statement->execute(['assessment_id' => $assessmentId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(array $data): int
    {
        $sql = "
            INSERT INTO assessments (
                employee_id,
                period_id,
                assessor_user_id,
                notes,
                status
            ) VALUES (
                :employee_id,
                :period_id,
                :assessor_user_id,
                :notes,
                'draft'
            )
        ";

        $statement = $this->connection->prepare($sql);
        $statement->execute([
            'employee_id' => $data['employee_id'],
            'period_id' => $data['period_id'],
            'assessor_user_id' => $data['assessor_user_id'],
            'notes' => $data['notes'] ?? null
        ]);

        return (int) $this->connection->lastInsertId();
    }

    public function employeeExists(int $employeeId): bool
    {
        $statement = $this->connection->prepare(
            "SELECT id FROM employees WHERE id = :id LIMIT 1"
        );

        $statement->execute(['id' => $employeeId]);

        return $statement->fetch() !== false;
    }

    public function periodExists(int $periodId): bool
    {
        $statement = $this->connection->prepare(
            "SELECT id FROM periods WHERE id = :id LIMIT 1"
        );

        $statement->execute(['id' => $periodId]);

        return $statement->fetch() !== false;
    }

    public function targetsBelongToEmployee(
        array $targetIds,
        int $employeeId,
        int $periodId
    ): bool {
        if (count($targetIds) === 0) {
            return false;
        }

        $placeholders = implode(',', array_fill(0, count($targetIds), '?'));

        $sql = "
            SELECT COUNT(*)
            FROM employee_targets
            WHERE employee_id = ?
              AND period_id = ?
              AND id IN ($placeholders)
        ";

        $statement = $this->connection->prepare($sql);
        $statement->execute([
            $employeeId,
            $periodId,
            ...$targetIds
        ]);

        return (int) $statement->fetchColumn() === count($targetIds);
    }

    public function saveDetails(int $assessmentId, array $details): float
    {
        $this->connection->beginTransaction();

        try {
            $delete = $this->connection->prepare(
                "DELETE FROM assessment_details WHERE assessment_id = :id"
            );

            $delete->execute(['id' => $assessmentId]);

            $insert = $this->connection->prepare("
                INSERT INTO assessment_details (
                    assessment_id,
                    employee_target_id,
                    score,
                    notes
                ) VALUES (
                    :assessment_id,
                    :employee_target_id,
                    :score,
                    :notes
                )
            ");

            foreach ($details as $detail) {
                $insert->execute([
                    'assessment_id' => $assessmentId,
                    'employee_target_id' => $detail['employee_target_id'],
                    'score' => $detail['score'],
                    'notes' => $detail['notes'] ?? null
                ]);
            }

            $calculate = $this->connection->prepare("
                SELECT
                    CASE
                        WHEN SUM(k.weight) > 0
                        THEN SUM(ad.score * k.weight) / SUM(k.weight)
                        ELSE 0
                    END
                FROM assessment_details ad
                INNER JOIN employee_targets et
                    ON ad.employee_target_id = et.id
                INNER JOIN kpis k
                    ON et.kpi_id = k.id
                WHERE ad.assessment_id = :assessment_id
            ");

            $calculate->execute([
                'assessment_id' => $assessmentId
            ]);

            $totalScore = round(
                (float) $calculate->fetchColumn(),
                2
            );

            $update = $this->connection->prepare("
                UPDATE assessments
                SET total_score = :score
                WHERE id = :id
            ");

            $update->execute([
                'score' => $totalScore,
                'id' => $assessmentId
            ]);

            $this->connection->commit();

            return $totalScore;

        } catch (\Throwable $e) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $e;
        }
    }

    public function updateStatus(int $id, string $status): bool
    {
        $sql = "
            UPDATE assessments
            SET
                status = :status,
                assessed_at = CASE
                    WHEN :status_date IN ('submitted', 'finalized')
                    THEN NOW()
                    ELSE assessed_at
                END
            WHERE id = :id
        ";

        $statement = $this->connection->prepare($sql);

        return $statement->execute([
            'status' => $status,
            'status_date' => $status,
            'id' => $id
        ]);
    }

    public function updateNotes(int $id, ?string $notes): bool
    {
        $sql = "
            UPDATE assessments
            SET notes = :notes
            WHERE id = :id
        ";

        $statement = $this->connection->prepare($sql);

        return $statement->execute([
            'notes' => $notes,
            'id' => $id
        ]);
    }

    public function delete(int $id): bool
    {
        $sql = "DELETE FROM assessments WHERE id = :id";

        $statement = $this->connection->prepare($sql);
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }
}
