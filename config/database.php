<?php
/**
 * config/database.php — Strict PDO Database Connection
 * Purpose: Provides a singleton PDO MySQL connection with emulated prepares disabled.
 * Access: Internal Server Include Only
 * Security: ATTR_EMULATE_PREPARES => false, ERRMODE_EXCEPTION, utf8mb4
 */
declare(strict_types=1);

/**
 * Strict PDO Database Connection
 * Emulated prepares are disabled to enforce true prepared statements.
 */
function getDbConnection(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('RMS_DB_HOST') ?: '127.0.0.1';
    $db   = getenv('RMS_DB_NAME') ?: 'gov_rms_db';
    $user = getenv('RMS_DB_USER') ?: 'root';
    $pass = getenv('RMS_DB_PASS') !== false ? getenv('RMS_DB_PASS') : '';

    $dsn = "mysql:host={$host};dbname={$db};charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $pdo = new PDO($dsn, $user, $pass, $options);
    return $pdo;
}
