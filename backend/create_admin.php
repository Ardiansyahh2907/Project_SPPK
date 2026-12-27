<?php

require __DIR__ . '/vendor/autoload.php';

use App\Database;
use App\Repositories\UserRepository;
use App\Services\UserService;

try {
    $connection = Database::connect();

    $roleStatement = $connection->prepare(
        "SELECT id FROM roles WHERE name = :name LIMIT 1"
    );

    $roleStatement->execute(['name' => 'Super Admin']);

    $role = $roleStatement->fetch();

    if (!$role) {
        throw new RuntimeException('Role Super Admin tidak ditemukan.');
    }

    echo "=== PEMBUATAN AKUN SUPER ADMIN ===\n";

    echo "Nama lengkap: ";
    $name = trim(fgets(STDIN));

    echo "Email: ";
    $email = trim(fgets(STDIN));

    echo "Password: ";
    $password = rtrim(fgets(STDIN), "\r\n");

    $repository = new UserRepository($connection);
    $service = new UserService($repository);

    $userId = $service->createUser([
        'role_id' => (int) $role['id'],
        'name' => $name,
        'email' => $email,
        'password' => $password
    ]);

    echo "\nAkun Super Admin berhasil dibuat!\n";
    echo "User ID: " . $userId . "\n";
    echo "Email: " . $email . "\n";

} catch (Throwable $e) {
    echo "\nGagal membuat akun: " . $e->getMessage() . "\n";
}
