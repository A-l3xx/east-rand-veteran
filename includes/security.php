<?php

declare(strict_types=1);

function security_send_headers(): void
{
    if (headers_sent()) return;

    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()');
    header("Content-Security-Policy: default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'; object-src 'none'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; font-src 'self' data:; connect-src 'self'; media-src 'self' https:; worker-src 'self'; manifest-src 'self'");

    if (defined('APP_ENV') && APP_ENV === 'production' && function_exists('erv_request_is_https') && erv_request_is_https()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

function security_private_response(): void
{
    if (headers_sent()) return;
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}

function security_password_algorithm(): string|int
{
    return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
}

function security_password_options(): array
{
    if (defined('PASSWORD_ARGON2ID')) {
        return ['memory_cost' => 19456, 'time_cost' => 2, 'threads' => 1];
    }
    return ['cost' => 12];
}

function security_password_hash(string $password): string
{
    $hash = password_hash($password, security_password_algorithm(), security_password_options());
    if (!is_string($hash) || $hash === '') {
        throw new RuntimeException('Could not secure the password.');
    }
    return $hash;
}

function security_password_needs_rehash(string $hash): bool
{
    return password_needs_rehash($hash, security_password_algorithm(), security_password_options());
}

function security_hash_login_identifier(string $identifier): string
{
    return hash('sha256', strtolower(trim($identifier)));
}

function security_hash_ip(): string
{
    return hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
}

function security_login_rate_status(PDO $pdo, string $identifier): array
{
    try {
        $identifierHash = security_hash_login_identifier($identifier);
        $ipHash = security_hash_ip();
        $pdo->exec("DELETE FROM security_login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)");

        $stmt = $pdo->prepare(
            "SELECT
                SUM(CASE WHEN identifier_hash = :identifier_hash AND success = 0 THEN 1 ELSE 0 END) AS identifier_failures,
                SUM(CASE WHEN ip_hash = :ip_hash AND success = 0 THEN 1 ELSE 0 END) AS ip_failures
             FROM security_login_attempts
             WHERE attempted_at >= (NOW() - INTERVAL 15 MINUTE)"
        );
        $stmt->execute(['identifier_hash' => $identifierHash, 'ip_hash' => $ipHash]);
        $row = $stmt->fetch() ?: [];
        $identifierFailures = (int)($row['identifier_failures'] ?? 0);
        $ipFailures = (int)($row['ip_failures'] ?? 0);

        return [
            'blocked' => $identifierFailures >= 5 || $ipFailures >= 15,
            'identifier_failures' => $identifierFailures,
            'ip_failures' => $ipFailures,
        ];
    } catch (Throwable $e) {
        error_log('[Security Rate Limit] ' . $e->getMessage());
        $key = security_hash_login_identifier($identifier) . ':' . security_hash_ip();
        $bucket = $_SESSION['security_login_fallback'][$key] ?? ['count' => 0, 'first' => time()];
        if ((time() - (int)$bucket['first']) > 900) {
            $bucket = ['count' => 0, 'first' => time()];
        }
        return ['blocked' => (int)$bucket['count'] >= 5, 'identifier_failures' => (int)$bucket['count'], 'ip_failures' => (int)$bucket['count']];
    }
}

function security_record_login_attempt(PDO $pdo, string $identifier, bool $success): void
{
    try {
        $identifierHash = security_hash_login_identifier($identifier);
        $ipHash = security_hash_ip();
        if ($success) {
            $stmt = $pdo->prepare('DELETE FROM security_login_attempts WHERE identifier_hash = :identifier_hash OR ip_hash = :ip_hash');
            $stmt->execute(['identifier_hash' => $identifierHash, 'ip_hash' => $ipHash]);
            return;
        }
        $stmt = $pdo->prepare(
            'INSERT INTO security_login_attempts (identifier_hash, ip_hash, success, attempted_at) VALUES (:identifier_hash, :ip_hash, 0, NOW())'
        );
        $stmt->execute(['identifier_hash' => $identifierHash, 'ip_hash' => $ipHash]);
    } catch (Throwable $e) {
        error_log('[Security Login Audit] ' . $e->getMessage());
        $key = security_hash_login_identifier($identifier) . ':' . security_hash_ip();
        if ($success) {
            unset($_SESSION['security_login_fallback'][$key]);
            return;
        }
        $bucket = $_SESSION['security_login_fallback'][$key] ?? ['count' => 0, 'first' => time()];
        if ((time() - (int)$bucket['first']) > 900) {
            $bucket = ['count' => 0, 'first' => time()];
        }
        $bucket['count'] = (int)$bucket['count'] + 1;
        $_SESSION['security_login_fallback'][$key] = $bucket;
    }
}
