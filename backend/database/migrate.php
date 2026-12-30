<?php

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Database;

try {
    $connection = Database::connect();

    $migrationPath = __DIR__ . '/migrations';

    if (!is_dir($migrationPath)) {
        throw new RuntimeException(
            'Folder database/migrations tidak ditemukan.'
        );
    }

    // Membuat tabel pencatatan migration.
    $connection->exec("
        CREATE TABLE IF NOT EXISTS migrations (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            migration VARCHAR(255) NOT NULL UNIQUE,
            batch INT NOT NULL,
            executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB
    ");

    // Mengambil migration yang sudah dijalankan.
    $executed = $connection
        ->query("SELECT migration FROM migrations")
        ->fetchAll(PDO::FETCH_COLUMN);

    $files = glob($migrationPath . '/*.sql');

    sort($files);

    $batch = (int) $connection
        ->query("SELECT COALESCE(MAX(batch), 0) + 1 FROM migrations")
        ->fetchColumn();

    $count = 0;

    foreach ($files as $file) {
        $filename = basename($file);

        if (in_array($filename, $executed, true)) {
            echo "[SKIP] {$filename} sudah dijalankan." . PHP_EOL;
            continue;
        }

        $sql = file_get_contents($file);

        if ($sql === false || trim($sql) === '') {
            throw new RuntimeException(
                "Migration {$filename} kosong atau tidak dapat dibaca."
            );
        }

        echo "[RUN] {$filename}" . PHP_EOL;

        $connection->beginTransaction();

        try {
            $connection->exec($sql);

            $statement = $connection->prepare("
                INSERT INTO migrations (migration, batch)
                VALUES (:migration, :batch)
            ");

            $statement->execute([
                'migration' => $filename,
                'batch' => $batch
            ]);

            // DDL (CREATE TABLE) menyebabkan implicit commit di MySQL/MariaDB,
            // sehingga transaksi bisa sudah berakhir sebelum commit() dipanggil.
            if ($connection->inTransaction()) {
                $connection->commit();
            }

            echo "[OK] {$filename} berhasil dijalankan." . PHP_EOL;

            $count++;

        } catch (Throwable $e) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }

            throw $e;
        }
    }

    echo PHP_EOL;
    echo "Migration selesai. Total dijalankan: {$count}" . PHP_EOL;

} catch (Throwable $e) {
    echo "[ERROR] " . $e->getMessage() . PHP_EOL;
    exit(1);
}