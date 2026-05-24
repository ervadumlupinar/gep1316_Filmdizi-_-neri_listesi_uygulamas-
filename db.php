<?php
declare(strict_types=1);

if (!function_exists('getDatabaseConnection')) {
    function getDatabaseConnection(): PDO
    {
        $databasePath = __DIR__ . DIRECTORY_SEPARATOR . 'database.sqlite';
        $databaseDirectory = dirname($databasePath);

        if (!is_dir($databaseDirectory) || !is_writable($databaseDirectory)) {
            throw new RuntimeException('Database directory is not writable.');
        }

        try {
            $pdo = new PDO('sqlite:' . $databasePath, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);

            $pdo->exec("PRAGMA encoding = 'UTF-8'");
            $pdo->exec('PRAGMA foreign_keys = ON');

            createFilmsTableIfNotExists($pdo);

            return $pdo;
        } catch (PDOException $exception) {
            error_log('Database connection error: ' . $exception->getMessage());
            throw new RuntimeException('Database connection could not be established.');
        }
    }

    function createFilmsTableIfNotExists(PDO $pdo): void
    {
        $sql = <<<SQL
            CREATE TABLE IF NOT EXISTS films (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title TEXT NOT NULL,
                genre TEXT NOT NULL,
                rating REAL NOT NULL CHECK (rating >= 0 AND rating <= 10),
                poster TEXT NOT NULL,
                watched INTEGER NOT NULL DEFAULT 0 CHECK (watched IN (0, 1)),
                comment TEXT DEFAULT ''
            )
        SQL;

        try {
            $pdo->exec($sql);
        } catch (PDOException $exception) {
            error_log('Database table creation error: ' . $exception->getMessage());
            throw new RuntimeException('Films table could not be created.');
        }
    }
}

return getDatabaseConnection();
