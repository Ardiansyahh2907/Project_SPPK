<?php

namespace App\Repositories;

use App\Contracts\ActivityLogRepositoryInterface;
use PDO;

class ActivityLogRepository implements ActivityLogRepositoryInterface
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    public function getAll(int $limit = 100): array
    {
        $limit = max(1, min($limit, 500));

        $sql = "
            SELECT
                al.id,
                al.user_id,
                u.name AS user_name,
                r.name AS role_name,
                al.activity,
                al.details,
                al.ip_address,
                al.created_at
            FROM activity_logs al
            LEFT JOIN users u ON al.user_id = u.id
            LEFT JOIN roles r ON u.role_id = r.id
            ORDER BY al.id DESC
            LIMIT :limit
        ";

        $statement = $this->connection->prepare($sql);
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(array $data): int
    {
        $sql = "
            INSERT INTO activity_logs (
                user_id,
                activity,
                details,
                ip_address
            ) VALUES (
                :user_id,
                :activity,
                :details,
                :ip_address
            )
        ";

        $statement = $this->connection->prepare($sql);

        $statement->execute([
            'user_id' => $data['user_id'],
            'activity' => $data['activity'],
            'details' => $data['details'],
            'ip_address' => $data['ip_address']
        ]);

        return (int) $this->connection->lastInsertId();
    }
}
