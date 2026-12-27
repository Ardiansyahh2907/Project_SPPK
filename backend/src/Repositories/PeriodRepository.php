<?php

namespace App\Repositories;

use App\Contracts\PeriodRepositoryInterface;
use PDO;

class PeriodRepository implements PeriodRepositoryInterface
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
                id,
                name,
                start_date,
                end_date,
                status,
                created_at,
                updated_at
            FROM periods
            ORDER BY start_date DESC
        ";

        return $this->connection->query($sql)->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $sql = "
            SELECT
                id,
                name,
                start_date,
                end_date,
                status,
                created_at,
                updated_at
            FROM periods
            WHERE id = :id
            LIMIT 1
        ";

        $statement = $this->connection->prepare($sql);
        $statement->execute(['id' => $id]);

        $result = $statement->fetch();

        return $result ?: null;
    }

    public function create(array $data): int
    {
        $sql = "
            INSERT INTO periods (
                name,
                start_date,
                end_date,
                status
            ) VALUES (
                :name,
                :start_date,
                :end_date,
                :status
            )
        ";

        $statement = $this->connection->prepare($sql);

        $statement->execute([
            'name' => $data['name'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'status' => $data['status']
        ]);

        return (int) $this->connection->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $sql = "
            UPDATE periods
            SET
                name = :name,
                start_date = :start_date,
                end_date = :end_date,
                status = :status
            WHERE id = :id
        ";

        $statement = $this->connection->prepare($sql);

        return $statement->execute([
            'id' => $id,
            'name' => $data['name'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'status' => $data['status']
        ]);
    }

    public function delete(int $id): bool
    {
        $sql = "
            DELETE FROM periods
            WHERE id = :id
        ";

        $statement = $this->connection->prepare($sql);
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }
}