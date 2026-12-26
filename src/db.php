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
 * Generates the next transaction ID (e.g., T28, T100) using a locking read
 * inside an active database transaction.
 */
function next_transaction_id(mysqli $conn): string
{
    $stmt = $conn->prepare(
        "SELECT COALESCE(MAX(CAST(SUBSTRING(TID, 2) AS UNSIGNED)), -1) + 1 AS next_num
         FROM Transactions
         WHERE TID REGEXP '^T[0-9]+$'
         FOR UPDATE"
    );
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $next = (int) ($row['next_num'] ?? 0);
    $stmt->close();

    return 'T' . str_pad((string) $next, 2, '0', STR_PAD_LEFT);
}

/**
 * Atomically decrements book inventory and records a transaction, retrying
 * briefly on duplicate-key (1062) or deadlock (1213) under concurrent sales.
 *
 * @return array{ok: bool, tid?: string, reason?: string}
 */
function record_book_purchase(mysqli $conn, string $isbn, string $cid, string $eid): array
{
    $maxAttempts = 5;

    for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
        try {
            $conn->begin_transaction();

            $update = $conn->prepare("UPDATE Book SET count = count - 1 WHERE ISBN = ? AND count > 0");
            $update->bind_param('s', $isbn);
            $update->execute();
            $affected = $update->affected_rows;
            $update->close();

            if ($affected !== 1) {
                $conn->rollback();
                return ['ok' => false, 'reason' => 'out_of_stock'];
            }

            $tid = next_transaction_id($conn);

            $insert = $conn->prepare(
                "INSERT INTO Transactions (TID, ISBN, CID, EID, `date`) VALUES (?, ?, ?, ?, CURDATE())"
            );
            $insert->bind_param('ssss', $tid, $isbn, $cid, $eid);
            $insert->execute();
            $insert->close();

            $conn->commit();
            return ['ok' => true, 'tid' => $tid];
        } catch (mysqli_sql_exception $ex) {
            try {
                $conn->rollback();
            } catch (mysqli_sql_exception) {
                // Ignore rollback failure if transaction was already aborted by server
            }

            $retryable = in_array((int) $ex->getCode(), [1062, 1213], true);
            if ($retryable && $attempt < $maxAttempts) {
                usleep(20_000 * $attempt);
                continue;
            }

            return ['ok' => false, 'reason' => 'db_error'];
        }
    }

    return ['ok' => false, 'reason' => 'db_error'];
}
