<?php
declare(strict_types=1);

/**
 * Idempotent MySQL database initializer for MediCare+ Hospital System.
 * Restricted to local CLI execution only to prevent unauthorized public execution.
 * Usage: php setup_db.php [--reset]
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden: setup_db.php is restricted to local CLI execution.');
}

$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '3306';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: '';
$dbName = getenv('DB_NAME') ?: 'medicare_hospital';

$reset = in_array('--reset', $argv ?? [], true);

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );

    $dbExists = (bool) $pdo->query("SHOW DATABASES LIKE " . $pdo->quote($dbName))->fetchColumn();
    $shouldInit = $reset || !$dbExists;

    if (!$shouldInit) {
        $pdo->exec("USE `{$dbName}`");
        $tableCount = (int) $pdo->query("SHOW TABLES")->rowCount();
        if ($tableCount === 0) {
            $shouldInit = true;
        }
    }

    if ($shouldInit) {
        $schemaSql = file_get_contents(__DIR__ . '/database/schema.sql');
        $seedSql = file_get_contents(__DIR__ . '/database/seed.sql');

        $pdo->exec($schemaSql);
        $pdo->exec($seedSql);

        echo "Database '{$dbName}' initialized and seeded successfully.\n";
    } else {
        echo "Database '{$dbName}' already exists with tables. Pass --reset to recreate.\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, "Database setup failed: " . $e->getMessage() . "\n");
    exit(1);
}
