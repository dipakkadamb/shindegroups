<?php
/**
 * db.php  –  PDO database connection singleton
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            DB_HOST, DB_PORT, DB_NAME);
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            if (APP_DEBUG) {
                die('DB connection failed: ' . $e->getMessage());
            }
            die('Database connection error. Please contact the administrator.');
        }
    }
    return $pdo;
}

/** Execute a query and return all rows */
function dbAll(string $sql, array $params = []): array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** Execute a query and return the first row */
function dbRow(string $sql, array $params = []): array|false
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch();
}

/** Execute a query and return a single scalar value */
function dbScalar(string $sql, array $params = []): mixed
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
}

/** Execute INSERT/UPDATE/DELETE, return affected rows */
function dbExec(string $sql, array $params = []): int
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}

/** Execute INSERT, return last insert ID */
function dbInsert(string $sql, array $params = []): string
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return db()->lastInsertId();
}

/** Write to audit_logs table */
function auditLog(
    string   $eventType,
    ?int     $userId     = null,
    ?int     $productId  = null,
    ?int     $documentId = null,
    ?string  $detail     = null
): void {
    $ip  = $_SERVER['REMOTE_ADDR'] ?? null;
    $ua  = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500);
    dbExec(
        'INSERT INTO audit_logs
           (event_type,user_id,product_id,document_id,ip_address,user_agent,detail)
         VALUES (?,?,?,?,?,?,?)',
        [$eventType, $userId, $productId, $documentId, $ip, $ua, $detail]
    );
}
