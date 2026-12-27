<?php

namespace App\Repositories;

use PDO;

class DivisionRepository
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
                description,
                created_at,
                updated_at
            FROM divisions
            ORDER BY id DESC
        ";

        return $this->connection->query($sql)->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $sql = "
            SELECT
                id,
                name,
                description,
                created_at,
                updated_at
            FROM divisions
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
            INSERT INTO divisions (
                name,
                description
            ) VALUES (
                :name,
                :description
            )
        ";

        $statement = $this->connection->prepare($sql);

        $statement->execute([
            'name' => $data['name'],
            'description' => $data['description'] ?? null
        ]);

        return (int) $this->connection->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $sql = "
            UPDATE divisions
            SET
                name = :name,
                description = :description
            WHERE id = :id
        ";

        $statement = $this->connection->prepare($sql);

        return $statement->execute([
            'id' => $id,
            'name' => $data['name'],
            'description' => $data['description'] ?? null
        ]);
    }

    public function delete(int $id): bool
    {
        $sql = "
            DELETE FROM divisions
            WHERE id = :id
        ";

        $statement = $this->connection->prepare($sql);
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }

    public function existsByName(
        string $name,
        ?int $exceptId = null
    ): bool {
        $sql = "
            SELECT COUNT(*)
            FROM divisions
            WHERE LOWER(name) = LOWER(:name)
        ";

        $params = ['name' => $name];

        if ($exceptId !== null) {
            $sql .= " AND id != :except_id";
            $params['except_id'] = $exceptId;
        }

        $statement = $this->connection->prepare($sql);
        $statement->execute($params);

        return (int) $statement->fetchColumn() > 0;
    }
}