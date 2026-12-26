<?php
declare(strict_types=1);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

/**
 * Returns a shared mysqli connection configured from environment variables
 * (Docker Compose) or a local config.php file (XAMPP / MAMP).
 */
function db(): mysqli
{
    static $conn = null;
    if ($conn instanceof mysqli) {
        return $conn;
    }

    $fileConfig = [];
    $configPath = dirname(__DIR__) . '/config.php';
    if (is_file($configPath)) {
        $loaded = require $configPath;
        if (is_array($loaded)) {
            $fileConfig = $loaded;
        }
    }

    $host = getenv('DB_HOST') ?: ($fileConfig['host'] ?? '127.0.0.1');
    $port = (int) (getenv('DB_PORT') ?: ($fileConfig['port'] ?? 3306));
    $user = getenv('DB_USER') ?: ($fileConfig['username'] ?? 'root');
    $pass = getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : (string) ($fileConfig['password'] ?? '');
    $name = getenv('DB_NAME') ?: ($fileConfig['database'] ?? 'BookwormLLC');

    $conn = new mysqli($host, $user, $pass, $name, $port);
    $conn->set_charset('utf8mb4');

    return $conn;
}

/**
 * Generates the next unique transaction ID (e.g., T28, T100) without
 * colliding when rows exist or exceeding legacy char(3) limits.
 */
function next_transaction_id(mysqli $conn): string
{
    $stmt = $conn->prepare(
        "SELECT COALESCE(MAX(CAST(SUBSTRING(TID, 2) AS UNSIGNED)), -1) + 1 AS next_num
         FROM Transactions
         WHERE TID REGEXP '^T[0-9]+$'"
    );
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $next = (int) ($row['next_num'] ?? 0);
    $stmt->close();

    return 'T' . str_pad((string) $next, 2, '0', STR_PAD_LEFT);
}
