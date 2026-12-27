<?php

namespace App\Repositories;

use App\Contracts\FeedbackRepositoryInterface;
use PDO;

class FeedbackRepository implements FeedbackRepositoryInterface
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
                f.id,
                f.employee_id,
                e.name AS employee_name,
                f.sender_user_id,
                u.name AS sender_name,
                f.assessment_id,
                f.message,
                f.feedback_type,
                f.created_at
            FROM feedback f
            INNER JOIN employees e
                ON f.employee_id = e.id
            INNER JOIN users u
                ON f.sender_user_id = u.id
            ORDER BY f.id DESC
        ";

        return $this->connection
            ->query($sql)
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getForEmployee(int $userId): array
    {
        $sql = "
            SELECT
                f.id,
                f.message,
                f.feedback_type,
                f.assessment_id,
                f.created_at,
                u.name AS sender_name
            FROM feedback f
            INNER JOIN employees e
                ON f.employee_id = e.id
            INNER JOIN users u
                ON f.sender_user_id = u.id
            WHERE e.user_id = :user_id
            ORDER BY f.id DESC
        ";

        $statement = $this->connection->prepare($sql);

        $statement->execute([
            'user_id' => $userId
        ]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(array $data): int
    {
        $sql = "
            INSERT INTO feedback (
                employee_id,
                sender_user_id,
                assessment_id,
                message,
                feedback_type
            ) VALUES (
                :employee_id,
                :sender_user_id,
                :assessment_id,
                :message,
                :feedback_type
            )
        ";

        $statement = $this->connection->prepare($sql);

        $statement->execute([
            'employee_id' => $data['employee_id'],
            'sender_user_id' => $data['sender_user_id'],
            'assessment_id' => $data['assessment_id'],
            'message' => $data['message'],
            'feedback_type' => $data['feedback_type']
        ]);

        return (int) $this->connection->lastInsertId();
    }

    public function employeeExists(int $employeeId): bool
    {
        $statement = $this->connection->prepare("
            SELECT id
            FROM employees
            WHERE id = :id
            LIMIT 1
        ");

        $statement->execute([
            'id' => $employeeId
        ]);

        return $statement->fetchColumn() !== false;
    }

    public function assessmentBelongsToEmployee(
        int $assessmentId,
        int $employeeId
    ): bool {
        $statement = $this->connection->prepare("
            SELECT id
            FROM assessments
            WHERE id = :assessment_id
              AND employee_id = :employee_id
              AND status = 'finalized'
            LIMIT 1
        ");

        $statement->execute([
            'assessment_id' => $assessmentId,
            'employee_id' => $employeeId
        ]);

        return $statement->fetchColumn() !== false;
    }
}
