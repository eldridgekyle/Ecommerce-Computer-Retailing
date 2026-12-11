<?php
declare(strict_types=1);

// Database connection (the dao/ pattern from oopcrud). Settings come from
// environment variables when deployed (Railway/InfinityFree panel); the
// defaults below are for local development only.
require_once __DIR__ . '/helpers.php';

// Local .env support (deployed hosts inject real environment variables,
// which take precedence because putenv() only fills unset keys).
$envFile = __DIR__ . '/../.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim(trim($value), "\"'");
        if (getenv($key) === false) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
        }
    }
}

$databaseHost = getenv('DB_HOST') ?: '127.0.0.1';
$databasePort = getenv('DB_PORT') ?: '3306';
$databaseName = getenv('DB_NAME') ?: 'siliconvault_db';
$databaseUser = getenv('DB_USER') ?: 'root';
$databasePassword = getenv('DB_PASSWORD') ?: '';

$databaseDsn = "mysql:host={$databaseHost};port={$databasePort};dbname={$databaseName};charset=utf8mb4";

try {
    $db = new PDO($databaseDsn, $databaseUser, $databasePassword, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $exception) {
    http_response_code(500);
    exit('Database connection failed. Check the database settings and import database/schema.sql.');
}

require_once __DIR__ . '/UserDAO.php';
require_once __DIR__ . '/CategoryDAO.php';
require_once __DIR__ . '/ProductDAO.php';
require_once __DIR__ . '/OrderDAO.php';
