<?php
/** PDO database connection shared by the application. */
require_once __DIR__ . '/config.php';
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            // Store and retrieve database timestamps consistently in UTC.
            // PHP formats user-facing times in Africa/Johannesburg.
            $pdo->exec("SET time_zone = '+00:00'");
        } catch (PDOException $e) {
            error_log('RGPMS database connection failed: ' . $e->getMessage());
            http_response_code(503);
            $local = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1'], true);
            $errorCode = (int)($e->errorInfo[1] ?? 0);
            if ($local && $errorCode === 1045) {
                $help = 'MySQL rejected the username or password. Verify MySQL is running and check DB_USER / DB_PASS in config/config.php. Default XAMPP is root with an empty password.';
            } elseif ($local && $errorCode === 1049) {
                $help = 'The rgpms database does not exist yet. Open localhost/phpmyadmin and import sql/schema.sql (it creates the database).';
            } elseif ($local && $errorCode === 2002) {
                $help = 'Cannot connect to MySQL. Start MySQL in XAMPP and check the host and port in config/config.php.';
            } else {
                $help = $local ? 'Check MySQL in XAMPP and run install_check.php to diagnose the connection.' : 'The database is temporarily unavailable. Please contact the administrator.';
            }
            die('<div style="font:16px system-ui,sans-serif;max-width:680px;margin:60px auto;padding:32px;border:1px solid #e9b2b2;border-radius:12px;background:#fff6f6;color:#711d1d"><h2>Database connection unavailable</h2><p>' . htmlspecialchars($help, ENT_QUOTES, 'UTF-8') . '</p></div>');
        }
    }
    return $pdo;
}
