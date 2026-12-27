<?php

namespace App\Repositories;

use App\Contracts\UserRepositoryInterface;
use PDO;

class UserRepository implements UserRepositoryInterface
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    public function findById(int $id): ?array
    {
        $sql = "
            SELECT
                users.id,
                users.role_id,
                users.name,
                users.email,
                users.status,
                roles.name AS role_name
            FROM users
            INNER JOIN roles ON users.role_id = roles.id
            WHERE users.id = :id
            LIMIT 1
        ";

        $statement = $this->connection->prepare($sql);
        $statement->execute(['id' => $id]);

        $result = $statement->fetch();

        return $result ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $sql = "
            SELECT
                users.id,
                users.role_id,
                users.name,
                users.email,
                users.password,
                users.status,
                roles.name AS role_name
            FROM users
            INNER JOIN roles ON users.role_id = roles.id
            WHERE users.email = :email
            LIMIT 1
        ";

        $statement = $this->connection->prepare($sql);
        $statement->execute(['email' => $email]);

        $result = $statement->fetch();

        return $result ?: null;
    }

    public function emailExists(string $email, int $excludeId): bool
    {
        $sql = "
            SELECT id
            FROM users
            WHERE email = :email AND id != :id
            LIMIT 1
        ";

        $statement = $this->connection->prepare($sql);
        $statement->execute([
            'email' => $email,
            'id' => $excludeId
        ]);

        return $statement->fetch() !== false;
    }

    public function getAll(): array
    {
        $sql = "
            SELECT
                users.id,
                users.name,
                users.email,
                users.status,
                roles.name AS role_name
            FROM users
            INNER JOIN roles ON users.role_id = roles.id
            ORDER BY users.id DESC
        ";

        return $this->connection->query($sql)->fetchAll();
    }

    public function create(array $data): int
    {
        $sql = "
            INSERT INTO users (
                role_id,
                name,
                email,
                password,
                status
            ) VALUES (
                :role_id,
                :name,
                :email,
                :password,
                :status
            )
        ";

        $statement = $this->connection->prepare($sql);

        $statement->execute([
            'role_id' => $data['role_id'],
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'status' => $data['status'] ?? 'active'
        ]);

        return (int) $this->connection->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $sql = "
            UPDATE users
            SET
                role_id = :role_id,
                name = :name,
                email = :email,
                status = :status
            WHERE id = :id
        ";

        $statement = $this->connection->prepare($sql);

        return $statement->execute([
            'role_id' => $data['role_id'],
            'name' => $data['name'],
            'email' => $data['email'],
            'status' => $data['status'],
            'id' => $id
        ]);
    }

    public function delete(int $id): bool
    {
        $sql = "DELETE FROM users WHERE id = :id";

        $statement = $this->connection->prepare($sql);

        return $statement->execute(['id' => $id]);
    }

    public function updateLastLogin(int $id): bool
    {
        $sql = "
            UPDATE users
            SET last_login = NOW()
            WHERE id = :id
        ";

        $statement = $this->connection->prepare($sql);

        return $statement->execute(['id' => $id]);
    }

    public function getProfileByUserId(int $userId): ?array
    {
        $sql = "
            SELECT
                users.id AS user_id,
                users.name AS user_name,
                users.email,
                users.status AS user_status,
                roles.name AS role_name,
                employees.id AS employee_id,
                employees.employee_code,
                employees.name AS employee_name,
                employees.position,
                employees.email AS employee_email,
                employees.phone,
                employees.hire_date
            FROM users
            INNER JOIN roles ON users.role_id = roles.id
            LEFT JOIN employees ON employees.user_id = users.id
            WHERE users.id = :user_id
            LIMIT 1
        ";

        $statement = $this->connection->prepare($sql);
        $statement->execute(['user_id' => $userId]);

        $result = $statement->fetch();

        return $result ?: null;
    }
}
